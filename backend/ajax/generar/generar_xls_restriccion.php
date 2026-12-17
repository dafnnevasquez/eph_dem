<?php
declare(strict_types=1);
ini_set('display_errors', '0');
error_reporting(E_ALL);

/**
 * =====================================================================
 * SIGEM-UV  ·  Modulo EPHDEM-Cerrada
 * ajax/generar/generar_xls_restriccion.php
 *
 * Endpoint: GET
 * Params: proyecto_id (int), usuario_id (int)
 *
 * Excel con el resultado de la restriccion de RR.HH. (SimpleXLSXGen,
 * igual que generar_xls_cerrada.php). Cada hoja parte con el mismo
 * encabezado (titulo, servicio de salud, proyecto y fecha) y una tabla
 * con encabezados azules, bordes y anchos de columna fijos:
 *   Hoja 1 "Resumen"      : totales sin restriccion vs con restriccion
 *   Hoja 2 "Recintos"     : alpha, modulos y prestaciones no cubiertas
 *   Hoja 3 "Personal"     : horas requeridas/disponibles, minimo y brecha
 *   Hoja 4 "Equipamiento" : todos los equipos (tipos 1 a 6)
 *   Hoja 5 "URPA"         : camillas, salas y equipos
 * Colores: naranjo = baja o limita; verde = alcanza.
 * =====================================================================
 */

use Shuchkin\SimpleXLSXGen;

require_once __DIR__ . '/restriccion_datos.php';
require_once __DIR__ . '/../../lib/simplexlsxgen/SimpleXLSXGen.php';

$datos  = ephdem_restriccion_cargar();
$nombre = $datos['nombre'];
$res    = $datos['res'];
$t      = $res['totales'];

/* --- Estilos (etiquetas de SimpleXLSXGen) ---------------------------- */
$NARANJO = ' bgcolor="#FFF1DB" color="#8A5300"';  // baja o limita
$VERDE   = ' bgcolor="#E6F4EA" color="#1E6B34"';  // alcanza

// Encabezado de tabla: fondo azul, letra blanca, centrado y en dos lineas si hace falta
$H = static function (string $txt): string {
    return '<style bgcolor="#003C58" color="#FFFFFF" border="thin" height="34"><b><center><middle><wraptext>'
        . $txt . '</wraptext></middle></center></b></style>';
};

// Celda con borde. $nf = formato numerico ('0%', '#,##0'); $extra = colores
$celda = static function ($v, string $nf = '', string $extra = '', bool $centro = true): string {
    $val = ($v === null) ? '' : (string)$v;
    $attrs = ' border="thin"' . ($nf !== '' && $val !== '' ? ' nf="' . $nf . '"' : '') . $extra;
    return '<style' . $attrs . '>' . ($centro ? '<center>' : '') . $val . ($centro ? '</center>' : '') . '</style>';
};

// Celda de texto alineada a la izquierda
$texto = static function ($v, string $extra = '') use ($celda): string {
    return $celda($v, '', $extra, false);
};

// Primeras 5 filas de cada hoja, como en el Excel de atencion cerrada
$encabezado = static function (string $titulo) use ($nombre): array {
    return [
        ['<style font-size="14" color="#003C58"><b>' . $titulo . '</b></style>'],
        ['<b>SERVICIO DE SALUD</b>', ''],
        ['<b>PROYECTO</b>', $nombre],
        ['<b>GENERADO EL</b>', date('d-m-Y H:i')],
        [''],
    ];
};

/* --- Hoja 1: Resumen ------------------------------------------------- */
$hoja1 = $encabezado('Resultado con restricción de RR.HH.');
$hoja1[] = [$H('Equipamiento'), $H('Necesidad tecnológica (sin restricción)'), $H('Con el personal actual'), $H('Diferencia')];

$filaComparacion = static function (string $etiqueta, $normal, $restringido) use ($texto, $celda, $NARANJO): array {
    $dif  = (is_numeric($normal) && is_numeric($restringido)) ? ($restringido - $normal) : '';
    $baja = ($dif !== '' && $dif < 0) ? $NARANJO : '';
    return [$texto($etiqueta), $celda($normal), $celda($restringido, '', $baja), $celda($dif, '', $baja)];
};

$hoja1[] = $filaComparacion('Pabellones y boxes', $t['modulos_normal'], $t['modulos_restringido']);
if (isset($t['equipos_normal'])) {
    $hoja1[] = $filaComparacion('Equipamiento (todos los tipos)', $t['equipos_normal'], $t['equipos_restringido']);
}
if (!empty($res['urpa']) && $res['urpa']['normal']['camillas'] > 0) {
    $hoja1[] = $filaComparacion('Camillas URPA', $res['urpa']['normal']['camillas'], $res['urpa']['restringido']['camillas']);
    if (isset($t['urpa_normal'])) {
        $hoja1[] = $filaComparacion('Equipos URPA', $t['urpa_normal'], $t['urpa_restringido']);
    }
}

$faltan      = (int)ephdem_restriccion_faltan($res);
$noCubiertas = (int)round(ephdem_restriccion_no_cubiertas($res));
$hoja1[] = [''];
$hoja1[] = [$H('Personal'), $H('Valor')];
$hoja1[] = [$texto('Personas que faltan para cubrir toda la demanda'), $celda($faltan, '', $faltan > 0 ? $NARANJO : $VERDE)];
$hoja1[] = [$texto('Prestaciones no cubiertas al año'), $celda($noCubiertas, '#,##0', $noCubiertas > 0 ? $NARANJO : $VERDE)];

/* --- Hoja 2: Recintos ------------------------------------------------ */
$hoja2 = $encabezado('Restricción por recinto');
$hoja2[] = [$H('Recinto'), $H('Tiempos cargados'), $H('α (demanda que cubre el personal)'), $H('Perfil que limita'),
    $H('Módulos sin restricción'), $H('Módulos con restricción'), $H('Demanda anual'), $H('Prestaciones no cubiertas')];
foreach ($res['recintos'] as $r) {
    $alpha    = (float)$r['alpha'];
    $conDatos = (bool)$r['con_datos_planilla_a'];
    $limita   = $conDatos && $alpha < 1;
    $noCub    = (int)round((float)$r['prestaciones_no_cubiertas']);
    $modN     = $r['modulos'] ? $r['modulos']['normal'] : '';
    $modR     = $r['modulos'] ? $r['modulos']['restringido'] : '';
    $hoja2[] = [
        $texto($r['nombre']),
        $celda($conDatos ? 'Sí' : 'No'),
        $conDatos ? $celda(round($alpha, 4), '0%', $limita ? $NARANJO : $VERDE) : $celda('—'),
        $texto($r['perfil_limitante'] ?? '', $limita ? $NARANJO : ''),
        $celda($modN),
        $celda($modR, '', ($modN !== '' && $modR < $modN) ? $NARANJO : ''),
        $celda($r['demanda_total'], '#,##0'),
        $celda($noCub, '#,##0', $noCub > 0 ? $NARANJO : ''),
    ];
}

/* --- Hoja 3: Personal ------------------------------------------------ */
$hoja3 = $encabezado('Personal por recinto y perfil');
$hoja3[] = [$H('Recinto'), $H('Perfil'), $H('Horas requeridas al año'), $H('Horas disponibles al año'),
    $H('Suficiencia'), $H('Personas'), $H('Mínimo necesario'), $H('Faltan')];
$hayPersonal = false;
foreach ($res['recintos'] as $r) {
    foreach ($r['por_perfil'] as $p) {
        $hayPersonal = true;
        $esLimitante = ($p['perfil'] === ($r['perfil_limitante'] ?? null)) && (float)$r['alpha'] < 1;
        if ($p['rho'] === null) {
            $suf = $celda('—');
        } else {
            $rho = (float)$p['rho'];
            // Bajo 100 % se redondea hacia abajo, para que un 99,6 % no se vea como "100 %"
            $valor = $rho < 1 ? floor($rho * 100) / 100 : round($rho, 2);
            $suf = $celda($valor, '0%', $rho >= 1 ? $VERDE : $NARANJO);
        }
        $brecha = $p['brecha'];
        $hoja3[] = [
            $texto($r['nombre']),
            $texto($esLimitante ? '<b>' . $p['perfil'] . '</b>' : $p['perfil']),
            $celda((int)round((float)$p['q']), '#,##0'),
            $celda((int)round((float)$p['a']), '#,##0'),
            $suf,
            $celda($p['n']),
            $celda($p['n_min'] === null ? '—' : $p['n_min']),
            $celda($brecha === null ? '—' : $brecha, '', ($brecha !== null && $brecha > 0) ? $NARANJO : ''),
        ];
    }
}
if (!$hayPersonal) {
    $hoja3[] = [$texto('(Sin tiempos cargados en la Planilla A)')];
}

/* --- Hoja 4: Equipamiento -------------------------------------------- */
$hoja4 = $encabezado('Equipamiento con restricción');
$hoja4[] = [$H('Equipo'), $H('Tipo'), $H('Sin restricción'), $H('Con restricción'), $H('Diferencia')];
$equipos = $res['equipamiento'] ?? [];
usort($equipos, static function ($a, $b) {
    $da = $a['normal'] - $a['restringido'];
    $db = $b['normal'] - $b['restringido'];
    if ($da !== $db) return $db <=> $da;           // primero los que más bajan
    return strcmp((string)$a['nombre_equipo'], (string)$b['nombre_equipo']);
});
foreach ($equipos as $e) {
    $dif  = $e['restringido'] - $e['normal'];
    $baja = $dif < 0 ? $NARANJO : '';
    $hoja4[] = [
        $texto($e['nombre_equipo']),
        $celda($e['tipo'] ? 'Tipo ' . $e['tipo'] : '—'),
        $celda($e['normal']),
        $celda($e['restringido'], '', $baja),
        $celda($dif, '', $baja),
    ];
}
if (empty($equipos)) {
    $hoja4[] = [$texto('(Sin equipamiento calculado)')];
}

/* --- Hoja 5: URPA ---------------------------------------------------- */
$hoja5 = $encabezado('URPA (recuperación post-anestésica)');
if (!empty($res['urpa']) && $res['urpa']['normal']['pabellones'] > 0) {
    $u = $res['urpa'];
    $hoja5[] = [$H('URPA'), $H(''), $H('Sin restricción'), $H('Con restricción')];
    foreach (['pabellones' => 'Pabellones', 'camillas' => 'Camillas', 'salas' => 'Salas'] as $k => $etiqueta) {
        $baja = $u['restringido'][$k] < $u['normal'][$k] ? $NARANJO : '';
        $hoja5[] = [$texto($etiqueta), $celda(''), $celda($u['normal'][$k]), $celda($u['restringido'][$k], '', $baja)];
    }
    $hoja5[] = [''];
    $hoja5[] = [$H('Equipo'), $H('Tipo'), $H('Sin restricción'), $H('Con restricción')];
    foreach ($u['equipos'] as $e) {
        $baja = $e['restringido'] < $e['normal'] ? $NARANJO : '';
        $hoja5[] = [
            $texto($e['nombre_equipo']),
            $celda($e['tipo'] ? 'Tipo ' . $e['tipo'] : '—'),
            $celda($e['normal']),
            $celda($e['restringido'], '', $baja),
        ];
    }
} else {
    $hoja5[] = [$texto('(El proyecto no tiene pabellones: no hay URPA)')];
}

/* --- Salida ---------------------------------------------------------- */
// Cada ajuste (anchos, fila congelada, titulo combinado) se aplica a la hoja recien agregada
$xlsx = new SimpleXLSXGen();
$xlsx->setDefaultFontSize(11);

$xlsx->addSheet($hoja1, 'Resumen')
    ->mergeCells('A1:D1')
    ->setColWidth('A', 48)->setColWidth('B', 24)->setColWidth('C', 22)->setColWidth('D', 14);

$xlsx->addSheet($hoja2, 'Recintos')
    ->mergeCells('A1:H1')->freezePanes('A7')
    ->setColWidth('A', 32)->setColWidth('B', 12)->setColWidth('C', 16)->setColWidth('D', 24)
    ->setColWidth('E:F', 14)->setColWidth('G', 14)->setColWidth('H', 16);

$xlsx->addSheet($hoja3, 'Personal')
    ->mergeCells('A1:H1')->freezePanes('A7')
    ->setColWidth('A', 32)->setColWidth('B', 26)->setColWidth('C:D', 16)
    ->setColWidth('E', 13)->setColWidth('F', 11)->setColWidth('G', 13)->setColWidth('H', 10);

$xlsx->addSheet($hoja4, 'Equipamiento')
    ->mergeCells('A1:E1')->freezePanes('A7')
    ->setColWidth('A', 50)->setColWidth('B', 10)->setColWidth('C:D', 16)->setColWidth('E', 12);

$xlsx->addSheet($hoja5, 'URPA')
    ->mergeCells('A1:D1')
    ->setColWidth('A', 44)->setColWidth('B', 10)->setColWidth('C:D', 16);

$filename = ephdem_nombre_archivo('Reporte_con_Restriccion_RRHH_', $nombre, 'xlsx');

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');
if (ob_get_length()) {
    ob_end_clean();
}
$xlsx->download();
exit;
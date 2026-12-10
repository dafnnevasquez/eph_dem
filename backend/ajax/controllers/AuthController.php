<?php
declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../../funciones_sigemuv_C_BaseDatos.php';

class AuthController
{
    public function login(): void
    {
        Response::soloPost();

        $input     = Response::input();
        $correo    = trim($input['correo']     ?? '');
        $contrasena = trim($input['contrasena'] ?? '');

        if ($correo === '' || $contrasena === '') {
            Response::error('Correo y contraseña son requeridos.', 400);
        }

        $conn = SIGEM_UV_C_Nueva_Conexion();
        if (!$conn) Response::error('No se pudo conectar a la base de datos.', 500);

        mysqli_set_charset($conn, 'utf8mb4');

        $stmt = mysqli_prepare($conn, "SELECT ID_Usuario, Nombre, Correo, Contrasena, Estado_Cuenta FROM SIGEM_Usuarios WHERE Correo = ? LIMIT 1");
        if (!$stmt) Response::error('Error interno del servidor.', 500);

        mysqli_stmt_bind_param($stmt, 's', $correo);
        mysqli_stmt_execute($stmt);
        $result  = mysqli_stmt_get_result($stmt);
        $usuario = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if (!$usuario) Response::error('No existe una cuenta registrada con ese correo.', 401);

        // La contraseña puede estar encriptada (bcrypt) o, en cuentas antiguas, guardada sin encriptar
        $guardada = (string) $usuario['Contrasena'];
        $info     = password_get_info($guardada);

        if (!empty($info['algo'])) {
            // Encriptada: se verifica con el hash
            $valida = password_verify($contrasena, $guardada);
        } else {
            // Sin encriptar: se compara el texto tal cual (hash_equals evita ataques por tiempo de respuesta)
            $valida = hash_equals($guardada, $contrasena);
        }

        if (!$valida) Response::error('La contraseña es incorrecta.', 401);
        
        // Solo las cuentas activas pueden ingresar
        $estado = strtolower(trim((string)($usuario['Estado_Cuenta'] ?? '')));

        if ($estado !== 'activa') {
            mysqli_close($conn);
            if ($estado === 'pendiente') {
                Response::error('Tu cuenta está pendiente de aprobación. Contacta a contacto@sigem-uv.cl.', 403);
            }
            if ($estado === 'rechazada') {
                Response::error('Tu solicitud de cuenta fue rechazada. Contacta a contacto@sigem-uv.cl.', 403);
            }
            Response::error('Tu cuenta no está habilitada para ingresar.', 403);
        }

        mysqli_close($conn);

        Response::ok([
            'id_usuario' => (int)$usuario['ID_Usuario'],
            'nombre'     => $usuario['Nombre'] ?? $usuario['Correo'],
            'correo'     => $usuario['Correo'],
        ]);
    }
}

// Despachar
header('Content-Type: application/json; charset=utf-8');
(new AuthController())->login();
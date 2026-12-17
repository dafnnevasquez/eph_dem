<template>
  <AppLayout>
    <div class="rrhh-page">
      <section class="hero hero-compact">
        <div class="hero-bg"></div>
        <div class="hero-content">
          <div class="hero-tag">MÓDULO EPHDEM</div>
          <h1 class="hero-title">Estudio de Preinversión Hospitalaria</h1>
          <p class="hero-sub">Ingresa la dotación de recursos humanos disponibles por recinto.</p>
        </div>
      </section>

      <main class="rrhh-content">
        <header class="rrhh-header">
          <div class="nav-bar">
            <div class="nav-buttons">
              <button class="btn-back" type="button" @click="volverAtras"><i class="fa-solid fa-arrow-left"></i> Volver</button>
              <button class="btn-back" type="button" @click="router.push('/inicio')"><i class="fa-solid fa-house-user"></i> Inicio</button>
            </div>
            <div class="session-badge">
              <i class="fa-solid fa-circle-user"></i>
              <span class="session-nombre">{{ authStore.correoUsuario }}</span>
              <button class="btn-logout" type="button" @click="cerrarSesion">
                <i class="fa-solid fa-right-from-bracket"></i>
              </button>
            </div>
          </div>
          <h2 class="section-title">Dotación de Recursos Humanos</h2>
          <div class="proyecto-activo-badge">
            <span class="badge-label">Proyecto en edición</span>
            <span class="badge-name">{{ nombreProyectoActivo }}</span>
          </div>
          <div class="instruccion-indicator">
            <span class="instruccion-icon-circle"><i class="fa-solid fa-circle-info"></i></span>
            <span class="instruccion-texto">
              Aprieta los perfiles que trabajan en cada recinto y completa sus datos.
              Para repetir un valor en todas las filas, escríbelo en "Mismo valor para todos" y haz clic en <b>Aplicar</b> o presiona <b>Enter</b>.
              ¿Falta un perfil? Aprieta "+ Perfil nuevo" y se añadirá al recinto que estés completando.
            </span>
          </div>
          <span class="guia-pista">
            ¿Dudas con algún dato? Pasa el mouse por la <span class="i-muestra">i</span>
          </span>
        </header>

        <!-- Dotación sugerida (referencia, se abre y cierra) -->
        <section class="dotacion-sugerida">
          <button type="button" class="dotacion-toggle" :aria-expanded="dotacionAbierta" @click="dotacionAbierta = !dotacionAbierta">
            <span class="dotacion-icono"><i class="fa-solid fa-user-doctor"></i></span>
            <span class="dotacion-texto">Dotación sugerida</span>
            <i class="fa-solid dotacion-chevron" :class="dotacionAbierta ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
          </button>
          <div v-show="dotacionAbierta" class="dotacion-panel">
            <p class="dotacion-desc">
              Personal sugerido por recinto, como referencia para completar la dotación.
              En pabellones son personas, redondeadas al entero superior; en UCI y UTI, los perfiles que indica FONASA para cada prestación.
            </p>
            <div class="dotacion-filtros" role="group" aria-label="Filtrar por especialidad">
              <button v-for="f in filtrosDotacion" :key="f" type="button" class="chip-filtro"
                :class="{ activo: filtroDotacion === f }" :aria-pressed="filtroDotacion === f"
                @click="filtroDotacion = f">{{ f }}</button>
            </div>
            <!-- Pabellones: tabla de personas por recinto (en UCI y UTI se muestra solo el detalle de abajo) -->
            <div v-if="!seccionesEspeciales.includes(filtroDotacion)" class="tabla-scroll">
              <table class="tabla-dotacion">
                <thead>
                  <tr>
                    <th rowspan="2">Perfil</th>
                    <th v-for="g in gruposVisibles" :key="g.grupo" :colspan="g.span" class="col-num th-grupo">{{ g.grupo }}</th>
                  </tr>
                  <tr>
                    <th v-for="c in columnasVisibles" :key="c.grupo + c.recinto" class="col-num th-recinto">
                      {{ c.recinto }}<span v-if="c.nota" class="th-nota">{{ c.nota }}</span>
                    </th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="p in perfilesVisibles" :key="p">
                    <td class="td-perfil">{{ p }}</td>
                    <td v-for="c in columnasVisibles" :key="c.grupo + c.recinto" class="col-num">{{ valorDotacion(c, c.valores[p]) }}</td>
                  </tr>
                  <tr class="fila-total">
                    <td class="td-perfil">Total</td>
                    <td v-for="c in columnasVisibles" :key="c.grupo + c.recinto" class="col-num">
                      {{ totalDotacion(c) }}<span v-if="c.medicos" class="th-nota">{{ decimal(c.medicos) }} médicos</span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- UCI y UTI: prestaciones y perfiles según FONASA -->
            <div v-if="filtroDotacion === 'UCI y UTI'" class="upc-detalle">
              <div v-for="r in detalleUPC" :key="r.recinto" class="upc-card">
                <div class="upc-card-head">
                  <h4 class="upc-card-titulo">{{ r.recinto }}</h4>
                  <span class="upc-card-resumen">{{ r.resumen }}</span>
                </div>
                <div class="upc-tabla-head">
                  <span>Prestación</span>
                  <span>Perfiles y cantidad según FONASA</span>
                </div>
                <!-- Se ven unas 4 prestaciones; el resto con la barra de desplazamiento -->
                <div class="upc-lista">
                  <div v-for="pr in r.prestaciones" :key="pr.codigo" class="upc-fila">
                    <div class="upc-prestacion">
                      <span class="upc-codigo">{{ pr.codigo }}</span>
                      <span class="upc-nombre">{{ pr.nombre }}</span>
                    </div>
                    <div class="upc-perfiles">
                      <span v-for="pf in pr.perfiles" :key="pf" class="upc-chip">{{ pf }}</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Rendimiento: tiempos de cirugía y cirugías por día según especialidad -->
            <div v-if="filtroDotacion === 'Rendimiento'" class="rend-seccion">
              <p class="upc-faltan">
                <strong>¿Cómo se usa?</strong> La <strong>duración</strong> es el tiempo de cirujano por cirugía, sin inducción ni post anestesia.
                El <strong>rendimiento por hora de pabellón</strong> indica cuántas cirugías caben en las horas de quirófano disponibles, y el
                <strong>rendimiento por hora de cirujano</strong> sirve para calcular las horas de cirujano necesarias (n.º de cirugías ÷ rendimiento).
              </p>
              <!-- Dos tablas del mismo alto: cabeceras iguales y las filas se estiran para emparejar -->
              <div class="rend-grid">
                <div class="rend-tabla rend-tabla-actividad">
                  <div class="rend-fila rend-cabecera">
                    <span>Actividad</span>
                    <span class="col-num">Duración</span>
                    <span class="col-num">Rendimiento</span>
                  </div>
                  <div class="rend-cuerpo">
                    <div v-for="a in rendimientoActividades" :key="a.actividad" class="rend-fila">
                      <span class="rend-nombre">{{ a.actividad }}</span>
                      <span class="col-num">{{ a.duracion }}</span>
                      <span class="col-num">{{ a.rendimiento }}</span>
                    </div>
                  </div>
                </div>
                <div class="rend-tabla rend-tabla-especialidad">
                  <div class="rend-fila rend-cabecera">
                    <span>Especialidad</span>
                    <span class="col-num">Cirugías por día</span>
                  </div>
                  <div class="rend-cuerpo">
                    <div v-for="e in rendimientoEspecialidades" :key="e.especialidad" class="rend-fila">
                      <span class="rend-nombre">{{ e.especialidad }}</span>
                      <span class="col-num">{{ e.cirugias }}</span>
                    </div>
                  </div>
                </div>
              </div>
              <ul class="rend-notas">
                <li>Cirugías por día: rendimiento diario en horario institucional, para las especialidades con mayor tiempo de cirugía.</li>
                <li>En los establecimientos de alta complejidad de la red e institutos, se evalúa según ocupación.</li>
              </ul>
            </div>

            <p class="dotacion-fuente">Fuente: {{ fuenteDotacion }}</p>
          </div>
        </section>

        <div v-if="cargandoRecintos" class="aviso-estado"><i class="fa-solid fa-spinner fa-spin"></i> Cargando recintos…</div>
        <div v-else-if="recintos.length === 0" class="aviso-estado">
          Este proyecto no tiene prestaciones seleccionadas. Elígelas primero en la pantalla de Prestaciones.
        </div>

        <section v-else class="rrhh-panel">
          <template v-for="recinto in recintos" :key="recinto.id">
            <div class="recinto-card">
              <div class="recinto-title recinto-title-toggle" @click="toggleRecinto(recinto.id)">
                <span><i class="fa-solid fa-hospital-user"></i> {{ recinto.nombre }}</span>
                <i class="fa-solid" :class="abiertos[recinto.id] ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
              </div>

              <div v-show="abiertos[recinto.id]">
                <!-- Perfiles: un clic agrega la fila, otro clic la quita -->
                <div class="perfiles-chips">
                  <button
                    v-for="c in categorias"
                    :key="c.id"
                    type="button"
                    class="chip-perfil"
                    :class="{ activo: tieneGrupo(recinto.id, c.nombre) }"
                    :aria-pressed="tieneGrupo(recinto.id, c.nombre)"
                    @click="togglePerfil(recinto.id, c.nombre)"
                  >{{ c.nombre }}</button>
                  <button type="button" class="chip-perfil chip-nuevo" @click="agregarPerfilNuevo(recinto.id)">
                    <i class="fa-solid fa-plus"></i> Perfil nuevo
                  </button>
                </div>

                <div class="tabla-scroll">
                  <table class="tabla-rrhh">
                    <thead>
                      <tr>
                        <th>
                          <span class="th-con-info">
                            <span>Perfil</span>
                            <InfoTip titulo="Perfil" flotante>
                              Tipo de profesional o técnico que trabaja con el equipamiento del recinto (por ejemplo, cirujano/a, anestesiólogo/a o arsenalera/o).
                            </InfoTip>
                          </span>
                        </th>
                        <th>
                          <span class="th-con-info">
                            <span>Cantidad de personas</span>
                            <InfoTip titulo="Cantidad de personas" flotante>
                              Número de personas de este perfil disponibles en el recinto.
                            </InfoTip>
                          </span>
                        </th>
                        <th>
                          <span class="th-con-info">
                            <span>Jornada semanal (hrs)</span>
                            <InfoTip titulo="Jornada semanal" flotante>
                              Horas contratadas por persona a la semana: 44, 33, 22 u 11 horas.
                            </InfoTip>
                          </span>
                        </th>
                        <th>
                          <span class="th-con-info">
                            <span>Semanas efectivas al año</span>
                            <InfoTip titulo="Semanas efectivas al año" flotante>
                              Semanas que cada persona trabaja efectivamente en el año, descontando vacaciones, feriados y permisos. Valor de referencia: 48 (entre 1 y 52).
                            </InfoTip>
                          </span>
                        </th>
                        <th>
                          <span class="th-con-info">
                            <span>% de jornada asignada al equipo</span>
                            <InfoTip titulo="% de jornada asignada al equipo (δᵣ)" flotante>
                              Fracción de la jornada dedicada a este equipo o servicio. 100 % indica personal dedicado exclusivamente al equipo;
                              menos de 100 %, que comparte su jornada con otras funciones (otros servicios, docencia, gestión o turnos en otra unidad).
                              Entre 1 y 100 %.
                            </InfoTip>
                          </span>
                        </th>
                        <th>
                          <span class="th-con-info">
                            <span>Horas disponibles al año</span>
                            <InfoTip titulo="Horas disponibles al año" flotante izquierda>
                              Personas × jornada semanal × semanas efectivas × % de jornada. Se compara con las horas que piden las prestaciones para saber si el personal alcanza.
                            </InfoTip>
                          </span>
                        </th>
                        <th></th>
                      </tr>
                      <tr v-if="dotacion[recinto.id].length > 0" class="fila-aplicar">
                        <th class="aplicar-etiqueta">Mismo valor para todos</th>
                        <th>
                          <div class="aplicar-celda">
                            <input v-model.number="masivo[recinto.id].personas" type="number" min="0" step="1" class="input-dotacion input-mini" placeholder="0" @keydown.enter.prevent="aplicarATodos(recinto.id, 'personas')" />
                            <button type="button" class="btn-aplicar" @click="aplicarATodos(recinto.id, 'personas')">Aplicar</button>
                          </div>
                        </th>
                        <th>
                          <div class="aplicar-celda">
                            <select v-model.number="masivo[recinto.id].jornada" class="input-dotacion input-mini" @keydown.enter.prevent="aplicarATodos(recinto.id, 'jornada')">
                              <option v-for="h in jornadasSemanales" :key="h" :value="h">{{ h }}</option>
                            </select>
                            <button type="button" class="btn-aplicar" @click="aplicarATodos(recinto.id, 'jornada')">Aplicar</button>
                          </div>
                        </th>
                        <th>
                          <div class="aplicar-celda">
                            <input v-model.number="masivo[recinto.id].semanas" type="number" min="1" max="52" step="0.5" class="input-dotacion input-mini" placeholder="48" @keydown.enter.prevent="aplicarATodos(recinto.id, 'semanas')" />
                            <button type="button" class="btn-aplicar" @click="aplicarATodos(recinto.id, 'semanas')">Aplicar</button>
                          </div>
                        </th>
                        <th>
                          <div class="aplicar-celda">
                            <input v-model.number="masivo[recinto.id].porcentaje" type="number" min="1" max="100" step="1" class="input-dotacion input-mini" placeholder="100" @keydown.enter.prevent="aplicarATodos(recinto.id, 'porcentaje')" />
                            <button type="button" class="btn-aplicar" @click="aplicarATodos(recinto.id, 'porcentaje')">Aplicar</button>
                          </div>
                        </th>
                        <th></th>
                        <th></th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-if="dotacion[recinto.id].length === 0">
                        <td colspan="7" class="fila-vacia">Elige los perfiles de este recinto con los botones de arriba.</td>
                      </tr>
                      <tr v-for="(g, i) in dotacion[recinto.id]" :key="g.uid">
                        <td class="td-perfil">{{ g.tipo }}</td>
                        <td><input v-model.number="g.personas" type="number" min="0" step="1" class="input-dotacion" placeholder="0" /></td>
                        <td>
                          <select v-model.number="g.jornada" class="input-dotacion">
                            <option v-for="h in jornadasSemanales" :key="h" :value="h">{{ h }}</option>
                          </select>
                        </td>
                        <td><input v-model.number="g.semanas" type="number" min="1" max="52" step="0.5" class="input-dotacion" placeholder="48" /></td>
                        <td><input v-model.number="g.porcentaje" type="number" min="1" max="100" step="1" class="input-dotacion" placeholder="100" /></td>
                        <td class="td-calculado"><span class="chip-minutos">{{ formatoHoras(horasGrupo(g)) }}</span></td>
                        <td><button class="btn-mini btn-quitar" type="button" title="Quitar este perfil" @click="quitarGrupo(recinto.id, i)"><i class="fa-solid fa-trash"></i></button></td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>

          </template>

        </section>

        <section class="acciones-finales">
          <button class="btn-secundario" @click="router.push(`/resultados/${proyectoId}`)">
            <i class="fa-solid fa-arrow-left"></i> Volver a Resultados
          </button>
          <div class="acciones-derecha">
            <BotonGuardar class="btn-principal" :cargando="guardando" :disabled="recintos.length === 0" @click="guardarYContinuar(true)">
              Guardar y seguir <i class="fa-solid fa-arrow-right"></i>
            </BotonGuardar>
          </div>
        </section>
      </main>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import AppLayout from '@/layouts/AppLayout.vue'
import BotonGuardar from '@/components/ui/BotonGuardar.vue'
import InfoTip from '@/components/ui/InfoTip.vue'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()

const API = import.meta.env.VITE_API_BASE

const nombreProyectoActivo = ref('')
const proyectoId = ref(null)

// Perfiles de RRHH: vienen de la tabla EPHAC_Perfil_RRHH
const categorias = ref([])

const jornadasSemanales = [44, 33, 22, 11]

// Valores por defecto del modelo (semanas efectivas al año y % de jornada)
const SEMANAS_DEFECTO = 48
const PORCENTAJE_DEFECTO = 100

// Recintos del proyecto: solo los de las prestaciones seleccionadas
const recintos = ref([])
const cargandoRecintos = ref(true)

// Grupos de RRHH, fila "Mismo valor para todos" y abierto/cerrado, por recinto
const dotacion = ref({})
const masivo = ref({})
const abiertos = ref({})
// ---------- Dotación sugerida (datos de referencia del estudio) ----------
const dotacionAbierta = ref(false)

// Filas de la tabla: un perfil por fila
const perfilesDotacion = ['Médico cirujano', 'Anestesista', 'Arsenalera', 'Enfermera', 'TENS', 'Cardiólogo', 'Hemodinamista', 'Nefrólogo', 'Tecnólogo médico']

// Columnas: una por recinto.
// 'entero': pabellones, personas redondeadas hacia arriba (1,86 → 2).
// 'decimal': UCI y UTI, promedio por prestación con 2 decimales; el total viene del estudio.
const columnasDotacion = [
  { especialidad: 'Oftalmología', grupo: 'Oftalmología', recinto: 'Pabellón menor', tipo: 'entero',
    valores: { 'Médico cirujano': 1.86, 'Anestesista': 0.91, 'Arsenalera': 0.98 } },
  { especialidad: 'Oftalmología', grupo: 'Oftalmología', recinto: 'Pabellón mayor', tipo: 'entero',
    valores: { 'Médico cirujano': 1.94, 'Anestesista': 0.97, 'Arsenalera': 1.00 } },
  { especialidad: 'Gastroenterología', grupo: 'Gastroenterología', recinto: 'Pabellón menor', tipo: 'entero',
    valores: { 'Médico cirujano': 1.84, 'Anestesista': 0.95, 'Arsenalera': 1.00 } },
  { especialidad: 'Gastroenterología', grupo: 'Gastroenterología', recinto: 'Pabellón mayor', tipo: 'entero',
    valores: { 'Médico cirujano': 2.53, 'Anestesista': 1.00, 'Arsenalera': 0.99 } },
  { especialidad: 'UCI y UTI', grupo: 'UPC', recinto: 'Cubículo UCI', nota: '12 de 26 prestaciones con dato', tipo: 'decimal', total: 3.83, medicos: 1.75,
    valores: { 'Médico cirujano': 0.67, 'Anestesista': 0.25, 'Cardiólogo': 0.33, 'Hemodinamista': 0.33, 'Nefrólogo': 0.17, 'Enfermera': 0.67, 'TENS': 0.92, 'Tecnólogo médico': 0.33, 'Arsenalera': 0.17 } },
  { especialidad: 'UCI y UTI', grupo: 'UPC', recinto: 'Cubículo UTI', nota: '7 de 18 prestaciones con dato', tipo: 'decimal', total: 2.71, medicos: 1.43,
    valores: { 'Médico cirujano': 0.86, 'Anestesista': 0.29, 'Nefrólogo': 0.29, 'Enfermera': 0.57, 'TENS': 0.57, 'Arsenalera': 0.14 } },
]

// Filtro: una especialidad a la vez (parte en la primera) y al final la sección Rendimiento
const filtrosDotacion = [...new Set(columnasDotacion.map(c => c.especialidad)), 'Rendimiento']
// Secciones que no muestran la tabla de personas por recinto
const seccionesEspeciales = ['UCI y UTI', 'Rendimiento']
const fuenteDotacion = computed(() => filtroDotacion.value === 'Rendimiento'
  ? 'MINSAL, RPE N.º 32 «Cirugías Mayores y Mayores Ambulatorias».'
  : 'FONASA, Catálogo de Prestaciones V3.0 (diciembre 2017).')
const filtroDotacion = ref(filtrosDotacion[0])
const columnasVisibles = computed(() => columnasDotacion.filter(c => c.especialidad === filtroDotacion.value))
// Solo los perfiles que tienen dato en alguna de las columnas visibles
const perfilesVisibles = computed(() => perfilesDotacion.filter(p => columnasVisibles.value.some(c => c.valores[p] !== undefined)))
// Agrupa columnas seguidas del mismo grupo para la primera fila del encabezado
const gruposVisibles = computed(() => columnasVisibles.value.reduce((grupos, c) => {
  const ultimo = grupos[grupos.length - 1]
  if (ultimo && ultimo.grupo === c.grupo) ultimo.span++
  else grupos.push({ grupo: c.grupo, span: 1 })
  return grupos
}, []))

// Detalle de UCI y UTI: prestaciones y perfiles según el catálogo FONASA 2017
const PERFILES_CARDIO = ['1 Cardiólogo', '1 Hemodinamista', '1 Enfermera', '1 Tecnólogo médico']
const PRESTACIONES_UPC = {
  '1701014': { nombre: 'Instalación de catéter Swan-Ganz o similar', perfiles: [...PERFILES_CARDIO, '2 TENS'] },
  '1701037': { nombre: 'Punción subclavia o yugular con catéter (CVC)', perfiles: [...PERFILES_CARDIO, '2 TENS'] },
  '1701035': { nombre: 'Colocación de sonda marcapaso transitorio', perfiles: [...PERFILES_CARDIO, '1 TENS'] },
  '1701011': { nombre: 'Sondeo cardíaco izquierdo y derecho', perfiles: [...PERFILES_CARDIO, '2 TENS'] },
  '1302072': { nombre: 'Traqueostomía', perfiles: ['2 Cirujanos', '1 Anestesista', '1 Arsenalera'] },
  '1901126': { nombre: 'Instalación de catéter para peritoneodiálisis', perfiles: ['2 Cirujanos', '1 Anestesista', '1 Arsenalera'] },
  '1707027': { nombre: 'Broncoaspiración por sonda traqueobronquial', perfiles: ['1 Cirujano', '1 Anestesista', '1 Enfermera'] },
  '1901028': { nombre: 'Hemodiálisis con bicarbonato (incluye traslado)', perfiles: ['1 Nefrólogo', '1 Enfermera', '1 TENS'] },
  '1901025': { nombre: 'Peritoneodiálisis por sesión', perfiles: ['1 Nefrólogo', '1 Enfermera', '1 TENS'] },
  '1707021': { nombre: 'Laringotraqueobroncoscopía con fibroscopio', perfiles: ['1 Cirujano', '1 Enfermera'] },
  '1701045': { nombre: 'Ecocardiograma bidimensional Doppler color', perfiles: ['1 Cirujano', '1 TENS'] },
  '1101003': { nombre: 'Punción lumbar', perfiles: ['1 Cirujano', '1 TENS'] },
  '404004':  { nombre: 'Ecografía como apoyo a cirugía o procedimiento', perfiles: ['Multiespecialidad'] },
}
const conCodigos = codigos => codigos.map(codigo => ({ codigo, ...PRESTACIONES_UPC[codigo] }))
const detalleUPC = [
  {
    recinto: 'Cubículo UCI',
    resumen: 'Prestaciones con personal en FONASA',
    prestaciones: conCodigos(['1701014', '1701037', '1701035', '1701011', '1302072', '1901126', '1707027', '1901028', '1901025', '1707021', '1701045', '1101003', '404004']),
  },
  {
    recinto: 'Cubículo UTI',
    resumen: 'Prestaciones con personal en FONASA',
    prestaciones: conCodigos(['1901126', '1707027', '1901028', '1901025', '1707021', '1701045', '1101003', '404004']),
  },
]

// Rendimiento quirúrgico (MINSAL, RPE N.º 32)
const rendimientoActividades = [
  { actividad: 'Cirugía menor por hora de médico', duracion: '30 min', rendimiento: '2 cirugías menores por hora de cirujano' },
  { actividad: 'Cirugía mayor por hora de pabellón', duracion: '120 min', rendimiento: '0,5 cirugía mayor por hora de pabellón' },
  { actividad: 'Horas de cirujano por cirugía mayor', duracion: '120 min × 2 cirujanos', rendimiento: '0,25 cirugía mayor por hora de cirujano' },
  { actividad: 'Cirugía ambulatoria por hora de pabellón', duracion: '60 min', rendimiento: '1 cirugía ambulatoria por hora de pabellón' },
  { actividad: 'Horas de cirujano por cirugía ambulatoria', duracion: '60 min × 2 cirujanos', rendimiento: '0,5 cirugía ambulatoria por hora de cirujano' },
  { actividad: 'Cirugía obstétrica por hora de pabellón', duracion: '60 min', rendimiento: '1 cirugía obstétrica por hora de pabellón' },
  { actividad: 'Horas de obstetra por cirugía obstétrica', duracion: '60 min', rendimiento: '1 cirugía obstétrica por hora de obstetra' },
]
const rendimientoEspecialidades = [
  { especialidad: 'Cirugía general', cirugias: '3 a 5' },
  { especialidad: 'Cirugía cardiovascular', cirugias: '2 a 3' },
  { especialidad: 'Cirugía máxilofacial', cirugias: '3 a 5' },
  { especialidad: 'Cirugía de tórax', cirugias: '2 a 3' },
  { especialidad: 'Traumatología', cirugias: '3 a 5' },
  { especialidad: 'Neurocirugía', cirugias: '2 a 3' },
  { especialidad: 'Otorrinolaringología', cirugias: '3 a 5' },
  { especialidad: 'Oftalmología', cirugias: '3 a 5' },
  { especialidad: 'Obstetricia y ginecología', cirugias: '3 a 5' },
  { especialidad: 'Ginecología', cirugias: '3 a 5' },
  { especialidad: 'Urología', cirugias: '3 a 5' },
  { especialidad: 'Odontología', cirugias: '3 a 5' },
  { especialidad: 'Resto de especialidades', cirugias: '3 a 5' },
]

function entero(x) { return Math.ceil(Number(x) - 1e-9) }
function decimal(x) { return Number(x).toLocaleString('es-CL', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }
function valorDotacion(c, x) {
  if (x === undefined) return '—'
  return c.tipo === 'entero' ? entero(x) : decimal(x)
}
function totalDotacion(c) {
  if (c.tipo === 'decimal') return decimal(c.total)
  return Object.values(c.valores).reduce((s, x) => s + entero(x), 0)
}

function valoresMasivos() {
  return { personas: null, jornada: 44, semanas: SEMANAS_DEFECTO, porcentaje: PORCENTAJE_DEFECTO }
}

// Lee los recintos del proyecto (misma fuente que Tiempos por prestación)
async function cargarRecintos() {
  const uid = authStore.usuarioId
  if (!proyectoId.value || !uid) return
  try {
    const resp = await fetch(`${API}/rrhh.php?action=planilla_a&proyecto_id=${Number(proyectoId.value)}&usuario_id=${uid}`)
    const data = await resp.json()
    if (!resp.ok || !data.ok) { alert(data.error || 'No se pudieron cargar los recintos del proyecto.'); return }
    recintos.value = data.datos.recintos.map(r => ({ id: r.id, nombre: r.nombre }))
    for (const r of recintos.value) {
      dotacion.value[r.id] = []
      masivo.value[r.id] = valoresMasivos()
      abiertos.value[r.id] = true
    }
  } catch (e) {
    alert('Error de conexión al cargar los recintos del proyecto.')
  }
}

function toggleRecinto(id) {
  abiertos.value[id] = !abiertos.value[id]
}

let uidSeq = 1

// ¿El recinto ya tiene una fila para este perfil?
function tieneGrupo(recintoId, nombre) {
  return dotacion.value[recintoId].some(o => o.tipo === nombre)
}

// Posición del perfil en el catálogo (las filas siguen el orden de los botones)
function posicionPerfil(nombre) {
  const i = categorias.value.findIndex(c => c.nombre === nombre)
  return i === -1 ? categorias.value.length : i
}


// Compara nombres sin tildes, mayúsculas, espacios de más ni terminación de género:
// "Psicólogo" = "psicologo", "Cirujano/a" = "cirujano", "Enfermera/o" = "enfermera"
function normalizarNombre(t) {
  return String(t)
    .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .replace(/\s*\/\s*(a|o|as|os)\b/g, '')
    .replace(/\s*\((a|o)\)/g, '')
    .trim().replace(/\s+/g, ' ')
}

function nuevaFila(nombre) {
  return {
    uid: uidSeq++,
    tipo: nombre,
    personas: 0,
    jornada: 44,
    semanas: SEMANAS_DEFECTO,
    porcentaje: PORCENTAJE_DEFECTO,
  }
}

// Agrega la fila del perfil respetando el orden de los botones
function agregarFila(recintoId, nombre) {
  const filas = dotacion.value[recintoId]
  const pos = posicionPerfil(nombre)
  const i = filas.findIndex(o => posicionPerfil(o.tipo) > pos)
  if (i === -1) filas.push(nuevaFila(nombre))
  else filas.splice(i, 0, nuevaFila(nombre))
}

// Un clic en un perfil: si no está, agrega su fila; si está, la quita
function togglePerfil(recintoId, nombre) {
  const filas = dotacion.value[recintoId]
  const i = filas.findIndex(o => o.tipo === nombre)
  if (i === -1) {
    agregarFila(recintoId, nombre)
    return
  }
  quitarGrupo(recintoId, i)
}

// "Aplicar a todo": copia el valor de la fila de arriba en todas las filas del recinto
function aplicarATodos(recintoId, campo) {
  const valor = masivo.value[recintoId][campo]
  if (valor === null || valor === '' || Number.isNaN(Number(valor))) {
    alert('Escribe primero el valor que quieres aplicar.')
    return
  }
  dotacion.value[recintoId].forEach(g => { g[campo] = Number(valor) })
}

// Quita la fila; si ya tiene personas ingresadas pide confirmación
function quitarGrupo(recintoId, i) {
  const g = dotacion.value[recintoId][i]
  if ((Number(g.personas) || 0) > 0 && !window.confirm(`¿Quitar «${g.tipo}» de este recinto? Se pierden sus datos.`)) return
  dotacion.value[recintoId].splice(i, 1)
}

// Horas disponibles al año = personas × horas semanales × semanas efectivas × (% / 100)
function horasGrupo(g) {
  return (Number(g.personas) || 0) * (Number(g.jornada) || 0) * (Number(g.semanas) || 0) * ((Number(g.porcentaje) || 0) / 100)
}
function formatoHoras(h) { return Math.round(h).toLocaleString('es-CL') }

// Carga la lista de perfiles desde la base
async function cargarPerfiles() {
  const uid = authStore.usuarioId
  if (!uid) return
  try {
    const resp = await fetch(`${API}/rrhh.php?action=perfiles&usuario_id=${uid}`)
    const data = await resp.json()
    if (!resp.ok || !data.ok) {
      alert(data.error || 'No se pudo cargar la lista de perfiles.')
      return
    }
    categorias.value = data.datos.perfiles
  } catch (e) {
    alert('Error de conexión al cargar la lista de perfiles.')
  }
}

// Crea un perfil nuevo en la base; devuelve {id, nombre} o null si falla
async function crearPerfil(nombre) {
  const uid = authStore.usuarioId
  try {
    const resp = await fetch(`${API}/rrhh.php?action=perfil_agregar`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ usuario_id: uid, nombre }),
    })
    const data = await resp.json()
    if (!resp.ok || !data.ok) {
      alert(data.error || 'No se pudo agregar el perfil.')
      return null
    }
    const perfil = data.datos.perfil
    if (!categorias.value.some(c => c.id === perfil.id)) categorias.value.push(perfil)
    if (!data.datos.creado) alert(`El perfil «${perfil.nombre}» ya existía; se usará ese.`)
    return perfil
  } catch (e) {
    alert('Error de conexión al agregar el perfil.')
    return null
  }
}

// "+ Perfil nuevo": pide el nombre; si ya existe (aunque cambien tildes o mayúsculas) usa ese,
// si no, lo crea en el catálogo. Después agrega su fila.
async function agregarPerfilNuevo(recintoId) {
  const escrito = window.prompt('Nombre del perfil nuevo (por ejemplo: Técnico/a Paramédico/a):')
  if (escrito === null) return
  const nombre = escrito.trim().replace(/\s+/g, ' ')
  if (!nombre) return

  let perfil = categorias.value.find(c => normalizarNombre(c.nombre) === normalizarNombre(nombre))
  if (perfil) {
    alert(`El perfil «${perfil.nombre}» ya existe; se usará ese.`)
  } else {
    perfil = await crearPerfil(nombre)
    if (!perfil) return
  }

  if (tieneGrupo(recintoId, perfil.nombre)) {
    alert(`El perfil «${perfil.nombre}» ya está en este recinto.`)
    return
  }
  agregarFila(recintoId, perfil.nombre)
}

// Carga la dotación guardada del proyecto
async function cargarDotacion() {
  const uid = authStore.usuarioId
  if (!proyectoId.value || !uid) return
  try {
    const resp = await fetch(`${API}/rrhh.php?action=obtener&proyecto_id=${Number(proyectoId.value)}&usuario_id=${uid}`)
    const data = await resp.json()
    if (!resp.ok || !data.ok) {
      alert(data.error || 'No se pudo cargar la dotación de RRHH.')
      return
    }
    const nueva = {}
    for (const r of recintos.value) nueva[r.id] = []
    for (const g of data.datos.grupos) {
      if (!nueva[g.recinto_id]) continue
      nueva[g.recinto_id].push({
        uid: uidSeq++,
        tipo: g.tipo_rrhh,
        personas: g.cantidad_personas,
        jornada: g.jornada_semanal,
        semanas: g.semanas_efectivas,
        porcentaje: Math.round(g.fraccion_jornada * 1000) / 10,
      })
    }
    dotacion.value = nueva
  } catch (e) {
    alert('Error de conexión al cargar la dotación de RRHH.')
  }
}

// Guarda la dotación de todos los recintos.
// Con seguir = true pasa a la pantalla de tiempos por prestación.
const guardando = ref(false)
async function guardarYContinuar(seguir = false) {
  const uid = authStore.usuarioId
  if (guardando.value) return
  if (!proyectoId.value || !uid) {
    alert('No hay un proyecto activo o una sesión iniciada.')
    return
  }
  const grupos = []
  for (const r of recintos.value) {
    for (const g of dotacion.value[r.id]) {
      const semanas = Number(g.semanas)
      const porcentaje = Number(g.porcentaje)
      if (!(semanas > 0 && semanas <= 52)) {
        alert(`Las semanas efectivas de «${g.tipo}» en «${r.nombre}» deben estar entre 1 y 52.`)
        return
      }
      if (!(porcentaje > 0 && porcentaje <= 100)) {
        alert(`El % de jornada de «${g.tipo}» en «${r.nombre}» debe estar entre 1 y 100.`)
        return
      }
      grupos.push({
        recinto_id: r.id,
        tipo_rrhh: g.tipo,
        cantidad_personas: Number(g.personas) || 0,
        jornada_semanal: Number(g.jornada),
        semanas_efectivas: semanas,
        fraccion_jornada: Math.round(porcentaje * 10) / 1000,
      })
    }
  }
  guardando.value = true
  try {
    const resp = await fetch(`${API}/rrhh.php?action=guardar`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ proyecto_id: Number(proyectoId.value), usuario_id: uid, grupos }),
    })
    const data = await resp.json()
    if (!resp.ok || !data.ok) {
      alert(data.error || 'No se pudo guardar la dotación de RRHH.')
      return
    }
    if (seguir) await router.push(`/tiempos-prestacion/${proyectoId.value}`)
    else alert('Dotación de RRHH guardada correctamente.')
  } catch (e) {
    alert('Error de conexión al guardar la dotación de RRHH.')
  } finally {
    guardando.value = false
  }
}

function volverAtras() {
  router.back()
}

function cerrarSesion() {
  authStore.logout()
  router.push('/login')
}

onMounted(async () => {
  nombreProyectoActivo.value = localStorage.getItem('ephdem_nombre_proyecto_activo') || 'Desconocido'
  proyectoId.value = route.params.proyectoId || localStorage.getItem('ephdem_proyecto_activo')
  // Primero los perfiles, para que la dotación guardada tenga su lista de opciones
  try {
    await cargarPerfiles()
    await cargarRecintos()
    await cargarDotacion()
  } finally {
    cargandoRecintos.value = false
  }
})
</script>

<style lang="scss" scoped>
@import '@/assets/styles/variables';

.hero { background: $color-secundario; position: relative; padding: 38px 48px; overflow: hidden; text-align: center; }
.hero-compact { padding: 28px 48px; }
.hero-bg { position: absolute; inset: 0; background: url('@/assets/img/mac.jpg') center/cover no-repeat; }
.hero-content { position: relative; z-index: 2; display: flex; flex-direction: column; align-items: center; gap: 10px; }
.hero-tag { font-size: 12px; color: rgba(255,255,255,0.35); letter-spacing: 2.5px; text-transform: uppercase; }
.hero-title { font-size: 26px; font-weight: 500; color: #fff; margin: 0; }
.hero-sub { font-size: 14px; color: rgba(255,255,255,0.6); max-width: 700px; line-height: 1.5; margin: 0; }

.rrhh-page { background: $color-fondo; flex: 1; }
.rrhh-content { max-width: 1480px; margin: 32px auto 48px auto; padding: 0 20px; display: flex; flex-direction: column; gap: 24px; }

.nav-bar { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 10px; }
.nav-buttons { display: flex; gap: 10px; }
.session-badge { display: flex; align-items: center; gap: 8px; padding: 6px 14px 6px 10px; background: rgba(0,60,88,0.06); border: 1.5px solid rgba(0,60,88,0.18); border-radius: 999px; color: $color-primario; font-size: 0.88rem; font-weight: 600; }
.session-nombre { white-space: nowrap; }
.btn-logout { background: none; border: none; color: $color-primario; cursor: pointer; padding: 2px 4px; opacity: 0.7; &:hover { opacity: 1; color: #c62828; } }
.btn-back { background: $color-primario; color: #fff; border: 1px solid $color-primario; border-radius: 999px; padding: 6px 12px; font-weight: 600; cursor: pointer; &:hover { background: mix(#fff, $color-primario, 6%); } }

.section-title { font-size: 1.6rem; font-weight: 700; color: $color-primario; margin: 0 0 6px; }
.proyecto-activo-badge { display: inline-flex; align-items: center; align-self: flex-start; background: rgba(0,60,88,0.05); border-radius: 6px; padding: 6px 12px; border: 1px solid rgba(0,60,88,0.1); }
.badge-label { font-size: 0.75rem; font-weight: 600; text-transform: uppercase; color: rgba(0,60,88,0.6); margin-right: 8px; }
.badge-name { font-size: 0.95rem; font-weight: 700; color: $color-primario; }

.instruccion-indicator { display: flex; align-items: center; gap: 10px; background: rgba(0,60,88,0.06); border: 1px solid rgba(0,60,88,0.14); border-radius: 10px; padding: 10px 16px; }
.instruccion-icon-circle { color: $color-primario; font-size: 1.4rem; flex: 0 0 auto; }
.instruccion-texto { font-size: 1rem; color: $color-primario; line-height: 1.6; }

.rrhh-panel { display: flex; flex-direction: column; gap: 20px; }

/* Tarjeta de recinto */
.recinto-card { background: #fff; border-radius: 12px; border: 1px solid #e5e7eb; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); overflow: hidden; }
.recinto-title { display: flex; align-items: center; gap: 10px; background: #fff; padding: 14px 20px; font-size: 1.1rem; font-weight: 700; color: $color-primario; border-bottom: 1px solid #e5e7eb; }
/* Botones de perfiles */
.perfiles-chips { display: flex; flex-wrap: wrap; gap: 8px; padding: 14px 20px; }
.chip-perfil {
  background: #fff; color: $color-primario; border: 1.5px solid #7fc8e8; border-radius: 999px;
  padding: 6px 14px; font-size: 0.88rem; font-weight: 600; cursor: pointer;
  &:hover { background: #e4eff6; }
  &.activo { background: $color-primario; color: #fff; border-color: $color-primario; }
  &:focus-visible { outline: none; box-shadow: 0 0 0 3px rgba(42,159,214,0.3); }
}
.chip-nuevo { border-style: dashed; color: rgba(0,60,88,0.75); }

/* Fila "Mismo valor para todos" */
.tabla-rrhh .fila-aplicar th { background: #eef5fa; padding: 8px 16px; font-weight: 600; }
.aplicar-etiqueta { font-size: 0.8rem; color: rgba(0,60,88,0.75); text-align: center; }
.aplicar-celda { display: flex; gap: 6px; align-items: center; }
.input-dotacion.input-mini { padding: 6px 8px; font-size: 0.85rem; min-width: 0; }
.btn-aplicar {
  flex: 0 0 auto; background: rgba(0,60,88,0.08); color: $color-primario; border: 1px solid rgba(0,60,88,0.2);
  border-radius: 8px; padding: 6px 8px; font-size: 0.78rem; font-weight: 600; cursor: pointer; white-space: nowrap;
  &:hover { background: rgba(0,60,88,0.16); }
}
.td-perfil { text-align: center; font-weight: 700; color: $color-primario; }

.recinto-title-toggle { justify-content: space-between; cursor: pointer; user-select: none; &:hover { background: #e4eff6; } }

/* Tabla a ancho completo de la tarjeta */
.tabla-scroll { overflow-x: auto; border-top: 1px solid #d1d5db; }
.tabla-rrhh { width: 100%; min-width: 1000px; table-layout: fixed; border-collapse: separate; border-spacing: 0; }
/* Título y "i" juntos: el texto puede ocupar dos líneas y la "i" queda a su derecha, centrada */
.th-con-info { display: flex; align-items: center; justify-content: center; gap: 6px; text-align: center; line-height: 1.3; }
.th-con-info .infotip { margin-left: 0; flex: 0 0 auto; }
.tabla-rrhh th { background: #ddeaf4; color: $color-primario; font-size: 0.85rem; font-weight: 700; padding: 12px 10px; text-align: left; }
.tabla-rrhh td { padding: 12px 16px; border-bottom: 1px solid $color-borde; font-size: 0.9rem; vertical-align: middle; }
.tabla-rrhh tbody tr:nth-child(odd) td { background: #f8fbfd; }
.tabla-rrhh tbody tr:nth-child(even) td { background: #f0f6fb; }
.tabla-rrhh tbody tr:last-child td { border-bottom: none; }

/* Anchos de columna: perfil, personas, jornada, semanas, % jornada, horas al año, quitar */
.tabla-rrhh th:nth-child(1) { width: 14%; text-align: center; }
.tabla-rrhh th:nth-child(2) { width: 15%; text-align: center; }
.tabla-rrhh th:nth-child(3) { width: 15%; text-align: center; }
.tabla-rrhh th:nth-child(4) { width: 16%; text-align: center; }
.tabla-rrhh th:nth-child(5) { width: 18%; text-align: center; }
.tabla-rrhh th:nth-child(6) { width: 16%; text-align: center; }
.tabla-rrhh th:nth-child(7) { width: 6%; }

.btn-mini { background: rgba(0,60,88,0.08); color: $color-primario; border: 1px solid rgba(0,60,88,0.2); border-radius: 8px; padding: 6px 12px; font-weight: 600; font-size: 0.85rem; cursor: pointer; &:hover { background: rgba(0,60,88,0.16); } }
.btn-mini.btn-quitar { background: transparent; border-color: transparent; color: #9ca3af; &:hover { color: #c62828; background: rgba(198,40,40,0.08); } }
.fila-vacia { text-align: center; color: $color-texto-secundario; padding: 14px; }

/* Casillas */
.input-dotacion {
  width: 100%;
  padding: 10px 12px;
  border: 1.5px solid #7fc8e8;
  border-radius: 8px;
  font-size: 0.95rem;
  text-align: center;
  background: #fff;
  box-sizing: border-box;
  &:focus { outline: none; border-color: #2a9fd6; box-shadow: 0 0 0 3px rgba(42,159,214,0.15); }
}

.tabla-rrhh td select.input-dotacion { text-align: center; text-align-last: center; }

.td-calculado { text-align: center; }
.chip-minutos {
  display: block;
  padding: 10px 12px;
  box-sizing: border-box;
  text-align: center;
  background: #ddeaf4;
  color: $color-primario;
  border: 1.5px solid #b8d0ef;
  border-radius: 8px;
  font-size: 0.95rem;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}
.acciones-derecha { display: flex; align-items: center; gap: 10px; }
.acciones-finales { display: flex; align-items: center; justify-content: space-between; background: #fff; border-radius: 14px; padding: 16px 20px; border: 1px solid $color-borde; box-shadow: 0 10px 22px $color-sombra-suave; }
.btn-principal { background: $color-primario; color: #fff; border: none; border-radius: 10px; padding: 12px 20px; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 8px; &:hover { opacity: 0.9; } &:disabled { opacity: 0.5; cursor: not-allowed; }}
.btn-secundario { background: rgba(0,60,88,0.08); color: $color-primario; border: 1px solid rgba(0,60,88,0.2); border-radius: 10px; padding: 12px 20px; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 8px; &:hover { background: rgba(0,60,88,0.14); } }

.aviso-estado { background: #fff; border: 1px solid $color-borde; border-radius: 12px; padding: 24px; text-align: center; color: $color-texto-secundario; }

/* Dotación sugerida */
.dotacion-sugerida { display: flex; flex-direction: column; gap: 10px; }
.dotacion-toggle {
  display: flex; align-items: center; gap: 10px; align-self: flex-start;
  padding: 10px 18px; border: 1.5px solid $color-primario; border-radius: 999px;
  background: rgba(0,60,88,0.06); color: $color-primario; font-family: inherit; font-weight: 700; font-size: 0.95rem; cursor: pointer;
  &:hover { background: rgba(0,60,88,0.12); }
  &:focus-visible { outline: none; box-shadow: 0 0 0 3px rgba(42,159,214,0.3); }
}
.dotacion-icono { font-size: 1rem; }
.dotacion-chevron { font-size: 0.8rem; opacity: 0.6; margin-left: 6px; }
.dotacion-panel { background: #fff; border: 1px solid $color-borde; border-radius: 12px; padding: 16px 20px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); display: flex; flex-direction: column; gap: 12px; }
.dotacion-desc { margin: 0; font-size: 0.88rem; color: $color-texto-secundario; line-height: 1.5; }
.dotacion-filtros { display: flex; flex-wrap: wrap; gap: 8px; }
.chip-filtro {
  background: #fff; color: $color-primario; border: 1.5px solid #7fc8e8; border-radius: 999px;
  padding: 5px 14px; font-family: inherit; font-size: 0.85rem; font-weight: 600; cursor: pointer;
  &:hover { background: #e4eff6; }
  &.activo { background: $color-primario; color: #fff; border-color: $color-primario; }
  &:focus-visible { outline: none; box-shadow: 0 0 0 3px rgba(42,159,214,0.3); }
}
.tabla-dotacion { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
.tabla-dotacion th { text-align: left; font-weight: 700; color: $color-primario; padding: 8px 10px; border-bottom: 2px solid #ddeaf4; vertical-align: bottom; }
.tabla-dotacion th.th-grupo { border-bottom: 1px solid #ddeaf4; font-size: 0.84rem; }
.tabla-dotacion th.th-recinto { font-size: 0.82rem; font-weight: 600; }
.tabla-dotacion td { padding: 7px 10px; border-bottom: 1px solid $color-borde; color: $color-primario; font-variant-numeric: tabular-nums; }
.tabla-dotacion .col-num { text-align: center; }
.tabla-dotacion td.td-perfil { font-weight: 600; white-space: nowrap; }
.tabla-dotacion .fila-total td { font-weight: 700; background: #f3f8fb; border-bottom: none; }
.th-nota { display: block; font-size: 0.72rem; font-weight: 500; color: $color-texto-secundario; }
.tabla-dotacion td.td-perfil { text-align: left; }
.dotacion-fuente { margin: 0; padding-top: 10px; border-top: 1px solid $color-borde; font-size: 0.8rem; color: $color-texto-secundario; }

/* Detalle UCI y UTI */
.upc-detalle { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
.upc-card { border: 1px solid $color-borde; border-radius: 12px; padding: 14px 16px; display: flex; flex-direction: column; gap: 8px; background: #fff; }
.upc-card-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
.upc-card-titulo { margin: 0; font-size: 1rem; font-weight: 700; color: $color-primario; }
.upc-card-resumen { background: #e4eff6; color: $color-primario; border-radius: 999px; padding: 3px 12px; font-size: 0.78rem; font-weight: 600; }
.upc-tabla-head, .upc-fila { display: grid; grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.1fr); gap: 12px; }
.upc-tabla-head { background: #f3f8fb; border-radius: 8px; padding: 8px 10px; font-size: 0.78rem; font-weight: 700; color: $color-primario; }
.upc-lista {
  max-height: 292px; overflow-y: auto; padding-right: 6px;
  scrollbar-width: thin; scrollbar-color: #9fbfd3 #eef3f6;
  &::-webkit-scrollbar { width: 8px; }
  &::-webkit-scrollbar-track { background: #eef3f6; border-radius: 999px; }
  &::-webkit-scrollbar-thumb { background: #9fbfd3; border-radius: 999px; }
}
.upc-fila { padding: 10px; border-bottom: 1px solid $color-borde; align-items: start; &:last-child { border-bottom: none; } }
.upc-prestacion { display: flex; flex-direction: column; gap: 2px; }
.upc-codigo { font-size: 0.75rem; color: $color-texto-secundario; font-variant-numeric: tabular-nums; }
.upc-nombre { font-size: 0.86rem; color: $color-primario; line-height: 1.35; }
.upc-perfiles { display: flex; flex-wrap: wrap; gap: 5px; }
.upc-chip { background: #eef3f6; color: $color-primario; border-radius: 6px; padding: 2px 8px; font-size: 0.76rem; font-weight: 600; white-space: nowrap; }
.upc-faltan { margin: 0; background: #f3f8fb; border-radius: 8px; padding: 10px 12px; font-size: 0.78rem; line-height: 1.5; color: $color-texto-secundario; strong { color: $color-primario; } }

/* Rendimiento */
.rend-seccion { display: flex; flex-direction: column; gap: 14px; }
.rend-grid { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr); gap: 20px; align-items: stretch; }
.rend-tabla { display: flex; flex-direction: column; border-top: 1px solid #d1d5db; font-size: 0.8rem; color: $color-primario; }
.rend-cuerpo { flex: 1; display: flex; flex-direction: column; }
.rend-fila { display: grid; align-items: center; gap: 10px; padding: 0 10px; border-bottom: 1px solid $color-borde; font-variant-numeric: tabular-nums; }
.rend-cuerpo .rend-fila { flex: 1; min-height: 36px; }
.rend-cabecera { height: 40px; font-weight: 700; font-size: 0.82rem; border-bottom: 2px solid #ddeaf4; }
.rend-tabla-actividad .rend-fila { grid-template-columns: minmax(0, 1.35fr) minmax(0, 0.75fr) minmax(0, 1.45fr); }
.rend-tabla-especialidad .rend-fila { grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr); }
.rend-nombre { font-weight: 600; }
.rend-tabla .col-num { text-align: center; }
.rend-notas { margin: 0; padding-left: 18px; font-size: 0.78rem; line-height: 1.6; color: $color-texto-secundario; }
@media (max-width: 1000px) { .upc-detalle, .rend-grid { grid-template-columns: 1fr; } }

/* Pista "pasa el mouse por la i" */
.guia-pista { display: inline-flex; align-items: center; gap: 6px; margin-top: 10px; font-size: 0.85rem; color: rgba(0,60,88,0.75); background: #fff; border: 1px dashed #b8d0ef; border-radius: 999px; padding: 4px 12px; }
.i-muestra {
  width: 18px; height: 18px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center;
  background: rgba(0,60,88,0.14); color: $color-primario; font-size: 0.72rem; font-weight: 700; font-family: Georgia, serif; font-style: italic;
}
</style>
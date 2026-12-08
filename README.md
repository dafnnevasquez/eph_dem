# EPHDEM — Estudio de Preinversión Hospitalaria

**Proyecto de Ingeniería Biomédica (PIB):** *Reestructuración del módulo EPHDEM de SIGEM-UV en estudios de preinversión hospitalaria*

Módulo web para estimar el **equipamiento médico** que necesita un hospital para cubrir una demanda proyectada de prestaciones, y para revisar si el **personal disponible** alcanza para usarlo. Forma parte del ecosistema **SIGEM-UV** de la Universidad de Valparaíso.

El módulo tiene dos áreas:

- **Atención cerrada:** pabellones menores y mayores, y cubículos UCI y UTI. Incluye la restricción de equipamiento por recursos humanos (RRHH).
- **Atención abierta:** consultas de especialidad y sus boxes.

---

## Funcionalidades

| Área | Qué hace |
|---|---|
| Proyectos | Crear, listar, filtrar y reabrir proyectos de atención cerrada y abierta |
| Prestaciones | Selección de prestaciones FONASA con búsqueda y filtros por área, subárea y recinto |
| Parámetros | Demanda, días al año, tiempo de procedimiento, disponibilidad y jornada, con la opción «Mismo valor para todos» |
| Resultados | Recintos requeridos, resumen de equipos, desglose por recinto, URPA y exportación a Excel y PDF |
| Dotación RRHH | Personal por recinto (cantidad, jornada semanal, semanas efectivas, % de jornada), perfiles nuevos y dotación sugerida de referencia |
| Tiempos del personal | Participación de cada perfil en cada prestación: Permanente (φ = 1) o Puntual (e minutos, f veces al día) |
| Resultados con restricción | Equipamiento que se puede usar con el personal actual, perfiles que limitan, personas que faltan y prestaciones no cubiertas, con exportación a Excel y PDF |
| Apoyo | Manual de usuario (lectura y video), glosario, biblioteca de documentos y sección «¿Qué es un EPH?» |

---

## Stack tecnológico

| Capa | Tecnología |
|---|---|
| Frontend | Vue 3 + TypeScript + Vite |
| Estado global | Pinia |
| Enrutamiento | Vue Router (hash history) |
| Estilos | SCSS |
| Backend | PHP (Controllers y Services) que responde en JSON |
| Base de datos | MySQL 5.7 (SIGEM-UV) |
| Pruebas | PHPUnit (tests unitarios del backend) |
| Herramientas | Visual Studio Code, HeidiSQL, WinSCP, GitHub |

---

## Estructura del repositorio

```
eph_dem/
├── frontend/                       ← Frontend Vue 3
│   ├── src/
│   │   ├── layouts/                ← AppLayout.vue (barra superior y pie compartidos)
│   │   ├── components/ui/          ← BotonGuardar, PantallaEspera, BarraProgreso, InfoTip
│   │   ├── utils/                  ← progreso.js
│   │   ├── views/
│   │   │   ├── Inicio/
│   │   │   ├── Login/
│   │   │   ├── Proyectos/
│   │   │   ├── CreacionProyecto/   ← atención cerrada y abierta
│   │   │   ├── Prestaciones/       ← atención cerrada y abierta
│   │   │   ├── Parametros/         ← atención cerrada y abierta
│   │   │   ├── Resultados/         ← resultados de cerrada, abierta y con restricción
│   │   │   ├── RRHH/               ← dotación y tiempos del personal
│   │   │   ├── Manual/
│   │   │   ├── Glosario/
│   │   │   ├── biblioteca/
│   │   │   └── eph/                ← ¿Qué es un EPH?
│   │   ├── stores/                 ← Pinia (auth)
│   │   └── router/                 ← rutas protegidas
│   ├── vite.config.ts
│   └── package.json
│
├── backend/                        ← Backend PHP
│   ├── ajax/
│   │   ├── controllers/            ← reciben la petición, validan y responden
│   │   ├── services/               ← lógica de cálculo (pabellones, RRHH, restricción)
│   │   ├── helpers/                ← Response.php
│   │   ├── calculo/                ← archivos de cálculo
│   │   ├── get/                    ← endpoints GET
│   │   ├── generar/                ← exportación Excel y PDF
│   │   └── rrhh.php                ← punto de entrada de RRHH
│   ├── tests/Unit/                 ← tests PHPUnit
│   └── composer.json
│
├── produccion/                     ← copia de referencia del código original
└── README.md
```

---

## Flujo del usuario

### Atención cerrada

| Paso | Pantalla | Qué se hace |
|---|---|---|
| 1 | Crear proyecto | Se le pone un nombre al estudio |
| 2 | Prestaciones | Se eligen las prestaciones FONASA |
| 3 | Parámetros | Se ingresan demanda, días, tiempo, disponibilidad y jornada |
| 4 | Resultados | Se ven los recintos y el equipamiento requeridos, y se exporta a Excel o PDF |
| 5 | Dotación RRHH | Se ingresa el personal disponible en cada recinto |
| 6 | Tiempos del personal | Se indica si cada perfil participa de forma permanente o puntual en cada prestación |
| 7 | Resultados con restricción | Se ve el equipamiento que se puede usar con ese personal y cuántas personas faltan |

### Atención abierta

| Paso | Pantalla | Qué se hace |
|---|---|---|
| 1 | Crear proyecto | Se le pone un nombre al estudio |
| 2 | Prestaciones | Se eligen las consultas de especialidad |
| 3 | Parámetros | Se ingresan demanda, días, tiempo, N° de prestaciones simultáneas, disponibilidad y jornada |
| 4 | Resultados | Se ven los boxes requeridos y el resumen de equipos, y se exporta a Excel o PDF |

---

## Cálculos principales

**Requerimiento de equipamiento (fórmula EEMM):**

```
requerimiento = (demanda anual / días al año) ÷ (N × 60/tiempo × disponibilidad × jornada)
```

- **Cerrada:** se suman los requerimientos de las prestaciones de cada recinto físico y el total se redondea al entero superior. En UPC, el tiempo es fijo en 1.440 min y solo el día cama define el número de cubículos.
- **Abierta:** se suman los requerimientos de las prestaciones de cada box y el total se redondea al entero superior.

**Restricción por RRHH:**

```
horas disponibles = personas × jornada semanal × semanas efectivas × % de jornada
horas requeridas  = Σ demanda × tiempo × φ / 60     (Permanente: φ = 1 · Puntual: φ = e·f / tiempo)
suficiencia       = horas disponibles ÷ horas requeridas
```

Si la suficiencia de un perfil es menor que 100 %, ese perfil limita la demanda que se alcanza a cubrir (α) y el equipamiento que se puede usar.

---

## Instalación y desarrollo

### Frontend

```bash
cd frontend
npm install
npm run dev
```

Variable de entorno necesaria (`frontend/.env.development`):

```
VITE_API_BASE=/ajax
```

### Backend (tests)

```bash
cd backend
composer install
vendor/bin/phpunit
```

El archivo de conexión a la base de datos (`funciones_sigemuv_C_BaseDatos.php`) vive **solo en el servidor** y no se sube al repositorio.

---

## Despliegue

1. Compilar el frontend:
   ```bash
   cd frontend
   npm run build
   ```
2. Subir el contenido de `frontend/dist/` a la carpeta del frontend en el servidor SIGEM-UV, usando WinSCP.
3. Subir los archivos PHP modificados de `backend/ajax/` a su carpeta en el servidor.
4. Recargar el navegador con **Ctrl + F5** para no ver la versión guardada en caché.

---

## Arquitectura del backend

El backend sigue el patrón **Controller → Service**:

- Los **Controllers** reciben la petición HTTP, validan los datos y devuelven la respuesta en JSON.
- Los **Services** contienen la lógica de negocio: cálculo de pabellones y boxes, dotación de RRHH, participación de los perfiles y restricción del proyecto.
- El helper **Response** estandariza todas las respuestas JSON.

Los archivos PHP que están en la raíz de `ajax/` son puntos de entrada que le pasan la petición al controller correspondiente.

---

## Ramas

| Rama | Contenido |
|---|---|
| `main` | Código estable. Está protegida: los cambios entran solo por pull request |
| `develop` | Rama de desarrollo |

Flujo de trabajo: se trabaja en `develop` y, cuando está listo, se abre un pull request de `develop` a `main`.

---

## Autora

**Dafnne Vásquez Villalón**<br>
*Reestructuración del módulo EPHDEM de SIGEM-UV en estudios de preinversión hospitalaria*<br>
Proyecto de Ingeniería Biomédica (PIB) | Universidad de Valparaíso | Escuela de Ingeniería Civil Biomédica | SIGEM-UV | 2026
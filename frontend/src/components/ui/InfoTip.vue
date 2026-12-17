<template>
  <span ref="raiz" class="infotip" @mouseenter="entrar" @mouseleave="salirMouse">
    <button
      ref="btn"
      type="button"
      class="infotip-btn"
      :class="{ 'infotip-btn--claro': claro }"
      :aria-expanded="abierto"
      :aria-label="titulo ? `Qué significa: ${titulo}` : 'Más información'"
      @click.stop="alternar"
      @focus="entrar"
      @blur="salirMouse"
    >i</button>
    <!-- Con "flotante" la ventanita se dibuja sobre toda la página, para que no la corte una tabla con scroll -->
    <Teleport to="body" :disabled="!flotante">
      <span
        v-if="abierto"
        ref="pop"
        class="infotip-pop"
        :class="{ 'infotip-pop--izq': izquierda, 'infotip-pop--flotante': flotante }"
        :style="flotante ? estiloFlotante : null"
        role="tooltip"
      >
        <strong v-if="titulo" class="infotip-titulo">{{ titulo }}</strong>
        <span class="infotip-texto"><slot /></span>
      </span>
    </Teleport>
  </span>
</template>

<script setup>
// Ícono "i" que abre una ventanita con una explicación.
// Se abre al pasar el mouse (y se cierra al salir) o con un clic, que la deja fija hasta hacer clic afuera.
// Uso: <InfoTip titulo="Permanente">El perfil está durante toda la prestación.</InfoTip>
//   claro     -> ícono blanco, para fondos oscuros (pastillas azules)
//   izquierda -> la ventanita se abre hacia la izquierda (cerca del borde derecho)
//   flotante  -> la ventanita se dibuja sobre toda la página (dentro de tablas con scroll)
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'

const props = defineProps({
  titulo: { type: String, default: '' },
  claro: { type: Boolean, default: false },
  izquierda: { type: Boolean, default: false },
  flotante: { type: Boolean, default: false },
})

const ANCHO = 290
const abierto = ref(false)
const fija = ref(false)   // true si se abrió con clic: no se cierra al sacar el mouse
const raiz = ref(null)
const btn = ref(null)
const pop = ref(null)
const posicion = ref({ top: 0, left: 0 })

const estiloFlotante = computed(() => ({ top: `${posicion.value.top}px`, left: `${posicion.value.left}px` }))

// Ubica la ventanita debajo del ícono, sin salirse de la pantalla
function ubicar() {
  const r = btn.value.getBoundingClientRect()
  let left = props.izquierda ? r.right + 10 - ANCHO : r.left - 10
  left = Math.max(8, Math.min(left, window.innerWidth - ANCHO - 8))
  posicion.value = { top: r.bottom + 8, left }
}

function abrir() {
  if (props.flotante) ubicar()
  abierto.value = true
}
function cerrar() {
  abierto.value = false
  fija.value = false
}

// Mouse encima: se abre. Mouse afuera: se cierra, salvo que se haya fijado con clic.
function entrar() {
  if (!abierto.value) abrir()
}
function salirMouse() {
  if (!fija.value) cerrar()
}

// Clic: si estaba abierta por el mouse, la deja fija; si estaba fija, la cierra
function alternar() {
  if (abierto.value && fija.value) { cerrar(); return }
  if (!abierto.value) abrir()
  fija.value = true
}

function cerrarSiAfuera(e) {
  if (!abierto.value) return
  if (raiz.value?.contains(e.target) || pop.value?.contains(e.target)) return
  cerrar()
}
function cerrarConEscape(e) {
  if (e.key === 'Escape') cerrar()
}
// La ventanita flotante no sigue al ícono, así que se cierra al hacer scroll o cambiar el tamaño
function cerrarAlMover() {
  if (props.flotante && abierto.value) cerrar()
}

onMounted(() => {
  document.addEventListener('pointerdown', cerrarSiAfuera)
  document.addEventListener('keydown', cerrarConEscape)
  window.addEventListener('scroll', cerrarAlMover, true)
  window.addEventListener('resize', cerrarAlMover)
})
onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', cerrarSiAfuera)
  document.removeEventListener('keydown', cerrarConEscape)
  window.removeEventListener('scroll', cerrarAlMover, true)
  window.removeEventListener('resize', cerrarAlMover)
})
</script>

<style lang="scss" scoped>
@import '@/assets/styles/variables';

.infotip { position: relative; display: inline-flex; vertical-align: middle; margin-left: 6px; }
.infotip-btn {
  width: 18px; height: 18px; padding: 0; border: none; border-radius: 50%;
  display: inline-flex; align-items: center; justify-content: center;
  background: rgba(0,60,88,0.14); color: $color-primario;
  font-size: 0.72rem; font-weight: 700; font-family: Georgia, serif; font-style: italic; line-height: 1; cursor: help;
  &:hover { background: rgba(0,60,88,0.24); }
  &:focus-visible { outline: none; box-shadow: 0 0 0 3px rgba(42,159,214,0.35); }
}
.infotip-btn--claro { background: rgba(255,255,255,0.22); color: #fff; &:hover { background: rgba(255,255,255,0.35); } }

.infotip-pop {
  position: absolute; top: calc(100% + 8px); left: -10px; z-index: 60;
  width: 290px; padding: 10px 12px; box-sizing: border-box;
  background: #fff; border: 1.5px solid $color-primario; border-radius: 10px;
  box-shadow: 0 10px 24px rgba(0,30,45,0.18);
  display: flex; flex-direction: column; gap: 4px;
  text-align: left; white-space: normal; text-transform: none; letter-spacing: normal;
}
.infotip-pop--izq { left: auto; right: -10px; }
.infotip-pop--flotante { position: fixed; right: auto; z-index: 2000; }
.infotip-titulo { font-size: 0.88rem; font-weight: 700; color: $color-primario; }
.infotip-texto { font-size: 0.84rem; font-weight: 500; line-height: 1.5; color: $color-texto-principal; }
</style>
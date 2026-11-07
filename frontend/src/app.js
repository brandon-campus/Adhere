// Núcleo compartido del prototipo: estado local, reglas de tomas/adherencia, iconos y navegación.
// En Laravel, todo lo marcado "SERVIDOR" pasará a modelos/servicios; lo marcado "DISPOSITIVO" queda en localStorage.
import Alpine from 'alpinejs'
import focus from '@alpinejs/focus'
import * as lucide from 'lucide'
import '@fontsource-variable/inter'
import '@fontsource-variable/plus-jakarta-sans'
import * as datos from './data.js'

export { datos }

// ---------- Persistencia ----------
const K = {
  nombre: 'adhere.nombre', // DISPOSITIVO: nunca se envía al servidor (PRD §4.1)
  prefs: 'adhere.prefs', // SERVIDOR (vista, letra, idioma)
  paciente: 'adhere.paciente', // SERVIDOR (código, enfermedades, tratamientos, pautas)
  registros: 'adhere.registros', // SERVIDOR (tabla tomas + toma_barrera)
  borrador: 'adhere.borrador', // estado temporal del onboarding
  avisos: 'adhere.avisos', // DISPOSITIVO: avisos descartados
}
const leer = (k, def) => {
  try { return JSON.parse(localStorage.getItem(k)) ?? def } catch { return def }
}
const guardar = (k, v) => localStorage.setItem(k, JSON.stringify(v))

export const almacen = {
  nombre: () => localStorage.getItem(K.nombre) || '',
  setNombre: (n) => (n ? localStorage.setItem(K.nombre, n.trim()) : localStorage.removeItem(K.nombre)),
  prefs: () => ({ vista: 'completa', letra: 16, idioma: 'es', ...leer(K.prefs, {}) }),
  setPrefs: (p) => { guardar(K.prefs, { ...almacen.prefs(), ...p }); aplicarPrefs() },
  paciente: () => leer(K.paciente, null),
  setPaciente: (p) => guardar(K.paciente, p),
  registros: () => leer(K.registros, []),
  setRegistros: (r) => guardar(K.registros, r),
  borrador: () => leer(K.borrador, {}),
  setBorrador: (b) => guardar(K.borrador, { ...almacen.borrador(), ...b }),
  avisos: () => leer(K.avisos, {}),
  descartarAviso: (id) => guardar(K.avisos, { ...almacen.avisos(), [id]: Date.now() }),
  reiniciar: () => Object.values(K).forEach((k) => localStorage.removeItem(k)),
}

export function aplicarPrefs() {
  const p = almacen.prefs()
  document.documentElement.style.fontSize = `${p.letra}px`
  document.documentElement.dataset.vista = p.vista
  document.documentElement.lang = p.idioma
}

// ---------- Formato ----------
const locale = () => ({ es: 'es-ES', ca: 'ca-ES', en: 'en-GB' })[almacen.prefs().idioma] || 'es-ES'
export const fmt = {
  fechaLarga: (d = new Date()) => {
    const s = new Intl.DateTimeFormat(locale(), { weekday: 'long', day: 'numeric', month: 'long' }).format(d)
    return s.charAt(0).toUpperCase() + s.slice(1)
  },
  hora: (d) => new Intl.DateTimeFormat(locale(), { hour: '2-digit', minute: '2-digit' }).format(d),
  nombre: (n) => n.trim().replace(/\S+/g, (w) => w.charAt(0).toUpperCase() + w.slice(1).toLowerCase()),
  unidad: (id, cantidad) => {
    const u = datos.unidades.find((x) => x.id === id)
    if (!u) return id
    return Number(cantidad) === 1 ? u.singular : u.plural
  },
  dosis: (t) => `${t.cantidad} ${fmt.unidad(t.unidad, t.cantidad)}`,
  minutosDesde: (iso) => Math.max(1, Math.round((Date.now() - new Date(iso)) / 60000)),
}

export const farmaco = (id) => datos.farmacos.find((f) => f.id === id)
/** Nombre visible de un tratamiento (los "no encuentro mi medicamento" quedan pendientes de revisión). */
export const nombreTratamiento = (t) => farmaco(t.farmacoId)?.nombre ?? t.nombreLibre ?? ''
export const DIAS = [
  { n: 1, corto: 'L', largo: 'Lunes' }, { n: 2, corto: 'M', largo: 'Martes' }, { n: 3, corto: 'X', largo: 'Miércoles' },
  { n: 4, corto: 'J', largo: 'Jueves' }, { n: 5, corto: 'V', largo: 'Viernes' }, { n: 6, corto: 'S', largo: 'Sábado' }, { n: 7, corto: 'D', largo: 'Domingo' },
]
export const nuevoTratamiento = (farmacoId = null) => ({
  id: Math.random().toString(36).slice(2, 9),
  farmacoId, nombreLibre: '', pendienteRevision: false,
  cantidad: 1, unidad: 'comprimido',
  horas: ['08:00'], dias: [1, 2, 3, 4, 5, 6, 7],
  duracion: { valor: null, unidad: 'indefinido' },
  inventario: null,
})
export const enfermedad = (id) => datos.enfermedades.find((e) => e.id === id)

// ---------- Tomas ----------
const ymd = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
const diaIso = (d) => ((d.getDay() + 6) % 7) + 1 // 1 = lunes … 7 = domingo

/** Tomas programadas de un día (en Laravel: filas materializadas de `tomas`). */
export function tomasDelDia(fecha = new Date(), paciente = almacen.paciente()) {
  if (!paciente) return []
  const registros = almacen.registros()
  const lista = []
  for (const t of paciente.tratamientos) {
    if (!t.dias.includes(diaIso(fecha))) continue
    for (const hora of t.horas) {
      const [h, m] = hora.split(':').map(Number)
      const programada = new Date(fecha.getFullYear(), fecha.getMonth(), fecha.getDate(), h, m)
      const key = `${t.id}|${ymd(fecha)}|${hora}`
      const registro = [...registros].reverse().find((r) => r.key === key) || null
      lista.push({ key, tratamiento: t, farmaco: farmaco(t.farmacoId), hora, programada, registro })
    }
  }
  return lista.sort((a, b) => a.programada - b.programada)
}

export function buscarToma(key) {
  const [, fecha] = key.split('|')
  const [y, mo, d] = fecha.split('-').map(Number)
  return tomasDelDia(new Date(y, mo - 1, d)).find((t) => t.key === key) || null
}

/** Último registro "tomada" del mismo tratamiento dentro de la ventana de duplicados. */
export function duplicadoReciente(tratamientoId) {
  const limite = Date.now() - datos.config.ventanaDuplicadosMin * 60000
  return [...almacen.registros()].reverse().find((r) => r.tratamientoId === tratamientoId && r.estado === 'tomada' && new Date(r.at) >= limite) || null
}

export function registrarToma(toma, estado, extra = {}) {
  const registros = almacen.registros()
  registros.push({ key: toma.key, tratamientoId: toma.tratamiento.id, programada: toma.programada.toISOString(), estado, at: new Date().toISOString(), ...extra })
  almacen.setRegistros(registros)
  if (estado === 'tomada') {
    const p = almacen.paciente()
    const t = p.tratamientos.find((x) => x.id === toma.tratamiento.id)
    if (t && typeof t.inventario === 'number') t.inventario = Math.max(0, t.inventario - Number(t.cantidad || 1))
    almacen.setPaciente(p)
  }
}

/** Adherencia = tomadas ÷ programadas ya vencidas en el periodo (PRD §5.9). */
export function adherencia({ desde, hasta = new Date(), tratamientoId = null } = {}) {
  const p = almacen.paciente()
  if (!p) return { tomadas: 0, programadas: 0, pct: null }
  let tomadas = 0, programadas = 0
  const inicio = new Date(Math.max(new Date(desde), new Date(p.alta)))
  for (let d = new Date(inicio.getFullYear(), inicio.getMonth(), inicio.getDate()); d <= hasta; d.setDate(d.getDate() + 1)) {
    for (const t of tomasDelDia(new Date(d), p)) {
      if (tratamientoId && t.tratamiento.id !== tratamientoId) continue
      if (t.programada > hasta || t.programada < inicio) continue
      programadas++
      if (t.registro?.estado === 'tomada') tomadas++
    }
  }
  return { tomadas, programadas, pct: programadas ? Math.round((tomadas / programadas) * 100) : null }
}

export function adherenciaMes(fecha = new Date()) {
  return adherencia({ desde: new Date(fecha.getFullYear(), fecha.getMonth(), 1) })
}

/** Días de tratamiento que cubre el inventario actual. */
export function diasInventario(t) {
  if (typeof t.inventario !== 'number') return null
  const porDia = (t.horas.length * Number(t.cantidad || 1) * t.dias.length) / 7
  return porDia ? Math.floor(t.inventario / porDia) : null
}

/** Historial [DEMO] para que Inicio y los gráficos tengan datos al terminar el onboarding. */
export function generarHistorialDemo(paciente, dias = 150) {
  let semilla = 7
  const azar = () => ((semilla = (semilla * 9301 + 49297) % 233280) / 233280)
  const registros = []
  const hoy = new Date()
  for (let i = dias; i >= 1; i--) {
    const d = new Date(hoy.getFullYear(), hoy.getMonth(), hoy.getDate() - i)
    for (const t of tomasDelDia(d, { ...paciente, alta: d })) {
      const r = azar()
      const at = new Date(t.programada.getTime() + Math.round(azar() * 40) * 60000).toISOString()
      if (r < 0.86) registros.push({ key: t.key, tratamientoId: t.tratamiento.id, programada: t.programada.toISOString(), estado: 'tomada', at })
      else if (r < 0.95) registros.push({ key: t.key, tratamientoId: t.tratamiento.id, programada: t.programada.toISOString(), estado: 'no_tomada', at, barreras: [datos.barreras[Math.floor(azar() * datos.barreras.length)].id] })
    }
  }
  almacen.setRegistros(registros)
  return new Date(hoy.getFullYear(), hoy.getMonth(), hoy.getDate() - dias).toISOString()
}

/** Atajo de revisión: paciente [DEMO] ya registrado, sin pasar por el onboarding. */
export function cargarPacienteDemo() {
  almacen.reiniciar()
  const paciente = {
    codigo: 'PAC-TGN-001',
    enfermedades: ['hipertension', 'hipercolesterolemia'],
    notificacion: 'toma',
    consentimiento: { version: datos.config.avisoLegalVersion, at: new Date().toISOString() },
    tratamientos: [
      { ...nuevoTratamiento('enalapril'), horas: ['08:00', '20:00'], inventario: 7 },
      { ...nuevoTratamiento('atorvastatina'), horas: ['21:00'], inventario: 24 },
    ],
  }
  paciente.alta = generarHistorialDemo(paciente)
  almacen.setPaciente(paciente)
  almacen.setNombre('María')
}

/** Exige paciente vinculado en las pantallas de la app (en Laravel: middleware auth:paciente). */
export function requierePaciente() {
  if (!almacen.paciente()) location.replace('/paciente/bienvenida.html')
}

// ---------- Iconos ----------
const pascal = (s) => s.replace(/(^|-)(\w)/g, (_, __, c) => c.toUpperCase())
export function iconoSvg(nombre, clase = 'size-5') {
  const nodo = lucide[pascal(nombre)]
  if (!nodo) return ''
  const svg = lucide.createElement(nodo)
  svg.setAttribute('aria-hidden', 'true')
  svg.setAttribute('class', clase)
  return svg.outerHTML
}

// ---------- Navegación inferior (PRD §5.8) ----------
const pestanas = [
  { id: 'inicio', texto: 'Inicio', icono: 'house', href: '/paciente/inicio.html' },
  { id: 'asistente', texto: 'Asistente', icono: 'message-circle', href: '/paciente/asistente.html' },
  { id: 'tratamiento', texto: 'Tratamiento', icono: 'pill', href: '/paciente/tratamiento.html' },
  { id: 'enfermedad', texto: 'Enfermedad', icono: 'book-open', href: '/paciente/enfermedad.html' },
  { id: 'perfil', texto: 'Perfil', icono: 'user-round', href: '/paciente/perfil.html' },
]

class NavPaciente extends HTMLElement {
  connectedCallback() {
    const activa = this.getAttribute('activa')
    const paciente = almacen.paciente()
    const nombre = fmt.nombre(almacen.nombre())
    const icono = (p, on, clase) => iconoSvg(p.icono, `${clase} ${on ? 'fill-navy/15 stroke-[2.4]' : ''}`)
    this.innerHTML = `
      <!-- Móvil y tablet: barra inferior -->
      <nav aria-label="Navegación principal" class="fixed inset-x-0 bottom-0 z-30 mx-auto max-w-md border-t border-borde bg-white pb-[env(safe-area-inset-bottom)] md:max-w-2xl md:rounded-t-2xl md:border-x lg:hidden">
        <ul class="grid grid-cols-5">
          ${pestanas.map((p) => {
            const on = p.id === activa
            return `<li>
              <a href="${p.href}" ${on ? 'aria-current="page"' : ''}
                 class="flex min-h-16 flex-col items-center justify-center gap-1 px-0.5 py-2 text-center ${on ? 'text-navy' : 'text-muted'}">
                <span class="flex h-8 w-12 items-center justify-center rounded-full ${on ? 'bg-salud' : ''}">
                  ${icono(p, on, 'size-5 solo-completa')}
                  ${icono(p, on, 'size-6 solo-simple')}
                </span>
                <!-- Tamaño en px: la etiqueta no escala con la letra del usuario para no desbordar las 5 pestañas. -->
                <span class="leading-none tracking-tight ${on ? 'font-bold' : 'font-medium'} text-[11px] solo-completa md:text-[13px]">${p.texto}</span>
                <span class="leading-none tracking-tight ${on ? 'font-bold' : 'font-semibold'} text-[13px] solo-simple md:text-[15px]">${p.texto}</span>
                ${on ? '<span class="sr-only">(pantalla actual)</span>' : ''}
              </a>
            </li>`
          }).join('')}
        </ul>
      </nav>

      <!-- Escritorio: barra lateral -->
      <nav aria-label="Navegación principal" class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col bg-navy px-4 py-6 text-white lg:flex">
        <a href="/paciente/inicio.html" class="mb-8 flex items-center gap-3 px-2">
          <img src="/icono.svg" alt="" class="size-10 rounded-xl ring-1 ring-white/15">
          <span class="font-display text-xl font-bold">Adhere</span>
        </a>
        <ul class="space-y-1">
          ${pestanas.map((p) => {
            const on = p.id === activa
            return `<li>
              <a href="${p.href}" ${on ? 'aria-current="page"' : ''}
                 class="flex min-h-12 items-center gap-3 rounded-xl px-3 transition ${on ? 'bg-salud font-bold text-navy' : 'font-medium text-white/80 hover:bg-white/10 hover:text-white'}">
                ${icono(p, on, 'size-5 shrink-0')}
                <span>${p.texto}</span>
                ${on ? '<span class="sr-only">(pantalla actual)</span>' : ''}
              </a>
            </li>`
          }).join('')}
        </ul>
        ${paciente ? `<div class="mt-auto flex items-center gap-3 rounded-xl bg-white/8 px-3 py-3">
          <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-salud font-display font-bold text-navy" aria-hidden="true">${(nombre || 'A').charAt(0).toUpperCase()}</span>
          <span class="min-w-0">
            ${nombre ? `<span class="block truncate font-semibold">${nombre.replace(/[<>&"]/g, '')}</span>` : ''}
            <span class="codigo-paciente block text-sm text-white/70">${paciente.codigo}</span>
          </span>
        </div>` : ''}
      </nav>`
  }
}

// ---------- Arranque ----------
export function iniciar(componentes = {}) {
  aplicarPrefs()
  Alpine.plugin(focus)
  if (!customElements.get('nav-paciente')) customElements.define('nav-paciente', NavPaciente)

  Alpine.directive('icon', (el, { expression, modifiers }, { evaluateLater, effect }) => {
    const clase = el.dataset.clase || 'size-5'
    if (modifiers.includes('dyn')) {
      const obtener = evaluateLater(expression)
      effect(() => obtener((n) => (el.innerHTML = iconoSvg(n, clase))))
    } else el.innerHTML = iconoSvg(expression, clase)
  })

  Alpine.magic('fmt', () => fmt)
  Alpine.magic('datos', () => datos)
  for (const [nombre, fn] of Object.entries(componentes)) Alpine.data(nombre, fn)
  window.Alpine = Alpine
  Alpine.start()
}

// Panel clínico: datos [DEMO], cálculo de adherencia/semáforo/alertas y barra lateral.
// En Laravel: AdherenciaService, AlertasService, Policies por centro/médico y auditoría de accesos.
import { datos, iconoSvg, farmaco, enfermedad, DIAS } from './app.js'

export { datos, farmaco, enfermedad, DIAS }

// ---------- Configuración (editable desde administración) ----------
export const config = {
  umbrales: { buena: 90, mejorable: 80 }, // ≥90 buena · 80–89 mejorable · <80 crítica [A CONFIRMAR]
  periodoDias: 30,
  diasSinRegistroAlerta: 3,
  tendenciaPuntos: 5, // diferencia mínima (pp) para considerar Mejora / Empeora
  medico: { nombre: '[DEMO] Dra. Demo', email: 'medico@demo.adhere', centro: '[DEMO] Hospital de prueba', centroCodigo: 'TGN' },
}

// ---------- Estado local del panel (en Laravel: tablas notas_clinicas, intervenciones, alertas, pacientes) ----------
const K = 'adhere.clinico'
const leer = () => { try { return JSON.parse(localStorage.getItem(K)) || {} } catch { return {} } }
export const estadoPanel = {
  get: () => ({ notas: {}, intervenciones: {}, alertasRevisadas: {}, nuevos: [], desactivados: [], regenerados: {}, ...leer() }),
  set(cambios) { localStorage.setItem(K, JSON.stringify({ ...this.get(), ...cambios })) },
  reiniciar: () => localStorage.removeItem(K),
}

// ---------- Generación de pacientes [DEMO] ----------
// p0 = adherencia de hace 6 meses, p1 = adherencia actual (rampa lineal entre ambas).
const perfiles = [
  { codigo: 'PAC-TGN-001', alta: 175, enfermedades: ['hipertension'], meds: [{ f: 'enalapril', dosis: '10 mg', horas: ['08:00', '20:00'], p0: 0.9, p1: 0.96, inv: 34 }], barreras: ['olvido', 'fuera-casa'] },
  { codigo: 'PAC-TGN-002', alta: 160, enfermedades: ['hipertension', 'hipercolesterolemia'], meds: [{ f: 'amlodipino', dosis: '5 mg', horas: ['09:00'], p0: 0.92, p1: 0.86, inv: 20 }, { f: 'atorvastatina', dosis: '20 mg', horas: ['21:00'], p0: 0.9, p1: 0.94, inv: 18 }], barreras: ['olvido', 'efectos'] },
  { codigo: 'PAC-TGN-003', alta: 178, enfermedades: ['hipercolesterolemia'], meds: [{ f: 'simvastatina', dosis: '20 mg', horas: ['22:00'], p0: 0.85, p1: 0.6, inv: 12 }], barreras: ['efectos', 'no-necesito', 'me-encuentro-bien'] },
  { codigo: 'PAC-TGN-004', alta: 120, enfermedades: ['hipertension'], meds: [{ f: 'losartan', dosis: '50 mg', horas: ['08:30'], p0: 0.95, p1: 0.97, inv: 40 }], barreras: ['olvido'] },
  { codigo: 'PAC-TGN-005', alta: 178, enfermedades: ['hipertension', 'hipercolesterolemia'], meds: [{ f: 'enalapril', dosis: '20 mg', horas: ['08:00'], p0: 0.8, p1: 0.85, inv: 25 }, { f: 'simvastatina', dosis: '40 mg', horas: ['22:00'], p0: 0.75, p1: 0.7, inv: 9 }], barreras: ['se-acabo', 'sin-receta', 'olvido'] },
  { codigo: 'PAC-TGN-006', alta: 90, enfermedades: ['hipercolesterolemia'], meds: [{ f: 'atorvastatina', dosis: '40 mg', horas: ['21:00'], p0: 0.82, p1: 0.91, inv: 22 }], barreras: ['dudas', 'olvido'] },
  { codigo: 'PAC-TGN-007', alta: 178, enfermedades: ['hipertension'], meds: [{ f: 'amlodipino', dosis: '10 mg', horas: ['08:00'], p0: 0.7, p1: 0.5, inv: 6 }], barreras: ['me-encuentro-bien', 'no-necesito', 'tragar'], sinRegistroDias: 5 },
  { codigo: 'PAC-TGN-008', alta: 140, enfermedades: ['hipertension'], meds: [{ f: 'losartan', dosis: '50 mg', horas: ['08:00', '20:00'], p0: 0.88, p1: 0.84, inv: 0 }], barreras: ['se-acabo', 'fuera-casa'] },
]

const rng = (semilla) => () => ((semilla = (semilla * 9301 + 49297) % 233280) / 233280)
const hoy0 = () => { const d = new Date(); d.setHours(0, 0, 0, 0); return d }
const ymd = (d) => d.toISOString().slice(0, 10)

function generarTomas(perfil, indice) {
  const azar = rng(97 + indice * 31)
  const tomas = []
  const hoy = hoy0()
  const ahora = new Date()
  for (const [mi, m] of perfil.meds.entries()) {
    for (let i = perfil.alta; i >= 0; i--) {
      const dia = new Date(hoy); dia.setDate(hoy.getDate() - i)
      const p = m.p1 + (m.p0 - m.p1) * (i / perfil.alta)
      for (const hora of m.horas) {
        const [h, min] = hora.split(':').map(Number)
        const programada = new Date(dia); programada.setHours(h, min)
        if (programada > ahora) continue
        const r = azar()
        const sinActividad = perfil.sinRegistroDias && i < perfil.sinRegistroDias
        let estado, barreras = []
        if (sinActividad) estado = 'sin_registro'
        else if (r < p) estado = 'tomada'
        else if (azar() < 0.65) { estado = 'no_tomada'; barreras = [perfil.barreras[Math.floor(azar() * perfil.barreras.length)]] }
        else estado = 'sin_registro'
        tomas.push({
          tratamiento: mi, farmacoId: m.f, programada,
          estado, barreras,
          registrada: estado === 'sin_registro' ? null : new Date(programada.getTime() + Math.round(azar() * 50) * 60000),
        })
      }
    }
  }
  return tomas.sort((a, b) => a.programada - b.programada)
}

// ---------- Cálculos ----------
export function nivel(pct) {
  if (pct === null || pct === undefined) return 'sin-datos'
  if (pct >= config.umbrales.buena) return 'buena'
  if (pct >= config.umbrales.mejorable) return 'mejorable'
  return 'critica'
}
export const NIVELES = {
  buena: { texto: 'Buena', icono: 'check', cuadro: 'bg-ok text-white', pill: 'bg-ok-50 text-[#1E7A3F] border-ok/30', punto: 'bg-ok', barra: 'bg-ok' },
  mejorable: { texto: 'Mejorable', icono: 'triangle-alert', cuadro: 'bg-mejorable text-navy', pill: 'bg-mejorable-50 text-[#8A4B00] border-mejorable/40', punto: 'bg-mejorable', barra: 'bg-mejorable' },
  critica: { texto: 'Crítica', icono: 'octagon-alert', cuadro: 'bg-critico text-white', pill: 'bg-critico-50 text-[#B42318] border-critico/30', punto: 'bg-critico', barra: 'bg-critico' },
  'sin-datos': { texto: 'Sin datos', icono: 'minus', cuadro: 'bg-borde text-muted', pill: 'bg-fondo text-muted border-borde', punto: 'bg-[#B8C2D0]', barra: 'bg-[#B8C2D0]' },
}
const ORDEN = { critica: 3, mejorable: 2, buena: 1, 'sin-datos': 0 }

/** Adherencia = tomadas ÷ programadas vencidas en [desde, hasta). */
export function adherencia(tomas, desde, hasta = new Date()) {
  const rango = tomas.filter((t) => t.programada >= desde && t.programada < hasta)
  if (!rango.length) return null
  return Math.round((rango.filter((t) => t.estado === 'tomada').length / rango.length) * 100)
}
const haceDias = (n) => { const d = hoy0(); d.setDate(d.getDate() - n + 1); return d }

function construir(perfil, indice, panel) {
  const tomas = perfil.tomas || generarTomas(perfil, indice)
  const desde = haceDias(config.periodoDias)
  const desdeAnterior = haceDias(config.periodoDias * 2)
  const meds = perfil.meds.map((m, mi) => {
    const propias = tomas.filter((t) => t.tratamiento === mi)
    const pct = adherencia(propias, desde)
    const anterior = adherencia(propias, desdeAnterior, desde)
    const f = farmaco(m.f)
    return { ...m, indice: mi, nombre: f?.nombre ?? m.f, frecuencia: `${m.horas.length === 1 ? '1 vez' : m.horas.length + ' veces'} al día`, pauta: `${m.dosis} · ${m.horas.length === 1 ? '1 vez' : m.horas.length + ' veces'} al día`, pct, anterior, nivel: nivel(pct) }
  })
  const pctGlobal = adherencia(tomas, desde)
  const pctAnterior = adherencia(tomas, desdeAnterior, desde)
  let tendencia = 'estable'
  if (pctGlobal !== null && pctAnterior !== null) {
    if (pctGlobal - pctAnterior >= config.tendenciaPuntos) tendencia = 'mejora'
    else if (pctAnterior - pctGlobal >= config.tendenciaPuntos) tendencia = 'empeora'
  }
  const estado = meds.reduce((peor, m) => (ORDEN[m.nivel] > ORDEN[peor] ? m.nivel : peor), 'sin-datos')
  const registradas = tomas.filter((t) => t.registrada)
  const ultima = registradas.at(-1)?.registrada ?? null
  const diasSinRegistro = ultima ? Math.floor((Date.now() - ultima) / 86400000) : null
  const codigo = panel.regenerados[perfil.codigo] || perfil.codigo
  return {
    id: perfil.codigo, codigo, enfermedades: perfil.enfermedades, meds, tomas, estado, tendencia, pctGlobal,
    ultima, diasSinRegistro, alta: haceDias(perfil.alta + 1),
    notas: panel.notas[perfil.codigo] || [], intervenciones: panel.intervenciones[perfil.codigo] || [],
    activo: !panel.desactivados.includes(perfil.codigo), nuevo: !!perfil.nuevo, vinculado: !perfil.nuevo,
  }
}

let cache = null
export function pacientes({ incluirInactivos = false } = {}) {
  const panel = estadoPanel.get()
  if (!cache) cache = perfiles.map((p, i) => ({ perfil: p, tomas: generarTomas(p, i) }))
  const lista = [
    ...cache.map(({ perfil, tomas }, i) => construir({ ...perfil, tomas }, i, panel)),
    ...panel.nuevos.map((n, i) => construir({ ...n, alta: 0, tomas: [], barreras: [], nuevo: true }, 100 + i, panel)),
  ]
  return incluirInactivos ? lista : lista.filter((p) => p.activo)
}
export const paciente = (id) => pacientes({ incluirInactivos: true }).find((p) => p.id === id || p.codigo === id)

/** Evolución mensual (últimos 6 meses) */
export function evolucionMensual(p) {
  const hoy = new Date()
  return Array.from({ length: 6 }, (_, k) => {
    const desde = new Date(hoy.getFullYear(), hoy.getMonth() - 5 + k, 1)
    const hasta = new Date(desde.getFullYear(), desde.getMonth() + 1, 1)
    const pct = adherencia(p.tomas, desde, hasta)
    return { etiqueta: desde.toLocaleDateString('es-ES', { month: 'short' }).replace('.', ''), pct, nivel: nivel(pct), enCurso: k === 5 }
  })
}

/** Barreras reportadas: lista y resumen por dimensión OMS */
export function barrerasDe(p, dias = 90) {
  const desde = haceDias(dias)
  const reportes = p.tomas.filter((t) => t.estado === 'no_tomada' && t.programada >= desde)
    .flatMap((t) => t.barreras.map((b) => ({ barrera: datos.barreras.find((x) => x.id === b), fecha: t.registrada, farmaco: farmaco(t.farmacoId)?.nombre })))
    .filter((r) => r.barrera)
  const porBarrera = Object.values(reportes.reduce((acc, r) => {
    acc[r.barrera.id] ??= { barrera: r.barrera, total: 0, ultima: null }
    acc[r.barrera.id].total++
    if (!acc[r.barrera.id].ultima || r.fecha > acc[r.barrera.id].ultima) acc[r.barrera.id].ultima = r.fecha
    return acc
  }, {})).sort((a, b) => b.total - a.total)
  const porDimension = Object.entries(datos.dimensionesOMS).map(([id, texto]) => ({
    id, texto, total: reportes.filter((r) => r.barrera.dimension === id).length,
  }))
  return { reportes, porBarrera, porDimension, total: reportes.length }
}

/** Sugerencias para el facultativo: reglas por barrera (texto configurable en administración, sin LLM). */
const sugerenciasPorBarrera = {
  olvido: '[DEMO] Revisar con el paciente los horarios de las alarmas y asociar la toma a una rutina diaria.',
  'no-necesito': '[DEMO] Reforzar la información sobre el objetivo del tratamiento crónico.',
  efectos: '[DEMO] Valorar los efectos adversos referidos y la posibilidad de ajustar el tratamiento.',
  tragar: '[DEMO] Valorar formas farmacéuticas alternativas.',
  sabor: '[DEMO] Valorar formas farmacéuticas alternativas.',
  'me-encuentro-bien': '[DEMO] Explicar que la ausencia de síntomas no indica que el tratamiento deba suspenderse.',
  'sin-receta': '[DEMO] Revisar la vigencia de la receta electrónica.',
  dudas: '[DEMO] Programar una consulta para resolver las dudas sobre el tratamiento.',
  'se-acabo': '[DEMO] Revisar la dispensación y valorar derivación a trabajo social si hay dificultades económicas.',
  'fuera-casa': '[DEMO] Recomendar llevar una dosis de reserva fuera de casa.',
}
export function sugerencias(p) {
  return barrerasDe(p).porBarrera.slice(0, 3).map((b) => ({ ...b, texto: sugerenciasPorBarrera[b.barrera.id] })).filter((s) => s.texto)
}

/** Alertas críticas (en Laravel: job diario que llena la tabla `alertas`). */
export function alertas() {
  const revisadas = estadoPanel.get().alertasRevisadas
  const lista = []
  for (const p of pacientes()) {
    if (p.estado === 'critica') lista.push({ id: `critica-${p.id}`, tipo: 'critica', paciente: p, detalle: p.meds.filter((m) => m.nivel === 'critica').map((m) => `${m.nombre} ${m.pct}%`).join(', ') })
    if (p.vinculado && p.diasSinRegistro !== null && p.diasSinRegistro >= config.diasSinRegistroAlerta) lista.push({ id: `sin-registro-${p.id}`, tipo: 'sin-registro', paciente: p, detalle: `${p.diasSinRegistro} días sin registrar tomas` })
    for (const m of p.meds) if (m.inv === 0) lista.push({ id: `inventario-${p.id}-${m.f}`, tipo: 'inventario', paciente: p, detalle: `${m.nombre}: sin unidades` })
  }
  return lista.map((a) => ({ ...a, revisada: revisadas[a.id] || null }))
}
export const TIPOS_ALERTA = {
  critica: { texto: 'Adherencia crítica', icono: 'octagon-alert', color: 'text-critico bg-critico-50' },
  'sin-registro': { texto: 'Sin registros', icono: 'calendar-x', color: 'text-[#8A4B00] bg-mejorable-50' },
  inventario: { texto: 'Medicación agotada', icono: 'package-x', color: 'text-navy bg-navy-50' },
}

/** Código nuevo PAC-{CENTRO}-NNN (en Laravel: secuencia por centro, único). */
export function siguienteCodigo() {
  const usados = pacientes({ incluirInactivos: true }).map((p) => Number(p.codigo.slice(-3)))
  return `PAC-${config.medico.centroCodigo}-${String(Math.max(0, ...usados) + 1).padStart(3, '0')}`
}

/** CSV seudonimizado (sin nombre ni teléfono: el servidor no los tiene). */
export function exportarCSV(lista) {
  const filas = [['codigo_paciente', 'centro', 'enfermedades', 'farmaco', 'fecha_programada', 'estado', 'registrada_en', 'barreras', 'dimensiones_oms', 'adherencia_30d_farmaco']]
  for (const p of lista) {
    for (const t of p.tomas) {
      const med = p.meds[t.tratamiento]
      const bs = t.barreras.map((b) => datos.barreras.find((x) => x.id === b))
      filas.push([p.codigo, config.medico.centroCodigo, p.enfermedades.join('|'), med.nombre, t.programada.toISOString(), t.estado, t.registrada?.toISOString() ?? '', bs.map((b) => b?.id).join('|'), bs.map((b) => b?.dimension).join('|'), med.pct ?? ''])
    }
  }
  const csv = filas.map((f) => f.map((v) => `"${String(v).replaceAll('"', '""')}"`).join(';')).join('\n')
  const a = Object.assign(document.createElement('a'), { href: URL.createObjectURL(new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8' })), download: `adhere-export-${ymd(new Date())}.csv` })
  a.click()
  URL.revokeObjectURL(a.href)
}

// ---------- Formato ----------
export const fmtC = {
  fecha: (d) => (d ? new Date(d).toLocaleDateString('es-ES', { day: '2-digit', month: '2-digit', year: 'numeric' }) : '—'),
  fechaCorta: (d) => (d ? new Date(d).toLocaleDateString('es-ES', { day: 'numeric', month: 'short' }).replace('.', '') : '—'),
  relativa(d) {
    if (!d) return 'Nunca'
    const dias = Math.floor((hoy0() - new Date(new Date(d).toDateString())) / 86400000)
    const hora = new Date(d).toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit' })
    if (dias <= 0) return `Hoy, ${hora}`
    if (dias === 1) return `Ayer, ${hora}`
    return `Hace ${dias} días`
  },
  enfermedades: (ids) => ids.map((id) => enfermedad(id)?.nombre).join(', '),
}
export const TENDENCIA = {
  mejora: { texto: 'Mejora', icono: 'trending-up', clase: 'text-[#1E7A3F]' },
  estable: { texto: 'Estable', icono: 'minus', clase: 'text-muted' },
  empeora: { texto: 'Empeora', icono: 'trending-down', clase: 'text-[#B42318]' },
}

// ---------- Barra lateral ----------
class SidebarClinico extends HTMLElement {
  connectedCallback() {
    const activa = this.getAttribute('activa')
    const pendientes = alertas().filter((a) => !a.revisada).length
    const item = (id, href, icono, texto, extra = '') => {
      const on = id === activa
      return `<a href="${href}" ${on ? 'aria-current="page"' : ''} class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-[15px] transition ${on ? 'bg-white/12 font-semibold text-white' : 'text-white/75 hover:bg-white/8 hover:text-white'}">
        ${iconoSvg(icono, 'size-5 shrink-0')}<span class="flex-1">${texto}</span>${extra}</a>`
    }
    this.innerHTML = `
      <aside class="fixed inset-y-0 left-0 z-30 flex w-64 flex-col bg-[#0D253F] px-4 py-6 text-white">
        <a href="/clinico/pacientes.html" class="mb-8 flex items-center gap-3 px-2">
          <img src="/icono.svg" alt="" class="size-10 rounded-xl ring-1 ring-white/15">
          <span><span class="block font-display text-lg leading-tight font-bold">Adhere</span><span class="block text-xs tracking-wide text-white/60 uppercase">Panel clínico</span></span>
        </a>
        <button type="button" class="btn mb-6 w-full bg-salud text-navy hover:brightness-95" @click="$dispatch('nuevo-paciente')">${iconoSvg('plus', 'size-5')}Añadir paciente</button>
        <nav aria-label="Panel clínico" class="space-y-1">
          ${item('pacientes', '/clinico/pacientes.html', 'users', 'Pacientes activos')}
          ${item('alertas', '/clinico/alertas.html', 'bell-ring', 'Alertas críticas', pendientes ? `<span class="tnum min-w-6 rounded-full bg-critico px-2 py-0.5 text-center text-xs font-bold text-white" aria-label="${pendientes} sin revisar">${pendientes}</span>` : '')}
        </nav>
        <div class="mt-auto border-t border-white/10 pt-4">
          <p class="px-2 text-sm font-semibold">${config.medico.nombre}</p>
          <p class="px-2 text-xs text-white/60">${config.medico.centro}</p>
          <a href="/clinico/login.html" class="mt-3 flex min-h-10 items-center gap-2 rounded-lg px-2 text-sm text-white/75 hover:bg-white/8 hover:text-white">${iconoSvg('log-out', 'size-4')}Cerrar sesión</a>
        </div>
      </aside>

      <div x-data="nuevoPaciente" @nuevo-paciente.window="abrir()" @keydown.escape.window="abierto = false">
        <template x-if="abierto">
          <div>
            <div class="fixed inset-0 z-40 bg-navy/50" @click="abierto = false"></div>
            <div class="fixed inset-0 z-50 flex items-center justify-center p-6 pointer-events-none">
              <div class="card pointer-events-auto w-full max-w-xl p-7 shadow-flotante" role="dialog" aria-modal="true" aria-labelledby="t-nuevo" x-trap.noscroll="true">
                <div class="flex items-start justify-between">
                  <h2 id="t-nuevo" class="text-xl font-bold">Añadir paciente</h2>
                  <button type="button" class="-mt-1 -mr-2 flex size-10 items-center justify-center rounded-lg hover:bg-fondo" @click="abierto = false" aria-label="Cerrar">${iconoSvg('x', 'size-5')}</button>
                </div>

                <template x-if="paso === 'datos'">
                  <div>
                    <p class="mt-1 text-sm text-muted">Se genera un código para que el paciente se registre en la app. Puedes precargar sus enfermedades y su medicación (opcional).</p>
                    <fieldset class="mt-5">
                      <legend class="campo-label text-sm">Enfermedades</legend>
                      <div class="flex flex-wrap gap-2">
                        <template x-for="e in $datos.enfermedades.filter(e => e.activa)" :key="e.id">
                          <button type="button" class="rounded-full border px-4 py-2 text-sm font-semibold" :class="enfermedades.includes(e.id) ? 'border-navy bg-navy text-white' : 'border-[#D0DBE5] bg-white text-navy hover:bg-fondo'" :aria-pressed="enfermedades.includes(e.id)" @click="alternarEnf(e.id)" x-text="e.nombre"></button>
                        </template>
                      </div>
                    </fieldset>
                    <fieldset class="mt-5">
                      <legend class="campo-label text-sm">Medicación</legend>
                      <div class="flex flex-wrap gap-2">
                        <template x-for="id in meds" :key="id">
                          <button type="button" class="flex items-center gap-1.5 rounded-full border border-navy bg-navy px-4 py-2 text-sm font-semibold text-white" @click="meds = meds.filter(x => x !== id)" :aria-label="'Quitar ' + $datos.farmacos.find(f => f.id === id).nombre">
                            <span x-text="$datos.farmacos.find(f => f.id === id).nombre + ' ' + $datos.farmacos.find(f => f.id === id).concentracion"></span>${iconoSvg('x', 'size-4')}
                          </button>
                        </template>
                        <template x-for="f in farmacosDisponibles" :key="f.id">
                          <button type="button" class="flex items-center gap-1.5 rounded-full border border-dashed border-[#B8C2D0] px-4 py-2 text-sm font-semibold text-navy hover:bg-fondo" @click="meds.push(f.id)">
                            ${iconoSvg('plus', 'size-4')}<span x-text="f.nombre + ' ' + f.concentracion"></span>
                          </button>
                        </template>
                      </div>
                      <p class="mt-2 text-sm text-muted">El paciente indicará los horarios y la cantidad al registrarse.</p>
                    </fieldset>
                    <div class="mt-7 flex justify-end gap-3">
                      <button type="button" class="btn-secundario" @click="abierto = false">Cancelar</button>
                      <button type="button" class="btn-primario" @click="generar">Generar código</button>
                    </div>
                  </div>
                </template>

                <template x-if="paso === 'codigo'">
                  <div class="area-impresion">
                    <p class="mt-1 text-sm text-muted">Entrega este código al paciente. Lo escribirá en la app, en el paso “Tu perfil”.</p>
                    <p class="codigo-paciente mt-5 rounded-xl border-2 border-dashed border-navy/30 bg-navy-50 py-6 text-center font-display text-4xl text-navy" x-text="codigo"></p>
                    <p class="mt-3 text-sm text-muted" x-show="enfermedades.length || meds.length">
                      Precargado: <span x-text="[...enfermedades.map(e => $datos.enfermedades.find(x => x.id === e).nombre), ...meds.map(m => $datos.farmacos.find(f => f.id === m).nombre)].join(', ')"></span>
                    </p>
                    <div class="no-imprimir mt-7 flex justify-end gap-3">
                      <button type="button" class="btn-secundario" @click="copiar"><span x-text="copiado ? 'Copiado' : 'Copiar'"></span></button>
                      <button type="button" class="btn-secundario" @click="imprimir">${iconoSvg('printer', 'size-5')}Imprimir</button>
                      <button type="button" class="btn-primario" @click="location.href = '/clinico/pacientes.html'">Listo</button>
                    </div>
                  </div>
                </template>
              </div>
            </div>
          </div>
        </template>
      </div>`
  }
}
if (!customElements.get('sidebar-clinico')) customElements.define('sidebar-clinico', SidebarClinico)

// ---------- Modal "Añadir paciente" (disponible en todas las pantallas del panel) ----------
export const nuevoPaciente = () => ({
  abierto: false,
  paso: 'datos',
  enfermedades: [],
  meds: [],
  codigo: '',
  copiado: false,
  abrir() { Object.assign(this, { abierto: true, paso: 'datos', enfermedades: [], meds: [], codigo: '', copiado: false }) },
  get farmacosDisponibles() { return datos.farmacos.filter((f) => !this.meds.includes(f.id) && (!this.enfermedades.length || f.enfermedades.some((e) => this.enfermedades.includes(e)))) },
  alternarEnf(id) { this.enfermedades = this.enfermedades.includes(id) ? this.enfermedades.filter((x) => x !== id) : [...this.enfermedades, id] },
  generar() {
    // SERVIDOR: crea `pacientes` (estado pendiente) + precarga. El código lo canjea el paciente en el onboarding.
    this.codigo = siguienteCodigo()
    const panel = estadoPanel.get()
    panel.nuevos.push({ codigo: this.codigo, enfermedades: this.enfermedades, meds: this.meds.map((f) => ({ f, dosis: farmaco(f).concentracion, horas: ['08:00'], p0: 0, p1: 0, inv: null })) })
    estadoPanel.set({ nuevos: panel.nuevos })
    this.paso = 'codigo'
  },
  async copiar() { await navigator.clipboard?.writeText(this.codigo); this.copiado = true },
  imprimir() { window.print() },
})

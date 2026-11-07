// Datos [DEMO] del prototipo. En Laravel vendrán de la base de datos (seeders) y de la administración.
// Ningún texto clínico es real: todo está marcado como [DEMO] hasta que Adhere entregue el contenido validado.

const demo = (s) => `[DEMO] ${s}`

export const enfermedades = [
  { id: 'hipertension', nombre: 'Hipertensión', activa: true },
  { id: 'hipercolesterolemia', nombre: 'Hipercolesterolemia', activa: true },
  { id: 'diabetes', nombre: 'Diabetes', activa: false },
  { id: 'epoc', nombre: 'EPOC', activa: false },
]

const seccionesDemo = (nombre) => ({
  para_que_sirve: demo(`Texto pendiente de validar sobre para qué sirve ${nombre}.`),
  si_no_lo_tomo: demo(`Texto pendiente de validar sobre qué ocurre si no se toma ${nombre}.`),
  como_se_administra: demo(`Texto pendiente de validar sobre cómo se administra ${nombre}.`),
  efectos_secundarios: demo(`Texto pendiente de validar sobre los efectos secundarios de ${nombre}.`),
  otras_formas: demo(`Texto pendiente de validar sobre otras formas farmacéuticas de ${nombre}.`),
  dosis_olvidada: demo(`Instrucciones pendientes de validar sobre qué hacer si se olvida una dosis de ${nombre}.`),
  fuente: demo('Fuente pendiente de indicar por Adhere'),
  revisado: '2026-10-30',
})

export const farmacos = [
  { id: 'enalapril', nombre: 'Enalapril', principio: 'Enalapril', concentracion: '10 mg', enfermedades: ['hipertension'], unidades: ['comprimido'] },
  { id: 'amlodipino', nombre: 'Amlodipino', principio: 'Amlodipino', concentracion: '5 mg', enfermedades: ['hipertension'], unidades: ['comprimido'] },
  { id: 'losartan', nombre: 'Losartán', principio: 'Losartán', concentracion: '50 mg', enfermedades: ['hipertension'], unidades: ['comprimido'] },
  { id: 'atorvastatina', nombre: 'Atorvastatina', principio: 'Atorvastatina', concentracion: '20 mg', enfermedades: ['hipercolesterolemia'], unidades: ['comprimido'] },
  { id: 'simvastatina', nombre: 'Simvastatina', principio: 'Simvastatina', concentracion: '20 mg', enfermedades: ['hipercolesterolemia'], unidades: ['comprimido'] },
].map((f) => ({ ...f, ...seccionesDemo(f.nombre) }))

export const unidades = [
  { id: 'comprimido', singular: 'comprimido', plural: 'comprimidos' },
  { id: 'capsula', singular: 'cápsula', plural: 'cápsulas' },
  { id: 'ml', singular: 'ml', plural: 'ml' },
  { id: 'gota', singular: 'gota', plural: 'gotas' },
  { id: 'sobre', singular: 'sobre', plural: 'sobres' },
]

export const dimensionesOMS = {
  paciente: 'Relacionadas con el paciente',
  tratamiento: 'Relacionadas con el tratamiento',
  enfermedad: 'Relacionadas con la enfermedad',
  sistema: 'Relacionadas con el sistema sanitario',
  socioeconomica: 'Socioeconómicas',
}

// `simple: true` → aparece en la vista simplificada (máximo 6).
export const barreras = [
  { id: 'olvido', dimension: 'paciente', texto: 'Me olvidé', simple: true, recomendacion: demo('Recomendación pendiente de validar para olvidos.') },
  { id: 'no-necesito', dimension: 'paciente', texto: 'No creo que la necesite', simple: false, recomendacion: demo('Recomendación pendiente de validar.') },
  { id: 'efectos', dimension: 'tratamiento', texto: 'Me sienta mal o tengo efectos secundarios', simple: true, recomendacion: demo('Recomendación pendiente de validar sobre efectos secundarios.') },
  { id: 'tragar', dimension: 'tratamiento', texto: 'Me cuesta tragarla', simple: false, recomendacion: demo('Recomendación pendiente de validar.') },
  { id: 'sabor', dimension: 'tratamiento', texto: 'No me gusta el sabor', simple: false, recomendacion: demo('Recomendación pendiente de validar.') },
  { id: 'me-encuentro-bien', dimension: 'enfermedad', texto: 'Me encuentro bien, no noto síntomas', simple: true, recomendacion: demo('Recomendación pendiente de validar.') },
  { id: 'sin-receta', dimension: 'sistema', texto: 'No tenía receta', simple: false, recomendacion: demo('Recomendación pendiente de validar.') },
  { id: 'dudas', dimension: 'sistema', texto: 'Tengo dudas y no pude consultar', simple: true, recomendacion: demo('Recomendación pendiente de validar.') },
  { id: 'se-acabo', dimension: 'socioeconomica', texto: 'Se me acabó y no pude comprarla', simple: true, recomendacion: demo('Recomendación pendiente de validar.') },
  { id: 'fuera-casa', dimension: 'socioeconomica', texto: 'No estaba en casa', simple: true, recomendacion: demo('Recomendación pendiente de validar.') },
]

// Códigos de paciente que "existen" en el servidor simulado.
export const codigos = {
  'PAC-TGN-001': { estado: 'activo', precarga: { enfermedades: ['hipertension'], farmacos: ['enalapril'] } },
  'PAC-TGN-002': { estado: 'vinculado' },
  'PAC-TGN-003': { estado: 'activo', precarga: { enfermedades: ['hipertension', 'hipercolesterolemia'], farmacos: [] } },
  'PAC-TGN-004': { estado: 'inactivo' },
  'PAC-TGN-005': { estado: 'activo', precarga: null },
}

export const config = {
  ventanaDuplicadosMin: 30,
  diasAvisoInventario: 5,
  telefonoHabilitado: false,
  emailSoporte: 'soporte@adhere.example',
  videoTutorial: null,
  avisoLegalVersion: '[DEMO] v0.1',
}

export const avisoLegal = [
  { titulo: 'Responsable del tratamiento', texto: demo('Pendiente de definir por Adhere y las instituciones del estudio.') },
  { titulo: 'Finalidad', texto: demo('Estudio piloto de apoyo a la adherencia terapéutica.') },
  { titulo: 'Datos que se tratan', texto: demo('Código de paciente, enfermedades, medicación, horarios de tomas, registros de tomas, motivos por los que no se toma la medicación, preferencias de la aplicación e idioma. Tu nombre se guarda solo en este dispositivo.') },
  { titulo: 'Plazo de conservación', texto: demo('Los datos se eliminan o anonimizan al finalizar el plazo establecido para el estudio.') },
  { titulo: 'Base legal', texto: demo('Consentimiento explícito, conforme al RGPD (UE 2016/679) y a la LOPDGDD 3/2018.') },
  { titulo: 'Tus derechos', texto: demo('Puedes solicitar la eliminación de tus datos desde Mi perfil › Privacidad y seguridad.') },
]

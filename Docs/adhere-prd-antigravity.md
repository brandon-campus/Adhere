# Adhere — PRD técnico para desarrollo

> Versión: 2.0 (para construcción con agente de código)
> Fecha: 3 de noviembre de 2026
> Autor: Brandon Candia (Labora) para Operia Soluciones Inteligentes / Adhere
> Cliente final: Paula García Martínez (Adhere)
> Entrega final del MVP: 13 de noviembre de 2026
> Fuentes: reuniones del 16/10 y 26/10, prototipo de pantallas (Lovable), contrato de desarrollo

---

## 0. Instrucciones para el agente de desarrollo

Lee este documento completo antes de escribir código. Reglas generales:

1. **Stack obligatorio:** PHP + Laravel + MySQL. Es un requisito institucional del Institut Català de la Salut (ICS). No propongas ni uses otro backend ni otra base de datos.
2. **Construye solo el MVP (sección 5).** Lo marcado como **Fase 2** no se implementa, pero el modelo de datos debe permitir agregarlo sin migraciones destructivas (sección 7).
3. **Nunca inventes contenido clínico.** Fármacos, guías, textos sobre enfermedades y barreras se cargan desde la administración. Usa datos ficticios claramente marcados (`[DEMO]`) en los seeders.
4. **Nunca uses datos reales de pacientes** en desarrollo ni en pruebas.
5. **Nada de texto de relleno.** La clienta pidió expresamente quitar mensajes decorativos que "suenan a IA" (por ejemplo "Registro en tiempo real", "¡Excelente adherencia! 🎉", indicadores luminosos sin función). Cada texto en pantalla debe aportar información o acción.
6. **Todo texto de interfaz va en archivos de traducción** (`es`, `ca`, `en`). Ningún string visible hardcodeado.
7. Lo marcado **[A CONFIRMAR]** se implementa de forma configurable o con un valor por defecto razonable, y se deja anotado en `DECISIONES.md`.
8. Al terminar cada módulo, actualiza `DECISIONES.md` con las decisiones técnicas tomadas y `README.md` con cómo correr el proyecto.

---

## 1. Contexto

Adhere es una plataforma de apoyo a la **adherencia terapéutica** para pacientes crónicos. Se validará en un **estudio piloto cualitativo** con la Universitat Rovira i Virgili / IDIAP Jordi Gol, en Cataluña, con pacientes con **hipertensión** e **hipercolesterolemia** (piloto cardiovascular).

- Hasta **30 pacientes**, en grupos focales de unas 6 personas.
- Al inicio, **un solo hospital o centro**. Más adelante, varios centros.
- Sin rango de edad acotado: debe funcionar bien para **personas mayores** con poca experiencia digital.
- Modelo de negocio futuro: B2B, licencias por paciente para hospitales y centros de salud.

El problema: los pacientes abandonan o cumplen mal sus tratamientos por olvidos, dudas, efectos secundarios o dificultades prácticas, y el equipo sanitario no se entera a tiempo. Adhere registra las tomas, **detecta por qué no se toma la medicación (barreras)**, informa al paciente con contenido verificado y le devuelve esa información al profesional.

---

## 2. Arquitectura general

Una sola aplicación Laravel con dos interfaces y un panel de administración:

| Interfaz | Usuarios | Dispositivo | Acceso |
|----------|----------|-------------|--------|
| **App del paciente** (PWA) | Paciente | Móvil (no optimizar para escritorio) | Código de vinculación |
| **Panel clínico** | Médico / enfermería | Solo escritorio (no hace falta versión móvil) | Email + contraseña |
| **Administración** | Superadministrador (equipo Adhere) | Escritorio | Email + contraseña |

### Requisitos técnicos

- **Backend:** Laravel (última versión LTS estable) + MySQL 8.
- **Frontend:** a elección del agente dentro del ecosistema Laravel (recomendado: Blade + Livewire + Alpine.js, o Inertia). Debe cumplir:
  - Navegación entre pestañas de la app del paciente lo más fluida posible (la clienta notó una carga de ~0,5 s; minimizarla).
  - App del paciente instalable como **PWA**: manifest, service worker, iconos y modo standalone.
- **Notificaciones:** Web Push (VAPID) desde el servidor con tareas programadas (Laravel Scheduler + colas).
  - ⚠️ En iPhone, las notificaciones web **solo funcionan si la app se agregó a la pantalla de inicio** (iOS 16.4+). El onboarding debe guiar ese paso (ver 5.1).
- **Asistente IA:** llamadas a una API de LLM desde Laravel, con recuperación sobre documentos cargados (RAG). Proveedor **[A CONFIRMAR]**, con preferencia por procesamiento en la UE. Encapsular el proveedor detrás de una interfaz (`AssistantProvider`) para poder cambiarlo.
- **Alojamiento:** servidor en la Unión Europea **[proveedor A CONFIRMAR]**.
- **Idiomas:** castellano (por defecto), catalán e inglés, con localización de Laravel. El contenido clínico de la base de datos también debe ser traducible (campos por idioma o tabla de traducciones).

---

## 3. Roles y permisos

| Rol | MVP | Puede |
|-----|-----|-------|
| **Superadministrador** | ✅ | Crear centros; dar de alta, bloquear y dar de baja médicos; gestionar fármacos, enfermedades, barreras, contenidos, guías del asistente y aviso legal; exportar datos. |
| **Médico / profesional sanitario** | ✅ | Ver y gestionar solo los pacientes de su centro vinculados a él; generar códigos de vinculación; registrar intervenciones y notas; exportar datos de sus pacientes. |
| **Paciente** | ✅ | Usar la app del paciente sobre sus propios datos. |
| **Administrador de centro** | Fase 2 | Dar de alta y de baja médicos de su centro. |
| **Cuidador** | Fase 2 | Ver (o ver y editar, según el permiso que otorgue el paciente) los datos de un paciente. |

Reglas:
- Todo dato clínico pertenece a un **centro**. Un médico nunca ve pacientes de otro centro.
- Usar Policies/Gates de Laravel para todos los accesos. Los tests deben cubrir que un médico no accede a pacientes ajenos.

---

## 4. Privacidad y protección de datos

Se tratan datos de salud bajo el RGPD y la LOPDGDD. Requisitos de diseño:

1. **Seudonimización:** en el servidor el paciente se identifica por un **código de paciente** (formato `PAC-XXX-NNN`, por ejemplo `PAC-TGN-001`). El **nombre del paciente se guarda solo en el dispositivo** (localStorage) y nunca se envía al servidor.
2. **Datos mínimos en servidor:** código de paciente, enfermedades, medicación, pautas, registros de tomas, barreras, preferencias de interfaz, idioma y notificaciones. **Teléfono: [A CONFIRMAR]**. En el MVP es un campo opcional y desactivable desde configuración, porque solo tendría sentido si se envían SMS (fuera de alcance).
3. **Consentimiento explícito:** casilla obligatoria de aceptación (no basta con "Siguiente"). Guardar fecha, hora y versión del texto aceptado.
4. **Aviso legal editable** por el superadministrador, con versionado. ⚠️ El texto del prototipo muestra el nombre y el DNI de una persona física como responsable: **no copiarlo**. Usar un texto placeholder `[DEMO]` hasta que Adhere entregue el definitivo.
5. **Plazo de conservación** configurable (el prototipo indica 5 meses) y comando programado que elimine o anonimice los datos vencidos.
6. **Seguridad:**
   - HTTPS obligatorio.
   - Contraseñas con hash (bcrypt/argon2).
   - Rate limiting en login y en el canje de códigos.
   - Cifrado a nivel de campo para notas clínicas y mensajes del asistente.
   - Registro de auditoría de accesos del personal sanitario a fichas de pacientes.
   - 2FA para médicos y superadministrador: recomendado, **[A CONFIRMAR]**.
7. **Asistente IA:** no enviar al proveedor del LLM ningún identificador del paciente; solo la pregunta y el contexto recuperado.

---

## 5. Funcionalidades del MVP

### 5.1 App del paciente — Onboarding

**Pantalla 1 — Bienvenida**
- Logo Adhere, lema "Entiende tu tratamiento y resuelve tus dudas para mejorar tu salud".
- Tres tarjetas: "Registramos las tomas de tu medicación", "Te ayudamos a resolver tus dudas", "Te explicamos tu enfermedad y tu tratamiento".
- Botón "Siguiente" y enlace "Ya tengo cuenta · Iniciar sesión" (recuperación en otro dispositivo, ver más abajo).

**Pantalla 2 — Aviso legal y privacidad**
- Aviso destacado fijo: "Adhere no diagnostica, no sustituye la consulta médica ni modifica el tratamiento…".
- Texto legal con scroll (desde la administración).
- Casilla obligatoria "He leído y acepto". El botón "Siguiente" solo se activa con la casilla marcada.

**Pantalla 3 — Tu perfil (paso 1 de 2)**
- **Código del paciente** (obligatorio), facilitado por el profesional. Se valida contra el servidor: debe existir, estar activo y no estar ya vinculado a otro dispositivo, salvo recuperación.
- Nombre del paciente (opcional, **solo en el dispositivo**, con la leyenda "Se guarda solo en este dispositivo").
- Teléfono con prefijo: solo si la configuración lo habilita **[A CONFIRMAR]**.
- Enfermedades (al menos una): se listan solo las enfermedades **activas** en la base. En el piloto, hipertensión e hipercolesterolemia. El catálogo admite más (diabetes, EPOC), desactivadas por defecto.
- Si el profesional ya precargó enfermedades o medicación al generar el código, aparecen preseleccionadas.

**Pantalla 4 — Configuración (paso 2 de 2)**
- **Tipo de interfaz** (obligatorio): "Interfaz simplificada" o "Interfaz completa" (ver 5.7).
- **Tamaño de letra**: control − / + con **vista previa en vivo** de un texto de ejemplo. Por decisión de la clienta se configura aquí y después queda en Ajustes, no en la pantalla principal.
- **Tipo de notificación**: por cada toma, diaria, semanal o quincenal.
- **Medicamentos** (al menos uno):
  - Selección **desde la biblioteca de fármacos** con buscador. No se escriben a mano, para poder vincular la información verificada.
  - Si el fármaco no está, opción "No encuentro mi medicamento", que crea una entrada pendiente de revisión por el profesional **[A CONFIRMAR]**.
  - Cantidad y unidad (comprimido/s, cápsula/s, ml…).
  - Horario de las tomas (ver 5.3, "Modificar alarmas").
  - "Añadir medicamento" para agregar más.
- Botones "Atrás" y "Finalizar registro".

**Pantalla 5 — Instalar y activar avisos** (nueva, no está en el prototipo)
- Instrucciones ilustradas para agregar la app a la pantalla de inicio, según el sistema detectado (iOS Safari / Android Chrome).
- Botón para pedir el permiso de notificaciones, mostrado **después** de la instalación en iOS.
- Si el paciente no instala la app o no da permiso, se le recuerda en Inicio con un aviso discreto y descartable.

**Recuperación en otro dispositivo:** "Iniciar sesión" pide el código de paciente y un PIN de 4 dígitos creado en el onboarding **[A CONFIRMAR el mecanismo]**. Como alternativa, el profesional puede regenerar el código desde el panel. El nombre no se recupera, porque solo vive en el dispositivo.

### 5.2 App del paciente — Inicio

- Saludo con el nombre local ("¡Hola, Paula!") y fecha.
- **Botón principal "Registrar toma"**, grande y siempre visible.
- **Adherencia del mes**: anillo con porcentaje y enlace "Ver gráfico mensual".
- **Próximas tomas**: medicamento, dosis y hora.
- **Registro de toma:** al pulsar una toma (o desde una notificación) aparece "¿Tomaste [fármaco]?" con "Sí" y "No la tomé".
  - **Sí** → registra la toma con fecha y hora.
  - **No la tomé** → abre la **pantalla de barreras** (5.2.1).
- **Control de duplicados:** si ya existe un registro de la misma toma en los últimos 30 minutos, pedir confirmación: "Ya registraste esta toma hace X minutos. ¿Quieres registrarla otra vez?". Ventana configurable.

#### 5.2.1 Pantalla de barreras (nueva, no está en el prototipo)

Es el núcleo diferencial del producto. Cuando el paciente marca "No la tomé":

1. Pregunta "¿Por qué no la has tomado?" con opciones en lenguaje sencillo, agrupadas internamente según las **5 dimensiones de adherencia de la OMS**:
   - Relacionadas con el paciente.
   - Relacionadas con el tratamiento.
   - Relacionadas con la enfermedad.
   - Relacionadas con el sistema o el equipo sanitario.
   - Socioeconómicas.
2. Selección de una o varias opciones, más "Otro motivo" con texto libre opcional.
3. Al guardar, mostrar al paciente la recomendación asociada a esa barrera, si existe, y un acceso a "Qué hacer si olvidé una dosis" del fármaco.

El catálogo de barreras (texto, dimensión OMS y recomendación) se gestiona desde la administración. Seeder con estos ejemplos `[DEMO]`, pendientes de validar por Adhere:
- *Paciente:* "Me olvidé", "No creo que la necesite".
- *Tratamiento:* "Me sienta mal / efectos secundarios", "Me cuesta tragarla", "No me gusta el sabor".
- *Enfermedad:* "Me encuentro bien, no noto síntomas".
- *Sistema sanitario:* "No tenía receta", "Tengo dudas y no pude consultar".
- *Socioeconómicas:* "Se me acabó y no pude comprarla", "No estaba en casa".

En la vista simplificada se muestran como máximo 5 o 6 opciones grandes; en la completa, todas.

### 5.3 App del paciente — Tratamiento

- Selector de medicamento con flechas ‹ › (nombre y pauta, por ejemplo "ENALAPRIL · 10 mg al día").
- Acordeón con la información del fármaco, desde la biblioteca:
  - ¿Para qué sirve?
  - Qué ocurre si no lo tomo
  - Cómo se administra
  - Efectos secundarios
  - Otras formas farmacéuticas
- **Inventario:** el paciente indica cuántas unidades tiene. Se descuenta una unidad por cada toma registrada como "Sí". Aviso cuando quedan menos de N días de tratamiento (N configurable, por defecto 5).
- Botón **"He olvidado una toma"** (amarillo): muestra las instrucciones de dosis olvidada de ese fármaco y permite registrar la toma tardía o la barrera.
- Botón **"Modificar alarmas"**: hoja inferior con horas (una o varias, "Añadir hora"), días de la semana (L–D) y duración (número + unidad, o "Indefinido").

### 5.4 App del paciente — Asistente

- Chat de texto con saludo inicial "¡Hola! Soy tu asistente Adhere. ¿En qué puedo ayudarte hoy?".
- Responde **solo con información recuperada de las guías oficiales** cargadas por el superadministrador, más la ficha de los fármacos del paciente.
- **Reglas obligatorias:**
  - Si no encuentra respuesta en las guías: "No tengo esa información. Consulta con tu profesional sanitario".
  - No diagnostica, no recomienda cambiar dosis ni suspender medicación.
  - Ante señales de alarma (dolor en el pecho, dificultad para respirar, pérdida de conocimiento, entre otras; lista configurable), responde con un mensaje fijo de derivación a urgencias (112) sin pasar por el LLM.
  - Aviso fijo visible: "Este asistente no sustituye la consulta médica".
- Usa el contexto de las barreras recientes del paciente para personalizar la recomendación, sin enviar identificadores.
- Guarda las conversaciones cifradas, asociadas al código de paciente, para revisión del estudio **[A CONFIRMAR si el profesional las ve]**.
- **Fuera del MVP:** entrada por voz. El icono de micrófono del prototipo no se implementa.

> ⚠️ Pendiente regulatorio: Adhere debe confirmar con el comité de ética / IDIAP que el asistente no se considera producto sanitario según el MDR. Construir el módulo detrás de un **flag de activación** (`ASSISTANT_ENABLED`) para poder desactivarlo sin tocar código.

### 5.5 App del paciente — Mi enfermedad

- Una sección por cada enfermedad del paciente.
- Tarjetas de contenido gestionadas desde la administración, de tipo:
  - **Vídeo** (enlace embebido de YouTube), por ejemplo "¿Qué es la hipertensión?".
  - **Texto / órganos**, por ejemplo "¿A qué parte de mi cuerpo daña?".
  - **Audio** ("Consejos diarios"): soportar el tipo, pero el contenido lo produce Adhere. Si no hay audios cargados, la tarjeta no se muestra.

### 5.6 App del paciente — Mi perfil

- Cabecera: inicial, nombre local, código de paciente.
- **Datos personales:** enfermedades y medicación, editable.
- **Ajustes:** notificaciones, idioma (Español / Català / English), tamaño de letra, modo claro (modo oscuro opcional, baja prioridad), cerrar sesión.
- **Privacidad y seguridad:** ver el aviso legal aceptado y solicitar la eliminación de datos (genera una solicitud para el superadministrador).
- **Ayuda y soporte:** vídeo tutorial (enlace configurable) y correo de soporte configurable.
- **Fuera del MVP (Fase 2):** "Mis perfiles", "Invitar cuidador" y "Soy cuidador". No mostrar esos elementos en el MVP.

### 5.7 Vistas simplificada y completa

| Elemento | Simplificada | Completa |
|----------|-------------|----------|
| Tamaño de letra base | Mayor (mínimo 18 px) | Estándar (16 px), ajustable |
| Inicio | Botón "Registrar toma" + próximas tomas + adherencia en texto simple | Todo lo anterior + anillo y acceso al gráfico mensual |
| Barreras | Máximo 6 opciones grandes | Catálogo completo + texto libre |
| Tratamiento | Para qué sirve, qué hacer si olvido una dosis, alarmas | Acordeón completo + inventario |
| Gráficos | No | Sí |
| Navegación inferior | 5 pestañas con iconos y etiquetas grandes | 5 pestañas estándar |

El paciente puede cambiar de vista desde Ajustes en cualquier momento.

### 5.8 Navegación inferior (app del paciente)

Cinco pestañas: **Inicio · Asistente · Tratamiento · Enfermedad · Perfil**. Por pedido de la clienta, la pestaña activa debe distinguirse con claridad, no solo por un cambio sutil de color: fondo resaltado, icono relleno y etiqueta en negrita. Debe funcionar también para personas con dificultades para distinguir colores.

### 5.9 Panel clínico (escritorio)

**Barra lateral:** logo, botón "+ Añadir paciente", "Pacientes activos", "Alertas críticas" (con contador).

**Añadir paciente**
- Genera un código de paciente único y, opcionalmente, precarga enfermedades y medicación.
- Muestra el código para entregarlo al paciente (copiar / imprimir).

**Pacientes activos**
- Buscador por código, tratamiento o nombre local *(el nombre no está en el servidor; buscar solo por código y tratamiento)*.
- Filtro por patología y por estado (Todos / Buena / Mejorable / Crítica).
- Columnas: código, patología, tratamiento, **adherencia por medicamento**, tendencia (Mejora / Estable / Empeora), estado, última toma, notas. Paula enviará la lista definitiva de columnas **[A CONFIRMAR]**; dejarlas fáciles de cambiar.

**Adherencia en semáforo** (decisión de la reunión del 26/10)
- Ya **no** se muestra un porcentaje general como dato principal.
- Se muestra **un cuadrado por medicamento**, coloreado según su adherencia:
  - 🟢 Buena: ≥ 90 %
  - 🟠 Mejorable: 80–89 %
  - 🔴 Crítica: < 80 %
  - Umbrales configurables **[A CONFIRMAR]**.
- El estado del paciente toma el peor color de sus medicamentos.

**Cálculo de adherencia:** tomas registradas como "Sí" ÷ tomas pautadas en el periodo (por defecto, últimos 30 días), por medicamento.

**Ficha del paciente**
- Evolución de la adherencia por mes (gráfico de barras, últimos 6 meses).
- Adherencia actual con semáforo.
- Tabla de medicación: medicamento, pauta, % de adherencia, semaforización, observaciones.
- **Barreras reportadas:** listado y resumen por dimensión OMS (es lo que el médico más necesita; no estaba en el prototipo).
- **Intervenciones realizadas:** registro manual del profesional (fecha + texto). Los SMS y llamadas automáticas del prototipo **no** se implementan.
- **Sugerencias para el facultativo:** resumen basado en reglas a partir de las barreras más frecuentes (texto configurable por barrera). No usa LLM en el MVP.
- Notas clínicas (cifradas).
- Regenerar código / desactivar paciente.

**Alertas críticas**
- Paciente en estado Crítico.
- Paciente sin registrar tomas durante N días (por defecto 3, configurable) **[A CONFIRMAR]**.
- Inventario agotado sin reposición.
- Alertas visibles en el panel. Aviso por email al médico: opcional, **[A CONFIRMAR]**.

**Exportación**
- CSV seudonimizado (sin nombre ni teléfono) con tomas, barreras y adherencia por paciente y medicamento, para el análisis del estudio. Formato final **[A CONFIRMAR]**.

### 5.10 Administración (superadministrador)

- **Centros:** alta, edición, activación.
- **Médicos:** alta con email y contraseña temporal (se cambia en el primer acceso), centro asignado, bloqueo y baja.
- **Biblioteca de fármacos:** CRUD e **importación desde CSV/Excel** (Adhere entrega la información en una carpeta compartida). Campos por fármaco, traducibles:
  - Nombre comercial y principio activo
  - Enfermedad(es) asociada(s)
  - Formas y unidades disponibles
  - ¿Para qué sirve?
  - Qué ocurre si no lo tomo
  - Cómo se administra
  - Efectos secundarios
  - Otras formas farmacéuticas
  - Qué hacer si olvido una dosis
  - Fuente verificada (texto o URL) y fecha de revisión
- **Enfermedades:** catálogo, con activación por piloto.
- **Contenidos de "Mi enfermedad":** vídeos, textos y audios por enfermedad.
- **Barreras:** catálogo con dimensión OMS, texto para el paciente y recomendación.
- **Guías del asistente:** subida de PDF, indexación para el RAG y listado de documentos activos.
- **Aviso legal:** editor con versiones.
- **Configuración general:** umbrales del semáforo, ventana de duplicados, días sin registro para alertar, plazo de conservación, teléfono activado sí/no, correo de soporte, enlace del vídeo tutorial.

---

## 6. Diseño

- **Paleta** (aproximada desde el prototipo, ajustar a los valores exactos de Adhere cuando los entregue):
  - Azul marino principal: `#14284B` (botones primarios, títulos).
  - Verde salud: `#7ED957` (acentos, pestaña activa, elementos destacados; no abusar).
  - Amarillo de aviso: `#FFC72C` ("He olvidado una toma", "No la tomé").
  - Semáforo: verde `#2EAD5B`, naranja `#F5A623`, rojo `#E0393E`.
  - Fondo: `#F5F8FB`; tarjetas blancas con bordes suaves.
- El azul transmite lo sanitario y el verde, salud natural. El verde no debe quedar chillón.
- Tipografía sans-serif legible (por ejemplo Inter). Contraste mínimo WCAG AA.
- Áreas táctiles mínimas de 48 × 48 px en la app del paciente.
- Estética **profesional y hecha a mano**: sin emojis decorativos, sin textos de relleno, sin indicadores que no informen nada.
- La app del paciente no se optimiza para escritorio; el panel clínico no se optimiza para móvil.

---

## 7. Modelo de datos (orientativo)

Entidades mínimas. El agente define los campos exactos y las migraciones.

- `centros`
- `users` (personal: superadmin, médico; preparado para `admin_centro`), con `centro_id` y `rol`
- `pacientes` (código, `centro_id`, `medico_id`, vista, tamaño de letra, idioma, notificaciones, PIN de recuperación con hash, teléfono opcional, estado)
- `consentimientos` (paciente, versión del aviso, fecha)
- `enfermedades` y `paciente_enfermedad`
- `farmacos` (con traducciones) y `farmaco_enfermedad`
- `tratamientos` (paciente + fármaco + dosis + unidad + inventario)
- `pautas` (horas, días, duración)
- `tomas` (pauta, programada_para, estado: tomada / no tomada / pendiente, registrada_en, registrada_por)
- `barreras` (catálogo, dimensión OMS, recomendación) y `toma_barrera`
- `contenidos` (enfermedad, tipo, URL / texto, idioma)
- `guias` y fragmentos indexados para el RAG
- `conversaciones_asistente` (cifradas)
- `intervenciones` y `notas_clinicas` (cifradas)
- `alertas`
- `push_subscriptions`
- `auditoria_accesos`
- `configuracion`

**Preparación para Fase 2** (no implementar interfaz, solo dejar el diseño compatible):
- El campo `registrada_por` en `tomas` admite paciente o cuidador.
- Una futura tabla `cuidador_paciente` con un permiso `solo_ver` o `ver_editar` no debe requerir cambios en `tomas` ni `pacientes`.
- El rol `admin_centro` ya existe en el enum de roles.

---

## 8. Datos de prueba (seeders)

- 1 centro `[DEMO] Hospital de prueba`.
- 1 superadministrador y 2 médicos.
- 8 pacientes ficticios (`PAC-TGN-001` a `PAC-TGN-008`) con mezcla de hipertensión e hipercolesterolemia, adherencias variadas (buena, mejorable, crítica) y 60 días de historial de tomas con barreras.
- Fármacos `[DEMO]`: enalapril, amlodipino, losartán, atorvastatina, simvastatina, con textos placeholder claramente marcados.
- Catálogo de barreras `[DEMO]` (sección 5.2.1).
- 1 guía `[DEMO]` en PDF para probar el asistente.

---

## 9. Orden de construcción y plazos

Entrega final: **13 de noviembre de 2026**. Revisión con la clienta los viernes; enviar el enlace de pruebas con 2 o 3 días de antelación para que pueda dar feedback por escrito.

| Bloque | Contenido | Objetivo |
|--------|-----------|----------|
| 1 | Base Laravel, auth del personal, roles y policies, centros, modelo de datos, seeders, deploy en entorno de pruebas | 5 nov |
| 2 | Onboarding completo, Inicio, registro de tomas, **barreras**, duplicados, vistas simplificada/completa, navegación | 6 nov (revisión) |
| 3 | Tratamiento, inventario, alarmas, Web Push, Mi enfermedad, Perfil y ajustes, idiomas | 9 nov |
| 4 | Panel clínico: lista con semáforo, ficha, alertas, añadir paciente, exportación; administración e importación de fármacos | 10 nov |
| 5 | Asistente IA con RAG, reglas de seguridad y flag de activación | 11 nov |
| 6 | Pruebas en iOS y Android, accesibilidad, seguridad, correcciones, deploy en producción (UE) | 13 nov (entrega) |

---

## 10. Criterios de aceptación del MVP

- [ ] Un paciente completa el onboarding con un código válido en menos de 3 minutos y recibe notificaciones en iOS (app instalada) y Android.
- [ ] Registrar una toma requiere como máximo 2 toques desde la notificación o desde Inicio.
- [ ] "No la tomé" siempre lleva a la pantalla de barreras, y la barrera aparece en la ficha del paciente del panel clínico.
- [ ] Un registro duplicado en menos de 30 minutos pide confirmación.
- [ ] El nombre del paciente no aparece en ninguna tabla de la base de datos ni en ningún log.
- [ ] Un médico no puede ver pacientes de otro centro ni de otro médico (tests incluidos).
- [ ] El semáforo por medicamento coincide con el cálculo de adherencia y los umbrales configurados.
- [ ] El asistente no responde fuera de las guías cargadas y deriva a urgencias ante señales de alarma (tests con preguntas de ejemplo).
- [ ] Toda la interfaz está disponible en castellano, catalán e inglés.
- [ ] La exportación CSV no contiene nombre ni teléfono.
- [ ] Lighthouse (app del paciente, móvil): Accesibilidad ≥ 90 y PWA instalable.
- [ ] `README.md` y `DECISIONES.md` actualizados.

---

## 11. Fuera de alcance (MVP)

- Cuidadores, perfiles múltiples y permisos "solo ver / ver y editar" → **Fase 2**.
- Panel del administrador de centro → **Fase 2**.
- SMS y llamadas automáticas.
- Entrada por voz en el asistente.
- Gamificación, puntos o recompensas (descartado por la clienta).
- Apps nativas Android/iOS.
- Integración con la historia clínica o los sistemas del ICS.
- Versión móvil del panel clínico.
- Producción de contenido clínico, vídeos, audios y traducciones de contenido (lo aporta Adhere).

---

## 12. Pendientes de la clienta

| Pendiente | Responsable | Bloquea |
|-----------|-------------|---------|
| Prototipo actualizado tras la reunión con farmacia hospitalaria | Paula | Ajustes de diseño |
| Columnas definitivas del panel clínico | Paula | Bloque 4 (se construye con las actuales) |
| Información de fármacos verificada (CSV/Excel) | Paula | Carga real de la biblioteca |
| Catálogo de barreras validado | Paula | Textos reales de barreras |
| Guías oficiales para el asistente (PDF) | Paula | Bloque 5 con contenido real |
| Confirmación regulatoria del asistente | Paula / IDIAP | Activar el asistente en el piloto |
| Texto legal definitivo y responsable del tratamiento | Adhere / instituciones | Puesta en producción |
| ¿Se pide teléfono al paciente? | Paula | Campo opcional |
| Proveedor de LLM y de hosting en la UE | Operia / Brandon | Bloques 5 y 6 |
| Respuesta del ICS sobre el stack | Paula | Nada (se sigue en Laravel) |

---

*Documento vivo. Actualizar con cada reunión y con cada cambio de alcance acordado con Operia.*

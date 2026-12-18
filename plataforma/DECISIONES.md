# Decisiones técnicas

Registro de decisiones tomadas durante el desarrollo y de los puntos **[A CONFIRMAR]** del PRD, con el valor por defecto aplicado. Se actualiza al terminar cada módulo.

## Bloque 1 — Base (3/11/2026)

### Stack
- **Laravel 13 + PHP 8.4 + MySQL 8.4 LTS.** Laravel ya no publica versiones LTS; se usa la última estable.
- **Livewire 4 + Alpine + Tailwind 4** para la app del paciente y el panel clínico. **Filament 5** para la administración del superadministrador (CRUD, importación).
- **Traducción de contenido clínico:** `spatie/laravel-translatable` (columnas JSON `es`/`ca`/`en`). Textos de interfaz en `lang/*.json` con el castellano como clave.
- **Iconos:** `mallardduck/blade-lucide-icons` (los mismos del prototipo).
- **Fuentes servidas localmente** (`@fontsource`) en vez de un CDN, para que el navegador del paciente no contacte a terceros (RGPD).
- **Tests con MySQL** (`adhere_testing`), no SQLite: se usan índices FULLTEXT y funciones de MySQL.
- **Laravel Boost** instalado (dependencia de desarrollo) para guías de código del proyecto.

### Modelo de datos
- **Tomas materializadas:** cada toma programada es una fila de `tomas`, generada desde las pautas (`tomas:materializar`, horizonte de 7 días). Así "Próximas tomas", recordatorios, alertas y adherencia leen la misma tabla.
- **Cuatro estados de toma:** `pendiente`, `tomada`, `no_tomada` (el paciente dijo que no, con barrera) y `sin_registro` (venció sin respuesta). Se separan los dos últimos porque para el estudio no significan lo mismo.
- **Las pautas no se editan, se reemplazan** (`reemplazada_at`) para conservar el histórico de horarios.
- **"No encuentro mi medicamento"** crea un fármaco con `pendiente_revision = true` en la biblioteca; el tratamiento siempre apunta a un fármaco.
- **Nombre del paciente:** no existe columna en el servidor (test `does not store the patient name on the server`).
- **Campos cifrados** (cast `encrypted`): teléfono, notas clínicas, intervenciones, texto libre de barreras y mensajes del asistente.
- **Fase 2 preparada:** `tomas.registrada_por` es polimórfico (paciente o cuidador) y `admin_centro` ya existe en el enum de roles.
- **Zona horaria:** `Europe/Madrid` en la aplicación y en la base de datos.

### Adherencia y semáforo
- **Fórmula:** tomas `tomada` ÷ tomas resueltas (`tomada` + `no_tomada` + `sin_registro`) en el periodo. Las pendientes aún no vencidas no cuentan.
- **Una toma pasa a `sin_registro`** 3 horas después de su hora programada (configurable: `horas_hasta_sin_registro`).
- **Estado del paciente** = el peor nivel de sus medicamentos.
- **Tendencia:** compara los últimos 30 días con los 30 anteriores; ±5 puntos = Mejora/Empeora (configurable).
- **Semáforo accesible:** cada nivel lleva color, icono y texto, no solo color.

### Seguridad
- **Aislamiento:** `PacientePolicy` + scope `visiblesPara()`. Un médico solo ve pacientes de su centro asignados a él; el superadministrador ve todos. Cubierto por tests de policy y de HTTP.
- **Personal bloqueado o dado de baja** (soft delete): no puede entrar y, si tenía sesión abierta, se le expulsa en la siguiente petición.
- **Login:** 5 intentos por correo + IP, después bloqueo temporal.
- **Contraseña temporal:** obligatorio cambiarla en el primer acceso (mínimo 12 caracteres, letras y números).
- **Superadministrador:** al iniciar sesión va a `/admin` (Filament); es el único rol con acceso a la administración.

## Bloque 2 — App del paciente: registro, tomas y barreras (10/11/2026)

### Acceso del paciente
- **Guard `paciente` separado del personal.** El navegador queda vinculado con un token aleatorio en una cookie cifrada `httpOnly` (400 días). En el servidor solo se guarda su SHA-256.
- **Un dispositivo a la vez:** iniciar sesión en otro móvil (código + PIN) genera un token nuevo e invalida el anterior.
- **Pacientes desactivados** pierden el acceso en la siguiente petición.
- El middleware que reconoce el dispositivo se ejecuta **antes** de `auth:paciente` (lista de prioridades de Laravel).

### Registro (onboarding)
- Los pasos se guardan en la sesión y todo se escribe en la base al pulsar "Finalizar registro", en una transacción. Si el código se vinculó en otro móvil mientras tanto, se rechaza.
- **El nombre nunca viaja al servidor:** el campo no tiene atributo `name` y se guarda en `localStorage`. Cubierto por test.
- **Enfermedades precargadas por el profesional:** no se muestran antes de validar el código, porque los códigos son secuenciales y adivinables y eso expondría datos de salud. Se suman automáticamente a las que marque el paciente. La medicación precargada sí se muestra en el paso 2, cuando el código ya está validado.
- **"No encuentro mi medicamento"** crea un fármaco `pendiente_revision` que no aparece en el buscador de otros pacientes.
- Las tomas se generan al terminar el registro, desde ese momento hasta el horizonte de 7 días; no se crean tomas de horas ya pasadas.

### Registro de tomas
- **Pauta Mañana · Tarde · Noche (pedido de la clienta, 27/11):** el profesional ya no indica horas, sino unidades por momento del día ("1-0-1"; admite 0, 0,5, 1, 2…, y al menos un momento con dosis). La hora la elige el paciente.
  - **Datos:**
    - `pautas.momentos` (`{manana: {cantidad, hora}, ...}`, solo los momentos con dosis; `null` = pauta por horas). `horas` sigue guardando las horas elegidas, porque la usan los avisos.
    - `tomas.cantidad`: unidades de esa toma. Si está vacía, vale la del tratamiento.
    - `tratamientos.pauta_propuesta` guarda `momentos` (sin horas), días y duración. En una pauta por momentos, `tratamientos.cantidad` es solo de referencia (la mayor).
  - **Panel clínico:**
    - En el alta y en "Editar tratamiento indicado", tres campos Mañana / Tarde / Noche más la unidad.
    - La ficha muestra la forma corta en "Detalle de medicación". En una pauta por horas, se deriva de sus horas.
  - **Registro del paciente:**
    - Lo indicado por el profesional muestra la pauta y una hora por momento con dosis, con 09:00, 15:00 y 21:00 propuestas.
    - El paciente no cambia las unidades (decisión: lo ve, elige las horas y puede quitar el medicamento). Elegir otra hora no genera la alerta "Cambios al registrarse"; cambiar días, duración o quitarlo, sí.
    - Lo que añade el propio paciente sigue con cantidad y horas libres.
  - **Tratamiento → "Modificar alarmas":** con pauta por momentos, una hora por momento. Se conservan las unidades del profesional y no se aceptan horas libres. Dos momentos no pueden tener la misma hora.
  - **Tomas:** una por momento, a la hora del paciente y con las unidades de ese momento. El inventario descuenta las unidades de cada toma (redondeando hacia arriba: 0,5 descuenta 1, porque se guarda en unidades enteras).
  - **Migración** (`ConversionPautasAMomentos`, no borra tomas):
    - Las pautas vigentes por horas pasan a momentos si cada hora cae en un momento distinto (antes de las 13:00 mañana, de 13:00 a 19:59 tarde, desde las 20:00 noche). Conservan hora y cantidad, así que sus tomas no cambian.
    - Si dos horas caen en el mismo momento, la pauta se queda por horas.
    - Las propuestas del profesional pasan de horas a unidades por momento.
    - Esto convierte también las pautas que el paciente había configurado él solo, porque hasta ahora no se guardaba quién las había creado. A partir de ahora, sus "Modificar alarmas" piden una hora por momento.
- **El profesional edita el tratamiento de un paciente registrado (pedido de la clienta, 27/11):** botón "Editar tratamiento" en la ficha, solo para el profesional del paciente (`PacientePolicy::update`). Para un paciente pendiente sigue el "Tratamiento indicado".
  - **Qué se puede hacer:**
    - Añadir medicamentos de la biblioteca con su pauta Mañana / Tarde / Noche.
    - Cambiar las unidades por momento, la unidad, los días o la duración de uno existente (sin cambiar el fármaco).
    - Suspender medicamentos: al quitarlos del formulario se pide confirmación, quedan con `activo = false` y no se borran.
  - **Al guardar** (`EdicionTratamientoClinico`): si un medicamento no cambió, no se toca. Si cambió, su pauta se reemplaza (la anterior queda como histórico) y solo se regeneran las tomas futuras pendientes. Las tomas registradas y las pasadas no se tocan. Al cambiar la pauta, la duración se vuelve a contar desde ese día.
  - **Horas:**
    - Se conserva la hora que el paciente ya tenía en cada momento.
    - Un medicamento nuevo, o un momento nuevo (por ejemplo, añadir "tarde"), toma la hora por defecto y la pauta queda con `horas_por_confirmar`.
    - El paciente ve en Inicio "Tu profesional ha actualizado X. Elige a qué hora la tomas", que abre "Modificar alarmas". Al guardar sus horas, el aviso desaparece.
    - Mientras tanto, las tomas y los avisos se generan con las horas por defecto (09:00, 15:00 y 21:00), para no perder dosis.
  - **Auditoría:** cada guardado con cambios crea una fila en `auditoria_accesos` (`accion = editar_tratamiento`) con quién, cuándo e IP.
    - La columna nueva `detalle` guarda los medicamentos añadidos, los modificados (antes → después) y los suspendidos.
    - La ficha muestra "Última modificación: fecha por nombre".
    - Si no hubo cambios, no se audita nada.
- **Registro a cualquier hora (pedido de la clienta, 27/11):** la hora programada sirve para la alarma, no para impedir el registro.
  - Se puede registrar cualquier toma pendiente o vencida sin registrar del día. "Registrar toma" ofrece todas las pendientes de hoy, ordenadas por hora.
  - El servidor solo rechaza las tomas de días siguientes ("Esta toma es de otro día"). Las pasadas se siguen aceptando para "He olvidado una toma".
  - **Aviso que no bloquea:** si la diferencia con la hora programada supera `minutos_aviso_hora_habitual` (120 min, antes o después), al pulsar "Sí" en "¿Tomaste…?" aparece "Tu hora habitual es a las HH:MM. ¿Quieres registrarla ahora?", con "Sí, registrar" y "Cancelar".
  - El aviso se calcula en el navegador con la hora actual, así que sigue siendo correcto aunque la pantalla lleve rato abierta.
  - El control de duplicados (mismo medicamento hace menos de 30 min) se mantiene.
- **Duplicados:** si ya hay otra toma del mismo medicamento marcada como tomada en los últimos 30 minutos, se pide confirmación.
- **Inventario:** cada toma registrada descuenta la cantidad por toma (redondeada hacia arriba).
- **Barreras:** vista sencilla = máximo 6 opciones marcadas para esa vista y sin texto libre; vista completa = catálogo entero + "Otro motivo" (cifrado). La toma de otro paciente responde 404, incluso antes de validar.

### PWA
- Manifest, service worker mínimo (sin caché de páginas: los datos clínicos siempre se piden al servidor) e iconos PNG para Android e iOS. Las notificaciones push llegan en el Bloque 3.

## Bloque 3 — Tratamiento, Mi enfermedad, Perfil y avisos push (12–13/11/2026)

### Tratamiento
- **"Modificar alarmas"** no edita la pauta: la marca como reemplazada (histórico), borra solo las tomas **futuras pendientes** y genera las nuevas. Las tomas pasadas y ya registradas no se tocan. La duración cuenta desde el día del cambio.
- **"He olvidado una toma"** lista las tomas sin registrar desde ayer y permite registrarlas tarde (`origen = tardia`) o ir a la pantalla de barreras.
- La vista sencilla muestra solo "¿Para qué sirve?", "He olvidado una toma" y "Modificar alarmas"; el inventario y el resto del acordeón son de la vista completa (PRD §5.7).

### Perfil
- **Añadir medicamento** desde Perfil crea el tratamiento con un horario por defecto (08:00, todos los días) y lleva a Tratamiento para ajustarlo. No se puede añadir dos veces el mismo.
- **Quitar medicamento** lo desactiva, conserva su historial y borra sus tomas futuras. Siempre debe quedar al menos uno.
- **Idioma:** se guarda en el paciente y se aplica en todas las pantallas y en el texto de los avisos.
- **Eliminación de datos:** crea una única solicitud pendiente para el superadministrador.

### Mi enfermedad
- Vídeos de YouTube embebidos desde `youtube-nocookie.com` (sin cookies de seguimiento). Un audio sin archivo cargado no se muestra.

### Avisos push
- **Canal:** `laravel-notification-channels/webpush` con claves VAPID (`php artisan webpush:vapid`).
- **"En cada toma":** el comando `avisos:tomas` corre cada minuto, avisa las tomas que tocan (con 10 minutos de margen) y las marca con `notificada_at` para no repetir. El aviso abre Inicio con "¿Tomaste…?" directamente: 2 toques.
- **Diario:** un aviso a las 21:30 [A CONFIRMAR hora], solo si quedan tomas de hoy sin registrar. Abre el registro diario.
- **Semanal [A CONFIRMAR]:** un recordatorio resumen los lunes a las 08:00, solo si ese día hay tomas.
- **Contenido del aviso:** medicamento, dosis y hora. Nunca el código del paciente.
- **Un dispositivo a la vez:** vincular otro móvil o cerrar sesión borra las suscripciones del anterior.
- **Desarrollo en Windows:** PHP necesita `OPENSSL_CONF` apuntando a `extras/ssl/openssl.cnf` para generar claves y firmar los avisos. En el servidor Linux no hace falta.

## Panel clínico con el diseño actualizado (13/11/2026)

- **Lista:** como el prototipo actualizado: buscador (por código, medicamento o nombre local), filtro de patología, filtros Todos / Óptima / Moderada / Baja y columnas ID / Nombre, Nº fármacos, Adherencia (un cuadrado de color por medicamento), Tendencia, Fase y Check paciente. Toda la fila abre la ficha. La búsqueda y los filtros se hacen en el navegador porque el nombre local solo existe allí.
- **"Nombre oculto":** el servidor no tiene el nombre del paciente. El ojo permite al profesional anotar un nombre que se guarda **solo en su navegador** (localStorage, por código de paciente).
- **"Check paciente" [A CONFIRMAR uso]:** el botón "+" registra que el profesional revisó hoy al paciente (con observación opcional). Queda como intervención y la fila muestra ✓ el resto del día.
- **Cuadrados del semáforo:** color liso, como el diseño. El nivel y el porcentaje se anuncian a lectores de pantalla y aparecen al pasar el ratón.
- **Ficha:** cuadrados y leyenda, evolución mensual por medicamento (6 meses; el mes en curso con su color), detalle de medicación con pauta mañana-mediodía-noche (1-0-1), fecha de inicio (la primera pauta), fase, adherencia del mes en curso y barrera más frecuente de los últimos 90 días; sugerencias para el facultativo según esa barrera; intervenciones manuales. Se añaden, por el PRD, las barreras por dimensión OMS y las notas clínicas cifradas.
- **Auditoría:** cada apertura de ficha queda registrada en `auditoria_accesos`.
- **Añadir paciente:** botón verde en la barra lateral (solo médicos con centro). Abre "Nuevo paciente" con un código `PAC-{CENTRO}-NNN` que propone el servidor: número **al azar** entre los libres, para que no se pueda deducir ni adivinar el siguiente. Se puede regenerar. El paciente queda **pendiente de registro** (aparece así en la lista) hasta que introduce el código en la app.
- **Nombre real del paciente nuevo:** el campo no forma parte del envío. Al confirmar se guarda en el localStorage del navegador del profesional, en la misma lista que el nombre local de la tabla. El diseño decía "cifrado": no se pone porque **localStorage no está cifrado**. Si hace falta, se puede cifrar con una clave del navegador (Web Crypto), pero la clave viviría en el mismo navegador.
- **Alertas críticas:** página propia con filtro por tipo, "Marcar revisada" y opción de ver las revisadas. El contador de la barra lateral cuenta las no revisadas. El comando `alertas:generar` corre cada hora (y al final del seeder demo) con tres reglas:
  - **Adherencia baja:** algún medicamento en Baja en el periodo del semáforo.
  - **Sin registros:** N días (`dias_sin_registro_alerta`) sin registrar ninguna toma, contados desde la última registrada o desde la vinculación.
  - **Medicación agotada:** inventario a 0, una alerta por medicamento. Los medicamentos sin inventario no cuentan.
  - Una alerta por paciente y regla. Desaparece cuando deja de cumplirse. Si sigue cumpliéndose, se conserva revisada, sin duplicarse.
- **Tratamiento indicado por el médico (13/11, pedido de la clienta):** al crear el paciente, el médico elige si lo carga él ("Lo indico yo ahora", opción por defecto) o el paciente.
  - Si lo carga el médico, indica enfermedades y medicamentos de la biblioteca con cantidad, horas, días y duración. Mientras el paciente siga pendiente, puede volver a editarlo desde la lista o la ficha.
  - Se guarda como medicación sin pauta real, con los horarios en `tratamientos.pauta_propuesta`. No genera tomas hasta que el paciente se registra.
  - En el registro, el paciente lo ve ya cargado con el aviso "Tu médico te ha indicado este tratamiento". Lo puede confirmar o cambiar.
  - Si cambia algo (quita, añade o modifica cantidad, horas, días o duración), se crea la alerta **"Cambios al registrarse"** con el detalle antes → después. Aparece en Alertas y en la ficha. Esta alerta no la borra el recálculo horario: desaparece al marcarla revisada.
- **Código de paciente:** se mantiene `PAC-{CENTRO}-NNN` (decisión de la clienta). Como ahora el registro muestra el tratamiento indicado, se limita a **10 códigos fallidos cada 15 minutos por conexión**. Esto se suma al límite de 10 intentos por minuto de la ruta. **Riesgo residual:** con 999 códigos por centro, alguien con muchas conexiones distintas podría ir probando. Si se quiere eliminar del todo, hay que alargar el código.

## Administración en Filament (13/11/2026)

- **Escritorio:** pacientes activos, adherencia global (con tendencia y minigráfico), tomas de hoy, alertas sin revisar, profesionales y tareas pendientes; adherencia semanal con los umbrales del semáforo, barreras por dimensión OMS, tabla por centro, solicitudes de eliminación y fármacos por revisar.
- **Textos de la administración solo en castellano:** la usa el equipo Adhere. Los contenidos clínicos sí se editan en es/ca/en (pestaña por idioma; el castellano es obligatorio y las traducciones vacías no se guardan, para que se use el idioma de respaldo).
- **Profesionales:** el alta genera una contraseña temporal de 16 caracteres que se muestra una sola vez. Bloquear, nueva contraseña temporal, baja (soft delete, reversible) con reasignación obligatoria de sus pacientes a otro médico del mismo centro. El superadministrador no puede bloquearse ni darse de baja a sí mismo.
- **Centros:** el código no se puede cambiar cuando ya hay pacientes (forma parte de su código).
- **Pacientes:** el superadministrador puede generar códigos (estado pendiente) para cualquier centro, cambiar el profesional dentro del mismo centro, desactivar (pierde el móvil vinculado y los avisos, y se borran sus tomas futuras pendientes para que no cuenten como "sin registro") y reactivar.
- **Fármacos:** importación desde CSV (separador `;` o `,`, UTF-8 con o sin BOM). Clave: nombre comercial + principio activo + concentración. Los textos vacíos no borran los existentes. Se informa fila por fila lo que no se importó. **Excel directo no** (requeriría una dependencia nueva): se guarda como "CSV UTF-8". Plantilla descargable.
- **Barreras:** como máximo 6 activas en la vista sencilla (se valida al guardar).
- **Aviso legal:** los borradores se editan; publicar fija la versión vigente y la bloquea (hay consentimientos que la referencian). Para cambiarla se crea una versión nueva a partir de la publicada.
- **Solicitudes de eliminación:** hay que escribir el código del paciente para confirmar. Se borra el paciente con todo su historial en cascada; la solicitud conserva solo el código y queda registrada en la auditoría. Se muestra el plazo de un mes del RGPD.
- **Guías del asistente:** se suben y se listan; la indexación para el RAG llega con el Bloque 5.
- **Exportación:** CSV seudonimizado (`;`, UTF-8 con BOM para Excel) por periodo y centro: resumen por paciente y medicamento, y detalle de tomas. Sin teléfono, texto libre de barreras, notas ni intervenciones. Cada descarga queda en la auditoría.

## Asistente: prototipo de la pestaña (18/11/2026)

- **Arquitectura:** controlador + Blade + Alpine (`chatAsistente` en `app.js`), con un endpoint JSON (`POST /paciente/asistente/mensajes`, con CSRF y un límite de 20 por minuto). Se eligió así en lugar de Livewire porque es el mismo patrón que el resto de la app del paciente y porque el estado de la conversación (mensaje provisional, reintento, tiempo de espera) vive en el navegador.
- **Proveedor intercambiable:** contrato `ProveedorAsistente`, elegido con `ASSISTANT_DRIVER` (`config('adhere.asistente.driver')`). Hoy solo existe `mock` (`ProveedorSimulado`):
  - No usa IA. Reconoce el medicamento y el tipo de pregunta (para qué sirve, qué pasa si no la tomo, cómo se toma, efectos secundarios, dosis olvidada) en es, ca y en.
  - Responde con la ficha revisada del fármaco y la cita como fuente.
  - Escribir "simular error" fuerza el estado de error, para enseñarlo en la demo.
  - Con el driver `mock`, la pantalla muestra la franja "Respuestas simuladas (prototipo)".
  - El agente real (Bloque 5) implementará el mismo contrato.
- **Driver `webhook` (n8n):** `ProveedorWebhook` envía cada pregunta por POST a `N8N_ASISTENTE_WEBHOOK_URL` y espera la respuesta en la misma petición (por defecto hasta 60 s, `ASSISTANT_WEBHOOK_TIMEOUT`). Contrato desde el 25/11:
  - **Se envía solo:** `pregunta`, `conversacion_id`, `medicamentos` (`nombre`, `principio_activo`) e `idioma`.
    - No se envía el código del paciente, ni su nombre, ni su teléfono, ni el historial: n8n guarda la memoria por `conversacion_id`.
  - **Respuesta obligatoria:** JSON con `respuesta` (texto no vacío) y `alarma` (booleano). Si llega como una lista de un solo ítem, se usa ese ítem.
    - Opcionales: `barreras` (`[{dimension, subbarrera, medicamento|null}]`), `intervencion`, `recomendacion_profesional` y `fuentes`.
  - **Cualquier otra respuesta es un error:** formato inválido (como el `{"message":"Workflow was started"}` que llegó a guardarse antes), error HTTP o tiempo agotado.
    - El paciente ve "Ahora no puedo responderte. Inténtalo de nuevo o consúltalo con tu profesional sanitario." y no se guarda nada.
  - **Log sin contenido:** se registra solo el tipo de error, el código HTTP, el id de conversación y el id del paciente, sin traza. En este PHP, `zend.exception_ignore_args=Off` haría que la traza incluyera la pregunta como argumento.
  - **Al paciente solo le llega `respuesta`** (y `fuentes`). Las barreras, la intervención y la recomendación nunca salen hacia su navegador.
  - **Sin reintentos automáticos**, para no ejecutar el flujo dos veces.
  - **Alarma:**
    - Las palabras de alarma configuradas se siguen resolviendo en Laravel antes de llamar a n8n, con el texto de la configuración.
    - Si n8n devuelve `alarma: true`, se muestra **su** `respuesta` como aviso urgente, con "Llamar al 112". Esto cambia la regla anterior de que ese texto nunca salía del modelo.

### Detecciones del asistente e informe clínico (25/11/2026)

- **Qué se guarda:** por cada respuesta válida y en la misma transacción que los mensajes (`RegistroDeteccionesAsistente`):
  - **Barreras:** tabla nueva `barreras_detectadas`.
    - Guarda `dimension`, `subbarrera`, `recomendacion` y `estado` (`pendiente` \| `confirmada` \| `descartada`), con enlace al mensaje, al tratamiento y al catálogo. **No guarda la frase del paciente.**
    - **Medicamento:** se busca un tratamiento activo cuyo nombre comercial o principio activo coincida, sin mayúsculas ni acentos (también si el texto lo contiene, p. ej. "Enalapril 10 mg").
    - Sin medicamento y con un solo tratamiento activo, se asigna a ese. Si no, queda en `null`.
    - **Catálogo:** la `subbarrera` se compara con el texto en castellano o el `slug` de `barreras`. Si no coincide, `barrera_id` queda en `null` y la ficha la marca como "Fuera del catálogo".
  - **Intervención:** se reutiliza la tabla `intervenciones`, con migración.
    - `origen` (`profesional` \| `asistente`), `tratamiento_id` y `user_id` pasa a nullable, porque las del asistente no tienen autor.
    - "Intervenciones realizadas" de la ficha y el "revisado hoy" de la lista solo cuentan las del profesional.
    - El medicamento de la intervención es el de la primera barrera, o el único tratamiento activo.
  - **Alerta de urgencia:** solo con `ASISTENTE_ALERTA_URGENCIA=true` [A CONFIRMAR con la clienta; por defecto `false`].
    - Tipo nuevo `urgencia` en `alertas`, una por mensaje. No la toca el recálculo horario.
    - El abandono de la medicación no genera alerta (decisión de la clienta): queda solo como barrera.
- **Informe en la ficha** (`InformeAsistente`, sección "Informe del asistente"; solo médico del paciente y superadmin, vía `PacientePolicy`):
  - **Tabla por medicamento activo:** el mismo semáforo de la ficha (con su periodo configurado) y las barreras del periodo agrupadas, p. ej. "Olvido (x3) · Paciente". Hay una fila "Sin medicamento identificado".
  - **"Intervenciones de Adhere"** del periodo, de la más reciente a la más antigua.
  - **"Sugerencias":** la misma subbarrera (y medicamento) detectada `ASISTENTE_SUGERENCIA_MIN_VECES` (2) o más veces en `ASISTENTE_SUGERENCIA_DIAS` (30) [A CONFIRMAR].
    - El texto es la `recomendacion` más reciente de esa barrera. Es independiente del filtro de periodo.
    - Las descartadas no cuentan, ni aquí ni en la tabla.
  - **Revisión:** Confirmar, Descartar y Deshacer (vuelve a pendiente) sobre cada detección.
  - **Filtro de periodo:** 7, 30 o 90 días (`?periodo=`; 30 por defecto).
  - **El médico nunca ve la frase del paciente ni la conversación:** el informe no lee `mensajes_asistente`.
- **Proveedor simulado:** si el paciente habla de olvidos, devuelve una barrera "Olvido" de demostración con intervención y recomendación, para enseñar el informe sin n8n.
- **`ASSISTANT_ENABLED` no se toca todavía:** la pestaña aparece porque existe la ruta `paciente.asistente`. Cuando llegue el agente real hay que decidir si el flag oculta la pestaña o solo desactiva el agente.
- **Señales de alarma:** se detectan antes de llamar al proveedor (`palabras_alarma`, sin distinguir mayúsculas ni tildes y comparando palabras completas).
  - La respuesta es el ajuste nuevo **`mensaje_alarma`** (Configuración → "Asistente: señales de alarma"), con un botón "Llamar al 112". Nunca sale del modelo.
  - Si el ajuste está vacío, se usa un texto por defecto traducido. Si el superadmin escribe uno, se muestra tal cual en todos los idiomas.
- **Una sola conversación por paciente (07/12, reemplaza las conversaciones múltiples del 25/11):** ya no hay "Nueva" ni "Anteriores".
  - Una migración unificó las conversaciones de cada paciente en la más reciente (la que ya conocía n8n), sin borrar mensajes. Un índice único impide crear otra.
  - El `conversacion_id` que llega al webhook es siempre el de esa conversación; el navegador ya no lo envía.
  - Al abrir se ven los últimos 30 mensajes y "Ver mensajes anteriores" carga los 30 previos (`GET /paciente/asistente/mensajes?antes={id}`).
- **Persistencia:** el proveedor recibe como contexto los últimos 30 mensajes. La pregunta solo se guarda junto con su respuesta: si el proveedor falla, no queda nada a medias y el reintento no duplica mensajes. En el navegador, lo escrito (o el chip tocado) vuelve al campo de texto.
- **Chips:** van en el pie fijo, encima del campo de texto: en móvil se desplazan en horizontal y en escritorio pasan a varias líneas. Se ocultan mientras el asistente responde.
  - Lo que se envía siempre nombra el medicamento ("¿Cómo se toma Enalapril?"), para que la pregunta se entienda sola en el historial y para el modelo.
  - Con un solo medicamento, la etiqueta es corta ("¿Cómo se toma?") y el lector de pantalla lee el texto completo. Con varios, la etiqueta muestra el texto completo.
- **Formato de las respuestas (25/11):** se admiten negritas (`**…**`), listas (`-`, `1.`), títulos (`#`) y párrafos. Todo el HTML se escapa antes de dar formato, así que el agente no puede inyectar marcado.
- **Campo de texto:** se vacía al enviar, como en cualquier chat, y vuelve a llenarse si falla. Crece con lo escrito hasta un máximo de alto.
- **Avatar:** `x-paciente.avatar-asistente` con un icono de cuidado (lucide `heart-handshake`). Es un marcador de posición: la imagen final la elige la clienta, y se cambia en ese único archivo.
- **Burbuja del asistente:** fondo verde claro (`salud-50`) con borde, distinto del fondo de la página, como pidió Paula (nada de blanco sobre blanco).
- **Accesibilidad:**
  - Las respuestas nuevas se anuncian en una región `aria-live="polite"` y "El asistente está escribiendo…" va en un `role="status"`.
  - El campo de texto queda fijo encima de la barra inferior, con safe-area.
  - En escritorio, Intro envía y Mayús+Intro hace salto de línea; en pantallas táctiles, Intro siempre hace salto de línea.
  - Las animaciones y el desplazamiento suave respetan `prefers-reduced-motion`.

## Entrega de credenciales y códigos (27/11/2026)

- **Credenciales de un profesional** (superadmin): al crear un profesional y en "Nueva contraseña temporal", la notificación con la contraseña trae el botón **Imprimir**.
  - La hoja lleva nombre, enlace de acceso, usuario, contraseña temporal y el aviso de cambiarla al entrar.
  - La contraseña nunca va en la URL: se guarda cifrada en la sesión del superadmin bajo un token aleatorio, durante 15 minutos.
  - La ruta es `clinico/impresion/credenciales/{token}` y solo la abre el superadmin.
- **Invitación por correo** (en lugar de enviar la contraseña): enlace de un solo uso que caduca en 72 horas y lleva a "Crea tu contraseña" (`clinico/invitacion/{token}`).
  - Usa el broker de contraseñas `invitaciones` (tabla `password_reset_tokens`): una invitación nueva reemplaza a la anterior y el token se borra al usarlo.
  - Al crear la contraseña, `debe_cambiar_password` pasa a falso. Una cuenta bloqueada o dada de baja no puede usar el enlace.
  - Se ofrece como acción "Enviar invitación por correo" en la lista de profesionales, y como interruptor al crear uno.
  - Solo aparece si la app tiene correo de verdad (`App\Support\Correo::disponible()`: mailer distinto de `log`/`array` y con remitente). En local (`MAIL_MAILER=log`) no se ve.
- **Código de un paciente** (panel clínico): tras el alta (en el aviso "Paciente creado") y en la ficha de un paciente pendiente aparecen **Imprimir** y **Compartir**.
  - La hoja lleva el código, el enlace de la app, los pasos para registrarse y una línea para escribir el nombre a mano.
  - "Compartir" usa el menú de compartir del móvil (Web Share API). En escritorio pasa a ser "Copiar mensaje", con un texto listo para WhatsApp o correo. Si el navegador no deja copiar, muestra el texto para copiarlo a mano.
  - Los pasos y el mensaje salen de `MensajeRegistroPaciente`, así que la hoja y el mensaje dicen lo mismo.
- **Pantalla "Paciente añadido"** (`clinico/pacientes/{codigo}/anadido`, 17/12/2026): tras confirmar la vista previa del tratamiento, o al crear el paciente si lo cargará él, se llega aquí. Muestra las credenciales (nombre local si lo hay, código, PIN «lo elige el paciente», enlace), los botones **Copiar**, **Imprimir** y **Compartir** (sin Web Share API, «Enviar por correo») y el resumen del tratamiento en las mismas tarjetas que la vista previa. Si el paciente ya se registró, lleva a la ficha. Al editar una indicación existente el título es «Tratamiento guardado».
- **Sin datos de salud:** ninguna hoja ni mensaje incluye enfermedad ni medicación.
- **Enlaces:** se generan con `APP_URL`. En producción tiene que ser la URL pública con HTTPS.

## Restablecimiento del PIN del paciente (09/12/2026)

- El médico del paciente (policy `update`) restablece el PIN desde la ficha: `POST clinico/pacientes/{codigo}/pin`, solo pacientes activos. Lo hace `App\Services\RestablecimientoPin`.
- Se genera un PIN temporal (`random_int`) y se marca `pacientes.debe_cambiar_pin`. No se deja la cuenta sin PIN, porque los códigos son cortos y cualquiera podría reclamarla.
- Se borran `dispositivo_token_hash` y las suscripciones push: el móvil vinculado puede ser el que se perdió.
- El PIN temporal solo viaja en el flash de la sesión del médico y se muestra una vez.
- El middleware `pin.cambiado` (`ExigirCambioPin`) manda al paciente a `paciente/cambiar-pin` hasta que elija uno nuevo; solo deja pasar esas rutas y "salir".
- Auditoría: acción `restablecer_pin`.

## Barreras: catálogo OMS y fuentes unidas (15/12/2026)

- **Catálogo:** `BarrerasSeeder` carga las 27 subbarreras del Excel de Paula y 3 opciones que agrupan varias. Solo crea las que faltan, así no pisa lo editado en administración. La migración lo carga sola si ya había barreras.
- Las 10 barreras provisionales quedan inactivas, no borradas: hay tomas que las usan.
- `menu` (`principal`, `otro` o vacío) reemplaza a `en_vista_simple`. Sin menú, la barrera solo clasifica lo que detecta el asistente.
- **"No la tomé":** un solo motivo. "Otra cosa distinta" se guarda con `barrera_id` null ("Sin clasificar"). Ya no hay texto libre.
- **Ficha clínica:** `BarrerasPaciente` junta los motivos marcados y lo que detecta el asistente, siempre 90 días. La tabla y las dimensiones salen de ahí. Reemplaza al filtro 7/30/90.
- `DimensionOms::desdeTexto()` convierte la dimensión del asistente; si la barrera está en el catálogo, manda la del catálogo.
- `sugerencia_medico` queda vacía hasta tener textos validados.
- **Webhook:** `"error": true` se trata como fallo: no se guarda y el paciente puede reintentar.
- [A CONFIRMAR] "Me sienta mal o me preocupa" se guarda como 3.1 (tratamiento).
- **Resto del Excel (17/12/2026):** `tipo_no_adherencia`, `frases_ejemplo` y `palabras_clave`. Las dos últimas son de referencia: quien detecta es el asistente, con sus instrucciones de n8n.
- **Importar Excel** (`ImportadorBarreras`): añade las barreras con ID nuevo, sin ofrecerlas al paciente en "No la tomé" hasta que se elija dónde. Las existentes no se modifican; solo se completan sus campos vacíos.

## Dosis, forma y marca por tratamiento (15/12/2026)

- `tratamientos` guarda `concentracion` (la dosis: "20 mg"), `forma_farmaceutica` y `nombre_comercial`. Sin dosis propia se muestra la de la biblioteca.
- La dosis es obligatoria cuando el profesional añade un medicamento; en los que ya estaban en curso, opcional, para no bloquear un cambio de pauta. Forma y marca son opcionales.
- Las fija el profesional: al registrarse, se copian de lo indicado y se ignora lo que envíe el formulario del paciente.
- Cambiar solo la dosis, la forma o la marca queda en la auditoría y no regenera la pauta ni las tomas.
- Los tres formularios del profesional muestran un resumen ("Enalapril 20 mg · 1-0-0") antes de guardar.

## Ficha del paciente (15/12/2026)

- **Una sola tabla:** "Detalle de medicación" reúne la pauta, las barreras y las acciones. "Editar" abre un medicamento (pauta, dosis, forma, marca y activado en la app). La pantalla global "Editar tratamiento" y el PATCH de seguimiento siguen en el código, pero ya no tienen enlace.
- **Dosis extra:** debajo de la tabla, como "Sobreuso/dosis extra", solo si hay alguna.
- **Intervenciones:** solo las de Adhere. Se quitó el formulario manual. Las registradas antes por el equipo se conservan en la base, sin mostrarse.
- **Alertas:** sin enlace, contador ni indicador en el Escritorio, y `alertas:generar` no está programado. Se conservan la página, el comando y los datos. Sustituye a lo indicado antes sobre el recálculo horario. El aviso "Cambios al registrarse" sigue en la ficha.

## Listado, altas y profesionales (17/12/2026)

- **Nombre:** si está anotado en ese navegador se muestra directamente, con el código debajo; el ojo lo oculta y deja solo el código. Si no hay ninguno, «Añadir nombre» deja escribirlo. (Antes aparecía oculto; cambiado a petición de Brandon.)
- **Barreras detectadas:** solo el número. Es el mismo total que suma la ficha por dimensión (90 días, motivos marcados y detecciones del asistente).
- **Check paciente:** ya no se puede pulsar y muestra "—" hasta que exista el reporte del paciente (Fase 9). Se quitó el registro de revisiones; las guardadas se conservan.
- **Entrega del código:** "Imprimir" y "Compartir" se ofrecen al crear al paciente y otra vez al guardar su tratamiento.
- **Profesión** (`users.profesion`): Doctor/a, Enfermero/a o Farmacéutico/a. Obligatoria para el rol Profesional sanitario e informativa: los permisos dependen solo de `rol`.

## App: registro y tratamiento (17/12/2026)

- **Sin vista sencilla ni aviso cada 15 días.** Se eliminó `pacientes.vista` y los avisos quincenales pasaron a semanales. Sustituye a lo indicado antes sobre ambas opciones. El tamaño de letra (14–26 px) se mantiene.
- **Tratamiento indicado por el médico:** el paciente solo elige las horas. `TratamientoIndicado::fijar()` repone unidades, días y duración antes de validar, y un medicamento indicado no se puede quitar ni en el registro ni en Mi perfil. "Cambios al registrarse" avisa solo de lo que el paciente añade.
- **Modificar horario de las tomas:** cambia solo las horas; se conservan los días y la fecha de fin. También en los medicamentos que añadió el paciente, donde puede añadir o quitar horas.
- **Mi pauta:** cantidad por toma y frecuencia. "Cada 24/12/8 h" se muestra solo si las tomas están repartidas a lo largo del día (mañana y noche, por ejemplo). Si no, "2 veces al día", porque "cada 12 h" sería incorrecto.
- **Suplementos** (tabla `suplementos`): solo el nombre, cifrado. Sin pauta, tomas ni adherencia. El profesional los ve en la ficha.

## App: registro diario (17/12/2026)

- **Quién lo usa:** pacientes con el aviso "Una vez al día". "Registrar toma" y la notificación abren el listado con todas las tomas de hoy, por mañana, tarde y noche.
- **Marcadas por defecto, salvo las que todavía no tocan.** Si el paciente entra al mediodía, la toma de la noche queda sin marcar y sigue pendiente, para no inflar la adherencia. Puede marcarla si ya la tomó.
- **Guardado conjunto** con "Finalizar el registro". Hasta entonces no se guarda nada. Las tomas a demanda y las extra se registran desde Inicio.
- **Origen `registro_diario`:** en la exportación, los minutos de retraso de estas tomas no indican cuándo se tomaron, solo cuándo se registraron.

## App: asistente, enfermedad y diseño (17/12/2026)

- **Bienvenida:** la completa encabeza la conversación. Quien ya tiene mensajes ve además "¡Hola de nuevo!…" a continuación de su historial cada vez que abre el chat. Ninguna sale del modelo ni se guarda.
- **Barra de escritura:** sin texto fijo debajo. El contador de caracteres aparece solo a partir del 80 % del límite. El 112 queda en el aviso de alarma, que ahora menciona también al médico.
- **Mi enfermedad:** un bloque con cabecera por enfermedad y todos los contenidos en desplegables iguales. El vídeo y el audio se cargan al abrirlos y se detienen al cerrarlos.
- **Sin título visible en las pestañas:** queda como `h1` solo para lectores de pantalla. El nombre del fármaco pasa a tamaño de texto normal.

## Aviso legal y privacidad (17/12/2026)

- **Dos documentos con versiones** en `avisos_legales` (`tipo`: `aviso_legal` o `privacidad`). Los textos anteriores pasaron a ser política de privacidad.
- **Consentimiento:** solo a la política de privacidad, con la casilla que redactó la clienta. El aviso legal se muestra, pero no se acepta.
- **Lectura completa:** la casilla empieza desmarcada y se habilita al llegar al final del texto. Se comprueba en el navegador. El servidor exige la casilla y que la versión leída sea la vigente.
- **Pacientes ya registrados:** `ExigirPoliticaVigente` les pide aceptar cada versión nueva antes de seguir. Si no aceptan, pueden cerrar sesión o pedir que se eliminen sus datos.
- **Textos de la clienta:** `TextosLegalesSeeder` los carga literales y publicados (17/12/2026, por pedido expreso). **No coinciden con la app** en: lugar de los datos (Laravel Cloud, no el ICS), transferencias (n8n y DeepSeek), acceso del profesional que sigue al paciente, conversaciones con el asistente y suplementos. Hay que corregirlo en una versión nueva antes de registrar pacientes reales.
- Un texto con notas "[PENDIENTE: …]" no se puede publicar desde administración.
- **Hoja de Información:** enlace en Configuración (`hoja_informacion_url`). Un archivo subido se perdería en cada despliegue de Laravel Cloud.

## Puntos [A CONFIRMAR] y valor por defecto aplicado

| Punto | Valor aplicado | Dónde se cambia |
|-------|----------------|-----------------|
| Umbrales del semáforo | **Óptima ≥ 80 %, Moderada 70–79 %, Baja < 70 %** (pedido de la clienta, 27/11; antes 85/70 y en el PRD 90/80). Una migración actualiza los valores ya guardados | Configuración (`umbral_buena`, `umbral_mejorable`) |
| Fase del tratamiento | Primeros 90 días desde el inicio = Iniciación (en la lista: "Implantación"); después, Implementación ("Cumplimiento") | `dias_fase_iniciacion` |
| Días sin registro para alerta | 3 | `dias_sin_registro_alerta` |
| Aviso de inventario bajo | 5 días | `dias_aviso_inventario` |
| Ventana de duplicados | 30 minutos | `ventana_duplicados_minutos` |
| Plazo de conservación | 60 meses, según la política de la clienta. Informativo: no hay borrado automático | `retencion_meses` |
| Teléfono del paciente | Desactivado | `telefono_habilitado` |
| Mecanismo de recuperación | Código + PIN de 4 dígitos (con hash). Si lo olvida, su médico lo restablece con un PIN temporal | — |
| Tipos de notificación | `toma` = aviso en cada horario; `diaria` = un aviso a las 21:30 para registrar el día; `semanal` = recordatorio resumen los lunes | Pendiente de confirmar con la clienta |
| 2FA para el personal | No activado todavía | Bloque 6 |
| Proveedor de LLM y hosting UE | Sin definir; el asistente queda tras `ASSISTANT_ENABLED=false` | `.env` |
| Columnas del panel clínico | Las del prototipo | `resources/views/clinico/pacientes/index.blade.php` |

## Cambios de alcance acordados
- **App del paciente responsive** (móvil, tablet y escritorio), pedido el 3/11/2026. El PRD indicaba solo móvil.

## "Otras personas con medicación similar" (17/12/2026)

- Segundo anillo en Inicio del paciente con la cifra que pide la clienta (90 %). **Es fija**: la app no la calcula. Se cambia o se oculta (0) en Configuración, con un campo para la fuente.
- **Pendiente:** la clienta debe indicar la fuente antes de usarlo con pacientes reales; puede influir en los resultados de un estudio.

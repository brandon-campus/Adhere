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
- **Se puede registrar** una toma pendiente o vencida sin registro (toma tardía), hasta 2 horas antes de su hora (`minutos_adelanto_registro`). La pantalla solo ofrece esas; las demás muestran "Desde las HH:MM".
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
- **Diario / semanal / quincenal [A CONFIRMAR]:** un recordatorio resumen a las 08:00 (diario cada día; semanal y quincenal los lunes; quincenal en semanas alternas desde la vinculación), solo si ese día hay tomas.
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
- **Driver `webhook` (18/11, pedido para conectar con n8n):** `ProveedorWebhook` envía cada pregunta por POST a `ASSISTANT_WEBHOOK_URL` y espera la respuesta en la misma petición (por defecto hasta 60 s, `ASSISTANT_WEBHOOK_TIMEOUT`).
  - **Se envía:** `pregunta`, `idioma`, `paciente` (código seudónimo, nunca el nombre), `conversacion_id`, `medicamentos` (nombre y principio activo) e `historial` (rol y contenido).
  - **Se acepta:** un JSON con el texto en `respuesta`, `output`, `text`, `message` o `mensaje` (también como lista de ítems, al estilo n8n) o texto plano. `fuentes` es opcional: lista de textos o de `{documento, extracto}`.
  - **Sin reintentos automáticos**, para no ejecutar el flujo dos veces. Un error, un tiempo agotado o una respuesta sin texto muestran el mensaje amable con Reintentar.
  - **Las señales de alarma se siguen resolviendo en Laravel**, antes de llamar al webhook.
- **`ASSISTANT_ENABLED` no se toca todavía:** la pestaña aparece porque existe la ruta `paciente.asistente`. Cuando llegue el agente real hay que decidir si el flag oculta la pestaña o solo desactiva el agente.
- **Señales de alarma:** se detectan antes de llamar al proveedor (`palabras_alarma`, sin distinguir mayúsculas ni tildes y comparando palabras completas).
  - La respuesta es el ajuste nuevo **`mensaje_alarma`** (Configuración → "Asistente: señales de alarma"), con un botón "Llamar al 112". Nunca sale del modelo.
  - Si el ajuste está vacío, se usa un texto por defecto traducido. Si el superadmin escribe uno, se muestra tal cual en todos los idiomas.
- **Conversaciones (25/11):** el paciente puede empezar una **conversación nueva** y volver a abrir las **anteriores**, como en otros chats, pero sin barra lateral de chats, para no complicar la pantalla a pacientes mayores.
  - **"Nueva"** solo aparece si la conversación abierta tiene mensajes, y si ya hay una vacía, se reutiliza.
  - **"Anteriores"** abre una hoja con las últimas 20, con su primera pregunta y la fecha. Se reabren con `?c=id`.
  - Por defecto se abre la de actividad más reciente. Nada se borra.
  - El `conversacion_id` llega al webhook desde el primer mensaje, así que el agente de n8n puede usarlo como clave de memoria: una conversación nueva empieza sin contexto.
- **Persistencia:** al abrir una conversación se cargan sus últimos 30 mensajes. La pregunta solo se guarda junto con su respuesta: si el proveedor falla, no queda nada a medias y el reintento no duplica mensajes. En el navegador, lo escrito (o el chip tocado) vuelve al campo de texto.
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

## Puntos [A CONFIRMAR] y valor por defecto aplicado

| Punto | Valor aplicado | Dónde se cambia |
|-------|----------------|-----------------|
| Umbrales del semáforo | **Óptima ≥ 85 %, Moderada 70–84 %, Baja < 70 %** (los del prototipo actualizado; el PRD decía 90/80) | Configuración (`umbral_buena`, `umbral_mejorable`) |
| Fase del tratamiento | Primeros 90 días desde el inicio = Iniciación (en la lista: "Implantación"); después, Implementación ("Cumplimiento") | `dias_fase_iniciacion` |
| Días sin registro para alerta | 3 | `dias_sin_registro_alerta` |
| Aviso de inventario bajo | 5 días | `dias_aviso_inventario` |
| Ventana de duplicados | 30 minutos | `ventana_duplicados_minutos` |
| Plazo de conservación | 5 meses | `retencion_meses` |
| Teléfono del paciente | Desactivado | `telefono_habilitado` |
| Mecanismo de recuperación | Código + PIN de 4 dígitos (con hash) | — |
| Tipos de notificación | `toma` = aviso en cada horario; `diaria`/`semanal`/`quincenal` = recordatorio resumen con esa frecuencia | Pendiente de confirmar con la clienta |
| 2FA para el personal | No activado todavía | Bloque 6 |
| Proveedor de LLM y hosting UE | Sin definir; el asistente queda tras `ASSISTANT_ENABLED=false` | `.env` |
| Columnas del panel clínico | Las del prototipo | `resources/views/clinico/pacientes/index.blade.php` |

## Cambios de alcance acordados
- **App del paciente responsive** (móvil, tablet y escritorio), pedido el 3/11/2026. El PRD indicaba solo móvil.

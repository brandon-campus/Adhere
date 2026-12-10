# Adhere — Avance del proyecto

> Última actualización: lunes 07/12/2026 (refleja el trabajo hasta el viernes 04/12)
> Entrega del MVP: viernes 13/11/2026

## Resumen

| Etapa | Estado |
|-------|--------|
| Plan de implementación | ✅ Hecho |
| Prototipo navegable: app del paciente (móvil, tablet y escritorio) | ✅ Hecho |
| Prototipo navegable: panel clínico | ✅ Hecho |
| Bloque 1 en Laravel (base, modelo de datos, roles, login del personal, seeders) | ✅ Hecho, salvo el despliegue |
| Bloque 2 en Laravel (registro del paciente, inicio, registro de tomas, barreras, duplicados, PWA) | ✅ Hecho (10/11) |
| Bloque 3 (Tratamiento, alarmas, Web Push, Mi enfermedad, Perfil, gráfico mensual) | ✅ Hecho (13/11) |
| Bloque 4 (panel clínico completo y administración en Filament) | ✅ Hecho (13/11) |
| Bloque 5 (asistente) | 🟡 Conectado a n8n con informe clínico (25/11); falta validar el agente con contenido real |
| Bloque 6 | Pendiente |

**Dónde nos quedamos:** los bloques 1 a 4 están construidos en Laravel y el asistente responde a través de n8n. Lo último (04/12) fueron los **medicamentos a demanda**, la **tabla de tratamiento de la ficha** (un medicamento por vez) y el interruptor **"Seguimiento en la app"**. La suite completa pasó el 27/11 (261 tests); después solo se corrieron los tests relacionados con cada cambio.

Lo que falta:
- **Commits:** el último es del 25/11. Los cambios del 27/11 y del 04/12 (97 archivos) están sin commitear.
- **Despliegue:** sigue sin servidor contratado.
- **Bloque 6:** pruebas en dispositivos reales, accesibilidad y seguridad.

### Información clínica de Paula cargada (10/12)
- "Mi enfermedad" de Hipertensión e Hipercolesterolemia: ¿Qué es?, ¿Qué es importante saber?, ¿A qué parte de mi cuerpo daña? y Consejos, con sus fuentes. Se quitaron los contenidos [DEMO].
- Fichas completas de Enalapril, Losartán, Amlodipino, Atorvastatina y de dos fármacos nuevos: Ezetimiba y Rosuvastatina. Simvastatina sigue con texto [DEMO].
- Está en `InformacionClinicaSeeder`, que corre con `db:seed`. Solo en castellano.
- Pendiente de Paula: traducciones al catalán y al inglés, fuente de las fichas de fármacos y concentraciones de Ezetimiba y Rosuvastatina.
- La "Otra información para el asistente" no va en la app: hay que cargarla en la base de conocimiento del agente de n8n.
- Contenidos en la administración: agrupados por enfermedad en desplegables, con "+ Nuevo contenido" en cada grupo.

### El médico puede restablecer el PIN del paciente (09/12)
- Botón **"Restablecer PIN"** en la cabecera de la ficha (solo pacientes activos y solo su médico). Pide confirmación.
- Genera un **PIN temporal** de 4 números que se muestra una sola vez en la ficha. El paciente entra con su código y ese PIN en "Iniciar sesión" y la app lo obliga a elegir uno nuevo antes de seguir.
- El móvil vinculado pierde el acceso y deja de recibir avisos (puede ser un móvil perdido). El historial del paciente se conserva.
- Queda registrado en la auditoría ("Restablecer PIN").

### Logo definitivo (08/12)
- Imagotipo e isotipo definitivos (de `frontend/dist`) en la app del paciente, el panel clínico, la administración, el favicon y los iconos de la PWA. Se borró el `icono.svg` provisional.
- Centralizado en `<x-marca.logo>` (variantes `icono`, `imagotipo-fondo`, `isotipo`, `imagotipo`) y `<x-marca.favicon>`.
- El logo es para fondo oscuro: sobre fondos claros va dentro del cuadrado azul de la marca.
- Archivos en `plataforma/public/marca/`, `public/iconos/` y `public/favicon.ico`.

### Asistente: una sola conversación por paciente (07/12)
- Se quitaron "Nueva conversación" y la lista de conversaciones anteriores.
- Migración: las conversaciones de cada paciente se unificaron en la más reciente, sin borrar mensajes; un índice único impide crear otra.
- Al abrir se ven los últimos 30 mensajes y el botón "Ver mensajes anteriores" carga los 30 previos sin mover la lectura.
- El `conversacion_id` que recibe n8n es siempre el de esa única conversación.
- **Tests:** de la migración (`tests/Unit/UnificarConversacionesAsistenteTest.php`) y de la paginación (`AsistenteMensajesTest`).

### Ficha del paciente según el informe de la clienta, versión 5 (07/12)
- **Una sola tabla "Detalle de medicación":** medicamento, pauta, fecha de inicio, fase, adherencia del mes y barrera detectada.
  - "Barrera detectada" muestra las barreras del asistente para ese medicamento en el periodo elegido (7, 30 o 90 días), con el número de veces ("Olvido (x3)").
  - Las barreras sin medicamento van en una fila "Sin medicamento identificado".
  - Se eliminó la tabla duplicada del "Informe del asistente".
- Debajo, un solo bloque **"Intervenciones realizadas"** (las de Adhere y las del equipo, con el formulario para añadir) y uno **"Sugerencias para el facultativo"** (las del asistente y las del catálogo de barreras).
- **Sin revisión de barreras:** se quitaron Confirmar, Descartar y la tabla de revisión (con su ruta). Las sugerencias cuentan todas las detecciones.
- **Gráfico de evolución:** oculto por defecto. Se abre al pulsar el porcentaje del mes (cursor de mano e icono de ojo), con selector de 3, 6 o 12 meses.
- **Medicamentos a demanda:** "Usado N veces" en lugar de la pauta.
- **Tests:** solo los de la ficha (`PacienteControllerTest`).

### Tomas extra (07/12)
- El paciente puede registrar otra toma de un momento que ya registró (por ejemplo, analgésicos): en "Registrar toma" aparecen las "Ya registradas hoy".
- Un solo aviso, unificado con el control de duplicados de 30 minutos: "Ya has registrado la toma de esta mañana de [medicamento]. ¿Seguro que quieres registrar otra?", con "Sí, registrar otra" y "Cancelar".
- Al confirmar se guarda como **toma extra** (columna `tomas.extra`), aparte de la programada. Descuenta inventario y no cuenta para la adherencia, la exportación ni las métricas.
- La ficha muestra "Tomas extra: N" por medicamento en el periodo de adherencia.
- **Tests:** `TomaExtraTest` (se guarda como extra y no cambia la adherencia); se actualizaron dos de `TomaControllerTest` al nuevo aviso.

### Tratamiento: a demanda, tabla de la ficha y seguimiento en la app (04/12)
- **Medicamentos "a demanda"** (por ejemplo, inhaladores):
  - El médico lo marca al indicar o editar el tratamiento; las casillas Mañana · Tarde · Noche se ocultan.
  - No genera tomas programadas ni alarmas.
  - El paciente registra una toma cuando la usa, desde "Registrar toma" en Inicio. En Tratamiento no tiene horario.
  - Esas tomas no cuentan para la adherencia ni para el semáforo.
  - Si el paciente acepta en el registro un medicamento indicado a demanda, no cuenta como cambio.
- **Tabla de tratamiento en la ficha:** el médico añade, modifica o quita **un medicamento por vez**, en su propia pantalla.
  - Quitar pide confirmación; el medicamento queda suspendido y se conserva su historial.
  - Solo se regeneran las tomas futuras.
- **"Seguimiento en la app"** por medicamento:
  - Apagado: el paciente no lo ve en la app, no se generan tomas y no cuenta para la adherencia. El médico lo sigue viendo.
  - Al volver a encenderlo, las tomas se generan de nuevo desde ese momento.
- **Tests:** solo los de este cambio (`MedicamentoADemandaTest` y `TablaTratamientoTest`).

### Retoques en el Inicio del paciente (13/11)
Comparando con la captura del prototipo actualizado se añadió:
- **Próxima toma:** si hoy no quedan tomas, muestra la próxima de los días siguientes en lugar de "sin tomas próximas".
- **Tarjeta de recordatorios** arriba del saludo, que se puede posponer (la preferencia queda en el móvil).
- **Anillo de adherencia** con "Sin datos" cuando todavía no hay tomas para calcular.
- **Tarjeta del vídeo tutorial**, con el enlace que se configura en la administración.
- **Barra de marca** en móvil y la firma "by Paula García Martínez" en la navegación (`ADHERE_AUTORA`).

### Cambios pedidos por la clienta (27/11)
- **Semáforo:** Óptima ≥ 80 %, Moderada 70–79 % y Baja < 70 %. El superadmin lo sigue pudiendo cambiar.
- **Registro de tomas a cualquier hora:** la hora programada sirve para la alarma.
  - Si el paciente registra una toma a más de 2 horas de su hora, ve un aviso que no bloquea.
  - "Registrar toma" ofrece todas las tomas pendientes de hoy.
- **Pauta Mañana · Tarde · Noche:**
  - El profesional indica unidades por momento ("1-0-1", con medias unidades), y la ficha lo muestra en forma corta.
  - El paciente elige la hora de cada momento (09:00, 15:00 y 21:00 por defecto), en el registro y en Tratamiento.
  - Lo que configura el paciente él solo sigue con horas libres.
  - Los datos existentes se migraron sin borrar tomas.
- **El profesional edita el tratamiento de un paciente ya registrado:**
  - Desde la ficha puede añadir, cambiar la pauta o suspender medicamentos.
  - Se conserva el historial y solo se regeneran las tomas futuras.
  - Si añade un medicamento o un momento del día, el paciente elige la hora desde un aviso en Inicio.
  - Cada cambio queda en la auditoría.
- **Entrega de credenciales y códigos sin copiarlos a mano:**
  - Hoja imprimible con las credenciales del profesional.
  - Invitación por correo con un enlace de un solo uso que caduca en 72 horas. Solo aparece si hay correo configurado.
  - Para el código del paciente, hoja imprimible y botón "Compartir" (o "Copiar mensaje" en escritorio). Nada incluye datos de salud.
- **Tests:** el 27/11 se volvieron a escribir y correr, pero ese mismo día se decidió dejarlos de nuevo por tiempo. Los cambios posteriores no tienen tests nuevos. La suite completa pasa: 261 tests, con los 3 que habían quedado desfasados ya actualizados.

### Asistente conectado a n8n e informe clínico (25/11)
- **Conexión con n8n:** el asistente usa el workflow de n8n por su URL de producción (`N8N_ASISTENTE_WEBHOOK_URL`).
  - Solo envía la pregunta, el id de conversación, los medicamentos y el idioma.
  - Si la respuesta no es válida (por ejemplo, "Workflow was started"), hay un error o se agota el tiempo, el paciente ve un mensaje seguro y no se guarda nada.
- **Lo que detecta el asistente:** barreras, intervención y recomendación. Se guarda para el médico, nunca se muestra al paciente.
- **Ficha del paciente:** sección **"Informe del asistente"** con:
  - barreras por medicamento junto al semáforo;
  - intervenciones de Adhere;
  - sugerencias cuando una barrera se repite;
  - Confirmar y Descartar sobre cada barrera;
  - filtro de 7, 30 o 90 días.
- **Conversaciones:** el paciente podía empezar una conversación nueva y volver a las anteriores. Desde el 07/12 tiene una sola (ver arriba).
- **Pendiente de la clienta:** si una urgencia crea alerta para el médico (`ASISTENTE_ALERTA_URGENCIA`, hoy `false`) y los umbrales de las sugerencias (2 veces en 30 días).
- **Sin tests ni prueba en navegador** (decisión del equipo). Se comprobó con datos simulados en una transacción revertida.
- **Detalle:** [plataforma/DECISIONES.md](plataforma/DECISIONES.md), apartado "Detecciones del asistente e informe clínico".

### Asistente: prototipo (18/11)
- **Pestaña "Asistente"** en la app del paciente (`/paciente/asistente`). La navegación queda: Inicio, Asistente, Tratamiento, Enfermedad y Perfil.
- **Pantalla:**
  - Bienvenida fija, aviso permanente ("No sustituye a tu médico… 112") y sugerencias por medicamento.
  - Burbujas diferenciadas, con un avatar provisional.
  - Fuentes desplegables, contador de 500 caracteres y estados de "escribiendo" y de error con Reintentar.
- **Alarma:** aviso crítico con "Llamar al 112" cuando el paciente usa una señal de alarma. El texto se edita en la administración.
- **Respuestas simuladas:** salen de la ficha del fármaco, con la franja "Respuestas simuladas (prototipo)". El agente real con LLM y RAG se conectará detrás del mismo contrato.
- **Detalle:** [plataforma/DECISIONES.md](plataforma/DECISIONES.md), apartado "Asistente: prototipo de la pestaña".

### Panel clínico (13/11)
- Lista de pacientes y ficha con el diseño actualizado (buscador, filtros, semáforo por medicamento, tendencia, fase, check paciente).
- **Ficha:** marcar el paciente como revisado, registrar intervenciones manuales y notas clínicas, y ver las alertas de "Cambios al registrarse". Cada apertura queda en la auditoría.
- **Añadir paciente:** botón en la barra lateral y ventana "Nuevo paciente".
  - Código generado por el servidor, que se puede regenerar.
  - El nombre real se guarda solo en el navegador.
  - El paciente aparece en la lista como "Pendiente de registro" hasta que usa el código en la app.
- **Alertas críticas:**
  - La página funciona: filtro por tipo, marcar revisada y ver las revisadas.
  - Tipos: adherencia baja, días sin registro y medicación agotada.
  - Se recalculan cada hora (`alertas:generar`).
- **Tratamiento indicado por el médico** (pedido de la clienta el 13/11):
  - Al crear el paciente, el médico elige entre cargar él el tratamiento ("Lo indico yo ahora", la opción por defecto) o dejar que lo cargue el paciente.
  - Mientras el paciente siga pendiente de registro, se puede editar desde la lista o desde la ficha.
  - No genera tomas hasta que el paciente se registra. En el registro, el paciente lo ve ya cargado y puede confirmarlo o cambiarlo.
  - Si lo cambia, se crea la alerta **"Cambios al registrarse"**, con el detalle de antes y después.
  - Como el registro ahora muestra el tratamiento, se limita a 10 códigos fallidos cada 15 minutos por conexión.
- **Umbrales del semáforo:** pasaron a 85 / 70 el 13/11 y el 27/11 la clienta los fijó en **80 / 70** (Óptima ≥ 80 %, Moderada 70–79 %, Baja < 70 %). Los sigue pudiendo cambiar el superadmin.
- **Fase del tratamiento:** los primeros 90 días son Iniciación ("Implantación" en la lista) y después, Implementación ("Cumplimiento").

### Administración en Filament (13/11)
- Detalle completo en [plataforma/DECISIONES.md](plataforma/DECISIONES.md), apartado "Administración en Filament".
- **Escritorio:** métricas generales, adherencia semanal, barreras por dimensión OMS, adherencia por centro, solicitudes de eliminación y fármacos por revisar.
- **Profesionales:**
  - El alta genera una contraseña temporal que se muestra una sola vez.
  - Se pueden bloquear o dar de baja. Para dar de baja hay que reasignar antes sus pacientes.
- **Centros y pacientes:**
  - El superadmin genera códigos para cualquier centro y cambia el profesional asignado.
  - Puede desactivar y reactivar pacientes.
- **Fármacos:** importación por CSV con plantilla descargable. Excel directo no: se guarda como "CSV UTF-8".
- **Contenidos:** barreras (como máximo 6 en la vista sencilla), enfermedades y contenidos en es/ca/en.
- **Aviso legal:** versiones en borrador y versiones publicadas, que quedan bloqueadas.
- **Solicitudes de eliminación (RGPD):** se confirman escribiendo el código del paciente, y el borrado arrastra todo su historial.
- **Guías del asistente:** se suben y se listan. La indexación llega con el Bloque 5.
- **Auditoría de accesos.**
- **Configuración** editable.
- **Exportación CSV seudonimizada** por periodo y centro. Está solo en la administración, no en el panel clínico.

### Bloque 3 (12–13/11)
- **Tratamiento:**
  - Selector entre medicamentos e información del fármaco (en la vista sencilla, solo "¿Para qué sirve?").
  - Inventario editable con días restantes.
  - "He olvidado una toma", con registro tardío o paso a barreras.
  - "Modificar alarmas": conserva el historial y regenera solo las tomas futuras.
- **Mi enfermedad:** vídeos de YouTube sin cookies de seguimiento, textos y audios (estos se ocultan si no hay archivo).
- **Mi perfil:**
  - Datos personales (nombre solo en el móvil, enfermedades, añadir o quitar medicamentos).
  - Ajustes (avisos, idioma, tipo de pantalla, letra, cerrar sesión).
  - Privacidad (aviso legal aceptado, solicitar la eliminación de datos) y ayuda.
- **Gráfico mensual:** últimos 6 meses y adherencia por medicamento este mes.
- **Avisos push reales:** aviso en cada toma (abre "¿Tomaste…?" directamente) y recordatorio resumen diario, semanal o quincenal. El dispositivo anterior deja de recibirlos al vincular otro móvil o cerrar sesión.
- **Errores encontrados y corregidos:**
  - La marca de "aviso enviado" se descartaba en silencio, y habría repetido el aviso cada minuto.
  - El cálculo quincenal contaba mal las semanas.
  - La fecha en catalán decía "13 de de novembre".

### Bloque 2 (10/11)
- **App del paciente en Laravel** (`/paciente`), responsive como el prototipo:
  - Registro completo: bienvenida, aviso legal con casilla obligatoria, perfil, configuración con buscador de fármacos y horarios, e instalar y activar avisos.
  - "Iniciar sesión" en otro móvil con código + PIN.
  - Inicio con "Registrar toma", "¿Tomaste…?", aviso de duplicados, adherencia del mes e inventario bajo.
  - Pantalla de barreras ("No la tomé") con recomendación posterior.
- **Vinculación del dispositivo:** el paciente no tiene que volver a entrar cada vez. Hay un solo móvil a la vez, y los pacientes desactivados pierden el acceso.
- **Privacidad:** el nombre no viaja nunca al servidor, y las enfermedades precargadas no se muestran antes de validar el código (para evitar que alguien vea datos de salud probando códigos).
- **PWA instalable:** manifest, service worker e iconos.
- **Textos en castellano, catalán (borrador) e inglés.**
- **Errores encontrados al probarlo en el navegador y ya corregidos:**
  - Un nombre de clase dañado en la configuración, que rompía la sesión del paciente.
  - Tomas a muchas horas vista que se ofrecían para registrar aunque el servidor las rechazaba.
  - El nombre del paciente no se guardaba en el dispositivo.

---

## 1. Qué hicimos

### 1.1 Plan de implementación
- Archivo: [Docs/PLAN-IMPLEMENTACION.md](Docs/PLAN-IMPLEMENTACION.md).
- Decisiones de stack, modelo de datos, cronograma por bloques, riesgos y preguntas para la clienta.
- Lista de **15 contradicciones** entre el PRD, el DESIGN.md y las capturas. Se resolvieron a favor del PRD, que es posterior (reunión del 26/10). Por ejemplo, los umbrales del semáforo quedaron en 90/80 y no en 80/50. El 13/11 se cambiaron a 85/70 para seguir el prototipo actualizado.

### 1.2 Prototipo navegable (HTML + Tailwind + Alpine)
- Carpeta: [frontend/](frontend/). Cómo correrlo: [frontend/README.md](frontend/README.md) (`npm run dev` → http://localhost:5173).
- Es la **referencia visual** para construir las vistas en Laravel. Todos los datos son `[DEMO]` y se guardan en el navegador.

**App del paciente** (12 pantallas):
- Onboarding: bienvenida, aviso legal con casilla obligatoria, tu perfil, configuración, instalar y activar avisos, e iniciar sesión en otro móvil.
- Inicio, con el registro de toma, el control de duplicados y el enlace directo desde la notificación.
- Pantalla de barreras ("No la tomé").
- Tratamiento, con inventario, "He olvidado una toma" y "Modificar alarmas".
- Asistente, Mi enfermedad, Mi perfil y el gráfico mensual.
- Vista sencilla y vista completa.
- **Responsive** en móvil, tablet y escritorio. Es un cambio de alcance pedido el 3/11, porque el PRD decía solo móvil.

**Panel clínico** (solo escritorio):
- Login.
- Pacientes activos, con un cuadrado de semáforo por medicamento.
- Ficha del paciente: evolución, barreras por dimensión OMS, sugerencias, intervenciones y notas.
- Alertas críticas, alta de paciente con generación de código y exportación CSV seudonimizada.

**Cambios respecto al prototipo de Lovable**, según el PRD:
- El medicamento se elige con un buscador de la biblioteca, no se escribe a mano.
- El teléfono queda oculto y el aviso legal ya no muestra nombre ni DNI.
- Se quitaron los cuidadores, "Mis perfiles" y el micrófono del asistente.
- Las intervenciones son manuales; ya no hay SMS ni llamadas automáticas.
- Se agregó un PIN de 4 números para recuperar la cuenta. Es una propuesta pendiente de confirmar.

### 1.3 Bloque 1 en Laravel
- Carpeta: [plataforma/](plataforma/). Documentación: [plataforma/README.md](plataforma/README.md) y [plataforma/DECISIONES.md](plataforma/DECISIONES.md).
- **Stack:** Laravel 13 · PHP 8.4 · MySQL 8.4 · Livewire 4 · Filament 5 · Tailwind 4 · Pest 5.

**Construido:**
- **Modelo de datos completo** (PRD §7): 24 migraciones, 22 modelos con relaciones, enums, campos cifrados y traducciones, más factories.
- **Tomas generadas por adelantado:** cada pauta se convierte en filas de tomas. Hay dos tareas programadas: `tomas:materializar` (cada hora) y `tomas:cerrar-vencidas` (cada 15 min).
- **Adherencia y semáforo** (`AdherenciaService`): umbrales configurables, estado del paciente según el peor medicamento y tendencia respecto al periodo anterior.
- **Configuración editable** (`Ajustes`): valores por defecto en `config/adhere.php`, que el superadmin puede sobrescribir.
- **Aislamiento entre médicos** (`PacientePolicy` + scope `visiblesPara`): un médico solo ve a los pacientes de su centro asignados a él.
- **Acceso del personal:**
  - Máximo 5 intentos de login antes de un bloqueo temporal.
  - Cuentas bloqueadas o dadas de baja: no pueden entrar y se las expulsa si tenían sesión abierta.
  - Cambio obligatorio de la contraseña temporal en el primer acceso.
  - El superadmin va directo a `/admin` (Filament).
- **Panel clínico:** pantalla "Pacientes activos" con datos reales de la base.
- **Datos `[DEMO]`:** 1 centro, 3 usuarios y 8 pacientes con 60 días de historial y barreras.
- **Textos de interfaz** en castellano, catalán (borrador) e inglés, con los mensajes de validación incluidos.
- **56 tests en verde:** aislamiento por centro y médico, cálculo de adherencia, semáforo, materialización de tomas, login, cambio de contraseña y que el nombre del paciente no exista en el servidor.

---

## 2. Dónde está cada cosa

```
Adhere/
├── avance.md                    ← este documento
├── Docs/
│   ├── adhere-prd-antigravity.md    PRD v2.0
│   └── PLAN-IMPLEMENTACION.md       Plan de implementación
├── Prototipo/                   DESIGN.md + capturas del prototipo de Lovable
├── frontend/                    Prototipo navegable (referencia visual)
└── plataforma/                  Aplicación Laravel (el producto)
```

## 3. Entorno de desarrollo

| Pieza | Detalle |
|-------|---------|
| PHP 8.4 | Instalado con winget (`PHP.PHP.8.4`), con `php.ini` configurado |
| Composer | `%LOCALAPPDATA%\Programs\composer` (en el PATH del usuario) |
| MySQL 8.4 | Contenedor Docker `adhere-mysql`, puerto 3306. Bases: `adhere` y `adhere_testing` |
| Git | Repositorio en `C:\Users\dell\Adhere`, rama `main`. Último commit del 25/11; **los cambios del 27/11 y del 04/12 están sin commitear** |
| Vite | Si la página se ve sin estilos, borrar `plataforma/public/hot` (queda de un `npm run dev` cerrado) y correr `npm run build` |

Para retomar el trabajo:
```bash
# 1. Abrir Docker Desktop (el contenedor arranca solo)
# 2. Aplicación Laravel
cd plataforma
php artisan serve                 # http://127.0.0.1:8000/clinico/login
php artisan test --compact        # tests
php artisan adhere:crear-superadmin correo@ejemplo.com   # primer superadministrador
# 3. Prototipo (opcional)
cd ../frontend && npm run dev     # http://localhost:5173
```

**Base local limpia (25/11):** se borraron todos los pacientes, profesionales y centros de prueba.
- **Único usuario:** el superadministrador `akiowebs@gmail.com`. Entra por `/clinico/login` y llega a `/admin`.
- **Catálogos `[DEMO]`:** se conservan los fármacos, las barreras, las enfermedades con sus contenidos y el aviso legal, hasta que Adhere entregue los definitivos.
- **Copia previa a la limpieza:** `plataforma/storage/app/private/respaldos/adhere-antes-de-limpiar-2026-11-25.sql`.
- **`migrate:fresh --seed`:** ahora solo carga los catálogos.
- **Datos de demostración para desarrollo:** `php artisan db:seed --class=PacientesDemoSeeder` crea los usuarios `*@adhere.demo` (contraseña `Adhere-demo-2026`) y sus pacientes.

---

## 4. Pendientes

### 4.1 Del Bloque 1
- [ ] **Contratar el VPS de pruebas en la UE** (Hetzner u OVH), con dominio y HTTPS. Sin esto no se puede desplegar ni probar la app instalada y las notificaciones en el móvil.
- [ ] Desplegar en ese servidor, con la cola y las tareas programadas funcionando.
- [x] Primer commit en git (7/11).
- [x] Commit de los bloques 2 a 4 y el asistente (25/11).
- [ ] Commitear los cambios del 27/11 y del 04/12.

### 4.2 Próximos bloques

| Bloque | Contenido | Estado |
|--------|-----------|--------|
| 2 | Onboarding completo, Inicio, registro de tomas, **barreras**, duplicados, vistas sencilla/completa, navegación, PWA | ✅ Hecho |
| 3 | Tratamiento, inventario, alarmas, Web Push, Mi enfermedad, Perfil y ajustes, gráfico mensual | ✅ Hecho |
| 4 | Panel clínico completo (filtros, ficha, alertas, alta de paciente, tratamiento indicado) y administración en Filament (fármacos con importación CSV, barreras, contenidos, aviso legal, configuración, exportación) | ✅ Hecho |
| 5 | Asistente IA con RAG, reglas de seguridad y flag de activación | 🟡 Pantalla y señales de alarma hechas con respuestas simuladas; falta el agente real (proveedor de LLM sin definir) |
| 6 | Pruebas en iOS y Android, accesibilidad, seguridad, deploy de producción en la UE | Pendiente |

Prioridad propuesta:
1. Commitear todo lo pendiente.
2. Volver a correr la suite de tests.
3. Contratar el VPS en la UE y desplegar con la cola y las tareas programadas.
4. Probar la PWA y los avisos en iOS y Android (Bloque 6).
5. Asistente IA (Bloque 5), cuando se defina el proveedor de LLM.

Tareas programadas que el servidor tiene que ejecutar:
- `tomas:materializar` (cada hora)
- `tomas:cerrar-vencidas` (cada 15 min)
- `alertas:generar` (cada hora)
- `avisos:tomas` (cada minuto)
- `avisos:resumen` (diario y semanal o quincenal, a las 08:00)

### 4.3 Decisiones que necesitamos de Paula (siguen sin respuesta)
1. Qué significa cada tipo de notificación (por toma / diaria / semanal / quincenal).
2. Si una toma sin registrar cuenta como "no tomada" en la adherencia. Propuesta aplicada: sí, pero separada de "no tomada con barrera".
3. ~~Confirmar los umbrales del semáforo~~ Resuelto el 27/11: 80 / 70.
4. Si el profesional puede leer las conversaciones del asistente.
5. Si el mecanismo de recuperación es código + PIN de 4 dígitos.
6. Quién revisa los medicamentos de "No encuentro mi medicamento": el médico o el superadmin.
7. Si se activa 2FA para el personal desde el día 1.
8. Si aprueba que la app del paciente también se vea en escritorio (cambio de alcance).

### 4.4 Contenido pendiente de Adhere (sección 12 del PRD)
Fármacos verificados (CSV/Excel), catálogo de barreras validado, guías PDF para el asistente, texto legal definitivo, confirmación regulatoria del asistente (MDR), proveedor de LLM y hosting en la UE, y las columnas definitivas del panel clínico.

---

## 5. Riesgos actuales

| Riesgo | Situación |
|--------|-----------|
| MVP entregado sin desplegar | Los bloques 1 a 4 están hechos, pero no hay entorno accesible para la clienta |
| Trabajo sin commitear | Los cambios del 27/11 y del 04/12 solo existen en este equipo |
| Sin servidor de pruebas | Bloquea el envío del enlace a Paula y las pruebas de notificaciones en iPhone |
| Proveedor de LLM sin definir | El asistente se construirá con un proveedor simulado y se conecta cuando se defina |
| Contenido clínico sin entregar | Todo funciona con datos `[DEMO]`; el importador de fármacos ya está listo para cuando llegue el CSV |
| Códigos de paciente cortos | `PAC-{CENTRO}-NNN` tiene 999 combinaciones por centro; hay límite de intentos, pero queda un riesgo residual |

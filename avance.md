# Adhere — Avance del proyecto

> Última actualización: miércoles 18/11/2026 (refleja el trabajo hasta el viernes 13/11 a las 11:30)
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
| Bloque 5 (asistente) | 🟡 Prototipo de la pestaña con respuestas simuladas (18/11); falta el agente real |
| Bloque 6 | Pendiente |

**Dónde nos quedamos:** los bloques 1 a 4 están construidos en Laravel: la app del paciente (salvo el asistente IA), el panel clínico y la administración en Filament. Lo último fue el **tratamiento indicado por el médico**, pedido por la clienta el 13/11, y unos retoques en el Inicio del paciente. La suite tenía 140 tests en verde antes de los cambios del 13/11 y no se volvió a correr.

Lo que falta:
- **Commits:** solo existe uno ("primeros cambios", 7/11), así que los bloques 2 a 4 están sin commitear.
- **Despliegue:** sigue sin servidor contratado.
- **Bloques 5 y 6:** el asistente IA y las pruebas en dispositivos reales.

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
- **Umbrales del semáforo:** pasan a **85 / 70**, los del prototipo actualizado (el PRD decía 90/80). Siguen [A CONFIRMAR].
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
| Git | Repositorio en `C:\Users\dell\Adhere`, rama `main`. Un solo commit ("primeros cambios", 7/11); **los bloques 2 a 4 están sin commitear** |

Para retomar el trabajo:
```bash
# 1. Abrir Docker Desktop (el contenedor arranca solo)
# 2. Aplicación Laravel
cd plataforma
php artisan serve                 # http://127.0.0.1:8000/clinico/login
php artisan test --compact        # tests
php artisan migrate:fresh --seed  # reiniciar los datos [DEMO]
# 3. Prototipo (opcional)
cd ../frontend && npm run dev     # http://localhost:5173
```

**Usuarios de demostración** (contraseña: `Adhere-demo-2026`):

| Usuario | Rol | Entra en |
|---------|-----|----------|
| `medico@adhere.demo` | Médica, 6 pacientes | `/clinico/login` |
| `medico2@adhere.demo` | Médico, 2 pacientes | `/clinico/login` |
| `admin@adhere.demo` | Superadministrador | `/admin` |

---

## 4. Pendientes

### 4.1 Del Bloque 1
- [ ] **Contratar el VPS de pruebas en la UE** (Hetzner u OVH), con dominio y HTTPS. Sin esto no se puede desplegar ni probar la app instalada y las notificaciones en el móvil.
- [ ] Desplegar en ese servidor, con la cola y las tareas programadas funcionando.
- [x] Primer commit en git (7/11).
- [ ] Commitear los bloques 2 a 4, que siguen sin commit.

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
3. Confirmar los umbrales del semáforo. Se aplicó 85 / 70, como en el prototipo actualizado.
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
| Trabajo sin commitear | Los bloques 2 a 4 solo existen en este equipo |
| Sin servidor de pruebas | Bloquea el envío del enlace a Paula y las pruebas de notificaciones en iPhone |
| Proveedor de LLM sin definir | El asistente se construirá con un proveedor simulado y se conecta cuando se defina |
| Contenido clínico sin entregar | Todo funciona con datos `[DEMO]`; el importador de fármacos ya está listo para cuando llegue el CSV |
| Códigos de paciente cortos | `PAC-{CENTRO}-NNN` tiene 999 combinaciones por centro; hay límite de intentos, pero queda un riesgo residual |

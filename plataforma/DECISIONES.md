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

## Puntos [A CONFIRMAR] y valor por defecto aplicado

| Punto | Valor aplicado | Dónde se cambia |
|-------|----------------|-----------------|
| Umbrales del semáforo | Buena ≥ 90 %, Mejorable 80–89 %, Crítica < 80 % | Configuración (`umbral_buena`, `umbral_mejorable`) |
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

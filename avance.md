# Adhere — Avance del proyecto

> Última actualización: martes 3/11/2026
> Entrega del MVP: viernes 13/11/2026 · Próxima revisión con Paula: viernes 6/11/2026

## Resumen

| Etapa | Estado |
|-------|--------|
| Plan de implementación | ✅ Hecho |
| Prototipo navegable: app del paciente (móvil, tablet y escritorio) | ✅ Hecho |
| Prototipo navegable: panel clínico | ✅ Hecho |
| Bloque 1 en Laravel (base, modelo de datos, roles, login del personal, seeders) | ✅ Hecho, salvo el despliegue |
| Bloque 2 en Laravel (onboarding, registro de tomas, barreras, duplicados) | ⏭️ **Siguiente** |
| Bloques 3 a 6 | Pendientes |

**Dónde nos quedamos:** el Bloque 1 funciona en local y los 56 tests pasan. Falta desplegarlo, porque no hay servidor de pruebas contratado. El siguiente paso es empezar el Bloque 2, que Paula revisa el viernes 6/11.

---

## 1. Qué hicimos

### 1.1 Plan de implementación
- Archivo: [Docs/PLAN-IMPLEMENTACION.md](Docs/PLAN-IMPLEMENTACION.md).
- Decisiones de stack, modelo de datos, cronograma por bloques, riesgos y preguntas para la clienta.
- Lista de **15 contradicciones** entre el PRD, el DESIGN.md y las capturas. Se resolvieron a favor del PRD, que es posterior (reunión del 26/10). Por ejemplo, los umbrales del semáforo quedan en 90/80 y no en 80/50.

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
| Git | Repositorio inicializado en `C:\Users\dell\Adhere`, **sin commits todavía** |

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
- [ ] Primer commit en git (todavía no se hizo ninguno).

### 4.2 Próximos bloques

| Bloque | Contenido | Fecha objetivo |
|--------|-----------|----------------|
| **2** | Onboarding completo, Inicio, registro de tomas, **barreras**, duplicados, vistas sencilla/completa, navegación, PWA | jue 5/11 (enviar enlace a Paula) → vie 6/11 revisión |
| 3 | Tratamiento, inventario, alarmas, Web Push, Mi enfermedad, Perfil y ajustes | lun 9/11 |
| 4 | Panel clínico completo (filtros, ficha, alertas, alta de paciente, exportación) y administración en Filament (fármacos con importación CSV, barreras, contenidos, aviso legal, configuración) | mar 10/11 |
| 5 | Asistente IA con RAG, reglas de seguridad y flag de activación | mié 11/11 |
| 6 | Pruebas en iOS y Android, accesibilidad, seguridad, deploy de producción en la UE | jue 12 → vie 13/11 |

Ya preparado para estos bloques:
- El modelo de datos y los servicios de adherencia.
- Las tareas programadas.
- Los estilos, que ya están portados desde el prototipo.

Al Bloque 4 le falta conectar en la barra lateral: el enlace "Alertas críticas", su contador y el botón "Añadir paciente".

### 4.3 Decisiones que necesitamos de Paula (antes del viernes 6/11)
1. Qué significa cada tipo de notificación (por toma / diaria / semanal / quincenal).
2. Si una toma sin registrar cuenta como "no tomada" en la adherencia. Propuesta aplicada: sí, pero separada de "no tomada con barrera".
3. Confirmar los umbrales del semáforo: 90 / 80.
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
| Calendario muy ajustado | El Bloque 2 tiene un día y medio antes de la revisión del viernes |
| Sin servidor de pruebas | Bloquea el envío del enlace a Paula y las pruebas de notificaciones en iPhone |
| Proveedor de LLM sin definir | El asistente se construirá con un proveedor simulado y se conecta cuando se defina |
| Contenido clínico sin entregar | Todo funciona con datos `[DEMO]`; el importador de fármacos estará listo en el Bloque 4 |

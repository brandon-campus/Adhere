# Adhere — Plan de implementación del MVP

> Basado en: `Docs/adhere-prd-antigravity.md` (PRD v2.0), `Prototipo/DESIGN.md` y las 11 capturas del prototipo.
> Fecha del plan: martes 3/11/2026 · Entrega: **viernes 13/11/2026** (8 días hábiles).

---

## 1. Decisiones de stack

| Capa | Elección | Motivo |
|------|----------|--------|
| Backend | **Laravel 12** + PHP 8.3 + MySQL 8 | Lo exige el ICS. Laravel ya no publica versiones LTS: se usa la última estable y se anota en `DECISIONES.md`. |
| Front paciente y panel clínico | **Blade + Livewire 3 + Alpine.js + Tailwind CSS** | Todo queda en Laravel. `wire:navigate` hace que cambiar de pestaña no recargue la página (resuelve la demora de ~0,5 s que notó la clienta). |
| Administración (superadmin) | **Filament 4** | El CRUD de centros, médicos, fármacos, barreras, contenidos, guías y aviso legal sale en horas en lugar de días. Para cumplir el plazo es la decisión que más tiempo ahorra. |
| Traducciones de contenido | `spatie/laravel-translatable` (columnas JSON `es`/`ca`/`en`) | Sirve para fármacos, barreras, enfermedades y contenidos sin crear tablas extra. |
| Strings de interfaz | `lang/es`, `lang/ca`, `lang/en` (archivos PHP/JSON) | Regla 6 del PRD: ningún texto hardcodeado. |
| Web Push | `laravel-notification-channels/webpush` (VAPID) | Estándar en Laravel. Se dispara con Scheduler y colas. |
| PWA | Manifest + service worker propios (sin paquete) | Pocas líneas, control total sobre caché y notificaciones. |
| Gráficos | Chart.js | Liviano, sirve para el gráfico mensual del paciente y las barras de 6 meses del panel. |
| Importación CSV/Excel | `openspout/openspout` (o Filament Import Action) | La importación de Filament ya trae mapeo de columnas y validación. |
| PDF → texto (RAG) | `smalot/pdfparser` | Puro PHP, no requiere binarios en el servidor. |
| Cifrado de campos | Casts `encrypted` de Laravel | Notas clínicas, intervenciones y mensajes del asistente. |
| Auditoría | Tabla propia `auditoria_accesos` + middleware | Simple y suficiente para el piloto. |
| 2FA personal | Laravel Fortify (TOTP), **desactivado por config** hasta que se confirme | Queda listo sin bloquear. |
| Tests | Pest | Policies, adherencia, duplicados, asistente y export. |
| Hosting | VPS en la UE (p. ej. Hetzner u OVH) + Laravel Forge o deploy manual | Hace falta un worker de colas y cron para el Scheduler; un hosting compartido no alcanza. HTTPS es obligatorio para PWA y Push. |

### RAG con MySQL 8
MySQL 8 no tiene búsqueda vectorial. Para un corpus chico (unas pocas guías) propongo:
1. Partir cada PDF en fragmentos de unos 800 tokens con solapamiento y guardarlos en `guia_fragmentos`.
2. Guardar el embedding de cada fragmento como BLOB/JSON y calcular la similitud coseno en PHP (son cientos de fragmentos, tarda milisegundos).
3. Usar un índice `FULLTEXT` de MySQL como respaldo e hibridar ambos resultados.
4. Encapsular todo detrás de `AssistantProvider` (chat) y `EmbeddingProvider` para poder cambiar de proveedor sin tocar el resto.

Proveedores con procesamiento en la UE a evaluar **[A CONFIRMAR]**: Mistral (UE, tiene chat y embeddings), Claude vía AWS Bedrock o Google Vertex en región UE, Azure OpenAI en región UE.

---

## 2. Conflictos detectados entre PRD, DESIGN.md y prototipo

Regla aplicada: **manda el PRD**, porque es posterior (recoge la reunión del 26/10).

| # | Tema | Prototipo / DESIGN.md | PRD | Qué se hace |
|---|------|-----------------------|-----|-------------|
| 1 | Umbrales del semáforo | ≥80 / 50–79 / <50 | ≥90 / 80–89 / <80 | PRD, configurable desde administración. |
| 2 | Paleta | Navy `#0D253F`, verde `#52C41A` | Navy `#14284B`, verde `#7ED957`, semáforo `#2EAD5B / #F5A623 / #E0393E` | Una sola fuente de tokens en `tailwind.config` con los valores del PRD. De DESIGN.md se toman tipografía, radios, sombras, espaciados y tablas. |
| 3 | Tipografía | Plus Jakarta Sans (títulos) + Inter | Inter | Se respeta DESIGN.md (Inter + Plus Jakarta), con números tabulares. |
| 4 | Panel clínico en móvil | DESIGN.md define breakpoints móviles | Solo escritorio | Solo escritorio (≥1280 px, usable desde 1024 px). |
| 5 | Adherencia en lista y ficha | Barra + % general; "Adherencia actual 0 %" grande | Un cuadrado por medicamento (semáforo) | Cuadrados por medicamento. El % queda como dato secundario. |
| 6 | Medicamentos en onboarding | Texto libre "Nombre (ej: Enalapril)" + botón "Completado" | Buscador sobre la biblioteca + "No encuentro mi medicamento" | Buscador. Se elimina "Completado". |
| 7 | Teléfono | Campo visible | Opcional y desactivable | Oculto por defecto (flag de configuración). |
| 8 | Aviso legal | Nombre y DNI de una persona física | No copiar | Texto `[DEMO]`. |
| 9 | Cuidadores / Mis perfiles / Soy cuidador | Visibles en Perfil | Fase 2 | No se muestran. El modelo queda preparado. |
| 10 | Micrófono del asistente | Visible | Fuera del MVP | Se quita. |
| 11 | Intervenciones | "SMS enviado", "Llamada automatizada" | Solo registro manual | Formulario manual (fecha + texto). |
| 12 | Lista de pacientes | Columna "ID / Nombre" con "Nombre oculto" | Buscar solo por código y tratamiento | Solo código. El nombre no existe en el servidor. |
| 13 | Semáforo solo por color | Puntos de color | Pestaña activa accesible para daltónicos | Aplicar lo mismo al semáforo: color + icono/forma + texto ("Buena / Mejorable / Crítica"). |
| 14 | Textos de relleno | "Datos personales almacenados solo en este dispositivo" en el sidebar del panel, "DATOS DE EJEMPLO" | Sin textos decorativos | Se eliminan. |
| 15 | Detalles de copy | "enalarpil", "10 mgs", "¡Hola, paula!" | — | Datos desde la biblioteca, pluralización con `trans_choice` y nombre con mayúscula inicial. |

---

## 3. Puntos de diseño técnico que conviene resolver ya

1. **El nombre del paciente nunca debe tocar el servidor.** Con Livewire, cualquier propiedad enlazada con `wire:model` viaja al servidor en cada request. El campo nombre y el saludo deben ser **solo Alpine** (`x-data` + `localStorage`, dentro de `wire:ignore`). Se suma un test que inspecciona payloads y logs.
2. **Tomas programadas materializadas.** Un job diario (y otro al crear o editar pautas) genera las filas de `tomas` con estado `pendiente` para los próximos 7 días según cada pauta. Así:
   - la adherencia es un simple conteo (`tomada` ÷ programadas vencidas);
   - "Próximas tomas", recordatorios y alertas leen de la misma tabla;
   - una toma vencida sin registro pasa a `sin_registro` (distinta de `no_tomada` con barrera, porque para el estudio no es lo mismo).
   - Zona horaria: `Europe/Madrid` en servidor y en el cálculo.
3. **"Registrar toma" desde Inicio:** abre la toma pendiente más cercana a la hora actual (±ventana). Si hay varias, muestra una lista corta. Siempre dos toques como máximo.
4. **Notificaciones en iOS:** el Web Push de iOS no muestra botones de acción. El toque abre la app directo en el modal "¿Tomaste X?" (deep link con el id de la toma): 2 toques. En Android se agregan acciones "Sí" / "No la tomé" en la propia notificación.
5. **Autenticación del paciente:** un guard `paciente` aparte del de personal. Al canjear el código se crea una sesión de larga duración ligada al dispositivo (token en cookie `httpOnly`). La recuperación usa código + PIN de 4 dígitos (hash y rate limiting). Si el profesional regenera el código, se invalidan las sesiones anteriores.
6. **Tipos de notificación (por toma / diaria / semanal / quincenal):** el PRD no define qué recibe el paciente en cada caso. Propuesta por defecto: "por toma" avisa en cada horario; las demás envían un recordatorio resumen con esa frecuencia. **[A CONFIRMAR]**
7. **Multi-tenant por centro:** global scope `centro_id` en los modelos clínicos + Policies. Los tests de acceso cruzado (otro centro, otro médico) se escriben en el Bloque 1, no al final.

---

## 4. Modelo de datos (primera versión de migraciones)

```
centros(id, nombre, codigo_corto[TGN], activo)
users(id, centro_id?, rol[superadmin|medico|admin_centro], name, email, password, must_change_password, bloqueado_at, 2fa…)
pacientes(id, codigo UNIQUE, centro_id, medico_id, estado[pendiente|activo|inactivo], vista[simple|completa],
          tamano_letra, idioma, tipo_notificacion, pin_hash?, telefono? (encrypted), dispositivo_token_hash?,
          vinculado_at, eliminacion_solicitada_at)
consentimientos(id, paciente_id, aviso_legal_version_id, aceptado_at, ip_hash?)
avisos_legales(id, version, contenido[json traducible], publicado_at)
enfermedades(id, slug, nombre[json], activa)            paciente_enfermedad(paciente_id, enfermedad_id)
farmacos(id, nombre_comercial, principio_activo, formas_unidades[json], para_que_sirve[json], si_no_lo_tomo[json],
         como_se_administra[json], efectos_secundarios[json], otras_formas[json], dosis_olvidada[json],
         fuente, revisado_at, pendiente_revision bool, propuesto_por_paciente_id?)
farmaco_enfermedad(farmaco_id, enfermedad_id)
tratamientos(id, paciente_id, farmaco_id, dosis, unidad, inventario_unidades?, activo)
pautas(id, tratamiento_id, horas[json "08:00","20:00"], dias[json 1..7], duracion_valor?, duracion_unidad?, inicio, fin?)
tomas(id, tratamiento_id, pauta_id, programada_para, estado[pendiente|tomada|no_tomada|sin_registro],
      registrada_en?, registrada_por_tipo, registrada_por_id, origen[app|notificacion|tardia])
barreras(id, dimension_oms[enum 5], texto[json], recomendacion[json], sugerencia_medico[json], orden, simplificada bool, activa)
toma_barrera(toma_id, barrera_id, texto_libre? (encrypted))
contenidos(id, enfermedad_id, tipo[video|texto|audio], titulo[json], cuerpo[json]?, url?, orden, activo)
guias(id, titulo, archivo, idioma, activa, indexada_at)  guia_fragmentos(id, guia_id, texto, embedding blob, FULLTEXT(texto))
conversaciones_asistente(id, paciente_id, iniciada_at)   mensajes_asistente(id, conversacion_id, rol, contenido (encrypted), fuentes[json], derivacion_urgencia bool)
intervenciones(id, paciente_id, user_id, fecha, texto (encrypted))
notas_clinicas(id, paciente_id, user_id, texto (encrypted))
alertas(id, paciente_id, tipo[critico|sin_registro|inventario], detalle[json], resuelta_at?)
push_subscriptions (tabla del paquete, morph a paciente)
auditoria_accesos(id, user_id, paciente_id, accion, ip, created_at)
solicitudes_eliminacion(id, paciente_id, estado, procesada_at)
configuracion(clave, valor[json])  → umbrales, ventana duplicados, días sin registro, retención, teléfono on/off,
                                     email soporte, vídeo tutorial, días aviso inventario, palabras de alarma, ASSISTANT_ENABLED
```
Compatibilidad con la Fase 2: `registrada_por` polimórfico, `admin_centro` ya en el enum y una futura tabla `cuidador_paciente` que no toca `tomas` ni `pacientes`.

---

## 5. Cronograma por bloques

Las revisiones con la clienta son los viernes, y el enlace se le envía 2 o 3 días antes.

### Día 0 — mar 3/11 (hoy): preparación
- [ ] Instalar el entorno local: **Laragon** (incluye PHP 8.3, Composer y MySQL 8) o Laravel Herd + MySQL. Hoy no hay PHP, Composer ni MySQL en la máquina.
- [ ] `git init`, repositorio remoto y rama `main` protegida.
- [ ] Contratar el VPS de pruebas en la UE + dominio + HTTPS (Let's Encrypt).
- [ ] Pedir a Paula, por escrito, los pendientes de la sección 12 del PRD (prioridad: definición de tipos de notificación, umbrales y textos de barreras).

### Bloque 1 — mié 4 → jue 5/11: base
- [ ] `laravel new adhere` + Livewire + Tailwind (tokens de diseño) + Filament + Pest.
- [ ] Todas las migraciones de la sección 4 + modelos + casts (encrypted, translatable).
- [ ] Roles, guards (`web` personal, `paciente`), Policies y global scope por centro.
- [ ] **Tests de aislamiento** (un médico no ve pacientes de otro centro ni de otro médico).
- [ ] Login del personal con cambio de contraseña obligatorio en el primer acceso, más rate limiting.
- [ ] Seeders `[DEMO]`: centro, superadmin, 2 médicos, 8 pacientes, 5 fármacos, barreras y 60 días de tomas con barreras y adherencias variadas.
- [ ] Layouts base: shell móvil del paciente y shell de escritorio del panel (sidebar de 260 px).
- [ ] `README.md` + `DECISIONES.md` iniciales. Deploy en el entorno de pruebas con cola y scheduler funcionando.

### Bloque 2 — jue 5 → vie 6/11 (revisión con la clienta): flujo central del paciente
- [ ] Onboarding pantallas 1–4 (bienvenida, aviso legal con casilla obligatoria, perfil con validación del código, configuración con vista previa de letra y buscador de fármacos).
- [ ] Pantalla 5: instalación de la PWA (detección iOS/Android) + permiso de notificaciones.
- [ ] Manifest, service worker e iconos (instalable).
- [ ] Inicio: saludo local, "Registrar toma", anillo de adherencia, próximas tomas.
- [ ] Modal "¿Tomaste X?" → Sí / No la tomé.
- [ ] **Pantalla de barreras** (versión simplificada con máximo 6 opciones; versión completa con todas + texto libre) y recomendación posterior.
- [ ] Control de duplicados (ventana configurable).
- [ ] Vista simplificada / completa (layouts condicionados, base de 18 px o 16 px).
- [ ] Navegación inferior accesible (fondo, icono relleno, negrita), con `wire:navigate`.
- [ ] Job de materialización de tomas + cálculo de adherencia (servicio `AdherenciaService` con tests).
- [ ] Enviar el enlace a Paula a primera hora del jueves.

> Este bloque es muy denso para día y medio. Si hace falta recortar para la revisión del viernes, la pantalla 5 y el anillo de adherencia pueden mostrarse a medio terminar. Lo que no puede faltar: onboarding → registrar toma → barreras.

### Bloque 3 — lun 9/11: resto de la app del paciente
- [ ] Tratamiento: selector ‹ ›, acordeón desde la biblioteca, inventario con descuento automático y aviso de pocos días.
- [ ] "He olvidado una toma" (instrucciones + toma tardía o barrera).
- [ ] Hoja "Modificar alarmas" (horas, días, duración) → regenera las tomas futuras.
- [ ] Web Push: suscripción, comando programado cada minuto que envía las tomas próximas, deep link al modal y acciones en Android.
- [ ] Mi enfermedad (vídeo YouTube embebido, texto, audio oculto si no hay contenido).
- [ ] Perfil: datos (edición de enfermedades y medicación), ajustes (idioma, letra, vista, notificaciones, cerrar sesión), privacidad (ver aviso aceptado, solicitar eliminación), ayuda.
- [ ] Recuperación con código + PIN.
- [ ] Traducciones `ca` y `en` de toda la interfaz (borrador para que Adhere lo revise).

### Bloque 4 — mar 10/11: panel clínico + administración
- [ ] Añadir paciente: generar código `PAC-{CENTRO}-NNN`, precargar enfermedades/medicación, copiar e imprimir.
- [ ] Pacientes activos: buscador, filtros por patología y estado, **cuadrados por medicamento**, tendencia, última toma, notas. Columnas definidas en un único array de configuración para cambiarlas fácil cuando Paula mande las definitivas.
- [ ] Ficha: barras de 6 meses, semáforo actual, tabla de medicación, **barreras por dimensión OMS**, intervenciones manuales, sugerencias por reglas, notas cifradas, regenerar código / desactivar.
- [ ] Alertas críticas (job diario: crítico, N días sin registro, inventario agotado) + contador en el sidebar.
- [ ] Auditoría de accesos a fichas.
- [ ] Export CSV seudonimizado (+ test que verifica que no hay nombre ni teléfono).
- [ ] Filament: centros, médicos (alta, bloqueo, baja), fármacos + **importación CSV/Excel**, enfermedades, contenidos, barreras, aviso legal con versiones, configuración general, solicitudes de eliminación.

### Bloque 5 — mié 11/11: asistente IA
- [ ] Subida de PDF en Filament → job de indexación (extraer texto, fragmentar, embeddings, FULLTEXT).
- [ ] `AssistantProvider` + implementación del proveedor elegido (más un `FakeProvider` para tests y demos).
- [ ] Prefiltro de **señales de alarma** (lista configurable) → mensaje fijo de 112 sin pasar por el LLM.
- [ ] Prompt de sistema restrictivo: responde solo con el contexto recuperado; si no hay contexto relevante (umbral de similitud), devuelve el mensaje fijo de "No tengo esa información…".
- [ ] Contexto: ficha de los fármacos del paciente + barreras recientes, **sin identificadores**.
- [ ] Conversaciones cifradas, aviso fijo en pantalla y flag `ASSISTANT_ENABLED` (oculta la pestaña).
- [ ] Tests con preguntas de ejemplo (fuera de guías, dosis, urgencia).

> Si el 10/11 todavía no hay proveedor de LLM confirmado, el bloque se construye con el `FakeProvider` y se conecta el real en cuanto se defina.

### Bloque 6 — jue 12 → vie 13/11 (entrega): calidad y producción
- [ ] Pruebas reales en iPhone (Safari, app instalada, iOS ≥ 16.4) y en Android (Chrome).
- [ ] Lighthouse móvil: Accesibilidad ≥ 90, PWA instalable. Contraste AA y áreas táctiles ≥ 48 px.
- [ ] Revisión de seguridad: HTTPS, cabeceras, rate limits, búsqueda del nombre del paciente en BD y logs (debe dar cero resultados).
- [ ] Comando de retención (anonimizar/eliminar datos vencidos) programado.
- [ ] Deploy de producción en la UE, backups de la BD y `.env` de producción.
- [ ] Recorrer los criterios de aceptación de la sección 10 del PRD uno por uno.
- [ ] `README.md` y `DECISIONES.md` finales.

---

## 6. Riesgos y mitigación

| Riesgo | Impacto | Mitigación |
|--------|---------|------------|
| 8 días hábiles para todo el alcance | Alto | Filament para la administración, prioridad absoluta al flujo toma → barrera → panel. El asistente es lo primero que se recorta (ya va detrás de un flag). |
| Push en iOS (requiere instalar la PWA) | Alto para el criterio de aceptación | Pantalla 5 guiada y prueba en un iPhone real desde el Bloque 3, no recién el último día. |
| Proveedor de LLM / hosting sin confirmar | Medio | Interfaces + `FakeProvider`. El VPS de pruebas se contrata hoy. |
| Contenido clínico real sin entregar | Medio | Todo `[DEMO]` + importador listo para cuando llegue el CSV. |
| Fuga del nombre del paciente vía Livewire | Alto (RGPD) | Solo Alpine/localStorage + test automático. |
| Confirmación regulatoria del asistente (MDR) | Medio | `ASSISTANT_ENABLED=false` por defecto en producción hasta que lo confirme el IDIAP. |

---

## 7. Decisiones que necesito de la clienta (antes del viernes 6/11)

1. Qué significa cada tipo de notificación (por toma / diaria / semanal / quincenal).
2. ¿Una toma vencida sin registro cuenta como "no tomada" en la adherencia? (Propuesta: sí, pero se muestra separada de "no tomada con barrera".)
3. Umbrales del semáforo: ¿confirmamos 90/80?
4. ¿El profesional puede leer las conversaciones del asistente?
5. Mecanismo de recuperación: ¿PIN de 4 dígitos?
6. ¿"No encuentro mi medicamento" crea una entrada pendiente que revisa el médico o el superadmin?
7. ¿2FA para el personal desde el día 1?

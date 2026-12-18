# Plan de arreglos — Adhere (diciembre 2026)

Fuente: `Ediciones_pendientes_Adhere_consolidado.md`, contrastado con el PDF original de Paula, el código, el Excel de barreras OMS y el workflow de n8n (15/12/2026).

**Cómo usarlo:** una fase por vez, en orden. Cada fase termina con sus tests relacionados y queda lista para desplegar. Las marcadas 🔒 necesitan una respuesta o un archivo (ver "Qué falta" al final).

---

## Los dos fallos reportados: causa

**Asistente sin responder (6.2).** Se agotaron los créditos de n8n. El modelo DeepSeek devuelve `402 Your Gateway credits have been depleted` en las ejecuciones revisadas del 11/12 y el 14/12. n8n contesta entonces con un mensaje genérico y marca la ejecución como "success", por eso no se ve como error. No es un fallo de Laravel.

**Barreras que no aparecen en la tabla (2.1).** Las dos vistas leen datos distintos:

| Vista | De dónde lee | Periodo |
|---|---|---|
| Tabla "Barrera detectada" | Solo lo que detecta el asistente (`barreras_detectadas`) | 7/30/90 días |
| "Barreras por dimensión OMS" | Solo los motivos marcados al no tomar una dosis (`toma_barrera`) | 90 días |

Los motivos que marca el paciente nunca llegan a la tabla, y lo que detecta el asistente nunca llega a las dimensiones. Se corrige en la Fase 1.

---

## Fase 0 — Volver a poner en marcha el asistente

- [x] Modelo y embeddings pasados a Google Gemini con credencial propia (17/12/2026). Probado en producción: preguntas sobre el fármaco y sobre barreras.
- [x] Máximo 2 búsquedas por mensaje y tope de 10 pasos: con 6, las preguntas de barreras se quedaban buscando y daban error.
- [ ] **(Brandon)** Cambiar la clave de Gemini (se compartió por chat) y activar la facturación del proyecto antes de usarlo con pacientes reales.
- [ ] Ejecutar "Cargar documentos" en n8n si se reinició: la base vive en memoria y se borra al reiniciar. Para el estudio hay que pasarla a una base persistente.
- [x] Laravel: tratar `"error": true` como fallo (registrarlo y mostrar "Reintentar"). Hoy se guarda como una respuesta normal y no queda aviso.

## Fase 1 — Barreras

- [x] Cargar el catálogo completo del Excel (27 subbarreras con su dimensión) y **desactivar, no borrar**, las 10 actuales: hay registros que las usan.
- [x] Corregir "No estaba en casa": pasa de socioeconómica a **paciente**, también en los registros ya guardados.
- [x] Unir las dos fuentes en la tabla y en las dimensiones, con **el mismo periodo (90 días)** para que los totales coincidan.
- [x] Convertir la dimensión que manda el asistente (texto libre) a una de las cinco de la OMS.
- [x] Reemplazar las sugerencias `[DEMO]` que ve el médico, o no mostrarlas hasta tener el texto validado.
- [x] Test: un motivo marcado por el paciente y una barrera del asistente aparecen en ambas vistas.

Correspondencia propuesta para las opciones nuevas de "No la tomé" 🔒:

| Opción | Subbarrera del Excel | Dimensión |
|---|---|---|
| Me olvidé o se me pasó | 1.6 | Paciente |
| No la tenía a mano | 1.9 | Paciente |
| Me cuesta tomarla | 1.5 | Paciente |
| Me sienta mal o me preocupa | 3.1 (y 2.1) | Tratamiento — **mezcla dos dimensiones, confirmar** |
| No veo necesidad o estoy cansado | 2.3 / 2.4 / 2.5 | Paciente |
| Dudas pauta o enfermedad | 1.1 – 1.4 | Paciente |
| Problema con receta, farmacia o coste | 5.1 / 5.2 | Socioeconómica |
| Otras enfermedades o urgencias | 4.2 | Enfermedad |
| Otra cosa distinta | — | Sin clasificar |

## Fase 2 — Dosis del fármaco

Va antes que la ficha porque el botón "Editar" depende de estos datos. Hoy la concentración está en la biblioteca, una sola por fármaco y vacía en varios: no se puede indicar "Enalapril 20 mg" a un paciente y "Enalapril 5 mg" a otro.

- [x] Añadir a cada tratamiento: **dosis** (p. ej. 20 mg), **forma farmacéutica** y **nombre comercial**.
- [x] Pedir la dosis al crear paciente y tratamiento.
- [x] Vista resumida antes de confirmar: "Enalapril 20 mg 1-0-0 · Amlodipino 10 mg 0-0-1".
- [x] Mostrar la dosis en la ficha clínica y en la app del paciente.

## Fase 3 — Ficha del paciente (panel del profesional)

- [x] Quitar la tabla "Tratamiento" y unificarla en "Detalle de medicación", con un botón **Editar** por fila: pauta, dosis, forma, nombre comercial y activado/desactivado en la app. Se conservan "Añadir medicamento" y "Eliminar".
- [x] Quitar el selector 7/30/90 y el texto "últimos X días" de la columna de barreras.
- [x] Sacar "Tomas extra" de la tabla y mostrar debajo "Sobreuso/dosis extra (x dosis)", solo cuando haya.
- [x] Quitar los dos bloques de textos explicativos.
- [x] "Intervenciones realizadas": quitar el formulario y mostrar solo las de Adhere.
- [x] Ajustar el prompt de n8n para que sean etiquetas breves ("Educación sobre enalapril").
- [x] Fijar "Volver al listado" a la izquierda al desplazarse.
- [x] Quitar las alertas de la barra lateral y detener la tarea `alertas:generar`.

## Fase 4 — Listado, altas y profesionales

- [x] Listado: quitar "Nombre oculto"; el ojo cambia el código por el nombre.
- [x] Listado: columna "Barreras detectadas" (solo el número, con el mismo cálculo de la Fase 1).
- [x] Listado: la casilla "Check paciente" deja de ser clicable. Su contenido nuevo está en la Fase 9.
- [x] Alta de paciente: ofrecer Imprimir y Compartir en el momento. Que sigan visibles en la ficha hasta el primer acceso **ya funciona**.
- [x] Profesionales: campo "Profesión" (Doctor/a, Enfermero/a, Farmacéutico/a). Es un dato aparte del rol, para no tocar los permisos.
- [ ] Correo de bienvenida al médico: **ya existe** (enlace de un solo uso, 72 h), pero está oculto porque no hay correo configurado. 🔒

## Fase 5 — App: registro y tratamiento

Registro:
- [x] Quitar "Tipo de pantalla" (sencilla/completa), también de Ajustes. Se mantiene el tamaño de letra; todos pasan a la vista completa.
- [x] Quitar el aviso "Cada 15 días". Quien lo tenga pasa a semanal.
- [x] Textos: horas orientativas, "Tu médico te ha indicado…" debajo de "Tus medicamentos", "Añade tus medicamentos" solo si el médico no cargó ninguno, y fuera "Pauta indicada por tu profesional".
- [x] Tratamiento indicado por el médico: el paciente **solo cambia la hora**. Hay que bloquearlo también en el servidor, no solo ocultar los campos.
- [x] Suplementos: solo el nombre, en el registro y en Tratamiento.

Pantalla Tratamiento:
- [x] Quitar la pauta del encabezado y añadir al final "Mi pauta": unidades por dosis y cada 24 h / 12 h / 8 h.
- [x] Texto del inventario: "Te avisamos cuando se estén terminando".
- [x] "Modificar alarmas" → "Modificar horario de las tomas", solo con las horas.

## Fase 6 — Registro de tomas y notificaciones

- [x] "No la tomé": una sola opción. "Otro motivo" reemplaza la lista por las cuatro nuevas; "Otra cosa distinta" ofrece "Cuéntaselo al asistente".
- [x] Confirmación nueva: "Anotado. Gracias por contárnoslo…", con "Resolver dudas con el asistente" y "Volver al inicio".
- [x] Registro diario consolidado (aviso diario): lista por mañana/tarde/noche, marcadas por defecto, motivo al desmarcar, vuelta a la lista y "Finalizar el registro". Todo se guarda junto al finalizar.
- [x] Hora del aviso diario: pasa de las 08:00 a las **21:30**, y las tomas que todavía no tocan no vienen marcadas, para no inflar la adherencia. Falta que Paula confirme la hora. 🔒
- [ ] Notificaciones push en producción: cargar las claves VAPID y comprobar que el Scheduler está encendido en Laravel Cloud. Las claves no estaban en las variables que configuramos, así que lo más probable es que hoy no llegue ningún aviso.
- [ ] Aplicar el documento unificado de notificaciones. 🔒

## Fase 7 — Asistente, enfermedad y diseño

- [x] Las dos bienvenidas nuevas (primera vez y siguientes).
- [x] Quitar el texto inferior y bajar la barra en móvil. El aviso de alarma con el 112 **ya existe** y se mantiene; se añade "acude a tu médico".
- [ ] Icono: el robot de Adhere. 🔒
- [x] "Mi enfermedad": un bloque diferenciado por enfermedad, contenidos en desplegables y tarjetas del mismo tamaño.
- [x] Quitar el título superior de cada pestaña (se conserva para lectores de pantalla) y reducir el nombre del fármaco.

## Fase 8 — Aviso legal y privacidad

- [x] Separar Aviso legal y Política de privacidad, ambos editables en administración con versión.
- [x] Obligar a llegar al final del texto para habilitar la casilla, desmarcada por defecto.
- [x] Pedir que acepten la nueva versión a los pacientes ya registrados.
- [ ] Descarga de la Hoja de Información al Participante: el botón está hecho y aparece al poner el enlace en Configuración. Falta el PDF. 🔒
- [x] Plazo de conservación: 60 meses, como dice la política. Es informativo: la app no borra nada sola.
- [ ] Resolver las contradicciones de abajo **antes de registrar pacientes reales**. La política se publicó tal como la envió Paula. 🔒

La política que envió Paula hoy no describe lo que hace la app:

| La política dice | La realidad |
|---|---|
| Datos en el servidor del ICS | Están en Laravel Cloud (Frankfurt) |
| Sin transferencias fuera de la UE | Las preguntas pasan por n8n y por DeepSeek, cuyo tratamiento dentro de la UE no está acreditado |
| Solo acceden el equipo investigador y los sistemas del ICS | También el profesional que sigue al paciente: ve tomas, motivos y barreras |
| — | No menciona a familiares ni cuidadores |

Además, la nueva confirmación deja de avisar que el profesional ve los motivos. Es razonable por el tono, pero entonces tiene que decirlo con claridad la política. **No registrar pacientes reales hasta resolver esto.**

## Fase 9 — Funciones nuevas (necesitan definición) 🔒

- [ ] **Reporte del paciente** ("¿te encuentras bien con esta medicación?"): esa pregunta no existe hoy en la app. Propuesta: una vez por semana y por medicamento, con Bien / Regular / Mal. Alimenta la casilla del listado y la columna "Reporte del paciente".
- [ ] **Compartir con un familiar** (ver o editar): es lo más grande de la lista. Requiere invitaciones, acceso propio, permisos, revocación y aviso en la ficha clínica. El PRD lo dejaba en la **Fase 2, fuera del MVP**: conviene acordar el alcance antes de empezar.
- [x] **"Otras personas con medicación similar: 90 %"**: es un número fijo, no un dato de la app. Mostrarlo como dato real puede engañar al paciente, y en un estudio puede influir en los resultados. Propuesta: citar la fuente, o presentarlo como "Objetivo recomendado" si hay respaldo. → Hecho como cifra fija (opción A, 17/12), editable en Configuración. Falta la fuente.

---

## Qué falta

**De Paula — archivos**
1. Imagen del robot de Adhere (PNG con fondo transparente o SVG).
2. Hoja de Información al Participante (PDF).
3. Documento unificado de notificaciones.
4. Textos en catalán e inglés de los avisos legales.

**De Paula — decisiones**
1. "Me sienta mal o me preocupa": ¿dimensión Tratamiento?
2. ¿A qué hora se envía el aviso diario?
3. Reporte del paciente: ¿cada cuánto y con qué respuestas?
4. ¿De dónde sale el 90 %?
5. Política de privacidad: servidor, proveedor de IA y quién accede.

**De Brandon**
1. Clave nueva y facturación de Gemini (Fase 0).
2. Servicio de correo y dominio remitente (Fase 4).
3. Claves VAPID y Scheduler en Laravel Cloud (Fase 6).
4. Acordar con Paula si "Compartir con un familiar" entra en este alcance.

## Respuestas a las dudas de Paula (sección 5)

- **"Vista sencilla" en barreras:** eran las opciones que veía quien elegía la pantalla sencilla. Al quitar esa pantalla, desaparece.
- **Guías del asistente:** está vacío porque el asistente lee los documentos de la carpeta de Drive. Propuesta: ocultar el apartado.
- **Aviso legal:** sí, ahí se editan los textos; tras la Fase 8, también la política de privacidad.
- **Solicitudes de eliminación:** sí, son los pacientes que piden borrar sus datos desde su perfil.
- **Alta por email:** hecha, a falta de configurar el correo. Propuesta: enviar un enlace para crear la contraseña en vez de la contraseña escrita, que es más seguro.
- **Credenciales del paciente por correo:** la app no guarda su correo ni su nombre, por privacidad. Se entregan impresas o con el botón Compartir.

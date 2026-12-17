Ediciones pendientes --- Adhere
Documento consolidado a partir de Ediciones pendientes.pdf, con los
puntos adicionales comunicados por WhatsApp y la observación de la
captura adjunta.
1. Panel Administrador
- Barreras: Actualizarlas; hay más barreras y algunas están
  asignadas a una dimensión de la OMS incorrecta. Ejemplo: "no estaba
  en casa" figura como socioeconómica, pero corresponde a la dimensión
  del paciente.
2. Panel del Profesional
- Crear profesional (rol): En "profesional sanitario", añadir las
  opciones Doctor, Enfermero y Farmacéutico.
- Crear paciente y tratamiento: Añadir la dosis del fármaco.
- Botón "Volver al listado": Mantener fija a la izquierda del
  informe la flecha/botón para volver al listado, incluso al
  desplazarse hacia abajo.
- Vista resumida del tratamiento: Al guardar el tratamiento,
  mostrar una vista resumida antes de confirmar. Ejemplo: "Enalapril
  20 mg 1-0-0, Amlodipino 10 mg 0-0-1", etc.
- Listado de pacientes creados: El nombre aparece oculto y se
  muestra el texto "nombre oculto". Quitar ese texto; al pulsar el
  icono del ojo, debe sustituirse el número del paciente por su
  nombre.
- Credenciales al crear paciente: Ofrecer directamente la opción
  de imprimir o enviar las credenciales automáticamente. Después, las
  credenciales deben quedar visibles dentro de la ficha del paciente
  hasta que este inicie sesión por primera vez.
- Tabla de tomas extra: Quitar "Tomas extra: 0" de la tabla.
  Mostrarlo debajo y fuera de la tabla como "sobreuso/dosis extra (x
  dosis)".
- Detalle de medicación --- periodo: Quitar de la parte superior
  de la tabla "detalle de medicación" la selección de 7/30/90 días. El
  periodo ya se elige en la evolución de adherencia.
- Pantalla de pacientes activos: Añadir a la tabla una columna de
  "barreras detectadas" que muestre únicamente el número. La
  casilla/check del paciente no debe ser clicable; es solo informativa
  y debe mostrar lo que el paciente haya reportado al preguntarle si
  se encuentra bien en relación con esa medicación.
- Tabla "Detalle de medicación": Añadir la columna "reporte del
  paciente" y quitar "últimos 7 días" del apartado de barreras
  detectadas.
- Quitar textos explicativos:
  - "Pauta: unidades de mañana - tarde - noche (1-0-1). Adherencia:
    este mes; pulsa el porcentaje para ver su evolución. Barrera
    detectada: clasificación automática de lo que el paciente
    comenta al asistente, con el número de veces. No incluye sus
    mensajes. Tomas extra y usos a demanda: últimos 30 días. No
    cuentan para la adherencia".
  - "Del asistente, cuando la misma barrera se detecta 2 o más veces
    en 30 días; del catálogo, según la barrera más frecuente que el
    paciente marca al no tomar una dosis (últimos 90 días)."
- Intervenciones realizadas: Debe ser un resumen muy breve de la
  información que ha proporcionado Adhere; es decir, cómo se han
  resuelto las dudas sobre determinados fármacos (por ejemplo,
  educación sobre enalapril, consejo de hábito para amlodipino, etc.).
  El profesional debe poder saber qué información se le ha dado al
  paciente. No es un apartado para que el profesional sanitario añada
  información.
- Alertas clínicas en barra lateral: Quitar el apartado "alertas
  clínicas" (por el momento no se generan alertas).
- Unificar las tablas "Tratamiento" y "Detalle de medicación" en la
  ficha del paciente: Dentro del paciente, encima de "Adherencia
  global", aparece una tabla llamada "Tratamiento" donde se pueden
  modificar los fármacos, ver la pauta y darlos de alta o no. Esta
  tabla sobra: quitarla y unificar su funcionalidad en la tabla
  inferior "Detalle de medicación". Añadir en cada fila un botón
  "Editar" desde el que se pueda modificar la pauta, la dosis, la
  forma farmacéutica, el nombre comercial y si el medicamento está
  activado o no en la app.
2.1. Incidencia adicional: barreras detectadas que no aparecen en la tabla
- Cuando se detectan barreras, estas no aparecen en la tabla de
  "Barreras detectadas"; únicamente se muestran abajo, en "Barreras
  por dimensión OMS".
- Revisar la integración entre ambas visualizaciones para que las
  barreras detectadas también se reflejen en la tabla correspondiente,
  y que la información sea coherente entre la tabla y el resumen por
  dimensiones.
- En la captura enviada, la columna "Barrera detectada --- Últimos 30
  días" muestra "Ninguna" para Amlodipino, Enalapril y Simvastatina 20
  mg. Sin embargo, el bloque "Barreras por dimensión OMS" muestra:
  - Relacionadas con el paciente: 3
  - Relacionadas con el tratamiento: 1
  - Relacionadas con la enfermedad: 0
  - Relacionadas con el sistema sanitario: 0
  - Socioeconómicas: 1
- Por lo tanto, existe una discrepancia visible: el resumen por
  dimensiones registra barreras, pero la tabla por medicamento indica
  "Ninguna". Comprobar la lógica de clasificación, asociación a cada
  medicamento y visualización.
3. App Paciente
3.1. Perfil y configuración del tratamiento
- Tipo de interfaz: Al crear el perfil, quitar la opción "tipo de
  interfaz (sencilla/completa)".
- Tipo de notificación: Al crear el perfil, quitar la opción "Cada
  15 días".
- Horas de las tomas: Añadir el texto: "Referencia orientativa
  para el aviso; no tiene que ser exacta."
- Texto introductorio del tratamiento: Quitar el texto "Tu médico
  te ha indicado este tratamiento. Revisa que coincida con lo que te
  explicaron. Si algo no coincide, cámbialo: tu médico verá el
  cambio." y, después del apartado "Tus medicamentos", poner:
  Tu médico te ha indicado este tratamiento. Revisa que coincida con
  tus tomas habituales e indica las horas a las que lo tomas.
- Añadir medicamentos: Si el médico ya ha indicado los
  medicamentos, quitar el texto "Añade al menos uno." Si el médico no
  indicó ninguno, mostrar "Añade tus medicamentos".
- Tratamiento indicado por el médico: Si el médico ya cargó el
  tratamiento, el paciente no debe poder modificar su duración ni los
  días; actualmente puede hacerlo. Solo debe poder modificar la hora.
- Texto "Pauta indicada por tu profesional": Quitarlo, ya que
  arriba se indica que es el tratamiento indicado por el médico.
- Suplementos: Debajo de "Añadir medicamento", añadir "¿Tomas
  algún suplemento? Añadir". El paciente solo debe indicar el nombre.
  Añadirlo también en la pantalla de tratamiento.
3.2. Registro de tomas y motivos de no toma
- Al registrar una toma → No tomada: Reemplazar las opciones
  actuales por las siguientes. Solo se podrá seleccionar una:
  1. Me olvidé o se me pasó.
  2. No la tenía a mano (fuera de casa o de viaje).
  3. Me cuesta tomarla (dificultad para tragar/sabor).
  4. Me sienta mal o me preocupa.
  5. No veo necesidad o estoy cansado.
  6. Otro motivo.
- Al seleccionar "Otro motivo": Quitar las opciones anteriores y
  mostrar:
  - Dudas pauta o enfermedad.
  - Problema con receta, farmacia o coste.
  - Otras enfermedades o urgencias.
  - Otra cosa distinta (con opción de "Cuéntaselo al asistente").
- Confirmación después de registrar el motivo de no tomarla:
  Quitar el bloque actual ("Anotado. Tu profesional sanitario podrá
  ver por qué no tomaste Enalapril."), porque da sensación de estar
  muy supervisado. En su lugar, mostrar:
  Anotado
  Gracias por contárnoslo. Si te apetece resolver alguna duda o ver
  ideas para este momento, aquí tienes el asistente.
  
  Botones: "Resolver dudas con el asistente" | "Volver al
  inicio".
- Icono del asistente: Cambiar el icono del asistente en el chat
  por el robot de Adhere.
- Apartado de tratamiento --- pauta: Quitar del enunciado "1-0-1
  (mañana - tarde - noche) · 09:00 · 21:00 · todos los días". Añadir
  al final un apartado nuevo llamado "Mi pauta", donde se indique, por
  ejemplo, si el medicamento es de 1 dosis / 0,5 dosis / 2 dosis y si
  corresponde cada 24 h / 12 h / 8 h.
- Aviso sobre el stock del medicamento: Sustituir "Se descontará
  automáticamente cada vez que registres una toma." por "Te avisamos
  cuando se estén terminando".
- Modificar alarmas: Cambiar el texto por "modificar horario de
  las tomas" y mostrar únicamente esa opción, sin los días ni otra
  información.
- Apartado de enfermedad: Mostrar los consejos de la enfermedad en
  desplegables para evitar que aparezca demasiada información de
  entrada.
3.3. Registro diario consolidado (notificación única al día)
Si se elige recibir una sola notificación al día para registrar las
tomas:
1. Al pulsar "Registrar toma", mostrar un listado con todas las tomas
   del día.
2. Incluir el mensaje: "Horas orientativas: si la tomaste a otra hora
   distinta, cuenta como tomada."
3. Agrupar las tomas en mañana, tarde y noche, con sus horas
   orientativas.
4. Las tomas deben aparecer marcadas por defecto y el paciente debe
   poder desmarcarlas.
5. Al desmarcar una toma, mostrar las mismas seis opciones de motivos
   de no toma indicadas anteriormente.
6. Después de seleccionar una barrera, volver al listado para que el
   paciente pueda seguir desmarcando otras tomas si lo necesita.
7. Al final, añadir el botón "Finalizar el registro".
Al finalizar, mostrar el mismo mensaje de confirmación:
Anotado
Gracias por contárnoslo. Si te apetece resolver alguna duda o ver
ideas para este momento, aquí tienes el asistente.

Botones: "Resolver dudas con el asistente" | "Volver al
inicio".
3.4. Asistente conversacional
- Mensajes de bienvenida --- primera conversación / bienvenida
  completa:
  Hola, soy el asistente con inteligencia artificial de Adhere. Te
  ayudo a resolver dudas con información educativa sobre tu
  medicación y enfermedad, pero no hago diagnósticos, cambio
  tratamientos ni sustituyo a tu profesional sanitario. ¿En qué te
  puedo ayudar hoy?
- Mensajes de bienvenida --- siguientes conversaciones (más breve y
  ágil):
  ¡Hola de nuevo! Recuerda que utilizo inteligencia artificial para
  ayudarte con tus dudas, pero no diagnostico, cambio tratamientos
  ni sustituyo a tu profesional sanitario. ¿En qué te puedo ayudar
  hoy?
- Barra de escritura del asistente (móvil): La barra queda un poco
  elevada porque debajo aparece el texto "asistente automático no
  sustituye a tu médico y llamar al 112". Quitar ese texto inferior,
  ya que la aclaración está incluida en el primer mensaje de
  bienvenida. Si se detecta una señal de alarma (por ejemplo, "dolor
  en el pecho" u otras ya definidas), indicar que acuda a su médico o
  llame al 112.
3.5. Inicio, navegación y diseño
- Gráfico de adherencia: En la pantalla de inicio, añadir el
  gráfico de adherencia de otras personas con medicación similar, con
  el título "Otras personas con medicación similar" y un porcentaje de
  referencia del 90 %.
- Apartado "Mi enfermedad": Revisar la visualización en móvil
  porque no se distingue bien una enfermedad de otra. Los cuadros
  tienen tamaños diferentes y, en la sección "Tratamiento", el nombre
  del fármaco se ve más grande que el nombre de la pestaña.
- Título de pestaña superior: Quitar el nombre de la pestaña de la
  parte superior. Es redundante porque abajo ya se indica en qué
  pestaña está el usuario (Tratamiento, Perfil, Enfermedad, etc.).
- Compartir con un familiar (Perfil): Volver a añadir esta opción
  en el apartado Perfil. Permitir compartir con un familiar y elegir
  si puede únicamente ver la información o también editarla. En el
  informe del paciente, el profesional sanitario debe poder ver la
  indicación "compartido con un cuidador/familiar".
4. Cambio de Aviso legal y Política de privacidad
4.1. Aviso legal --- Plataforma Adhere
Adhere es una herramienta digital de apoyo, educación y acompañamiento
para el seguimiento de la adherencia terapéutica, utilizada en el marco
del estudio Adhere-AP en colaboración entre la Universitat Rovira i
Virgili (URV), el Institut Català de la Salut (ICS) y el Proyecto
Adhere, con aprobación del CEIm IDIAP Jordi Gol.

El asistente conversacional de la aplicación utiliza inteligencia
artificial con fines exclusivamente informativos y de apoyo. Adhere no
presta asistencia sanitaria, no diagnostica, no prescribe ni modifica
tratamientos y no sustituye la consulta médica ni las indicaciones de tu
equipo sanitario. Ante cualquier duda clínica, síntoma o efecto adverso,
consulta con tu profesional sanitario.

Añadir botón/enlace: "Descargar Hoja de Información al
Participante".
4.2. Política de privacidad --- Plataforma Adhere
Requisito de visualización: Bloque con lectura completa obligada y
casilla no marcada por defecto.
1. Responsable del tratamiento y colaboración
El tratamiento de datos del estudio Adhere-AP (aprobado por el CEIm
IDIAP Jordi Gol) se realiza en el marco de la colaboración entre la
Universitat Rovira i Virgili (URV), el Institut Català de la Salut (ICS)
y el Proyecto Adhere (sujeto a la definición institucional definitiva de
corresponsabilidad/encargo; contacto de privacidad:
adhere.appsalud@gmail.com).

El equipo investigador está formado por una alumna de la URV y sus dos
tutores de Medicina Familiar y Comunitaria.
2. Finalidad del tratamiento
Gestionar tu participación en el estudio Adhere-AP, facilitar el
seguimiento de la adherencia terapéutica mediante registros y
recordatorios, para evaluar la usabilidad, utilidad y funcionamiento de
la herramienta conforme al protocolo del estudio.
3. Datos que se tratan y medidas de protección
Identificador del estudio y uso: código alfanumérico de participante
(ID), preferencias de la aplicación e idioma.

Datos de salud: enfermedades o condiciones vinculadas al estudio,
medicación, horarios, registros de tomas y motivos indicados ante tomas
no realizadas o retrasadas. Aunque el equipo investigador conoce la
identidad de los participantes del estudio conforme al protocolo, los
datos de seguimiento se pseudonimizan mediante un código alfanumérico
(ID), de modo que los registros no van asociados directamente a tu
nombre en la plataforma, y el listado de correspondencia se custodia por
separado bajo estricta seguridad por parte de la Investigadora
Principal.
4. Base jurídica
Tu consentimiento explícito (artículos 6.1.a y 9.2.a del RGPD y LOPDGDD
3/2018), otorgado en el marco de tu participación informada en el
estudio Adhere-AP (con la Hoja de Información al Participante disponible
para su descarga y el consentimiento del estudio gestionado previamente
según el protocolo). Puedes retirar tu consentimiento en cualquier
momento sin que ello afecte a tu atención sanitaria habitual ni a la
validez del tratamiento previo a la retirada.
5. Quién accede a los datos y dónde se guardan
Acceden únicamente el equipo investigador autorizado del estudio
Adhere-AP y el equipo de sistemas del Institut Català de la Salut (ICS)
encargado de la supervisión técnica y de seguridad.

La información digital se almacena en un espacio protegido del servidor
de la Gerencia Territorial del Camp de Tarragona (ICS), dentro de la
Unión Europea, con acceso autenticado restrictivo y sin transferencias
internacionales de datos fuera de la Unión Europea.
6. Plazo de conservación
Los datos del estudio se conservarán durante su desarrollo y durante el
periodo de custodia establecido en el protocolo (hasta 5 años), tras el
cual serán eliminados de forma segura o anonimizados de forma
irreversible para fines de investigación y análisis estadístico sin
identificación personal.
7. Tus derechos
Puedes solicitar el acceso, rectificación, supresión, limitación u
oposición al tratamiento, así como la portabilidad cuando proceda,
escribiendo a adhere.appsalud@gmail.com, indicando "Estudio Adhere-AP" y
tu ID de participante.

También tienes derecho a presentar una reclamación ante la Agencia
Española de Protección de Datos (AEPD).

Casilla de consentimiento (desmarcada por defecto):
- [ ] He leído la política de privacidad de Adhere y otorgo mi
  consentimiento explícito para el tratamiento de mis datos conforme a
  lo indicado.
5. Puntos para comentar / aclarar
- Barreras --- "Vista sencilla": No queda claro a qué se refiere.
- Guías del asistente: El apartado está vacío.
- Aviso legal: ¿Aquí irá el aviso legal y la política de
  privacidad para cambiarla o...?
- Solicitudes de eliminación: ¿Se refiere a solicitudes de
  personas que quieren eliminar su cuenta?
- Alta por email: Al dar de alta a un médico desde el panel del
  administrador, enviar automáticamente un correo de bienvenida con
  las credenciales, informar que ya puede entrar y proporcionar una
  contraseña temporal.
6. Actualizaciones y reportes recibidos por WhatsApp
6.1. Documento de notificaciones
- Se informó que había dos documentos separados sobre notificaciones.
- Se eliminó uno de ellos y se incorporó su contenido al otro
  documento, dejando la información consolidada en un único documento.
- Se añadió una breve explicación subrayada en ese documento. Revisar
  esa explicación y confirmar cualquier duda.
6.2. Funcionamiento del asistente --- incidencia reportada
- El 13/12/2026, se reportó que el asistente no funcionaba: al
  hacerle una pregunta, respondía que en ese momento no podía
  contestar.
- El 14/12/2026, se reiteró que no era posible probar el asistente
  porque seguía sin funcionar.
- Pendiente: Investigar y resolver el error para que el asistente
  responda correctamente y pueda probarse.
6.3. Estado de cambios y configuración de notificaciones
- Se solicitó confirmar si se realizaron los cambios del documento y
  si quedaron configuradas las notificaciones.
- Pendiente de confirmar: Estado de implementación de los cambios
  solicitados y configuración de notificaciones.
- Se propuso coordinar una reunión una vez completados los cambios y
  la configuración de notificaciones.
7. Resumen de pendientes prioritarios añadidos
1. Corregir la visualización de barreras detectadas: actualmente
   aparecen en "Barreras por dimensión OMS", pero la tabla por
   medicamento muestra "Ninguna".
2. Revisar y corregir el funcionamiento del asistente conversacional,
   que actualmente informa que no puede responder.
3. Revisar el documento unificado de notificaciones y su explicación
   subrayada.
4. Confirmar el estado de implementación de los cambios solicitados en
   el documento.
5. Confirmar que las notificaciones estén configuradas.
6. Coordinar una reunión cuando los puntos anteriores estén resueltos o
   se tenga un estado claro de avance.
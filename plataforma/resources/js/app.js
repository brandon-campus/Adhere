/**
 * Componentes Alpine de la app del paciente. Alpine viene incluido en Livewire,
 * así que se registran en el evento `alpine:init` (no se importa Alpine aparte).
 */

const leerPrefs = () => {
    try {
        return JSON.parse(localStorage.getItem('adhere.prefs') || '{}');
    } catch {
        return {};
    }
};

const guardarPrefs = (cambios) => {
    try {
        localStorage.setItem('adhere.prefs', JSON.stringify({ ...leerPrefs(), ...cambios }));
    } catch {
        // Sin almacenamiento disponible: la vista previa sigue funcionando en esta página.
    }
};

const normalizar = (texto) => (texto || '').toLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu, '');

let contador = 0;
const nuevoTratamiento = (datos = {}) => ({
    uid: ++contador,
    farmaco_id: datos.farmaco_id ? Number(datos.farmaco_id) : null,
    nombre_libre: datos.nombre_libre || '',
    pendiente: Boolean(datos.nombre_libre),
    q: '',
    cantidad: datos.cantidad ?? 1,
    unidad: datos.unidad || 'comprimido',
    horas: datos.horas?.length ? [...datos.horas] : ['08:00'],
    dias: datos.dias?.length ? datos.dias.map(Number) : [1, 2, 3, 4, 5, 6, 7],
    duracion_valor: datos.duracion_valor ?? '',
    duracion_unidad: datos.duracion_unidad || 'indefinido',
});

/**
 * Estado y acciones del editor de medicamentos (<x-tratamientos.editor>), compartido por
 * el registro del paciente y el tratamiento indicado por el profesional.
 */
const editorTratamientos = ({ farmacos, iniciales, enfermedades, alMenosUno = true }) => ({
    farmacos,
    enfermedades,
    tratamientos: (iniciales.length || !alMenosUno ? iniciales : [{}]).map(nuevoTratamiento),

    nuevo: () => nuevoTratamiento(),

    farmaco(id) {
        return this.farmacos.find((f) => f.id === Number(id));
    },

    /** Fármacos no elegidos aún, primero los de las enfermedades del paciente. */
    buscar(texto) {
        const q = normalizar(texto.trim());
        const elegidos = this.tratamientos.map((t) => t.farmaco_id);
        const relevante = (f) => f.enfermedades.some((e) => this.enfermedades.includes(e));

        return this.farmacos
            .filter((f) => !elegidos.includes(f.id))
            .filter((f) => !q || normalizar(`${f.nombre} ${f.principio}`).includes(q))
            .sort((a, b) => Number(relevante(b)) - Number(relevante(a)));
    },

    elegir(tratamiento, farmaco) {
        tratamiento.farmaco_id = farmaco.id;
        tratamiento.unidad = farmaco.unidades?.[0] || tratamiento.unidad;
        tratamiento.q = '';
    },

    alternarDia(tratamiento, dia) {
        const dias = tratamiento.dias;
        if (dias.includes(dia)) {
            if (dias.length > 1) tratamiento.dias = dias.filter((d) => d !== dia);
        } else {
            tratamiento.dias = [...dias, dia].sort();
        }
    },
});

/**
 * Suscribe este navegador a los avisos push y envía la suscripción al servidor.
 * Requiere permiso concedido; en iPhone, además, la app instalada en la pantalla de inicio.
 */
window.adhereActivarPush = async () => {
    const clave = document.querySelector('meta[name="vapid-public-key"]')?.content;
    if (!clave || !('serviceWorker' in navigator) || !('PushManager' in window) || Notification.permission !== 'granted') {
        return false;
    }

    const base64 = (clave + '='.repeat((4 - (clave.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/');
    const applicationServerKey = Uint8Array.from(atob(base64), (c) => c.charCodeAt(0));

    try {
        const registro = await navigator.serviceWorker.ready;
        const suscripcion =
            (await registro.pushManager.getSubscription()) ||
            (await registro.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey }));

        const respuesta = await fetch('/paciente/push/suscripcion', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            },
            credentials: 'same-origin',
            body: JSON.stringify(suscripcion.toJSON()),
        });

        return respuesta.ok;
    } catch {
        return false;
    }
};

const CLAVE_NOMBRES = 'adhere.clinico.nombres';
const leerNombres = () => {
    try {
        return JSON.parse(localStorage.getItem(CLAVE_NOMBRES) || '{}');
    } catch {
        return {};
    }
};

document.addEventListener('alpine:init', () => {
    /**
     * Panel clínico: filtros de la lista de pacientes. Se filtra en el navegador porque
     * el "nombre local" solo existe aquí (el servidor no lo conoce).
     */
    window.Alpine.data('listadoPacientes', (filas) => ({
        busqueda: '',
        patologia: '',
        estado: '',
        revisando: null,
        visible(codigo) {
            const fila = filas[codigo];
            const q = normalizar(this.busqueda.trim());
            const nombre = leerNombres()[codigo] || '';
            return (!this.estado || fila.estado === this.estado)
                && (!this.patologia || fila.patologias.includes(Number(this.patologia)))
                && (!q || normalizar(`${codigo} ${fila.tratamientos} ${nombre}`).includes(q));
        },
        get hayResultados() {
            return Object.keys(filas).some((codigo) => this.visible(codigo));
        },
    }));

    /**
     * Panel clínico: nombre del paciente anotado por el profesional SOLO en este navegador.
     * El servidor nunca conoce el nombre (PRD §4.1); por defecto se muestra "Nombre oculto".
     */
    window.Alpine.data('nombreLocal', (codigo) => ({
        visible: false,
        editando: false,
        nombre: leerNombres()[codigo] || '',
        alternar() {
            this.visible = !this.visible;
            this.editando = this.visible && !this.nombre;
        },
        guardar() {
            const nombres = leerNombres();
            this.nombre.trim() ? (nombres[codigo] = this.nombre.trim()) : delete nombres[codigo];
            try {
                localStorage.setItem(CLAVE_NOMBRES, JSON.stringify(nombres));
            } catch {
                // Sin almacenamiento: el nombre solo se ve hasta recargar.
            }
            this.editando = false;
        },
    }));

    /**
     * Inicio del paciente: tarjeta "Recordatorios de medicación".
     * Se muestra si los avisos no están activos. "Aceptar" pide el permiso y suscribe el móvil;
     * en iPhone sin la app instalada (no hay avisos en Safari) lleva a las instrucciones de instalación.
     */
    window.Alpine.data('recordatoriosMedicacion', (urlInstalar) => ({
        visible: false,
        bloqueado: false,
        activando: false,
        init() {
            let pospuesto = 0;
            try {
                pospuesto = Number(localStorage.getItem('adhere.recordatorios_pospuesto') || 0);
            } catch {
                // Sin almacenamiento: se muestra siempre que falte el permiso.
            }
            const permiso = 'Notification' in window ? Notification.permission : 'default';
            this.bloqueado = permiso === 'denied';
            this.visible = permiso !== 'granted' && Date.now() - pospuesto > 7 * 24 * 3600 * 1000;
        },
        async aceptar() {
            const instalada = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
            if (!('Notification' in window) || !('PushManager' in window) || (/iPhone|iPad/.test(navigator.userAgent) && !instalada)) {
                window.location = urlInstalar;
                return;
            }
            this.activando = true;
            const permiso = await Notification.requestPermission();
            this.activando = false;
            if (permiso === 'granted') {
                await window.adhereActivarPush();
                this.visible = false;
            } else {
                this.bloqueado = permiso === 'denied';
            }
        },
        ahoraNo() {
            this.visible = false;
            try {
                localStorage.setItem('adhere.recordatorios_pospuesto', String(Date.now()));
            } catch {
                // Sin almacenamiento: volverá a aparecer en la próxima visita.
            }
        },
    }));

    /**
     * Ventana "Nuevo paciente": el código lo propone el servidor; el nombre real se guarda
     * solo en este navegador al confirmar (el campo no tiene `name`, así que nunca se envía).
     */
    window.Alpine.data('nuevoPaciente', ({ urlCodigo, abierto, codigo }) => ({
        abierto,
        codigo,
        nombre: '',
        cargando: false,
        error: false,
        async abrir() {
            this.abierto = true;
            this.nombre = '';
            if (!this.codigo) {
                await this.generar();
            }
        },
        cerrar() {
            this.abierto = false;
        },
        async generar() {
            this.cargando = true;
            this.error = false;
            try {
                const respuesta = await fetch(urlCodigo, { headers: { Accept: 'application/json' } });
                if (!respuesta.ok) {
                    throw new Error(String(respuesta.status));
                }
                this.codigo = (await respuesta.json()).codigo;
            } catch {
                this.error = true;
            }
            this.cargando = false;
        },
        guardarNombre(evento) {
            if (!this.codigo || this.cargando) {
                evento.preventDefault();
                return;
            }
            const nombres = leerNombres();
            if (this.nombre.trim()) {
                nombres[this.codigo] = this.nombre.trim();
                try {
                    localStorage.setItem(CLAVE_NOMBRES, JSON.stringify(nombres));
                } catch {
                    // Sin almacenamiento disponible: el paciente se crea igualmente, sin nombre local.
                }
            }
        },
    }));

    /**
     * Paso 2 del registro: pantalla, letra (con vista previa en vivo), avisos y medicamentos.
     */
    window.Alpine.data('configuracionRegistro', ({ farmacos, iniciales, enfermedades, vista, letra, aviso }) => ({
        ...editorTratamientos({ farmacos, iniciales, enfermedades }),
        vista,
        letra,
        aviso,

        get minLetra() {
            return this.vista === 'simple' ? 18 : 14;
        },

        init() {
            this.aplicarPrefs();
        },

        aplicarPrefs() {
            document.documentElement.style.fontSize = `${this.letra}px`;
            document.documentElement.dataset.vista = this.vista;
            guardarPrefs({ vista: this.vista, letra: this.letra });
        },

        elegirVista(valor) {
            this.vista = valor;
            if (valor === 'simple' && this.letra < 20) this.letra = 20;
            if (valor === 'completa' && this.letra === 20) this.letra = 16;
            this.aplicarPrefs();
        },

        cambiarLetra(delta) {
            this.letra = Math.min(26, Math.max(this.minLetra, this.letra + delta));
            this.aplicarPrefs();
        },
    }));

    /**
     * Panel clínico: tratamiento que el profesional indica a un paciente pendiente de registro.
     * Puede quedar vacío (lo cargará el paciente).
     */
    window.Alpine.data('tratamientoIndicado', ({ farmacos, iniciales, enfermedades }) => ({
        ...editorTratamientos({ farmacos, iniciales, enfermedades, alMenosUno: false }),

        alternarEnfermedad(id) {
            this.enfermedades = this.enfermedades.includes(id) ? this.enfermedades.filter((e) => e !== id) : [...this.enfermedades, id];
        },
    }));

    /**
     * App del paciente: chat con el asistente. Si algo falla, lo que el paciente escribió
     * vuelve al campo de texto y puede reintentar (el servidor no guarda preguntas sin respuesta).
     */
    window.Alpine.data('chatAsistente', ({ url, conversacionId, mensajes, maximo, segundosEspera, textos }) => ({
        conversacionId,
        mensajes,
        maximo,
        anteriores: false,
        texto: '',
        enviando: false,
        error: null,
        puedeReintentar: false,
        pendiente: null,
        anuncio: '',

        init() {
            this.$nextTick(() => this.bajar(false));
        },

        /**
         * Formato básico de las respuestas (negritas, listas y párrafos). Se escapa todo el HTML
         * antes de dar formato, así que el texto del agente nunca puede inyectar marcado.
         */
        formatear(contenido) {
            const escapar = (t) => t.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
            const enLinea = (t) => escapar(t).replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>').replace(/__(.+?)__/g, '<strong>$1</strong>');
            const bloques = [];
            let lista = null;
            const cerrarLista = () => {
                if (lista) {
                    bloques.push(`<${lista.tipo}>${lista.items.map((i) => `<li>${i}</li>`).join('')}</${lista.tipo}>`);
                    lista = null;
                }
            };

            for (const linea of String(contenido || '').trim().split(/\r?\n/)) {
                const limpia = linea.trim();
                const vineta = limpia.match(/^[-*•]\s+(.*)$/);
                const numero = limpia.match(/^\d+[.)]\s+(.*)$/);
                if (vineta || numero) {
                    const tipo = vineta ? 'ul' : 'ol';
                    if (lista?.tipo !== tipo) {
                        cerrarLista();
                        lista = { tipo, items: [] };
                    }
                    lista.items.push(enLinea((vineta || numero)[1]));
                } else if (limpia === '') {
                    cerrarLista();
                } else {
                    cerrarLista();
                    const titulo = limpia.match(/^#{1,6}\s+(.*)$/);
                    bloques.push(titulo ? `<p><strong>${enLinea(titulo[1])}</strong></p>` : `<p>${enLinea(limpia)}</p>`);
                }
            }
            cerrarLista();

            return bloques.join('');
        },

        /**
         * El campo de texto crece con lo escrito hasta un máximo (luego desplaza por dentro).
         */
        ajustarAltura() {
            const campo = this.$refs.campo;
            if (!campo) {
                return;
            }
            campo.style.height = 'auto';
            campo.style.height = `${campo.scrollHeight}px`;
        },

        teclaIntro(evento) {
            // En escritorio, Intro envía y Mayús+Intro hace salto de línea; en pantallas táctiles, Intro es salto de línea.
            if (evento.shiftKey || evento.isComposing || !window.matchMedia('(pointer: fine)').matches) {
                return;
            }
            evento.preventDefault();
            this.enviar(this.texto);
        },

        async enviar(contenido) {
            const pregunta = (contenido || '').trim();
            if (!pregunta || this.enviando) {
                return;
            }

            this.enviando = true;
            this.error = null;
            this.puedeReintentar = false;
            this.pendiente = pregunta;
            this.anuncio = '';
            // El campo se vacía al enviar, como en cualquier chat; si algo falla, el texto vuelve.
            this.texto = '';
            this.$nextTick(() => this.ajustarAltura());
            // Se compara por id: Alpine envuelve los objetos en proxies y la comparación por referencia falla.
            const idProvisional = `pendiente-${Date.now()}`;
            this.mensajes.push({ id: idProvisional, rol: 'paciente', contenido: pregunta, fuentes: [], alarma: false, pendiente: true, nuevo: true });
            this.$nextTick(() => this.bajar());

            const control = new AbortController();
            const espera = setTimeout(() => control.abort(), segundosEspera * 1000);

            try {
                const respuesta = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({ texto: pregunta, conversacion_id: this.conversacionId }),
                    signal: control.signal,
                });

                if (!respuesta.ok) {
                    throw respuesta;
                }

                const datos = await respuesta.json();
                this.conversacionId = datos.conversacion_id;
                const [preguntaGuardada, ...respuestas] = datos.mensajes;
                // La pregunta guardada reemplaza a la provisional sin volver a animarse; la respuesta entra animada.
                this.mensajes = [
                    ...this.mensajes.filter((m) => m.id !== idProvisional),
                    { ...preguntaGuardada, nuevo: false },
                    ...respuestas.map((m) => ({ ...m, nuevo: true })),
                ];
                this.pendiente = null;

                const ultimo = datos.mensajes[datos.mensajes.length - 1];
                this.anuncio = `${ultimo.alarma ? textos.alarma : textos.respuesta} ${ultimo.contenido}`;
            } catch (fallo) {
                this.mensajes = this.mensajes.filter((m) => m.id !== idProvisional);
                // Lo escrito (o el chip tocado) no se pierde.
                this.texto = pregunta;
                this.$nextTick(() => this.ajustarAltura());
                const estado = fallo instanceof Response ? fallo.status : 0;
                this.puedeReintentar = estado !== 419;
                this.error = estado === 419 ? textos.sesion : estado === 429 ? textos.limite : textos.error;
            } finally {
                clearTimeout(espera);
                this.enviando = false;
                this.$nextTick(() => this.bajar());
            }
        },

        reintentar() {
            this.enviar(this.texto || this.pendiente);
        },

        /**
         * Lleva el último mensaje al principio de la pantalla (las respuestas largas se leen desde el inicio).
         */
        bajar(suave = true) {
            const todos = this.$root.querySelectorAll('[data-mensaje]');
            const ultimo = todos[todos.length - 1];
            if (!ultimo) {
                return;
            }
            const reducir = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            ultimo.scrollIntoView({ block: 'start', behavior: suave && !reducir ? 'smooth' : 'auto' });
        },
    }));
});

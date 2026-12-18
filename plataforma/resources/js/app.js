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
const MOMENTOS = ['manana', 'tarde', 'noche'];
const FORMA_POR_UNIDAD = { comprimido: 'comprimido', capsula: 'capsula', ml: 'solucion_oral', gota: 'gotas', sobre: 'sobre' };
const HORAS_MOMENTOS = { manana: '09:00', tarde: '15:00', noche: '21:00' };

/** Unidades por momento con las tres claves; null si no hay ninguna dosis. */
const leerMomentos = (momentos) => {
    if (!momentos) return null;
    const valores = Object.fromEntries(MOMENTOS.map((m) => {
        const v = momentos[m];
        return [m, Number(typeof v === 'object' && v !== null ? v.cantidad : v) || 0];
    }));
    return Object.values(valores).some((v) => v > 0) ? valores : null;
};

/**
 * Un medicamento del editor. Con `porMomentos` (profesional) se indica la pauta Mañana · Tarde · Noche;
 * en el registro del paciente, un medicamento con `momentos` viene indicado por el profesional:
 * el paciente ve la pauta y elige la hora de cada momento.
 */
const nuevoTratamiento = (datos = {}, { porMomentos = false } = {}) => {
    const momentos = leerMomentos(datos.momentos);
    // A demanda (sin pauta fija): llega como true, 1 o "1" (old input).
    const aDemanda = [true, 1, '1', 'true'].includes(datos.a_demanda);

    return {
        uid: ++contador,
        // Medicamento en curso (edición del profesional): no se cambia el fármaco y quitarlo lo suspende.
        tratamiento_id: datos.tratamiento_id ? Number(datos.tratamiento_id) : null,
        nombre: datos.nombre || '',
        // Dosis del fármaco (20 mg), forma farmacéutica y marca: las indica el profesional.
        concentracion: datos.concentracion || '',
        forma_farmaceutica: datos.forma_farmaceutica || '',
        nombre_comercial: datos.nombre_comercial || '',
        farmaco_id: datos.farmaco_id ? Number(datos.farmaco_id) : null,
        nombre_libre: datos.nombre_libre || '',
        pendiente: Boolean(datos.nombre_libre),
        q: '',
        cantidad: datos.cantidad ?? 1,
        unidad: datos.unidad || 'comprimido',
        horas: datos.horas?.length ? [...datos.horas] : ['08:00'],
        momentos: porMomentos
            // Profesional: casillas de texto con coma decimal ("0,5").
            ? Object.fromEntries(Object.entries(momentos ?? { manana: 1, tarde: 0, noche: 0 }).map(([m, v]) => [m, String(v).replace('.', ',')]))
            : momentos,
        a_demanda: aDemanda,
        indicado: (Boolean(momentos) || aDemanda) && !porMomentos,
        horas_momentos: { ...HORAS_MOMENTOS, ...(datos.horas_momentos || {}) },
        dias: datos.dias?.length ? datos.dias.map(Number) : [1, 2, 3, 4, 5, 6, 7],
        duracion_valor: datos.duracion_valor ?? '',
        duracion_unidad: datos.duracion_unidad || 'indefinido',
    };
};

/** Unidades de un momento; el profesional puede escribir "0,5" o "0.5". */
const unidades = (valor) => Number(String(valor ?? '').replace(',', '.')) || 0;

/** "1-0-0,5" */
const pautaCorta = (momentos) => MOMENTOS.map((m) => String(unidades(momentos?.[m])).replace('.', ',')).join('-');

/**
 * Escritura de corrido de la pauta del profesional ("1-0-0"): al escribir un número entero el foco
 * pasa solo al momento siguiente; si lo siguiente es una coma o un punto, vuelve al anterior para
 * completar la fracción ("0,5") y salta al terminarla. "-", "/" o espacio también pasan al siguiente,
 * Retroceso en una casilla vacía vuelve a la anterior y al entrar en una casilla se selecciona su contenido.
 */
const tecladoPauta = () => ({
    // Salto automático aún sin tocar: { desde, hacia } (campos). Se anula en cuanto el foco cambia por otra vía.
    saltoPauta: null,
    sinSeleccionar: false,
    recienEnfocado: false,

    campoPauta(t, momento) {
        return momento ? document.getElementById(`mom-${momento}-${t.uid}`) : null;
    },

    irAPauta(campo, { seleccionar = true } = {}) {
        if (!campo) return;
        this.sinSeleccionar = !seleccionar;
        campo.focus();
        this.sinSeleccionar = false;
        if (!seleccionar) campo.setSelectionRange(campo.value.length, campo.value.length);
    },

    escribirPauta(campo, t, momento, valor) {
        campo.value = valor;
        t.momentos[momento] = valor;
        campo.setSelectionRange(valor.length, valor.length);
    },

    entrarPauta(evento) {
        this.saltoPauta = null;
        if (this.sinSeleccionar) return;
        evento.target.select();
        // Al entrar con el ratón, soltar el botón no debe quitar la selección.
        this.recienEnfocado = true;
        setTimeout(() => (this.recienEnfocado = false), 300);
    },

    soltarPauta(evento) {
        if (this.recienEnfocado) evento.preventDefault();
        this.recienEnfocado = false;
    },

    teclaPauta(evento, t, momento) {
        if (evento.ctrlKey || evento.metaKey || evento.altKey || evento.isComposing) return;

        const campo = evento.target;
        const indice = MOMENTOS.indexOf(momento);
        const anterior = this.campoPauta(t, MOMENTOS[indice - 1]);
        const siguiente = this.campoPauta(t, MOMENTOS[indice + 1]);
        const saltoSinTocar = this.saltoPauta?.hacia === campo ? this.saltoPauta : null;
        this.saltoPauta = null;
        const { key } = evento;

        if (key === 'Backspace') {
            if (campo.value === '' && anterior) {
                evento.preventDefault();
                this.irAPauta(anterior);
            }
            return;
        }

        // Teclas de navegación y edición (Tab, flechas, Supr…): comportamiento normal.
        if (key.length !== 1) return;
        evento.preventDefault();

        const valor = campo.value;
        const conTecla = (texto) => valor.slice(0, campo.selectionStart) + texto + valor.slice(campo.selectionEnd);

        if (/^\d$/.test(key)) {
            const nuevo = conTecla(key);
            if (!/^(0|[1-9]\d?)([.,]\d?)?$/.test(nuevo)) return;
            this.escribirPauta(campo, t, momento, nuevo);
            // Entero escrito, o fracción completada: al momento siguiente.
            if (siguiente) {
                this.irAPauta(siguiente);
                this.saltoPauta = { desde: campo, hacia: siguiente };
            }
            return;
        }

        if (key === ',' || key === '.') {
            // Coma justo después de un salto automático: la fracción era del momento anterior.
            if (saltoSinTocar && !/[.,]/.test(saltoSinTocar.desde.value)) {
                this.irAPauta(saltoSinTocar.desde, { seleccionar: false });
                this.escribirPauta(saltoSinTocar.desde, t, MOMENTOS[indice - 1], `${saltoSinTocar.desde.value},`);
                return;
            }
            const nuevo = conTecla(',');
            if (/^\d{0,2},\d?$/.test(nuevo)) this.escribirPauta(campo, t, momento, nuevo.startsWith(',') ? `0${nuevo}` : nuevo);
            return;
        }

        // Separadores de "1-0-0": tras un salto automático ya se está en la casilla siguiente.
        if ((key === '-' || key === '/' || key === ' ') && !saltoSinTocar) {
            this.irAPauta(siguiente);
        }
    },
});

/**
 * Estado y acciones del editor de medicamentos (<x-tratamientos.editor>), compartido por
 * el registro del paciente y el tratamiento indicado por el profesional.
 */
const editorTratamientos = ({ farmacos, iniciales, enfermedades, alMenosUno = true, porMomentos = false }) => ({
    farmacos,
    enfermedades,
    momentosDelDia: MOMENTOS,
    tratamientos: (iniciales.length || !alMenosUno ? iniciales : [{}]).map((datos) => nuevoTratamiento(datos, { porMomentos })),

    nuevo: () => nuevoTratamiento({}, { porMomentos }),

    pautaCorta,

    /** Valor que se envía al servidor: con punto decimal aunque se escriba con coma. */
    unidadesEnvio: (valor) => String(valor ?? '').replace(',', '.'),

    ...(porMomentos ? tecladoPauta() : {}),

    /** Momentos con unidades (los que necesitan hora). */
    momentosConDosis(tratamiento) {
        return MOMENTOS.filter((m) => unidades(tratamiento.momentos?.[m]) > 0);
    },

    /** Unidades de un momento como número (0 si no toma). */
    unidadesDe(tratamiento, momento) {
        return unidades(tratamiento.momentos?.[momento]);
    },

    /** "Enalapril 20 mg" */
    nombreConDosis(tratamiento) {
        return `${this.farmaco(tratamiento.farmaco_id)?.nombre || tratamiento.nombre} ${tratamiento.concentracion}`.trim();
    },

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
        // El profesional escribe la dosis: no se propone la de la biblioteca, para que no quede una sin revisar.
        tratamiento.concentracion = porMomentos ? '' : farmaco.concentracion || '';
        tratamiento.forma_farmaceutica = FORMA_POR_UNIDAD[tratamiento.unidad] || '';
        tratamiento.nombre_comercial = '';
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

        const respuesta = await fetch(document.querySelector('meta[name="push-suscripcion-url"]')?.content, {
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
     * El servidor nunca conoce el nombre (PRD §4.1). Si está anotado se muestra; el ojo lo oculta y deja solo el código.
     */
    window.Alpine.data('nombreLocal', (codigo) => ({
        visible: Boolean(leerNombres()[codigo]),
        editando: false,
        nombre: leerNombres()[codigo] || '',
        get mostrarNombre() {
            return this.visible && !this.editando && this.nombre.trim() !== '';
        },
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
            this.visible = this.nombre.trim() !== '';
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
    /**
     * Panel clínico: entregar el código de registro de un paciente. "Copiar" copia el mensaje para pegarlo en WhatsApp
     * o en un correo; "Compartir" abre el menú de compartir del sistema (Web Share API) si el navegador lo tiene.
     */
    window.Alpine.data('compartirRegistro', ({ titulo, texto }) => ({
        titulo,
        texto,
        copiado: false,
        error: false,
        puedeCompartir: typeof navigator.share === 'function',

        async compartir() {
            try {
                await navigator.share({ title: this.titulo, text: this.texto });
            } catch (e) {
                if (e?.name !== 'AbortError') await this.copiar();
            }
        },

        async copiar() {
            this.copiado = false;
            this.error = false;

            try {
                await navigator.clipboard.writeText(this.texto);
                this.copiado = true;
                setTimeout(() => (this.copiado = false), 5000);
            } catch {
                this.error = true;
            }
        },
    }));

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
     * Paso 2 del registro: letra (con vista previa en vivo), avisos, medicamentos y suplementos.
     */
    window.Alpine.data('configuracionRegistro', ({ farmacos, iniciales, enfermedades, letra, aviso, suplementos }) => ({
        ...editorTratamientos({ farmacos, iniciales, enfermedades }),
        letra,
        aviso,
        suplementos: suplementos.map((nombre) => ({ uid: ++contador, nombre })),

        init() {
            this.aplicarPrefs();
        },

        aplicarPrefs() {
            document.documentElement.style.fontSize = `${this.letra}px`;
            guardarPrefs({ letra: this.letra });
        },

        cambiarLetra(delta) {
            this.letra = Math.min(26, Math.max(14, this.letra + delta));
            this.aplicarPrefs();
        },

        anadirSuplemento() {
            const suplemento = { uid: ++contador, nombre: '' };
            this.suplementos.push(suplemento);
            this.$nextTick(() => document.getElementById(`suplemento-${suplemento.uid}`)?.focus());
        },
    }));

    /**
     * Panel clínico: tratamiento que el profesional indica a un paciente pendiente de registro.
     * Puede quedar vacío (lo cargará el paciente).
     */
    window.Alpine.data('tratamientoIndicado', ({ farmacos, iniciales, enfermedades }) => ({
        ...editorTratamientos({ farmacos, iniciales, enfermedades, alMenosUno: false, porMomentos: true }),

        enCurso: iniciales.filter((t) => t.tratamiento_id).map((t) => ({ id: Number(t.tratamiento_id), nombre: t.nombre })),

        /** Medicamentos en curso que se han quitado del formulario: al guardar se suspenden. */
        suspendidos() {
            const quedan = this.tratamientos.map((t) => t.tratamiento_id).filter(Boolean);
            return this.enCurso.filter((t) => !quedan.includes(t.id)).map((t) => t.nombre);
        },

        /** Vista resumida antes de guardar. */
        revisando: false,

        /** Faltan datos que el servidor exige: se envía tal cual para que muestre el error. */
        incompleto() {
            return this.tratamientos.some((t) => (!t.tratamiento_id && (!t.farmaco_id || !t.concentracion.trim()))
                || (!t.a_demanda && !this.momentosConDosis(t).length));
        },

        /** El primer envío muestra el resumen; el segundo, desde el resumen, guarda. */
        revisar(evento) {
            if (this.revisando || this.incompleto() || (!this.tratamientos.length && !this.suspendidos().length)) return;
            evento.preventDefault();
            this.revisando = true;
            this.$nextTick(() => {
                this.$refs.resumen.scrollIntoView({ block: 'center' });
                this.$refs.resumen.focus({ preventScroll: true });
            });
        },

        alternarEnfermedad(id) {
            this.enfermedades = this.enfermedades.includes(id) ? this.enfermedades.filter((e) => e !== id) : [...this.enfermedades, id];
        },
    }));

    /**
     * App del paciente: chat con el asistente. Si algo falla, lo que el paciente escribió
     * vuelve al campo de texto y puede reintentar (el servidor no guarda preguntas sin respuesta).
     */
    window.Alpine.data('chatAsistente', ({ url, urlAnteriores, mensajes, hayMas, maximo, segundosEspera, textos }) => ({
        mensajes,
        hayMas,
        maximo,
        cargandoAnteriores: false,
        errorAnteriores: null,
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
         * "Ver mensajes anteriores": pide los 30 anteriores al más antiguo que se ve y los pone arriba
         * sin mover lo que el paciente está leyendo.
         */
        async cargarAnteriores() {
            const primero = this.mensajes.find((m) => Number.isInteger(m.id));
            if (!primero || this.cargandoAnteriores) {
                return;
            }

            this.cargandoAnteriores = true;
            this.errorAnteriores = null;

            try {
                const respuesta = await fetch(`${urlAnteriores}?antes=${primero.id}`, { headers: { Accept: 'application/json' } });
                if (!respuesta.ok) {
                    throw respuesta;
                }
                const datos = await respuesta.json();
                const desdeElFinal = document.documentElement.scrollHeight - window.scrollY;
                this.mensajes = [...datos.mensajes.map((m) => ({ ...m, nuevo: false })), ...this.mensajes];
                this.hayMas = datos.hay_mas;
                this.$nextTick(() => window.scrollTo({ top: document.documentElement.scrollHeight - desdeElFinal }));
            } catch {
                this.errorAnteriores = textos.anteriores;
            } finally {
                this.cargandoAnteriores = false;
            }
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
                    body: JSON.stringify({ texto: pregunta }),
                    signal: control.signal,
                });

                if (!respuesta.ok) {
                    throw respuesta;
                }

                const datos = await respuesta.json();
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

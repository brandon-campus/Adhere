# Adhere — Prototipo navegable (frontend)

Prototipo de la interfaz construido con las mismas piezas que usará la app Laravel (Tailwind CSS + Alpine.js), para validar el flujo pantalla por pantalla antes de conectar el backend.

## Cómo correrlo

```bash
cd frontend
npm install
npm run dev      # http://localhost:5173
```

Desde el móvil (misma red Wi-Fi): `http://<IP-del-PC>:5173`. La instalación como app y los avisos reales requieren HTTPS, que llega con el entorno de pruebas.

En `http://localhost:5173/` hay un índice con todas las pantallas y dos atajos: empezar como paciente nuevo o entrar con un paciente de ejemplo.

## Tamaños de pantalla

| Tamaño | Ancho | Navegación | Diseño |
|--------|-------|------------|--------|
| Móvil | < 768 px | Barra inferior | Una columna (diseño principal) |
| Tablet | 768–1023 px | Barra inferior | Una columna más ancha; hojas como ventanas centradas |
| Escritorio | ≥ 1024 px | Barra lateral fija | Dos columnas en Inicio, Tratamiento, Perfil y gráfico |

Las pantallas sin navegación (onboarding, barreras) se muestran como tarjeta centrada desde tablet.
La versión de escritorio de la app del paciente es un cambio respecto al PRD (§2 y §6), pedido el 3/11/2026.

## Estructura

```
src/style.css   Tokens de diseño (colores, tipografía, componentes) — única fuente de estilos
src/data.js     Datos [DEMO]: fármacos, barreras, enfermedades, códigos, aviso legal, configuración
src/app.js      Estado local, tomas, adherencia, duplicados, iconos y barra de navegación
paciente/*.html Una pantalla por archivo → cada una pasará a una vista Blade
src/clinico.js  Panel clínico: pacientes [DEMO], adherencia, semáforo, barreras, sugerencias, alertas, CSV
clinico/*.html  Login, pacientes activos, ficha del paciente y alertas (solo escritorio, ≥ 1024 px)
```

## Panel clínico

- Entrada: `/clinico/login.html` (cualquier correo y contraseña en el prototipo).
- 8 pacientes [DEMO] con hasta 6 meses de historial generado. Las notas, intervenciones, altas, alertas revisadas y códigos regenerados se guardan en el navegador (`adhere.clinico`); se borran desde el índice.
- Semáforo según el PRD: Buena ≥ 90 %, Mejorable 80–89 %, Crítica < 80 %, sobre los últimos 30 días (configurable en `src/clinico.js`). Cada nivel lleva color, icono y texto para que se distinga sin depender del color.
- Las columnas de la lista se definen en un único array (`columnas` en `clinico/pacientes.html`).

## Cómo pasa a Laravel

- Cada `paciente/*.html` → `resources/views/paciente/*.blade.php`. El `<head>` repetido → layout Blade; `<nav-paciente>` → componente `<x-nav-paciente>`.
- Los comentarios `SERVIDOR:` marcan lo que se reemplaza por llamadas al backend; `DISPOSITIVO:` lo que se queda en el navegador (el nombre del paciente).
- Los textos están en castellano dentro del HTML. Al portar se envuelven en `__('…')` y se usan como claves en `lang/ca.json` y `lang/en.json`.
- El historial de tomas que se genera al terminar el registro es [DEMO], solo para que haya datos en Inicio y en el gráfico.
- `lucide` se importa completo (bundle de ~580 kB). En Laravel se importarán solo los iconos usados.

# Adhere — Plataforma (Laravel)

Plataforma de apoyo a la adherencia terapéutica: app del paciente (PWA), panel clínico y administración.
Ver el PRD en `../Docs/adhere-prd-antigravity.md` y las decisiones técnicas en [DECISIONES.md](DECISIONES.md).

## Stack

| Pieza | Versión |
|-------|---------|
| PHP | 8.4 |
| Laravel | 13 |
| MySQL | 8.4 (LTS) |
| Livewire / Alpine | 4 |
| Filament (administración) | 5 |
| Tailwind CSS | 4 |
| Tests | Pest 5 |

## Puesta en marcha (desarrollo local, Windows)

1. **PHP 8.4 y Composer**
   ```powershell
   winget install --id PHP.PHP.8.4 --scope user
   ```
   Composer: instalador oficial de getcomposer.org. Extensiones necesarias en `php.ini`: `curl, fileinfo, gd, intl, mbstring, openssl, pdo_mysql, sodium, zip, bcmath`.

2. **MySQL 8.4 en Docker**
   ```bash
   docker run -d --name adhere-mysql --restart unless-stopped -p 127.0.0.1:3306:3306 \
     -e MYSQL_ROOT_PASSWORD=root_local -e MYSQL_DATABASE=adhere \
     -e MYSQL_USER=adhere -e MYSQL_PASSWORD=adhere_local \
     -v adhere-mysql-data:/var/lib/mysql mysql:8.4 \
     --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci
   # Base de datos para los tests
   docker exec adhere-mysql mysql -uroot -proot_local -e "CREATE DATABASE adhere_testing; GRANT ALL ON adhere_testing.* TO 'adhere'@'%';"
   ```

3. **Aplicación**
   ```bash
   composer install
   cp .env.example .env        # ajustar DB_PASSWORD=adhere_local
   php artisan key:generate
   php artisan migrate --seed  # datos [DEMO]
   npm install && npm run build
   php artisan serve
   ```

4. **Avisos push:** generar las claves VAPID una vez (quedan en `.env`). En Windows, PHP necesita la configuración de OpenSSL:
   ```powershell
   $env:OPENSSL_CONF = "<carpeta de PHP>\extras\ssl\openssl.cnf"
   php artisan webpush:vapid
   ```
   Los avisos solo llegan por HTTPS (o `localhost`), y en iPhone solo con la app instalada en la pantalla de inicio.

5. **Tareas programadas** (generar tomas, cerrar las vencidas, enviar avisos). En desarrollo:
   ```bash
   php artisan schedule:work
   ```

## Instalación limpia y primer acceso

- `php artisan migrate --seed` carga solo los catálogos (fármacos, barreras, enfermedades, contenidos y aviso legal) y no crea usuarios.
- El primer superadministrador se crea con `php artisan adhere:crear-superadmin correo@ejemplo.com`. La contraseña se muestra una sola vez y se cambia en `/clinico/cambiar-password`.
- Los centros y los profesionales se dan de alta desde `/admin`.

## Accesos de demostración (solo desarrollo)

No se cargan por defecto. Para crearlos: `php artisan db:seed --class=PacientesDemoSeeder`. Todos los datos son ficticios (`[DEMO]`). Contraseña de los tres usuarios: `Adhere-demo-2026`.

| Usuario | Rol | Entra en |
|---------|-----|----------|
| `admin@adhere.demo` | Superadministrador | `/admin` (Filament) |
| `medico@adhere.demo` | Médica, 6 pacientes | `/clinico/login` |
| `medico2@adhere.demo` | Médico, 2 pacientes | `/clinico/login` |

**App del paciente** (`/paciente`, pensada para móvil):

| Código | Para probar |
|--------|-------------|
| `PAC-TGN-009` | Registro completo, con enfermedad y medicación precargadas por la médica |
| `PAC-TGN-010` | Registro completo, sin precarga |
| `PAC-TGN-001` a `PAC-TGN-008` | "Iniciar sesión" con PIN `1234`: pacientes con 60 días de historial |

Al terminar un registro, el código queda vinculado. Para volver a probarlo: `php artisan migrate:fresh --seed && php artisan db:seed --class=PacientesDemoSeeder`.

## Tests

```bash
php artisan test --compact
```

Usan la base `adhere_testing` en MySQL (mismo motor que producción).

## Comandos propios

| Comando | Qué hace | Programación |
|---------|----------|--------------|
| `tomas:materializar` | Genera las tomas de los próximos 7 días a partir de las pautas vigentes | Cada hora |
| `tomas:cerrar-vencidas` | Marca como "sin registro" las tomas pendientes vencidas hace más de N horas | Cada 15 min |
| `avisos:tomas` | Aviso push de cada toma a los pacientes con aviso "en cada toma" | Cada minuto |
| `avisos:resumen {diaria\|semanal\|quincenal}` | Recordatorio resumen | 08:00 (diaria cada día; semanal y quincenal los lunes) |

## Estructura relevante

```
app/Enums/               Roles, estados de toma, dimensiones OMS, niveles del semáforo…
app/Models/              Modelo de datos (PRD §7)
app/Services/            Ajustes, AdherenciaService, MaterializadorDeTomas, ResumenClinico
app/Policies/            PacientePolicy (aislamiento por centro y médico)
app/Http/Controllers/Clinico/   Panel clínico
config/adhere.php        Valores por defecto de la configuración editable
lang/{es,ca,en}          Textos de interfaz (castellano = claves; catalán = borrador)
database/seeders/        Datos [DEMO]
```

El prototipo navegable de la interfaz está en `../frontend` y es la referencia visual para las vistas.

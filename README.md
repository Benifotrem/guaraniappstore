# guaraniappstore.com

Sitio corporativo de **GUARANI APP STORE E.A.S. UNIPERSONAL** (RUC 80148826-5). Hace tres cosas:

1. Presenta la empresa y sus marcas: **Dígamelo** (digamelo.pro), **ViruSyry** (virusyry.pro) y **AutoDiagnosis** (autodiagnosis.pro). Poivy Network está en `includes/brands.php`, desactivada hasta que se constituya.
2. Es el **centro de bajas común** a todas las marcas: enlace de baja, baja de un clic (RFC 8058), buzón `baja@` y una API para el worker de campañas.
3. Publica los textos legales: aviso legal, política de privacidad y política de comunicaciones.

Incluye además un **panel `/admin`** con 2FA obligatorio.

PHP 8.1+ sin Composer, MySQL/MariaDB y hosting compartido de Hostinger. Las reglas de contenido, idioma y código del proyecto están en [`CLAUDE.md`](CLAUDE.md).

---

## Índice

1. [Estructura](#1-estructura)
2. [Requisitos](#2-requisitos)
3. [Instalación y despliegue en Hostinger](#3-instalación-y-despliegue-en-hostinger)
4. [Configuración (`config.php`)](#4-configuración-configphp)
5. [Migración de la base de datos](#5-migración-de-la-base-de-datos)
6. [Administradores del panel](#6-administradores-del-panel)
7. [Tareas programadas (cron)](#7-tareas-programadas-cron)
8. [Correo: envío por Hostinger y buzón de bajas en Google Workspace](#8-correo-envío-por-hostinger-y-buzón-de-bajas-en-google-workspace)
9. [Centro de bajas](#9-centro-de-bajas)
10. [API para el worker de campañas](#10-api-para-el-worker-de-campañas)
11. [Cabeceras de los emails de campaña](#11-cabeceras-de-los-emails-de-campaña)
12. [Panel `/admin`](#12-panel-admin)
13. [Verificación después de desplegar](#13-verificación-después-de-desplegar)
14. [Tests](#14-tests)
15. [Seguridad y privacidad](#15-seguridad-y-privacidad)
16. [Pendientes tras el despliegue del 06/12/2026](#16-pendientes-tras-el-despliegue-del-06122026)

---

## 1. Estructura

```
guaraniappstore/
├── config.example.php      Plantilla de configuración (config.php nunca entra en git)
├── .htaccess               Deniega todo si la raíz quedara publicada por error
├── public_html/            Document root
│   ├── index.php           Front controller (todas las rutas)
│   ├── .htaccess           HTTPS, cabeceras de seguridad, lista blanca de estáticos y paso de Authorization
│   └── assets/             CSS, JS e imágenes (capturas de las marcas en img/marcas/{marca}/)
├── includes/
│   ├── bootstrap.php       Arranque común (web y CLI)
│   ├── brands.php          Fichas de las marcas (textos tomados de su README)
│   ├── routes.php          Mapa de rutas
│   ├── classes/            Clases (autocarga por nombre)
│   ├── controllers/        Controladores del sitio, de las bajas, de la API y del acceso al panel
│   ├── modules/            Módulos del panel: resumen, bajas, eventos, perfil
│   ├── views/              Vistas y layouts
│   └── helpers/            Funciones globales
├── database/
│   ├── schema.sql          Esquema (idempotente)
│   ├── migrate.php         Migración desde la web anterior, con copia de seguridad
│   ├── create_config.php   Genera config.php con secretos aleatorios (SSH)
│   └── create_admin.php    Alta y mantenimiento de administradores (SSH)
├── cron/
│   ├── imap_bajas.php      Buzón de bajas, cada 10 minutos
│   └── limpieza.php        Purga diaria de registros antiguos
├── docs/
│   └── api-captacion-meta.md   API que espera el futuro módulo "Captación Meta"
└── tests/                  Tests (SQLite en memoria)
```

## 2. Requisitos

- PHP **8.1 o superior** con las extensiones `pdo_mysql`, `openssl` y `mbstring`.
- Extensión **`imap`** de PHP, para el buzón de bajas (§8). En Hostinger está comprobada con PHP 8.2 y la extensión activada. PHP 8.4 la sacó del núcleo: si cambiás de versión, comprobá antes que siga disponible.
- MySQL 5.7+ o MariaDB 10.3+.
- Acceso SSH (para la migración, los administradores y las pruebas).
- Para los tests en local: `pdo_sqlite`.

No hace falta Composer ni ninguna dependencia externa.

## 3. Instalación y despliegue en Hostinger

El repositorio vive en la carpeta del dominio y su `public_html/` es el document root:

```
/home/USUARIO/domains/guaraniappstore.com/      ← raíz del repositorio
/home/USUARIO/domains/guaraniappstore.com/public_html/   ← document root
```

Así, `config.php`, `includes/`, `database/`, `cron/`, `logs/` y `backups/` quedan fuera de la web. Además, el `.htaccess` de la raíz deniega todo por si acaso.

**Primera vez** (por SSH):

```bash
cd ~/domains/guaraniappstore.com
```

```bash
php database/create_config.php
```

Crea `config.php` con permisos 600 y todos los secretos generados al azar, sin mostrar ninguno. Si encuentra la configuración de la web anterior (`public_html/config.php`), copia de ella los datos de la base de datos. Después completá a mano en `config.php` las contraseñas de correo (§8) y revisá el resto (§4). Después, migrá la base de datos (§5), creá el administrador (§6) y añadí las tareas cron (§7).

**Actualizaciones:**

```bash
cd ~/domains/guaraniappstore.com && git pull
```

`git pull` no toca `config.php`, `logs/` ni `backups/`, que están en `.gitignore`. Si una versión cambia `database/schema.sql`, después del pull ejecutá `php database/migrate.php --dry-run` para ver qué haría.

## 4. Configuración (`config.php`)

Copiá `config.example.php` y completalo. Cada secreto se genera con:

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

| Sección | Qué contiene |
|---|---|
| `site` | URL sin barra final, zona horaria (`America/Asuncion`) y `debug` (siempre `false` en producción). |
| `company` | Datos societarios, `contact_email` (contacto@) y `unsubscribe_email` (baja@). |
| `privacy` | Proveedores, ubicaciones y plazos de conservación que muestra `/privacidad`. |
| `db` | Credenciales de MySQL (hPanel → Bases de datos). |
| `security` | `unsubscribe_token_key`, `email_hash_pepper`, `ip_hash_key`, `totp_key`, sesión del panel y bloqueo por intentos fallidos. |
| `api` | Tokens Bearer por cliente, IPs permitidas, límites por minuto y tamaño máximo de lote. |
| `suppression.mode` | `global` (una baja excluye de todas las marcas; recomendado) o `per_brand`. |
| `brands` | Opcional. Sobrescribe en este servidor campos de la ficha de una marca (por ejemplo, `'autodiagnosis' => ['active' => false]` para ocultarla). Las fichas están en `includes/brands.php`, en git: nombre, remitente, textos tomados del README de cada marca y si están activas. |
| `mail` | SMTP autenticado de Hostinger (§8). |
| `imap` | Buzón de bajas de Google Workspace (§8). |
| `logs` | Ruta de los registros y días de conservación. |
| `captacion_meta` | Futuro módulo "Captación Meta": URL y token del robot, y sectores iniciales. |
| `admin.modules` | Módulos activos del panel, en el orden del menú. |

> **Importante:** `security.email_hash_pepper` **no se puede cambiar** una vez en producción, porque todas las huellas de la lista de exclusión dependen de él. Guardalo también en un gestor de contraseñas.
>
> Cambiar `unsubscribe_token_key` invalida los enlaces de baja ya enviados. Cambiar `totp_key` obliga a reactivar el 2FA de todos los administradores con `--reset-2fa`.

## 5. Migración de la base de datos

`database/migrate.php` pasa de la web anterior (blog, beta testers, suscriptores…) al esquema nuevo:

```bash
php database/migrate.php --dry-run
```

```bash
php database/migrate.php
```

El segundo comando pide escribir `BORRAR` para confirmar; `--yes` se lo salta. La migración:

1. Hace una copia completa de las tablas viejas en `backups/pre-migracion-AAAAMMDD-HHMMSS.sql.gz` y comprueba que la copia contiene todas las filas.
2. Conserva los administradores (usuario, email y contraseña), pero **no su 2FA antiguo**: hay que reactivarlo con `create_admin.php --reset-2fa` (§6).
3. Borra las tablas, vistas y procedimientos antiguos.
4. Aplica `database/schema.sql`.

> La copia contiene emails en claro de los antiguos suscriptores. Cuando compruebes que todo funciona, descargala a un lugar seguro y borrala del servidor.

En una instalación nueva, el mismo comando crea las tablas.

## 6. Administradores del panel

Todo se hace por SSH con `database/create_admin.php`. Las contraseñas se piden sin mostrarse en pantalla y nunca se pasan como argumento.

```bash
php database/create_admin.php
```

Pide un usuario y una contraseña (mínimo 12 caracteres) y muestra la **clave TOTP** para añadirla a la app de autenticación (Google Authenticator, Authy, 1Password…), junto con el enlace `otpauth://`. La cuenta queda activa solo cuando escribís un código válido.

| Comando | Para qué |
|---|---|
| `php database/create_admin.php --reset-2fa USUARIO` | Clave 2FA nueva (cambio de móvil o administrador migrado). |
| `php database/create_admin.php --reset-password USUARIO` | Contraseña nueva; cierra las sesiones abiertas de esa cuenta. |
| `php database/create_admin.php --unlock USUARIO` | Quita el bloqueo por intentos fallidos. |
| `php database/create_admin.php --list` | Lista los administradores, con su 2FA y su estado de bloqueo. |

Desde el panel (Perfil), cada administrador puede cambiar su contraseña y generar una clave 2FA nueva; las dos acciones piden la contraseña actual y un código.

## 7. Tareas programadas (cron)

En hPanel → Avanzado → Tareas Cron. Comprobá la ruta de PHP con `which php` y usá la de la versión configurada para el dominio.

| Frecuencia | Comando |
|---|---|
| Cada 10 minutos: `*/10 * * * *` | `/usr/bin/php /home/USUARIO/domains/guaraniappstore.com/cron/imap_bajas.php` |
| Diaria: `15 4 * * *` | `/usr/bin/php /home/USUARIO/domains/guaraniappstore.com/cron/limpieza.php` |

- **`imap_bajas.php`** procesa el buzón de bajas (§8). No hace nada mientras `imap.enabled` sea `false`. Usa un bloqueo de archivo para que dos ejecuciones no se solapen.
- **`limpieza.php`** borra:
  - los límites de peticiones de más de 24 horas;
  - los eventos de baja de más de `logs.events_retention_days` (730 días);
  - las ejecuciones de cron de más de `logs.cron_retention_days` (90);
  - la auditoría del panel de más de `logs.audit_retention_days` (730);
  - los archivos de `logs/` de más de `logs.file_retention_days` (90).

  **La lista de exclusión no se borra nunca.**

El panel (Resumen) muestra la última ejecución de cada tarea y avisa si lleva demasiado tiempo sin terminar bien.

## 8. Correo: envío por Hostinger y buzón de bajas en Google Workspace

### Envío (SMTP de Hostinger)

Todo el correo que envía el sitio sale por **SMTP autenticado** desde `avisos@teinforma.pro` (clase `Mailer`, sin `mail()`):

- los avisos del formulario de contacto a contacto@, con Reply-To al visitante;
- las confirmaciones de baja del buzón, con Reply-To a contacto@ y la cabecera `Auto-Submitted`.

```php
'mail' => [
    'enabled'    => true,
    'host'       => 'smtp.hostinger.com',
    'port'       => 465,
    'encryption' => 'ssl',
    'username'   => 'avisos@teinforma.pro',
    'password'   => '…',   // contraseña del buzón avisos@ en hPanel → Correos
    'from_email' => 'avisos@teinforma.pro',
    'reply_to'   => 'contacto@guaraniappstore.com',
],
```

- teinforma.pro ya tiene SPF, DKIM y DMARC de Hostinger.
- El SPF de guaraniappstore.com **no cambia** (`v=spf1 include:_spf.google.com include:_spf.mail.hostinger.com ~all`).
- Con `enabled => false` no se envía nada, pero las bajas se registran igual.

### Buzón de bajas (`baja@`)

1. En la consola de administración de Google Workspace, añadí **baja@guaraniappstore.com como alias** del usuario admin@guaraniappstore.com.
2. En la cuenta de Google de admin@, activá la verificación en dos pasos y creá una **contraseña de aplicación** (16 caracteres).
3. Configurá `imap` en `config.php`:

   ```php
   'imap' => [
       'enabled'        => true,
       'host'           => 'imap.gmail.com',
       'port'           => 993,
       'user'           => 'admin@guaraniappstore.com',
       'app_password'   => '…',
       'target_address' => 'baja@guaraniappstore.com',
       'processed_label'=> 'Bajas procesadas',
   ],
   ```

4. Activá la extensión `imap` de PHP en hPanel (§2) y añadí el cron de §7.

Cada 10 minutos el script revisa los mensajes dirigidos a baja@ y los que traen `baja-{token}` en el asunto. Los lee sin marcarlos como leídos y deja en paz el resto del correo de admin@. Con cada uno:

- **Si el asunto trae un token válido**, da de baja ese email y esa marca.
- **Si no**, da de baja al remitente en todas las marcas.
- Responde con una confirmación, salvo que el remitente sea un sistema automático (`Auto-Submitted`, `Precedence: bulk`, mailer-daemon, no-reply…) o uno de nuestros propios buzones.
- Mueve el mensaje a la etiqueta **"Bajas procesadas"**, que se crea sola si no existe.
- Un mismo mensaje no se procesa dos veces: se identifica por su `Message-ID`.

> El adaptador IMAP no se pudo probar contra Gmail en el entorno de desarrollo; la lógica de cada mensaje (`MailboxProcessor`) sí está cubierta por los tests. Hacé la prueba de §13 contra el buzón real de admin@ después de activarlo.

## 9. Centro de bajas

| Ruta | Método | Qué hace |
|---|---|---|
| `/baja/{token}` | GET | Muestra la confirmación con el email enmascarado. **No da de baja.** |
| `/baja/{token}` | POST | Da de baja (exige el token CSRF del formulario). Si ya estaba, muestra "Ya estabas dado de baja". |
| `/baja/one-click/{token}` | POST | Baja de un clic (RFC 8058). Exige el cuerpo `List-Unsubscribe=One-Click` y responde 200 en texto plano. |
| `/baja/one-click/{token}` | GET | Igual que el GET de `/baja/{token}`: no da de baja. |
| `mailto:baja@…?subject=baja-{token}` | — | Lo procesa el cron del buzón (§8). |

- **Token:** `base64url(email|marca|campaña|AAAA-MM-DD)` + `.` + firma HMAC-SHA256 con `security.unsubscribe_token_key`. Sin firma válida no se da de baja a nadie. Por defecto no caduca (`unsubscribe_token_ttl_days = 0`).
- **Lista de exclusión (`email_suppressions`):**
  - guarda solo `email_hash = HMAC-SHA256(email normalizado, pepper)`, la marca de origen (`all` si no se conoce), el motivo, la campaña y la fecha;
  - en modo `global`, cualquier fila excluye de todas las marcas;
  - en modo `per_brand`, la fila excluye solo de su marca, salvo las filas `all`, que excluyen siempre de todas;
  - el modo se aplica al consultar, así que cambiarlo no exige tocar los datos.
- **Eventos (`suppression_events`):** cada intento queda registrado (canal, resultado, marca, huella), sin el email.

## 10. API para el worker de campañas

El worker (otro servidor) consulta la lista y obtiene los enlaces de baja por HTTPS. **Envía el email en claro y la API calcula la huella**, así el worker nunca necesita el pepper ni la clave de los tokens.

**Autenticación:**

- `Authorization: Bearer <token>`, con los tokens definidos en `api.tokens` (uno por cliente).
- Lista opcional de IPs (`api.allowed_ips`).
- Límite por token y por minuto (`api.rate_limits`): `check` 600, `check_batch` 30, `tokens` 60.

**Códigos de respuesta:**

| Código | Cuándo |
|---|---|
| 401 | Sin token o con token no válido (con `WWW-Authenticate: Bearer`). |
| 403 | La IP no está en la lista. |
| 413 | El lote supera `api.batch_max` (1000). |
| 422 | Datos no válidos. |
| 429 | Límite superado (con `Retry-After`). |

**Registros:** ni los cuerpos de las peticiones ni los emails se registran nunca, tampoco en los errores.

### `POST /api/suppressions/check`

```json
{ "email": "info@negocio.com.py", "brand": "digamelo" }
```
```json
{ "ok": true, "suppressed": false }
```

`brand` es opcional. En modo global, la marca no cambia el resultado.

### `POST /api/suppressions/check-batch`

```json
{ "emails": ["a@negocio.com.py", "no-es-email", "b@otro.com.py"], "brand": "virusyry" }
```
```json
{ "ok": true, "count": 3, "suppressed_count": 1, "results": [true, null, false] }
```

`results` va en el mismo orden que `emails`, con `null` para los formatos no válidos. Nunca se devuelven direcciones.

### `POST /api/tokens/unsubscribe`

Individual:

```json
{ "email": "info@negocio.com.py", "brand": "digamelo", "campaign": "2026-12-pymes" }
```

Por lotes (hasta `api.batch_max`): `{ "items": [ {…}, {…} ] }`. La respuesta trae `items` en el mismo orden que la petición.

```json
{
  "ok": true,
  "token": "…",
  "unsubscribe_url": "https://guaraniappstore.com/baja/…",
  "one_click_url": "https://guaraniappstore.com/baja/one-click/…",
  "mailto": "mailto:baja@guaraniappstore.com?subject=baja-…",
  "headers": {
    "List-Unsubscribe": "<https://guaraniappstore.com/baja/one-click/…>, <mailto:baja@guaraniappstore.com?subject=baja-…>",
    "List-Unsubscribe-Post": "List-Unsubscribe=One-Click"
  }
}
```

- `campaign`: hasta 64 caracteres `[A-Za-z0-9_.-]`.
- Solo se aceptan marcas activas.

## 11. Cabeceras de los emails de campaña

Cada email que envíe el worker en nombre de una marca (desde `digamelo@teinforma.pro`, `virusyry@teinforma.pro` o `autodiagnosis@teinforma.pro`) debe llevar:

- las dos cabeceras de `headers`, tal cual las devuelve la API:

  ```
  List-Unsubscribe: <https://guaraniappstore.com/baja/one-click/TOKEN>, <mailto:baja@guaraniappstore.com?subject=baja-TOKEN>
  List-Unsubscribe-Post: List-Unsubscribe=One-Click
  ```

- un **enlace visible** a `unsubscribe_url` en el cuerpo;
- la **firma DKIM** del dominio remitente, cubriendo también `List-Unsubscribe` y `List-Unsubscribe-Post`, como exige la RFC 8058.

Antes de cada envío, el worker comprueba la dirección con `check` o `check-batch`.

## 12. Panel `/admin`

**Acceso** en `/admin/login`:

- Usuario y contraseña, y después un código TOTP. **El 2FA es obligatorio**: una cuenta sin 2FA no puede entrar.
- 5 intentos fallidos (contraseña o código) bloquean la cuenta 30 minutos. Además, hay un límite de 20 intentos por IP cada 15 minutos. El mensaje de error es el mismo exista o no el usuario.
- La cookie de sesión es `Secure`, `HttpOnly` y `SameSite=Strict`, y solo vale para `/admin`.
- La sesión caduca tras 2 horas de inactividad y, en cualquier caso, a las 12 horas.
- Cambiar la contraseña cierra las demás sesiones.
- Todo formulario lleva un token CSRF.
- Los secretos TOTP se guardan cifrados (AES-256-GCM con `security.totp_key`) y cada código solo se puede usar una vez.

**Módulos** (`admin.modules`):

| Módulo | Contenido |
|---|---|
| Resumen | Direcciones excluidas, bajas en 24 horas, 7 y 30 días, serie diaria, desglose por marca, motivo y canal, y estado de las tareas cron. |
| Bajas | Listado de huellas con filtros (marca, motivo, fechas), consulta de una dirección (se muestra enmascarada), baja manual y **exportación CSV**. Las bajas no se pueden deshacer desde el panel. |
| Eventos | Registro de eventos con filtros (canal, resultado, marca, fechas) y **exportación CSV**. |
| Perfil | Cuenta, cambio de contraseña, nueva clave 2FA y actividad reciente. |

- Ninguna página ni exportación muestra emails en claro.
- Los CSV contienen solo huellas y neutralizan las fórmulas para Excel.
- Las acciones (accesos, bajas manuales, consultas, exportaciones, cambios de cuenta) quedan en `admin_audit_log`, con la IP seudonimizada y sin emails.

**Añadir un módulo:** creá `includes/modules/{id}/module.php` con el título, el menú y las rutas, y añadí el id a `admin.modules`. Las rutas del módulo pasan siempre por el control de acceso y por la verificación CSRF. El futuro módulo "Captación Meta" consumirá la API descrita en [`docs/api-captacion-meta.md`](docs/api-captacion-meta.md).

## 13. Verificación después de desplegar

**Sitio y cabeceras:**

```bash
curl -sI https://guaraniappstore.com/ | grep -iE "strict-transport|content-security|x-frame|x-content-type"
```

```bash
curl -sI https://guaraniappstore.com/config.php
```

La segunda debe responder 403 o 404.

**API** (cambiá `TOKEN` por el de `api.tokens`). Sin token debe dar 401:

```bash
curl -s -o /dev/null -w "%{http_code}\n" -X POST https://guaraniappstore.com/api/suppressions/check
```

Con token:

```bash
curl -s -X POST https://guaraniappstore.com/api/suppressions/check -H "Authorization: Bearer TOKEN" -H "Content-Type: application/json" -d '{"email":"prueba@guaraniappstore.com"}'
```

**Baja completa con una dirección de prueba:**

1. Pedí un token:

   ```bash
   curl -s -X POST https://guaraniappstore.com/api/tokens/unsubscribe -H "Authorization: Bearer TOKEN" -H "Content-Type: application/json" -d '{"email":"prueba@guaraniappstore.com","brand":"digamelo","campaign":"verificacion"}'
   ```

2. Abrí `unsubscribe_url` en el navegador: **todavía no debe darte de baja** (comprobalo con `check`).
3. Pulsá "Confirmar baja": debe aparecer la confirmación. Repetilo: debe decir "Ya estabas dado de baja".
4. Con otro token, probá la baja de un clic. Debe responder 200:

   ```bash
   curl -s -X POST "ONE_CLICK_URL" -d "List-Unsubscribe=One-Click"
   ```

5. `check` con otra marca debe devolver `"suppressed": true` en modo global.

**Buzón:**

1. Desde una cuenta externa, escribí a baja@guaraniappstore.com.
2. Ejecutá el cron a mano:

   ```bash
   php ~/domains/guaraniappstore.com/cron/imap_bajas.php
   ```

3. Debés recibir la confirmación y el mensaje debe aparecer en "Bajas procesadas". El panel (Resumen) muestra la ejecución.

**Panel:** entrá en `/admin/login` con usuario, contraseña y código, y revisá Resumen, Bajas y Eventos.

**Registros:** en `logs/` no debe aparecer ningún email ni token (se redactan).

## 14. Tests

```bash
php tests/run.php
```

Usan SQLite en memoria: no necesitan MySQL, red ni `config.php`, y no envían correo. Cubren:

- los tokens firmados, la huella con pepper y el GET que no da de baja;
- el CSRF, "Ya estabas dado de baja" y la baja de un clic;
- los modos global y por marca;
- la API (autenticación, IPs, lotes, límites);
- el buzón de bajas y el `Mailer` (cabeceras, inyección);
- el panel: TOTP (vectores de la RFC 6238), bloqueo, CSRF, baja manual, CSV sin emails, cambio de contraseña y caducidad de la sesión.

## 15. Seguridad y privacidad

- **Secretos:** `config.php` nunca entra en git y debe tener permisos `600`. Ningún secreto está en el código.
- **Registros:** nunca se registran cuerpos de petición, emails ni tokens. `Logger` los redacta y la IP se guarda seudonimizada (HMAC).
- **Lista de exclusión:** solo huellas HMAC-SHA256 con pepper. El panel y los CSV no muestran emails.
- **CSP:** sin `unsafe-inline`, con nonce para los scripts. También se envían HSTS, `X-Frame-Options: DENY`, `nosniff` y `Referrer-Policy`. Las páginas de baja y del panel se sirven con `no-store` y `noindex`.
- **Archivos servidos:** `public_html/.htaccess` solo entrega estáticos de una lista blanca (CSS, JS, imágenes, fuentes, `robots.txt`, `sitemap.xml`). Cualquier otro archivo que exista, como copias `.backup`, devuelve 403; el resto pasa por el front controller.
- **Correo:** solo SMTP autenticado con TLS y certificado verificado; nunca `mail()`.
- **Historial de git:** contiene una credencial de la web anterior, ya revocada. No sirve, pero no se debe reutilizar nada de ese historial.
- **Textos legales:** citan solo los artículos que indicó la empresa (Ley 4868/2013, Decreto 1165/2014, Ley 7593/2025). Debe revisarlos un abogado.

## 16. Pendientes tras el despliegue del 06/12/2026

El sitio nuevo se desplegó en producción el 06/12/2026. Quedan estas tareas, para hacer **dentro de unos días**, cuando se confirme que todo funciona:

- [ ] **Copias de seguridad con datos personales y secretos antiguos.** Descargarlas a un lugar seguro y borrarlas del servidor:
  - `~/domains/guaraniappstore.com/backups/pre-migracion-*.sql.gz`: tablas de la web antigua, con emails en claro de los antiguos suscriptores.
  - `~/backups-guarani/web-*.tar.gz`: copia completa de la carpeta antigua, con el `.env` y las configuraciones viejas.
  - `~/backups-guarani/db-Central-*.sql.gz`: volcado completo de la base `u489458217_Central` anterior a la migración.
  - `~/backups-guarani/config.php.backup` e `index.php.backup`: los sacamos de `public_html` porque se podían descargar.
- [ ] **Stash de git del servidor.** Guarda los cambios locales de la web antigua (`git stash list`). Cuando ya no hagan falta: `git stash clear`.
- [ ] **Cuenta `admin` del panel.** No tiene 2FA, así que no puede entrar. Activárselo (`php database/create_admin.php --reset-2fa admin`) si se va a usar.
- [ ] **Clave de Brevo** del `.env` antiguo. Revocarla en el panel de Brevo, después de comprobar que no la usa la aplicación de autodiagnóstico.
- [ ] **Subdominio `virusyry`.** `public_html/virusyry/` solo contiene la página por defecto de Hostinger. Decidir si se mantiene.

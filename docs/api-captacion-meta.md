# API del robot de captación (módulo "Captación Meta")

Especificación de la API HTTP que el módulo **Captación Meta** del panel `/admin` de guaraniappstore.com espera de un **robot externo**. El robot vive en otro servidor y en otro repositorio y se construirá a partir de este documento.

- **Cliente:** el panel (PHP, servidor de Hostinger). Solo el panel llama al robot; el robot nunca llama al panel.
- **Servidor:** el robot, que atiende las conversaciones de Facebook, Instagram y WhatsApp y prepara publicaciones.
- **Versión:** `v1`. Todas las rutas empiezan por `/api/v1`.

---

## 1. Convenciones generales

| Aspecto | Regla |
|---|---|
| Transporte | Solo HTTPS (TLS 1.2 o superior). Las peticiones por HTTP se rechazan; no se redirigen. |
| Formato | JSON en UTF-8. Peticiones con cuerpo: `Content-Type: application/json`. Respuestas: `Content-Type: application/json; charset=utf-8`. |
| Fechas | ISO 8601 en UTC con `Z`, por ejemplo `2026-12-04T15:30:00Z`. |
| Identificadores | Cadenas opacas con prefijo por tipo: `pro_…` (prospecto), `con_…` (conversación), `msg_…` (mensaje), `pub_…` (publicación). El panel no interpreta su contenido. |
| Importes | Objeto `{ "amount": "12.3456", "currency": "USD" }`. `amount` es una cadena decimal para no perder precisión. |
| Nombres de campos | `snake_case`. Los campos sin valor se envían como `null`, no se omiten. |
| Paginación | Por cursor (ver §1.2). |
| Caché | Todas las respuestas llevan `Cache-Control: no-store`. |

### 1.1 Sobre de respuesta

Respuesta correcta:

```json
{
  "ok": true,
  "data": { },
  "meta": { "request_id": "req_01JEXAMPLE" }
}
```

Respuesta de error (ver §8):

```json
{
  "ok": false,
  "error": {
    "code": "validation_failed",
    "message": "El campo scheduled_at debe ser una fecha futura.",
    "fields": { "scheduled_at": "must_be_future" }
  },
  "meta": { "request_id": "req_01JEXAMPLE" }
}
```

El robot devuelve también `request_id` en la cabecera `X-Request-Id`. Si el panel envía `X-Request-Id`, el robot lo reutiliza.

### 1.2 Paginación

Los listados aceptan `limit` (de 1 a 100; por defecto 25) y `cursor` (opaco). La respuesta incluye:

```json
"meta": {
  "request_id": "req_01JEXAMPLE",
  "next_cursor": "eyJpZCI6InByb18wMUoifQ",
  "has_more": true
}
```

Cuando `has_more` es `false`, `next_cursor` es `null`. El orden por defecto de cada listado se indica en su sección.

### 1.3 Idempotencia

Todas las peticiones `POST` y `PATCH` aceptan la cabecera `Idempotency-Key` (de 16 a 64 caracteres `[A-Za-z0-9_-]`). El robot guarda la clave y la respuesta al menos 24 horas: si recibe la misma clave con el mismo cuerpo, devuelve la respuesta guardada sin repetir la acción; si el cuerpo es distinto, responde `409 idempotency_conflict`. El panel envía siempre esta cabecera en las acciones.

### 1.4 Concurrencia optimista

Las publicaciones y las conversaciones tienen un campo `version` (entero que aumenta con cada cambio). Las acciones que las modifican exigen la cabecera `If-Match: <version>`. Si la versión no coincide, el robot responde `409 version_conflict` con el recurso actual en `error.current`, para que el panel muestre el cambio y pida confirmar de nuevo.

---

## 2. Autenticación y control de acceso

Se exigen las dos capas; si falla cualquiera, no se procesa la petición.

### 2.1 Token Bearer

```
Authorization: Bearer <token>
```

- Token aleatorio de al menos 32 bytes, codificado en base64url o hex (como mínimo 43 caracteres).
- El robot guarda solo el **hash SHA-256** del token y lo compara en tiempo constante.
- El robot admite **varios tokens activos a la vez**, para poder rotarlos sin cortar el servicio: se da de alta el nuevo, se cambia en el `config.php` del panel y se revoca el anterior.
- Sin cabecera o con un token no válido: `401 unauthorized` con `WWW-Authenticate: Bearer realm="captacion"`. El mensaje es el mismo en los dos casos.

### 2.2 Lista de IPs permitidas

- El robot solo acepta peticiones de las IPs configuradas (las IPs de salida del hosting del panel). Admite IPv4, IPv6 y rangos CIDR.
- Una petición desde otra IP recibe `403 ip_not_allowed` **antes** de evaluar el token, y no revela si el token era válido.
- Si el robot está detrás de un proxy inverso, solo usa `X-Forwarded-For` cuando la petición llega desde ese proxy de confianza.

### 2.3 Límite de peticiones

- Por token: 120 peticiones por minuto en lectura y 30 por minuto en acciones (`POST` y `PATCH`).
- Al superarlo: `429 rate_limited` con `Retry-After` en segundos.
- Todas las respuestas llevan `X-RateLimit-Limit`, `X-RateLimit-Remaining` y `X-RateLimit-Reset` (época Unix).

### 2.4 Registros del robot

- No registra cuerpos de petición o de respuesta, ni el token, ni el texto de los mensajes, ni teléfonos, emails o nombres de usuario.
- Registra método, ruta sin parámetros personales, código de estado, duración, `request_id` y la IP (preferiblemente en hash).

### 2.5 Ping

`GET /api/v1/ping` exige la misma autenticación. El panel lo usa para mostrar si el robot está conectado.

```json
{
  "ok": true,
  "data": { "service": "captacion-robot", "api_version": "v1", "time": "2026-12-04T15:30:00Z" },
  "meta": { "request_id": "req_01JEXAMPLE" }
}
```

---

## 3. Catálogos

### `GET /api/v1/catalog`

Devuelve los valores válidos para los filtros, con su etiqueta en español. El panel construye los desplegables con esta respuesta y no tiene listas propias.

```json
{
  "ok": true,
  "data": {
    "prospect_statuses": [
      { "id": "new",         "label": "Nuevo" },
      { "id": "in_progress", "label": "En conversación" },
      { "id": "qualified",   "label": "Cualificado" },
      { "id": "handed_off",  "label": "Derivado a una persona" },
      { "id": "converted",   "label": "Cliente" },
      { "id": "discarded",   "label": "Descartado" }
    ],
    "sources": [
      { "id": "facebook",  "label": "Facebook" },
      { "id": "instagram", "label": "Instagram" },
      { "id": "whatsapp",  "label": "WhatsApp" }
    ],
    "sectors": [
      { "id": "odontologia",           "label": "Odontología" },
      { "id": "salud",                 "label": "Clínicas y consultorios de salud" },
      { "id": "talleres_mecanicos",    "label": "Talleres mecánicos" },
      { "id": "barberias_peluquerias", "label": "Barberías y peluquerías" },
      { "id": "comercios_servicios",   "label": "Comercios y servicios" }
    ],
    "brands": [
      { "id": "digamelo", "label": "Dígamelo" },
      { "id": "virusyry", "label": "ViruSyry" },
      { "id": "autodiagnosis", "label": "AutoDiagnosis" }
    ],
    "publication_statuses": [
      { "id": "pending_review", "label": "Pendiente de revisión" },
      { "id": "scheduled",      "label": "Programada" },
      { "id": "published",      "label": "Publicada" },
      { "id": "rejected",       "label": "Rechazada" },
      { "id": "failed",         "label": "Error al publicar" }
    ]
  },
  "meta": { "request_id": "req_01JEXAMPLE" }
}
```

- `prospect_statuses`, `sources` y `publication_statuses` son los valores fijos de esta versión de la API. Añadir uno es un cambio compatible; quitar o renombrar uno exige la versión `v2`.
- `sectors`: la lista inicial está fijada en el `config.php` del panel (`captacion_meta.sectors`) y es la del ejemplo. El robot usa **exactamente esos slugs** y puede devolver más si se amplía la lista: para añadir un sector, se añade en los dos lados. Si el robot devuelve un slug que el panel no conoce, el panel muestra la etiqueta del robot.
- Los `brands` deben coincidir con los slugs de las marcas del panel (`includes/brands.php`).

---

## 4. Prospectos

Un prospecto es una persona o un negocio que escribió a una de las cuentas de Meta. Cada prospecto tiene una o más conversaciones.

### 4.1 `GET /api/v1/prospects`

Filtros (todos opcionales y combinables; los de lista aceptan varios valores separados por comas):

| Parámetro | Tipo | Ejemplo |
|---|---|---|
| `status` | lista de `prospect_statuses` | `status=new,qualified` |
| `sector` | lista de `sectors` | `sector=odontologia,salud` |
| `source` | lista de `sources` | `source=whatsapp,instagram` |
| `brand` | lista de `brands` | `brand=digamelo` |
| `bot_paused` | `true` o `false` | `bot_paused=true` |
| `since`, `until` | fecha ISO 8601 (filtra por `last_message_at`) | `since=2026-12-01T00:00:00Z` |
| `q` | texto, de 2 a 100 caracteres; busca en el nombre visible y el nombre del negocio | `q=ferre` |
| `limit`, `cursor` | ver §1.2 | |

Orden: `last_message_at` descendente.

```json
{
  "ok": true,
  "data": [
    {
      "id": "pro_01JEXAMPLEA",
      "display_name": "Taller Ejemplo",
      "business_name": "Taller Ejemplo S.R.L.",
      "status": "qualified",
      "sector": "talleres_mecanicos",
      "source": "whatsapp",
      "brand": "digamelo",
      "contact": {
        "phone_masked": "+595 9** *** 123",
        "email_masked": "v***@ejemplo.com.py",
        "meta_profile_url": null
      },
      "summary": "Pregunta por el plan para su local.",
      "conversation_count": 1,
      "bot_paused": false,
      "first_contact_at": "2026-12-02T13:05:00Z",
      "last_message_at": "2026-12-04T14:58:00Z",
      "created_at": "2026-12-02T13:05:00Z",
      "updated_at": "2026-12-04T14:58:10Z"
    }
  ],
  "meta": { "request_id": "req_01JEXAMPLE", "next_cursor": null, "has_more": false }
}
```

- **Los listados nunca devuelven teléfonos ni emails en claro**, solo enmascarados (`*_masked`).
- `summary` lo genera el robot. Puede ser `null`.
- `bot_paused` es `true` si alguna conversación del prospecto tiene el bot en pausa.

### 4.2 `GET /api/v1/prospects/{id}`

Devuelve el mismo objeto con un campo más, `conversations`: un resumen de cada conversación (`id`, `source`, `status`, `bot_paused`, `last_message_at`).

- Para ver el teléfono o el email en claro, el panel envía `?reveal=contact`. El robot devuelve entonces `contact.phone` y `contact.email` y **registra el acceso** (fecha, token usado, `request_id`) sin registrar el dato. El panel también lo apunta en su `admin_audit_log`.

### 4.3 `PATCH /api/v1/prospects/{id}`

Cambia el estado o el sector de un prospecto. Exige `If-Match`.

```json
{ "status": "converted", "sector": "talleres_mecanicos" }
```

Respuesta: `200` con el prospecto actualizado.

---

## 5. Conversaciones

### 5.1 `GET /api/v1/conversations`

Acepta los mismos filtros que `/prospects` (`status`, `sector` y `source` se aplican al prospecto de la conversación), además de `prospect_id`. Orden: `last_message_at` descendente.

```json
{
  "ok": true,
  "data": [
    {
      "id": "con_01JEXAMPLEB",
      "prospect_id": "pro_01JEXAMPLEA",
      "source": "whatsapp",
      "brand": "digamelo",
      "status": "open",
      "bot_paused": false,
      "paused_at": null,
      "paused_reason": null,
      "message_count": 8,
      "last_message_at": "2026-12-04T14:58:00Z",
      "last_message_preview": "¿Cuánto cuesta el…",
      "version": 5
    }
  ],
  "meta": { "request_id": "req_01JEXAMPLE", "next_cursor": null, "has_more": false }
}
```

- `status` de la conversación: `open` o `closed`.
- `last_message_preview` tiene como máximo 80 caracteres.

### 5.2 `GET /api/v1/conversations/{id}/messages`

Mensajes de una conversación, del más antiguo al más reciente. Acepta `limit` y `cursor`, y `before` (id de mensaje) para cargar mensajes anteriores.

```json
{
  "ok": true,
  "data": [
    {
      "id": "msg_01JEXAMPLEC",
      "direction": "inbound",
      "author": "prospect",
      "text": "Hola, ¿cuánto cuesta el plan para mi local?",
      "attachments": [],
      "sent_at": "2026-12-04T14:55:00Z"
    },
    {
      "id": "msg_01JEXAMPLED",
      "direction": "outbound",
      "author": "bot",
      "text": "¡Hola! Te paso la información…",
      "attachments": [],
      "sent_at": "2026-12-04T14:55:04Z",
      "ai": { "model": "claude-…", "input_tokens": 1830, "output_tokens": 212 }
    }
  ],
  "meta": { "request_id": "req_01JEXAMPLE", "next_cursor": null, "has_more": false }
}
```

- `author` puede ser `prospect`, `bot` o `human` (una persona del equipo, desde la herramienta de Meta).
- `attachments[]` lleva `{ "type": "image" | "audio" | "video" | "file", "name": "...", "size_bytes": 1234 }` y **no** incluye URLs públicas al archivo.
- `ai` solo aparece en los mensajes que generó el bot.

### 5.3 Pausar y reactivar el bot

Mientras el bot está en pausa en una conversación, el robot **no responde automáticamente** en ella, pero sigue recibiendo y guardando los mensajes.

`POST /api/v1/conversations/{id}/pause`. Exige `If-Match` e `Idempotency-Key`.

```json
{ "reason": "Lo atiende una persona del equipo.", "until": null }
```

- `reason`: opcional, de hasta 200 caracteres.
- `until`: opcional; fecha futura en la que el bot se reactiva solo. Con `null`, la pausa dura hasta que se reactive a mano.

`POST /api/v1/conversations/{id}/resume`. Exige `If-Match` e `Idempotency-Key`. No lleva cuerpo.

Las dos acciones responden `200` con la conversación actualizada. Pausar una conversación que ya estaba en pausa (o reactivar una activa) responde `200` sin cambios y con `"changed": false` en `meta`.

---

## 6. Publicaciones

Publicaciones que el robot prepara para las páginas de Facebook e Instagram de cada marca y que una persona revisa en el panel antes de publicarlas.

### 6.1 Objeto publicación

```json
{
  "id": "pub_01JEXAMPLEE",
  "brand": "virusyry",
  "channels": ["facebook", "instagram"],
  "status": "pending_review",
  "text": "Texto propuesto de la publicación.",
  "media": [
    { "type": "image", "preview_url": "https://robot.ejemplo/media/abc?sig=…&exp=1733330000", "alt": "Descripción de la imagen" }
  ],
  "scheduled_at": null,
  "published_at": null,
  "published_urls": [],
  "rejection_reason": null,
  "failure_reason": null,
  "generated_by": { "model": "claude-…", "cost": { "amount": "0.0123", "currency": "USD" } },
  "history": [
    { "action": "created", "at": "2026-12-04T09:00:00Z", "by": "bot" }
  ],
  "version": 1,
  "created_at": "2026-12-04T09:00:00Z",
  "updated_at": "2026-12-04T09:00:00Z"
}
```

- `channels` solo admite `facebook` e `instagram`.
- `preview_url` es una URL **firmada y temporal** (como máximo 15 minutos) para que el panel muestre la vista previa.
- `history[].by` puede ser `bot` o `panel:{usuario}`; el usuario lo envía el panel (ver §6.4).

### 6.2 `GET /api/v1/publications`

Filtros: `status` (lista; por defecto `pending_review`), `brand`, `channel`, `since` y `until` (por `created_at`), `limit` y `cursor`. Orden: `created_at` ascendente para `pending_review` (la más antigua primero) y descendente para los demás estados.

### 6.3 `GET /api/v1/publications/{id}`

Devuelve el objeto completo.

### 6.4 Acciones

Todas exigen `If-Match` e `Idempotency-Key`, y aceptan la cabecera `X-Panel-User` con el nombre del usuario del panel que actúa, que el robot guarda en `history`.

| Acción | Ruta | Cuerpo | Estados de partida | Estado final |
|---|---|---|---|---|
| Aprobar | `POST /api/v1/publications/{id}/approve` | `{}` | `pending_review` | `published` (se publica ya) |
| Programar | `POST /api/v1/publications/{id}/schedule` | `{ "scheduled_at": "2026-12-06T13:00:00Z" }` | `pending_review`, `scheduled`, `failed` | `scheduled` |
| Editar | `PATCH /api/v1/publications/{id}` | `{ "text": "...", "channels": ["instagram"], "media": [...] }` | `pending_review`, `scheduled`, `failed` | sin cambio |
| Rechazar | `POST /api/v1/publications/{id}/reject` | `{ "reason": "No encaja con la marca." }` | `pending_review`, `scheduled` | `rejected` |

Reglas:

- **Aprobar** publica en el momento. Si Meta rechaza la publicación, el estado pasa a `failed` con `failure_reason` y la respuesta es `502 upstream_error`.
- **Programar**: `scheduled_at` debe ser al menos 10 minutos posterior a la hora actual y como máximo 75 días después. Volver a programar una publicación `scheduled` cambia su fecha.
- **Editar** solo cambia los campos enviados. `text` tiene entre 1 y 2200 caracteres. En `media` se pueden quitar elementos o reordenarlos, pero no añadir archivos nuevos en esta versión.
- **Rechazar**: `reason` es opcional, de hasta 500 caracteres.
- Cualquier acción sobre un estado no permitido responde `409 invalid_state`.

Todas responden `200` con la publicación actualizada.

---

## 7. Métricas

### 7.1 `GET /api/v1/metrics/prospects`

Parámetros:

- `from` y `to`: fechas `AAAA-MM-DD`, ambas incluidas. Rango máximo de 366 días. Por defecto, los últimos 30 días.
- `group_by`: `sector`, `source` o `sector,source`.
- `tz`: zona horaria IANA para cortar los días. Por defecto `America/Asuncion`.
- También acepta los filtros `brand`, `sector` y `source`.

```json
{
  "ok": true,
  "data": {
    "from": "2026-11-05",
    "to": "2026-12-04",
    "tz": "America/Asuncion",
    "group_by": ["sector", "source"],
    "totals": {
      "prospects_new": 42,
      "conversations": 51,
      "messages_inbound": 380,
      "messages_outbound_bot": 344,
      "qualified": 12,
      "handed_off": 7,
      "converted": 3,
      "median_first_response_seconds": 6
    },
    "groups": [
      {
        "sector": "talleres_mecanicos",
        "source": "whatsapp",
        "prospects_new": 10,
        "conversations": 12,
        "messages_inbound": 95,
        "messages_outbound_bot": 88,
        "qualified": 4,
        "handed_off": 2,
        "converted": 1,
        "median_first_response_seconds": 5
      }
    ]
  },
  "meta": { "request_id": "req_01JEXAMPLE" }
}
```

- Los prospectos sin sector se agrupan con `"sector": null`.
- `qualified`, `handed_off` y `converted` cuentan los prospectos que **llegaron** a ese estado dentro del rango.

### 7.2 `GET /api/v1/metrics/ai-spend`

Gasto del proveedor de IA. Parámetros: `from`, `to` y `tz` (como en §7.1), y `group_by`, que admite `day`, `model`, `feature`, `brand`, `sector` y `source`, uno o varios separados por comas.

```json
{
  "ok": true,
  "data": {
    "from": "2026-11-05",
    "to": "2026-12-04",
    "tz": "America/Asuncion",
    "provider": "anthropic",
    "group_by": ["day", "feature"],
    "totals": {
      "requests": 1210,
      "input_tokens": 2104330,
      "output_tokens": 301220,
      "cache_read_tokens": 950000,
      "cache_write_tokens": 120000,
      "cost": { "amount": "18.4521", "currency": "USD" }
    },
    "groups": [
      {
        "day": "2026-12-04",
        "feature": "conversation_reply",
        "requests": 40,
        "input_tokens": 70100,
        "output_tokens": 9800,
        "cache_read_tokens": 31000,
        "cache_write_tokens": 4000,
        "cost": { "amount": "0.6120", "currency": "USD" }
      }
    ],
    "budget": {
      "monthly_limit": { "amount": "50.0000", "currency": "USD" },
      "month_to_date": { "amount": "6.1200", "currency": "USD" }
    }
  },
  "meta": { "request_id": "req_01JEXAMPLE" }
}
```

- `feature` puede ser `conversation_reply` (respuestas del bot), `publication_draft` (redacción de publicaciones) o `classification` (sector y estado). La lista puede crecer.
- El robot calcula `cost` a partir de los tokens y de la tarifa de cada modelo que tenga configurada. Es una **estimación**, no la factura del proveedor.
- `budget` es `null` si el robot no tiene un límite mensual configurado.

---

## 8. Códigos de estado y de error

| HTTP | `error.code` | Cuándo |
|---|---|---|
| 200 | — | Correcto. |
| 400 | `bad_request` | JSON mal formado o parámetro de consulta con formato no válido. |
| 401 | `unauthorized` | Falta el token o no es válido. |
| 403 | `ip_not_allowed` | La IP de origen no está en la lista. |
| 404 | `not_found` | El recurso no existe (o la ruta no existe). |
| 405 | `method_not_allowed` | Método no admitido en esa ruta. Incluye la cabecera `Allow`. |
| 409 | `invalid_state` | La acción no está permitida en el estado actual. |
| 409 | `version_conflict` | `If-Match` no coincide; incluye `error.current`. |
| 409 | `idempotency_conflict` | `Idempotency-Key` repetida con otro cuerpo. |
| 413 | `payload_too_large` | Cuerpo de más de 64 KiB. |
| 415 | `unsupported_media_type` | Falta `Content-Type: application/json`. |
| 422 | `validation_failed` | Datos con formato correcto pero valores no válidos; detalle en `error.fields`. |
| 428 | `precondition_required` | Falta `If-Match` donde es obligatorio. |
| 429 | `rate_limited` | Límite superado; ver `Retry-After`. |
| 500 | `internal_error` | Error inesperado. Nunca incluye trazas ni datos personales. |
| 502 | `upstream_error` | Meta o el proveedor de IA devolvieron un error. |
| 503 | `unavailable` | Mantenimiento o sobrecarga; puede incluir `Retry-After`. |

Valores de `error.fields`: `required`, `invalid_format`, `invalid_value`, `too_long`, `too_short`, `must_be_future`, `out_of_range`.

`error.message` está en español y sirve para mostrarlo en el panel; el panel decide siempre por `error.code`.

---

## 9. Comportamiento esperado del panel

Esta parte describe cómo se integrará el módulo en este repositorio. Todavía no está construido.

- **Módulo:** `includes/modules/captacion_meta/module.php`, que se activa añadiendo `captacion_meta` a `admin.modules`.
- **Configuración** (en `config.php`, nunca en git):

  ```php
  'captacion_meta' => [
      'base_url' => '',   // https://… del robot, sin barra final
      'token'    => '',   // token Bearer
      'timeout'  => 10,   // segundos
      'sectors'  => [ /* slug => etiqueta; ver §3 */ ],
  ],
  ```

- El panel **no guarda** prospectos, conversaciones ni mensajes en su base de datos: los lee del robot en cada consulta.
- El panel no registra cuerpos de petición o de respuesta del robot. Sí apunta en `admin_audit_log` las acciones (aprobar, programar, editar, rechazar, pausar, reactivar, ver un contacto en claro) con el id del recurso y el `request_id`.
- Las peticiones del panel verifican el certificado TLS del robot y tienen un tiempo de espera de 10 segundos. Si el robot no responde, el módulo muestra el aviso "Robot no disponible" sin romper el resto del panel.

---

## 10. Relación con el centro de bajas

Si el robot envía emails a algún prospecto, antes de cada envío debe consultar la lista de exclusión de guaraniappstore.com con `POST /api/suppressions/check` o `POST /api/suppressions/check-batch`, y obtener los enlaces de baja con `POST /api/tokens/unsubscribe`, como cualquier otro remitente del grupo. Para eso necesita su propio token en `api.tokens` del panel, y su IP en `api.allowed_ips`.

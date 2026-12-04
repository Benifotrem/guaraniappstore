<?php
/**
 * ==========================================================================
 * GUARANI APP STORE · Configuración (EJEMPLO)
 * ==========================================================================
 * 1. Copia este archivo como `config.php` en la RAÍZ del repositorio
 *    (al lado de esta plantilla, fuera de public_html). Nunca se sube a git.
 * 2. Rellena los valores. Genera cada secreto con:
 *        php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
 * 3. Permisos recomendados: chmod 600 config.php
 *
 * AVISO: `security.email_hash_pepper` NO puede cambiarse una vez en
 * producción: todos los hashes de la lista de exclusión dependen de él.
 * Guárdalo también en un gestor de contraseñas.
 * ==========================================================================
 */

return [

    // ----------------------------------------------------------------------
    // Sitio
    // ----------------------------------------------------------------------
    'site' => [
        'url'   => 'https://guaraniappstore.com',   // Sin barra final
        'name'  => 'Guarani App Store',
        'env'   => 'production',                    // production | development
        'debug' => false,                           // Nunca true en producción
        'timezone' => 'America/Asuncion',
    ],

    // ----------------------------------------------------------------------
    // Datos de la empresa (se usan en el aviso legal y en los pies)
    // ----------------------------------------------------------------------
    'company' => [
        'legal_name'     => 'GUARANI APP STORE E.A.S. UNIPERSONAL',
        'ruc'            => '80148826-5',
        'address'        => 'Primera Avenida y Compañía Inmaculada, 9239, Jhugua Guazú, Caraguatay (Cordillera), Paraguay',
        'representative' => 'César Ruzafa Alberola',
        'contact_email'  => 'contacto@guaraniappstore.com',
        'unsubscribe_email' => 'baja@guaraniappstore.com',
        // Objeto social tal como figura en el estatuto (revísalo)
        'purpose'        => 'Desarrollo, licenciamiento y comercialización de software, y prestación de servicios informáticos y de tecnologías de la información.',
    ],

    // ----------------------------------------------------------------------
    // Política de privacidad: proveedores que tratan datos por cuenta de la
    // EAS (encargados). Se muestran tal cual en /privacidad.
    // ----------------------------------------------------------------------
    'privacy' => [
        'processors' => [
            ['name' => 'Brevo (Sendinblue SAS)', 'purpose' => 'Envío de emails transaccionales (confirmaciones de baja y respuestas de contacto) y de comunicaciones a contactos que dieron su consentimiento.', 'location' => 'Francia (Unión Europea)'],
            ['name' => 'Hostinger', 'purpose' => 'Alojamiento de este sitio web, de su base de datos y del centro de bajas.', 'location' => 'Unión Europea'],
            ['name' => 'Google Workspace (Google LLC)', 'purpose' => 'Correo corporativo y buzón de bajas.', 'location' => 'Estados Unidos y otros países donde Google tiene centros de datos'],
            // ['name' => 'Proveedor del servidor de envío de campañas', 'purpose' => '...', 'location' => '...'],
        ],
        'last_updated' => '2026-12-04',
    ],

    // ----------------------------------------------------------------------
    // Base de datos MySQL (hPanel → Bases de datos)
    // ----------------------------------------------------------------------
    'db' => [
        'host'    => 'localhost',
        'name'    => 'u000000000_guarani',
        'user'    => 'u000000000_guarani',
        'pass'    => 'CAMBIAR',
        'charset' => 'utf8mb4',
    ],

    // ----------------------------------------------------------------------
    // Seguridad
    // ----------------------------------------------------------------------
    'security' => [
        // Firma HMAC-SHA256 de los enlaces de baja /baja/{token}.
        // Cambiarla invalida los enlaces ya enviados.
        'unsubscribe_token_key' => 'CAMBIAR_64_HEX',

        // Pepper del email_hash = HMAC-SHA256(email normalizado, pepper).
        // NO CAMBIAR NUNCA una vez en producción.
        'email_hash_pepper'     => 'CAMBIAR_64_HEX',

        // Clave para seudonimizar IPs en los límites de peticiones.
        'ip_hash_key'           => 'CAMBIAR_64_HEX',

        // Caducidad de los enlaces de baja en días (0 = no caducan; recomendado).
        'unsubscribe_token_ttl_days' => 0,

        // Sesión del panel
        'session_name'     => 'gas_admin',
        'session_lifetime' => 7200,   // segundos de inactividad

        // Fuerza bruta del panel
        'login_max_attempts' => 5,     // por usuario antes de bloquear
        'login_lockout'      => 1800,  // segundos de bloqueo
        'login_ip_max_per_15min' => 20,

    ],

    // ----------------------------------------------------------------------
    // API para el worker de campañas (otro servidor)
    // ----------------------------------------------------------------------
    'api' => [
        // Tokens Bearer válidos (nombre => token). Usa uno por cliente.
        'tokens' => [
            'worker' => 'CAMBIAR_64_HEX',
        ],
        // IPs permitidas (vacío = cualquiera con token válido).
        'allowed_ips' => [
            // '203.0.113.10',
        ],
        // Límites de peticiones por token y minuto
        'rate_limits' => [
            'check'        => 600,
            'check_batch'  => 30,
            'tokens'       => 60,
        ],
        'batch_max' => 1000,   // emails máximos por petición de lote
    ],

    // ----------------------------------------------------------------------
    // Lista de exclusión
    // ----------------------------------------------------------------------
    'suppression' => [
        // global    → una baja de cualquier marca excluye de TODAS las marcas
        //             de la EAS y de las sociedades del grupo (recomendado).
        // per_brand → la baja solo excluye de la marca del enlace.
        //             (Las quejas de spam y rebotes siempre son globales.)
        'mode' => 'global',
    ],

    // ----------------------------------------------------------------------
    // Marcas y sociedades del grupo
    // Añadir una nueva = añadir una entrada aquí (y su logo si se quiere).
    // El slug (minúsculas, sin espacios, máx. 32) es el valor que se guarda en la base de datos.
    // ----------------------------------------------------------------------
    'brands' => [
        'digamelo' => [
            'name'     => 'Dígamelo',
            'type'     => 'brand',            // brand | group_company
            'active'   => true,               // visible en la web y aceptada en tokens
            'url'      => 'https://digamelo.pro',
            'sender'   => 'digamelo@teinforma.pro',
            'tagline'  => 'Automatización de WhatsApp para profesionales y negocios.',
            'description' => 'Dígamelo responde, agenda y da seguimiento a sus clientes por WhatsApp de forma automática, para que ningún mensaje quede sin respuesta aunque usted esté ocupado.',
            'audience' => ['Profesionales independientes: médicos, odontólogos, abogados, escribanos', 'Comercios y negocios de servicios', 'Equipos de atención al cliente y ventas'],
            'features' => ['Respuestas automáticas a las consultas frecuentes', 'Agenda de turnos y recordatorios', 'Derivación a una persona cuando hace falta', 'Historial ordenado de cada conversación'],
        ],
        'virusyry' => [
            'name'     => 'ViruSyry',
            'type'     => 'brand',
            'active'   => true,
            'url'      => 'https://virusyry.pro',
            'sender'   => 'virusyry@teinforma.pro',
            'tagline'  => 'La solución para estudios contables.',
            'description' => 'ViruSyry ordena el trabajo diario del estudio contable: clientes, documentación, vencimientos y comunicación, en un solo lugar.',
            'audience' => ['Estudios contables', 'Contadores independientes', 'Departamentos de contabilidad de empresas'],
            'features' => ['Control de vencimientos y obligaciones de cada cliente', 'Recepción y orden de la documentación', 'Comunicación con los clientes desde un mismo lugar', 'Seguimiento del estado de cada trabajo'],
        ],
        'poivy' => [
            'name'     => 'Poivy Network',
            'type'     => 'group_company',    // sociedad participada al 75 %
            'active'   => false,              // activar cuando esté constituida
            'url'      => '',
            'sender'   => '',
            'tagline'  => '',
            'description' => '',
            'audience' => [],
            'features' => [],
        ],
    ],

    // ----------------------------------------------------------------------
    // Brevo (OPCIONAL). Si api_key está vacío, no se envían emails
    // transaccionales y el webhook queda desactivado. El centro de bajas
    // funciona igual sin Brevo.
    // ----------------------------------------------------------------------
    'brevo' => [
        'api_key'      => '',
        'sender_email' => 'no-reply@guaraniappstore.com',
        'sender_name'  => 'Guarani App Store',
        // Webhook: POST /api/brevo/webhook
        'webhook_enabled' => false,
        'webhook_secret'  => 'CAMBIAR_64_HEX',
        // Brevo lo envía en la cabecera configurada o como ?secret= en la URL.
        'webhook_header'  => 'X-Webhook-Secret',
    ],

    // ----------------------------------------------------------------------
    // Buzón de bajas (IMAP de Google Workspace)
    // ----------------------------------------------------------------------
    'imap' => [
        'enabled'        => false,
        'host'           => 'imap.gmail.com',
        'port'           => 993,
        'user'           => 'admin@guaraniappstore.com',
        'app_password'   => '',            // Contraseña de aplicación de Google (16 caracteres)
        'mailbox'        => 'INBOX',
        'target_address' => 'baja@guaraniappstore.com',
        'processed_label'=> 'Bajas procesadas',
        'max_per_run'    => 50,
    ],

    // ----------------------------------------------------------------------
    // Registros y conservación
    // ----------------------------------------------------------------------
    'logs' => [
        'path'                 => __DIR__ . '/logs',
        'events_retention_days'=> 730,   // suppression_events
        'cron_retention_days'  => 90,    // cron_runs
        'file_retention_days'  => 90,    // logs/*.log
    ],

    // ----------------------------------------------------------------------
    // Panel de administración: módulos activos, en orden de menú.
    // Cada módulo vive en includes/modules/{id}/module.php
    // ----------------------------------------------------------------------
    'admin' => [
        'modules' => ['resumen', 'bajas', 'eventos', 'perfil'],
    ],
];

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
        // Objeto social: literal del artículo cuarto del estatuto.
        'purpose'        => 'La E.A.S. tendrá por objeto principal 62090 - OTRAS ACTIVIDADES DE TECNOLOGÍA DE LA INFORMACIÓN Y SERVICIOS INFORMÁTICOS y por objeto secundario 62020 - ACTIVIDADES DE CONSULTORÍA Y GESTIÓN DE SERVICIOS INFORMÁTICOS. O podrá realizar todo tipo de actividades civiles y comerciales lícitas.',
    ],

    // ----------------------------------------------------------------------
    // Política de privacidad: proveedores que tratan datos por cuenta de la
    // EAS (encargados). Se muestran tal cual en /privacidad.
    // ----------------------------------------------------------------------
    'privacy' => [
        'processors' => [
            ['name' => 'Hostinger', 'purpose' => 'Alojamiento de este sitio web, de su base de datos y del centro de bajas; servidor del robot de captación; correo de envío de los avisos.', 'location' => 'Web: Brasil. Copias de seguridad: Estados Unidos (Carolina del Norte). Servidor del robot de captación: Alemania (Unión Europea).'],
            ['name' => 'Google Workspace (Google LLC)', 'purpose' => 'Correo corporativo y buzón de bajas.', 'location' => 'Centros de datos de Google en Estados Unidos y otros países.'],
            ['name' => 'Meta Platforms', 'purpose' => 'Facebook, Instagram y WhatsApp, canales por los que nos escriben los interesados.', 'location' => ''],
            ['name' => 'Anthropic', 'purpose' => 'Proveedor de inteligencia artificial.', 'location' => 'Estados Unidos.'],
        ],
        // Servidores de las marcas (se muestra en la política de privacidad)
        'brand_servers_location' => 'Brasil',
        // Plazos de conservación
        'retention' => [
            'prospects' => '12 meses desde su obtención o hasta la baja, lo que ocurra antes.',
            'suppression' => 'De forma indefinida, solo la huella criptográfica con clave, para no volver a contactar.',
            'contact'   => '12 meses desde el último contacto. Si la persona se hace cliente, el plazo que exija la normativa fiscal.',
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

        // Cifrado (AES-256-GCM) de los secretos TOTP del 2FA en la base de datos.
        // Cambiarla obliga a reactivar el 2FA de todos los administradores.
        'totp_key'              => 'CAMBIAR_64_HEX',

        // Sesión del panel
        'session_name'     => 'gas_admin',
        'session_lifetime' => 7200,   // segundos de inactividad
        'session_absolute' => 43200,  // duración máxima de una sesión (12 h)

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
            // Fuente: README de Dígamelo
            'description' => 'Plataforma para automatizar WhatsApp con un Asistente IA que responde a tus clientes usando tu catálogo y tus preguntas frecuentes. Entiende texto, audios, imágenes y PDF, y se conecta por código QR o por la API oficial de Meta (WhatsApp Cloud API).',
            'audience' => [
                'Profesionales que dan turnos o citas',
                'Negocios que atienden a sus clientes por WhatsApp',
                'Dueños de negocio que quieren gestionar lo esencial desde el celular',
            ],
            'features' => [
                'Asistente IA que responde por WhatsApp con tu catálogo y tus preguntas frecuentes',
                'Entiende audios, imágenes y PDF',
                'Conexión por código QR o por la API oficial de Meta',
                'Turnos: el asistente consulta horarios reales, reserva, reprograma o anula por WhatsApp',
                'Invitación de calendario (.ics) para el negocio y el cliente al confirmar un turno',
                'Pausa del bot por contacto para responder vos mismo desde tu WhatsApp',
                'Historial de conversaciones y catálogo con importación desde CSV o Excel',
                'Avisos de reservas e informes desde Telegram',
            ],
        ],
        'virusyry' => [
            'name'     => 'ViruSyry',
            'type'     => 'brand',
            'active'   => true,
            'url'      => 'https://virusyry.pro',
            'sender'   => 'virusyry@teinforma.pro',
            'tagline'  => 'Automatización de la gestión tributaria para estudios contables y pymes de Paraguay.',
            // Fuente: README de ViruSyry
            'description' => 'Plataforma que automatiza la gestión tributaria en Paraguay: lee los comprobantes que envían los clientes, verifica el IVA y el RUC, y genera los reportes RG90 para Marangatu, en PDF y en Excel.',
            'audience' => [
                'Estudios contables, con su titular y sus colaboradores',
                'Pymes paraguayas',
                'Clientes de los estudios (empresas o personas físicas), que envían sus comprobantes por Telegram o WhatsApp',
            ],
            'features' => [
                'Recepción de facturas en foto, PDF o XML por WhatsApp y Telegram',
                'Lectura de comprobantes con OCR e IA, priorizando los datos legales de SIFEN/Ekuatia',
                'Facturas electrónicas SIFEN siempre gratuitas e ilimitadas',
                'Verificación de coherencia del IVA y corrección automática del dígito verificador del RUC',
                'Reportes RG90 para Marangatu en .txt, PDF y Excel',
                'Categorización de cada factura para la Renta (IRP/IRE)',
                'Archivo legal anual con integridad SHA-256 para auditorías de la DNIT',
                'Colaboradores con acceso solo a los clientes que tienen asignados',
                'Mini App de Telegram para que el cliente consulte su saldo, su IVA y sus pendientes',
            ],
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
    // Correo saliente (SMTP autenticado de Hostinger). Confirmaciones de
    // baja y avisos del formulario de contacto. Nunca se usa mail().
    // enabled = false → no se envía nada (el centro de bajas funciona igual).
    // ----------------------------------------------------------------------
    'mail' => [
        'enabled'    => false,
        'host'       => 'smtp.hostinger.com',
        'port'       => 465,
        'encryption' => 'ssl',            // ssl (465) | tls (587, STARTTLS)
        'username'   => 'avisos@teinforma.pro',
        'password'   => '',
        'from_email' => 'avisos@teinforma.pro',
        'from_name'  => 'Guarani App Store',
        'reply_to'   => 'contacto@guaraniappstore.com',
        'timeout'    => 15,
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
        'audit_retention_days' => 730,   // admin_audit_log
    ],

    // ----------------------------------------------------------------------
    // Módulo futuro "Captación Meta" (robot externo; ver docs/api-captacion-meta.md).
    // Para activarlo: crear includes/modules/captacion_meta/ y añadir
    // 'captacion_meta' a admin.modules.
    // ----------------------------------------------------------------------
    'captacion_meta' => [
        'base_url' => '',   // https://… del robot, sin barra final
        'token'    => '',   // token Bearer que acepta el robot
        'timeout'  => 10,   // segundos
        // Sectores (slug => etiqueta). Lista inicial ampliable: el robot debe
        // usar los mismos slugs. Para añadir uno, se añade aquí y en el robot.
        'sectors'  => [
            'odontologia'           => 'Odontología',
            'salud'                 => 'Clínicas y consultorios de salud',
            'talleres_mecanicos'    => 'Talleres mecánicos',
            'barberias_peluquerias' => 'Barberías y peluquerías',
            'comercios_servicios'   => 'Comercios y servicios',
        ],
    ],

    // ----------------------------------------------------------------------
    // Panel de administración: módulos activos, en orden de menú.
    // Cada módulo vive en includes/modules/{id}/module.php
    // ----------------------------------------------------------------------
    'admin' => [
        'modules' => ['resumen', 'bajas', 'eventos', 'perfil'],
    ],
];

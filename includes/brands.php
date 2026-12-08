<?php
/**
 * Fichas públicas de las marcas y sociedades del grupo.
 * Añadir una marca = añadir una entrada aquí. El slug (minúsculas, sin espacios,
 * máx. 32) es el valor que se guarda en la base de datos y la ruta de su página.
 * Cada texto debe salir del README de la marca: no se inventa nada.
 * config.php → brands puede sobrescribir campos de una ficha en un servidor.
 */
return [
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
        // Capturas de las páginas públicas de la marca (assets/img/marcas/digamelo/)
        'screenshots' => [
            ['file' => 'inicio.webp', 'width' => 1440, 'height' => 900, 'alt' => 'Portada de digamelo.pro con un ejemplo de chat en el que el asistente responde una nota de voz y un PDF'],
            ['file' => 'pasos.webp', 'width' => 1440, 'height' => 707, 'alt' => 'Sección «Empezá en 4 pasos» de digamelo.pro'],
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
        // Capturas de las páginas públicas de la marca (assets/img/marcas/virusyry/)
        'screenshots' => [
            ['file' => 'inicio.webp', 'width' => 1440, 'height' => 900, 'alt' => 'Portada de virusyry.pro'],
            ['file' => 'numero.webp', 'width' => 1440, 'height' => 905, 'alt' => 'Sección «Un Solo Número. Todos tus Clientes.» de virusyry.pro'],
            ['file' => 'panel.webp', 'width' => 1440, 'height' => 801, 'alt' => 'Sección «Tu Panel de Paz Mental» de virusyry.pro con un panel de demostración'],
        ],
    ],
    'autodiagnosis' => [
        'name'     => 'AutoDiagnosis',
        'type'     => 'brand',
        'active'   => true,
        'url'      => 'https://autodiagnosis.pro',
        'sender'   => 'autodiagnosis@teinforma.pro',
        'tagline'  => 'Diagnóstico vehicular con IA para el mercado automotriz paraguayo.',
        // Fuente: README de AutoDiagnosis
        'description' => 'Aplicación web en la que describís los síntomas de tu vehículo y recibís un diagnóstico técnico preliminar generado por inteligencia artificial, con costos estimados en guaraníes. Incluye un verificador de seguridad vehicular con consultas oficiales, el historial de vehículos japoneses importados (CAR VX) y video-soluciones de reparación.',
        'audience' => [
            'Personas que quieren un diagnóstico preliminar de su vehículo',
            'Talleres, playas, aseguradoras e importadores, con su ficha de sponsor',
        ],
        'features' => [
            'Diagnóstico con IA a partir de la marca, el modelo, el año, los síntomas y, si los tenés, los códigos OBDII/DTC',
            'Causas probables, gravedad, piezas a revisar, consejo inmediato y costos estimados en guaraníes',
            'Pedido opcional de presupuestos de talleres después del diagnóstico',
            'Verificador por chapa: estado de robo en la Policía Nacional y multas en la Patrulla Caminera',
            'Historial de vehículos japoneses importados (CAR VX): accidentes, kilometraje real y subastas',
            'Reportes de vehículo por chapa o chasis, preparados por gestores y descargables en PDF',
            'Video-soluciones de reparación según los códigos DTC',
            'Modelos de vehículos del mercado paraguayo',
            'Escáner OBD2 Bluetooth a la venta, con compra por WhatsApp',
        ],
        // Capturas de las páginas públicas de la marca (assets/img/marcas/autodiagnosis/)
        'screenshots' => [
            ['file' => 'inicio.webp', 'width' => 1440, 'height' => 900, 'alt' => 'Portada de autodiagnosis.pro'],
            ['file' => 'ecosistema.webp', 'width' => 1280, 'height' => 1039, 'alt' => 'Sección «¿Cómo funciona el Ecosistema AutoDiagnosis?» de autodiagnosis.pro'],
            ['file' => 'fuentes.webp', 'width' => 1280, 'height' => 584, 'alt' => 'Sección «Datos certificados» de autodiagnosis.pro con sus cuatro fuentes'],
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

];

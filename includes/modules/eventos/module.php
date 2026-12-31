<?php
/** Módulo Eventos: registro de eventos de baja (sin emails) con filtros y exportación CSV. */
return [
    'title'  => 'Eventos',
    'menu'   => [['label' => 'Eventos', 'path' => '/eventos']],
    'routes' => [
        [['GET', 'HEAD'], '/eventos', 'controllers/index.php'],
        ['POST', '/eventos/exportar', 'controllers/export.php'],
    ],
];

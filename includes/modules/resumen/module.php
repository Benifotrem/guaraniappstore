<?php
/** Módulo Resumen: estadísticas de la lista de exclusión y estado de las tareas programadas. */
return [
    'title'  => 'Resumen',
    'menu'   => [['label' => 'Resumen', 'path' => '/resumen']],
    'routes' => [
        [['GET', 'HEAD'], '/resumen', 'controllers/index.php'],
    ],
];

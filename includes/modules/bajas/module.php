<?php
/**
 * Módulo Bajas: listado filtrable de la lista de exclusión (solo huellas),
 * comprobación de una dirección, baja manual y exportación CSV.
 * No hay opción de borrar bajas desde el panel.
 */
return [
    'title'  => 'Bajas',
    'menu'   => [['label' => 'Bajas', 'path' => '/bajas']],
    'routes' => [
        [['GET', 'HEAD'], '/bajas', 'controllers/index.php'],
        ['POST', '/bajas/consultar', 'controllers/lookup.php'],
        ['POST', '/bajas/nueva', 'controllers/create.php'],
        ['POST', '/bajas/exportar', 'controllers/export.php'],
    ],
];

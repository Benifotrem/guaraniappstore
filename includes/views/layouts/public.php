<?php
/** Layout público: cabecera + contenido + pie. Recibe $content y, opcionalmente, $page_title, $page_description, $noindex. */
require INCLUDES_PATH . '/views/landing/header.php';
echo $content;
require INCLUDES_PATH . '/views/landing/footer.php';

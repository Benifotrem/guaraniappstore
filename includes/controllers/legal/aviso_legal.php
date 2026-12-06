<?php
View::render('legal/aviso_legal', [
    'page_title' => 'Aviso legal',
    'co'         => (array) Config::get('company', []),
]);

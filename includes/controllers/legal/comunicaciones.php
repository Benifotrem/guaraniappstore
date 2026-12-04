<?php
View::render('legal/comunicaciones', [
    'page_title' => 'Comunicaciones comerciales',
    'co'         => (array) Config::get('company', []),
]);

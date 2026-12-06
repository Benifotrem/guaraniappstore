<?php
View::render('legal/privacidad', [
    'page_title' => 'Política de privacidad',
    'co'         => (array) Config::get('company', []),
]);

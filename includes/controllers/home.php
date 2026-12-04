<?php
View::render('pages/home', [
    'brands' => Brands::active(),
]);

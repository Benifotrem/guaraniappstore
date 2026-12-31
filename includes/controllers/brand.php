<?php
/** @var string $slug */
$brand = Brands::get($slug);
if ($brand === null || empty($brand['active'])) {
    render_error(404);
    return;
}
View::render('pages/brand', [
    'brand'            => $brand,
    'page_title'       => $brand['name'],
    'page_description' => $brand['name'] . ': ' . ($brand['tagline'] ?? ''),
]);

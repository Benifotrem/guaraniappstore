<?php /** Paginación. Espera $page, $pages, $filters y la ruta actual. */ ?>
<?php if ($pages > 1): ?>
<nav class="pagination" aria-label="Páginas">
    <?php if ($page > 1): ?><a href="<?= e(Http::path() . AdminUi::query($filters + ['page' => $page - 1])) ?>">« Anterior</a><?php endif; ?>
    <span>Página <?= $page ?> de <?= $pages ?></span>
    <?php if ($page < $pages): ?><a href="<?= e(Http::path() . AdminUi::query($filters + ['page' => $page + 1])) ?>">Siguiente »</a><?php endif; ?>
</nav>
<?php endif; ?>

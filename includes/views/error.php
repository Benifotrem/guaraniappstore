<section class="section error-page">
    <div class="container text-center">
        <p class="error-code"><?= (int) $status ?></p>
        <h1 class="mb-2"><?= e($title) ?></h1>
        <?php if (!empty($message)): ?><p class="mb-4"><?= e($message) ?></p><?php endif; ?>
        <a href="<?= e(url()) ?>" class="btn btn-primary">Volver al inicio</a>
    </div>
</section>

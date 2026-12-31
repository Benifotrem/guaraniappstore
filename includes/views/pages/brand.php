<?php $host = !empty($brand['url']) ? parse_url($brand['url'], PHP_URL_HOST) : null; ?>
<section class="hero-section hero-simple">
    <div class="container">
        <div class="hero-content">
            <div>
                <span class="hero-eyebrow">Una marca de Guarani App Store</span>
                <h1 class="hero-title"><?= e($brand['name']) ?></h1>
                <p class="hero-description"><?= e($brand['tagline'] ?? '') ?></p>
                <p class="hero-description">Proyecto en fase de validación: hoy no cobramos por él ni tiene pasarela de pago.</p>
                <?php if ($host): ?>
                    <div class="hero-buttons">
                        <a href="<?= e($brand['url']) ?>" class="btn btn-light btn-lg" rel="noopener" target="_blank">Ir a <?= e($host) ?></a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if (!empty($brand['description'])): ?>
            <div class="section-header text-center">
                <h2 class="section-title">Qué hace</h2>
                <p class="section-description"><?= e($brand['description']) ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($brand['screenshots'])): ?>
            <div class="brand-shots">
                <?php foreach ($brand['screenshots'] as $i => $shot): ?>
                    <?php $src = asset('img/marcas/' . $brand['slug'] . '/' . $shot['file']); ?>
                    <figure class="brand-shot">
                        <a href="<?= e($src) ?>" target="_blank" rel="noopener">
                            <img src="<?= e($src) ?>" alt="<?= e($shot['alt'] ?? '') ?>"
                                 width="<?= (int) ($shot['width'] ?? 0) ?>" height="<?= (int) ($shot['height'] ?? 0) ?>"
                                 <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
                        </a>
                        <figcaption><?= e($shot['alt'] ?? '') ?></figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="two-cols">
            <?php if (!empty($brand['features'])): ?>
                <div class="card">
                    <div class="card-body">
                        <h3 class="mb-3">Funcionalidades</h3>
                        <ul class="check-list">
                            <?php foreach ($brand['features'] as $f): ?><li><?= e($f) ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>
            <?php if (!empty($brand['audience'])): ?>
                <div class="card">
                    <div class="card-body">
                        <h3 class="mb-3">A quién va dirigida</h3>
                        <ul class="check-list">
                            <?php foreach ($brand['audience'] as $a): ?><li><?= e($a) ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="cta-section bg-guarani-gradient-dark text-center">
    <div class="container">
        <h2 class="cta-title">Conocé <?= e($brand['name']) ?></h2>
        <p class="cta-description text-white">Más información en su sitio web.</p>
        <div class="cta-buttons">
            <?php if ($host): ?>
                <a href="<?= e($brand['url']) ?>" class="btn btn-light btn-lg" rel="noopener" target="_blank">Visitar <?= e($host) ?></a>
            <?php endif; ?>
            <a href="<?= e(url('contacto')) ?>" class="btn btn-outline-light btn-lg">Consultar</a>
        </div>
        <?php if (!empty($brand['sender'])): ?>
            <p class="mt-4 text-white">Las comunicaciones de <?= e($brand['name']) ?> se envían desde <strong><?= e($brand['sender']) ?></strong>.
                <a class="text-white" href="<?= e(url('comunicaciones')) ?>">Más información y baja</a>.</p>
        <?php endif; ?>
    </div>
</section>

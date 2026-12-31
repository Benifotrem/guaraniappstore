<section class="hero-section hero-simple">
    <div class="container">
        <div class="hero-content">
            <div>
                <span class="hero-eyebrow">Software hecho en Paraguay</span>
                <h1 class="hero-title">Software y servicios informáticos desde Paraguay</h1>
                <p class="hero-description">
                    Somos Guarani App Store, una empresa paraguaya de software y servicios informáticos.
                    Desarrollamos <?= e(list_es(array_column($brands, 'name'))) ?>, proyectos propios en fase de validación.
                </p>
                <div class="hero-buttons">
                    <a href="#marcas" class="btn btn-light btn-lg">Conocé nuestras marcas</a>
                    <a href="<?= e(url('contacto')) ?>" class="btn btn-outline-light btn-lg">Contacto</a>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section" id="quienes-somos">
    <div class="container">
        <div class="section-header text-center">
            <h2 class="section-title">Quiénes somos</h2>
            <p class="section-description">
                <?= e(Config::get('company.legal_name')) ?> (RUC <?= e(Config::get('company.ruc')) ?>) es una empresa paraguaya
                de software y servicios informáticos, con domicilio en <?= e(Config::get('company.address')) ?>.
            </p>
        </div>
    </div>
</section>

<section class="section bg-guarani-light" id="marcas">
    <div class="container">
        <div class="section-header text-center">
            <h2 class="section-title">Nuestras marcas</h2>
            <p class="section-description">Proyectos en fase de validación: hoy no cobramos por ellos ni tienen pasarela de pago.</p>
        </div>
        <div class="brand-grid">
            <?php foreach ($brands as $slug => $b): ?>
                <article class="card brand-card">
                    <div class="card-body">
                        <div class="brand-badge" aria-hidden="true"><?= e(mb_substr($b['name'], 0, 1)) ?></div>
                        <h3><?= e($b['name']) ?></h3>
                        <?php if (!empty($b['url'])): ?>
                            <span class="brand-domain"><?= e(parse_url($b['url'], PHP_URL_HOST)) ?></span>
                        <?php endif; ?>
                        <p><?= e($b['tagline'] ?? '') ?></p>
                        <div class="brand-actions">
                            <a href="<?= e(url($slug)) ?>" class="btn btn-primary">Ver más</a>
                            <?php if (!empty($b['url'])): ?>
                                <a href="<?= e($b['url']) ?>" class="btn btn-outline" rel="noopener" target="_blank">Ir a <?= e(parse_url($b['url'], PHP_URL_HOST)) ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="cta-section bg-guarani-gradient-dark text-center">
    <div class="container">
        <h2 class="cta-title">¿Hablamos?</h2>
        <p class="cta-description text-white">Escribinos a <?= e(Config::get('company.contact_email')) ?> o usá el formulario de contacto.</p>
        <div class="cta-buttons">
            <a href="<?= e(url('contacto')) ?>" class="btn btn-light btn-lg">Ir al formulario</a>
        </div>
    </div>
</section>

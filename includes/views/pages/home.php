<section class="hero-section hero-simple">
    <div class="container">
        <div class="hero-content">
            <div>
                <span class="hero-eyebrow">Software hecho en Paraguay</span>
                <h1 class="hero-title">Tecnología práctica para que los negocios paraguayos trabajen mejor</h1>
                <p class="hero-description">
                    Somos Guarani App Store, una empresa paraguaya de software y servicios informáticos.
                    Creamos herramientas sencillas que resuelven problemas concretos del día a día
                    de profesionales, comercios y estudios.
                </p>
                <div class="hero-buttons">
                    <a href="#marcas" class="btn btn-light btn-lg">Conocer nuestras marcas</a>
                    <a href="<?= e(url('contacto')) ?>" class="btn btn-outline-light btn-lg">Contactar</a>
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
                <?= e(Config::get('company.legal_name')) ?> es una empresa constituida en Paraguay que desarrolla
                y comercializa soluciones de software para empresas y profesionales.
            </p>
        </div>
        <div class="value-grid">
            <div class="value-item">
                <h3>Cercanía</h3>
                <p>Conocemos la realidad de los negocios paraguayos y diseñamos pensando en ella.</p>
            </div>
            <div class="value-item">
                <h3>Soluciones concretas</h3>
                <p>Cada marca resuelve un problema específico, sin complicaciones innecesarias.</p>
            </div>
            <div class="value-item">
                <h3>Transparencia</h3>
                <p>Comunicaciones claras, datos mínimos y baja inmediata cuando usted lo pida.</p>
            </div>
        </div>
    </div>
</section>

<section class="section bg-guarani-light" id="marcas">
    <div class="container">
        <div class="section-header text-center">
            <h2 class="section-title">Nuestras marcas</h2>
            <p class="section-description">Productos desarrollados y comercializados por Guarani App Store.</p>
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
        <p class="cta-description text-white">Cuéntenos qué necesita su negocio y le respondemos a la brevedad.</p>
        <div class="cta-buttons">
            <a href="<?= e(url('contacto')) ?>" class="btn btn-light btn-lg">Escribirnos</a>
        </div>
    </div>
</section>

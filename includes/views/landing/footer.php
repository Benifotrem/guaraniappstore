<?php
$co = (array) Config::get('company', []);
?>
    </main>
    <footer class="site-footer bg-guarani-dark">
        <div class="container">
            <div class="footer-content">
                <div class="footer-column">
                    <h2 class="footer-title"><?= e(Config::get('site.name')) ?></h2>
                    <p class="footer-text">
                        Empresa paraguaya de software y servicios informáticos.
                    </p>
                    <p class="footer-text">
                        <?= e($co['legal_name'] ?? '') ?><br>
                        RUC <?= e($co['ruc'] ?? '') ?>
                    </p>
                </div>

                <div class="footer-column">
                    <h2 class="footer-title">Marcas</h2>
                    <ul class="footer-links">
                        <?php foreach (Brands::active() as $slug => $b): ?>
                            <li><a href="<?= e(url($slug)) ?>"><?= e($b['name']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="footer-column">
                    <h2 class="footer-title">Información legal</h2>
                    <ul class="footer-links">
                        <li><a href="<?= e(url('aviso-legal')) ?>">Aviso legal</a></li>
                        <li><a href="<?= e(url('privacidad')) ?>">Política de privacidad</a></li>
                        <li><a href="<?= e(url('comunicaciones')) ?>">Comunicaciones comerciales</a></li>
                        <li><a href="<?= e(url('comunicaciones#baja')) ?>">Baja de comunicaciones</a></li>
                    </ul>
                </div>

                <div class="footer-column">
                    <h2 class="footer-title">Contacto</h2>
                    <ul class="footer-contact">
                        <li><a href="mailto:<?= e($co['contact_email'] ?? '') ?>"><?= e($co['contact_email'] ?? '') ?></a></li>
                        <li><?= e($co['address'] ?? '') ?></li>
                    </ul>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> <?= e($co['legal_name'] ?? '') ?>. Todos los derechos reservados.</p>
                <p class="footer-tech">Hecho en Paraguay</p>
            </div>
        </div>
    </footer>
    <script src="<?= e(asset('js/main.js')) ?>" defer></script>
</body>
</html>

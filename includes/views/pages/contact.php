<section class="section">
    <div class="container">
        <div class="section-header text-center">
            <h1 class="section-title">Contacto</h1>
            <p class="section-description">
                Escríbanos a <a href="mailto:<?= e($to) ?>"><?= e($to) ?></a> o use este formulario.
                Le respondemos a la brevedad.
            </p>
        </div>

        <div class="card form-card">
            <div class="card-body">
                <?php if ($sent): ?>
                    <div class="alert alert-success" role="status">
                        <p><strong>¡Gracias!</strong> Recibimos su mensaje y le responderemos lo antes posible.</p>
                    </div>
                <?php endif; ?>
                <?php if ($errors): ?>
                    <div class="alert alert-error" role="alert">
                        <?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= e(url('contacto')) ?>" data-once novalidate>
                    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                    <div class="hp-field" aria-hidden="true">
                        <label for="website">No complete este campo</label>
                        <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="nombre">Nombre *</label>
                        <input class="form-input" type="text" id="nombre" name="nombre" maxlength="100" required autocomplete="name" value="<?= e($old['nombre']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="email">Email *</label>
                        <input class="form-input" type="email" id="email" name="email" maxlength="190" required autocomplete="email" value="<?= e($old['email']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="empresa">Empresa</label>
                        <input class="form-input" type="text" id="empresa" name="empresa" maxlength="150" autocomplete="organization" value="<?= e($old['empresa']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="mensaje">Mensaje *</label>
                        <textarea class="form-textarea" id="mensaje" name="mensaje" rows="6" minlength="10" maxlength="5000" required><?= e($old['mensaje']) ?></textarea>
                    </div>
                    <div class="form-group form-check">
                        <input type="checkbox" id="privacidad" name="privacidad" value="1" required>
                        <label for="privacidad">
                            He leído la <a href="<?= e(url('privacidad')) ?>">política de privacidad</a>. Sus datos se usan solo para responder a su consulta.
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg w-full">Enviar mensaje</button>
                </form>
            </div>
        </div>
    </div>
</section>

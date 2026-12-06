<section class="section">
    <div class="container">
        <div class="card unsubscribe-box">
            <div class="card-body">
                <?php if ($state === 'invalid'): ?>
                    <h1>Enlace de baja no válido</h1>
                    <p>El enlace está incompleto o fue modificado. Copialo entero desde el email, o escribí desde tu dirección a
                        <a href="mailto:<?= e(Config::get('company.unsubscribe_email')) ?>?subject=baja"><?= e(Config::get('company.unsubscribe_email')) ?></a>
                        y te damos de baja automáticamente.</p>

                <?php elseif ($state === 'confirm'): ?>
                    <h1>¿Querés darte de baja?</h1>
                    <?php if (!empty($notice)): ?><div class="alert alert-info" role="status"><p><?= e($notice) ?></p></div><?php endif; ?>
                    <p>Comunicaciones de <strong><?= e($brandName) ?></strong> para:</p>
                    <span class="unsubscribe-email"><?= e($masked) ?></span>
                    <form method="post" action="<?= e(url('baja/' . $token)) ?>" data-once>
                        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                        <button type="submit" class="btn btn-primary btn-lg w-full">Confirmar baja</button>
                    </form>
                    <p class="small">
                        <?php if ($global): ?>
                            Al confirmar, dejarás de recibir comunicaciones de Guarani App Store y de todas sus marcas.
                        <?php else: ?>
                            Al confirmar, dejarás de recibir comunicaciones de <?= e($brandName) ?>.
                        <?php endif; ?>
                        <a href="<?= e(url('comunicaciones')) ?>">Más información</a>.
                    </p>

                <?php elseif ($state === 'done'): ?>
                    <h1>Baja confirmada</h1>
                    <span class="unsubscribe-email"><?= e($masked) ?></span>
                    <div class="alert alert-success" role="status"><p><?= e($confirmation) ?></p></div>

                <?php else: /* already */ ?>
                    <h1>Ya estabas dado de baja</h1>
                    <span class="unsubscribe-email"><?= e($masked) ?></span>
                    <p>Esta dirección ya figura en nuestra lista de exclusión. No tenés que hacer nada más.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

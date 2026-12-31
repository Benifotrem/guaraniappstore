<section class="section">
    <article class="container prose">
        <h1>Aviso legal</h1>
        <p class="updated">Última actualización: <?= e(date('d/m/Y', strtotime((string) Config::get('privacy.last_updated', 'now')))) ?></p>

        <p>
            Datos de identificación del titular de este sitio web, conforme a la Ley N.º 4868/2013 de Comercio
            Electrónico y a su Decreto reglamentario N.º 1165/2014.
        </p>

        <h2>Titular del sitio</h2>
        <dl>
            <dt>Razón social</dt><dd><?= e($co['legal_name'] ?? '') ?></dd>
            <dt>RUC</dt><dd><?= e($co['ruc'] ?? '') ?></dd>
            <dt>Domicilio</dt><dd><?= e($co['address'] ?? '') ?></dd>
            <dt>Representante legal</dt><dd><?= e($co['representative'] ?? '') ?></dd>
            <dt>Email de contacto</dt><dd><a href="mailto:<?= e($co['contact_email'] ?? '') ?>"><?= e($co['contact_email'] ?? '') ?></a></dd>
            <dt>Sitio web</dt><dd><?= e(Config::get('site.url')) ?></dd>
        </dl>

        <h2>Objeto social y actividad</h2>
        <?php if (!empty($co['purpose'])): ?>
            <p><?= e($co['purpose']) ?></p>
        <?php endif; ?>
        <p>
            Empresa paraguaya de software y servicios informáticos. Desarrolla las marcas
            <?= e(list_es(array_column(Brands::active(), 'name'))) ?>, que se encuentran en fase de validación.
        </p>
        <p>
            A la fecha de la última actualización, la empresa no cobra por estas marcas, que no disponen de pasarela de
            pago. En este sitio no se vende ni se contrata ningún producto o servicio.
        </p>

        <h2>Notificación de infracciones</h2>
        <p>
            Conforme al artículo 16 de la Ley N.º 4868/2013, podés comunicarnos cualquier contenido o actividad
            presuntamente ilícita en este sitio o en las comunicaciones de nuestras marcas escribiendo a
            <a href="mailto:<?= e($co['contact_email'] ?? '') ?>"><?= e($co['contact_email'] ?? '') ?></a>
            con el asunto «Notificación de infracción». Indicá, si es posible, la dirección web o el email afectado,
            una descripción de los hechos y un medio de contacto.
        </p>

        <h2>Más información</h2>
        <ul>
            <li><a href="<?= e(url('privacidad')) ?>">Política de privacidad</a></li>
            <li><a href="<?= e(url('comunicaciones')) ?>">Comunicaciones comerciales y baja</a></li>
        </ul>
    </article>
</section>

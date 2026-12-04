<section class="section">
    <article class="container prose">
        <h1>Aviso legal</h1>
        <p class="updated">Última actualización: <?= e(date('d/m/Y', strtotime((string) Config::get('privacy.last_updated', 'now')))) ?></p>

        <p>
            En cumplimiento de la Ley N.º 4868/2013 de Comercio Electrónico y de su Decreto reglamentario
            N.º 1165/2014, se informa de los datos de identificación del titular de este sitio web.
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
        <p><?= e($co['purpose'] ?? '') ?></p>
        <p>
            A través de este sitio la empresa presenta su actividad y las marcas que comercializa:
            <?php $names = array_map(fn($b) => $b['name'], Brands::active()); echo e(implode(' y ', $names)); ?>.
            Las marcas se encuentran en fase de validación comercial.
        </p>

        <h2>Notificación de contenidos o actividades ilícitas</h2>
        <p>
            De acuerdo con el artículo 16 de la Ley N.º 4868/2013, cualquier persona puede comunicarnos la
            existencia de contenidos o actividades presuntamente ilícitas o que vulneren derechos de terceros
            en este sitio o en las comunicaciones de nuestras marcas, escribiendo a
            <a href="mailto:<?= e($co['contact_email'] ?? '') ?>"><?= e($co['contact_email'] ?? '') ?></a>
            con el asunto «Notificación de infracción». Indique, si es posible, la dirección (URL) o el email
            afectado, una descripción de los hechos y un medio de contacto. Revisaremos cada notificación y
            actuaremos con diligencia.
        </p>

        <h2>Comunicaciones comerciales</h2>
        <p>
            La información sobre los emails comerciales que envían nuestras marcas y sobre cómo dejar de
            recibirlos está en <a href="<?= e(url('comunicaciones')) ?>">Comunicaciones comerciales</a>.
            El tratamiento de datos personales se describe en la
            <a href="<?= e(url('privacidad')) ?>">Política de privacidad</a>.
        </p>

        <h2>Propiedad intelectual</h2>
        <p>
            Los textos, logotipos, marcas y el código de este sitio pertenecen a <?= e($co['legal_name'] ?? '') ?>
            o se usan con autorización. No se permite su reproducción con fines comerciales sin permiso previo por escrito.
        </p>

        <h2>Responsabilidad</h2>
        <p>
            La empresa procura que la información del sitio sea exacta y esté actualizada, pero no garantiza
            la ausencia de errores. Los enlaces a sitios de terceros se ofrecen solo como referencia; la empresa
            no responde por su contenido.
        </p>

        <h2>Legislación aplicable</h2>
        <p>
            Este sitio se rige por las leyes de la República del Paraguay. Para cualquier controversia, las partes
            se someten a los juzgados y tribunales competentes de la República del Paraguay.
        </p>
    </article>
</section>

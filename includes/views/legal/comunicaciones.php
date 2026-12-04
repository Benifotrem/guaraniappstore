<?php
$baja    = $co['unsubscribe_email'] ?? '';
$contact = $co['contact_email'] ?? '';
$global  = Config::get('suppression.mode', 'global') !== 'per_brand';
?>
<section class="section">
    <article class="container prose">
        <h1>Comunicaciones comerciales</h1>
        <p class="updated">Última actualización: <?= e(date('d/m/Y', strtotime((string) Config::get('privacy.last_updated', 'now')))) ?></p>

        <p>
            Si recibió un email de una de nuestras marcas, aquí le explicamos por qué, quién se lo envió y cómo dejar de
            recibirlos con un solo clic.
        </p>

        <h2>Quién le escribe</h2>
        <p>
            Los emails los envía <?= e($co['legal_name'] ?? '') ?> (RUC <?= e($co['ruc'] ?? '') ?>), empresa paraguaya
            de software, en nombre de sus marcas:
        </p>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Marca</th><th>Qué ofrece</th><th>Remitente</th></tr></thead>
                <tbody>
                <?php foreach (Brands::active() as $slug => $b): ?>
                    <tr>
                        <td><a href="<?= e(url($slug)) ?>"><?= e($b['name']) ?></a></td>
                        <td><?= e($b['tagline'] ?? '') ?></td>
                        <td><?= e($b['sender'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p>Cada email identifica la marca, la empresa y su domicilio, e incluye un enlace para darse de baja.</p>

        <h2>Por qué recibe este email</h2>
        <ul>
            <li>Es una comunicación <strong>entre empresas (B2B)</strong> sobre un producto que puede ser útil para la actividad de su negocio.</li>
            <li>Se envía solo a direcciones <strong>genéricas de empresa</strong> (como info@ o contacto@) que el propio negocio publica en su <strong>sitio web</strong> o que figuran en <strong>OpenStreetMap</strong>.</li>
            <li>Se hace bajo el régimen de exclusión voluntaria del artículo 23 de la Ley N.º 4868/2013 de Comercio Electrónico y del artículo 11 de su Decreto N.º 1165/2014: puede pedir la baja en cualquier momento, de forma gratuita, y la respetamos de inmediato.</li>
            <li>Enviamos pocos emails por campaña y nunca a direcciones que se dieron de baja.</li>
        </ul>

        <h2 id="baja">Cómo darse de baja</h2>
        <p>Elija la opción que le resulte más cómoda. Todas son gratuitas y no necesita dar ningún motivo:</p>
        <ol>
            <li><strong>Enlace «Darse de baja»</strong> al pie de cualquiera de nuestros emails. Se abre una página de este sitio en la que solo tiene que pulsar «Confirmar baja».</li>
            <li><strong>Botón «Anular suscripción»</strong> que muestran Gmail, Yahoo, Outlook y otros servicios junto al remitente. La baja es instantánea.</li>
            <li><strong>Escribir a <a href="mailto:<?= e($baja) ?>?subject=baja"><?= e($baja) ?></a></strong> desde la dirección que quiere dar de baja, con cualquier asunto o texto. Se procesa automáticamente en pocos minutos y le enviamos una confirmación.</li>
        </ol>
        <p>
            Pedimos confirmación con un botón, en lugar de dar de baja al abrir el enlace, porque algunos antivirus de correo
            abren automáticamente los enlaces de los emails y podrían dar de baja a alguien sin que lo pidiera.
        </p>

        <h2>Qué pasa cuando se da de baja</h2>
        <ul>
            <?php if ($global): ?>
                <li>Su dirección deja de recibir comunicaciones comerciales de <strong>Guarani App Store y de todas sus marcas</strong>, así como de las sociedades del grupo que se incorporen en el futuro.</li>
            <?php else: ?>
                <li>Su dirección deja de recibir comunicaciones comerciales de la marca desde la que se dio de baja. Si desea darse de baja de todas, escríbanos a <a href="mailto:<?= e($baja) ?>"><?= e($baja) ?></a>.</li>
            <?php endif; ?>
            <li>La baja es <strong>inmediata</strong>. Solo si en ese momento ya había un envío en curso, podría recibir un último email dentro de las 48 horas siguientes.</li>
            <li>No guardamos su email en claro: conservamos solo una huella criptográfica irreversible para comprobar que no le volvemos a escribir. Más detalles en la <a href="<?= e(url('privacidad')) ?>">Política de privacidad</a>.</li>
            <li>Si más adelante desea volver a recibir información, puede pedirlo escribiendo a <a href="mailto:<?= e($contact) ?>"><?= e($contact) ?></a>.</li>
        </ul>

        <h2>¿Dudas o reclamos?</h2>
        <p>
            Escríbanos a <a href="mailto:<?= e($contact) ?>"><?= e($contact) ?></a>. Si cree que recibió un email que no
            cumple estas reglas, indíquenos la dirección afectada y la fecha, y lo revisaremos.
        </p>
    </article>
</section>

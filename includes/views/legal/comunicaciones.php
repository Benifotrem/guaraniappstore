<?php
$baja    = $co['unsubscribe_email'] ?? '';
$contact = $co['contact_email'] ?? '';
$global  = Config::get('suppression.mode', 'global') !== 'per_brand';
?>
<section class="section">
    <article class="container prose">
        <h1>Comunicaciones comerciales</h1>
        <p class="updated">Última actualización: <?= e(date('d/m/Y', strtotime((string) Config::get('privacy.last_updated', 'now')))) ?></p>

        <p>Si recibiste un email de una de nuestras marcas, acá te explicamos por qué y cómo darte de baja.</p>

        <h2>Quién te escribe</h2>
        <p>
            <?= e($co['legal_name'] ?? '') ?> (RUC <?= e($co['ruc'] ?? '') ?>), empresa paraguaya de software y servicios
            informáticos, en nombre de sus marcas:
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
        <p>Nuestras marcas están en fase de validación: hoy no cobramos por ellas ni tienen pasarela de pago.</p>

        <h2>Por qué recibís este email</h2>
        <ul>
            <li>Es una comunicación comercial entre empresas (B2B).</li>
            <li>Se envía solo a direcciones genéricas de empresa (como info@ o contacto@) obtenidas de fuentes públicas: el sitio web del negocio y OpenStreetMap.</li>
            <li>Se rige por el régimen de baja (opt-out) del artículo 23 de la Ley N.º 4868/2013 de Comercio Electrónico y del artículo 11 de su Decreto N.º 1165/2014.</li>
        </ul>

        <h2 id="baja">Cómo darte de baja</h2>
        <ol>
            <li><strong>Enlace de baja</strong> al pie de cualquiera de nuestros emails: se abre una página de este sitio y solo tenés que pulsar «Confirmar baja».</li>
            <li><strong>Botón de baja de tu servicio de correo</strong> (por ejemplo, el que muestran Gmail o Yahoo junto al remitente): la baja es inmediata.</li>
            <li><strong>Email a <a href="mailto:<?= e($baja) ?>?subject=baja"><?= e($baja) ?></a></strong> desde la dirección que querés dar de baja. Se procesa automáticamente cada 10 minutos.</li>
        </ol>
        <p>
            El enlace pide confirmación con un botón, en lugar de dar de baja al abrirlo, porque algunos antivirus de correo
            abren los enlaces de los emails automáticamente.
        </p>

        <h2>Qué pasa cuando te das de baja</h2>
        <ul>
            <?php if ($global): ?>
                <li>Tu dirección deja de recibir comunicaciones de Guarani App Store y de todas sus marcas, y de las sociedades del grupo.</li>
            <?php else: ?>
                <li>Tu dirección deja de recibir comunicaciones de la marca desde la que te diste de baja. Si querés darte de baja de todas, escribí a <a href="mailto:<?= e($baja) ?>"><?= e($baja) ?></a>.</li>
            <?php endif; ?>
            <li>La baja queda registrada en el momento y se aplica a todos los envíos posteriores.</li>
            <li>No guardamos tu email en claro, sino una huella criptográfica que sirve para comprobar que no te volvemos a escribir. Más detalles en la <a href="<?= e(url('privacidad')) ?>">Política de privacidad</a>.</li>
        </ul>

        <h2>Dudas o reclamos</h2>
        <p>Escribinos a <a href="mailto:<?= e($contact) ?>"><?= e($contact) ?></a>.</p>
    </article>
</section>

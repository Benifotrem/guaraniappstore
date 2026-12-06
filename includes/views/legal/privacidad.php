<?php
$contact   = $co['contact_email'] ?? '';
$baja      = $co['unsubscribe_email'] ?? '';
$brands    = Brands::active();
$retention = (array) Config::get('privacy.retention', []);
$pending   = 'Pendiente de definir.';
$eventsDays = (int) Config::get('logs.events_retention_days', 730);
$logDays    = (int) Config::get('logs.file_retention_days', 90);
?>
<section class="section">
    <article class="container prose">
        <h1>Política de privacidad</h1>
        <p class="updated">Última actualización: <?= e(date('d/m/Y', strtotime((string) Config::get('privacy.last_updated', 'now')))) ?></p>

        <p>
            Esta política explica qué datos personales trata <?= e($co['legal_name'] ?? '') ?>, de dónde los obtiene,
            para qué los usa y cómo podés ejercer tus derechos. Está preparada para adecuarse a la Ley N.º 7593/2025 de
            Protección de Datos Personales, que entra en vigor en noviembre de 2027.
        </p>

        <h2>1. Responsable del tratamiento</h2>
        <dl>
            <dt>Responsable</dt><dd><?= e($co['legal_name'] ?? '') ?></dd>
            <dt>RUC</dt><dd><?= e($co['ruc'] ?? '') ?></dd>
            <dt>Domicilio</dt><dd><?= e($co['address'] ?? '') ?></dd>
            <dt>Contacto</dt><dd><a href="mailto:<?= e($contact) ?>"><?= e($contact) ?></a></dd>
        </dl>
        <p>
            Es responsable de los datos que se usan en las comunicaciones de sus marcas
            (<?= e(implode(', ', array_map(fn($b) => $b['name'], $brands))) ?>).
        </p>

        <h2>2. Qué datos tratamos</h2>
        <h3>Comunicaciones comerciales B2B</h3>
        <ul>
            <li>Direcciones de email genéricas de empresa (por ejemplo, info@ o contacto@).</li>
            <li>Nombre del negocio.</li>
        </ul>
        <h3>Lista de exclusión (bajas)</h3>
        <p>
            Cuando una dirección se da de baja no guardamos el email en claro: guardamos una huella criptográfica
            (HMAC-SHA256 con clave secreta), la marca desde la que se pidió la baja, el motivo, la campaña y la fecha.
            Así podemos comprobar que no volvemos a escribir a esa dirección sin conservar la dirección.
        </p>
        <h3>Formulario de contacto</h3>
        <p>Nombre, email, empresa (opcional) y el contenido del mensaje. Se envían por email a <?= e($contact) ?> a través del correo de Hostinger y no se guardan en la base de datos de este sitio.</p>
        <h3>Navegación por este sitio</h3>
        <p>
            Las páginas públicas no usan cookies ni herramientas de analítica o publicidad. Para limitar abusos se guarda
            una versión seudonimizada de la dirección IP durante un máximo de 24 horas. El panel de administración usa una
            cookie de sesión técnica, solo para el personal autorizado.
        </p>

        <h2>3. De dónde obtenemos los datos</h2>
        <p>Los emails genéricos y los nombres de los negocios se obtienen exclusivamente de fuentes públicas:</p>
        <ul>
            <li>el sitio web de cada negocio;</li>
            <li>OpenStreetMap.</li>
        </ul>

        <h2>4. Para qué los usamos</h2>
        <ul>
            <li>Enviar comunicaciones comerciales B2B de nuestras marcas.</li>
            <li>Gestionar las bajas y respetar la lista de exclusión.</li>
            <li>Responder las consultas que nos envíes.</li>
        </ul>

        <h2>5. Base legal</h2>
        <ul>
            <li><strong>Comunicaciones comerciales B2B:</strong> artículo 23 de la Ley N.º 4868/2013 de Comercio Electrónico (régimen de baja u opt-out) y artículo 11 de su Decreto N.º 1165/2014.</li>
            <li><strong>Lista de exclusión:</strong> respetar las bajas solicitadas.</li>
            <li><strong>Contacto:</strong> tu solicitud al enviar el formulario.</li>
        </ul>

        <h2>6. Proveedores y transferencias internacionales</h2>
        <p>Los datos pueden ser tratados por estos proveedores, que actúan por nuestra cuenta:</p>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Proveedor</th><th>Finalidad</th><th>Ubicación</th></tr></thead>
                <tbody>
                <?php foreach ((array) Config::get('privacy.processors', []) as $p): ?>
                    <tr>
                        <td><?= e($p['name'] ?? '') ?></td>
                        <td><?= e($p['purpose'] ?? '') ?></td>
                        <td><?= e($p['location'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p>El uso de estos proveedores supone una transferencia internacional de datos.</p>
        <?php if ((string) Config::get('privacy.brand_servers_location', '') !== ''): ?>
            <p>Los servicios de las marcas <?= e(implode(' y ', array_map(fn($b) => $b['name'], $brands))) ?> se alojan en servidores en <?= e(Config::get('privacy.brand_servers_location')) ?>.</p>
        <?php endif; ?>
        <p>
            <strong>Sociedades del grupo.</strong> Los datos podrán comunicarse a sociedades del grupo que presten el servicio
            contratado, como Poivy Network (participada al 75 %) cuando esté constituida. Una baja se respeta en todas las
            marcas y sociedades del grupo.
        </p>

        <h2>7. Plazos de conservación</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Datos</th><th>Plazo</th></tr></thead>
                <tbody>
                    <tr><td>Emails genéricos y nombres de negocios</td><td><?= e(($retention['prospects'] ?? '') !== '' ? $retention['prospects'] : $pending) ?></td></tr>
                    <tr><td>Lista de exclusión (huella criptográfica, sin email)</td><td><?= e(($retention['suppression'] ?? '') !== '' ? $retention['suppression'] : $pending) ?></td></tr>
                    <tr><td>Registro de eventos de baja (sin email)</td><td><?= $eventsDays ?> días.</td></tr>
                    <tr><td>Mensajes de contacto</td><td><?= e(($retention['contact'] ?? '') !== '' ? $retention['contact'] : $pending) ?></td></tr>
                    <tr><td>Registros técnicos del sitio (sin emails)</td><td><?= $logDays ?> días; IP seudonimizada, 24 horas.</td></tr>
                </tbody>
            </table>
        </div>

        <h2>8. Tus derechos</h2>
        <p>Podés ejercer en cualquier momento los derechos de <strong>acceso, rectificación, supresión y oposición</strong>, y los demás que reconozca la Ley N.º 7593/2025 cuando entre en vigor.</p>
        <p>
            Escribinos a <a href="mailto:<?= e($contact) ?>"><?= e($contact) ?></a> indicando el derecho y la dirección de
            email afectada. Para darte de baja también podés usar el enlace de cualquiera de nuestros emails o escribir a
            <a href="mailto:<?= e($baja) ?>"><?= e($baja) ?></a>. <strong>Respondemos en un plazo máximo de 30 días.</strong>
        </p>
        <p>
            Para cumplir una supresión y no volver a escribirte, conservamos la huella criptográfica de tu email en la lista
            de exclusión.
        </p>

        <h2>9. Cambios en esta política</h2>
        <p>La fecha de la última actualización figura al principio de esta página.</p>
    </article>
</section>

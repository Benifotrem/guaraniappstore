<?php
$contact = $co['contact_email'] ?? '';
$baja    = $co['unsubscribe_email'] ?? '';
$brands  = Brands::active();
$retentionEvents = (int) Config::get('logs.events_retention_days', 730);
?>
<section class="section">
    <article class="container prose">
        <h1>Política de privacidad</h1>
        <p class="updated">Última actualización: <?= e(date('d/m/Y', strtotime((string) Config::get('privacy.last_updated', 'now')))) ?></p>

        <p>
            Esta política explica qué datos personales trata <?= e($co['legal_name'] ?? '') ?> («Guarani App Store»,
            «nosotros»), de dónde los obtenemos, para qué los usamos y cómo puede ejercer sus derechos.
            Está redactada conforme a la normativa paraguaya vigente y preparada para la Ley N.º 7593/2025 de
            Protección de Datos Personales, cuya entrada en vigor está prevista para noviembre de 2027.
        </p>

        <h2>1. Responsable del tratamiento</h2>
        <dl>
            <dt>Responsable</dt><dd><?= e($co['legal_name'] ?? '') ?></dd>
            <dt>RUC</dt><dd><?= e($co['ruc'] ?? '') ?></dd>
            <dt>Domicilio</dt><dd><?= e($co['address'] ?? '') ?></dd>
            <dt>Contacto para privacidad</dt><dd><a href="mailto:<?= e($contact) ?>"><?= e($contact) ?></a></dd>
        </dl>
        <p>
            Guarani App Store es responsable del tratamiento de los datos que usan sus marcas
            (<?= e(implode(', ', array_map(fn($b) => $b['name'], $brands))) ?>) y las sociedades del grupo que se
            incorporen en el futuro, que se identificarán en esta política.
        </p>

        <h2>2. Qué datos tratamos</h2>
        <h3>a) Comunicaciones comerciales a empresas (B2B)</h3>
        <ul>
            <li>Direcciones de email <strong>genéricas de empresa</strong> (por ejemplo, info@ o contacto@), no direcciones personales de empleados.</li>
            <li>Nombre comercial del negocio y, cuando es público, su rubro y su localidad.</li>
            <li>Datos técnicos de la comunicación: fecha de envío, marca y campaña, y si la dirección pidió la baja, rebotó o marcó el email como spam.</li>
        </ul>
        <h3>b) Lista de exclusión (bajas)</h3>
        <p>
            Cuando alguien se da de baja <strong>no guardamos su email en claro</strong>: guardamos solo una huella
            criptográfica irreversible (HMAC-SHA256 con clave secreta), la marca de origen, el motivo, la campaña y la
            fecha. Así podemos comprobar que no volvemos a escribir a esa dirección sin conservar la dirección en sí.
        </p>
        <h3>c) Formulario de contacto y emails que nos envía</h3>
        <p>Nombre, email, empresa (opcional) y el contenido de su mensaje.</p>
        <h3>d) Navegación por este sitio</h3>
        <p>
            Este sitio <strong>no usa cookies</strong> en sus páginas públicas ni herramientas de analítica o publicidad.
            Nuestro proveedor de alojamiento registra datos técnicos (dirección IP, fecha, página solicitada) por seguridad.
            Para limitar abusos guardamos una versión seudonimizada de la IP durante un máximo de 24 horas.
            El panel de administración usa una cookie de sesión técnica, solo para el personal autorizado.
        </p>

        <h2>3. De dónde obtenemos los datos</h2>
        <p>Los emails genéricos y los nombres de los negocios se obtienen exclusivamente de fuentes de acceso público:</p>
        <ul>
            <li>el <strong>sitio web del propio negocio</strong>, donde publica su dirección de contacto;</li>
            <li><strong>OpenStreetMap</strong>, base de datos geográfica abierta (licencia ODbL) donde los negocios o la comunidad publican datos de contacto.</li>
        </ul>
        <p>No compramos bases de datos ni usamos direcciones obtenidas de forma ilícita.</p>

        <h2>4. Para qué los usamos</h2>
        <ul>
            <li>Enviar comunicaciones comerciales B2B sobre productos de nuestras marcas que pueden interesar a la actividad del negocio.</li>
            <li>Gestionar las bajas y respetar la lista de exclusión en todas nuestras marcas.</li>
            <li>Responder a sus consultas y solicitudes.</li>
            <li>Mantener la seguridad del sitio y cumplir obligaciones legales.</li>
        </ul>
        <p>No elaboramos perfiles ni tomamos decisiones automatizadas con efectos jurídicos sobre usted.</p>

        <h2>5. Base legal</h2>
        <ul>
            <li>
                <strong>Comunicaciones comerciales B2B:</strong> el régimen de exclusión voluntaria (opt-out) del artículo 23
                de la Ley N.º 4868/2013 de Comercio Electrónico y del artículo 11 de su Decreto N.º 1165/2014, que permite
                enviar comunicaciones comerciales siempre que se identifique al remitente y se ofrezca un medio sencillo,
                gratuito y eficaz para darse de baja, que respetamos de inmediato. Cuando la Ley N.º 7593/2025 entre en vigor,
                este tratamiento se basará en el interés legítimo de la empresa en promocionar sus productos entre empresas,
                ponderado con su derecho de oposición, o en la base que esa ley establezca.
            </li>
            <li><strong>Lista de exclusión:</strong> cumplimiento de la obligación legal de respetar las bajas.</li>
            <li><strong>Contacto:</strong> su solicitud y su aceptación al enviar el formulario.</li>
            <li><strong>Seguridad:</strong> interés legítimo en proteger el sitio y a sus usuarios.</li>
        </ul>

        <h2>6. Destinatarios, proveedores y transferencias internacionales</h2>
        <p>
            No vendemos ni cedemos sus datos a terceros para sus propios fines. Los datos pueden ser tratados por los
            siguientes proveedores, que actúan por nuestra cuenta y bajo nuestras instrucciones:
        </p>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Proveedor</th><th>Finalidad</th><th>Ubicación</th></tr></thead>
                <tbody>
                <?php foreach ((array) Config::get('privacy.processors', []) as $p): ?>
                    <tr><td><?= e($p['name'] ?? '') ?></td><td><?= e($p['purpose'] ?? '') ?></td><td><?= e($p['location'] ?? '') ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p>
            Algunos de estos proveedores están fuera del Paraguay, lo que supone una transferencia internacional de datos.
            Los elegimos porque ofrecen garantías adecuadas de protección (por ejemplo, el Reglamento General de Protección de
            Datos de la Unión Europea y cláusulas contractuales tipo).
        </p>
        <p>
            <strong>Sociedades del grupo.</strong> Los datos podrán comunicarse a sociedades del grupo de Guarani App Store
            (por ejemplo, Poivy Network, sociedad participada en un 75 %, una vez constituida) cuando presten el servicio
            que usted contrate o cuando sean ellas quienes lo comercialicen. La lista de exclusión es común a todo el grupo:
            una baja se respeta en todas sus marcas y sociedades.
        </p>
        <p>También podremos comunicar datos a las autoridades cuando una ley o una orden judicial lo exija.</p>

        <h2>7. Cuánto tiempo conservamos los datos</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Datos</th><th>Plazo</th></tr></thead>
                <tbody>
                    <tr><td>Emails genéricos y nombres de negocios para prospección</td><td>Mientras se usen en campañas activas, con un máximo de 24 meses desde su obtención. Se eliminan antes si el negocio pide la baja.</td></tr>
                    <tr><td>Lista de exclusión (huella criptográfica, sin email)</td><td>De forma indefinida, para garantizar que no volvamos a escribirle.</td></tr>
                    <tr><td>Registro de eventos de baja (sin email)</td><td><?= (int) round($retentionEvents / 30) ?> meses.</td></tr>
                    <tr><td>Mensajes de contacto</td><td>El tiempo necesario para atender su consulta y, como máximo, 12 meses, salvo que se inicie una relación comercial.</td></tr>
                    <tr><td>Registros técnicos del sitio</td><td>Hasta 90 días; datos seudonimizados para limitar abusos, 24 horas.</td></tr>
                </tbody>
            </table>
        </div>

        <h2>8. Sus derechos</h2>
        <p>Puede ejercer en cualquier momento, sin costo, los derechos de:</p>
        <ul>
            <li><strong>Acceso:</strong> saber si tratamos datos suyos y cuáles.</li>
            <li><strong>Rectificación:</strong> corregir datos inexactos.</li>
            <li><strong>Supresión:</strong> pedir que eliminemos sus datos.</li>
            <li><strong>Oposición:</strong> oponerse a recibir comunicaciones comerciales (la baja) o a otros tratamientos.</li>
            <li>Los demás derechos que reconozca la Ley N.º 7593/2025 cuando entre en vigor (por ejemplo, la portabilidad o la limitación del tratamiento).</li>
        </ul>
        <p>
            Escríbanos a <a href="mailto:<?= e($contact) ?>"><?= e($contact) ?></a> indicando el derecho que desea ejercer
            y la dirección de email afectada. Para darse de baja basta con el enlace de cualquiera de nuestros emails o con
            escribir a <a href="mailto:<?= e($baja) ?>"><?= e($baja) ?></a>. Si fuera necesario para proteger sus datos,
            podremos pedirle que acredite que la dirección le pertenece. <strong>Respondemos en un plazo máximo de 30 días.</strong>
        </p>
        <p>
            Tenga en cuenta que, para cumplir una solicitud de supresión y no volver a escribirle, conservaremos la huella
            criptográfica de su email en la lista de exclusión.
        </p>
        <p>
            Si considera que no atendimos debidamente su solicitud, puede presentar un reclamo ante la autoridad de control
            competente en materia de protección de datos personales.
        </p>

        <h2>9. Seguridad</h2>
        <p>
            Aplicamos medidas técnicas y organizativas proporcionadas: conexiones cifradas (HTTPS), minimización de datos,
            seudonimización de la lista de exclusión, enlaces de baja firmados, control de acceso con doble factor al panel
            de administración y registros sin datos personales en claro.
        </p>

        <h2>10. Cambios en esta política</h2>
        <p>
            Podemos actualizar esta política, por ejemplo cuando entre en vigor la Ley N.º 7593/2025 o se incorpore una nueva
            marca o sociedad del grupo. La fecha de la última actualización figura al principio.
        </p>
    </article>
</section>

<?php
$csrf = Csrf::sessionToken();
$brandOptions = [Brands::ALL => 'Todas'] + array_map(fn($b) => $b['name'], Brands::all());
$activeBrands = [Brands::ALL => 'Todas las marcas'] + array_map(fn($b) => $b['name'], Brands::active());
$filterFields = static function (array $filters): string {
    $h = '';
    foreach ($filters as $k => $v) {
        if ($v !== '') {
            $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
        }
    }
    return $h;
};
?>
<h1>Bajas</h1>
<p class="muted">La lista de exclusión guarda solo la huella (HMAC-SHA256) de cada email. Para saber si una dirección está excluida, consultala abajo.</p>

<div class="grid-2">
    <section class="panel" id="consulta">
        <h2>Consultar una dirección</h2>
        <form method="post" action="/admin/bajas/consultar" class="form form-inline" autocomplete="off">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <label for="lookup-email" class="visually-hidden">Email</label>
            <input id="lookup-email" name="email" type="email" required maxlength="254" placeholder="info@negocio.com.py">
            <button type="submit" class="btn">Consultar</button>
        </form>
        <?php if ($lookup): ?>
            <div class="lookup">
                <?php if ($lookup['rows']): ?>
                    <p><span class="badge badge-error">Excluida</span> <code><?= e($lookup['masked']) ?></code>
                        <?= $lookup['global'] ? 'no debe recibir comunicaciones de ninguna marca.' : 'tiene bajas en estas marcas:' ?></p>
                    <ul>
                        <?php foreach ($lookup['rows'] as $r): ?>
                            <li><?= e(AdminUi::brandLabel($r['brand'])) ?> · <?= e(AdminUi::label(AdminUi::REASON_LABELS, $r['reason'])) ?> · <?= e(AdminUi::localTime($r['created_at'])) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p><span class="badge badge-ok">No excluida</span> <code><?= e($lookup['masked']) ?></code> no figura en la lista.</p>
                <?php endif; ?>
                <p class="muted"><small>Huella: <code><?= e(AdminUi::shortHash($lookup['hash'])) ?></code></small></p>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2>Baja manual</h2>
        <form method="post" action="/admin/bajas/nueva" class="form" autocomplete="off">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <label for="new-email">Email</label>
            <input id="new-email" name="email" type="email" required maxlength="254">
            <label for="new-brand">Marca</label>
            <select id="new-brand" name="brand">
                <?php foreach ($activeBrands as $slug => $name): ?>
                    <option value="<?= e($slug) ?>"><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="new-note">Nota (opcional, sin datos personales)</label>
            <input id="new-note" name="note" type="text" maxlength="90" placeholder="p. ej. pedido por teléfono">
            <button type="submit" class="btn">Registrar baja</button>
        </form>
        <p class="muted"><small>El email no se guarda: solo su huella. Una baja no se puede deshacer desde el panel.</small></p>
    </section>
</div>

<section class="panel">
    <h2>Lista de exclusión <span class="muted">(<?= number_format($total, 0, ',', '.') ?> registros)</span></h2>
    <form method="get" action="/admin/bajas" class="filters">
        <label>Marca
            <select name="brand">
                <option value="">Cualquiera</option>
                <?php foreach ($brandOptions as $slug => $name): ?>
                    <option value="<?= e($slug) ?>"<?= $filters['brand'] === $slug ? ' selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Motivo
            <select name="reason">
                <option value="">Cualquiera</option>
                <?php foreach (AdminUi::REASON_LABELS as $k => $l): ?>
                    <option value="<?= e($k) ?>"<?= $filters['reason'] === $k ? ' selected' : '' ?>><?= e($l) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Desde <input type="date" name="from" value="<?= e($filters['from']) ?>"></label>
        <label>Hasta <input type="date" name="to" value="<?= e($filters['to']) ?>"></label>
        <button type="submit" class="btn btn-small">Filtrar</button>
        <a href="/admin/bajas" class="btn btn-small btn-ghost">Limpiar</a>
    </form>
    <form method="post" action="/admin/bajas/exportar" class="export">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <?= $filterFields($filters) ?>
        <button type="submit" class="btn btn-small btn-ghost">Exportar CSV</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Fecha</th><th>Huella</th><th>Marca</th><th>Motivo</th><th>Campaña</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e(AdminUi::localTime($r['created_at'])) ?></td>
                    <td><code title="<?= e($r['email_hash']) ?>"><?= e(AdminUi::shortHash($r['email_hash'])) ?></code></td>
                    <td><?= e(AdminUi::brandLabel($r['brand'])) ?></td>
                    <td><?= e(AdminUi::label(AdminUi::REASON_LABELS, $r['reason'])) ?></td>
                    <td><?= e($r['source_campaign'] ?? '—') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="5" class="muted">No hay registros con estos filtros.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php require INCLUDES_PATH . '/views/admin/pagination.php'; ?>
</section>

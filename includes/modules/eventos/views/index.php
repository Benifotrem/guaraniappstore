<?php
$csrf = Csrf::sessionToken();
$brandOptions = [Brands::ALL => 'Todas'] + array_map(fn($b) => $b['name'], Brands::all());
?>
<h1>Eventos</h1>
<p class="muted">Cada intento de baja (enlace, un clic, buzón, manual) queda registrado sin el email. Se conservan <?= $retention ?> días.</p>

<section class="panel">
    <h2>Registro <span class="muted">(<?= number_format($total, 0, ',', '.') ?> eventos)</span></h2>
    <form method="get" action="/admin/eventos" class="filters">
        <label>Canal
            <select name="channel">
                <option value="">Cualquiera</option>
                <?php foreach (AdminUi::CHANNEL_LABELS as $k => $l): ?>
                    <option value="<?= e($k) ?>"<?= $filters['channel'] === $k ? ' selected' : '' ?>><?= e($l) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Resultado
            <select name="result">
                <option value="">Cualquiera</option>
                <?php foreach (AdminUi::RESULT_LABELS as $k => $l): ?>
                    <option value="<?= e($k) ?>"<?= $filters['result'] === $k ? ' selected' : '' ?>><?= e($l) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Marca
            <select name="brand">
                <option value="">Cualquiera</option>
                <?php foreach ($brandOptions as $slug => $name): ?>
                    <option value="<?= e($slug) ?>"<?= $filters['brand'] === $slug ? ' selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Desde <input type="date" name="from" value="<?= e($filters['from']) ?>"></label>
        <label>Hasta <input type="date" name="to" value="<?= e($filters['to']) ?>"></label>
        <button type="submit" class="btn btn-small">Filtrar</button>
        <a href="/admin/eventos" class="btn btn-small btn-ghost">Limpiar</a>
    </form>
    <form method="post" action="/admin/eventos/exportar" class="export">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <?php foreach ($filters as $k => $v): if ($v !== ''): ?>
            <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
        <?php endif; endforeach; ?>
        <button type="submit" class="btn btn-small btn-ghost">Exportar CSV</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Fecha</th><th>Canal</th><th>Tipo</th><th>Resultado</th><th>Marca</th><th>Huella</th><th>Campaña</th><th>Detalle</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e(AdminUi::localTime($r['created_at'])) ?></td>
                    <td><?= e(AdminUi::label(AdminUi::CHANNEL_LABELS, $r['channel'])) ?></td>
                    <td><code><?= e($r['event_type']) ?></code></td>
                    <td><span class="badge<?= in_array($r['result'], ['invalid', 'error'], true) ? ' badge-error' : ($r['result'] === 'added' ? ' badge-ok' : '') ?>"><?= e(AdminUi::label(AdminUi::RESULT_LABELS, $r['result'])) ?></span></td>
                    <td><?= e(AdminUi::brandLabel($r['brand'])) ?></td>
                    <td><code<?= $r['email_hash'] ? ' title="' . e($r['email_hash']) . '"' : '' ?>><?= e(AdminUi::shortHash($r['email_hash'])) ?></code></td>
                    <td><?= e($r['source_campaign'] ?? '—') ?></td>
                    <td><?= e($r['detail'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="8" class="muted">No hay eventos con estos filtros.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php require INCLUDES_PATH . '/views/admin/pagination.php'; ?>
</section>

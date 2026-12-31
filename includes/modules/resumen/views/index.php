<?php $max = max(1, ...array_values($days)); ?>
<h1>Resumen</h1>
<p class="muted">Modo de exclusión: <?= e($mode) ?>. La lista guarda solo huellas criptográficas, nunca emails.</p>

<section class="cards">
    <div class="card"><span class="card-value"><?= number_format($totals['addresses'], 0, ',', '.') ?></span><span class="card-label">Direcciones excluidas</span></div>
    <div class="card"><span class="card-value"><?= number_format($totals['d1'], 0, ',', '.') ?></span><span class="card-label">Bajas en 24 horas</span></div>
    <div class="card"><span class="card-value"><?= number_format($totals['d7'], 0, ',', '.') ?></span><span class="card-label">Bajas en 7 días</span></div>
    <div class="card"><span class="card-value"><?= number_format($totals['d30'], 0, ',', '.') ?></span><span class="card-label">Bajas en 30 días</span></div>
</section>

<section class="panel">
    <h2>Bajas por día (últimos 30 días)</h2>
    <table class="table table-bars">
        <thead><tr><th>Día</th><th>Bajas</th><th><span class="visually-hidden">Gráfico</span></th></tr></thead>
        <tbody>
        <?php foreach (array_reverse($days, true) as $day => $n): ?>
            <tr>
                <td><?= e(date('d/m', strtotime($day))) ?></td>
                <td class="num"><?= $n ?></td>
                <td><progress max="<?= $max ?>" value="<?= $n ?>" aria-hidden="true"></progress></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<div class="grid-2">
    <section class="panel">
        <h2>Por marca de origen</h2>
        <table class="table">
            <thead><tr><th>Marca</th><th class="num">Registros</th></tr></thead>
            <tbody>
            <?php foreach ($byBrand as $r): ?>
                <tr><td><?= e(AdminUi::brandLabel($r['brand'])) ?></td><td class="num"><?= (int) $r['n'] ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$byBrand): ?><tr><td colspan="2" class="muted">Sin bajas todavía.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>
    <section class="panel">
        <h2>Por motivo</h2>
        <table class="table">
            <thead><tr><th>Motivo</th><th class="num">Registros</th></tr></thead>
            <tbody>
            <?php foreach ($byReason as $r): ?>
                <tr><td><?= e(AdminUi::label(AdminUi::REASON_LABELS, $r['reason'])) ?></td><td class="num"><?= (int) $r['n'] ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$byReason): ?><tr><td colspan="2" class="muted">Sin bajas todavía.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>
</div>

<section class="panel">
    <h2>Eventos por canal (últimos 30 días)</h2>
    <table class="table">
        <thead><tr><th>Canal</th><th>Resultado</th><th class="num">Eventos</th></tr></thead>
        <tbody>
        <?php foreach ($byChannel as $r): ?>
            <tr>
                <td><?= e(AdminUi::label(AdminUi::CHANNEL_LABELS, $r['channel'])) ?></td>
                <td><?= e(AdminUi::label(AdminUi::RESULT_LABELS, $r['result'])) ?></td>
                <td class="num"><?= (int) $r['n'] ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$byChannel): ?><tr><td colspan="3" class="muted">Sin eventos en este periodo.</td></tr><?php endif; ?>
        </tbody>
    </table>
</section>

<section class="panel">
    <h2>Tareas programadas</h2>
    <table class="table">
        <thead><tr><th>Tarea</th><th>Última ejecución</th><th>Estado</th><th>Último éxito</th></tr></thead>
        <tbody>
        <?php foreach ($jobs as $j): ?>
            <tr>
                <td><?= e($j['label']) ?></td>
                <td><?= e(AdminUi::localTime($j['last']['started_at'] ?? null)) ?></td>
                <td>
                    <?php if (!$j['enabled']): ?><span class="badge">Desactivada</span>
                    <?php elseif ($j['stale']): ?><span class="badge badge-error">Revisar</span>
                    <?php else: ?><span class="badge badge-ok">Correcta</span><?php endif; ?>
                    <?php if (!empty($j['last']['message'])): ?><br><small class="muted"><?= e($j['last']['message']) ?></small><?php endif; ?>
                </td>
                <td><?= e(AdminUi::localTime($j['last_ok'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

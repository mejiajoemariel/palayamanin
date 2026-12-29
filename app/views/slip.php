<p class="crumbs no-print"><a href="<?= url('cycle', ['id' => $c['id'], 'tab' => 'workers']) ?>">Back to workers</a></p>
<div class="row-actions no-print"><button class="btn primary" type="button" data-print>Print slip</button></div>
<article class="card slip">
  <header class="slip-head">
    <div>
      <div class="brand">Palay <span>Farm Diary</span></div>
      <h1>Worker settlement slip</h1>
    </div>
    <div class="right small">Printed <?= dmy(date('Y-m-d')) ?></div>
  </header>
  <dl class="slip-meta">
    <div><dt>Worker</dt><dd><?= h($cw['name']) ?><?= $cw['role'] ? ' (' . h($cw['role']) . ')' : '' ?></dd></div>
    <div><dt>Farm / parcel</dt><dd><?= h($c['farm_name']) ?> · <?= h($c['parcel_name']) ?></dd></div>
    <div><dt>Crop</dt><dd><?= h($c['season']) ?> season <?= h($c['year']) ?><?= is_corn($c) ? ' · Corn' : '' ?><?= $c['variety'] ? ' · ' . h($c['variety']) : '' ?></dd></div>
    <div><dt><?= ucfirst(grain($c)) ?> price used</dt><dd>₱<?= num($s['price']) ?> per kg</dd></div>
  </dl>
  <table class="statement">
    <tr><td>Gross harvest (before any deduction)</td><td class="num"><?= num($s['cavans'], 1) ?> cavans · <?= num($s['gross_kg'], 1) ?> kg</td></tr>
    <tr><td>Share: <?= num($st['pct'], 2) ?>% of gross harvest</td><td class="num"><?= num($st['share_kg'], 1) ?> kg</td></tr>
    <tr class="sub"><td>Value of share at ₱<?= num($s['price']) ?>/kg</td><td class="num"><?= peso($st['share_value']) ?></td></tr>
    <?php foreach ($advances as $a): ?>
      <tr><td>Less cash advance (bale), <?= dmy($a['advance_date']) ?><?= $a['notes'] ? ' · ' . h($a['notes']) : '' ?></td><td class="num">−<?= peso($a['amount']) ?></td></tr>
    <?php endforeach; ?>
    <tr class="sub"><td>Net share due</td><td class="num"><?= peso($st['net_due']) ?><br><small>≈ <?= $s['price'] > 0 ? num($st['net_due'] / $s['price'], 1) : '—' ?> kg</small></td></tr>
    <?php foreach ($payouts as $p): ?>
      <?php if ($p['palay_kg'] > 0): ?><tr><td>Given in <?= grain($c) ?>, <?= dmy($p['payout_date']) ?>: <?= num($p['palay_kg'], 1) ?> kg</td><td class="num">−<?= peso($p['palay_kg'] * $s['price']) ?></td></tr><?php endif; ?>
      <?php if ($p['cash_amount'] > 0): ?><tr><td>Given in cash, <?= dmy($p['payout_date']) ?></td><td class="num">−<?= peso($p['cash_amount']) ?></td></tr><?php endif; ?>
    <?php endforeach; ?>
    <tr class="total"><td><?= $st['balance'] >= -0.009 ? 'Balance still to be paid to worker' : 'Worker was overpaid by' ?></td>
      <td class="num"><?= peso(abs($st['balance'])) ?><?php if ($s['price'] > 0): ?><br><small>≈ <?= num(abs($st['balance']) / $s['price'], 1) ?> kg</small><?php endif; ?></td></tr>
  </table>
  <div class="signs">
    <div><span></span>Received by: <?= h($cw['name']) ?></div>
    <div><span></span>Released by (farm owner)</div>
  </div>
</article>

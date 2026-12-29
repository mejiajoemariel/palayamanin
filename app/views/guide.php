<p class="crumbs"><a href="<?= url('diary') ?>">Diary</a></p>
<h1>Pest and disease guide</h1>
<p class="muted">From PhilRice field guides and the PalayCheck 2022 action limits. Below the limit, natural enemies usually keep pests in check, and spraying does more harm than good. Protect spiders, mirid bugs, lady beetles, damselflies, dragonflies, crickets and wasps.</p>
<?php foreach ($phases as $ph => $names): ?>
<p class="chips"><b><?= h(implode(', ', $names)) ?></b> (<?= h(strtolower(PHASES[$ph])) ?>), watch for: <?php foreach (PROBLEMS as $code => $p) if ($p['kind'] !== 'nutrient' && in_array($ph, $p['phases'], true)) echo '<a class="chip" href="#' . $code . '">' . h($p['name']) . '</a> '; ?></p>
<?php endforeach; ?>
<?php foreach (KINDS as $kind => $title): ?>
<section class="card guide"><h2><?= h($title) ?></h2>
  <?php foreach (PROBLEMS as $code => $p): if ($p['kind'] !== $kind || str_starts_with($code, 'other_')) continue; ?>
    <details id="<?= $code ?>"><summary><b><?= h($p['name']) ?></b><?= $p['local'] ? ' <span class="muted">' . h($p['local']) . '</span>' : '' ?></summary><?= problem_card($code) ?>
      <?php if (has_diary()): ?><p><a class="btn small ghost" href="<?= url('diary_edit', ['problem' => $code]) ?>">Record this in the diary</a></p><?php endif; ?></details>
  <?php endforeach; ?></section>
<?php endforeach; ?>
<section class="card tablewrap"><h2>Pesticide costs</h2>
  <p class="muted small">Chemical only, one spray on 1 hectare. Dealer prices from FPA monitoring, August and September 2026. Doses marked (est.) are not confirmed on a label. Always follow the label, wear protection, and use only FPA-registered products.</p>
  <table><thead><tr><th>Product</th><th>For</th><th>Dose</th><th class="num">Cost per ha</th></tr></thead><tbody>
  <?php foreach (PRODUCTS as $p): ?><tr><td><b><?= h($p[0]) ?></b><br><small class="muted"><?= h($p[1]) ?><?= $p[6] ? ' · ' . $p[6] . ' days before harvest' : '' ?></small><?= $p[7] ? '<br><small>' . h($p[7]) . '</small>' : '' ?></td>
    <td class="small"><?= h(implode(', ', array_map(fn($x) => PROBLEMS[$x]['name'], $p[2]))) ?></td><td class="small"><?= h($p[3]) ?></td><td class="num"><?= $p[4] === null ? 'not known' : ($p[4] === $p[5] ? peso($p[4], 0) : peso($p[4], 0) . ' to ' . peso($p[5], 0)) ?></td></tr><?php endforeach; ?>
  </tbody></table></section>

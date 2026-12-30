<p class="crumbs"><a href="<?= h($back) ?>">Back</a></p>
<h1><?= $id ? 'Edit expense' : 'Add expense' ?></h1>
<?= errors_box($errors) ?>
<form method="post" enctype="multipart/form-data" class="grid2 expense-form"<?= $id ? '' : ' data-new' ?> data-max-mb="<?= h(config('max_upload_mb')) ?>">
  <?= csrf_field() ?>
  <?php if (!$id): ?><input type="hidden" name="client_uuid" value=""><?php endif; ?>
  <script type="application/json" id="expense-suggestions"><?= json_encode(expense_suggestions(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
  <section class="card form-grid">
    <label>Date<input type="date" name="expense_date" id="expense_date" required value="<?= h($e['expense_date']) ?>"></label>
    <label>Stage<select name="stage" id="stage"><?= opts(STAGES, $e['stage']) ?></select></label>
    <label>Category<select name="category" id="category"><?= opts(CATEGORIES, $e['category']) ?></select></label>
    <div class="combo"><label for="item">Item</label><input name="item" id="item" required maxlength="160" value="<?= h($e['item']) ?>" placeholder="Choose or type"></div>
    <label>Quantity<input name="qty" id="qty" inputmode="decimal" value="<?= h($e['qty'] !== null && $e['qty'] !== '' ? (float)$e['qty'] : '') ?>"></label>
    <div class="combo"><label for="unit">Unit</label><input name="unit" id="unit" maxlength="30" value="<?= h($e['unit']) ?>" placeholder="Choose or type"></div>
    <label>Unit price (₱)<input name="unit_price" id="unit_price" inputmode="decimal" value="<?= h($e['unit_price']) ?>"></label>
    <label>Total (₱)<input name="total" id="total" inputmode="decimal" required value="<?= h($e['total']) ?>"><small>Filled in from quantity × unit price. You can change it.</small></label>
    <label>Supplier<input name="supplier" id="supplier" value="<?= h($e['supplier']) ?>" placeholder="e.g. agrivet store"></label>
    <label>Receipt photo or PDF<input type="file" name="receipt" id="receipt" accept="image/*,application/pdf" capture="environment"></label>
    <?php if ($e['receipt_file']): ?>
      <p class="full small"><a href="<?= url('receipt', ['id' => $id]) ?>" target="_blank" rel="noopener">View current receipt</a>
        <label class="check"><input type="checkbox" name="remove_receipt" id="remove_receipt" value="1"> Remove it</label></p>
    <?php endif; ?>
    <label class="full">Remarks<textarea name="remarks" id="remarks"><?= h($e['remarks']) ?></textarea></label>
  </section>

  <section class="card">
    <h2>Which crop is this for?</h2>
    <p class="muted small">Choose more than one to split one bill across parcels, for example one fertilizer purchase for two lots.</p>
    <div class="alloc-list">
      <?php foreach ($cycles as $c): $on = array_key_exists((int)$c['id'], $alloc); if ($c['status'] === 'Closed' && !$on) continue; ?>
        <div class="alloc-row">
          <label class="check"><input type="checkbox" name="cycles[]" value="<?= $c['id'] ?>" id="cy<?= $c['id'] ?>" data-area="<?= h((float)$c['area_ha']) ?>" <?= $on ? 'checked' : '' ?>>
            <span><?= h(cycle_label($c)) ?> <small class="muted"><?= num($c['area_ha'], 2) ?> ha</small></span></label>
          <input class="alloc-amt" name="amt[<?= $c['id'] ?>]" id="amt<?= $c['id'] ?>" inputmode="decimal" aria-label="Amount for this crop" value="<?= h($alloc[(int)$c['id']] ?? '') ?>">
        </div>
      <?php endforeach; ?>
    </div>
    <fieldset class="split-mode">
      <legend>If more than one crop, split by</legend>
      <label class="check"><input type="radio" name="split_mode" value="area" <?= $mode === 'area' ? 'checked' : '' ?>> Area (hectares)</label>
      <label class="check"><input type="radio" name="split_mode" value="equal" <?= $mode === 'equal' ? 'checked' : '' ?>> Equal parts</label>
      <label class="check"><input type="radio" name="split_mode" value="custom" <?= $mode === 'custom' ? 'checked' : '' ?>> My own amounts</label>
    </fieldset>
    <p class="small muted" id="split-preview"></p>
    <div class="row-actions">
      <button class="btn primary" type="submit">Save expense</button>
      <?php if (!$id): ?><button class="btn ghost" type="submit" name="add_another" value="1">Save and add another</button><?php endif; ?>
    </div>
  </section>
</form>
<?php if ($id): ?><div class="card narrow"><?= delete_button('expense', $id, $back, 'Delete this expense') ?></div><?php endif; ?>

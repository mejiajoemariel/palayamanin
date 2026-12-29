<h1>Settings</h1>
<div class="grid2">
  <div class="card">
    <h2>Account</h2>
    <p>Logged in as <b><?= h($u['username']) ?></b>.</p>
    <?php if (!$u['email']): ?><div class="flash warn">Add your email, so you can get back in if you forget your password.</div><?php endif; ?>
    <?= errors_box($detailErrors) ?>
    <form method="post" class="stack">
      <?= csrf_field() ?><input type="hidden" name="action" value="details">
      <label>Name<input name="name" id="name" autocomplete="name" maxlength="120" required value="<?= h($u['name']) ?>"></label>
      <label>Email<input type="email" name="email" id="email" autocomplete="email" maxlength="190" required value="<?= h($u['email']) ?>"></label>
      <label>Current password<input type="password" name="current" id="current-details" autocomplete="current-password" required></label>
      <button class="btn primary" type="submit">Save details</button>
    </form>
  </div>
  <div class="card">
    <h2>Change password</h2>
    <?= errors_box($errors) ?>
    <form method="post" class="stack">
      <?= csrf_field() ?>
      <label>Current password<input type="password" name="current" id="current" autocomplete="current-password" required></label>
      <label>New password (10+ characters)<input type="password" name="new" id="new" autocomplete="new-password" required></label>
      <label>New password again<input type="password" name="new2" id="new2" autocomplete="new-password" required></label>
      <button class="btn primary" type="submit">Change password</button>
    </form>
  </div>
</div>
<div class="card">
  <p><a href="<?= url('farms') ?>">Farms and parcels</a><?php if (is_admin()): ?> · <a href="<?= url('accounts') ?>">Accounts</a><?php endif; ?></p>
  <form method="post" action="<?= url('logout') ?>"><?= csrf_field() ?><button class="btn ghost" type="submit">Log out</button></form>
</div>
<?= install_card() ?>

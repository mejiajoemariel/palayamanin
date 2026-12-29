<h1>Settings</h1>
<div class="grid2">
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
  <div class="card">
    <h2>Account</h2>
    <p>Logged in as <b><?= h(current_user()['username']) ?></b>.</p>
    <p><a href="<?= url('farms') ?>">Farms and parcels</a></p>
    <form method="post" action="<?= url('logout') ?>"><?= csrf_field() ?><button class="btn ghost" type="submit">Log out</button></form>
  </div>
</div>
<?= install_card() ?>

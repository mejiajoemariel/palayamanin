<div class="auth">
  <div class="card">
    <div class="brand big">Palay <span>Farm Diary</span></div>
    <?php if ($mode === 'setup'): ?>
      <h1>Create your owner account</h1>
      <p class="muted">This is done once. Only this account can log in.</p>
    <?php else: ?>
      <h1>Log in</h1>
    <?php endif; ?>
    <?= errors_box($errors) ?>
    <form method="post" class="stack">
      <?= csrf_field() ?>
      <label>Username<input name="username" id="username" autocomplete="username" required value="<?= h($_POST['username'] ?? '') ?>"></label>
      <label>Password<input type="password" name="password" id="password" autocomplete="<?= $mode === 'setup' ? 'new-password' : 'current-password' ?>" required></label>
      <?php if ($mode === 'setup'): ?>
        <label>Type the password again<input type="password" name="password2" id="password2" autocomplete="new-password" required></label>
      <?php endif; ?>
      <button class="btn primary" type="submit"><?= $mode === 'setup' ? 'Create account' : 'Log in' ?></button>
    </form>
  </div>
</div>

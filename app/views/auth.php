<?php
$new = in_array($mode, ['setup', 'signup', 'reset'], true); // choosing a new password
$head = ['setup' => 'Create your owner account', 'signup' => 'Create your account', 'login' => 'Log in', 'forgot' => 'Forgot password', 'sent' => 'Check your email', 'reset' => 'Choose a new password', 'expired' => 'This link no longer works'][$mode];
$button = ['setup' => 'Create account', 'signup' => 'Sign up', 'login' => 'Log in', 'forgot' => 'Send me a link', 'reset' => 'Save password'][$mode] ?? null;
?>
<div class="auth">
  <div class="card">
    <div class="brand big">Palay <span>Farm Diary</span></div>
    <?php if (in_array($mode, ['login', 'signup'], true)): ?><p class="muted">Track your palay and corn from seeds to selling: expenses, crop calendar, pests, harvest and profit per hectare. Free to use.</p><?php endif; ?>
    <h1><?= $head ?></h1>
    <?php if ($mode === 'setup'): ?><p class="muted">This is done once. This account manages the app.</p><?php endif; ?>
    <?php if ($mode === 'forgot'): ?><p class="muted">Type your username or email. We will email you a link for choosing a new password.</p><?php endif; ?>
    <?php if ($mode === 'sent'): ?><p>If an account matches, a link is on its way to its email. It works for 1 hour. Look in Spam too.</p><?php endif; ?>
    <?php if ($mode === 'expired'): ?><p>It was already used or is too old. Ask for a new one.</p><p><a class="btn primary" href="<?= url('forgot') ?>">Get a new link</a></p><?php endif; ?>
    <?php if ($mode === 'reset'): ?><p class="muted">For the account <b><?= h($account['username']) ?></b>.</p><?php endif; ?>
    <?= errors_box($errors) ?>
    <?php if ($button): ?>
    <form method="post" class="stack" data-auth>
      <?= csrf_field() ?>
      <?php if ($mode === 'signup'): ?>
        <label>Your name<input name="name" id="name" autocomplete="name" maxlength="120" required value="<?= h($_POST['name'] ?? '') ?>"></label>
        <label>Email (for a forgotten password)<input type="email" name="email" id="email" autocomplete="email" maxlength="190" required value="<?= h($_POST['email'] ?? '') ?>"></label>
        <div class="hp" aria-hidden="true"><label>Website<input name="website" id="website" tabindex="-1" autocomplete="off"></label></div>
      <?php endif; ?>
      <?php if ($mode === 'forgot'): ?>
        <label>Username or email<input name="who" id="who" autocomplete="username" autocapitalize="none" required value="<?= h($_POST['who'] ?? '') ?>"></label>
      <?php elseif ($mode !== 'reset'): ?>
        <label>Username<input name="username" id="username" autocomplete="username" autocapitalize="none" maxlength="60" required value="<?= h($_POST['username'] ?? '') ?>"></label>
      <?php endif; ?>
      <?php if ($mode !== 'forgot'): ?>
        <label><?= $new ? 'Password (10+ characters)' : 'Password' ?><input type="password" name="password" id="password" autocomplete="<?= $new ? 'new-password' : 'current-password' ?>" required></label>
      <?php endif; ?>
      <?php if ($new): ?>
        <label>Type the password again<input type="password" name="password2" id="password2" autocomplete="new-password" required></label>
      <?php endif; ?>
      <?php if ($mode === 'signup'): ?>
        <label class="agree"><input type="checkbox" name="agree" id="agree" value="1" required<?= !empty($_POST['agree']) ? ' checked' : '' ?>>
          <span>I agree that this app keeps my name, email and the farm records I enter. Other users can't see them. The app's admin can see my name, username and email on the accounts page, and runs the server where records are stored.</span></label>
      <?php endif; ?>
      <button class="btn primary" type="submit"><?= $button ?></button>
    </form>
    <?php endif; ?>
    <?php if ($mode === 'login'): ?>
      <p class="auth-links"><a href="<?= url('forgot') ?>">Forgot password?</a></p>
      <p class="auth-links">New here? <a class="btn ghost" href="<?= url('signup') ?>">Sign up free</a></p>
    <?php elseif (in_array($mode, ['signup', 'forgot', 'sent', 'expired'], true)): ?>
      <p class="auth-links"><?= $mode === 'signup' ? 'Already have an account? ' : '' ?><a href="<?= url('login') ?>"><?= $mode === 'signup' ? 'Log in' : 'Back to log in' ?></a></p>
    <?php endif; ?>
  </div>
</div>

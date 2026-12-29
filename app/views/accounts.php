<div class="page-head"><h1>Accounts</h1><span class="muted"><?= $count ?> <?= $count === 1 ? 'account' : 'accounts' ?></span></div>
<?php if ($link): ?>
  <div class="card">
    <h2>Password link for <?= h($link['who']) ?></h2>
    <p>Send this link to them yourself. It works once, within 24 hours. Anyone who has it can open the account.</p>
    <label>Link<input id="reset-link" readonly value="<?= h($link['url']) ?>"></label>
  </div>
<?php endif; ?>
<div class="card">
  <p class="muted">Anyone can sign up. Each account sees only its own records, and this page doesn't show them to you.</p>
  <form method="get" class="filters"><input type="hidden" name="p" value="accounts">
    <label>Find<input name="find" id="find" value="<?= h($find) ?>" placeholder="Name, username or email"></label><button class="btn ghost" type="submit">Find</button></form>
  <div class="tablewrap"><table>
    <thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Signed up</th><th>Last login</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
      <tr>
        <td><b><?= h($u['name'] ?: $u['username']) ?></b><?= $u['is_admin'] ? ' <span class="chip on">Admin</span>' : '' ?><?= $u['status'] === 'off' ? ' <span class="chip bad">Turned off</span>' : '' ?></td>
        <td><?= h($u['username']) ?></td><td><?= h($u['email']) ?></td><td><?= dmy($u['created_at']) ?></td><td><?= dmy($u['last_login']) ?></td>
        <td class="actions"><?php if (!$u['is_admin']): ?>
          <form method="post" action="<?= url('accounts') ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
            <?php if ($u['status'] === 'active'): ?><button class="btn small ghost" name="do" value="link" type="submit">Password link</button> <?php endif; ?>
            <button class="btn small ghost" name="do" value="<?= $u['status'] === 'active' ? 'off' : 'on' ?>" type="submit"><?= $u['status'] === 'active' ? 'Turn off' : 'Turn on' ?></button>
          </form>
        <?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$users): ?><tr><td colspan="6" class="muted">No account matches.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>

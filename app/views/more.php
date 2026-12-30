<h1>More</h1>
<div class="quick-grid">
  <a class="quick" href="<?= url('expenses') ?>"><b>Expenses</b><span>All bills and receipts</span></a>
  <a class="quick" href="<?= url('diary') ?>"><b>Diary</b><span>Pests, diseases, field notes</span></a>
  <a class="quick" href="<?= url('photos') ?>"><b>Photos</b><span>Gallery by crop and date</span></a>
  <a class="quick" href="<?= url('guide') ?>"><b>Pest and disease guide</b><span>Signs, limits, what to do</span></a>
  <a class="quick" href="<?= url('workers') ?>"><b>Workers</b><span>Shares, bale and balances</span></a>
  <a class="quick" href="<?= url('report') ?>"><b>Reports</b><span>Profit, seasons, varieties, costs</span></a>
  <a class="quick" href="<?= url('farms') ?>"><b>Farms and parcels</b><span>Areas, soil, water source</span></a>
  <a class="quick" href="<?= url('settings') ?>"><b>Settings</b><span>Name, email, password, log out</span></a>
  <?php if (is_admin()): ?><a class="quick" href="<?= url('accounts') ?>"><b>Accounts</b><span>People who signed up</span></a><?php endif; ?>
</div>
<?= install_card() ?>

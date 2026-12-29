# Palay Farm Diary (Phases 1 and 2)

A private web app for one owner to track palay production: farms and parcels, crops per season, expenses (with receipts and split bills), workers' harvest shares and cash advances (bale), harvest, sales, payments and profit per hectare.

Built with plain PHP 8 and MySQL, so it runs on Hostinger shared hosting with no extra tools.

## What's in the folder

```
public/     → goes INTO public_html (the only part the web can reach)
app/        → the program and your config. Goes NEXT TO public_html, never inside it
storage/    → receipt photos. Goes NEXT TO public_html, never inside it
database/   → schema.sql, imported once
```

## Put it on Hostinger (about 15 minutes)

1. **Check PHP.** In hPanel, open your website, then **Advanced → PHP Configuration**. Choose PHP 8.1 or newer (8.3 is best). The `pdo_mysql` and `fileinfo` extensions are on by default.
2. **Create the database.** Go to **Databases → MySQL Databases**. Create a database and a user with a strong password. Write down the database name, the user name and the password. Both names start with something like `u123456789_`.
3. **Load the tables.** Click **Enter phpMyAdmin** next to the new database. Open the **Import** tab, choose `database/schema.sql` and click **Import**.
4. **Upload the files.** Open **Files → File Manager** and go to `domains/YOUR-DOMAIN/`. You will see the `public_html` folder there.
   - Upload `palay-app.zip` into `domains/YOUR-DOMAIN/` and **Extract** it.
   - Move everything inside `public/` (the `index.php` and `.htaccess` files and the `assets` folder) into `public_html`. To see `.htaccess`, turn on "Show hidden files" in File Manager settings.
   - Leave `app/`, `storage/` and `database/` where they are, next to `public_html`.

   The result should look like this:
   ```
   domains/YOUR-DOMAIN/
     app/
     storage/uploads/
     database/
     public_html/
       index.php
       .htaccess
       assets/
   ```
5. **Add your database details.** In `app/`, copy `config.sample.php` and name the copy `config.php`. Edit it and enter the database name, user and password from step 2.
6. **Turn on SSL.** Go to **Security → SSL** and install the free certificate. Then edit `public_html/.htaccess` and remove the `#` from the last three lines so the site always uses https.
7. **Create your account.** Open your website. The first visit asks you to create the owner account (a password of at least 10 characters). After that, only this account can log in.

## First steps in the app

1. **Farms**: add your farm, then each parcel (lote) with its area in hectares.
2. **Crops**: start a crop for the season on each parcel. You can set a **palay price per kg**, which is used to value worker shares and unsold palay.
3. **Workers**: add your workers, then open the crop's **Workers** tab and set each worker's share (% of the gross harvest).
4. Record expenses, cash advances (bale), the harvest, sales and payments as they happen. On a phone, tap the green **+** button.

## How the numbers work

- **Worker share** = share % × gross harvest (kg), taken before any other deduction. Cash advances (bale) are subtracted at settlement. The rest can be paid in palay, cash or both. The **Settlement slip** shows the full computation, with signature lines.
- Palay handed to workers leaves your stock, but it isn't counted as a sale.
- **True profit** = value of the whole harvest − worker shares − expenses. Sold palay counts at its sale price. Unsold palay counts at the crop's palay price, or at your average sale price if no price is set.
- **Cash profit** = money received from buyers − expenses − cash paid to workers.
- **Cost per kg** and **cost per hectare** include worker shares.
- One bill can be **split across crops** by area, in equal parts, or by amounts you enter.

## Phase 2: crop calendar, Key Checks and reminders

- **Crop age** on the dashboard: days after transplanting (DAT) for transplanted crops, days after sowing (DAS) for direct-seeded ones. Add the seedbed sowing date to transplanted crops for a better harvest estimate.
- **Calendar tab** on each crop: growth stages with dates (panicle initiation ≈ maturity − 52 DAS, flowering ≈ maturity − 30 DAS) and a task list from PalayCheck 2022 and your abono protocol. Fertilizer tasks show bags for your actual area and remind you to check the leaf color chart (LCC) first. If you change the planting date, pending tasks move with it. Tasks you marked done stay as they are.
- **Key Checks tab**: the 9 PalayCheck Key Checks, with what you measured, the result and the date.
- **Reminders**: the dashboard and the Tasks page list what is overdue (up to 2 weeks) and due within 7 days. For an optional daily email, set `reminder_email` and `mail_from` in `app/config.php`. Then add a cron job in hPanel (**Advanced → Cron Jobs**), daily at 6:00 AM:
  `/usr/bin/php /home/YOUR-USER/domains/YOUR-DOMAIN/app/cron/reminders.php`
  Use an email address on your own domain for `mail_from` (create it in hPanel **Emails**), otherwise the reminder may land in spam.

### Already installed Phase 1?

Upload the new files over the old ones, but keep your `app/config.php`. Then run these in phpMyAdmin **Import**, in this order:
1. `database/migrate-001-sowing-date.sql`
2. `database/migrate-002-phase2.sql`

Open each crop and click **Save** once to build its calendar.

## Install on a phone and use without signal

Open the site on the phone, log in, then go to **More → Put the app on your home screen**. On iPhone this is Safari's **Share → Add to Home Screen**. Log in once inside the installed app while you have signal.

- **Reading:** the main pages and up to 6 active crops are kept on the device, with the time they were saved.
- **Adding expenses:** a new expense saved without signal (receipt included) waits on the device. It is sent the next time you open the app with signal while logged in. It is recorded only once, even if it is sent twice.
- **Everything else** (harvest, sales, bale, tasks, edits) needs signal. The app checks first and keeps what you typed on the page.
- **Privacy:** saved pages can be read by anyone who can unlock the phone, without the app password. Logging out deletes them. Expenses not yet sent stay until you log in again.
- When a file in `assets/` changes, raise `VERSION` in `sw.js` and the `?v=` numbers in `app/views/layout.php` and `offline.html`.

## Safety

- The web can only reach `public_html`. Your config and receipt photos stay outside it, and receipts open only when you are logged in.
- Passwords are stored as hashes. Every form has CSRF protection. After 5 wrong logins, the login is blocked for 15 minutes.
- **Backups:** Hostinger makes backups depending on your plan (**Files → Backups**). Also export the database from phpMyAdmin (**Export → Quick → SQL**) after every season.

## Planned for later phases

Phase 3: monitoring against PhilRice targets, farm diary with photos, pest thresholds and IPM, treatment follow-ups. Phase 4: dashboard and reports. Phase 5: Filipino labels.

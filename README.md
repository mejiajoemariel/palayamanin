# Palay Farm Diary (Phases 1 to 4, palay and corn)

A web app for farmers to track palay and corn production: farms and parcels, crops per season, expenses (with receipts and split bills), workers' harvest shares and cash advances (bale), harvest, sales, payments and profit per hectare.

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
7. **Create your account.** Open your website. The first visit asks you to create the owner account (a password of at least 10 characters). This account is also the admin. After that, anyone can sign up from the login page.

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

## Phase 3: monitoring, diary and photos

- **Monitoring tab** on each crop: record tillers, height, water depth, leaf color (LCC), plant stand, panicles and golden grains. Each reading is compared with its PalayCheck 2022 target for that crop age, and four charts show the field against the target. Targets marked (est.) are typical values, not PhilRice limits. Plant stand and panicle counts can be copied to Key Checks 4 and 5.
- **Diary**: pests, diseases, nutrient problems, weeds or plain field notes, with weather, GPS spot, natural enemies and photos. Counts are compared with the PalayCheck action limit for the crop's stage. The steps shown are from the PhilRice field guides, with pesticide as the last step.
- **Follow-ups**: every open problem puts one "Check again" task on the task list: 3 days if over the limit or after an insecticide or molluscicide, otherwise 7 days. These intervals are app defaults, not PhilRice rules, and can be moved.
- **Treatments**: product or work done, dose, cost and days to wait before harvest (PHI). The cost can be added to Expenses at the same time. The app warns when the wait ends after the expected harvest, or when no wait was recorded.
- **Photos**: a gallery by day, crop and problem. The phone makes photos smaller before sending. They are stored with the receipts in `storage/uploads` and open only when logged in.
- **Pest and disease guide**: signs, limits, steps, and pesticide costs per hectare. Content is in `app/lib/health.php`.
- **Database**: six new tables, created by the app itself on the first visit after the update (`database/migrate-004-phase3.sql`). Existing tables are not changed.
- **Without signal**: the Monitoring and Diary tabs and the guide can be read. Saving entries and seeing photos needs signal.

## Corn (yellow corn for feeds)

- **Start a crop → Crop: Corn.** The Syngenta NK and Dekalb hybrids sold in the Philippines are in the variety list, with maturity days and plants per hectare from the companies' own pages. Any other hybrid can be typed in. All content is in `app/lib/corn.php`.
- **Calendar**: crop age in days after planting (DAP), growth stages, and tasks from the DA Region 2 corn technoguide. Silking is estimated as maturity minus 52 days.
- **Fertilizer**: 8.5 bags 14-14-14 at planting and 2.75 bags urea at about 4 weeks, per hectare. This is the BSWM guide map amount for soil that needs 120-60-60. It is not the palay abono protocol, and a soil test can lower it.
- **Checklist**: nine checks in the PalayCheck layout, drawn from the DA guide. It is the app's own list, not an official Key Check system.
- **Monitoring**: height, leaf collars, plants and ears on 10 m², black layer and grain moisture.
- **Diary and guide**: corn pests, diseases and deficiencies. The DA guides give no fall armyworm limit, so the one used is from India's maize institute (ICAR): 10% of plants up to mid whorl, 20% after.
- **Harvest**: record shelled grain. When the recorded moisture is above 14%, the Harvest tab also shows the weight at 14%.
- **Money**: worker shares, bale, sales and profit work as for palay. Unsold stock, yield and cost per kg are shown per crop, never added together.
- **Database**: `database/migrate-005-corn.sql` adds columns only, on the first visit after the update. Every crop already saved stays palay. The crop can't be changed once it has checks, diary entries or finished tasks.

## Phase 4: dashboard and reports

- **Choose what to see:** all farms, one farm or one parcel, and the current crops or a past season (view only).
- **Net income** and **cost per kg** count only harvested crops that have a price. Money spent on crops still growing is shown beside them.
- **Parcels** are colored by crop stage, with a red or orange edge when something needs attention. To draw a parcel to scale, open **Farms → Edit** and add its corners by phone GPS while walking around it. Without corners it shows as a block sized by its hectares.
- **Alerts** come from field checks (14 days, water 5 days), open pest problems, pre-harvest intervals, overdue tasks, and the weather.
- **Weather** needs the farm's location (**Farms → Edit farm**). The forecast is from Open-Meteo and typhoons from GDACS. Only a place rounded to about 11 km is sent. Results are kept for an hour and shared by everyone near that place. The free limit counts per internet address, so if the server is refused, the phone asks Open-Meteo directly and the answer is used for that login only. Warnings start at PAGASA Signal 1 wind (39 km/h), 50 mm of rain in a day, or a tropical cyclone within 1,500 km (these limits are app defaults, in `app/lib/weather.php`). They are not official: the app links to PAGASA.
- **Open-Meteo is free only for apps without ads or subscriptions**, up to 10,000 calls a day. If the app starts earning money, it needs their paid plan.
- **Reports** compare seasons, varieties, parcels and costs, for palay and corn apart, with **Download for Excel** and **Print**. Averages are total harvest or money over total hectares.
- **Database**: `database/migrate-006-dashboard.sql` adds one table and three empty columns on the first visit after the update.

## Install on a phone and use without signal

Open the site on the phone, log in, then go to **More → Put the app on your home screen**. On iPhone this is Safari's **Share → Add to Home Screen**. Log in once inside the installed app while you have signal.

- **Reading:** the main pages and up to 6 active crops are kept on the device, with the time they were saved.
- **Adding expenses:** a new expense saved without signal (receipt included) waits on the device. It is sent the next time you open the app with signal while logged in. It is recorded only once, even if it is sent twice.
- **Everything else** (harvest, sales, bale, tasks, edits) needs signal. The app checks first and keeps what you typed on the page.
- **Privacy:** saved pages can be read by anyone who can unlock the phone, without the app password. Logging out deletes them. Expenses not yet sent stay until you log in again.
- When a file in `assets/` changes, raise `VERSION` in `sw.js` and the `?v=` numbers in `app/views/layout.php` and `offline.html`.

## Accounts

- **Sign up** is open to anyone, with no approval. Each account starts empty and sees only its own farms, crops, workers, expenses, photos and receipts.
- **The first account is the admin.** Under **More → Accounts** it can see who signed up, turn an account off or on, and make a one-time password link. Farm records of others are not shown there.
- **Forgot password** emails a one-time link that works for 1 hour. Set `mail_from` (an address on your own domain) and `base_url` in `app/config.php`. A new password logs out every other device.
- **Limits:** 20 new accounts a day per connection, 300 in total per day, and 300 MB of photos and receipts per account (`max_storage_mb`; the admin has no limit).
- **For developers:** the rules that keep records apart are at the top of `app/lib/accounts.php`.

## Safety

- The web can only reach `public_html`. Your config and receipt photos stay outside it, and receipts open only when you are logged in.
- Passwords are stored as hashes. Every form has CSRF protection. After 5 wrong tries for a username, it is blocked on that connection for 15 minutes.
- **Backups:** Hostinger makes backups depending on your plan (**Files → Backups**). Also export the database from phpMyAdmin (**Export → Quick → SQL**) after every season.

## Planned for later phases

Phase 5: Filipino labels.

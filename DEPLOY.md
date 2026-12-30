# Deploying with Hostinger Git

This repository is the web root of **palayamanin.jmtechnologies.net**
(`/home/u660907110/domains/jmtechnologies.net/public_html/palayamanin`).

The program (`app/`), receipt photos (`storage/`) and database files (`database/`) sit inside the web root. `.htaccess` blocks all of them, along with `.git` and `*.md`, `*.sql` and `*.sample.php` files. Only `index.php`, `assets/` and the app files `sw.js`, `manifest.webmanifest` and `offline.html` are served.

Kept on the server only, never in Git:
- `app/config.php`: database login (copy `app/config.sample.php`)
- `storage/uploads/*`: receipt photos

## One-time setup (hPanel → Websites → jmtechnologies.net → Advanced → GIT)

1. Empty the folder `public_html/palayamanin` (it only holds Hostinger's default page). Don't touch other folders.
2. Copy the **SSH key** shown on the GIT page. Add it on GitHub at https://github.com/mejiajoemariel/palayamanin/settings/keys/new and leave "Allow write access" unticked.
3. Create the repository link:
   - Repository: `git@github.com:mejiajoemariel/palayamanin.git`
   - Branch: `main`
   - Install path: `palayamanin` (inside public_html)
4. Click **Deploy**.
5. Open https://palayamanin.jmtechnologies.net. The first visit shows **Connect the database**. Enter the database name, user and password from hPanel → Databases. The app tests them and saves `app/config.php` on the server, never in Git. This page disappears once the file exists. It only accepts a database on the same server (localhost).
6. Turn on **Auto deployment** and copy the webhook URL into GitHub under Settings → Webhooks (push events).
7. Next, the app creates its tables and asks you to create the owner account.

**Updating to Phase 3:** first make a database backup (hPanel → Databases → phpMyAdmin → Export). Then update the files. The app adds its six new tables on the first visit. Going back to the older version is safe: it ignores the new tables.

**Updating to corn:** back up the database the same way. The app adds five columns on the first visit and changes no record. The older version ignores them, but it would show corn crops as palay.

**Updating to accounts (open signup):** back up the database first. On the first visit the app adds an owner to every farm, worker and expense, and gives all existing records to the first account, which becomes the admin. Then add `base_url` and `mail_from` to `app/config.php` and test **Forgot password**. Don't go back to an older version once other people have signed up: older versions show everyone's records to every login. To go back, restore the backup too.

**Updating to the dashboard (Phase 4):** back up the database first. The app adds one table and three empty columns on the first visit and changes no record. The server must be able to reach `api.open-meteo.com`, `geocoding-api.open-meteo.com` and `www.gdacs.org` for the weather. Going back to the version before it is safe.

After that, every push to `main` updates the site. Your config and receipts stay as they are.

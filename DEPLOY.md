# Deploying with Hostinger Git

This repository is the web root of **palayamanin.jmtechnologies.net**
(`/home/u660907110/domains/jmtechnologies.net/public_html/palayamanin`).

The program (`app/`), receipt photos (`storage/`) and database files (`database/`) sit inside the web root. `.htaccess` blocks all of them, along with `.git` and `*.md`, `*.sql` and `*.sample.php` files. Only `index.php` and `assets/` are served.

Kept on the server only, never in Git:
- `app/config.php`: database login (copy `app/config.sample.php`)
- `storage/uploads/*`: receipt photos

## One-time setup (hPanel → Websites → jmtechnologies.net → Advanced → GIT)

1. Empty the folder `public_html/palayamanin` (it only holds Hostinger's default page). Don't touch other folders.
2. Copy the **SSH key** shown on the GIT page and add it to the GitHub repo under Settings → Deploy keys (read only).
3. Create the repository link:
   - Repository: `git@github.com:mejiajoemariel/palayamanin.git`
   - Branch: `main`
   - Install path: `palayamanin` (inside public_html)
4. Click **Deploy**.
5. Put `app/config.php` in `public_html/palayamanin/app/` with the database name, user and password.
6. Turn on **Auto deployment** and copy the webhook URL into GitHub under Settings → Webhooks (push events).
7. Open https://palayamanin.jmtechnologies.net. On the first visit, the app creates its tables and asks you to create the owner account.

After that, every push to `main` updates the site. Your config and receipts stay as they are.

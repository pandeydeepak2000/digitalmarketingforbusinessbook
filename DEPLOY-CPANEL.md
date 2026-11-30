# Deploy to cPanel — digitalmarketingforbusinessbook.com

Run these in **cPanel → Advanced → Terminal**, one block at a time, and read the output before going on.

Assumption (checked in step 1): the site folder is `~/digitalmarketingforbusinessbook.com`, it is a Git clone of
`github.com/pandeydeepak2000/digitalmarketingforbusinessbook`, branch `main`.

---

## 1. Go to the site and look (changes nothing)

```bash
cd ~/digitalmarketingforbusinessbook.com || ls ~
pwd
ls wp-config.php wp-load.php
git remote -v
git branch --show-current
git status --short | head -30
php -v | head -1
```

- If `cd` fails, the `ls ~` output shows your folders: use the folder that contains `wp-config.php` for this domain in every step.
- `php -v` should be 8.1 or newer. If it is older, use `/opt/cpanel/ea-php82/root/usr/bin/php` wherever this guide says `php`.
- If `git status` says **not a git repository**, do step 2 and then follow **Appendix A** instead of step 3.
- If `git status` lists modified (`M`) files under `wp-content/themes/twentytwentyfive/` (WordPress auto-updated the theme), that is expected: step 3 handles it.

## 2. Backups (do not skip)

```bash
mkdir -p ~/private-backups && chmod 700 ~/private-backups
cd ~/digitalmarketingforbusinessbook.com
STAMP=$(date +%F-%H%M)
tar -czf ~/private-backups/dmb-files-$STAMP.tar.gz --exclude=wp-content/cache .
cp -p wp-config.php ~/private-backups/dmb-wp-config.php.$STAMP
cp -p .htaccess ~/private-backups/dmb-htaccess.$STAMP
git rev-parse HEAD > ~/private-backups/dmb-pre-deploy-head.txt 2>/dev/null
DBN=$(grep -oP "define\(\s*'DB_NAME',\s*'\K[^']+" wp-config.php | tail -1)
DBU=$(grep -oP "define\(\s*'DB_USER',\s*'\K[^']+" wp-config.php | tail -1)
MYSQL_PWD=$(grep -oP "define\(\s*'DB_PASSWORD',\s*'\K[^']+" wp-config.php | tail -1) mysqldump -u "$DBU" "$DBN" > ~/private-backups/dmb-db-$STAMP.sql
ls -lh ~/private-backups/
```

The `dmb-db-….sql` file must be larger than 100 KB. If it is 0 bytes, stop and take the database backup from cPanel → **Backup** instead.

## 3. Pull the new code

The server's own `.htaccess` edit (the cPanel "ea-php82" PHP handler) is already included in the repository version, so resetting `.htaccess` below keeps PHP 8.2. `wp-config.php` and the old database dump are no longer stored in Git (the repository is public). Git would delete them during the pull, so the long line below moves them out of the folder, pulls, and moves `wp-config.php` straight back (the site is offline for about a second). The database dump stays in `~/private-backups/`, out of the public web folder.

```bash
cd ~/digitalmarketingforbusinessbook.com
cp -p wp-config.php ~/private-backups/dmb-wp-config.live
cp -p .htaccess ~/private-backups/dmb-htaccess.server
git diff > ~/private-backups/dmb-server-changes-$(date +%F).patch
git checkout -- .htaccess wp-content/themes/twentytwentyfive 2>/dev/null
git fetch origin
git log --oneline HEAD..origin/main
mv wp-config.php ~/private-backups/dmb-wp-config.moved ; mv digitalmarketingforbusinessbook_live_database.sql ~/private-backups/ 2>/dev/null ; git merge --ff-only origin/main ; mv ~/private-backups/dmb-wp-config.moved wp-config.php
ls -la wp-config.php || cp -p ~/private-backups/dmb-wp-config.live wp-config.php
git log -1 --oneline
git status --short | head
```

- The last line must show the newest commit on GitHub.
- **"Not possible to fast-forward"** or **"would be overwritten"**: stop and send the output (wp-config.php is already restored).
- `ls -la wp-config.php` must list the file. If it does not: `cp -p ~/private-backups/dmb-wp-config.live wp-config.php`.

## 4. Permissions and syntax check

```bash
cd ~/digitalmarketingforbusinessbook.com
chmod 644 .htaccess ads.txt wp-content/mu-plugins/dmb-core.php
chmod 640 wp-config.php
find wp-content/mu-plugins tools wp-content/uploads/dmb-covers -type d -exec chmod 755 {} \;
php -l wp-content/mu-plugins/dmb-core.php
php -l wp-content/themes/twentytwentyfive/functions.php
```

If the site shows 403 or 500 after `chmod 640`, run `chmod 644 wp-config.php`.

## 5. Update the database (articles, pages, settings)

First a **dry run**, which changes nothing:

```bash
cd ~/digitalmarketingforbusinessbook.com
php tools/dmb-content/apply.php
```

Expected end: about `45 change(s) pending`. Lines saying `SKIPPED` mean a post was not found; send the output before continuing.

Apply, then run again to confirm:

```bash
php tools/dmb-content/apply.php --apply
php tools/dmb-content/apply.php | tail -1
```

The second command must say `0 change(s) pending`. Note the `Backup of previous values:` path that was printed.

What it does: publishes the 8 new articles and the refreshed versions of the 4 existing ones (old URLs ending in `-2024` redirect with 301), publishes the Privacy Policy (it was a draft, so the link gave 404), rewrites About / Contact / Terms / Disclaimer, adds Editorial Policy, trashes the WordPress Sample Page, sets the author name, closes comments, fixes the broken featured image path and rebuilds the permalink rules (category pages returned 404).

## 6. Check the live site

```bash
B=https://digitalmarketingforbusinessbook.com
for u in / /about-us/ /contact-us/ /privacy-policy/ /terms-of-service/ /disclaimer/ /editorial-policy/ /category/b2b-marketing/ /google-ads-for-b2b-lead-generation/ /ads.txt /robots.txt /wp-sitemap.xml; do
  printf "%-45s %s\n" "$u" "$(curl -s -o /dev/null -w '%{http_code}' $B$u)"; done
for u in /wp-config.php /README.md /DEPLOY-CPANEL.md /tools/dmb-content/apply.php /.git/config /xmlrpc.php; do
  printf "%-45s %s (want 403 or 404)\n" "$u" "$(curl -s -o /dev/null -w '%{http_code}' $B$u)"; done
curl -s -o /dev/null -w "old URL -> %{http_code} %{redirect_url}\n" $B/b2b-saas-seo-high-intent-keyword-strategy-2024/
curl -s -o /dev/null -w "http    -> %{http_code} %{redirect_url}\n" http://digitalmarketingforbusinessbook.com/
curl -s $B/ | grep -c "pagead2.googlesyndication.com"
cat ads.txt
```

Expected: content URLs `200`, protected URLs `403`/`404`, old URL and http `301`, AdSense count `1`.

- If the site shows **"too many redirects"** after the deploy, the HTTPS rule in `.htaccess` conflicts with your host: delete the block under `# 0. Force HTTPS` in `.htaccess` (File Manager) and enable **Force HTTPS Redirect** in cPanel → Domains instead.
- Open the site on your phone and laptop. Send yourself a test message from **Contact Us** and check it arrives at `contact@digitalmarketingforbusinessbook.com`. If it does not, create that mailbox in cPanel → Email Accounts (or change the admin email in wp-admin → Settings → General) and configure GoSMTP.
- If you use Cloudflare or another cache, purge it.

## 7. Google AdSense and Search Console

1. AdSense → **Sites** → add `digitalmarketingforbusinessbook.com`. The AdSense code is already on every page and `ads.txt` is live.
2. AdSense → **Privacy & messaging** → **European regulations** → create and publish a consent message for this site (required for visitors in the EEA, UK and Switzerland; the site already sends Consent Mode signals).
3. AdSense → **Ads** → turn on **Auto ads** for the site.
4. AdSense → Sites → **Request review**. Approval usually takes from a few days to a few weeks. Never click your own ads.
5. Search Console → **Sitemaps** → submit `wp-sitemap.xml`. Use **URL Inspection → Request indexing** for the home page and a few new articles.

## 8. Security — do this today

The old `wp-config.php` with the database password and a full database dump were in the public GitHub history.

1. cPanel → **MySQL Databases** → Current Users → change the password of this site's database user. Put the new password in `wp-config.php` (`DB_PASSWORD`) with File Manager, then reload the site.
2. Get new keys from `https://api.wordpress.org/secret-key/1.1/salt/` and replace the 8 `AUTH_KEY … NONCE_SALT` lines in `wp-config.php` (everyone is logged out once).
3. Change the WordPress `admin` password (the dump contained its password hash). Better: create a new administrator with a different username and delete `admin`, attributing content to the new user.
4. GitHub → repository **Settings → Change visibility → Private** (recommended).

## Rollback

Code:

```bash
cd ~/digitalmarketingforbusinessbook.com
git reset --keep $(cat ~/private-backups/dmb-pre-deploy-head.txt)
cp -p ~/private-backups/dmb-wp-config.live wp-config.php
```

Database (overwrites the whole database with the step-2 backup):

```bash
cd ~/digitalmarketingforbusinessbook.com
DBN=$(grep -oP "define\(\s*'DB_NAME',\s*'\K[^']+" wp-config.php | tail -1)
DBU=$(grep -oP "define\(\s*'DB_USER',\s*'\K[^']+" wp-config.php | tail -1)
ls ~/private-backups/dmb-db-*.sql
MYSQL_PWD=$(grep -oP "define\(\s*'DB_PASSWORD',\s*'\K[^']+" wp-config.php | tail -1) mysql -u "$DBU" "$DBN" < ~/private-backups/dmb-db-YYYY-MM-DD-HHMM.sql
```

(replace the file name with the one `ls` printed).

---

## Appendix A — the site folder is not a Git clone yet

After the step-2 backup:

```bash
cd ~/digitalmarketingforbusinessbook.com
cp -p wp-config.php ~/private-backups/dmb-wp-config.live
git init -q
git remote add origin https://github.com/pandeydeepak2000/digitalmarketingforbusinessbook.git
git fetch origin main
git checkout -f -B main origin/main
cp -p ~/private-backups/dmb-wp-config.live wp-config.php
git log -1 --oneline
```

Then continue with step 4. (`checkout -f` replaces files that are in the repository with the GitHub version; uploads and `wp-config.php` are not in it and are kept.)

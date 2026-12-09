# Production deployment and server hardening

A checklist for moving the site to a cloud server (e.g. the existing DigitalOcean droplet). It assumes Ubuntu with nginx, PHP-FPM 8.3+ and MySQL 8.

## 1. Server
- [ ] Create a non-root sudo user. Allow SSH keys only (`PasswordAuthentication no`, `PermitRootLogin no`).
- [ ] Firewall: `ufw allow OpenSSH && ufw allow 'Nginx Full' && ufw enable` (ports 22/80/443 only).
- [ ] `fail2ban` for SSH (and optionally nginx 4xx floods).
- [ ] Turn on unattended security updates (`unattended-upgrades`).
- [ ] PHP: `expose_php = Off`, `display_errors = Off`, OPcache on, no Xdebug. Extensions needed: gd, intl, mbstring, pdo_mysql, zip, curl, openssl, bcmath, fileinfo.

## 2. Database
- [ ] MySQL listens on `127.0.0.1` only.
- [ ] Create a dedicated user with rights on the site database only:
  ```sql
  CREATE DATABASE kdsu CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  CREATE USER 'kdsu_app'@'localhost' IDENTIFIED BY '<long random password>';
  GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES, LOCK TABLES ON kdsu.* TO 'kdsu_app'@'localhost';
  ```
- [ ] Install `mysql-client` (provides `mysqldump`, used by backups).

## 3. Application
```bash
git clone … /var/www/kdsu && cd /var/www/kdsu
composer install --no-dev --optimize-autoloader
cp .env.example .env && php artisan key:generate
# edit .env: APP_URL, DB_*, BACKUP_ARCHIVE_PASSWORD (long random), TRUSTED_PROXIES if behind a load balancer
php artisan migrate --force
php artisan db:seed --force          # only on a brand-new database
php artisan storage:link
php artisan kdsu:create-admin admin@kdsu-shechen.org
php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan filament:optimize
```
- [ ] `.env` must have `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`.
- [ ] Keep a safe offline copy of `APP_KEY` and `BACKUP_ARCHIVE_PASSWORD`. Without them, encrypted settings and backups cannot be read.
- [ ] File ownership: code owned by the deploy user and readable by `www-data`. Only `storage/` and `bootstrap/cache/` are writable by `www-data` (`chmod -R 775`).
- [ ] Optional: set `ADMIN_PATH=` to something less guessable (e.g. `kds-admin`).

To move content from the local SQLite site, either re-enter it, or export it with `php artisan backup:run` locally and re-import the data into MySQL. A simple path: run the seeder on production, then recreate the edits.

## 4. nginx
```nginx
server {
    listen 443 ssl http2;
    server_name kdsu-shechen.org www.kdsu-shechen.org;
    root /var/www/kdsu/public;
    index index.php;
    server_tokens off;
    client_max_body_size 12M;

    # ssl_certificate … (certbot manages these)

    location / { try_files $uri $uri/ /index.php?$query_string; }

    # Never execute PHP from uploads/storage.
    location ^~ /storage/ { location ~ \.php$ { deny all; } try_files $uri =404; }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known) { deny all; }
    autoindex off;
}
server { listen 80; server_name kdsu-shechen.org www.kdsu-shechen.org; return 301 https://$host$request_uri; }
```
- [ ] HTTPS with Let's Encrypt: `certbot --nginx -d kdsu-shechen.org -d www.kdsu-shechen.org` (auto-renews).
- [ ] Apache instead of nginx: the web root must be `public/`. Add `php_flag engine off` in `public/storage/.htaccess`.

## 5. Scheduler (backups, list updates, clean-up)
```cron
* * * * * cd /var/www/kdsu && php artisan schedule:run >> /dev/null 2>&1
```
- [ ] Copy backups off the server: add an S3/Spaces disk to `config/filesystems.php` and to `backup.backup.destination.disks`.

## 6. After go-live
- [ ] Admin → **Site settings** → switch off "Hide the whole site from search engines".
- [ ] Admin → **Email settings**: enter SMTP details, enable, then **Send test email**.
- [ ] Every admin has set up 2FA (Users list shows the 2FA column).
- [ ] Check the security headers (e.g. securityheaders.com) and the SSL rating (ssllabs.com).
- [ ] Run `composer audit` regularly and update dependencies (`composer update`, then `composer check`).

## 7. Deploying updates
The code lives in a private GitHub repository. On the server, clone it with a read-only **deploy key** (GitHub repo → Settings → Deploy keys), not a personal account.

After pushing changes to `main`:
```bash
cd /var/www/kdsu && ./deploy.sh
```
`deploy.sh` puts the site into maintenance mode, pulls with `--ff-only`, installs dependencies (no dev packages), runs migrations, rebuilds the caches and brings the site back up. It never seeds the database or changes `.env`. Content edited in the admin lives in the database and uploads, not in git, so deploying never overwrites it.

# XLRstats (Laravel)

A modern rewrite of [XLRstats](https://github.com/ProGameCro/xlrstats-php8) on Laravel 13 / PHP 8.3.
It reads the **same databases** as the old CakePHP version, so both can run side by side
(for example the new one on `beta.xlr.cod4x.org` while the old one stays on `xlr.cod4x.org`).

## Features

Public pages:

| Page | URL |
| --- | --- |
| Overview: live server, totals, podium, leaderboard, leagues, top weapons and maps, last seen, missing in action | `/{server}` |
| Leagues with sorting, name filter and paging | `/{server}/leagues/{league?}` |
| Player profile: rank progress, medals, weekly / monthly skill history, play time and sessions, "when he plays" heat map, hit zones, weapons, maps, opponents, names, penalties, linked account with Gravatar | `/{server}/players/{id}` |
| Hall of fame and wall of shame, best players this week and this month | `/{server}/awards` |
| Countries: world map and players per country | `/{server}/countries` |
| Head to head | `/{server}/players/{id}/vs/{other}` |
| Weapons and maps, each with a top player list | `/{server}/weapons`, `/{server}/maps` |
| Players online, by team | `/{server}/online` |
| Banlist / penalties (option `show_banlist`, `show_bans_only`) | `/{server}/penalties` |
| Player search (Ctrl+K, live results) | `/{server}/players/search?q=` |

Accounts (existing `users` table, existing passwords keep working):

- Log in with e-mail or username, register, e-mail confirmation, forgotten password (signed links, valid 1 hour,
  unusable once the password changed), Cloudflare Turnstile on the forms.
- **My account** (`/account`): profile details (clan tag, Steam, …), change password and **link players**: the user types
  `!xlrid TOKEN` in game (B3 XLRstats plugin), the player then shows up on the account page and is linked with one click.

Dashboard (`/dashboard`), laid out like the old XLRstats dashboard (sidebar, top bar; light and dark theme, switched with
the sun / moon button and remembered in the browser, the system setting decides by default):

| Section | Page | Who |
| --- | --- | --- |
| Manage | Overview: counts, servers, status of mail / anti-bot / VPN check, newest users | Super Admin, Admin |
| Manage | Servers: list with search, add, edit, delete, test the B3 database connection | Super Admin |
| Manage | Users: list with role, confirmed and active, add, edit (e-mail, password, role), unlink players, delete | Super Admin |
| Manage | Server Groups: add, rename, delete (servers move to the default group) | Super Admin |
| Settings | Options: XLRstats / Website / Database tables tabs, lock and unlock options | Super Admin |
| Settings | Mail: Brevo API, SMTP or log; sender; send a test mail. Overrides `.env`, secrets stored encrypted | Super Admin |
| Settings | Anti-bot: Cloudflare Turnstile keys and forms; e-mail rules (disposable and free webmail lists, own block / allow lists); VPN / proxy check via proxycheck.io | Super Admin |
| Settings | Maintenance: clear cache, run the health check, system info | Super Admin |
| Current server | Server Home: status variables from the B3 status plugin, totals | Super Admin, Admin |
| Current server | Server Settings, Server Options (per server overrides of global options) | Super Admin |
| Current server | Players: search, hide from the stats, fixed display name; player detail with names, IP addresses, other players on the same IPs, all penalties and linked accounts | Super Admin, Admin |
| Current server | Player Soldiers: accounts linked to players, link and unlink by hand | Super Admin, Admin |

The current server is chosen in the sidebar (also inactive servers). Mail and anti-bot settings are stored in the
`options` table (groups `mail` and `antibot`) and override `.env` on every web request.

Groups come from the `groups` table: 1 = Super Admin, 2 = Admin, 3 = User.

Site themes (Dashboard > Settings > Themes, one theme for the whole site), the themes of the old
XLRstats: **Command** (default), **Dark** (topographic background, orange), **DefaultDark** (black and gold),
**10Tr** (black and red), **Default** (light) and **Minimal** (light, black and white).
**Dark** uses the old XLRstats layout and its original compiled CSS (`public/theme/dark`): header with the logo,
navigation bar, carousel, server box and league tables, exactly as the old site. Its text logo is set in
Dashboard > Settings > Themes > Logo text (the part from the first `|` on is shown in the accent color).

Languages: English and Croatian (`lang/hr.json`, `lang/hr/validation.php`). The visitor switches with the HR / EN button
in the top bar (remembered in a cookie); without a choice the browser language decides (hr, bs, sr → Croatian), then
`APP_LOCALE`.

Old addresses such as `/1/player_stats/view/7`, `/1/weapon_stats/view/3` or `/1/server_players` redirect (301) to the new ones.

## How it works

- `DB_*` in `.env` points at the XLRstats configuration database (tables `servers`, `options`, `server_options`, `users`, …).
- Every row of `servers` describes one game server and its B3 database (`dbhost`, `dbuser`, `dbpass`, `dbname`).
  The connection to that database is created on demand (`App\Support\Xlr::b3()`).
- Options (`min_kills`, `min_connections`, `max_days`, `hide_banned`, `showMIA`, `show_banlist`, `homelink`, `table_*`) are read from
  `options`, overridden per server by `server_options`.
- Leagues, ranks and admin levels live in `config/xlrstats.php`; weapon and map names per game in `resources/games/*.php`.
- Country flags come from the legacy GeoIP country database in `storage/app/geoip/GeoIP.dat`.
- Medals (`medals`) and the wall of shame (`shame`) are defined in `config/xlrstats.php`: a stat column or a weapon name
  pattern and five level thresholds each. The hall of fame is cached for an hour.
- Weekly / monthly values come from the B3 XLRstats history tables (`xlr_history_weekly`, `xlr_history_monthly`), play
  time from `xlr_ctime`. Pages work without them and just leave those cards out.
- The world map (`resources/views/partials/worldmap.blade.php`) is generated once by `node scripts/worldmap.mjs`.
- Times are shown in `APP_TIMEZONE` (default `Europe/Zagreb`).
- Home page queries are cached for a few minutes per server, the live server status for 30 seconds.
- Mail goes through the Brevo HTTP API (`MAIL_MAILER=brevo`, `BREVO_API_KEY`) or any Laravel mailer (SMTP, …).
- Security: CSRF on every form, rate limits on login / registration / password reset, security headers, sessions
  regenerated on login, no `remember_token` column needed.
- Front-end: Tailwind CSS 4 and a few lines of plain JavaScript, built by Vite. The built files are committed in `public/build`,
  so the server needs **no Node.js**. Fonts are self-hosted.

## Requirements

- PHP 8.3+ with `mbstring`, `xml`, `curl`, `mysql` (pdo_mysql), `zip`, `bcmath`, `intl`
- Composer 2
- MySQL / MariaDB with the XLRstats and B3 databases

## Deploy (Ubuntu + Apache, beta subdomain)

On AlmaLinux / Rocky / RHEL 9 see [Deploy (AlmaLinux 9 + Apache)](#deploy-almalinux-9--apache).

```bash
# 1. Code
cd /var/www
git clone https://github.com/ProGameCro/xlrstats-laravel.git xlrstats-laravel
cd xlrstats-laravel
composer install --no-dev --optimize-autoloader

# 2. Configuration
cp .env.example .env
nano .env                      # DB_*, APP_URL, BREVO_API_KEY, MAIL_FROM_ADDRESS, TURNSTILE_*
php artisan key:generate

# 3. Database: on a new, empty database create the tables, options, the first Super Admin and server
#    (an existing XLRstats database needs nothing; the command only adds what is missing)
php artisan xlr:install

# 4. Permissions and caches
chown -R www-data:www-data storage bootstrap/cache
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 5. Health check: config, databases, B3 tables and every page (exit code 1 on a failure)
php artisan xlr:check
```

The Turnstile keys are the same ones the old site uses (Cloudflare dashboard > Turnstile); add `beta.xlr.cod4x.org`
to the widget's hostnames. The Brevo key is the one from the old site's mail settings (Brevo > SMTP & API > API keys).

Apache virtual host (`/etc/apache2/sites-available/beta.xlr.cod4x.org.conf`):

```apache
<VirtualHost *:80>
    ServerName beta.xlr.cod4x.org
    DocumentRoot /var/www/xlrstats-laravel/public

    <Directory /var/www/xlrstats-laravel/public>
        AllowOverride All
        Require all granted
        Options -Indexes
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/xlrstats-laravel-error.log
    CustomLog ${APACHE_LOG_DIR}/xlrstats-laravel-access.log combined
</VirtualHost>
```

```bash
a2enmod rewrite
a2ensite beta.xlr.cod4x.org
systemctl reload apache2
```

In Cloudflare add a proxied `A` record `beta` pointing to the server. SSL mode *Full* works with a Cloudflare origin
certificate or a Let's Encrypt certificate (`certbot --apache -d beta.xlr.cod4x.org`).

### Update

```bash
cd /var/www/xlrstats-laravel
git pull
composer install --no-dev --optimize-autoloader
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan xlr:check
```

## Deploy (AlmaLinux 9 + Apache)

The same steps as on Ubuntu, with the AlmaLinux names: `dnf`, `httpd` running as user `apache`, PHP 8.3 from the
Remi repository (Laravel 13 needs PHP 8.3+), `firewalld` and SELinux.

```bash
# 1. Packages: PHP 8.3 (Remi), Apache, git
dnf install -y epel-release
dnf install -y https://rpms.remirepo.net/enterprise/remi-release-9.rpm
dnf module reset -y php
dnf module enable -y php:remi-8.3
dnf install -y php php-cli php-fpm php-mysqlnd php-mbstring php-xml php-zip php-bcmath php-intl php-opcache \
    php-process httpd mod_ssl git unzip policycoreutils-python-utils
systemctl enable --now php-fpm httpd
php -v                                   # must say 8.3

# Optional, when the databases live on this server too
dnf install -y mariadb-server && systemctl enable --now mariadb && mysql_secure_installation

# 2. Composer
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
php composer-setup.php --install-dir=/usr/local/bin --filename=composer && rm composer-setup.php

# 3. Code and configuration
cd /var/www
git clone https://github.com/ProGameCro/xlrstats-laravel.git
cd xlrstats-laravel
composer install --no-dev --optimize-autoloader
cp .env.example .env
nano .env                                # DB_*, APP_URL, BREVO_API_KEY, MAIL_FROM_ADDRESS, TURNSTILE_*
php artisan key:generate
php artisan xlr:install                  # new, empty database: tables, options, first admin and server

# 4. Permissions, SELinux and caches
chown -R apache:apache storage bootstrap/cache
semanage fcontext -a -t httpd_sys_rw_content_t "/var/www/xlrstats-laravel/storage(/.*)?"
semanage fcontext -a -t httpd_sys_rw_content_t "/var/www/xlrstats-laravel/bootstrap/cache(/.*)?"
restorecon -Rv /var/www/xlrstats-laravel
setsebool -P httpd_can_network_connect on      # Brevo API, Turnstile, live server status
setsebool -P httpd_can_network_connect_db on   # B3 databases on other hosts
php artisan config:cache && php artisan route:cache && php artisan view:cache

# 5. Firewall
firewall-cmd --permanent --add-service=http --add-service=https
firewall-cmd --reload

# 6. Health check
php artisan xlr:check
```

SELinux is on by default. When the site answers with a 500 error or "permission denied" although the file permissions
look right, check `ausearch -m avc -ts recent`; it is almost always a missing context or boolean from step 4.

Apache virtual host (`/etc/httpd/conf.d/beta.xlr.cod4x.org.conf`; `mod_rewrite` and PHP-FPM are enabled by default):

```apache
<VirtualHost *:80>
    ServerName beta.xlr.cod4x.org
    DocumentRoot /var/www/xlrstats-laravel/public

    <Directory /var/www/xlrstats-laravel/public>
        AllowOverride All
        Require all granted
        Options -Indexes
    </Directory>

    ErrorLog /var/log/httpd/xlrstats-laravel-error.log
    CustomLog /var/log/httpd/xlrstats-laravel-access.log combined
</VirtualHost>
```

```bash
apachectl configtest && systemctl reload httpd
dnf install -y certbot python3-certbot-apache && certbot --apache -d beta.xlr.cod4x.org   # or a Cloudflare origin certificate
```

SSH on a custom port (for example 1987) needs SELinux and the firewall to know about it:

```bash
semanage port -a -t ssh_port_t -p tcp 1987
firewall-cmd --permanent --add-port=1987/tcp && firewall-cmd --reload
# then set "Port 1987" in /etc/ssh/sshd_config and: systemctl restart sshd (keep the current session open until a new login works)
```

When B3 runs on a different server, allow the new server's IP on the B3 database there:

```sql
CREATE USER 'xlr'@'NEW_SERVER_IP' IDENTIFIED BY '...';
GRANT SELECT, UPDATE ON b3.* TO 'xlr'@'NEW_SERVER_IP';
```

### Update (AlmaLinux)

```bash
cd /var/www/xlrstats-laravel
git pull
composer install --no-dev --optimize-autoloader
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
chown -R apache:apache storage bootstrap/cache && restorecon -R storage bootstrap/cache
php artisan xlr:check
```

## Development

```bash
composer install
npm install
cp .env.example .env && php artisan key:generate   # then set APP_ENV=local, APP_DEBUG=true and the DB
php artisan serve
npm run dev        # or: npm run build (commit public/build afterwards)
```

## License

XLRstats is © 2005–2013 Mark Weirath, Özgür Uysal, licensed under
[CC BY-NC-SA 3.0](http://creativecommons.org/licenses/by-nc-sa/3.0/). This rewrite keeps that license.

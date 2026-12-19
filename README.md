# XLRstats (Laravel)

A modern rewrite of [XLRstats](https://github.com/ProGameCro/xlrstats-php8) on Laravel 13 / PHP 8.3.
It reads the **same databases** as the old CakePHP version, so both can run side by side
(for example the new one on `beta.xlr.cod4x.org` while the old one stays on `xlr.cod4x.org`).

## Status

Phase 1, public pages:

| Page | URL |
| --- | --- |
| Overview: live server, totals, podium, leaderboard, leagues, top weapons and maps, last seen, missing in action | `/{server}` |
| Leagues with sorting, name filter and paging | `/{server}/leagues/{league?}` |
| Player profile: rank progress, skill history, weapons, maps, opponents, penalties | `/{server}/players/{id}` |
| Head to head | `/{server}/players/{id}/vs/{other}` |
| Weapons and maps, each with a top player list | `/{server}/weapons`, `/{server}/maps` |
| Players online, by team | `/{server}/online` |
| Player search (Ctrl+K, live results) | `/{server}/players/search?q=` |

Old addresses such as `/1/player_stats/view/7`, `/1/weapon_stats/view/3` or `/1/server_players` redirect (301) to the new ones.

Next phases: login and registration (on the existing `users` table), then the admin dashboard.

## How it works

- `DB_*` in `.env` points at the XLRstats configuration database (tables `servers`, `options`, `server_options`, `users`, …).
- Every row of `servers` describes one game server and its B3 database (`dbhost`, `dbuser`, `dbpass`, `dbname`).
  The connection to that database is created on demand (`App\Support\Xlr::b3()`).
- Options (`min_kills`, `min_connections`, `max_days`, `hide_banned`, `showMIA`, `show_banlist`, `homelink`, `table_*`) are read from
  `options`, overridden per server by `server_options`.
- Leagues, ranks and admin levels live in `config/xlrstats.php`; weapon and map names per game in `resources/games/*.php`.
- Country flags come from the legacy GeoIP country database in `storage/app/geoip/GeoIP.dat`.
- Home page queries are cached for a few minutes per server, the live server status for 30 seconds.
- Front-end: Tailwind CSS 4 and a few lines of plain JavaScript, built by Vite. The built files are committed in `public/build`,
  so the server needs **no Node.js**. Fonts are self-hosted.

## Requirements

- PHP 8.3+ with `mbstring`, `xml`, `curl`, `mysql` (pdo_mysql), `zip`, `bcmath`, `intl`
- Composer 2
- MySQL / MariaDB with the XLRstats and B3 databases

## Deploy (Ubuntu + Apache, beta subdomain)

```bash
# 1. Code
cd /var/www
git clone https://github.com/ProGameCro/xlrstats-laravel.git xlrstats-laravel
cd xlrstats-laravel
composer install --no-dev --optimize-autoloader

# 2. Configuration
cp .env.example .env
nano .env                      # DB_DATABASE / DB_USERNAME / DB_PASSWORD, APP_URL
php artisan key:generate

# 3. Permissions and caches
chown -R www-data:www-data storage bootstrap/cache
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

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

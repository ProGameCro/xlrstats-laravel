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

Dashboard (`/dashboard`):

| Section | Who |
| --- | --- |
| Overview: counts, newest users, mail and Turnstile status, test mail, clear cache | Super Admin (Admins see the overview) |
| Players: search, hide from the stats, fixed display name; player detail with names, IP addresses, other players on the same IPs, all penalties and linked accounts | Super Admin, Admin |
| Servers: add, edit, delete, test the B3 database connection | Super Admin |
| Options: global options and per server overrides | Super Admin |
| Users: search, edit e-mail, group, active, confirmed; unlink players; delete | Super Admin |

Groups come from the `groups` table: 1 = Super Admin, 2 = Admin, 3 = User.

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

# 3. Permissions and caches
chown -R www-data:www-data storage bootstrap/cache
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 4. Health check: config, databases, B3 tables and every page (exit code 1 on a failure)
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

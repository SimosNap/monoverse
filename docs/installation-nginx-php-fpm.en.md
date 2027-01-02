# Install Monoverse with Nginx and PHP-FPM

[README](../README.en.md) · [Italiano](installation-nginx-php-fpm.it.md) · [Upgrade from beta 2](upgrade-from-beta-2.en.md)

Use this guide for **a new site**. On managed hosting, complete steps 1 and 2. You can then skip to the [installation wizard](#installation-wizard) if your provider has already set up HTTPS, routing through `index.php` and the write permissions in step 3. For an existing site with data to keep, follow the [upgrade guide](upgrade-from-beta-2.en.md).

## Requirements

These examples use Debian, the domain `example.com` and a dedicated Linux user called `example`. Replace these with your own values. The web root is `/home/example/public_html`. Run file commands as `example` and service commands as `root`.

- Nginx and PHP-FPM 8.2 or later. If you use another version, change the pool path, service name, configuration test command and socket together.
- PDO with PDO MySQL, JSON, mbstring, cURL and GD with JPEG, PNG and WebP support. Media uploads also need Fileinfo and an executable FFmpeg at `/usr/bin/ffmpeg`.
- MySQL or MariaDB with a dedicated database containing no tables or views.
- A domain pointing to the server, HTTPS and a SimosNap OAuth app. The command line examples use Bash, `wget`, `unzip` and Certbot.

## 1. Prepare the database and SimosNap sign-in

In the MariaDB client, as a database administrator, replace `REPLACE_WITH_A_UNIQUE_PASSWORD` with a long, unique password. If your host already supplied a database and user, just check that the database is empty.

Create a dedicated database. If the name is taken, stop and choose an unused name.

```sql
CREATE DATABASE monoverse CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Create the site user with your chosen password. If this account already exists, choose another name.

```sql
CREATE USER 'monoverse'@'localhost' IDENTIFIED BY 'REPLACE_WITH_A_UNIQUE_PASSWORD';
```

Once both have been created, grant the user access to the site database.

```sql
GRANT ALL PRIVILEGES ON monoverse.* TO 'monoverse'@'localhost';
```

Check the database. If you use your provider’s database, replace `monoverse` with the name they supplied.

```sql
SELECT COUNT(*) AS objects_found
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'monoverse'\G
```

The expected count is **0**. If you find tables or views, choose a different database. Let the installer create the tables and initial settings. Do not import `schema.sql`, `seed.sql` or the updates manually.

Create an OAuth app in your [SimosNap account](https://www.simosnap.org/account). Set the callback URL to **`https://example.com/login/callback`**, replacing the domain with your own. Keep the **Client ID** and **Client Secret** for the wizard. Members will sign in with their own SimosNap accounts.

## 2. Unpack the download

Choose the Monoverse ZIP under **Assets** on the [releases page](https://github.com/SimosNap/monoverse/releases). This example downloads the [nightly](https://github.com/SimosNap/monoverse/releases/tag/nightly), a test build updated on every push to `main`. Run both blocks in the same shell as `example`.

```bash
pkg=$(mktemp -d "$HOME/monoverse.XXXXXXXX") &&
wget -O "$pkg/monoverse.zip" \
  https://github.com/SimosNap/monoverse/releases/download/nightly/monoverse-nightly.zip &&
sha256sum "$pkg/monoverse.zip"
```

Compare the result with the **SHA-256** for the same file on GitHub. Stop if they differ. The following block creates `public_html` if necessary and stops if the directory already contains any files, including hidden ones.

```bash
(
  set -eu
  site="$HOME/public_html"
  test ! -L "$site"
  mkdir -p "$site"
  contents=$(ls -A "$site")
  test -z "$contents" || { echo "STOP: $site"; exit 1; }
  unzip -q "${pkg:?}/monoverse.zip" -d "$pkg"
  test -f "$pkg/monoverse/index.php"
  cp -a "$pkg/monoverse/." "$site/"
  test -f "$site/index.php" && echo "OK: $site/index.php"
)
```

The final path should be `/home/example/public_html/index.php`. If you use a file manager, copy the contents of `monoverse/` directly into `public_html/`. Avoid an extra directory level.

## 3. Configure PHP-FPM

As `root`, create `/etc/php/8.2/fpm/pool.d/example.conf`. The pool runs PHP as the site owner. Nginx uses the socket to communicate with PHP.

```ini
[example]
user = example
group = example
listen = /run/php/php8.2-fpm-example.sock
listen.owner = www-data
listen.group = www-data
listen.mode = 0660

pm = dynamic
pm.max_children = 8
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 3
chdir = /
php_admin_value[upload_max_filesize] = 50M
php_admin_value[post_max_size] = 64M
```

Check the configuration and reload the service.

```bash
php-fpm8.2 -t && systemctl reload php8.2-fpm
```

Allow a few seconds for the socket to appear before checking it.

```bash
ls -l /run/php/php8.2-fpm-example.sock
```

The `example` user needs permission to enter and write to `config/` and `storage/`. It must be able to read and update `config/app.php` and, if already present, `config/database.php` and `config/oauth.php`. Keep the subdirectories under `storage/` writable for uploaded content and runtime files. Avoid `chmod 777`.

Nginx (`www-data` on Debian) needs to traverse the parent directories and read public assets. If the home directory is private, grant just the necessary traversal permission, for example with an access control list.

## 4. Set up the domain and HTTPS

As `root`, create `/etc/nginx/sites-available/example.com.conf`. This first block allows Certbot to validate the domain and redirects other traffic to HTTPS.

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name example.com;
    root /home/example/public_html;

    location ^~ /.well-known/acme-challenge/ {
        try_files $uri =404;
    }
    location / {
        return 308 https://example.com$request_uri;
    }
}
```

Create the link in `sites-enabled` only once and check the configuration.

```bash
ln -s /etc/nginx/sites-available/example.com.conf \
      /etc/nginx/sites-enabled/example.com.conf &&
nginx -t && systemctl reload nginx
```

If you need a certificate, request one after checking that the domain points to this server and port 80 is reachable.

```bash
certbot certonly --webroot -w /home/example/public_html -d example.com
```

Append the HTTPS block **to the same file**, after the HTTP block. If Certbot reports different certificate paths, use those. The socket must match the one in your pool.

```nginx
server {
    listen 443 ssl;
    listen [::]:443 ssl;
    server_name example.com;
    ssl_certificate     /etc/letsencrypt/live/example.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/example.com/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;

    if ($host != example.com) {
        return 308 https://example.com$request_uri;
    }

    root /home/example/public_html;
    index index.php;
    client_max_body_size 64m;

    location = /index.php {
        include snippets/fastcgi-php.conf;
        fastcgi_param HTTP_HOST example.com;
        fastcgi_param HTTP_X_FORWARDED_PROTO https;
        fastcgi_pass unix:/run/php/php8.2-fpm-example.sock;
    }
    location ~* (?:/\.|\.php(?:/|$)) {
        return 404;
    }
    location ~ ^/(?:app|bootstrap|config|database|docs|editions|resources)(?:/|$) {
        return 404;
    }
    location ~ ^/storage/(?:chanzine|events)/ {
        rewrite ^ /index.php last;
    }
    location ~ ^/storage/(?!brand/|media/(?:images|audio|videos)/) {
        return 404;
    }
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
}
```

Nginx sends only `index.php` to PHP. Monoverse handles Chanzine and event files and serves AskVerse attachments through `/askverse/attachments/{uuid}`. Site branding and public media remain accessible.

```bash
nginx -t && systemctl reload nginx
```

## Installation wizard

Open **`https://example.com/`** in your browser. The wizard starts automatically on a new site. Use the final domain through the last step. The wizard starts in Italian, so the Italian labels are included below.

1. **Requirements.** Check the list and choose **Continue** (Continua). If PHP cannot write to a path, fix it and click **Check permissions again** (Ricontrolla i permessi).
2. **Edition.** Choose **Community** and click **Install this Edition** (Installa questa Edition).
3. **Database.** In this example, enter `localhost`, database `monoverse`, user `monoverse` and your chosen password. The wizard checks the connection, the selected database name and whether it contains any tables or views.
4. **SimosNap OAuth.** Enter the app’s Client ID and Client Secret.
5. **Initial administrator** (Amministratore iniziale). Choose a username and password for the admin panel. These are local credentials, separate from your SimosNap account.
6. **Summary** (Riepilogo). Review the settings and click **Install Monoverse** (Installa Monoverse). Before creating tables, the installer checks the database again and tests writing to the required directories. If it reports a permissions problem, correct it and retry from the same screen.

The wizard takes you to `/admin`. Sign in with the local administrator account. To switch the site to English, go to **Settings → Site and languages** (Impostazioni → Sito e lingue). Include English in the available languages and choose it as the default.

### Final checks

As `example`, check the files created by the installer and the address saved in `config/app.php`.

```bash
cd "$HOME/public_html" &&
test -s config/database.php && test -s config/oauth.php &&
test -s storage/installed.lock &&
grep -F "'base_url'" config/app.php
```

In this example `base_url` should be `https://example.com`. Monoverse takes the address from the final request and appends `/login/callback` for SimosNap sign-in. If you use a proxy, check that it forwards the correct public hostname and HTTPS scheme. A domain with `www` and one without it are distinct addresses.

Keep the credential files private. Preserve `storage/installed.lock` along with your configuration and media. It tells Monoverse that installation is complete.

## Troubleshooting

| Symptom | What to check |
| --- | --- |
| 403, 404 or 502 error | Check that `index.php` is in the web root, Nginx can reach it and the socket matches the dedicated pool. |
| `session_start(): Permission denied` after switching pools | Start a new browser session. If the problem persists, check the PHP session path and its owner. |
| Database already in use | Confirm you selected the right database. If an earlier attempt stopped after creating some tables, preserve the data and inspect `storage/install-error.log` if present. |
| Callback rejected | Append `/login/callback` to `base_url` and compare the resulting URL with the one registered on SimosNap. They must match exactly. |
| Changing language fails before database setup | Open `/` again, continue in Italian and change the language in the admin panel after installation. |

To check the pool and permissions, run these commands as `root`.

```bash
grep -n fastcgi_pass /etc/nginx/sites-enabled/example.com.conf
ls -ld /home/example /home/example/public_html
ls -ld /home/example/public_html/{config,config/app.php,storage}
```

See the [PHP-FPM](https://www.php.net/manual/en/install.fpm.configuration.php), [Nginx](https://nginx.org/en/docs/http/ngx_http_core_module.html#try_files) and [Certbot](https://eff-certbot.readthedocs.io/en/stable/using.html#webroot) guides for more details.

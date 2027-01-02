# Upgrade Monoverse from beta 2 and restore your site

[README](../README.en.md) · [Italiano](upgrade-from-beta-2.it.md) · [New installation](installation-nginx-php-fpm.en.md)

This guide starts from [Community Edition v0.1.0-beta.2](https://github.com/SimosNap/monoverse/releases/tag/v0.1.0-beta.2) with no later migrations applied. It adds Events, AskVerse and attachments. **The installer is for new sites only.** Keep `storage/installed.lock` and leave `database/schema.sql` and `database/seed.sql` alone.

This example upgrades a **copy** of the database and keeps beta 2 intact. If a check fails before you reopen the site, you can switch back to the original files and database.

## Before you start

- These examples use Debian, Bash, PHP CLI, a local MariaDB server and a ZIP installation at `$HOME/public_html`. Run the Bash blocks in the same shell as the site owner. Stop if any command fails.
- The original database and MariaDB user are both named `monoverse`. The copy will be called `mvnext`. Adjust the user after `-u`, SQL values and database names in the commands and PHP check. Keep the `monoverse/` folder name used by the ZIP. For MySQL, adapt the commands to your client and version.
- Allow space for the site, media, backup and second database. If you use Git or external storage, back up your customizations and external data and follow your usual deployment process. The backup block stops if the web root is a symbolic link or if it finds links in `config/` or `storage/`. Back up the files those links point to separately.
- If you already applied updates after beta 2, compare your schema with the [SQL files](../database/updates/). Apply only the missing ones. The loop in step 4 assumes an unmodified beta 2 schema.

## 1. Extract the new version outside the web root

Download the Monoverse ZIP from [Releases](https://github.com/SimosNap/monoverse/releases), save it as `$HOME/monoverse.zip` and compare `sha256sum "$HOME/monoverse.zip"` with the published digest. Use the same package for testing and deployment.

```bash
work=$(mktemp -d "$HOME/mv-upgrade.XXXXXXXX") &&
printf '%s\n' "$work" &&
unzip -q "$HOME/monoverse.zip" -d "$work" &&
test -f "$work/monoverse/index.php" &&
ls -1 "$work/monoverse/database/updates/"
```

Make a note of the path printed by this command. The `work` variable points to this private directory outside the web root. If you reopen the shell, set `work` to the same path.

## 2. Pause writes and create a backup

Put the site into maintenance mode at the server or hosting provider. Pause any jobs that write to the database or upload files. Keep writes paused through the final checks.

```bash
(
  set -eu
  cd "${work:?}"
  site="$HOME/public_html"
  test -d "$site"
  test ! -L "$site"
  test ! -L "$site/config"
  test ! -L "$site/storage"
  test -z "$(find "$site/config" "$site/storage" -type l -print -quit)"
  test -s "$site/storage/installed.lock"
  mkdir -m 700 backup
  cp -a "$site" backup/site
  mariadb-dump -u monoverse -p --default-character-set=utf8mb4 \
    --single-transaction --skip-lock-tables --skip-add-locks \
    --skip-add-drop-table --hex-blob --result-file=backup/beta2.sql monoverse
  test -s backup/beta2.sql
  sha256sum backup/beta2.sql > backup/beta2.sha256
  sha256sum -c backup/beta2.sha256
)
```

The `backup/site` directory contains the complete beta 2 site, including `config/` and `storage/`. The `backup/beta2.sql` file contains the schema and data. Keep a second private copy of the backup off the server. It includes credentials.

## 3. Test the restore in an empty database

In the MariaDB client, as a database administrator, create a dedicated database. If `mvnext` already exists, stop and choose an unused name.

```sql
CREATE DATABASE mvnext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Only if creation succeeded, check that the new database is empty.

```sql
SELECT COUNT(*) AS objects_found
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'mvnext'\G
```

If the result is **0**, grant the site user access to the copy.

```sql
GRANT ALL PRIVILEGES ON mvnext.* TO 'monoverse'@'localhost';
```

As the site owner, import the dump into the copy. The command prompts for your MariaDB password.

```bash
(
  set -eu
  cd "${work:?}"
  sha256sum -c backup/beta2.sha256
  mariadb -u monoverse -p --default-character-set=utf8mb4 mvnext < backup/beta2.sql
)
```

Run the following query in the MariaDB client on the original database (`USE monoverse;`), then on the copy (`USE mvnext;`). Expect **25 tables** for a standard beta 2 installation. Compare the row counts too. These include drafts and non-public content.

```sql
SELECT DATABASE() AS db_name,
       (SELECT COUNT(*) FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE') AS tables_found,
       (SELECT COUNT(*) FROM mv_articles) AS articles,
       (SELECT COUNT(*) FROM community_posts) AS posts,
       (SELECT COUNT(*) FROM profiles) AS profiles_found\G
```

If the results match, copy the configuration and local files into the new version. These checks compare the configuration and lock files and verify the contents of the files in `storage/`.

```bash
(
  set -eu
  cd "${work:?}"
  cp -a backup/site/config/. monoverse/config/
  cp -a backup/site/storage/. monoverse/storage/
  for file in config/app.php config/database.php config/oauth.php storage/installed.lock
  do
    cmp "backup/site/$file" "monoverse/$file"
  done
  (cd backup/site && find storage -type f -exec sha256sum {} +) > backup/storage.sha256
  (cd monoverse && sha256sum -c ../backup/storage.sha256 > /dev/null)
)
```

Edit **only** `$work/monoverse/config/database.php` and change the `'database'` entry from `'monoverse'` to `'mvnext'`. The file in `public_html` must still point to the original database. Keep your own `base_url` in `config/app.php`. If you customized the theme, bring your changes into the new version before deployment.

## 4. Apply the three migrations to the copy

| Order | File in the new version | Expected tables |
| --- | --- | ---: |
| 1 | [Events](../database/updates/2026-09-13-add-events.sql) | 25 → 26 |
| 2 | [Questions, answers, comments, votes and tags](../database/updates/2026-10-22-add-askverse.sql) | 26 → 32 |
| 3 | [AskVerse attachments](../database/updates/2026-10-27-add-askverse-attachments.sql) | 32 → 33 |

This block checks the configured database name, then runs the files **once, in order**. It prompts for the password for each file. On success it creates `migrations.ok` in the working directory.

```bash
(
  set -eu
  cd "${work:?}/monoverse"
  test ! -e ../migrations.ok
  php -r '$c = require "config/database.php"; exit(($c["database"] ?? "") === "mvnext" ? 0 : 1);'
  for file in \
    2026-09-13-add-events.sql \
    2026-10-22-add-askverse.sql \
    2026-10-27-add-askverse-attachments.sql
  do
    printf '%s\n' "$file"
    mariadb -u monoverse -p --default-character-set=utf8mb4 mvnext < "database/updates/$file"
  done
  touch ../migrations.ok
)
```

Run the query from step 3 again on `mvnext`. Expect **33 tables** with unchanged article, post and profile counts. If a migration stops, some tables may already exist. Save the error, resolve the cause and restore the dump into a fresh empty copy. Do not rerun the loop on a partially upgraded database.

## 5. Switch to the new version

For a ZIP installation with regular directories on the same filesystem, the following block moves beta 2 to `$work/previous` and puts the new version in `public_html`. Run it only after comparing the results and while the site is still under maintenance.

```bash
(
  set -eu
  cd "${work:?}"
  site="$HOME/public_html"
  test -f migrations.ok
  test -s monoverse/storage/installed.lock
  test -s "$site/storage/installed.lock"
  test ! -L "$site"
  test ! -e previous
  mv "$site" previous
  if ! mv monoverse "$site"; then
    mv previous "$site"
    exit 1
  fi
)
```

Reload PHP-FPM if needed to refresh its code cache. Before reopening the site, check the home page, `/admin`, an article, a Ping with replies and a previously uploaded file. Check that Events and AskVerse open. If the installer appears, stop and check the web root and `storage/installed.lock`.

Once the checks pass, reopen the site and resume paused jobs. The active database is now **`mvnext`**. Update scheduled backups to cover the active database and site files.

## Returning to beta 2

**Before the directory switch**, the original site is still in place. If you have not run step 5, you can resume beta 2 after checking its files and database.

**After the switch, while writes are still paused**, use this block only if you ran step 5. It keeps the upgraded version in `$work/failed`. The original directory returns to service with its configuration pointing to `monoverse`.

```bash
(
  set -eu
  cd "${work:?}"
  site="$HOME/public_html"
  test -s previous/storage/installed.lock
  test ! -e failed
  mv "$site" failed
  if ! mv previous "$site"; then
    mv failed "$site"
    exit 1
  fi
)
```

Reload PHP-FPM if needed and check the original database, home page, admin panel and a media file before reopening the site.

**If the site has already received new content**, pause writes again and back up `mvnext` and the current media as well. The beta 2 backup predates that content. Plan how to preserve and transfer it before switching back.

If the original directory or database is gone, copy `backup/site` to a new directory and repeat the import of `backup/beta2.sql` into another empty database. Adjust `config/database.php` in the restored copy and verify the beta 2 counts, media, lock file and admin sign-in. To restore beta 2, stop **before running any migrations**.

MariaDB references · [Backups with mariadb-dump](https://mariadb.com/docs/server/clients-and-utilities/backup-restore-and-import-clients/mariadb-dump) · [SQL statements that cause implicit commits](https://mariadb.com/docs/server/reference/sql-statements/transactions/sql-statements-that-cause-an-implicit-commit)

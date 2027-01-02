# Aggiornare Monoverse dalla beta 2 e ripristinare il sito

[README](../README.md) · [English](upgrade-from-beta-2.en.md) · [Nuova installazione](installation-nginx-php-fpm.it.md)

Questa procedura parte dalla [Community Edition v0.1.0-beta.2](https://github.com/SimosNap/monoverse/releases/tag/v0.1.0-beta.2) senza migrazioni successive. Aggiunge Eventi, AskVerse e gli allegati. **L’installer è riservato ai siti nuovi.** Conserva `storage/installed.lock` e lascia da parte `database/schema.sql` e `database/seed.sql`.

L’esempio aggiorna una **copia** del database e mantiene intatta la beta 2. Se una prova fallisce prima della riapertura, puoi tornare ai file e al database originali.

## Prima di cominciare

- Gli esempi usano Debian, Bash, PHP CLI, MariaDB locale e un sito da ZIP in `$HOME/public_html`. Esegui i blocchi Bash nella stessa shell come utente del sito. Ferma la procedura se un comando fallisce.
- Il database originale e l’utente MariaDB si chiamano `monoverse`. La copia si chiamerà `mvnext`. Adatta il nome dopo `-u`, i valori SQL e i nomi dei database nei comandi e nel controllo PHP. Mantieni il nome della cartella `monoverse/` presente nello ZIP. Con MySQL adatta i comandi al tuo client e alla tua versione.
- Prevedi spazio per il sito, i media, il backup e il secondo database. Se usi Git o dati esterni, includi le personalizzazioni e i dati esterni nel backup e usa il tuo metodo di pubblicazione. Il blocco di backup si ferma se la radice del sito è un collegamento simbolico o se trova collegamenti in `config/` o `storage/`. In questi casi salva separatamente i file a cui puntano.
- Se hai già applicato aggiornamenti dopo la beta 2, confronta lo schema con i [file SQL](../database/updates/). Applica solo quelli mancanti. Il ciclo al punto 4 è per una beta 2 originale.

## 1. Estrai la nuova versione fuori dal sito

Scarica lo ZIP di Monoverse da [Releases](https://github.com/SimosNap/monoverse/releases), salvalo come `$HOME/monoverse.zip` e confronta `sha256sum "$HOME/monoverse.zip"` con il valore pubblicato. Usa lo stesso pacchetto per le prove e per il passaggio definitivo.

```bash
work=$(mktemp -d "$HOME/mv-upgrade.XXXXXXXX") &&
printf '%s\n' "$work" &&
unzip -q "$HOME/monoverse.zip" -d "$work" &&
test -f "$work/monoverse/index.php" &&
ls -1 "$work/monoverse/database/updates/"
```

Annota il percorso stampato. La variabile `work` indica questa cartella privata, esterna alla radice web. Se riapri la shell, assegna a `work` lo stesso percorso.

## 2. Ferma le scritture e crea il backup

Metti il sito in manutenzione tramite il server o il provider. Sospendi anche i processi che scrivono nel database o caricano file. Mantieni questo stato fino ai controlli finali.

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

La cartella `backup/site` contiene la beta 2 completa, inclusi `config/` e `storage/`. Il file `backup/beta2.sql` contiene lo schema e i dati. Conserva una seconda copia privata del backup fuori dal server. Contiene anche le credenziali.

## 3. Prova il ripristino su un database vuoto

Nel client MariaDB, come amministratore del database, crea un nuovo database dedicato. Se `mvnext` esiste già, fermati e scegli un nome libero.

```sql
CREATE DATABASE mvnext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Solo se la creazione è riuscita, verifica che il database sia vuoto.

```sql
SELECT COUNT(*) AS objects_found
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'mvnext'\G
```

Se ottieni **0**, concedi all’utente del sito i permessi sulla copia.

```sql
GRANT ALL PRIVILEGES ON mvnext.* TO 'monoverse'@'localhost';
```

Come utente del sito importa il dump nella copia. Il comando chiede la password di MariaDB.

```bash
(
  set -eu
  cd "${work:?}"
  sha256sum -c backup/beta2.sha256
  mariadb -u monoverse -p --default-character-set=utf8mb4 mvnext < backup/beta2.sql
)
```

Esegui la query seguente nel client MariaDB prima sul database originale (`USE monoverse;`), poi sulla copia (`USE mvnext;`). Per la beta 2 standard attenditi **25 tabelle**. Confronta anche i conteggi delle righe, che includono bozze e contenuti non pubblici.

```sql
SELECT DATABASE() AS db_name,
       (SELECT COUNT(*) FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE') AS tables_found,
       (SELECT COUNT(*) FROM mv_articles) AS articles,
       (SELECT COUNT(*) FROM community_posts) AS posts,
       (SELECT COUNT(*) FROM profiles) AS profiles_found\G
```

Se i risultati coincidono, riporta la configurazione e i file locali nella nuova versione. I controlli confrontano i file di configurazione e il lock e verificano il contenuto dei file di `storage/`.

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

Apri **solo** `$work/monoverse/config/database.php` e modifica la voce `'database'` da `'monoverse'` a `'mvnext'`. Il file in `public_html` deve continuare a indicare il database originale. Mantieni il tuo `base_url` in `config/app.php`. Se hai personalizzato il tema, riporta le modifiche nella nuova versione prima di pubblicarla.

## 4. Applica le tre migrazioni alla copia

| Ordine | File della nuova versione | Tabelle attese |
| --- | --- | ---: |
| 1 | [Eventi](../database/updates/2026-09-13-add-events.sql) | 25 → 26 |
| 2 | [Domande, risposte, commenti, voti e tag](../database/updates/2026-10-22-add-askverse.sql) | 26 → 32 |
| 3 | [Allegati AskVerse](../database/updates/2026-10-27-add-askverse-attachments.sql) | 32 → 33 |

Il blocco controlla il nome del database configurato, poi esegue i file **una volta, nell’ordine indicato**. Viene chiesta la password per ogni file. Al termine crea `migrations.ok` nella cartella di lavoro.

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

Ripeti la query del punto 3 su `mvnext`. Devono esserci **33 tabelle**, con gli stessi conteggi per articoli, post e profili. Se una migrazione si interrompe, alcune tabelle potrebbero essere già state create. Conserva l’errore, correggi la causa e riparti dal dump in una nuova copia vuota. Non rilanciare il ciclo su una copia parzialmente aggiornata.

## 5. Passa alla nuova versione

Per un’installazione da ZIP con cartelle normali sullo stesso filesystem, il blocco seguente sposta la beta 2 in `$work/previous` e mette la nuova versione in `public_html`. Eseguilo solo dopo i confronti e con il sito ancora in manutenzione.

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

Se necessario, ricarica PHP-FPM per aggiornare la cache del codice. Prima di riaprire al pubblico controlla la Home, `/admin`, un articolo, un Ping con le sue risposte e un file caricato in precedenza. Verifica che Eventi e AskVerse si aprano. Se compare l’installer, fermati e controlla la radice web e `storage/installed.lock`.

Se tutto funziona, riattiva il sito e i processi sospesi. Il database attivo ora è **`mvnext`**. Aggiorna i backup programmati perché includano il database attivo e i file del sito.

## Come tornare alla beta 2

**Prima del cambio di cartella** il sito originale è ancora al suo posto. Se non hai eseguito il punto 5, puoi riattivare la beta 2 dopo aver controllato i suoi file e il database.

**Dopo il cambio, prima di riaprire alle scritture**, usa questo blocco solo se hai eseguito il punto 5. La versione aggiornata viene conservata in `$work/failed`. La cartella originale torna in linea con la configurazione che punta a `monoverse`.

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

Ricarica PHP-FPM se necessario e verifica il database originale, la Home, il pannello e un file multimediale prima di riaprire il sito.

**Se il sito ha già ricevuto nuovi contenuti**, sospendi di nuovo le scritture e salva anche `mvnext` e i media correnti. Il backup della beta 2 precede questi contenuti. Prima di tornare indietro decidi come conservarli e trasferirli.

Se la cartella o il database originale non sono più disponibili, copia `backup/site` in una nuova cartella e ripeti l’importazione di `backup/beta2.sql` in un altro database vuoto. Adatta `config/database.php` nella copia ripristinata e verifica i conteggi della beta 2, i media, il lock e l’accesso admin. Per il ripristino fermati **prima delle migrazioni**.

Riferimenti MariaDB · [Backup con mariadb-dump](https://mariadb.com/docs/server/clients-and-utilities/backup-restore-and-import-clients/mariadb-dump) · [Istruzioni SQL con commit implicito](https://mariadb.com/docs/server/reference/sql-statements/transactions/sql-statements-that-cause-an-implicit-commit)

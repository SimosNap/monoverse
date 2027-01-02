# Installare Monoverse con Nginx e PHP-FPM

[README](../README.md) · [English](installation-nginx-php-fpm.en.md) · [Aggiornare la beta 2](upgrade-from-beta-2.it.md)

Questa guida serve per **un sito nuovo**. Se usi un hosting gestito, segui i punti 1 e 2. Puoi poi passare alla [procedura guidata](#procedura-guidata) se il gestore ha già configurato HTTPS, il passaggio delle richieste a `index.php` e i permessi di scrittura del punto 3. Se hai già un sito con dati da conservare, usa la [guida all’aggiornamento](upgrade-from-beta-2.it.md).

## Requisiti

Gli esempi usano Debian, il dominio `example.com` e l’utente Linux dedicato `example`. Sostituiscili con i tuoi valori. La cartella pubblica del sito è `/home/example/public_html`. Esegui i comandi dei file come `example` e quelli dei servizi come `root`.

- Nginx e PHP-FPM 8.2 o successivo. Se usi una versione diversa, aggiorna insieme il percorso della pool, il nome del servizio, il comando di verifica e il socket.
- PDO con PDO MySQL, JSON, mbstring, cURL, GD con JPEG, PNG e WebP. Per i caricamenti servono anche Fileinfo e FFmpeg eseguibile in `/usr/bin/ffmpeg`.
- MySQL o MariaDB con un database dedicato senza tabelle né viste.
- Un dominio che punti al server, HTTPS e un’app OAuth SimosNap. Gli esempi da terminale usano Bash, `wget`, `unzip` e Certbot.

## 1. Prepara il database e l’accesso SimosNap

Nel client MariaDB, come amministratore del database, sostituisci `REPLACE_WITH_A_UNIQUE_PASSWORD` con una password lunga e unica. Se il provider ti ha già dato un database e un utente, controlla soltanto che il database sia vuoto.

Crea un database dedicato. Se il nome è già in uso, fermati e scegline uno libero.

```sql
CREATE DATABASE monoverse CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Crea l’utente del sito con la password scelta. Se il nome esiste già, scegli un nome diverso.

```sql
CREATE USER 'monoverse'@'localhost' IDENTIFIED BY 'REPLACE_WITH_A_UNIQUE_PASSWORD';
```

Solo dopo aver creato entrambi, assegna all’utente i permessi sul database del sito.

```sql
GRANT ALL PRIVILEGES ON monoverse.* TO 'monoverse'@'localhost';
```

Controlla il database. Se usi quello del provider, sostituisci `monoverse` con il nome che ti ha fornito.

```sql
SELECT COUNT(*) AS objects_found
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'monoverse'\G
```

Il conteggio atteso è **0**. Se trovi tabelle o viste, scegli un altro database. Lascia che l’installer crei le tabelle e le impostazioni iniziali. Non importare `schema.sql`, `seed.sql` o gli aggiornamenti a mano.

Dal tuo [account SimosNap](https://www.simosnap.org/account) crea un’app OAuth. Come indirizzo di ritorno (callback) inserisci **`https://example.com/login/callback`**, sostituendo il dominio. Conserva **Client ID** e **Client Secret** per la procedura guidata. I membri accederanno con il proprio account SimosNap.

## 2. Estrai il pacchetto

Scegli lo ZIP di Monoverse nelle [release](https://github.com/SimosNap/monoverse/releases), sotto **Assets**. L’esempio scarica la [nightly](https://github.com/SimosNap/monoverse/releases/tag/nightly), una versione di prova aggiornata a ogni push su `main`. Esegui i due blocchi nella stessa shell come `example`.

```bash
pkg=$(mktemp -d "$HOME/monoverse.XXXXXXXX") &&
wget -O "$pkg/monoverse.zip" \
  https://github.com/SimosNap/monoverse/releases/download/nightly/monoverse-nightly.zip &&
sha256sum "$pkg/monoverse.zip"
```

Confronta il valore calcolato con lo **SHA-256** della stessa versione su GitHub. Se differiscono, fermati. Il blocco seguente crea `public_html` se manca e si ferma se la cartella contiene già file, compresi quelli nascosti.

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

Il percorso finale è `/home/example/public_html/index.php`. Se usi un gestore di file, copia il contenuto della cartella `monoverse/` direttamente in `public_html/`. Non aggiungere un livello in più.

## 3. Configura PHP-FPM

Come `root` crea `/etc/php/8.2/fpm/pool.d/example.conf`. La pool fa eseguire PHP all’utente proprietario del sito. Nginx usa il socket per comunicare con PHP.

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

Verifica e ricarica il servizio.

```bash
php-fpm8.2 -t && systemctl reload php8.2-fpm
```

Attendi qualche secondo prima di controllare che il socket esista.

```bash
ls -l /run/php/php8.2-fpm-example.sock
```

L’utente `example` deve poter attraversare e scrivere in `config/` e `storage/`, leggere e modificare `config/app.php` e, se già presenti, `config/database.php` e `config/oauth.php`. Lascia scrivibili anche le sottocartelle di `storage/` per file e contenuti caricati. Evita `chmod 777`.

Nginx (`www-data` su Debian) deve poter attraversare le cartelle fino alla radice del sito e leggere le risorse pubbliche. Se la home è privata, concedi solo il permesso di attraversamento necessario, per esempio con un’ACL.

## 4. Configura il dominio e HTTPS

Come `root` crea `/etc/nginx/sites-available/example.com.conf`. Questo primo blocco permette a Certbot di verificare il dominio e indirizza il resto del traffico verso HTTPS.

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

Crea il collegamento in `sites-enabled` una sola volta e verifica la configurazione.

```bash
ln -s /etc/nginx/sites-available/example.com.conf \
      /etc/nginx/sites-enabled/example.com.conf &&
nginx -t && systemctl reload nginx
```

Se ti serve un certificato, richiedilo dopo aver verificato che il dominio punti a questo server e che la porta 80 sia raggiungibile.

```bash
certbot certonly --webroot -w /home/example/public_html -d example.com
```

Aggiungi il blocco HTTPS **nello stesso file**, dopo quello HTTP. Se Certbot indica percorsi diversi, usa quelli che ha mostrato. Il socket deve coincidere con quello della pool.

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

Nginx inoltra a PHP soltanto `index.php`. Monoverse gestisce i file di Chanzine ed Eventi e serve gli allegati di AskVerse tramite `/askverse/attachments/{uuid}`. Le immagini del sito e i media pubblici restano accessibili.

```bash
nginx -t && systemctl reload nginx
```

## Procedura guidata

Apri **`https://example.com/`** nel browser. Su un sito nuovo l’installer parte automaticamente. Usa il dominio definitivo fino alla conferma.

1. **Requisiti.** Nel menu **Lingua** scegli **Italiano** o **English**. La lingua scelta vale per i passaggi successivi e diventa quella predefinita del sito. Controlla le voci e seleziona **Continua**. Se PHP non può scrivere, correggi i percorsi indicati e seleziona **Ricontrolla i permessi**.
2. **Edition.** Scegli **Community** e premi **Installa questa Edition**.
3. **Database.** Per l’esempio usa `localhost`, database `monoverse`, utente `monoverse` e la password scelta prima. L’installer verifica connessione, nome del database e assenza di tabelle e viste.
4. **OAuth SimosNap.** Inserisci Client ID e Client Secret dell’app.
5. **Amministratore iniziale.** Crea un nome utente e una password per il pannello. Sono credenziali locali, separate da quelle SimosNap.
6. **Riepilogo.** Controlla i dati e premi **Installa Monoverse**. Prima di creare le tabelle, l’installer ricontrolla il database e prova a scrivere nelle cartelle richieste. Se segnala un problema di permessi, correggilo e riprova dalla stessa schermata.

Alla fine si apre `/admin`. Accedi con l’amministratore locale. In **Impostazioni → Sito e lingue** puoi cambiare la lingua predefinita e scegliere le lingue disponibili.

### Verifica finale

Come `example` verifica i file che l’installer ha creato e l’indirizzo salvato in `config/app.php`.

```bash
cd "$HOME/public_html" &&
test -s config/database.php && test -s config/oauth.php &&
test -s storage/installed.lock &&
grep -F "'base_url'" config/app.php
```

Nell’esempio `base_url` deve essere `https://example.com`. Monoverse ricava l’indirizzo dalla richiesta finale e aggiunge `/login/callback` per l’accesso SimosNap. Se usi un proxy, verifica che inoltri il dominio pubblico e lo schema HTTPS corretti. Un dominio con `www` e uno senza sono due indirizzi diversi.

Mantieni privati i file con le credenziali. Conserva `storage/installed.lock` insieme alla configurazione e ai media. Il file segnala che l’installazione è conclusa.

## Se qualcosa si ferma

| Cosa vedi | Cosa controllare |
| --- | --- |
| Errore 403, 404 o 502 | Controlla che `index.php` sia nella radice del sito, che Nginx possa raggiungerlo e che il socket appartenga alla pool corretta. |
| `session_start(): Permission denied` dopo un cambio di pool | Apri una nuova sessione del browser. Se il problema continua, controlla il percorso delle sessioni PHP e il proprietario. |
| Database già occupato | Verifica di aver scelto il database giusto. Se un tentativo si è interrotto dopo la creazione di alcune tabelle, conserva i dati e controlla `storage/install-error.log` se presente. |
| Callback rifiutata | Aggiungi `/login/callback` al valore di `base_url` e confronta l’indirizzo risultante con quello registrato su SimosNap. Devono coincidere. |

Per controllare la pool e i permessi, come `root` esegui questi comandi.

```bash
grep -n fastcgi_pass /etc/nginx/sites-enabled/example.com.conf
ls -ld /home/example /home/example/public_html
ls -ld /home/example/public_html/{config,config/app.php,storage}
```

Per approfondire consulta le guide di [PHP-FPM](https://www.php.net/manual/en/install.fpm.configuration.php), [Nginx](https://nginx.org/en/docs/http/ngx_http_core_module.html#try_files) e [Certbot](https://eff-certbot.readthedocs.io/en/stable/using.html#webroot).

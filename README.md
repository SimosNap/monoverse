# Monoverse Community Edition

[English](README.en.md) · [Installazione](docs/installation-nginx-php-fpm.it.md) · [Aggiornamento dalla beta 2](docs/upgrade-from-beta-2.it.md)

**Con Monoverse puoi creare il sito della tua community attorno a un canale IRC**, la stanza in cui vi ritrovate per chattare su SimosNap. Sul tuo dominio puoi riunire chat, articoli, eventi e discussioni.

Chi ha già un account SimosNap usa lo stesso accesso per la chat e per il sito. Puoi gestire la community senza creare un secondo archivio di email e password.

## Che sito puoi creare?

### Una web radio

Metti il lettore della radio accanto alla chat. Gli ascoltatori possono seguire la diretta e parlare con lo speaker dalla stessa pagina. Puoi collegare Icecast o AzuraCast. Con AzuraCast puoi anche mostrare gli ultimi brani trasmessi e raccogliere richieste musicali.

### Una community di amici o appassionati

Usa la chat per parlare in tempo reale e la bacheca per lasciare messaggi a chi si collegherà più tardi. Ogni post si chiama **Ping** e ogni risposta **Pong**. Per organizzare il prossimo raduno, pubblica data e luogo in **Eventi**.

### Una community di sviluppatori

Mostra in prima pagina l’ultima versione del progetto e le modifiche proposte su GitHub. Se in chat risolvete un problema, raccogli la domanda e la soluzione in **AskVerse**. Chi arriva domani potrà ritrovarle.

### Una community musicale

I musicisti possono condividere una demo audio e chiedere un parere. Puoi pubblicare interviste e recensioni su **Chanzine**, la rivista della community, e annunciare concerti e DJ set in **Eventi**.

## Chi gestisce le registrazioni?

**SimosNap gestisce la registrazione, la verifica dell’email e il recupero della password.** Chi ha già un account sceglie **Accedi con SimosNap**. Chi è nuovo [crea il proprio account su SimosNap](https://www.simosnap.org/register) e può usarlo anche nelle altre community collegate.

**Come gestore del sito**, con l’accesso tramite SimosNap (OAuth) non devi raccogliere o conservare le email di registrazione e le password dei membri. Puoi occuparti dei contenuti e della moderazione, lasciando a SimosNap le email di attivazione e il recupero degli account.

Monoverse salva sul tuo sito i profili dei membri (identificativo, nickname, alias e indirizzo dell’avatar), le preferenze e i contenuti pubblicati. Il profilo è privato per impostazione predefinita. Ogni membro decide se renderlo pubblico. Per amministrare il sito usi un account locale separato.

## Cosa puoi gestire dal pannello?

Puoi scegliere la pagina iniziale, il tema e le voci del menu. Ad esempio, puoi inserire un riquadro di accesso alla chat nella Home e nascondere la voce «Entra in chat». Puoi anche consultare l’elenco dei membri, assegnare moderatori e abilitare le mance in Dogecoin. Chi vuole seguire gli aggiornamenti può iscriversi ai feed RSS di Chanzine e dei Ping.

## Come iniziare

Per partecipare a una community esistente ti basta aprire il suo sito. Per crearne una tua, prepara queste tre cose.

- Un dominio con HTTPS e uno spazio web con PHP 8.2 o successivo. Puoi inviare [i requisiti tecnici](docs/installation-nginx-php-fpm.it.md#requisiti) al tuo fornitore di hosting.
- Un database MySQL o MariaDB vuoto, dove il sito salverà i contenuti.
- Un’app OAuth da creare nel tuo [account SimosNap](https://www.simosnap.org/account). Serve a collegare il sito agli account dei membri. Come indirizzo di ritorno (callback) usa il tuo dominio seguito da `/login/callback`.

**Se hai già la beta 2**, segui la [guida all’aggiornamento](docs/upgrade-from-beta-2.it.md). Per un sito nuovo procedi così.

1. Scegli una [versione da scaricare](https://github.com/SimosNap/monoverse/releases). Per provare le ultime novità, apri la [nightly](https://github.com/SimosNap/monoverse/releases/tag/nightly) e cerca **`monoverse-nightly.zip`** sotto **Assets**. È una versione di prova.
2. Estrai lo ZIP e copia il **contenuto** della cartella `monoverse/` nella cartella web vuota del dominio. Se si chiama `public_html`, dovresti trovare `public_html/index.php`.
3. Apri il tuo dominio in HTTPS. **L’installazione parte da sola.** Segui le schermate per collegare il database e l’app SimosNap e creare il primo amministratore.
4. Apri il pannello aggiungendo `/admin` all’indirizzo del sito, ad esempio `https://example.com/admin`. Accedi e imposta il nome della community e il canale IRC.

[Guida passo passo per Nginx e PHP-FPM](docs/installation-nginx-php-fpm.it.md) · [Aggiornamento e ripristino dalla beta 2](docs/upgrade-from-beta-2.it.md)

## Licenza

Monoverse è software libero distribuito con [licenza GNU AGPL v3.0](LICENSE).

<a name="italiano"></a>

# Monoverse Community Edition · Novità dalla beta 2

[English](#english) · [Beta 2](https://github.com/SimosNap/monoverse/releases/tag/v0.1.0-beta.2) · [Nightly n. 63](https://github.com/SimosNap/monoverse/actions/runs/53276068883) · [Confronta i 53 commit](https://github.com/SimosNap/monoverse/compare/v0.1.0-beta.2...08ebd48679b0a2b6add18b8ee5cc0b79d7e1f21e)

Dall’8 settembre 2026 Monoverse è passato **da 2 a 9 temi** e ha aggiunto **Eventi** e **AskVerse**. Ora puoi decidere cosa vede chi arriva sul sito. Una web radio può aprire sulla pagina della diretta con il player e la chat. Una community di sviluppatori può scegliere AskVerse come pagina iniziale.

Queste note arrivano alla build di sviluppo del 2 gennaio 2027 (`08ebd48`). Gli archivi della beta 2 contengono la versione di settembre.

## Sette temi nuovi

- **Terminal** riprende lo stile dei terminali a fosfori verdi, con sfondo scuro e una grafica dedicata ai widget.
- **Telegram**, **Discord** e **Kiddy** aggiungono tre alternative per personalizzare il sito della community.
- **Mainstream**, **Indie** e **Rave90** sono pensati per le web radio, con stili dedicati al lettore e ai widget di AzuraCast.

Anche **Default** e **Social**, già presenti nella beta 2, hanno una nuova impaginazione. Insieme a Terminal hanno ricevuto ritocchi a caratteri, spaziature e leggibilità. Su schermi piccoli è stata rivista la navigazione, compreso il posizionamento dei menu a tendina.

## Home e chat

- Scegli come Home la chat, una sezione pubblica o una pagina che hai pubblicato. Se la pagina scelta viene ritirata, la chat torna automaticamente in primo piano.
- Inserisci il widget di ingresso dove serve. Puoi nascondere «Entra in chat» dal menu mantenendo disponibili sia il widget sia il collegamento diretto a `/chat`.
- Chi ha già effettuato l’accesso con SimosNap può entrare in IRC senza digitare di nuovo la password. Il selettore mostra quali alias sono già online.

## Eventi, domande e bacheca

- **Eventi.** Annuncia concerti, dirette e raduni. I membri possono proporre eventi e rivedere o modificare le proprie proposte dall’account.
- **AskVerse.** Una soluzione trovata in chat può diventare una risposta che tutti ritrovano con la ricerca. Ci sono tag, filtri, immagini, blocchi di codice, commenti e voti. Chi ha fatto la domanda può contrassegnare la risposta accettata.
- **Chanzine e Ping.** Quando pubblichi un articolo o un evento puoi annunciarlo con un Ping. Puoi scegliere il nome con cui Chanzine firma gli annunci. La ricerca nella bacheca rispetta il filtro selezionato, per esempio Audio o Video.
- **Mance in Dogecoin.** DogeDrop sostituisce MyDogeMask e si carica su richiesta. Puoi consultare il saldo e scollegare il wallet mantenendo l’indirizzo salvato per ricevere le mance. Corretta la visualizzazione degli importi interi con zeri finali nei Ping e nei Pong.

## Pannello di amministrazione

- La dashboard mostra le statistiche di Chanzine, Ping, Pong e membri. L’elenco riservato agli amministratori include anche i membri con profilo privato. Puoi cercare per nome utente e filtrare per visibilità o per iscrizione negli ultimi sette giorni. Sul sito pubblico restano visibili solo i profili pubblici.
- Le impostazioni sono divise in cinque sezioni e hanno una ricerca interna. Puoi attivare AskVerse e decidere separatamente se mostrarlo nel menu.
- L’amministratore iniziale può assegnare i ruoli **Site admin** e **Content admin**. Gli amministratori possono cambiare la propria password.

## Prestazioni e installazione

La bacheca raggruppa le richieste al database per media, codice, elementi salvati e widget. Se la cache è scaduta, la presenza IRC e le classifiche di attività si caricano in secondo piano.

Su un sito nuovo l’installer si avvia dalla Home, imposta l’indirizzo reale del sito e controlla i permessi di scrittura prima di creare le tabelle. Se il database contiene già tabelle o viste, l’installazione si ferma.

Il [README](https://github.com/SimosNap/monoverse/blob/08ebd48679b0a2b6add18b8ee5cc0b79d7e1f21e/README.md) e le guide in italiano e inglese spiegano anche come funziona la registrazione. SimosNap gestisce le email e le password di registrazione dei membri. Il sito conserva i profili, le preferenze e i contenuti della community.

## Aggiornamento dalla beta 2

Prima di procedere, salva una copia del database, della configurazione, dei media e di `storage/installed.lock`. Per una beta 2 originale applica queste migrazioni da `database/updates/` nell’ordine indicato.

1. `2026-09-13-add-events.sql`
2. `2026-10-22-add-askverse.sql`
3. `2026-10-27-add-askverse-attachments.sql`

Se hai già aggiornato il sito in parte, verifica lo schema e applica solo le migrazioni mancanti. L’installer e `database/schema.sql` sono riservati alle installazioni nuove. La [guida all’aggiornamento e al ripristino](https://github.com/SimosNap/monoverse/blob/08ebd48679b0a2b6add18b8ee5cc0b79d7e1f21e/docs/upgrade-from-beta-2.it.md) spiega come provare tutto su una copia.

---

<a name="english"></a>

# Monoverse Community Edition · What’s new since beta 2

[Italiano](#italiano) · [Beta 2](https://github.com/SimosNap/monoverse/releases/tag/v0.1.0-beta.2) · [Nightly build 63](https://github.com/SimosNap/monoverse/actions/runs/53276068883) · [Compare all 53 commits](https://github.com/SimosNap/monoverse/compare/v0.1.0-beta.2...08ebd48679b0a2b6add18b8ee5cc0b79d7e1f21e)

Since September 8, 2026, Monoverse has grown **from 2 to 9 themes** and added **Events** and **AskVerse**. You can now choose what visitors see first. A radio station can put its live player and chat on the same page. A developer community can make AskVerse its homepage.

These notes cover changes through the January 2, 2027 development build (`08ebd48`). The beta 2 downloads still contain the September version.

## Seven new themes

- **Terminal** uses a dark background, phosphor-green accents and custom widget styles.
- **Telegram**, **Discord** and **Kiddy** give communities three more ways to style their sites.
- **Mainstream**, **Indie** and **Rave90** are designed for web radio stations, with dedicated layouts for the player and AzuraCast widgets.

**Default** and **Social**, the two themes included in beta 2, have updated layouts. Both themes and Terminal now use more consistent typography and spacing. Navigation and dropdown positioning have also been improved on small screens.

## Homepage and chat

- Set the homepage to chat, a public section or a published page. If the selected page becomes unavailable, visitors automatically see chat again.
- Place the chat entry widget wherever you need it. You can hide the chat menu item while keeping both the widget and the direct link to `/chat`.
- Members signed in with SimosNap can join IRC without entering their password again. The nickname selector shows which aliases are already online.

## Events, questions and the community feed

- **Events.** Announce concerts, live shows and meetups. Members can submit events and review or edit their submissions from their account.
- **AskVerse.** Turn a solution shared in chat into a searchable answer. Members can use tags, filters, images, code blocks, comments and votes. The person who asked the question can mark an answer as accepted.
- **Chanzine and Ping.** Announce an article or event with a Ping when you publish it. You can choose the author name for Chanzine announcements. Feed searches respect the selected filter, such as Audio or Video.
- **Dogecoin tips.** DogeDrop replaces MyDogeMask and loads on demand. Check your balance and disconnect the wallet while keeping the saved address for incoming tips. Pings and Pongs now display whole amounts ending in zero correctly.

## Administration

- The dashboard shows Chanzine, Ping, Pong and member statistics. The admin directory includes members with private profiles. Search by username or filter by visibility and signups in the last seven days. The public directory still shows public profiles only.
- Settings are grouped into five searchable sections. You can enable AskVerse and independently choose whether it appears in the menu.
- The original administrator can assign **Site admin** and **Content admin** roles. Administrators can change their own passwords.

## Performance and installation

The feed groups database queries for media, code blocks, saved items and widgets. When cached data expires, IRC presence and activity rankings load in the background.

On a new site, the installer starts automatically from the homepage, sets the actual site URL and checks write permissions before creating tables. It stops if the database already contains tables or views.

The updated [README](https://github.com/SimosNap/monoverse/blob/08ebd48679b0a2b6add18b8ee5cc0b79d7e1f21e/README.en.md) and guides in English and Italian explain how registration works. SimosNap handles members’ registration emails and passwords. The community site stores profiles, preferences and published content.

## Upgrading from beta 2

First back up your database, configuration, media and `storage/installed.lock`. For an original beta 2 installation, apply the following migrations from `database/updates/` in order.

1. `2026-09-13-add-events.sql`
2. `2026-10-22-add-askverse.sql`
3. `2026-10-27-add-askverse-attachments.sql`

If you have already applied some updates, check your schema and run only the missing migrations. Reserve the installer and `database/schema.sql` for new sites. The [upgrade and recovery guide](https://github.com/SimosNap/monoverse/blob/08ebd48679b0a2b6add18b8ee5cc0b79d7e1f21e/docs/upgrade-from-beta-2.en.md) walks you through testing on a copy.

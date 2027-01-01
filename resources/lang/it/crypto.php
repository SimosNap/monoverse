<?php

declare(strict_types=1);

return [
	'dogedrop' => [
		'wallet_not_connected' => 'Wallet non connesso',
		'not_connected' => 'Non connesso',
		'balance' => 'Saldo',
		'your_doge_address' => 'Indirizzo salvato per le mance',
		'copy' => 'Copia',
		'fallback_help' => 'Il wallet collegato può avere un indirizzo diverso da quello salvato per le mance.',
		'open' => 'Apri DogeDrop',
		'connect' => 'Collega DogeDrop',
		'unavailable' => 'DogeDrop non disponibile',
		'connected' => 'Connesso',
		'disconnect' => 'Scollega DogeDrop',
		'copied' => 'Copiato',
		'wallet_connected' => 'Wallet connesso',
	],
	'tip_modal' => [
		'title' => 'Invia DOGE',
		'close' => 'Chiudi',

		'intro_before_recipient' => 'Invia una mancia Dogecoin a',

		'fallback' => [
			'address_label' => 'Indirizzo Dogecoin',
			'qr_label' => 'QR code indirizzo Dogecoin',
			'copy' => 'Copia',
			'help' => 'Puoi usare l’indirizzo o il codice QR con un altro wallet Dogecoin.',
		],

		'amount' => [
			'label' => 'Importo DOGE',
		],

		'share_profile' => [
			'title' => 'Condividi questa mancia in un Ping',
			'help' => "Dopo l'invio verrà pubblicato un Ping che segnala la mancia a questo utente.",
		],

		'share_pong' => [
			'title' => 'Invia la mancia e aggiungi un Pong',
			'help' => 'Il Pong includerà automaticamente i dati della mancia. Puoi aggiungere anche un messaggio.',
			'message_label' => 'Messaggio',
			'message_placeholder' => 'Aggiungi un messaggio alla mancia (facoltativo)',
		],

		'cancel' => 'Annulla',
		'send' => 'Invia DOGE',
	],
	'js' => [
		'cancel' => 'Annulla',
		'close' => 'Chiudi',
		'copy' => 'Copia',
		'copied' => 'Copiato',

		'errors' => [
			'notification_failed' => 'Impossibile creare la notifica.',
			'pong_invalid' => 'Dati del Pong della mancia non validi.',
			'pong_failed' => 'Impossibile pubblicare il Pong.',
			'ping_failed' => 'Impossibile pubblicare il Ping.',
			'address_unavailable' => 'Indirizzo Dogecoin non disponibile.',
			'invalid_amount' => 'Inserisci un importo DOGE valido.',
			'dogedrop_unavailable' => 'DogeDrop non disponibile. Puoi usare l’indirizzo o il codice QR.',
			'missing_txid' => 'DogeDrop non ha restituito un ID di transazione valido.',
			'send_failed' => 'Invio non riuscito:',
			'unknown' => 'errore sconosciuto',
			'disconnect_failed' => 'Impossibile scollegare DogeDrop.',
			'check_wallet' => 'Esito non confermato. Controlla la cronologia in DogeDrop prima di riprovare.',
			'connection_not_authorized' => 'Connessione a DogeDrop non autorizzata.',
		],

		'status' => [
			'confirm_transaction' => 'Conferma la transazione in DogeDrop…',
			'sent' => 'Mancia inviata.',
			'view_transaction' => 'Visualizza transazione',
			'ping_shared' => 'Condivisa anche in un Ping.',
			'ping_failed' => 'La mancia è stata inviata, ma il Ping non è stato pubblicato.',
			'pong_shared' => 'Aggiunta anche in un Pong.',
			'pong_failed' => 'La mancia è stata inviata, ma il Pong non è stato pubblicato.',
		],
	],
];

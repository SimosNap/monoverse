<?php

declare(strict_types=1);

return [
	'presence' => [
		'one_user' => 'utente in chat',
		'many_users' => 'utenti in chat',
	],

	'dialog' => [
		'close' => 'Chiudi il modulo di ingresso in chat',
		'loading' => 'Caricamento del modulo di ingresso…',
		'error' => 'Non è stato possibile caricare il modulo.',
		'open_page' => 'Apri la pagina della chat',
	],

	'entry' => [
		'title' => 'Pronto a entrare?',
		'subtitle' => 'Scegli come presentarti e raggiungi subito gli altri in chat.',
	],

	'nickname' => [
		'label' => 'Come vuoi chiamarti?',
		'placeholder' => 'Scegli un nickname',
		'join_as' => 'Entra come',
		'change' => 'Cambia nickname',
		'choose' => 'Scegli un altro nickname',
		'registered' => 'Questo nickname è già registrato.',
		'available' => 'Perfetto, questo nickname è disponibile.',
		'online' => 'Online',
		'checking' => 'Controllo nickname...',
		'acquiring_token' => 'Acquisizione token...',
		'registered_only' => 'In questo canale si entra con un nickname registrato su SimosNap.',
	],

	'profile' => [
		'age' => 'Età',
		'optional' => 'Facoltativa',
		'type' => 'Profilo',
		'not_specified' => 'Non specificato',
		'male' => 'Uomo',
		'female' => 'Donna',
		'other' => 'Altro',
		'city' => 'Città',
		'city_placeholder' => 'Da dove chatti?',
		'loaded' => 'Profilo caricato',
		'years' => 'anni',
		'edit' => 'Modifica profilo',
	],

	'age_verification' => 'Confermo di avere almeno 14 anni',

	'preferences' => [
		'title' => 'Come preferisci la chat?',
		'hide_join_parts' => 'Nascondi entrate e uscite',
	],

	'actions' => [
		'join' => 'Entra in chat',
		'login_sync' => 'Accedi e ritrova le tue preferenze',
		'back' => 'Indietro',
		'authenticate_join' => 'Autenticati ed entra',
	],

	'auth' => [
		'title' => 'Questo nickname è tuo?',
		'description_before_nickname' => 'Il nickname',
		'description_after_nickname' => 'è registrato su SimosNap. Inserisci la password per usarlo ed entrare in chat.',
		'password_label' => 'Password NickServ',
		'password_placeholder' => 'Password del nickname',
	],

	'footer' => [
		'powered_by' => 'Powered by Monoverse',
		'account' => 'Account',
		'login' => 'Accedi',
	],

	'channel_card' => [
		'community' => 'La community',

		'users' => [
			'one' => 'utente in chat',
			'many' => 'utenti in chat',
		],

		'peak_users' => 'picco utenti',
		'founder' => 'founder',

		'login' => 'Accedi con SimosNap',
		'how_it_works' => 'Scopri come funziona',
	],

	'channel_features' => [
		'moderated' => [
			'title' => 'Canale moderato',
			'description' => 'Possono parlare solo gli utenti autorizzati dagli operatori.',
		],
		'registered_speak' => [
			'title' => 'Conversazione riservata agli utenti registrati',
			'description' => 'Solo i nickname registrati possono parlare nel canale.',
		],
		'registered_access' => [
			'title' => 'Accesso riservato agli utenti registrati',
			'description' => 'Solo i nickname registrati possono entrare nel canale.',
		],
		'invite_only' => [
			'title' => 'Accesso su invito',
			'description' => 'È possibile entrare nel canale solo su invito.',
		],
		'auditorium' => [
			'title' => 'Modalità auditorium',
			'description' => 'La conversazione è gestita dagli operatori del canale.',
		],
		'secure' => [
			'title' => 'Connessione sicura',
			'description' => 'Il canale richiede una connessione IRC sicura.',
		],
		'history' => [
			'title' => 'Cronologia disponibile',
			'description' => 'Il canale rende disponibile la cronologia recente della conversazione.',
		],
		'slow_mode' => [
			'title' => 'Modalità lenta',
			'description' => 'Il canale limita la frequenza con cui possono essere inviati i messaggi.',
		],
	],

	'hero' => [
		'community' => 'La community',
		'identity' => 'Persone, conversazioni e contenuti in un unico posto.',
	],

	'registered_only' => [
		'title' => 'Accedi per entrare in chat',
		'description' => 'Questo canale è riservato agli utenti registrati su SimosNap.',
		'security' => 'Hai già un account? Accedi e raggiungi gli altri in chat. Altrimenti puoi registrarti in pochi istanti.',
		'login' => 'Accedi con SimosNap',
		'register' => 'Registrati',
	],
];

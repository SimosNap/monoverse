<?php

declare(strict_types=1);

return [
	'dogedrop' => [
		'wallet_not_connected' => 'Wallet not connected',
		'not_connected' => 'Not connected',
		'balance' => 'Balance',
		'your_doge_address' => 'Saved address for tips',
		'copy' => 'Copy',
		'fallback_help' => 'Your connected wallet may use a different address from the one saved for tips.',
		'open' => 'Open DogeDrop',
		'connect' => 'Connect DogeDrop',
		'unavailable' => 'DogeDrop unavailable',
		'connected' => 'Connected',
		'disconnect' => 'Disconnect DogeDrop',
		'copied' => 'Copied',
		'wallet_connected' => 'Wallet connected',
	],
	'tip_modal' => [
		'title' => 'Send DOGE',
		'close' => 'Close',

		'intro_before_recipient' => 'Send a Dogecoin tip to',

		'fallback' => [
			'address_label' => 'Dogecoin address',
			'qr_label' => 'Dogecoin address QR code',
			'copy' => 'Copy',
			'help' => 'You can use this address or QR code with another Dogecoin wallet.',
		],

		'amount' => [
			'label' => 'DOGE amount',
		],

		'share_profile' => [
			'title' => 'Share this tip in a Ping',
			'help' => 'After sending, a Ping will be published to announce the tip to this user.',
		],

		'share_pong' => [
			'title' => 'Send the tip and add a Pong',
			'help' => 'The Pong will automatically include the tip details. You can also add a message.',
			'message_label' => 'Message',
			'message_placeholder' => 'Add a message to the tip (optional)',
		],

		'cancel' => 'Cancel',
		'send' => 'Send DOGE',
	],
	'js' => [
		'cancel' => 'Cancel',
		'close' => 'Close',
		'copy' => 'Copy',
		'copied' => 'Copied',

		'errors' => [
			'notification_failed' => 'Unable to create the notification.',
			'pong_invalid' => 'Invalid tip Pong data.',
			'pong_failed' => 'Unable to publish the Pong.',
			'ping_failed' => 'Unable to publish the Ping.',
			'address_unavailable' => 'Dogecoin address unavailable.',
			'invalid_amount' => 'Enter a valid DOGE amount.',
			'dogedrop_unavailable' => 'DogeDrop is unavailable. You can use the address or QR code.',
			'missing_txid' => 'DogeDrop did not return a valid transaction ID.',
			'send_failed' => 'Send failed:',
			'unknown' => 'unknown error',
			'disconnect_failed' => 'Could not disconnect DogeDrop.',
			'check_wallet' => 'Transaction not confirmed. Check your DogeDrop history before trying again.',
			'connection_not_authorized' => 'Connection to DogeDrop was not authorized.',
		],

		'status' => [
			'confirm_transaction' => 'Confirm the transaction in DogeDrop…',
			'sent' => 'Tip sent.',
			'view_transaction' => 'View transaction',
			'ping_shared' => 'Also shared in a Ping.',
			'ping_failed' => 'The tip was sent, but the Ping could not be published.',
			'pong_shared' => 'Also added in a Pong.',
			'pong_failed' => 'The tip was sent, but the Pong could not be published.',
		],
	],
];
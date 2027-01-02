<?php

declare(strict_types=1);

return [
	'title' => [
		'requirements' => 'Monoverse Installation',
		'edition' => 'Choose Edition',
		'database' => 'Database',
		'oauth' => 'SimosNap OAuth',
		'admin' => 'Initial Administrator',
		'summary' => 'Installation Summary',
	],

	'steps' => [
		'requirements' => 'Requirements',
		'edition' => 'Edition',
		'database' => 'Database',
		'oauth' => 'OAuth',
		'admin' => 'Administrator',
		'summary' => 'Summary',
		'install' => 'Installation',
	],

	'common' => [
		'continue' => 'Continue',
		'back' => 'Back',
		'coming_soon' => 'Coming soon',
		'version' => 'Version',
	],

	'language' => [
		'label' => 'Language',
		'italian' => 'Italiano',
		'english' => 'English',
		'change' => 'Change language',
	],

	'requirements' => [
		'heading' => 'Monoverse Installation',
		'welcome' => 'Welcome to the Monoverse installer.',
		'system_requirements' => 'System requirements',

		'loaded' => 'loaded',
		'missing' => 'missing',
		'supported' => 'supported',
		'writable' => 'writable',
		'fix_permissions' => 'Make sure the listed paths exist and PHP can write to them. Then check the permissions again.',
		'recheck' => 'Check permissions again',
		'not_writable' => 'not writable',

		'storage' => 'storage/ writable',
	],

	'edition' => [
		'heading' => 'Choose an Edition',
		'description' => 'Select the Edition you want to install.',
		'install' => 'Install this Edition',
		'unavailable' => 'This Edition is not available yet.',

		'community' => [
			'name' => 'Community',
			'description' => 'Edition for creating an IRC website focused on its community.',
		],

		'hub' => [
			'name' => 'Hub',
			'description' => 'Edition dedicated to creating Monoverse hubs.',
		],
	],

	'database' => [
		'heading' => 'Database Configuration',
		'selected_edition' => 'Selected Edition:',
		'empty_required' => 'For a new installation, choose an empty database dedicated to Monoverse.',
		'host' => 'Database host',
		'name' => 'Database name',
		'user' => 'Database user',
		'password' => 'Database password',
		'back' => '← Back to Edition selection',
	],

	'oauth' => [
		'heading' => 'SimosNap OAuth',
		'description' => 'Configure login through SimosNap.',
		'client_id' => 'Client ID',
		'client_secret' => 'Client Secret',
		'back' => '← Back',
	],

	'admin' => [
		'heading' => 'Initial Administrator',
		'description' => 'Create the local Monoverse administrator account. This account is used to manage the admin panel and does not depend on SimosNap OAuth.',
		'username' => 'Administrator username',
		'password' => 'Password',
		'password_confirm' => 'Confirm password',
		'back' => '← Back to OAuth configuration',
	],

	'summary' => [
		'write_failed' => 'PHP cannot write to :paths. No tables were created. Correct the permissions and try again here.',
		'retry' => 'Retry Monoverse installation',
		'heading' => 'Installation Summary',
		'description' => 'Review the information before installing Monoverse.',
		'edition' => 'Edition',
		'database' => 'Database',
		'host' => 'Host',
		'name' => 'Name',
		'user' => 'User',
		'admin' => 'Administrator',
		'username' => 'Username:',
		'install' => 'Install Monoverse',
		'back' => '← Back',
	],

	'validation' => [
		'edition_required' => 'You must select an Edition.',
		'database_host_required' => 'Database host is required.',
		'database_name_required' => 'Database name is required.',
		'database_user_required' => 'Database user is required.',
		'database_not_empty' => 'This database already contains tables or views. Choose an empty database to continue.',
		'database_check_failed' => 'Could not verify the database. Check the host, database name, credentials and permissions, then try again.',
		'oauth_client_id_required' => 'OAuth Client ID is required.',
		'oauth_client_secret_required' => 'OAuth Client Secret is required.',
		'admin_username_required' => 'Administrator username is required.',
		'admin_password_required' => 'Administrator password is required.',
		'admin_password_confirm_required' => 'Password confirmation is required.',
		'admin_password_mismatch' => 'The passwords do not match.',
	],
];

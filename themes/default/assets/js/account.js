(function (window, document) {
	'use strict';

	const storageKey = 'monoverse.chat.preferences';

	/**
	 * @returns {Object|null}
	 */
	function loadPreferences() {
		const raw = window.localStorage.getItem(storageKey);

		if (!raw) {
			return null;
		}

		try {
			const data = JSON.parse(raw);

			return {
				nickname: String(data.nickname || ''),
				age: String(data.age || ''),
				city: String(data.city || ''),
				sex: String(data.sex || 'U')
			};
		} catch (error) {
			window.localStorage.removeItem(storageKey);
			return null;
		}
	}

	/**
	 * @param {Object} data
	 */
	function savePreferences(data) {
		window.localStorage.setItem(storageKey, JSON.stringify({
			nickname: String(data.nickname || ''),
			age: String(data.age || ''),
			city: String(data.city || ''),
			sex: String(data.sex || 'U')
		}));
	}

	function clearPreferences() {
		window.localStorage.removeItem(storageKey);
	}

	window.MonoverseChatPreferences = {
		load: loadPreferences,
		save: savePreferences,
		clear: clearPreferences
	};

	function initAccount() {

		if (window.__monoverseAccountInitialized) {
			return;
		}

		window.__monoverseAccountInitialized = true;

		const form = document.getElementById(
			'account-chat-preferences'
		);

		if (!form) {
			return;
		}

		const data = form.dataset || {};

		const i18n = {
			localSaved:
				data.i18nLocalSaved
					|| 'Preferenze salvate in questo browser.',

			localCleared:
				data.i18nLocalCleared
					|| 'Dati salvati nel browser eliminati.',

			dogeConnecting:
				data.i18nDogeConnecting
					|| 'Connessione a DogeDrop in corso…',

			dogeConnectedAddress:
				data.i18nDogeConnectedAddress
					|| 'Indirizzo selezionato: :address. Salva la preferenza per usarlo.',

			dogeConnectFailed:
				data.i18nDogeConnectFailed
					|| 'Impossibile collegare DogeDrop.',

			dogeUseSimosnapAddress:
				data.i18nDogeUseSimosnapAddress
					|| 'Verrà utilizzato l’indirizzo Dogecoin configurato sul tuo account SimosNap.',

			dogeWalletConnectedAddress:
				data.i18nDogeWalletConnectedAddress
					|| 'DogeDrop connesso. Indirizzo: :address',

			dogeConfiguredAddress:
				data.i18nDogeConfiguredAddress
					|| 'Indirizzo salvato: :address',

			dogeWalletDetected:
				data.i18nDogeWalletDetected
					|| 'Usa DogeDrop per selezionare un indirizzo di ricezione.',

			dogeUnavailable:
				data.i18nDogeUnavailable
					|| 'DogeDrop non è disponibile in questo browser.',

			dogeNotAuthorized:
				data.i18nDogeNotAuthorized
					|| 'Connessione a DogeDrop non autorizzata.'
		};

		function initDogePreferences() {
			const panel = document.getElementById('mv-doge-tips-form');
			const address = document.getElementById('doge_tip_address');
			const connect = document.getElementById('mv-doge-connect');
			const save = document.getElementById('mv-doge-save');
			const status = document.getElementById('mv-doge-wallet-status');
			const simosnap = document.getElementById('mv-doge-simosnap-status');

			if (!panel || !address || !connect || !save || !status) {
				return;
			}

			const savedAddress = address.value.trim();
			let stagedAddress = '';
			let revision = 0;
			let pending = false;

			function source() {
				return panel.querySelector('input[name="doge_tip_source"]:checked')?.value;
			}

			function showStatus(message, type) {
				status.textContent = message;
				status.classList.remove('is-success', 'is-error', 'is-info');

				if (type) {
					status.classList.add('is-' + type);
				}
			}

			function sync() {
				const selected = source();
				const useWallet = selected === 'mydogemask';
				const wallet = window.MonoverseDogeDrop;
				const state = wallet?.getState();
				const active = state?.connected ? state.address : '';
				const chosen = stagedAddress || savedAddress;
				const canConnect = Boolean(wallet?.canConnect());

				address.value = chosen;
				address.disabled = !useWallet;
				save.disabled = selected !== 'simosnap' && (!useWallet || !chosen || pending);
				connect.hidden = !useWallet || !canConnect || Boolean(active && active === chosen);
				connect.disabled = pending || Boolean(state?.connecting);

				if (simosnap) {
					simosnap.hidden = selected !== 'simosnap';
				}

				if (!useWallet) {
					const showHint = selected === 'simosnap' && !simosnap;
					showStatus(showHint ? i18n.dogeUseSimosnapAddress : '', showHint ? 'info' : '');
					return;
				}

				if (pending) {
					showStatus(i18n.dogeConnecting, 'info');
					return;
				}

				const messages = [];

				if (chosen) {
					const template = chosen === savedAddress
						? i18n.dogeConfiguredAddress
						: i18n.dogeConnectedAddress;

					messages.push(template.replace(':address', () => chosen));
				}

				if (active && active !== chosen) {
					messages.push(i18n.dogeWalletConnectedAddress.replace(':address', () => active));
				}

				if (messages.length) {
					showStatus(messages.join(' '), chosen ? 'success' : 'info');
				} else if (canConnect) {
					showStatus(i18n.dogeWalletDetected, 'info');
				} else {
					showStatus(i18n.dogeUnavailable, 'error');
				}
			}

			panel.addEventListener('change', function (event) {
				if (event.target.name === 'doge_tip_source') {
					revision++;
					stagedAddress = '';
					sync();
				}
			});

			connect.addEventListener('click', async function () {
				const wallet = window.MonoverseDogeDrop;

				if (pending || source() !== 'mydogemask' || !wallet?.canConnect()) {
					return;
				}

				const currentRevision = revision;
				let failure = '';
				pending = true;
				sync();

				try {
					const state = await wallet.connect();

					if (currentRevision !== revision || source() !== 'mydogemask') {
						return;
					}

					if (state?.connected && state.address?.trim()) {
						stagedAddress = state.address.trim();
					} else {
						failure = i18n.dogeNotAuthorized;
					}
				} catch (error) {
					failure = i18n.dogeConnectFailed;
				} finally {
					pending = false;
					sync();

					if (failure && currentRevision === revision) {
						showStatus(failure, 'error');
					}
				}
			});

			window.addEventListener('monoverse:dogedrop-change', function () {
				const state = window.MonoverseDogeDrop?.getState();

				if (!state?.connected || state.address !== stagedAddress) {
					stagedAddress = '';
				}

				sync();
			});

			sync();
		}

		const clearButton = document.getElementById(
			'clear-local-chat-preferences'
		);

		const profileBox = document.getElementById(
			'public-profile-options'
		);

		const saveCards = form.querySelectorAll(
			'.mv-save-card'
		);

		const fields = {
			nickname: document.getElementById('pref_nick'),
			age: document.getElementById('pref_age'),
			city: document.getElementById('pref_location'),
			sex: document.getElementById('pref_sex')
		};

		function selectedTarget() {
			const checked = form.querySelector(
				'input[name="save_target"]:checked'
			);

			return checked
				? checked.value
				: 'local';
		}

		function updateSaveCards() {
			saveCards.forEach(function (card) {
				const radio = card.querySelector(
					'input[name="save_target"]'
				);

				if (!radio) {
					return;
				}

				card.classList.toggle(
					'is-active',
					radio.checked
				);
			});

			if (profileBox) {
				profileBox.hidden =
					selectedTarget() !== 'database';
			}
		}

		function populateForm(data) {
			if (!data) {
				return;
			}

			if (
				fields.nickname
				&& data.nickname
			) {
				fields.nickname.value =
					data.nickname;
			}

			if (fields.age) {
				fields.age.value =
					data.age || '';
			}

			if (fields.city) {
				fields.city.value =
					data.city || '';
			}

			if (fields.sex) {
				fields.sex.value =
					data.sex || 'U';
			}
		}

		function readForm() {
			return {
				nickname: fields.nickname
					? fields.nickname.value
					: '',

				age: fields.age
					? fields.age.value
					: '',

				city: fields.city
					? fields.city.value
					: '',

				sex: fields.sex
					? fields.sex.value
					: 'U'
			};
		}

		function resetLocalFields() {
			if (
				fields.nickname
				&& fields.nickname.options
			) {
				fields.nickname.selectedIndex = 0;
			}

			if (fields.age) {
				fields.age.value = '';
			}

			if (fields.city) {
				fields.city.value = '';
			}

			if (fields.sex) {
				fields.sex.value = 'U';
			}
		}

		saveCards.forEach(function (card) {
			card.addEventListener(
				'click',
				function () {
					const radio = card.querySelector(
						'input[name="save_target"]'
					);

					if (!radio) {
						return;
					}

					radio.checked = true;

					updateSaveCards();

					if (radio.value === 'local') {
						populateForm(
							loadPreferences()
						);
					}
				}
			);
		});

		form.addEventListener(
			'submit',
			function (event) {
				if (selectedTarget() !== 'local') {
					return;
				}

				event.preventDefault();

				savePreferences(
					readForm()
				);

				window.alert(
					i18n.localSaved
				);
			}
		);

		if (clearButton) {
			clearButton.addEventListener(
				'click',
				function () {
					clearPreferences();
					resetLocalFields();

					window.alert(
						i18n.localCleared
					);
				}
			);
		}

		updateSaveCards();

		initDogePreferences();

		if (selectedTarget() === 'local') {
			populateForm(
				loadPreferences()
			);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener(
			'DOMContentLoaded',
			initAccount
		);
	} else {
		initAccount();
	}

})(window, document);

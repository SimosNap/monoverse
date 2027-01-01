(function () {
'use strict';

function bindChatForm(form) {
	if (!form) {
		return;
	}

	const registeredOnly = form.dataset.registeredOnly === 'true';
	const isLogged = form.dataset.isLogged === 'true';

	const nickname = form.querySelector('#nickinput');
	const age = form.querySelector('#age');
	const city = form.querySelector('#location');
	const sex = form.querySelector('#sex-select');

	const nickNotice = form.querySelector('#nsnotify');
	const nickOk = form.querySelector('#nsok');
	const registeredOnlyNotice = form.querySelector('#nsregisteredonly');
	const nickLoading = form.querySelector('#nsloading');
	const loadingText = nickLoading?.querySelector('[data-chat-loading-text]');
	const passwordInput = form.querySelector('#nspwd');
	const ssoToken = form.querySelector('#ssoToken');
	const ssoReconnectToken = form.querySelector('#ssoReconnectToken');

	const entryStep = form.querySelector('#landing-chat-step-entry');
	const authStep = form.querySelector('#landing-chat-step-auth');
	let submission = 0;

	const authNickname =
		authStep?.querySelector(
			'[data-auth-nickname]'
		);

	const authBack =
		authStep?.querySelector(
			'[data-auth-back]'
		);

	let nicknameVerifiedForSubmit = false;

	const identity =
		form.querySelector(
			'[data-chat-identity]'
		);

	const identityToggle =
		form.querySelector(
			'[data-chat-identity-toggle]'
		);

	const identityMenu =
		form.querySelector(
			'[data-chat-identity-menu]'
		);

	const identityNickname =
		form.querySelector(
			'[data-chat-identity-nickname]'
		);

	const identityOptions =
		form.querySelectorAll(
			'[data-chat-identity-option]'
		);

	async function loadIdentityPresence() {

		if (
			!isLogged
			|| !nickname
			|| identityOptions.length === 0
		) {
			return;
		}

		const account = nickname.value.trim();

		if (account === '') {
			return;
		}

		try {

			const response = await fetch(
				'/api/simosnap/chatpresence?account='
					+ encodeURIComponent(account),
				{
					method: 'GET',
					headers: {
						'Accept': 'application/json'
					}
				}
			);

			if (!response.ok) {
				return;
			}

			const data = await response.json();

			const onlineNicks = [];

			if (
				data
				&& data.online === true
				&& typeof data.nickname === 'string'
				&& data.nickname !== ''
			) {
				onlineNicks.push(
					data.nickname.toLowerCase()
				);
			}

			if (
				data
				&& Array.isArray(data.aliases)
			) {
				data.aliases.forEach(
					function (alias) {

						if (
							typeof alias === 'string'
							&& alias !== ''
						) {
							onlineNicks.push(
								alias.toLowerCase()
							);
						}

					}
				);
			}

			identityOptions.forEach(
				function (option) {

					const alias =
						(option.dataset.nickname ?? '')
							.toLowerCase();

					const presence =
						option.querySelector(
							'[data-chat-identity-presence]'
						);

					if (!presence) {
						return;
					}

					presence.hidden =
						!onlineNicks.includes(alias);

				}
			);

		} catch (error) {

			// La presence è informativa:
			// in caso di errore il selettore resta invariato.

		}

	}

	loadIdentityPresence();

	if (
		identityToggle
		&& identityMenu
	) {

		identityToggle.addEventListener(
			'click',
			function () {

				const willOpen =
					identityMenu.hidden;

				identityMenu.hidden =
					!willOpen;

				identityToggle.setAttribute(
					'aria-expanded',
					willOpen
						? 'true'
						: 'false'
				);

				identity.classList.toggle(
					'is-open',
					willOpen
				);

			}
		);

		identityOptions.forEach(
			function (option) {

				option.addEventListener(
					'click',
					function () {

						const selected =
							option.dataset.nickname
								?? '';

						if (
							selected === ''
							|| !nickname
						) {
							return;
						}

						nickname.value = selected;

						if (identityNickname) {
							identityNickname.textContent =
								selected;
						}

						identityOptions.forEach(
							function (item) {

								const active =
									item === option;

								item.classList.toggle(
									'is-active',
									active
								);

								const check =
									item.querySelector(
										'.fa-check'
									);

								if (check) {
									check.hidden =
										!active;
								}

							}
						);

						identityMenu.hidden = true;

						identityToggle.setAttribute(
							'aria-expanded',
							'false'
						);

						identity.classList.remove(
							'is-open'
						);

						nicknameVerifiedForSubmit = false;

					}
				);

			}
		);

	}

	// Usa localStorage solo in assenza di un profilo server.
	if (
		form.dataset.profileSource === 'local'
		&& window.MonoverseChatPreferences
	) {
		let preferences;
		try {
			preferences = window.MonoverseChatPreferences.load();
		} catch {
			preferences = null;
		}

		if (preferences) {
			if (nickname && preferences.nickname) {
				nickname.value = preferences.nickname;
			}

			if (age) {
				age.value = preferences.age || '';
			}

			if (city) {
				city.value = preferences.city || '';
			}

			if (sex) {
				sex.value = preferences.sex || 'U';
			}
		}
	}

	function resetNicknameStatus() {

		if (nickNotice) {
			nickNotice.hidden = true;
		}

		if (nickOk) {
			nickOk.hidden = true;
		}

		if (nickLoading) {
			nickLoading.hidden = true;
		}

		if (passwordInput) {
			passwordInput.required = false;
		}

		if (registeredOnlyNotice) {
			registeredOnlyNotice.hidden = true;
		}

	}

	function showFreeNickname() {

		if (nickOk) {
			nickOk.hidden = false;
		}

	}

	function showLoadingNickname() {

		resetNicknameStatus();

		if (nickLoading) {
			nickLoading.hidden = false;
		}

	}

	function showRegisteredNickname() {

		if (nickNotice) {
			nickNotice.hidden = true;
		}

		if (entryStep) {
			entryStep.hidden = true;
		}

		if (authStep) {
			authStep.hidden = false;
		}

		if (authNickname && nickname) {
			authNickname.textContent =
				nickname.value.trim();
		}

		if (passwordInput) {
			passwordInput.required = true;
			passwordInput.value = '';
			passwordInput.focus();
		}

	}

	if (authBack) {

		authBack.addEventListener(
			'click',
			function () {

				if (authStep) {
					authStep.hidden = true;
				}

				if (entryStep) {
					entryStep.hidden = false;
				}

				if (passwordInput) {
					passwordInput.value = '';
					passwordInput.required = false;
				}

				nicknameVerifiedForSubmit = false;

				if (nickname) {
					nickname.focus();
				}

			}
		);

	}

	function setLoadingText(type) {

		if (!loadingText) {
			return;
		}

		if (type === 'token') {
			loadingText.textContent =
				loadingText.dataset.acquiringTokenText || '';
			return;
		}

		loadingText.textContent =
			loadingText.dataset.checkingText || '';

	}

	async function acquireSsoTokens(isCurrent) {

		if (!isLogged || !ssoToken || !ssoReconnectToken) {
			return false;
		}

		try {

			const response = await fetch(
				'/api/simosnap/irc-token',
				{
					method: 'POST',
					credentials: 'same-origin',
					headers: {
						'Accept': 'application/json'
					}
				}
			);

			if (!response.ok) {
				return false;
			}

			const data = await response.json();

			if (
				!isCurrent()
				|| !data
				|| data.success !== true
				|| typeof data.token !== 'string'
				|| typeof data.reconnect_token !== 'string'
				|| data.token === ''
				|| data.reconnect_token === ''
			) {
				return false;
			}

			ssoToken.value = data.token;
			ssoReconnectToken.value =
				data.reconnect_token;

			return true;

		} catch (error) {

			return false;

		}

	}

	form.addEventListener('submit', async function (event) {

		if (!nickname) {
			return;
		}

		if (
			nicknameVerifiedForSubmit
			&& authStep
			&& !authStep.hidden
		) {
			return;
		}

		const value = nickname.value.trim();

		if (value.length < 2) {
			return;
		}

		event.preventDefault();

		const attempt = ++submission;
		const isCurrent = () => attempt === submission && form.isConnected
			&& !form.closest('dialog:not([open])');

		nicknameVerifiedForSubmit = false;

		resetNicknameStatus();

		if (isLogged) {
			setLoadingText('token');
		} else {
			setLoadingText('checking');
		}

		showLoadingNickname();

		if (isLogged) {

			const ssoAcquired =
				await acquireSsoTokens(isCurrent);

			if (!isCurrent()) return;

			if (ssoAcquired) {

				if (nickLoading) {
					nickLoading.hidden = true;
				}

				form.submit();
				return;
			}

			// SSO non disponibile:
			// continua con il normale controllo nickname
			// e il fallback SASL/password.
			ssoToken.value = '';
			ssoReconnectToken.value = '';

			setLoadingText('checking');
		}

		try {

			const response = await fetch(
				'/api/simosnap/nick/check?nickname='
					+ encodeURIComponent(value),
				{
					method: 'GET',
					headers: {
						'Accept': 'application/json'
					}
				}
			);

			if (!isCurrent()) return;

			if (!response.ok) {

				// Fail-open sui canali normali.
				form.submit();
				return;
			}

			const data = await response.json();

			if (!isCurrent()) return;

			if (nickLoading) {
				nickLoading.hidden = true;
			}

			const isRegistered =
				data
				&& (
					data.registered === true
					|| data.registered === 1
					|| data.registered === '1'
					|| data.registered === 'yes'
				);

			if (isRegistered) {

				showRegisteredNickname();

				nicknameVerifiedForSubmit = true;

				return;
			}

			if (registeredOnly) {

				resetNicknameStatus();

				if (registeredOnlyNotice) {
					registeredOnlyNotice.hidden = false;
				}

				if (nickname) {
					nickname.focus();
				}

				return;
			}

			showFreeNickname();

			form.submit();

		} catch (error) {

			if (!isCurrent()) return;

			resetNicknameStatus();

			// Fail-closed sui canali registered-only.
			if (registeredOnly) {

				if (registeredOnlyNotice) {
					registeredOnlyNotice.hidden = false;

					const message =
						registeredOnlyNotice.querySelector('span');

					if (message) {
						message.textContent =
							'Impossibile verificare il nickname. Riprova tra qualche istante.';
					}
				}

				return;
			}

			// Fail-open sui canali normali.
			form.submit();

		}

	});

	return function reset() {
		submission++;
		nicknameVerifiedForSubmit = false;
		resetNicknameStatus();
		if (entryStep) entryStep.hidden = false;
		if (authStep) authStep.hidden = true;
		if (passwordInput) passwordInput.value = '';
		if (ssoToken) ssoToken.value = '';
		if (ssoReconnectToken) ssoReconnectToken.value = '';
		if (identityMenu && !identityMenu.hidden) identityToggle?.click();
	};
}

async function fetchCard(signal) {
	const response = await fetch('/chat/entry', {
		headers: { Accept: 'text/html' },
		credentials: 'same-origin',
		redirect: 'error',
		cache: 'no-store',
		signal
	});

	if (!response.ok || !response.headers.get('Content-Type')?.startsWith('text/html')) {
		throw new Error();
	}

	const template = document.createElement('template');
	template.innerHTML = await response.text();
	const card = template.content.firstElementChild;

	if (!card?.matches('article.mv-town-form-card') || card.nextElementSibling
		|| !card.querySelector('form#landing-chat-form, .mv-town-registered-only')) {
		throw new Error();
	}
	return card;
}

function initChat() {
	const inline = document.querySelector('#entra .mv-town-entry-form > .mv-town-form-card');
	const resetInline = bindChatForm(document.getElementById('landing-chat-form'));
	const dialog = document.getElementById('mv-chat-dialog');
	if (!dialog?.showModal || !window.AbortController) return;

	const body = dialog.querySelector('[data-chat-body]');
	const close = dialog.querySelector('[data-chat-close]');
	const loading = dialog.querySelector('[data-chat-loading]');
	const error = dialog.querySelector('[data-chat-error]');
	if (!body || !close || !loading || !error) return;

	let opener, slot, request, reset;

	close.addEventListener('click', () => dialog.close());
	dialog.addEventListener('close', () => {
		request?.abort();
		reset?.();
		if (slot) slot.replaceWith(inline);
		body.replaceChildren();
		document.documentElement.classList.remove('mv-chat-open');
		opener?.focus({ preventScroll: true });
		opener = slot = request = reset = null;
	});

	async function open(event) {
		if (event.defaultPrevented || event.button || event.altKey || event.ctrlKey
			|| event.metaKey || event.shiftKey) return;

		if (opener || dialog.open) {
			event.preventDefault();
			return;
		}

		loading.hidden = !!inline;
		error.hidden = true;
		dialog.showModal();
		event.preventDefault();
		opener = event.currentTarget;
		document.documentElement.classList.add('mv-chat-open');
		dialog.scrollTop = 0;

		if (inline) {
			// Sposta il modulo già attivo, mantenendo lo spazio e i dati inseriti.
			slot = document.createElement('div');
			slot.style.height = inline.offsetHeight + 'px';
			inline.replaceWith(slot);
			body.append(inline);
			reset = resetInline;
		} else {
			const controller = new AbortController();
			request = controller;
			try {
				const card = await fetchCard(controller.signal);
				if (controller.signal.aborted || !dialog.open) return;
				body.append(card);
				reset = bindChatForm(card.querySelector('#landing-chat-form'));
			} catch {
				if (controller.signal.aborted || !dialog.open) return;
				body.replaceChildren();
				error.hidden = false;
			}
			loading.hidden = true;
		}

		const first = dialog.querySelector(
			'[data-chat-error]:not([hidden]) a, .mv-town-registered-only-login, '
			+ '[data-chat-step]:not([hidden]) :is(#nickinput:not([type=hidden]), '
			+ '[data-chat-identity-toggle], #nspwd, .mv-town-submit)'
		);
		first?.focus({ preventScroll: true });
	}

	for (const link of document.querySelectorAll('a[data-chat-entry-open]')) {
		link.addEventListener('click', open);
	}
}

document.addEventListener('DOMContentLoaded', initChat);
})();

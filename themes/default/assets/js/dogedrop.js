(function () {
	'use strict';

	const strings = window.MonoverseDogeTipI18n;
	if (!strings || window.MonoverseDogeDrop) {
		return;
	}

	const {errors} = strings;
	const field = name => document.getElementById('mv-mydoge-' + name);
	const nav = field('nav');
	const toggle = field('nav-toggle');
	const panel = field('dropdown');
	const action = field('connect-action');
	const open = field('open');
	const label = field('connection-label');
	const source = 'https://wallet.simosnap.org/wallet/connect.js';
	const state = {connected: false, connecting: false, address: '', balance: null};
	let provider = null;
	let loading = null;
	let connecting = null;
	let disconnecting = false;
	let sending = false;
	let revision = 0;
	let balanceRequest = 0;

	function isValidAddress(address) {
		return typeof address === 'string' && /^[DA9][1-9A-HJ-NP-Za-km-z]{33}$/.test(address);
	}

	function isAvailable() {
		return Boolean(provider && window.doge === provider);
	}

	function canConnect() {
		return isAvailable() || Boolean(loading) || (!window.doge && !provider);
	}

	function getState() {
		return {...state, available: isAvailable()};
	}

	function render() {
		if (!nav) {
			return;
		}

		const data = nav.dataset;
		const online = state.connected && isAvailable();
		for (const dot of [field('status-dot'), field('dropdown-dot')]) {
			dot.classList.toggle('is-online', online);
			dot.classList.toggle('is-offline', !online);
		}
		field('status-dot').setAttribute('aria-label',
			online ? data.i18nWalletConnected : data.i18nWalletNotConnected);
		label.textContent = online ? data.i18nConnected :
			(canConnect() ? data.i18nNotConnected : data.i18nUnavailable);
		field('dropdown-wallet').hidden = !online;
		field('address').textContent = online ? state.address : '';
		field('balance').textContent = online ? (state.balance ?? '—') : '—';
		const saved = field('fallback');
		if (saved) {
			saved.hidden = online && field('fallback-address').textContent.trim() === state.address;
		}
		action.textContent = online ? data.i18nDisconnect : data.i18nConnect;
		action.disabled = !canConnect() || state.connecting || disconnecting || sending;
		open.hidden = !online;
	}

	function update(address = '') {
		const changed = state.address !== address;
		if (changed || !address) {
			state.balance = null;
			balanceRequest++;
		}
		state.address = address;
		state.connected = address !== '';
		render();
		if (changed) {
			window.dispatchEvent(new Event('monoverse:dogedrop-change'));
		}
	}

	function reset() {
		revision++;
		update();
	}

	function unavailable() {
		return new Error(errors.dogeDropUnavailable);
	}

	function loadWallet() {
		if (isAvailable()) {
			return Promise.resolve(provider);
		}
		if (loading) {
			return loading;
		}
		if (window.doge || provider) {
			return Promise.reject(unavailable());
		}

		loading = new Promise((resolve, reject) => {
			const script = document.createElement('script');
			let initialized = false;
			let loaded = false;
			let finished = false;

			function finish(api) {
				if (finished) {
					return;
				}
				finished = true;
				clearTimeout(timer);
				window.removeEventListener('doge#initialized', ready);
				script.onload = script.onerror = null;
				if (!api) {
					script.remove();
					reject(unavailable());
					return;
				}
				provider = api;
				if (typeof api.on === 'function') {
					api.on('disconnect', result => {
						if (result?.disconnected === true || result === undefined) {
							reset();
						}
					});
				}
				resolve(api);
			}

			function inspect() {
				const api = window.doge;
				if (!loaded || (!initialized && !api)) {
					return;
				}
				const valid = api && (api.isDogePocket || api.isDogecoin)
					&& (!api.network || api.network === 'mainnet')
					&& ['connect', 'disconnect', 'getConnectionStatus', 'getBalance', 'open', 'requestTransaction']
						.every(method => typeof api[method] === 'function');
				finish(valid ? api : null);
			}

			function ready() {
				initialized = true;
				inspect();
			}

			const timer = setTimeout(() => finish(null), 20000);
			window.addEventListener('doge#initialized', ready);
			script.onload = () => {
				loaded = true;
				inspect();
			};
			script.onerror = () => finish(null);
			script.src = source;
			script.dataset.label = 'DogeWallet';
			script.dataset.button = 'false';
			script.dataset.chains = 'dogecoin';
			script.dataset.dogevm = 'false';
			const language = nav?.dataset.locale;
			if (language === 'it' || language === 'en') {
				script.dataset.lang = language;
			}
			script.referrerPolicy = 'origin';
			document.head.appendChild(script);
		}).finally(() => { loading = null; });
		return loading;
	}

	// connect.js can load before its cross-origin wallet frame is ready.
	async function connectionStatus(api) {
		let timer;
		try {
			const deadline = new Promise((_, reject) => {
				timer = setTimeout(() => reject(unavailable()), 20000);
			});
			const result = await Promise.race([api.getConnectionStatus(), deadline]);
			if (typeof result?.connected !== 'boolean') {
				throw unavailable();
			}
			return result;
		} finally {
			clearTimeout(timer);
		}
	}

	async function readAddress(result) {
		const address = result?.address || (await provider.getAddress())?.address;
		if (!isValidAddress(address)) {
			throw new Error(errors.addressUnavailable);
		}
		return address;
	}

	async function refresh() {
		if (!isAvailable()) {
			if (state.connected) {
				reset();
			}
			return getState();
		}
		if (state.connecting || disconnecting || sending) {
			return getState();
		}

		const current = ++revision;
		try {
			const result = await connectionStatus(provider);
			const address = result?.connected === true ? await readAddress(result) : '';
			if (current === revision) {
				update(isAvailable() ? address : '');
			}
		} catch {
			if (current === revision) {
				reset();
			}
		}
		return getState();
	}

	function connect() {
		if (connecting) {
			return connecting;
		}
		if (disconnecting || sending) {
			return Promise.reject(unavailable());
		}

		state.connecting = true;
		render();
		const current = ++revision;
		connecting = (async () => {
			const api = await loadWallet();
			if (!isAvailable() || current !== revision) {
				throw unavailable();
			}
			const prior = await connectionStatus(api);
			if (!isAvailable() || current !== revision) {
				throw unavailable();
			}
			const result = prior.connected ? prior : await api.connect();
			if ((!prior.connected && result?.approved !== true) || result?.connected === false) {
				throw new Error(errors.connectionNotAuthorized);
			}
			const address = await readAddress(result);
			if (!isAvailable() || current !== revision) {
				throw unavailable();
			}
			update(address);
			return getState();
		})().catch(error => {
			if (current === revision) {
				reset();
			}
			throw error;
		}).finally(() => {
			connecting = null;
			state.connecting = false;
			render();
			window.dispatchEvent(new Event('monoverse:dogedrop-change'));
		}).then(getState);
		return connecting;
	}

	async function disconnect() {
		if (state.connecting || disconnecting || sending || !isAvailable()) {
			throw unavailable();
		}

		disconnecting = true;
		revision++;
		render();
		try {
			const reply = await provider.disconnect();
			if (reply?.disconnected !== true || reply?.connected === true) {
				throw unavailable();
			}
			reset();
			return getState();
		} finally {
			disconnecting = false;
			render();
		}
	}

	function formatBalance(result) {
		const value = result?.balanceKoinu ?? result?.balance ?? result;
		if (typeof value === 'number' && !Number.isSafeInteger(value)) {
			return null;
		}
		if (!/^\d+$/.test(String(value))) {
			return null;
		}

		const digits = String(value).padStart(9, '0');
		const fraction = digits.slice(-8).replace(/0+$/, '');
		const locale = nav?.dataset.locale || 'en';
		const whole = BigInt(digits.slice(0, -8)).toLocaleString(locale);
		const separator = new Intl.NumberFormat(locale).formatToParts(1.1)
			.find(part => part.type === 'decimal').value;
		return fraction ? whole + separator + fraction : whole;
	}

	async function getBalance() {
		if (!state.connected || !isAvailable()) {
			return null;
		}
		const request = ++balanceRequest;
		let balance = null;
		try {
			balance = formatBalance(await provider.getBalance());
		} catch {
			balance = null;
		}
		if (request === balanceRequest && state.connected && isAvailable()) {
			state.balance = balance;
			render();
			return balance;
		}
		return null;
	}

	async function syncNavStatus() {
		const account = await refresh();
		if (account.connected) {
			await getBalance();
		}
		render();
	}

	async function sendTip(address, amount) {
		if (!isAvailable() || !state.connected || sending || disconnecting || state.connecting) {
			throw unavailable();
		}
		if (!isValidAddress(address)) {
			throw new Error(errors.addressUnavailable);
		}
		if (typeof amount !== 'string' || !/^\d+(?:\.\d{1,8})?$/.test(amount) || !/[1-9]/.test(amount)) {
			throw new Error(errors.invalidAmount);
		}

		const sender = state.address;
		const current = ++revision;
		sending = true;
		render();
		try {
			const status = await connectionStatus(provider);
			if (status?.connected !== true || await readAddress(status) !== sender ||
				current !== revision || !isAvailable() || (provider.network && provider.network !== 'mainnet')) {
				reset();
				throw unavailable();
			}
			const result = await provider.requestTransaction({
				recipientAddress: address,
				dogeAmount: amount,
				fee: 'slow'
			});
			const txId = result?.txId ?? result?.txid;
			if (result?.approved === false || result?.success === false ||
				(result?.txId && result?.txid && result.txId !== result.txid) ||
				typeof txId !== 'string' || !/^[0-9a-f]{64}$/i.test(txId)) {
				throw new Error(errors.missingTxId);
			}
			return {txId};
		} finally {
			sending = false;
			render();
		}
	}

	function renderQr(target, address) {
		if (!target || !isValidAddress(address) || typeof window.QRCode !== 'function') {
			return;
		}
		target.replaceChildren();
		new window.QRCode(target, {
			text: 'dogecoin:' + address,
			width: 180,
			height: 180,
			correctLevel: window.QRCode.CorrectLevel.M
		});
	}

	function initNav() {
		if (!nav) {
			return;
		}

		function hide() {
			panel.hidden = true;
			toggle.setAttribute('aria-expanded', 'false');
		}

		toggle.addEventListener('click', () => {
			if (!panel.hidden) {
				hide();
				return;
			}
			panel.hidden = false;
			toggle.setAttribute('aria-expanded', 'true');
			if (isAvailable()) {
				syncNavStatus();
			}
		});
		document.addEventListener('click', event => {
			if (!panel.hidden && !nav.contains(event.target)) {
				hide();
			}
		});
		document.addEventListener('keydown', event => {
			if (event.key === 'Escape' && !panel.hidden) {
				hide();
				toggle.focus();
			}
		});
		action.addEventListener('click', async () => {
			if (action.disabled) {
				return;
			}
			const closing = state.connected;
			try {
				if (closing) {
					await disconnect();
				} else {
					await connect();
					await getBalance();
				}
			} catch {
				label.textContent = closing ? errors.disconnectFailed :
					(isAvailable() ? errors.connectionNotAuthorized : errors.dogeDropUnavailable);
			}
		});
		open.addEventListener('click', async () => {
			if (!isAvailable() || !state.connected) {
				return;
			}
			try {
				await provider.open();
			} catch {
				label.textContent = errors.dogeDropUnavailable;
			}
		});
		const copy = field('copy-address');
		copy?.addEventListener('click', async () => {
			const address = field('fallback-address');
			try {
				await navigator.clipboard.writeText(address.textContent.trim());
				copy.textContent = nav.dataset.i18nCopied;
				setTimeout(() => { copy.textContent = nav.dataset.i18nCopy; }, 1500);
			} catch {
				window.getSelection()?.selectAllChildren(address);
			}
		});
		render();
	}

	window.MonoverseDogeDrop = {
		canConnect, isAvailable, getState, connect, disconnect,
		getBalance, refresh, sendTip, syncNavStatus, renderQr, isValidAddress
	};
	initNav();
})();

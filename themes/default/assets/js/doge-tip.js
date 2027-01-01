(function () {
	'use strict';

	const field = name => document.getElementById('mv-doge-tip-' + name);
	const modal = field('modal');
	const wallet = window.MonoverseDogeDrop;
	const labels = window.MonoverseDogeTipI18n;

	if (!modal || !wallet || !labels) {
		return;
	}

	const {errors, status} = labels;
	const amount = field('amount');
	const amountGroup = amount.closest('.mv-form-group');
	const fallback = field('fallback');
	const fallbackAddress = field('fallback-address');
	const qr = field('qr');
	const copy = field('copy');
	const connect = field('connect');
	const send = field('send');
	const profileGroup = field('share-profile');
	const pongGroup = field('share-pong');
	const share = field('share');
	const pong = field('pong');
	const messageGroup = field('pong-message-wrap');
	const message = field('pong-message');
	const notice = field('status');
	const closeAction = modal.querySelector('.mv-doge-tip-footer-close');
	let current = null;
	let copyTimer;

	function close() {
		if (modal.hidden) {
			return;
		}

		modal.hidden = true;
		document.body.classList.remove('mv-modal-open');
		const trigger = current.trigger;
		if (current.stage !== 'sending') {
			current = null;
		}
		trigger.focus();
	}

	function clearOptions() {
		amount.value = '';
		share.checked = false;
		pong.checked = false;
		messageGroup.hidden = true;
		message.value = '';
	}

	function lock(locked) {
		for (const control of [amount, send, share, pong, message]) {
			control.disabled = locked;
		}
	}

	function showOptions(tip, state) {
		const connected = state.connected === true && wallet.isAvailable();
		tip.stage = connected ? 'ready' : 'manual';
		tip.sender = connected ? state.address : '';
		clearOptions();
		lock(!connected);
		send.hidden = !connected;
		amountGroup.hidden = !connected;
		profileGroup.hidden = !connected || tip.ping;
		pongGroup.hidden = !connected || !tip.ping || !tip.uuid;
		connect.hidden = connected || !wallet.canConnect();
		connect.disabled = false;
		fallback.hidden = connected;
		if (!connected) {
			qr.replaceChildren();
			wallet.renderQr(qr, tip.address);
		}
	}

	async function open(button) {
		if (!modal.hidden) {
			return;
		}

		modal.hidden = false;
		document.body.classList.add('mv-modal-open');
		closeAction.focus();
		if (current) {
			current.trigger = button;
			return;
		}

		const data = button.dataset;
		const tip = {
			trigger: button,
			username: (data.dogeUsername || '').trim(),
			address: (data.dogeAddress || '').trim(),
			ping: data.dogeContext === 'ping',
			uuid: (data.dogePostUuid || '').trim(),
			stage: 'opening'
		};
		current = tip;
		clearOptions();
		lock(true);
		clearTimeout(copyTimer);
		copy.textContent = labels.copy;
		notice.textContent = '';
		closeAction.textContent = labels.cancel;
		field('recipient').textContent = tip.username;
		fallbackAddress.textContent = '';
		qr.replaceChildren();
		for (const section of [connect, send, amountGroup, profileGroup, pongGroup, fallback]) {
			section.hidden = true;
		}

		if (!tip.username || !wallet.isValidAddress(tip.address)) {
			tip.stage = 'invalid';
			notice.textContent = errors.addressUnavailable;
			closeAction.textContent = labels.close;
			return;
		}

		fallbackAddress.textContent = tip.address;
		const state = wallet.isAvailable()
			? await wallet.refresh().catch(() => ({connected: false}))
			: {connected: false};
		if (current !== tip) {
			return;
		}

		showOptions(tip, state);
		if (document.activeElement === closeAction) {
			(tip.stage === 'ready' ? amount : connect.hidden ? copy : connect).focus();
		}
	}

	connect.addEventListener('click', async () => {
		const tip = current;
		if (tip?.stage !== 'manual' || connect.hidden) {
			return;
		}

		tip.stage = 'connecting';
		connect.disabled = true;
		notice.textContent = '';
		try {
			const state = await wallet.connect();
			if (current !== tip) {
				return;
			}
			if (!state.connected) {
				throw new Error(errors.connectionNotAuthorized);
			}
			showOptions(tip, state);
			amount.focus();
			await wallet.syncNavStatus().catch(() => {});
		} catch {
			if (current === tip && tip.stage === 'connecting') {
				tip.stage = 'manual';
				connect.disabled = false;
				notice.textContent = errors.connectionNotAuthorized;
			}
		}
	});

	window.addEventListener('monoverse:dogedrop-change', () => {
		const tip = current;
		if (tip?.stage !== 'ready' && tip?.stage !== 'manual') {
			return;
		}

		const state = wallet.getState();
		if (tip.stage === 'ready' && state.connected && tip.sender === state.address) {
			return;
		}

		notice.textContent = '';
		showOptions(tip, state);
	});

	async function post(url, params) {
		const response = await fetch(url, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {'X-Requested-With': 'XMLHttpRequest'},
			body: new URLSearchParams(params)
		});
		if (!response.ok || !(await response.json()).ok) {
			throw new Error();
		}
	}

	async function publish(tip, url, params, success, failure) {
		let text = success;
		try {
			await post(url, params);
		} catch {
			text = failure;
		}
		if (text && current === tip) {
			notice.append(' · ' + text);
		}
	}

	send.addEventListener('click', async () => {
		const tip = current;
		if (tip?.stage !== 'ready' || send.disabled || modal.hidden) {
			return;
		}

		const value = amount.value.trim().replace(',', '.');
		if (!/^\d+(?:\.\d{1,8})?$/.test(value) || !/[1-9]/.test(value)) {
			notice.textContent = errors.invalidAmount;
			amount.focus();
			return;
		}

		const state = wallet.getState();
		if (!wallet.isAvailable() || !state.connected || tip.sender !== state.address) {
			showOptions(tip, state);
			if (tip.stage === 'manual') {
				notice.textContent = errors.dogeDropUnavailable;
			}
			return;
		}

		const params = {username: tip.username, amount: value};
		const sharePing = !tip.ping && share.checked;
		const sharePong = tip.ping && tip.uuid && pong.checked;
		const comment = message.value.trim();
		tip.stage = 'sending';
		lock(true);
		closeAction.focus();
		closeAction.textContent = labels.close;
		notice.textContent = status.confirmTransaction;

		let txId;
		try {
			const result = await wallet.sendTip(tip.address, value);
			txId = result?.txId;
			if (typeof txId !== 'string' || !/^[0-9a-f]{64}$/i.test(txId)) {
				throw new Error(errors.missingTxId);
			}
		} catch {
			tip.stage = 'unconfirmed';
			send.hidden = true;
			notice.textContent = errors.checkWallet;
			return;
		}

		tip.stage = 'sent';
		send.hidden = true;
		const link = document.createElement('a');
		link.href = 'https://dogechain.info/tx/' + txId;
		link.target = '_blank';
		link.rel = 'noopener noreferrer';
		link.textContent = status.viewTransaction;
		notice.replaceChildren(status.sent + ' ', link);

		publish(tip, '/doge-tip/notify', {...params, tx_id: txId}, '', errors.notificationFailed);
		if (sharePing) {
			publish(tip, '/ping/doge-tip', params, status.pingShared, status.pingFailed);
		}
		if (sharePong) {
			publish(tip, '/ping/' + encodeURIComponent(tip.uuid) + '/doge-tip-comment',
				{...params, message: comment}, status.pongShared, status.pongFailed);
		}

		await wallet.syncNavStatus().catch(() => {});
	});

	copy.addEventListener('click', async () => {
		const tip = current;
		if (tip?.stage !== 'manual') {
			return;
		}
		try {
			await navigator.clipboard.writeText(tip.address);
			if (current !== tip) {
				return;
			}

			copy.textContent = labels.copied;
			clearTimeout(copyTimer);
			copyTimer = setTimeout(() => { copy.textContent = labels.copy; }, 1500);
		} catch {
			if (current === tip) {
				window.getSelection()?.selectAllChildren(fallbackAddress);
			}
		}
	});

	pong.addEventListener('change', () => {
		messageGroup.hidden = !pong.checked;
		if (pong.checked) {
			message.focus();
		}
	});

	document.addEventListener('click', event => {
		const button = event.target.closest('button.js-doge-tip');
		if (button) {
			open(button);
		}
	});

	modal.querySelectorAll('.mv-doge-tip-close, .mv-modal-backdrop').forEach(button => {
		button.addEventListener('click', close);
	});

	document.addEventListener('keydown', event => {
		if (event.key === 'Escape' && !modal.hidden && modal.contains(document.activeElement)) {
			close();
		}
	});
})();

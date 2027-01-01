(() => {
    'use strict';

    const selector = '.mv-user-presence[data-presence-batch]';
    const requests = new Map();
    const seen = new WeakSet();

    async function load(batch) {
        const response = await fetch('/ping/presence', {
            method: 'POST',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { Accept: 'application/json' },
            body: new URLSearchParams({ batch })
        });

        return response.ok ? response.json() : null;
    }

    function update(badge) {
        if (seen.has(badge)) return;
        seen.add(badge);

        const batch = badge.dataset.presenceBatch;
        const index = Number(badge.dataset.presenceIndex);
        if (!/^[a-f0-9]{24}$/.test(batch) || !Number.isInteger(index) || index < 0) return;

        if (!requests.has(batch)) {
            const result = load(batch).catch(() => null);
            requests.set(batch, result);
            if (requests.size > 8) requests.delete(requests.keys().next().value);
        }

        requests.get(batch).then(data => {
            const status = data?.states?.[index];
            if (!['online', 'away', 'offline'].includes(status)) return;

            const label = data.labels?.[status];
            if (typeof label !== 'string' || !label) return;

            badge.classList.add('is-' + status);
            badge.title = label;
            badge.setAttribute('aria-label', label);
            badge.removeAttribute('aria-hidden');
            badge.removeAttribute('data-presence-batch');
            badge.removeAttribute('data-presence-index');
            badge.style.visibility = '';
        });
    }

    function scan(root) {
        if (root.matches?.(selector)) update(root);
        root.querySelectorAll(selector).forEach(update);
    }

    scan(document);
    const observer = new MutationObserver(records => {
        for (const record of records) {
            for (const node of record.addedNodes) {
                if (node.nodeType === 1) scan(node);
            }
        }
    });
    observer.observe(document.body, { childList: true, subtree: true });
})();

(() => {
    'use strict';

    const widget = 'div.mv-most-active-users-widget';
    const groups = new Map();

    async function load(batch) {
        const used = new Set();

        while (used.size < 50) {
            if (typeof batch !== 'string' || !/^[a-f0-9]{24}$/.test(batch) || used.has(batch)) break;
            used.add(batch);

            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 25000);

            try {
                const response = await fetch('/ping/activity', {
                    method: 'POST',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    signal: controller.signal,
                    headers: { Accept: 'application/json' },
                    body: new URLSearchParams({ batch })
                });

                if (response.status === 200) return (await response.json()).widgets;
                if (response.status !== 202) break;
                batch = (await response.json()).next;
            } finally {
                clearTimeout(timeout);
            }
        }

        return null;
    }

    function parse(html) {
        if (typeof html !== 'string') return null;

        const template = document.createElement('template');
        template.innerHTML = html.trim();
        const node = template.content.firstElementChild;

        if (template.content.childNodes.length !== 1 || !node?.matches(widget)) return null;
        if (node.querySelector('script, iframe, object, embed, [data-activity-batch]')) return null;
        if (!node.querySelector('.mv-most-active-users-list, .mv-most-active-users-empty')) return null;
        return node;
    }

    async function refresh(batch, items) {
        const html = await load(batch);
        if (!Array.isArray(html)) throw new Error();

        const widgets = items.map(item => parse(html[item.dataset.activityIndex]));
        if (widgets.includes(null)) throw new Error();

        items.forEach((item, index) => {
            item.closest(widget)?.replaceWith(widgets[index]);
        });
    }

    document.querySelectorAll(widget + ' [data-activity-batch]').forEach(item => {
        item.hidden = false;
        const batch = item.dataset.activityBatch;
        if (!groups.has(batch)) groups.set(batch, []);
        groups.get(batch).push(item);
    });

    groups.forEach((items, batch) => {
        refresh(batch, items).catch(() => {
            items.forEach(item => {
                item.textContent = item.dataset.activityError;
            });
        });
    });
})();

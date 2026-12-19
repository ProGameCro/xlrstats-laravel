// Player search: Ctrl+K or "/" focuses it, results appear while typing.
const search = document.querySelector('[data-search]');
if (search) {
    const input = search.querySelector('input');
    const list = search.querySelector('[data-results]');
    let timer = null;
    let controller = null;
    let active = -1;

    const close = () => {
        list.hidden = true;
        active = -1;
    };
    const items = () => [...list.querySelectorAll('a')];
    const highlight = (i) => {
        const all = items();
        all.forEach((a, n) => a.classList.toggle('bg-white/5', n === i));
        active = i;
    };

    input.addEventListener('input', () => {
        clearTimeout(timer);
        const q = input.value.trim();
        if (q.length < 2) {
            close();
            return;
        }
        timer = setTimeout(async () => {
            controller?.abort();
            controller = new AbortController();
            try {
                const res = await fetch(`${search.action}?q=${encodeURIComponent(q)}`, {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });
                const players = await res.json();
                list.replaceChildren(
                    ...players.map((p) => {
                        const a = document.createElement('a');
                        a.href = p.url;
                        a.className = 'flex items-center justify-between gap-3 px-3 py-2 text-sm hover:bg-white/5';
                        const name = document.createElement('span');
                        name.className = 'truncate text-head';
                        name.textContent = p.name;
                        const skill = document.createElement('span');
                        skill.className = 'tabular-nums text-muted';
                        skill.textContent = p.skill;
                        a.append(name, skill);
                        return a;
                    }),
                );
                if (!players.length) {
                    const empty = document.createElement('div');
                    empty.className = 'px-3 py-2 text-sm text-muted';
                    empty.textContent = search.dataset.empty || 'No players found';
                    list.append(empty);
                }
                list.hidden = false;
                active = -1;
            } catch (e) {
                if (e.name !== 'AbortError') close();
            }
        }, 180);
    });

    input.addEventListener('keydown', (e) => {
        const all = items();
        if (e.key === 'ArrowDown' && all.length) {
            e.preventDefault();
            highlight((active + 1) % all.length);
        } else if (e.key === 'ArrowUp' && all.length) {
            e.preventDefault();
            highlight((active - 1 + all.length) % all.length);
        } else if (e.key === 'Enter' && active >= 0) {
            e.preventDefault();
            all[active].click();
        } else if (e.key === 'Escape') {
            close();
            input.blur();
        }
    });

    document.addEventListener('click', (e) => {
        if (!search.contains(e.target)) close();
    });

    document.addEventListener('keydown', (e) => {
        const tag = (e.target.tagName || '').toLowerCase();
        if (((e.ctrlKey || e.metaKey) && e.key === 'k') || (e.key === '/' && tag !== 'input' && tag !== 'textarea')) {
            e.preventDefault();
            input.focus();
            input.select();
        }
    });
}

// "Connect": copies "/connect ip:port"; when the game has a link scheme the link also opens the game.
document.querySelectorAll('[data-connect]').forEach((btn) => {
    btn.addEventListener('click', async (e) => {
        const direct = btn.getAttribute('href') && btn.getAttribute('href') !== '#';
        if (!direct) e.preventDefault();
        const label = btn.querySelector('[data-label]') || btn;
        const old = label.textContent;
        try {
            await navigator.clipboard.writeText(btn.dataset.connect);
            label.textContent = direct ? 'Joining…' : 'Copied!';
        } catch {
            if (!direct) window.prompt('Copy:', btn.dataset.connect);
        }
        setTimeout(() => (label.textContent = old), 2500);
    });
});

// Server switch and other simple menus: <details data-menu> closes on outside click.
document.addEventListener('click', (e) => {
    document.querySelectorAll('details[data-menu][open]').forEach((d) => {
        if (!d.contains(e.target)) d.removeAttribute('open');
    });
});

// Tabs: [data-tabs] with buttons [data-tab="x"] and panels [data-panel="x"]
document.querySelectorAll('[data-tabs]').forEach((tabs) => {
    const buttons = tabs.querySelectorAll('[data-tab]');
    const show = (name) => {
        buttons.forEach((b) => b.classList.toggle('on', b.dataset.tab === name));
        tabs.querySelectorAll('[data-panel]').forEach((p) => (p.hidden = p.dataset.panel !== name));
    };
    buttons.forEach((b) => b.addEventListener('click', () => show(b.dataset.tab)));
});

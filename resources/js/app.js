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

// Hit zones: fill in when visible, then hits land on the body (more often where the player hits / is hit most).
{
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const ns = 'http://www.w3.org/2000/svg';
    const watch = (el, on, off) => {
        if (!('IntersectionObserver' in window)) {
            on();
            return;
        }
        new IntersectionObserver(([e]) => (e.isIntersecting ? on() : off && off()), { threshold: 0.35 }).observe(el);
    };

    document.querySelectorAll('[data-hz-list]').forEach((list) => {
        if (reduce) return;
        list.classList.add('hz-wait');
        watch(list, () => {
            list.classList.remove('hz-wait');
            list.classList.add('hz-play');
        });
    });

    document.querySelectorAll('svg[data-hz]').forEach((svg) => {
        const zones = [...svg.querySelectorAll('.hz')].filter((z) => Number(z.dataset.w) > 0);
        const total = zones.reduce((s, z) => s + Number(z.dataset.w), 0);
        if (reduce || !total) return;
        const color = svg.dataset.color;
        let timer = null;

        const shoot = () => {
            let r = Math.random() * total;
            const zone = zones.find((z) => (r -= Number(z.dataset.w)) <= 0) || zones[0];
            const b = zone.getBBox();
            const x = b.x + b.width * (0.25 + Math.random() * 0.5);
            const y = b.y + b.height * (0.25 + Math.random() * 0.5);
            for (const kind of ['ring', 'dot']) {
                const c = document.createElementNS(ns, 'circle');
                c.setAttribute('cx', x.toFixed(1));
                c.setAttribute('cy', y.toFixed(1));
                c.setAttribute('r', kind === 'ring' ? '3' : '1.6');
                c.setAttribute('class', 'hz-hit ' + kind);
                c.style[kind === 'ring' ? 'stroke' : 'fill'] = kind === 'ring' ? color : '#fff';
                svg.appendChild(c);
                setTimeout(() => c.remove(), 800);
            }
            timer = setTimeout(shoot, 380 + Math.random() * 620);
        };

        svg.classList.add('hz-wait');
        watch(
            svg,
            () => {
                svg.classList.remove('hz-wait');
                svg.classList.add('hz-play');
                if (!timer) timer = setTimeout(shoot, 1100);
            },
            () => {
                clearTimeout(timer);
                timer = null;
            },
        );
    });
}

// Header image slider on the home page: changes every 6 seconds, arrows, dots and swipe.
document.querySelectorAll('[data-slider]').forEach((slider) => {
    const slides = [...slider.querySelectorAll('[data-slide]')];
    const dots = [...slider.querySelectorAll('[data-dot]')];
    if (slides.length < 2) return;
    let current = 0;
    let timer = null;
    const show = (n) => {
        current = (n + slides.length) % slides.length;
        slides.forEach((s, i) => {
            s.classList.toggle('opacity-100', i === current);
            s.classList.toggle('opacity-0', i !== current);
        });
        dots.forEach((d, i) => {
            d.classList.toggle('w-6', i === current);
            d.classList.toggle('w-1.5', i !== current);
            d.classList.toggle('opacity-50', i !== current);
        });
    };
    const restart = () => {
        clearInterval(timer);
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) timer = setInterval(() => show(current + 1), 6000);
    };
    slider.querySelector('[data-prev]')?.addEventListener('click', () => { show(current - 1); restart(); });
    slider.querySelector('[data-next]')?.addEventListener('click', () => { show(current + 1); restart(); });
    dots.forEach((d, i) => d.addEventListener('click', () => { show(i); restart(); }));
    let x0 = null;
    slider.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
    slider.addEventListener('touchend', (e) => {
        if (x0 === null) return;
        const dx = e.changedTouches[0].clientX - x0;
        if (Math.abs(dx) > 40) { show(current + (dx < 0 ? 1 : -1)); restart(); }
        x0 = null;
    });
    restart();
});

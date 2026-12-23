/* ConnectSphere — Phase 1 interactions (vanilla JS, no backend) */

const baseUrl = document.querySelector('meta[name="base-url"]')?.content ?? '';
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const esc = (s) => s.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const body = document.body;
const me = { name: body.dataset.meName, avatar: body.dataset.meAvatar };

/* ---------- Toasts ---------- */
function toast(message) {
    const wrap = $('#toasts');
    if (!wrap) return;
    const el = document.createElement('div');
    el.className = 'toast-in pointer-events-auto rounded-full border border-line bg-elevated px-5 py-3 text-sm font-medium text-ink shadow-2xl';
    el.textContent = message;
    wrap.appendChild(el);
    setTimeout(() => { el.style.opacity = '0'; el.style.transition = 'opacity .3s'; setTimeout(() => el.remove(), 300); }, 2600);
}

/* ---------- Theme ---------- */
function setTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    try { localStorage.setItem('cs-theme', theme); } catch (e) { /* storage unavailable */ }
    $$('[data-theme-btn]').forEach((b) => b.dataset.active = String(b.dataset.themeBtn === theme));
}
setTheme(document.documentElement.getAttribute('data-theme') || 'dark');

/* ---------- Generic click delegation ---------- */
document.addEventListener('click', (e) => {
    const t = e.target;

    // Theme
    const themeBtn = t.closest('[data-theme-btn]');
    if (themeBtn) return setTheme(themeBtn.dataset.themeBtn);
    if (t.closest('[data-theme-toggle]')) return setTheme(document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark');

    // Dropdowns
    const trigger = t.closest('[data-dropdown-trigger]');
    $$('[data-dropdown]').forEach((dd) => {
        const menu = $('[data-dropdown-menu]', dd);
        if (trigger && dd.contains(trigger)) menu.classList.toggle('hidden');
        else if (!dd.contains(t) || t.closest('[data-dropdown-menu] a, [data-dropdown-menu] button')) menu.classList.add('hidden');
    });

    // Drawer
    if (t.closest('[data-drawer-open]')) $('#drawer')?.classList.remove('hidden');
    if (t.closest('[data-drawer-close]')) $('#drawer')?.classList.add('hidden');

    // Toast shortcut
    const toastEl = t.closest('[data-toast]');
    if (toastEl) toast(toastEl.dataset.toast);

    // Modals
    const mo = t.closest('[data-modal-open]');
    if (mo) { const m = document.getElementById(mo.dataset.modalOpen); m?.classList.remove('hidden'); m?.classList.add('flex'); }
    if (t.closest('[data-modal-close]')) { const m = t.closest('[role="dialog"]'); m?.classList.add('hidden'); m?.classList.remove('flex'); }

    // Tabs
    const tab = t.closest('[data-tab]');
    if (tab) activateTab(tab.closest('[data-tabs]')?.dataset.tabs, tab.dataset.tab);
    const tabLink = t.closest('[data-tab-link]');
    if (tabLink) { const [g, n] = tabLink.dataset.tabLink.split(':'); activateTab(g, n); window.scrollTo({ top: 0, behavior: 'smooth' }); }

    // Filters
    const f = t.closest('[data-filter]');
    if (f) {
        const group = f.closest('[data-filter-group]');
        $$('[data-filter]', group).forEach((b) => b.dataset.active = String(b === f));
        applyFilter(group.dataset.filterGroup);
    }

    // Group join toggle (groups arrive in Phase 3B; still simulated)
    const join = t.closest('[data-join]');
    if (join) {
        const on = join.dataset.on !== 'true'; join.dataset.on = String(on); join.textContent = on ? 'Joined' : 'Join group';
        const counter = $('[data-member-count]');
        if (counter && join.hasAttribute('data-member-target')) counter.textContent = (Number(counter.dataset.base) + (on ? 1 : 0)).toLocaleString('en-US');
        toast(on ? 'Welcome to the group!' : 'You left the group');
    }

    // Notifications
    const note = t.closest('[data-note]');
    if (note && note.dataset.unread === 'true' && !t.closest('a, button')) { note.dataset.unread = 'false'; updateUnread(); }

    // Stories
    const story = t.closest('[data-story]');
    if (story) openStory(Number(story.dataset.index));
    if (t.closest('[data-story-close]')) closeStory();
    if (t.closest('[data-story-step]')) stepStory(1);
    if (t.closest('[data-story-prev]')) stepStory(-1);
    if (t.closest('[data-story-next]')) $('[data-story-strip]')?.scrollBy({ left: 360, behavior: 'smooth' });

    // Posts
    const post = t.closest('[data-post]');
    if (post) postClick(post, t);
});

document.addEventListener('keydown', (ev) => {
    if (ev.key === 'Escape') {
        $$('[data-dropdown-menu]').forEach((m) => m.classList.add('hidden'));
        $('#drawer')?.classList.add('hidden');
        $$('[role="dialog"][id]').forEach((m) => { if (m.id !== 'drawer') { m.classList.add('hidden'); m.classList.remove('flex'); } });
        closeStory();
        $('[data-search-panel]')?.classList.add('hidden');
    }
    if (ev.key === '/' && !/input|textarea|select/i.test(document.activeElement.tagName)) { ev.preventDefault(); $('[data-search]')?.focus(); }
});

/* ---------- Tabs & filters ---------- */
function activateTab(group, name) {
    if (!group) return;
    $$(`[data-tabs="${group}"] [data-tab]`).forEach((b) => b.dataset.active = String(b.dataset.tab === name));
    $$(`[data-tab-panel][data-group="${group}"]`).forEach((p) => p.classList.toggle('hidden', p.dataset.panel !== name));
}

function applyFilter(group) {
    const active = $(`[data-filter-group="${group}"] [data-filter][data-active="true"]`);
    const cat = active ? active.dataset.filter : 'all';
    const inputs = $$('[data-live-filter]').filter((i) => i.dataset.liveFilter.split(',').includes(group));
    const q = (inputs[0]?.value || '').trim().toLowerCase();
    let shown = 0;
    $$(`[data-filter-item="${group}"]`).forEach((el) => {
        const catOk = cat === 'all' || (cat === 'unread' ? el.dataset.unread === 'true' : el.dataset.category === cat);
        const text = (el.dataset.text || el.textContent).toLowerCase();
        const ok = catOk && (!q || text.includes(q));
        el.classList.toggle('hidden', !ok);
        if (ok) shown++;
    });
    $(`[data-filter-empty="${group}"]`)?.classList.toggle('hidden', shown > 0);
}
$$('[data-live-filter]').forEach((input) => {
    const groups = input.dataset.liveFilter.split(',');
    input.addEventListener('input', () => groups.forEach(applyFilter));
    if (input.value) groups.forEach(applyFilter);
});
$$('[data-filter-group]').forEach((g) => applyFilter(g.dataset.filterGroup));

/* ---------- Notifications ---------- */
function updateUnread() {
    const n = $$('[data-note][data-unread="true"]').length;
    $$('[data-unread-total]').forEach((el) => el.textContent = n);
    const badge = $('[data-badge="notifications"]');
    if (badge) { badge.textContent = n; badge.classList.toggle('hidden', n === 0); }
    applyFilter('notes');
}

/* ---------- Top-bar search: live user suggestions from the database ---------- */
const searchInput = $('[data-search]');
if (searchInput) {
    const panel = $('[data-search-panel]');
    const results = $('[data-search-results]');
    const hint = $('[data-search-hint]');
    const all = $('[data-search-all]');
    const url = body.dataset.searchUrl;
    let timer; let seq = 0;
    const render = (users, q) => {
        results.innerHTML = users.map((u) => `<a href="${esc(u.url)}" class="flex items-center gap-3 rounded-xl px-3 py-2 hover:bg-card"><img src="${esc(u.avatar)}" alt="" class="h-9 w-9 rounded-full object-cover"><span class="min-w-0"><span class="block truncate text-sm font-medium text-ink">${esc(u.name)}</span><span class="block truncate text-xs text-mute">${esc(u.job || '@' + u.username)}</span></span></a>`).join('');
        hint.classList.toggle('hidden', users.length > 0 || !q);
        hint.textContent = q ? 'No people found.' : 'Type a name or username to find people.';
        all.classList.toggle('hidden', !q); all.classList.toggle('flex', !!q);
        $('span', all).textContent = q ? `Search posts and people for “${q}”` : '';
        all.href = `/explore?q=${encodeURIComponent(q)}`;
    };
    const run = async () => {
        const q = searchInput.value.trim(); const mine = ++seq;
        if (!q) return render([], '');
        try {
            const res = await fetch(`${url}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
            if (!res.ok) throw new Error(res.status);
            const users = await res.json();
            if (mine === seq) render(users, q);
        } catch (e) { if (mine === seq) { results.innerHTML = ''; hint.classList.remove('hidden'); hint.textContent = 'Search is unavailable right now.'; } }
    };
    searchInput.addEventListener('focus', () => { panel.classList.remove('hidden'); });
    searchInput.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(run, 200); });
    document.addEventListener('click', (e) => { if (!e.target.closest('[data-search-wrap]')) panel.classList.add('hidden'); });
}

/* ---------- Posts: reactions, comments, bookmark, share ---------- */
const REACTIONS = {
    like: { label: 'Like', cls: 'text-accent' },
    love: { label: 'Love', cls: 'text-error' },
    insightful: { label: 'Insightful', cls: 'text-warning' },
    celebrate: { label: 'Celebrate', cls: 'text-success' },
};
const emojiFor = { like: '👍', love: '❤️', insightful: '💡', celebrate: '🎉' };
const reactionColors = Object.values(REACTIONS).map((r) => r.cls);

function setReaction(post, key) {
    const btn = $('[data-like-btn]', post);
    const label = $('[data-like-label]', post);
    const count = $('[data-reaction-count]', post);
    btn.classList.remove(...reactionColors, 'text-soft');
    if (key) {
        btn.dataset.current = key;
        label.textContent = REACTIONS[key].label;
        btn.classList.add(REACTIONS[key].cls);
        btn.classList.add('pop');
        setTimeout(() => btn.classList.remove('pop'), 300);
    } else {
        delete btn.dataset.current;
        label.textContent = 'Like';
        btn.classList.add('text-soft');
    }
    count.textContent = (Number(count.dataset.base) + (key ? 1 : 0)).toLocaleString('en-US');
    $('[data-picker]', post)?.removeAttribute('data-open');
}

async function react_(post, key) {
    const previous = $('[data-like-btn]', post).dataset.current || null;
    setReaction(post, key);
    const id = post.dataset.postId;
    if (!/^\d+$/.test(id)) return; // demo cards have no database row
    try {
        const res = await fetch(`${baseUrl}/posts/${id}/reaction`, {
            method: key ? 'PUT' : 'DELETE',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content },
            body: key ? JSON.stringify({ type: key }) : null,
        });
        if (!res.ok) throw new Error(res.status);
        $('[data-reaction-count]', post).textContent = (await res.json()).count.toLocaleString('en-US');
    } catch {
        setReaction(post, previous);
        toast('Could not save your reaction');
    }
}
document.querySelectorAll('[data-post][data-mine]').forEach((p) => p.dataset.mine && setReaction(p, p.dataset.mine));

const send = (url) => fetch(url, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content } })
    .then((res) => { if (!res.ok) throw new Error(res.status); });
document.querySelectorAll('[data-post][data-saved="1"] [data-bookmark]').forEach((b) => {
    b.dataset.on = 'true'; b.classList.add('text-accent'); b.classList.remove('text-soft'); $('svg', b).setAttribute('fill', 'currentColor');
});

function postClick(post, t) {
    const react = t.closest('[data-picker] [data-reaction]');
    if (react) { return void react_(post, react.dataset.reaction === $('[data-like-btn]', post).dataset.current ? null : react.dataset.reaction); }
    if (t.closest('[data-like-btn]')) { const cur = $('[data-like-btn]', post).dataset.current; return void react_(post, cur ? null : 'like'); }

    if (t.closest('[data-toggle-comments]')) {
        const box = $('[data-comments]', post);
        box.classList.toggle('hidden');
        if (!box.classList.contains('hidden')) $('[data-comment-input]', post)?.focus();
        return;
    }
    const bm = t.closest('[data-bookmark], [data-bookmark-menu]');
    if (bm) {
        const btn = $('[data-bookmark]', post); const on = btn.dataset.on !== 'true';
        btn.dataset.on = String(on); btn.classList.toggle('text-accent', on); btn.classList.toggle('text-soft', !on);
        $('svg', btn).setAttribute('fill', on ? 'currentColor' : 'none');
        if (/^\d+$/.test(post.dataset.postId)) send(`${baseUrl}/posts/${post.dataset.postId}/bookmark`).catch(() => toast('Could not save'));
        return toast(on ? 'Post saved' : 'Removed from saved');
    }
    const copy = t.closest('[data-copy-link]');
    if (copy) {
        const url = new URL(copy.dataset.copyLink, location.origin).href;
        if (/^\d+$/.test(post.dataset.postId)) send(`${baseUrl}/posts/${post.dataset.postId}/share`).catch(() => {});
        (navigator.clipboard?.writeText(url) || Promise.reject()).then(() => toast('Link copied to clipboard'), () => toast(url));
        return;
    }
    if (t.closest('[data-hide-post]')) { post.remove(); return toast('Post hidden'); }
    if (t.closest('[data-delete-post]')) { post.remove(); return toast('Post deleted'); }
    if (t.closest('[data-report-post]')) {
        const reason = prompt('Why are you reporting this post?')?.trim();
        if (!reason) return;
        return void fetch(`${baseUrl}/report/post/${post.dataset.postId}`, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content }, body: JSON.stringify({ reason }) })
            .then((res) => toast(res.ok ? 'Thanks, we will review this post' : 'Could not send the report'));
    }

    const cl = t.closest('[data-comment-like]');
    if (cl) {
        const on = cl.dataset.on !== 'true'; cl.dataset.on = String(on);
        const n = Number(cl.dataset.likes) + (on ? 1 : 0);
        $('[data-likes-label]', cl).textContent = n ? ` · ${n}` : '';
        return;
    }
    const reply = t.closest('[data-reply]');
    if (reply) { const input = $('[data-comment-input]', post); $('[name="parent_id"]', post).value = reply.dataset.parent; input.value = `${reply.dataset.reply} `; input.focus(); input.dispatchEvent(new Event('input')); }
}

// Long-press (touch) opens the reaction picker
let pressTimer;
document.addEventListener('touchstart', (e) => {
    const btn = e.target.closest('[data-like-btn]');
    if (btn) pressTimer = setTimeout(() => $('[data-picker]', btn.closest('[data-react]')).dataset.open = 'true', 450);
}, { passive: true });
document.addEventListener('touchend', () => clearTimeout(pressTimer));

// Comment input + submit (delegated)
document.addEventListener('input', (e) => {
    if (e.target.matches('[data-comment-input]')) $('[data-comment-send]', e.target.closest('form')).disabled = !e.target.value.trim();
});
// An emptied comment box is no longer a reply.
document.addEventListener('input', (e) => {
    if (e.target.matches('[data-comment-input]') && !e.target.value.trim()) {
        const parent = e.target.form?.elements.parent_id;
        if (parent) parent.value = '';
    }
});

document.addEventListener('submit', (e) => {
    const form = e.target;
    if (form.matches('[data-report]')) {
        const reason = prompt('Why are you reporting this?')?.trim();
        if (reason) form.elements.reason.value = reason; else e.preventDefault();
    }
    if (form.matches('[data-edit-comment]')) {
        const body = prompt('Edit comment', form.dataset.editComment)?.trim();
        if (body) form.elements.body.value = body; else e.preventDefault();
    }
    if (form.matches('[data-comment-form]:not([action])')) {
        e.preventDefault();
        const input = $('[data-comment-input]', form); const text = input.value.trim(); if (!text) return;
        const post = form.closest('[data-post]');
        const li = document.createElement('li');
        li.className = 'fade-in flex gap-3';
        li.innerHTML = `<img src="${me.avatar}" alt="" class="h-9 w-9 rounded-full object-cover"><div class="min-w-0"><div class="inline-block rounded-2xl bg-elevated px-3.5 py-2"><span class="text-sm font-semibold text-ink">${esc(me.name)}</span><p class="text-[15px] text-soft">${esc(text)}</p></div><div class="mt-1 px-2 text-xs text-mute">Just now</div></div>`;
        $('[data-comment-list]', post).appendChild(li);
        const c = $('[data-comment-count]', post); c.textContent = Number(c.textContent) + 1;
        input.value = ''; $('[data-comment-send]', form).disabled = true;
    }
    if (form.matches('[data-story-reply]')) { e.preventDefault(); $('input', form).value = ''; toast('Story replies are not available yet'); }
    if (form.matches('[data-new-group]')) {
        e.preventDefault();
        const name = $('#group_name', form).value.trim();
        if (!name) return toast('Give your group a name first');
        const m = form.closest('[role="dialog"]'); m.classList.add('hidden'); m.classList.remove('flex'); form.reset();
        toast(`“${name}” will be created once the backend is connected`);
    }
});

/* ---------- Composer ---------- */
$$('[data-composer]').forEach((box) => {
    const text = $('[data-composer-text]', box);
    const file = $('[data-composer-file]', box);
    const prev = $('[data-composer-preview]', box);
    const prevImg = $('[data-composer-preview-img]', box);
    const submit = $('[data-composer-submit]', box);
    const counter = $('[data-composer-counter]', box);
    const privacy = $('[data-composer-privacy]', box);
    const feelingEl = $('[data-composer-feeling]', box);
    const tpl = $('[data-post-template]', box);
    const demo = box.hasAttribute('data-demo');
    const live = box.closest('[data-live]') || box.hasAttribute('data-live');
    const livePanel = $('[data-live-preview]');
    let feeling = '';
    let imageUrl = '';

    const refresh = () => {
        submit.disabled = !(text.value.trim() || imageUrl);
        if (counter) { counter.textContent = `${text.value.length}/500`; counter.classList.toggle('hidden', !text.value.length); }
        if (text.tagName === 'TEXTAREA' && !box.hasAttribute('data-fixed')) {
            if (text.rows === 1) { text.style.height = 'auto'; text.style.height = Math.min(text.scrollHeight, 220) + 'px'; }
        }
        if (livePanel) {
            const pt = $('[data-preview-text]', livePanel);
            pt.innerHTML = text.value.trim() ? esc(text.value) + (feeling ? `<br><span class="text-accent-light text-sm">— feeling ${esc(feeling)}</span>` : '') : '<span class="text-mute">Your post will appear here…</span>';
            const pi = $('[data-preview-image]', livePanel);
            pi.classList.toggle('hidden', !imageUrl); if (imageUrl) pi.src = imageUrl;
            $('[data-preview-privacy]', livePanel).textContent = privacy.value === 'friends' ? 'Friends only' : 'Public';
        }
    };
    text.addEventListener('input', refresh);
    privacy.addEventListener('change', refresh);

    file.addEventListener('change', () => {
        const f = file.files[0]; if (!f) return;
        if (!f.type.startsWith('image/')) { file.value = ''; return toast('Please choose an image file'); }
        if (f.size > 5 * 1024 * 1024) { file.value = ''; return toast('Image is larger than 5 MB'); }
        if (imageUrl) URL.revokeObjectURL(imageUrl);
        imageUrl = URL.createObjectURL(f);
        prevImg.src = imageUrl; prev.classList.remove('hidden'); refresh();
    });
    $('[data-composer-remove]', box).addEventListener('click', () => { imageUrl = ''; file.value = ''; prev.classList.add('hidden'); prevImg.removeAttribute('src'); refresh(); });

    box.addEventListener('click', (e) => {
        const fe = e.target.closest('[data-feeling]');
        if (fe) { feeling = fe.dataset.feeling; feelingEl.textContent = `Feeling ${feeling}`; feelingEl.classList.remove('hidden'); refresh(); }
    });

    if (!demo) {
        // real form: add the chosen feeling to the text, then let the browser submit it (and block double clicks)
        box.addEventListener('submit', () => {
            if (feeling) text.value = `${text.value.trim()}\n— feeling ${feeling}`.trim();
            submit.disabled = true;
        });
    }

    if (demo) submit.addEventListener('click', () => {
        const feed = $('[data-feed]'); if (!feed || !tpl) return;
        const raw = text.value.trim() + (feeling ? `\n— feeling ${feeling}` : '');
        let html = tpl.innerHTML;
        html = html.replace('__TEXT__', () => esc(raw).replace(/#(\w+)/g, '<span class="font-medium text-accent">#$1</span>')).replace('__PRIVACY__', privacy.value);
        const wrap = document.createElement('div'); wrap.innerHTML = html;
        const card = wrap.firstElementChild;
        if (imageUrl) { $('[data-post-media] img', card).src = imageUrl; } else { $('[data-post-media]', card)?.remove(); }
        // privacy icon
        $$('[data-p]', card).forEach((i) => i.classList.toggle('hidden', i.dataset.p !== privacy.value));
        $('[data-post-media]', card)?.removeAttribute('href');
        feed.prepend(card);
        text.value = ''; feeling = ''; feelingEl.classList.add('hidden'); imageUrl = ''; file.value = ''; prev.classList.add('hidden');
        refresh();
        toast(privacy.value === 'friends' ? 'Posted for your friends' : 'Your post is live');
    });
    refresh();
});

/* ---------- Auth forms ---------- */
const emailRx = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
function validateField(el) {
    const rules = (el.dataset.rules || '').split('|').filter(Boolean);
    const val = el.type === 'checkbox' ? el.checked : el.value.trim();
    let msg = '';
    for (const r of rules) {
        const [name, arg] = r.split(':');
        if (name === 'required' && !val) msg = 'This field is required.';
        else if (name === 'checked' && !val) msg = 'Please accept the terms to continue.';
        else if (name === 'min' && val && val.length < Number(arg)) msg = `Use at least ${arg} characters.`;
        else if (name === 'email' && val && !emailRx.test(val)) msg = 'Enter a valid email address.';
        else if (name === 'username' && val && !/^[A-Za-z0-9._]+$/.test(val)) msg = 'Only letters, numbers, dots and underscores.';
        else if (name === 'match' && val !== $(`[data-field="${arg}"]`, el.form).value) msg = 'Passwords do not match.';
        if (msg) break;
    }
    const out = $(`[data-error-for="${el.dataset.field}"]`, el.form);
    if (out) { out.textContent = msg; out.classList.toggle('hidden', !msg); }
    el.classList.toggle('border-error', !!msg);
    return !msg;
}
$$('form[data-validate]').forEach((form) => {
    const fields = $$('[data-rules]', form);
    fields.forEach((f) => f.addEventListener('blur', () => validateField(f)));
    form.addEventListener('submit', (e) => {
        const ok = fields.map(validateField).every(Boolean);
        if (!ok) { e.preventDefault(); fields.find((f) => f.classList.contains('border-error') || (f.type === 'checkbox' && !f.checked))?.focus(); }
        // valid: the browser submits the form to the server; the server validates again
    });
});
document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-toggle-password]'); if (!b) return;
    const input = $(`[data-field="${b.dataset.togglePassword}"]`);
    input.type = input.type === 'password' ? 'text' : 'password';
});
const pw = $('[data-field="password"]') && $('[data-strength]') ? $('[data-field="password"]') : null;
if (pw) {
    pw.addEventListener('input', () => {
        const v = pw.value;
        const score = [v.length >= 8, /[A-Z]/.test(v) && /[a-z]/.test(v), /\d/.test(v), /[^A-Za-z0-9]/.test(v)].filter(Boolean).length;
        const colors = ['bg-error', 'bg-error', 'bg-warning', 'bg-info', 'bg-success'];
        $$('[data-strength] span').forEach((s, i) => { s.className = `h-1.5 flex-1 rounded-full transition-colors ${i < score ? colors[score] : 'bg-elevated'}`; });
        $('[data-strength-label]').textContent = v ? ['Too weak', 'Weak', 'Fair', 'Good', 'Strong'][score] : 'Use letters, numbers and symbols for a stronger password.';
    });
}

/* ---------- Stories ---------- */
let stories = []; let storyIdx = 0; let storyTimer;
function loadStories() { stories = $$('[data-story]').map((s) => ({ id: s.dataset.id, name: s.dataset.name, avatar: s.dataset.avatar, image: s.dataset.image })); }
function showStory(i) {
    const v = $('#story-viewer'); if (!v || !stories[i]) return;
    storyIdx = i; const s = stories[i];
    $('[data-story-img]', v).src = s.image; $('[data-story-avatar]', v).src = s.avatar; $('[data-story-name]', v).textContent = s.name;
    fetch(`${baseUrl}/stories/${s.id}/view`, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content } })
        .then((res) => { if (!res.ok) throw new Error(res.status); return res.json(); })
        .then(({ viewers }) => {
            if (viewers && storyIdx === i) $('[data-story-name]', v).textContent = `${s.name} · ${viewers.length} views${viewers.length ? `: ${viewers.join(', ')}` : ''}`;
        })
        .catch(() => toast('This story is no longer available'));
    const bar = $('[data-story-progress]', v); bar.classList.remove('progress-run'); void bar.offsetWidth; bar.classList.add('progress-run');
    clearTimeout(storyTimer); storyTimer = setTimeout(() => (i + 1 < stories.length ? showStory(i + 1) : closeStory()), 5000);
}
function openStory(i) { loadStories(); const v = $('#story-viewer'); v.classList.remove('hidden'); v.classList.add('flex'); showStory(i); }
function stepStory(d) { const n = storyIdx + d; if (n >= 0 && n < stories.length) showStory(n); else if (n >= stories.length) closeStory(); }
function closeStory() { clearTimeout(storyTimer); const v = $('#story-viewer'); v?.classList.add('hidden'); v?.classList.remove('flex'); }
document.addEventListener('change', (e) => {
    if (e.target.matches('[data-add-story]') && e.target.files.length) e.target.form.submit();
});

/* ---------- Server flash messages & modals re-opened after validation errors ---------- */
$$('[data-flash]').forEach((el, i) => setTimeout(() => toast(el.dataset.flash), 150 + i * 300));
$$('[data-autoopen]').forEach((m) => { m.classList.remove('hidden'); m.classList.add('flex'); });

document.querySelectorAll('[data-chat-log]').forEach((log) => { log.scrollTop = log.scrollHeight; });

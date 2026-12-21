/* ConnectSphere — Phase 1 interactions (vanilla JS, no backend) */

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

    // Follow / add friend / join toggles
    const follow = t.closest('[data-follow]');
    if (follow) { const on = follow.dataset.on !== 'true'; follow.dataset.on = String(on); follow.textContent = on ? 'Following' : 'Follow'; toast(on ? 'You are now following this person' : 'Unfollowed'); }
    const addFriend = t.closest('[data-add-friend]');
    if (addFriend) { const on = addFriend.dataset.on !== 'true'; addFriend.dataset.on = String(on); addFriend.textContent = on ? 'Request sent' : 'Add friend'; toast(on ? 'Friend request sent' : 'Friend request cancelled'); }
    const friendBtn = t.closest('[data-friend-btn]');
    if (friendBtn) { const on = friendBtn.dataset.on !== 'true'; friendBtn.dataset.on = String(on); $('[data-friend-label]', friendBtn).textContent = on ? 'Request sent' : 'Add friend'; toast(on ? 'Friend request sent' : 'Friend request cancelled'); }
    const join = t.closest('[data-join]');
    if (join) {
        const on = join.dataset.on !== 'true'; join.dataset.on = String(on); join.textContent = on ? 'Joined' : 'Join group';
        const counter = $('[data-member-count]');
        if (counter && join.hasAttribute('data-member-target')) counter.textContent = (Number(counter.dataset.base) + (on ? 1 : 0)).toLocaleString('en-US');
        toast(on ? 'Welcome to the group!' : 'You left the group');
    }

    // Friend requests
    const ra = t.closest('[data-request-action]');
    if (ra) handleRequest(ra);
    const unfriend = t.closest('[data-unfriend]');
    if (unfriend) { unfriend.closest('[data-filter-item]').remove(); bump('all', -1); toast('Friend removed'); }

    // Notifications
    if (t.closest('[data-mark-all]')) {
        $$('[data-note]').forEach((n) => n.dataset.unread = 'false');
        updateUnread(); toast('All notifications marked as read');
    }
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

/* ---------- Friends: requests ---------- */
function bump(tab, delta) { const c = $(`[data-count="${tab}"]`); if (c) c.textContent = Math.max(0, Number(c.textContent) + delta); }
function handleRequest(btn) {
    const row = btn.closest('[data-request-row]');
    const kind = row.dataset.requestRow;
    const action = btn.dataset.requestAction;
    if (kind === 'requests') {
        $('[data-request-actions]', row).classList.add('hidden');
        const res = $('[data-request-result]', row);
        res.textContent = action === 'accept' ? 'You are now friends 🎉' : 'Request deleted';
        res.classList.remove('hidden');
        bump('requests', -1);
        if (action === 'accept') bump('all', 1);
        const sidebarBadge = $('[data-badge="friends"]');
        if (sidebarBadge) { const n = Number(sidebarBadge.textContent) - 1; sidebarBadge.textContent = n; sidebarBadge.classList.toggle('hidden', n <= 0); }
    } else {
        bump('sent', -1); toast('Request cancelled');
    }
    setTimeout(() => {
        row.remove();
        const list = $(`[data-list="${kind}"]`);
        if (list && !list.children.length) $(`[data-empty="${kind}"]`)?.classList.remove('hidden');
    }, kind === 'requests' ? 1400 : 150);
}

/* ---------- Notifications ---------- */
function updateUnread() {
    const n = $$('[data-note][data-unread="true"]').length;
    $$('[data-unread-total]').forEach((el) => el.textContent = n);
    const badge = $('[data-badge="notifications"]');
    if (badge) { badge.textContent = n; badge.classList.toggle('hidden', n === 0); }
    applyFilter('notes');
}

/* ---------- Dropdown-less: search suggestions ---------- */
const searchInput = $('[data-search]');
if (searchInput) {
    const panel = $('[data-search-panel]');
    const items = $$('[data-search-item]');
    const empty = $('[data-search-empty]');
    const run = () => {
        const q = searchInput.value.trim().toLowerCase();
        let n = 0;
        items.forEach((i) => { const ok = !q || i.dataset.text.includes(q); i.classList.toggle('hidden', !ok); if (ok) n++; });
        empty.classList.toggle('hidden', n > 0);
    };
    searchInput.addEventListener('focus', () => { run(); panel.classList.remove('hidden'); });
    searchInput.addEventListener('input', run);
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

function postClick(post, t) {
    const react = t.closest('[data-picker] [data-reaction]');
    if (react) { return setReaction(post, react.dataset.reaction === $('[data-like-btn]', post).dataset.current ? null : react.dataset.reaction); }
    if (t.closest('[data-like-btn]')) { const cur = $('[data-like-btn]', post).dataset.current; return setReaction(post, cur ? null : 'like'); }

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
        return toast(on ? 'Post saved' : 'Removed from saved');
    }
    const copy = t.closest('[data-copy-link]');
    if (copy) {
        const url = new URL(copy.dataset.copyLink, location.origin).href;
        (navigator.clipboard?.writeText(url) || Promise.reject()).then(() => toast('Link copied to clipboard'), () => toast(url));
        return;
    }
    if (t.closest('[data-hide-post]')) { post.remove(); return toast('Post hidden'); }
    if (t.closest('[data-delete-post]')) { post.remove(); return toast('Post deleted'); }
    if (t.closest('[data-report-post]')) return toast('Thanks, we will review this post');

    const cl = t.closest('[data-comment-like]');
    if (cl) {
        const on = cl.dataset.on !== 'true'; cl.dataset.on = String(on);
        const n = Number(cl.dataset.likes) + (on ? 1 : 0);
        $('[data-likes-label]', cl).textContent = n ? ` · ${n}` : '';
        return;
    }
    const reply = t.closest('[data-reply]');
    if (reply) { const input = $('[data-comment-input]', post); input.value = `${reply.dataset.reply} `; input.focus(); input.dispatchEvent(new Event('input')); }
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
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (form.matches('[data-comment-form]')) {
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
    if (form.matches('[data-chat-form]')) {
        e.preventDefault();
        const input = $('[data-chat-input]', form); const text = input.value.trim(); if (!text) return;
        const log = $('[data-chat-log]', form.closest('[data-tab-panel]'));
        const row = document.createElement('div');
        row.className = 'fade-in flex justify-end';
        row.innerHTML = `<p class="max-w-[78%] rounded-2xl rounded-br-md bg-brand px-4 py-2.5 text-[15px] text-white">${esc(text)}</p>`;
        log.appendChild(row); log.scrollTop = log.scrollHeight; input.value = '';
    }
    if (form.matches('[data-story-reply]')) { e.preventDefault(); $('input', form).value = ''; toast('Reply sent'); }
    if (form.matches('[data-edit-profile]')) {
        e.preventDefault();
        const name = $('#edit_name', form).value.trim(); const bio = $('#edit_bio', form).value.trim();
        if (name) $$('[data-profile-name]').forEach((n) => n.textContent = name);
        $$('[data-profile-bio], [data-profile-bio-about]').forEach((n) => n.textContent = bio);
        const m = form.closest('[role="dialog"]'); m.classList.add('hidden'); m.classList.remove('flex'); toast('Profile updated (preview only)');
    }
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

    submit.addEventListener('click', () => {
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
        e.preventDefault();
        const ok = fields.map(validateField).every(Boolean);
        if (!ok) { fields.find((f) => f.classList.contains('border-error') || (f.type === 'checkbox' && !f.checked))?.focus(); return; }
        toast('Welcome to ConnectSphere!');
        setTimeout(() => { location.href = form.dataset.redirect; }, 600);
    });
});
document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-toggle-password]'); if (!b) return;
    const input = $(`[data-field="${b.dataset.togglePassword}"]`);
    input.type = input.type === 'password' ? 'text' : 'password';
});
const pw = $('[data-field="reg_password"]');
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
function loadStories() { stories = $$('[data-story]').map((s) => ({ name: s.dataset.name, avatar: s.dataset.avatar, image: s.dataset.image })); }
function showStory(i) {
    const v = $('#story-viewer'); if (!v || !stories[i]) return;
    storyIdx = i; const s = stories[i];
    $('[data-story-img]', v).src = s.image; $('[data-story-avatar]', v).src = s.avatar; $('[data-story-name]', v).textContent = s.name;
    const bar = $('[data-story-progress]', v); bar.classList.remove('progress-run'); void bar.offsetWidth; bar.classList.add('progress-run');
    clearTimeout(storyTimer); storyTimer = setTimeout(() => (i + 1 < stories.length ? showStory(i + 1) : closeStory()), 5000);
}
function openStory(i) { loadStories(); const v = $('#story-viewer'); v.classList.remove('hidden'); v.classList.add('flex'); showStory(i); }
function stepStory(d) { const n = storyIdx + d; if (n >= 0 && n < stories.length) showStory(n); else if (n >= stories.length) closeStory(); }
function closeStory() { clearTimeout(storyTimer); const v = $('#story-viewer'); v?.classList.add('hidden'); v?.classList.remove('flex'); }
document.addEventListener('change', (e) => {
    if (!e.target.matches('[data-add-story]')) return;
    const f = e.target.files[0]; if (!f || !f.type.startsWith('image/')) return;
    const url = URL.createObjectURL(f);
    stories = [{ name: 'Your story', avatar: me.avatar, image: url }]; storyIdx = 0;
    const v = $('#story-viewer'); v.classList.remove('hidden'); v.classList.add('flex'); showStory(0);
});

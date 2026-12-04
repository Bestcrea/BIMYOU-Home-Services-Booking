@extends('layouts.account')

@section('title', __('Messages'))
@section('account_title', __('Messages'))

@section('account_content')
@php use App\Support\AccountUi as Ui; @endphp
<style>
    .ch { display: grid; grid-template-columns: 20rem minmax(0, 1fr); gap: 1rem; min-height: 30rem; height: calc(100vh - 11rem); }
    .ch-list, .ch-thread { background: var(--ac-surface); border: 1px solid var(--ac-border); border-radius: 1rem; display: flex; flex-direction: column; min-height: 0; overflow: hidden; }
    .ch-search { padding: .7rem; border-bottom: 1px solid var(--ac-border); display: grid; gap: .5rem; }
    .ch-rows { overflow-y: auto; flex: 1; }
    .ch-row { display: flex; gap: .65rem; align-items: center; width: 100%; padding: .7rem .85rem; border: 0; border-bottom: 1px solid var(--ac-border); background: transparent; color: inherit; text-align: start; cursor: pointer; font: inherit; }
    .ch-row:hover, .ch-row.is-on { background: color-mix(in srgb, var(--ac-accent) 8%, transparent); }
    .ch-av { flex: none; display: grid; place-items: center; width: 2.6rem; height: 2.6rem; border-radius: 9999px; background: color-mix(in srgb, var(--ac-accent) 14%, transparent); color: var(--ac-accent); font-weight: 800; overflow: hidden; }
    .ch-av img { width: 100%; height: 100%; object-fit: cover; }
    .ch-meta { min-width: 0; flex: 1; }
    .ch-meta b, .ch-meta small { display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .ch-meta small { color: var(--ac-muted); font-size: .78rem; }
    .ch-row.has-unread .ch-meta b, .ch-row.has-unread .ch-meta small { color: var(--ac-text); font-weight: 800; }
    .ch-unread { flex: none; min-width: 1.35rem; height: 1.35rem; padding: 0 .35rem; border-radius: 9999px; background: var(--ac-accent); color: #fff; font-size: .72rem; font-weight: 800; display: grid; place-items: center; }
    .ch-head { display: flex; gap: .7rem; align-items: center; padding: .7rem .9rem; border-bottom: 1px solid var(--ac-border); }
    .ch-msgs { flex: 1; overflow-y: auto; padding: 1rem; display: flex; flex-direction: column; gap: .4rem; }
    .ch-msg { max-width: min(30rem, 80%); padding: .5rem .8rem; border-radius: 1rem; background: color-mix(in srgb, var(--ac-text) 8%, transparent); white-space: pre-wrap; overflow-wrap: anywhere; }
    .ch-msg.mine { align-self: flex-end; background: var(--ac-accent); color: #fff; }
    .ch-msg small { display: block; margin-top: .15rem; font-size: .68rem; opacity: .75; }
    .ch-msg a { color: inherit; text-decoration: underline; }
    .ch-form { display: flex; gap: .5rem; padding: .7rem; border-top: 1px solid var(--ac-border); align-items: flex-end; position: relative; }
    .ch-form textarea { flex: 1; min-height: 2.6rem; max-height: 7rem; resize: none; }
    .ch-emoji { position: absolute; inset-inline-start: .7rem; bottom: 3.8rem; display: grid; grid-template-columns: repeat(8, 1fr); gap: .2rem; padding: .5rem; background: var(--ac-surface); border: 1px solid var(--ac-border); border-radius: .8rem; box-shadow: 0 8px 24px rgba(0,0,0,.12); }
    .ch-emoji button { border: 0; background: transparent; font-size: 1.25rem; cursor: pointer; border-radius: .4rem; }
    .ch-emoji button:hover { background: color-mix(in srgb, var(--ac-accent) 12%, transparent); }
    .ch-empty { margin: auto; text-align: center; color: var(--ac-muted); padding: 2rem; }
    .ch-back { display: none; }
    @media (max-width: 860px) {
        .ch { grid-template-columns: minmax(0, 1fr); height: calc(100vh - 9rem); }
        .ch.is-open .ch-list { display: none; }
        .ch:not(.is-open) .ch-thread { display: none; }
        .ch-back { display: inline-flex; }
    }
</style>

<div class="ch" id="chat" data-open="{{ $open }}" data-me="{{ auth()->id() }}"
     data-url="{{ url('/dashboard/chat') }}"
     data-t-empty="{{ __('No conversation yet. Search for a person to start one.') }}"
     data-t-pick="{{ __('Select a conversation') }}"
     data-t-people="{{ __('People') }}"
     data-t-none="{{ __('No result.') }}"
     data-t-attachment="{{ __('Attachment') }}"
     data-t-error="{{ __('The message could not be sent.') }}"
     data-t-seen="{{ __('Seen') }}">
    <section class="ch-list" aria-label="{{ __('Conversations') }}">
        <div class="ch-search">
            <input class="ac-input" type="search" id="ch-q" placeholder="{{ __('Search a conversation or a person…') }}" autocomplete="off" aria-label="{{ __('Search') }}">
        </div>
        <div class="ch-rows" id="ch-rows" aria-live="polite"></div>
    </section>

    <section class="ch-thread" id="ch-thread" aria-label="{{ __('Messages') }}">
        <div class="ch-empty" id="ch-placeholder">{!! Ui::icon('chat') !!}<p>{{ __('Select a conversation') }}</p></div>
        <div id="ch-active" hidden style="display: none; flex-direction: column; min-height: 0; flex: 1">
            <div class="ch-head">
                <button type="button" class="ac-ib ch-back" id="ch-back" aria-label="{{ __('Back') }}">{!! Ui::icon('menu') !!}</button>
                <span class="ch-av" id="ch-head-av"></span>
                <div class="ch-meta"><b id="ch-head-name"></b><small id="ch-head-sub"></small></div>
            </div>
            <div class="ch-msgs" id="ch-msgs" aria-live="polite"></div>
            <form class="ch-form" id="ch-form" autocomplete="off">
                <div class="ch-emoji" id="ch-emoji" hidden></div>
                <button type="button" class="ac-ib" id="ch-emoji-btn" aria-label="{{ __('Emoji') }}">😊</button>
                <label class="ac-ib" style="cursor: pointer" aria-label="{{ __('Attach a file') }}">{!! Ui::icon('upload') !!}<input type="file" id="ch-file" accept=".jpg,.jpeg,.png,.webp,.pdf" hidden></label>
                <textarea class="ac-textarea" id="ch-body" rows="1" maxlength="5000" placeholder="{{ __('Write a message…') }}" aria-label="{{ __('Write a message…') }}"></textarea>
                <button type="submit" class="ac-btn ac-gold" aria-label="{{ __('Send') }}">{!! Ui::icon('send') !!}</button>
            </form>
            <small id="ch-file-name" class="ac-muted" style="padding: 0 .9rem .4rem" hidden></small>
        </div>
    </section>
</div>

<script>
(function () {
    var root = document.getElementById('chat');
    var base = root.dataset.url;
    var me = parseInt(root.dataset.me, 10);
    var csrf = document.querySelector('meta[name="csrf-token"]').content;
    var rows = document.getElementById('ch-rows'), q = document.getElementById('ch-q');
    var msgs = document.getElementById('ch-msgs'), active = document.getElementById('ch-active'), ph = document.getElementById('ch-placeholder');
    var form = document.getElementById('ch-form'), body = document.getElementById('ch-body'), fileIn = document.getElementById('ch-file'), fileName = document.getElementById('ch-file-name');
    var current = null, lastId = 0, timer = null, listTimer = null, convs = [], searchSeq = 0;

    function api(path, opts) {
        opts = opts || {};
        opts.headers = Object.assign({ 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' }, opts.headers || {});
        opts.credentials = 'same-origin';
        return fetch(base + path, opts).then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok) { throw j; } return j; }); });
    }
    function el(tag, cls, text) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (text !== undefined) { e.textContent = text; } return e; }
    function avatar(p) {
        var a = el('span', 'ch-av');
        if (p && p.avatar_url) { var i = el('img'); i.src = p.avatar_url; i.alt = ''; a.appendChild(i); } else { a.textContent = ((p && p.name) || '?').charAt(0).toUpperCase(); }
        return a;
    }
    function hhmm(iso) { var d = new Date(iso); return d.toLocaleString([], { hour: '2-digit', minute: '2-digit', day: '2-digit', month: '2-digit' }); }

    function renderList(items, people) {
        rows.textContent = '';
        items.forEach(function (c) {
            var b = el('button', 'ch-row' + (current === c.id ? ' is-on' : '') + (c.unread_count > 0 ? ' has-unread' : ''));
            b.type = 'button';
            b.appendChild(avatar(c.person));
            var m = el('span', 'ch-meta');
            m.appendChild(el('b', '', c.person ? c.person.name : ''));
            var last = c.last_message ? ((c.last_message.is_mine ? '↩ ' : '') + (c.last_message.body || root.dataset.tAttachment)) : '';
            m.appendChild(el('small', '', last));
            b.appendChild(m);
            if (c.unread_count > 0) { b.appendChild(el('span', 'ch-unread', c.unread_count > 99 ? '99+' : String(c.unread_count))); }
            b.addEventListener('click', function () { openConversation(c.id, c.person); });
            rows.appendChild(b);
        });
        if (people && people.length) {
            var h = el('p', 'ac-muted', root.dataset.tPeople); h.style.padding = '.6rem .85rem 0'; h.style.margin = '0'; rows.appendChild(h);
            people.forEach(function (p) {
                var b = el('button', 'ch-row'); b.type = 'button';
                b.appendChild(avatar(p));
                var m = el('span', 'ch-meta'); m.appendChild(el('b', '', p.name)); m.appendChild(el('small', '', [p.subtitle, p.city].filter(Boolean).join(' · ')));
                b.appendChild(m);
                b.addEventListener('click', function () {
                    api('/conversations', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ user_id: p.id }) })
                        .then(function (r) { q.value = ''; openConversation(r.data.id, r.data.person); loadList(); });
                });
                rows.appendChild(b);
            });
        }
        if (!items.length && !(people && people.length)) { var e = el('div', 'ch-empty', q.value ? root.dataset.tNone : root.dataset.tEmpty); rows.appendChild(e); }
    }

    function loadList() {
        var term = q.value.trim(), seq = ++searchSeq;
        var url = '/conversations' + (term ? '?q=' + encodeURIComponent(term) : '');
        api(url).then(function (r) {
            if (seq !== searchSeq) { return; }
            convs = r.data;
            if (term.length >= 2) {
                api('/people?q=' + encodeURIComponent(term)).then(function (pr) {
                    if (seq !== searchSeq) { return; }
                    var known = {}; convs.forEach(function (c) { if (c.person) { known[c.person.id] = true; } });
                    renderList(convs, pr.data.filter(function (p) { return !known[p.id]; }));
                });
            } else { renderList(convs, []); }
        }).catch(function () {});
    }

    function addMessage(m, other) {
        var d = el('div', 'ch-msg' + (m.is_mine ? ' mine' : ''));
        d.dataset.id = m.id; d.setAttribute('dir', 'auto');
        if (m.body) { d.appendChild(document.createTextNode(m.body)); }
        if (m.attachment_url) { var a = el('a', '', root.dataset.tAttachment); a.href = m.attachment_url; a.target = '_blank'; a.rel = 'noopener'; d.appendChild(el('br')); d.appendChild(a); }
        var s = el('small', '', hhmm(m.created_at)); s.dataset.time = '1'; d.appendChild(s);
        msgs.appendChild(d);
        if (m.id > lastId) { lastId = m.id; }
    }
    function markSeen(otherReadId) {
        msgs.querySelectorAll('.ch-msg.mine').forEach(function (d) {
            var id = parseInt(d.dataset.id, 10), s = d.querySelector('small');
            if (otherReadId && id <= otherReadId && !d.dataset.seen) { d.dataset.seen = '1'; s.textContent += ' · ' + root.dataset.tSeen; }
        });
    }
    function fetchMessages(first) {
        if (!current) { return; }
        var id = current;
        api('/conversations/' + id + '/messages' + (lastId ? '?after=' + lastId : '')).then(function (r) {
            if (id !== current) { return; }
            var nearBottom = first || msgs.scrollHeight - msgs.scrollTop - msgs.clientHeight < 80;
            r.data.forEach(function (m) { addMessage(m); });
            markSeen(r.meta ? r.meta.other_last_read_id : null);
            if (r.data.length && nearBottom) { msgs.scrollTop = msgs.scrollHeight; }
            if (r.data.some(function (m) { return !m.is_mine; })) { api('/conversations/' + id + '/read', { method: 'POST' }).then(loadList).catch(function () {}); }
        }).catch(function () {});
    }
    function openConversation(id, person) {
        current = id; lastId = 0; msgs.textContent = '';
        ph.style.display = 'none'; active.hidden = false; active.style.display = 'flex';
        root.classList.add('is-open');
        var av = document.getElementById('ch-head-av'); av.replaceWith(avatar(person)); document.querySelector('.ch-head .ch-av').id = 'ch-head-av';
        document.getElementById('ch-head-name').textContent = person ? person.name : '';
        document.getElementById('ch-head-sub').textContent = person ? [person.subtitle, person.city].filter(Boolean).join(' · ') : '';
        history.replaceState(null, '', '?c=' + id);
        fetchMessages(true);
        clearInterval(timer); timer = setInterval(function () { if (!document.hidden) { fetchMessages(false); } }, 4000);
        body.focus();
    }

    document.getElementById('ch-back').addEventListener('click', function () { root.classList.remove('is-open'); });
    var t;
    q.addEventListener('input', function () { clearTimeout(t); t = setTimeout(loadList, 250); });

    var emojis = ['😀','😂','😍','🙂','😉','😊','🙏','👍','👌','🎉','❤️','🔥','🏠','🔧','📅','✅'];
    var box = document.getElementById('ch-emoji');
    emojis.forEach(function (e) { var b = el('button', '', e); b.type = 'button'; b.addEventListener('click', function () { body.value += e; body.focus(); box.hidden = true; }); box.appendChild(b); });
    document.getElementById('ch-emoji-btn').addEventListener('click', function () { box.hidden = !box.hidden; });
    fileIn.addEventListener('change', function () { fileName.hidden = !fileIn.files.length; fileName.textContent = fileIn.files.length ? fileIn.files[0].name : ''; });
    body.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); } });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!current || (!body.value.trim() && !fileIn.files.length)) { return; }
        var fd = new FormData();
        if (body.value.trim()) { fd.append('body', body.value.trim()); }
        if (fileIn.files.length) { fd.append('attachment', fileIn.files[0]); }
        api('/conversations/' + current + '/messages', { method: 'POST', body: fd }).then(function (r) {
            body.value = ''; fileIn.value = ''; fileName.hidden = true; box.hidden = true;
            addMessage(r.data); msgs.scrollTop = msgs.scrollHeight; loadList();
        }).catch(function (err) { alert((err && (err.message || (err.errors && Object.values(err.errors)[0][0]))) || root.dataset.tError); });
    });

    loadList();
    listTimer = setInterval(function () { if (!document.hidden && !q.value) { loadList(); } }, 10000);

    var wanted = parseInt(root.dataset.open, 10);
    if (wanted) {
        api('/conversations/' + wanted).then(function (r) { openConversation(r.data.id, r.data.person); }).catch(function () {});
    }
})();
</script>
@endsection

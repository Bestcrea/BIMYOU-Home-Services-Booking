<style>
    :root { --ac-bg: #F3F5FB; --ac-surface: #fff; --ac-surface-2: #F6F8FD; --ac-border: #E1E6F2; --ac-text: #0E1B3D; --ac-muted: #5C6785; --ac-accent: #0A2A8A; --ac-accent-soft: #E7EDFF; --ac-gold: #C2A15E; --ac-side-a: #0A2A8A; --ac-side-b: #0E1B3D; --ac-shadow: 0 1px 2px rgba(14, 27, 61, .06), 0 8px 24px rgba(14, 27, 61, .06); }
    [data-ac-theme="dark"] { --ac-bg: #0A0F1F; --ac-surface: #121A33; --ac-surface-2: #172041; --ac-border: #26335F; --ac-text: #EAF0FF; --ac-muted: #A9B4D0; --ac-accent: #7F9BFF; --ac-accent-soft: #1B2650; --ac-side-a: #0B1633; --ac-side-b: #070C1C; --ac-shadow: 0 1px 2px rgba(0, 0, 0, .4); }
    * { box-sizing: border-box; }
    html { color-scheme: light; }
    [data-ac-theme="dark"] { color-scheme: dark; }
    body.ac-body { margin: 0; background: var(--ac-bg); color: var(--ac-text); font-family: 'Figtree', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; font-size: 15px; line-height: 1.5; -webkit-font-smoothing: antialiased; }
    :where(.ac-body) a { color: inherit; }
    [x-cloak] { display: none !important; }
    .ac-shell { display: grid; grid-template-columns: 17rem minmax(0, 1fr); min-height: 100vh; transition: grid-template-columns .2s; }
    .ac-shell.is-collapsed { grid-template-columns: 4.75rem minmax(0, 1fr); }
    .ac-side { position: sticky; top: 0; display: flex; flex-direction: column; height: 100vh; background: linear-gradient(180deg, var(--ac-side-a), var(--ac-side-b)); color: #fff; overflow-y: auto; z-index: 60; }
    .ac-brand { display: flex; align-items: center; gap: .75rem; padding: 1.1rem 1.1rem 1rem; text-decoration: none; border-bottom: 1px solid rgba(255, 255, 255, .12); }
    .ac-brand img { width: 2.6rem; height: 2.6rem; flex: none; padding: .2rem; border-radius: .8rem; background: #fff; object-fit: contain; }
    .ac-brand b { font-size: 1.1rem; font-weight: 800; letter-spacing: .02em; white-space: nowrap; }
    .ac-nav { display: grid; gap: .2rem; padding: .8rem .7rem; }
    .ac-nav-title { margin: .9rem .6rem .2rem; font-size: .7rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: rgba(255, 255, 255, .5); white-space: nowrap; }
    .ac-link { position: relative; display: flex; align-items: center; gap: .8rem; min-height: 2.9rem; padding: 0 .8rem; border-radius: .9rem; color: rgba(255, 255, 255, .86); font-weight: 600; text-decoration: none; white-space: nowrap; transition: background .15s, color .15s; }
    .ac-link svg { width: 1.3rem; height: 1.3rem; flex: none; }
    .ac-link:hover { background: rgba(255, 255, 255, .1); color: #fff; }
    .ac-link.is-on { background: rgba(255, 255, 255, .18); color: #fff; box-shadow: inset 3px 0 0 var(--ac-gold); }
    [dir=rtl] .ac-link.is-on { box-shadow: inset -3px 0 0 var(--ac-gold); }
    .ac-link .ac-badge { margin-inline-start: auto; min-width: 1.45rem; padding: .05rem .45rem; border-radius: 999px; background: #F5C04D; color: #0E1B3D; font-size: .74rem; font-weight: 800; text-align: center; }
    .ac-side-foot { margin-top: auto; padding: 1rem 1.1rem; border-top: 1px solid rgba(255, 255, 255, .12); font-size: .78rem; color: rgba(255, 255, 255, .6); white-space: nowrap; }
    .ac-shell.is-collapsed .ac-brand b, .ac-shell.is-collapsed .ac-link span:not(.ac-badge), .ac-shell.is-collapsed .ac-nav-title, .ac-shell.is-collapsed .ac-side-foot { display: none; }
    .ac-shell.is-collapsed .ac-link { justify-content: center; padding: 0; }
    .ac-shell.is-collapsed .ac-link .ac-badge { position: absolute; top: .25rem; inset-inline-end: .35rem; margin: 0; min-width: 1.1rem; padding: 0 .3rem; font-size: .65rem; }
    .ac-main { min-width: 0; display: flex; flex-direction: column; }
    .ac-top { position: sticky; top: 0; z-index: 50; display: flex; align-items: center; gap: .6rem; padding: .75rem 1.5rem; border-bottom: 1px solid var(--ac-border); background: color-mix(in srgb, var(--ac-surface) 92%, transparent); backdrop-filter: blur(10px); }
    .ac-top h1 { margin: 0; margin-inline-end: auto; font-size: 1.1rem; font-weight: 800; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .ac-ib { position: relative; display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.6rem; min-width: 2.6rem; padding: 0 .7rem; border: 1px solid var(--ac-border); border-radius: .85rem; background: var(--ac-surface); color: var(--ac-text); font: inherit; font-size: .85rem; font-weight: 700; cursor: pointer; transition: background .15s, border-color .15s; }
    .ac-ib:hover { background: var(--ac-surface-2); border-color: var(--ac-accent); }
    .ac-ib:focus-visible, .ac-btn:focus-visible, .ac-link:focus-visible, .ac-ic:focus-visible { outline: 3px solid var(--ac-gold); outline-offset: 2px; }
    .ac-ib svg { width: 1.25rem; height: 1.25rem; flex: none; }
    .ac-dot { position: absolute; top: .3rem; inset-inline-end: .3rem; min-width: 1.05rem; height: 1.05rem; padding: 0 .25rem; border-radius: 999px; background: #E5484D; color: #fff; font-size: .65rem; font-weight: 800; line-height: 1.05rem; text-align: center; }
    .ac-user { padding-inline: .4rem .8rem; }
    .ac-avatar { display: inline-flex; flex: none; align-items: center; justify-content: center; width: 2rem; height: 2rem; overflow: hidden; border-radius: 50%; background: linear-gradient(135deg, #E8C878, #C2A15E); color: #0E1B3D; font-weight: 800; }
    .ac-avatar img { display: block; width: 100%; height: 100%; object-fit: cover; }
    .ac-menu { position: relative; }
    .ac-pop { position: absolute; top: calc(100% + .5rem); inset-inline-end: 0; z-index: 70; min-width: 14rem; padding: .4rem; border: 1px solid var(--ac-border); border-radius: 1rem; background: var(--ac-surface); box-shadow: 0 20px 50px rgba(5, 10, 30, .25); }
    .ac-pop[hidden] { display: none; }
    .ac-pop a, .ac-pop button.ac-item { display: flex; align-items: center; gap: .6rem; width: 100%; padding: .6rem .8rem; border: 0; border-radius: .7rem; background: transparent; color: var(--ac-text); font: inherit; font-size: .9rem; font-weight: 600; text-align: start; text-decoration: none; cursor: pointer; }
    .ac-pop a:hover, .ac-pop button.ac-item:hover { background: var(--ac-surface-2); }
    .ac-pop .is-current { color: var(--ac-accent); font-weight: 800; }
    .ac-pop .is-current::after { content: "✓"; margin-inline-start: auto; }
    .ac-pop-head { padding: .7rem .8rem; border-bottom: 1px solid var(--ac-border); margin-bottom: .3rem; }
    .ac-pop-head b { display: block; }
    .ac-pop-head span { display: block; color: var(--ac-muted); font-size: .8rem; overflow-wrap: anywhere; }
    .ac-pop-notif { width: min(23rem, calc(100vw - 2rem)); }
    .ac-pop-notif .ac-n { display: block; padding: .6rem .8rem; border-radius: .7rem; text-decoration: none; }
    .ac-pop-notif .ac-n.is-new { background: var(--ac-accent-soft); }
    .ac-pop-notif .ac-n b { display: block; font-size: .88rem; }
    .ac-pop-notif .ac-n span { display: block; color: var(--ac-muted); font-size: .8rem; }
    .ac-content { width: 100%; max-width: 78rem; margin: 0 auto; padding: 1.75rem 1.5rem 3rem; }
    .ac-flash { margin-bottom: 1.1rem; padding: .85rem 1rem; border: 1px solid #BBE5C8; border-radius: .9rem; background: #E8F7EE; color: #17653A; font-weight: 600; }
    [data-ac-theme="dark"] .ac-flash { border-color: #1F5A3A; background: #12301F; color: #A8E6C1; }
    .ac-flash-bad { border-color: #F7C9C9; background: #FEF4F4; color: #8E1B12; }
    [data-ac-theme="dark"] .ac-flash-bad { border-color: #6B2A31; background: #2B1519; color: #FFB4B4; }
    .ac-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; margin-bottom: 1.4rem; }
    .ac-h { margin: 0; font-size: 1.6rem; font-weight: 800; line-height: 1.2; }
    .ac-sub { margin: .3rem 0 0; color: var(--ac-muted); }
    .ac-tools { display: flex; flex-wrap: wrap; align-items: center; gap: .6rem; }
    .ac-grid { display: grid; gap: 1rem; }
    .ac-g2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .ac-g3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .ac-g4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    .ac-g21 { grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); }
    .ac-card { padding: 1.25rem; border: 1px solid var(--ac-border); border-radius: 1.2rem; background: var(--ac-surface); box-shadow: var(--ac-shadow); min-width: 0; }
    .ac-card > h2, .ac-card > h3, .ac-card-h { margin: 0 0 .2rem; font-size: 1.02rem; font-weight: 800; }
    .ac-card .ac-sub { margin: 0 0 .9rem; font-size: .84rem; }
    .ac-card-top { display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: .8rem; }
    .ac-card-top h2, .ac-card-top h3 { margin: 0; font-size: 1.02rem; font-weight: 800; }
    .ac-more { font-size: .84rem; font-weight: 700; color: var(--ac-accent); text-decoration: none; }
    .ac-more:hover { text-decoration: underline; }
    .ac-kpi { display: grid; gap: .35rem; }
    .ac-kpi-top { display: flex; align-items: center; justify-content: space-between; gap: .5rem; color: var(--ac-muted); font-size: .85rem; font-weight: 700; }
    .ac-kpi-ic { display: inline-flex; align-items: center; justify-content: center; width: 2.5rem; height: 2.5rem; border-radius: .8rem; background: var(--ac-accent-soft); color: var(--ac-accent); }
    .ac-kpi-ic svg { width: 1.3rem; height: 1.3rem; }
    .ac-kpi-v { font-size: 1.85rem; font-weight: 800; line-height: 1.1; }
    .ac-kpi-foot { color: var(--ac-muted); font-size: .8rem; }
    .ac-hero { position: relative; overflow: hidden; margin-bottom: 1rem; padding: 1.6rem; border-radius: 1.4rem; background: linear-gradient(135deg, #0A2A8A, #0E1B3D); color: #fff; }
    .ac-hero::after { content: ""; position: absolute; width: 18rem; height: 18rem; top: -7rem; inset-inline-end: -5rem; border-radius: 50%; background: radial-gradient(circle, rgba(194, 161, 94, .35), transparent 70%); pointer-events: none; }
    .ac-hero h2 { position: relative; margin: 0; font-size: 1.5rem; font-weight: 800; }
    .ac-hero p { position: relative; margin: .4rem 0 0; max-width: 40rem; color: rgba(255, 255, 255, .8); }
    .ac-hero .ac-tools { position: relative; margin-top: 1rem; }
    .ac-btn { display: inline-flex; align-items: center; justify-content: center; gap: .45rem; min-height: 2.75rem; padding: .5rem 1.1rem; border: 1px solid transparent; border-radius: .85rem; font: inherit; font-size: .9rem; font-weight: 700; line-height: 1.2; text-decoration: none; cursor: pointer; transition: background .15s, border-color .15s, transform .15s; }
    .ac-btn svg { width: 1.1rem; height: 1.1rem; flex: none; }
    .ac-btn:disabled { opacity: .55; cursor: not-allowed; }
    .ac-primary { background: var(--ac-accent); color: #fff; }
    [data-ac-theme="dark"] .ac-primary { color: #0A0F1F; }
    .ac-primary:hover { transform: translateY(-1px); }
    .ac-gold { background: linear-gradient(135deg, #E8C878, #C2A15E); color: #0E1B3D; }
    .ac-ghost { background: var(--ac-surface); border-color: var(--ac-border); color: var(--ac-text); }
    .ac-ghost:hover { background: var(--ac-surface-2); border-color: var(--ac-accent); }
    .ac-hero .ac-ghost { background: rgba(255, 255, 255, .12); border-color: rgba(255, 255, 255, .3); color: #fff; }
    .ac-danger { background: #FEF4F4; border-color: #F7C9C9; color: #B42318; }
    .ac-danger:hover { background: #FBD9D9; }
    [data-ac-theme="dark"] .ac-danger { background: #3A1B1F; border-color: #6B2A31; color: #FF9E9E; }
    .ac-sm { min-height: 2.25rem; padding: .25rem .8rem; border-radius: .7rem; font-size: .82rem; }
    .ac-ic { display: inline-flex; align-items: center; justify-content: center; width: 2.25rem; height: 2.25rem; padding: 0; border: 1px solid var(--ac-border); border-radius: .7rem; background: var(--ac-surface); color: var(--ac-text); cursor: pointer; }
    .ac-ic svg { width: 1.1rem; height: 1.1rem; }
    .ac-ic:hover { border-color: var(--ac-accent); color: var(--ac-accent); }
    .ac-ic-danger { color: #B42318; background: #FEF4F4; border-color: #F7C9C9; }
    [data-ac-theme="dark"] .ac-ic-danger { color: #FF9E9E; background: #3A1B1F; border-color: #6B2A31; }
    .ac-icons { display: inline-flex; gap: .3rem; }
    .ac-tablewrap { overflow-x: auto; border: 1px solid var(--ac-border); border-radius: 1.1rem; background: var(--ac-surface); }
    .ac-table { width: 100%; border-collapse: collapse; font-size: .9rem; }
    .ac-table th { padding: .75rem 1rem; background: var(--ac-surface-2); color: var(--ac-muted); font-size: .75rem; font-weight: 800; letter-spacing: .04em; text-align: start; text-transform: uppercase; white-space: nowrap; }
    .ac-table td { padding: .8rem 1rem; border-top: 1px solid var(--ac-border); vertical-align: middle; }
    .ac-table .ac-end { text-align: end; white-space: nowrap; }
    .ac-nowrap { white-space: nowrap; }
    .ac-muted { color: var(--ac-muted); }
    .ac-pill { display: inline-flex; align-items: center; padding: .12rem .65rem; border-radius: 999px; font-size: .75rem; font-weight: 800; white-space: nowrap; }
    .ac-p-ok { background: #E8F7EE; color: #17653A; } .ac-p-bad { background: #FEECEC; color: #B42318; } .ac-p-warn { background: #FFF4D6; color: #8A5A00; } .ac-p-info { background: #E6EEFF; color: #1B3FCF; } .ac-p-mute { background: var(--ac-surface-2); color: var(--ac-muted); } .ac-p-vio { background: #EFE8FF; color: #5B2FC4; }
    [data-ac-theme="dark"] .ac-p-ok { background: #12301F; color: #A8E6C1; } [data-ac-theme="dark"] .ac-p-bad { background: #3A1B1F; color: #FF9E9E; } [data-ac-theme="dark"] .ac-p-warn { background: #3A2F10; color: #FFD27A; } [data-ac-theme="dark"] .ac-p-info { background: #1B2650; color: #9DB5FF; } [data-ac-theme="dark"] .ac-p-vio { background: #2A1F55; color: #C9B6FF; }
    .ac-form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .9rem 1rem; align-items: start; }
    .ac-form .ac-wide { grid-column: 1 / -1; }
    .ac-field { display: grid; gap: .3rem; min-width: 0; }
    .ac-field label { font-size: .84rem; font-weight: 700; }
    .ac-input, .ac-select, .ac-textarea { width: 100%; min-height: 2.75rem; padding: .55rem .8rem; border: 1px solid var(--ac-border); border-radius: .8rem; background: var(--ac-surface); color: var(--ac-text); font: inherit; font-size: .92rem; line-height: 1.4; }
    .ac-input, .ac-select { height: 2.75rem; -webkit-appearance: none; appearance: none; }
    .ac-input[type=file] { height: auto; padding: .55rem .8rem; }
    .ac-select { padding-inline-end: 2.2rem; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1.5 6 6.5l5-5' fill='none' stroke='%236B7690' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right .85rem center; }
    [dir=rtl] .ac-select { background-position: left .85rem center; }
    .ac-textarea { min-height: 7rem; resize: vertical; }
    .ac-input:focus, .ac-select:focus, .ac-textarea:focus { outline: 3px solid color-mix(in srgb, var(--ac-accent) 30%, transparent); border-color: var(--ac-accent); }
    .ac-hint { font-size: .78rem; color: var(--ac-muted); }
    .ac-err { font-size: .8rem; color: #B42318; font-weight: 600; }
    [data-ac-theme="dark"] .ac-err { color: #FF9E9E; }
    .ac-form-foot { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: .6rem; margin-top: 1.1rem; }
    .ac-filters { display: flex; flex-wrap: wrap; align-items: center; gap: .6rem; margin-bottom: 1rem; }
    .ac-filters .ac-input { max-width: 22rem; }
    .ac-filters .ac-select { width: auto; min-width: 11rem; }
    .ac-empty { padding: 2rem 1rem; text-align: center; color: var(--ac-muted); }
    .ac-empty svg { display: block; width: 2.6rem; height: 2.6rem; margin: 0 auto .6rem; opacity: .5; }
    .ac-list { display: grid; margin: 0; padding: 0; list-style: none; }
    .ac-list > li { display: flex; align-items: center; gap: .8rem; padding: .75rem 0; border-top: 1px solid var(--ac-border); }
    .ac-list > li:first-child { border-top: 0; }
    .ac-list .ac-grow { flex: 1 1 auto; min-width: 0; }
    .ac-list .ac-grow b, .ac-list .ac-grow span { display: block; overflow: hidden; text-overflow: ellipsis; }
    .ac-list .ac-grow span { color: var(--ac-muted); font-size: .84rem; }
    .ac-tile { display: flex; align-items: center; gap: .85rem; padding: 1rem; border: 1px solid var(--ac-border); border-radius: 1rem; background: var(--ac-surface); text-decoration: none; transition: border-color .15s, transform .15s, box-shadow .15s; }
    .ac-tile:hover { border-color: var(--ac-gold); transform: translateY(-2px); box-shadow: var(--ac-shadow); }
    .ac-tile-ic { display: inline-flex; flex: none; align-items: center; justify-content: center; width: 2.8rem; height: 2.8rem; border-radius: .9rem; background: var(--ac-accent-soft); color: var(--ac-accent); }
    .ac-tile-ic svg { width: 1.4rem; height: 1.4rem; }
    .ac-tile b { display: block; line-height: 1.25; }
    .ac-tile span { display: block; color: var(--ac-muted); font-size: .82rem; }
    .ac-chips { display: flex; flex-wrap: wrap; gap: .4rem; }
    .ac-chip { display: inline-flex; align-items: center; padding: .25rem .7rem; border: 1px solid var(--ac-border); border-radius: 999px; background: var(--ac-surface); color: var(--ac-text); font-size: .8rem; font-weight: 700; text-decoration: none; }
    .ac-chip:hover, .ac-chip.is-on { border-color: var(--ac-accent); background: var(--ac-accent-soft); color: var(--ac-accent); }
    .ac-stars { color: #E0A800; letter-spacing: .08em; white-space: nowrap; }
    .ac-bars { display: flex; align-items: flex-end; gap: .5rem; height: 9rem; padding-top: .5rem; }
    .ac-bar { flex: 1; display: grid; justify-items: center; align-content: end; gap: .3rem; height: 100%; font-size: .72rem; color: var(--ac-muted); }
    .ac-bar i { display: block; width: 100%; max-width: 2.4rem; min-height: 3px; border-radius: .45rem .45rem .15rem .15rem; background: linear-gradient(180deg, var(--ac-accent), color-mix(in srgb, var(--ac-accent) 55%, transparent)); }
    .ac-photo { display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; }
    .ac-photo .ac-avatar { width: 5rem; height: 5rem; font-size: 1.8rem; }
    .ac-gallery { display: grid; grid-template-columns: repeat(auto-fill, minmax(11rem, 1fr)); gap: .9rem; }
    .ac-shot { position: relative; overflow: hidden; border: 1px solid var(--ac-border); border-radius: 1rem; background: var(--ac-surface-2); }
    .ac-shot img { display: block; width: 100%; aspect-ratio: 4 / 3; object-fit: cover; }
    .ac-shot figcaption { padding: .5rem .7rem; font-size: .8rem; color: var(--ac-muted); }
    .ac-shot form { position: absolute; top: .4rem; inset-inline-end: .4rem; }
    .ac-notice { display: flex; gap: .8rem; align-items: flex-start; padding: 1rem 1.1rem; border: 1px solid #F2DDA6; border-radius: 1rem; background: #FFF9E8; color: #6B4600; margin-bottom: 1rem; }
    [data-ac-theme="dark"] .ac-notice { border-color: #6B5320; background: #3A2F10; color: #FFD27A; }
    .ac-notice svg { width: 1.4rem; height: 1.4rem; flex: none; }
    .ac-n-row { display: flex; gap: .8rem; padding: .9rem 0; border-top: 1px solid var(--ac-border); }
    .ac-n-row:first-child { border-top: 0; }
    .ac-n-row.is-new .ac-n-title::before { content: ""; display: inline-block; width: .55rem; height: .55rem; margin-inline-end: .45rem; border-radius: 50%; background: #E5484D; }
    .ac-n-title { font-weight: 800; }
    .ac-pager { margin-top: 1rem; }
    .ac-pager nav > div:first-child { display: none; }

    [hidden] { display: none !important; }
    .ac-grow { flex: 1 1 auto; min-width: 0; }
    .ac-pg { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: .35rem; margin-top: 1rem; }
    .ac-pg a, .ac-pg span { display: inline-flex; align-items: center; justify-content: center; min-width: 2.25rem; height: 2.25rem; padding: 0 .65rem; border: 1px solid var(--ac-border); border-radius: .7rem; background: var(--ac-surface); color: var(--ac-text); font-size: .85rem; font-weight: 700; text-decoration: none; }
    .ac-pg a:hover { border-color: var(--ac-accent); color: var(--ac-accent); }
    .ac-pg .is-on { background: var(--ac-accent); border-color: var(--ac-accent); color: #fff; }
    .ac-pg .is-off { opacity: .45; }
    .ac-rate { display: inline-flex; flex-direction: row-reverse; justify-content: flex-end; gap: .15rem; }
    .ac-rate input { position: absolute; opacity: 0; pointer-events: none; }
    .ac-rate label { font-size: 1.6rem; line-height: 1; color: var(--ac-border); cursor: pointer; }
    .ac-rate input:checked ~ label, .ac-rate label:hover, .ac-rate label:hover ~ label { color: #E0A800; }
    .ac-rate input:focus-visible + label { outline: 2px solid var(--ac-accent); border-radius: .3rem; }
    .ac-cat { display: grid; gap: .6rem; }
    .ac-cat-sub { display: flex; flex-wrap: wrap; gap: .35rem; }
    .ac-inline { display: inline; }
    .ac-pro { display: flex; align-items: center; gap: .9rem; }
    .ac-pro .ac-avatar { width: 3.4rem; height: 3.4rem; font-size: 1.2rem; flex: none; }
    .ac-pro b { display: block; }
    .ac-pro span { color: var(--ac-muted); font-size: .84rem; }
    .ac-meter { height: .5rem; border-radius: 999px; background: var(--ac-surface-2); overflow: hidden; }
    .ac-meter i { display: block; height: 100%; border-radius: 999px; background: var(--ac-accent); }
    .ac-faq details { border-top: 1px solid var(--ac-border); padding: .8rem 0; }
    .ac-faq details:first-of-type { border-top: 0; }
    .ac-faq summary { cursor: pointer; font-weight: 700; }
    .ac-faq p { margin: .5rem 0 0; color: var(--ac-muted); line-height: 1.6; }
    .ac-hero .ac-btn.ac-gold { color: #0E1B3D; }
    .ac-scrim { display: none; }
    .ac-burger { display: none; }
    @media (max-width: 1100px) { .ac-g4 { grid-template-columns: repeat(2, minmax(0, 1fr)); } .ac-g3, .ac-g21 { grid-template-columns: minmax(0, 1fr); } }
    @media (max-width: 860px) {
        .ac-shell, .ac-shell.is-collapsed { grid-template-columns: minmax(0, 1fr); }
        .ac-side { position: fixed; inset-block: 0; inset-inline-start: 0; width: 17rem; transform: translateX(-102%); transition: transform .2s; }
        [dir=rtl] .ac-side { transform: translateX(102%); }
        .ac-shell.is-open .ac-side { transform: none; }
        .ac-shell.is-open .ac-scrim { display: block; position: fixed; inset: 0; z-index: 55; background: rgba(5, 10, 30, .55); }
        .ac-shell.is-collapsed .ac-brand b, .ac-shell.is-collapsed .ac-link span:not(.ac-badge), .ac-shell.is-collapsed .ac-nav-title, .ac-shell.is-collapsed .ac-side-foot { display: revert; }
        .ac-shell.is-collapsed .ac-link { justify-content: flex-start; padding: 0 .8rem; }
        .ac-collapse { display: none; }
        .ac-burger { display: inline-flex; }
        .ac-top { padding-inline: 1rem; }
        .ac-content { padding: 1.25rem 1rem 3rem; }
        .ac-user .ac-user-name, .ac-lang-name { display: none; }
    }
    @media (max-width: 640px) { .ac-g2, .ac-g4, .ac-form { grid-template-columns: minmax(0, 1fr); } .ac-hero h2 { font-size: 1.25rem; } }
    /* Icon safety net: every icon is small unless a rule above says otherwise. */
    :where(.ac-shell) svg:not([width]) { width: 1.15rem; height: 1.15rem; flex: none; }
    .ac-pop a svg, .ac-pop button.ac-item svg { width: 1.15rem; height: 1.15rem; flex: none; color: var(--ac-muted); }
    .ac-pop form { margin: 0; }
    .ac-hint { display: flex; align-items: center; gap: .5rem; }
    .ac-hint svg { width: 1.1rem; height: 1.1rem; flex: none; }
    .ac-empty svg { width: 2rem; height: 2rem; }
    /* Properties inside the dashboard */
    .ac-prop { display: grid; grid-template-columns: 8.5rem minmax(0, 1fr) auto; gap: 1rem; align-items: center; padding: .9rem; margin-bottom: .8rem; }
    .ac-prop-img { width: 8.5rem; height: 6rem; border-radius: .8rem; overflow: hidden; background: var(--ac-surface-2); display: grid; place-items: center; color: var(--ac-muted); }
    .ac-prop-img img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .ac-prop-img svg { width: 2rem; height: 2rem; opacity: .5; }
    .ac-prop-body { min-width: 0; }
    .ac-prop-body h3 { margin: 0 0 .25rem; font-size: 1rem; overflow-wrap: anywhere; }
    .ac-prop-meta { display: flex; flex-wrap: wrap; gap: .4rem .9rem; color: var(--ac-muted); font-size: .85rem; }
    .ac-prop-actions { display: flex; gap: .4rem; flex-wrap: wrap; justify-content: flex-end; }
    @media (max-width: 760px) { .ac-prop { grid-template-columns: 6rem minmax(0, 1fr); } .ac-prop-img { width: 6rem; height: 5rem; } .ac-prop-actions { grid-column: 1 / -1; justify-content: flex-start; } }
    /* Buttons: explicit colours so links styled as buttons never inherit the page colour. */
    a.ac-btn.ac-primary, button.ac-btn.ac-primary { background: var(--ac-accent); color: #fff; }
    [data-ac-theme="dark"] a.ac-btn.ac-primary, [data-ac-theme="dark"] button.ac-btn.ac-primary { color: #0A0F1F; }
    a.ac-btn.ac-gold, button.ac-btn.ac-gold { color: #0E1B3D; }
    a.ac-btn.ac-ghost, button.ac-btn.ac-ghost { color: var(--ac-text); }
    .ac-hero a.ac-btn.ac-ghost { color: #fff; }
    .ac-btn.ac-primary { box-shadow: 0 6px 16px color-mix(in srgb, var(--ac-accent) 28%, transparent); }
    .ac-btn.ac-primary:hover { filter: brightness(1.08); }
    /* Mission form */
    .ac-sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
    .ac-mrow { display: flex; align-items: center; gap: .8rem; }
    .ac-mthumb { flex: none; width: 3.4rem; height: 3.4rem; border-radius: .8rem; overflow: hidden; background: var(--ac-surface-2); border: 1px solid var(--ac-border); display: grid; place-items: center; color: var(--ac-muted); }
    .ac-mthumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .ac-mform { padding: 1.5rem; }
    .ac-fsec { padding: 1.25rem 0; border-top: 1px solid var(--ac-border); }
    .ac-fsec:first-of-type { border-top: 0; padding-top: .4rem; }
    .ac-fsec-h { display: flex; align-items: flex-start; gap: .8rem; margin-bottom: 1rem; }
    .ac-fsec-h h3 { margin: 0; font-size: .98rem; font-weight: 800; }
    .ac-fsec-h p { margin: .15rem 0 0; font-size: .8rem; color: var(--ac-muted); }
    .ac-fsec-n { flex: none; display: grid; place-items: center; width: 1.8rem; height: 1.8rem; border-radius: 50%; background: var(--ac-accent-soft); color: var(--ac-accent); font-size: .85rem; font-weight: 800; }
    .ac-drop { position: relative; display: grid; place-items: center; width: 100%; max-width: 28rem; aspect-ratio: 16 / 9; border: 2px dashed var(--ac-border); border-radius: 1rem; background: var(--ac-surface-2); color: var(--ac-muted); cursor: pointer; overflow: hidden; transition: border-color .15s, background .15s; }
    .ac-drop:hover, .ac-sr:focus-visible + .ac-drop { border-color: var(--ac-accent); background: var(--ac-accent-soft); }
    .ac-drop img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .ac-drop img[hidden], .ac-drop-msg[hidden], .ac-drop-change[hidden] { display: none; }
    .ac-drop-msg { display: grid; justify-items: center; gap: .25rem; text-align: center; }
    .ac-drop-msg svg { width: 2rem; height: 2rem; opacity: .6; }
    .ac-drop-msg b { color: var(--ac-text); font-size: .9rem; }
    .ac-drop-msg small { font-size: .75rem; }
    .ac-drop-change { position: absolute; inset-inline-end: .6rem; bottom: .6rem; display: inline-flex; align-items: center; gap: .35rem; padding: .35rem .75rem; border-radius: 999px; background: rgba(14, 27, 61, .78); color: #fff; font-size: .78rem; font-weight: 700; }
    .ac-drop-change svg { width: 1rem; height: 1rem; }
    .ac-cover { display: grid; gap: .6rem; justify-items: start; }
    .ac-check { display: inline-flex; align-items: center; gap: .5rem; font-size: .85rem; font-weight: 600; cursor: pointer; }
    .ac-seg { display: inline-flex; flex-wrap: wrap; padding: .25rem; gap: .25rem; border: 1px solid var(--ac-border); border-radius: .95rem; background: var(--ac-surface-2); }
    .ac-seg-o { position: relative; cursor: pointer; }
    .ac-seg-o input { position: absolute; opacity: 0; inset: 0; cursor: pointer; }
    .ac-seg-o span { display: block; padding: .5rem 1rem; border-radius: .7rem; font-size: .88rem; font-weight: 700; color: var(--ac-muted); transition: background .15s, color .15s; }
    .ac-seg-o input:checked + span { background: var(--ac-accent); color: #fff; box-shadow: 0 4px 12px color-mix(in srgb, var(--ac-accent) 30%, transparent); }
    [data-ac-theme="dark"] .ac-seg-o input:checked + span { color: #0A0F1F; }
    .ac-seg-o input:focus-visible + span { outline: 3px solid var(--ac-gold); outline-offset: 2px; }
    .ac-affix { position: relative; }
    .ac-affix .ac-input { padding-inline-end: 3.4rem; }
    .ac-affix span { position: absolute; inset-inline-end: 0; top: 0; bottom: 0; display: grid; place-items: center; padding-inline: .9rem; border-inline-start: 1px solid var(--ac-border); color: var(--ac-muted); font-size: .82rem; font-weight: 800; pointer-events: none; }
    #price-field[hidden] { display: none; }
    .ac-mfoot { margin-top: 0; padding-top: 1.1rem; border-top: 1px solid var(--ac-border); }
    @media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
</style>

{{-- Shared page kit for the public site: scroll animations + section styles. Included once, in <head>. --}}
<style>
    /* ---------- Scroll reveal (only active when JS runs and motion is allowed) ---------- */
    .js-motion [data-reveal] { opacity: 0; transition: opacity .75s cubic-bezier(.2,.7,.2,1), transform .75s cubic-bezier(.2,.7,.2,1); transition-delay: var(--rd, 0ms); will-change: opacity, transform; }
    .js-motion [data-reveal="up"], .js-motion [data-reveal=""] { transform: translateY(30px); }
    .js-motion [data-reveal="start"] { transform: translateX(-40px); }
    .js-motion [data-reveal="end"] { transform: translateX(40px); }
    .js-motion[dir="rtl"] [data-reveal="start"] { transform: translateX(40px); }
    .js-motion[dir="rtl"] [data-reveal="end"] { transform: translateX(-40px); }
    .js-motion [data-reveal="zoom"] { transform: scale(.88); }
    .js-motion [data-reveal].is-in { opacity: 1; transform: none; }

    /* ---------- Page kit ---------- */
    .pg-wrap { max-width: 80rem; margin-inline: auto; padding-inline: 1rem; }
    @media (min-width: 640px) { .pg-wrap { padding-inline: 1.5rem; } }
    @media (min-width: 1024px) { .pg-wrap { padding-inline: 2rem; } }
    .pg-section { padding: 4rem 0; }
    .pg-section--soft { background: #F5F6FA; }
    .pg-head { max-width: 42rem; margin: 0 auto 2.75rem; text-align: center; }
    .pg-eyebrow { display: inline-block; padding: .35rem .95rem; border-radius: 999px; background: #FBF3E3; color: #8A6A1F; font-size: .875rem; font-weight: 700; }
    .pg-h2 { margin-top: .9rem; font-size: 1.9rem; line-height: 1.2; font-weight: 800; color: #0E1B3D; }
    @media (min-width: 768px) { .pg-h2 { font-size: 2.4rem; } }
    .pg-lead { margin-top: .9rem; font-size: 1.05rem; line-height: 1.7; color: #6B7690; }
    .pg-grid { display: grid; gap: 1.25rem; }
    .pg-grid--2 { grid-template-columns: repeat(auto-fit, minmax(min(100%, 20rem), 1fr)); }
    .pg-grid--3 { grid-template-columns: repeat(auto-fit, minmax(min(100%, 16rem), 1fr)); }
    .pg-grid--4 { grid-template-columns: repeat(auto-fit, minmax(min(100%, 13.5rem), 1fr)); }
    .pg-card { height: 100%; padding: 1.5rem; background: #fff; border: 1px solid #E3E8F3; border-radius: 1.5rem; box-shadow: 0 6px 20px rgba(20,40,100,.05); transition: transform .25s, box-shadow .25s, border-color .25s; }
    .pg-card:hover { transform: translateY(-4px); box-shadow: 0 18px 40px rgba(20,40,100,.12); border-color: #C2A15E; }
    .pg-icon { display: inline-flex; width: 3.25rem; height: 3.25rem; align-items: center; justify-content: center; border-radius: 1rem; background: #FBF3E3; color: #8A6A1F; transition: transform .3s; }
    .pg-card:hover .pg-icon { transform: rotate(-6deg) scale(1.08); }
    .pg-card h3 { margin-top: 1rem; font-size: 1.15rem; font-weight: 800; color: #0E1B3D; }
    .pg-card p { margin-top: .5rem; line-height: 1.65; color: #6B7690; }

    /* Closing call-to-action band (light) */
    .pg-cta { position: relative; overflow: hidden; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1.5rem; padding: 2.5rem 2rem; border-radius: 2rem; background: linear-gradient(135deg, #FBF3E3 0%, #F1F4FC 100%); border: 1px solid #E8DFC9; }
    @media (min-width: 768px) { .pg-cta { padding: 3rem 3.5rem; } }
    .pg-cta::before { content: ""; position: absolute; width: 16rem; height: 16rem; border-radius: 50%; background: #fff; opacity: .55; inset-inline-end: -5rem; top: -7rem; animation: pg-float 9s ease-in-out infinite; }
    .pg-cta > * { position: relative; }
    .pg-cta h2 { font-size: 1.7rem; line-height: 1.25; font-weight: 800; color: #0E1B3D; }
    @media (min-width: 768px) { .pg-cta h2 { font-size: 2.1rem; } }
    .pg-cta p { margin-top: .6rem; max-width: 34rem; color: #6B7690; }
    .pg-cta-actions { display: flex; flex-wrap: wrap; gap: .75rem; }

    @keyframes pg-float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-14px); } }
    @keyframes pg-in { to { opacity: 1; transform: none; } }

    .hiw-svg { display: block; width: 100%; height: 100%; }

    /* ---------- Timeline (How it works) ---------- */
    .tl { position: relative; list-style: none; margin: 0; padding: 0; --p: 0; }
    .tl-line { position: absolute; top: 1.5rem; bottom: 1.5rem; inset-inline-start: calc(1.5rem - 2px); width: 4px; border-radius: 2px; background: #E3E8F3; overflow: hidden; }
    .tl-fill { display: block; width: 100%; height: 100%; background: linear-gradient(180deg, #C2A15E, #021F94); }
    .js-motion .tl-fill { height: calc(var(--p, 0) * 100%); }
    .tl-item { position: relative; display: grid; gap: 1.25rem; padding-inline-start: 4.5rem; margin-bottom: 3.5rem; }
    .tl-item:last-child { margin-bottom: 0; }
    .tl-dot { position: absolute; inset-inline-start: 0; top: 0; display: inline-flex; width: 3rem; height: 3rem; align-items: center; justify-content: center; border-radius: 50%; background: #021F94; color: #C2A15E; font-weight: 800; font-size: 1.15rem; box-shadow: 0 0 0 6px #fff; z-index: 1; }
    .tl-step { font-size: .85rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; color: #8A6A1F; }
    .tl-copy h3 { margin-top: .4rem; font-size: 1.5rem; line-height: 1.25; font-weight: 800; color: #0E1B3D; }
    .tl-copy p:last-child { margin-top: .75rem; max-width: 28rem; line-height: 1.7; color: #6B7690; font-size: 1.05rem; }
    .tl-art { aspect-ratio: 640 / 394; padding: 1.25rem; border-radius: 2rem; background: #FBF3E3; box-shadow: 0 14px 40px rgba(20,40,100,.08); transition: transform .35s; }
    .tl-art:hover { transform: scale(1.02); }
    @media (min-width: 900px) {
        .tl-line { inset-inline-start: auto; left: 50%; transform: translateX(-50%); }
        .tl-item { grid-template-columns: 1fr 4rem 1fr; align-items: center; gap: 1.5rem; padding-inline-start: 0; margin-bottom: 5rem; }
        .tl-dot { position: static; grid-column: 2; grid-row: 1; justify-self: center; }
        .tl-copy { grid-column: 1; grid-row: 1; }
        .tl-art { grid-column: 3; grid-row: 1; }
        .tl-item:nth-of-type(even) .tl-copy { grid-column: 3; }
        .tl-item:nth-of-type(even) .tl-art { grid-column: 1; }
    }

    /* ---------- Stepper (booking stages / joining steps) ---------- */
    .stp { position: relative; --n: 4; }
    .stp-list { position: relative; display: grid; gap: 1.5rem; list-style: none; margin: 0; padding: 0; }
    .stp-track { display: none; }
    @media (min-width: 768px) {
        .stp-list { grid-template-columns: repeat(var(--n), 1fr); }
        .stp-track { display: block; position: absolute; top: 1.5rem; height: 4px; border-radius: 2px; background: #E3E8F3; inset-inline: calc(50% / var(--n)); overflow: hidden; }
    }
    .stp-fill { display: block; height: 100%; width: 100%; background: linear-gradient(90deg, #C2A15E, #021F94); transform-origin: left center; transition: transform 1s linear; }
    [dir="rtl"] .stp-fill { transform-origin: right center; }
    .stp-item { position: relative; display: grid; grid-template-columns: 3rem 1fr; column-gap: 1rem; align-items: start; }
    .stp-item > div { grid-column: 2; }
    .stp-badge { grid-row: 1 / span 2; display: inline-flex; width: 3rem; height: 3rem; align-items: center; justify-content: center; border-radius: 50%; background: #021F94; color: #C2A15E; font-weight: 800; box-shadow: 0 0 0 6px #fff; z-index: 1; transition: background .4s, color .4s, transform .4s; }
    .stp-item h3 { font-size: 1.1rem; font-weight: 800; color: #0E1B3D; }
    .stp-item p { margin-top: .35rem; color: #6B7690; line-height: 1.6; }
    @media (min-width: 768px) {
        .stp-item { display: block; text-align: center; }
        .stp-badge { margin-bottom: 1rem; }
    }
    .js-motion .stp:not(.is-run) .stp-fill { transform: scaleX(0); }
    .js-motion .stp .stp-badge { background: #EEF1F7; color: #6B7690; transform: scale(.9); }
    .js-motion .stp .stp-item.is-on .stp-badge { background: #021F94; color: #C2A15E; transform: scale(1); }
    .js-motion .stp .stp-item h3, .js-motion .stp .stp-item p { opacity: .45; transition: opacity .5s; }
    .js-motion .stp .stp-item.is-on h3, .js-motion .stp .stp-item.is-on p { opacity: 1; }

    /* ---------- FAQ accordion ---------- */
    .faq-item { background: #fff; border: 1px solid #E3E8F3; border-radius: 1.25rem; transition: border-color .25s, box-shadow .25s; }
    .faq-item + .faq-item { margin-top: .85rem; }
    .faq-item[open] { border-color: #C2A15E; box-shadow: 0 10px 30px rgba(20,40,100,.08); }
    .faq-item summary { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1.1rem 1.4rem; cursor: pointer; list-style: none; font-weight: 800; color: #0E1B3D; }
    .faq-item summary::-webkit-details-marker { display: none; }
    .faq-item summary svg { flex: none; transform: rotate(90deg); transition: transform .3s; color: #8A6A1F; }
    .faq-item[open] summary svg { transform: rotate(-90deg); }
    .faq-body { padding: 0 1.4rem 1.2rem; color: #6B7690; line-height: 1.7; animation: pg-in .4s ease both; opacity: 0; transform: translateY(-6px); }
    .faq-item summary:focus-visible { outline: 3px solid rgba(194,161,94,.5); outline-offset: 2px; border-radius: 1rem; }

    /* ---------- Stats ---------- */
    .pg-stats { display: grid; gap: 1.25rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 14rem), 1fr)); }
    .pg-stat { text-align: center; padding: 2rem 1.25rem; border-radius: 1.5rem; background: #fff; border: 1px solid #E3E8F3; }
    .pg-stat strong { display: block; font-size: 3.2rem; line-height: 1; font-weight: 800; color: #021F94; }
    .pg-stat span { display: block; margin-top: .75rem; color: #6B7690; }

    /* ---------- Chips ---------- */
    .pg-chips { display: flex; flex-wrap: wrap; justify-content: center; gap: .6rem; }
    .pg-chip { padding: .55rem 1.1rem; border-radius: 999px; background: #fff; border: 1px solid #E3E8F3; font-weight: 700; color: #0E1B3D; transition: transform .2s, background .2s, border-color .2s; }
    .pg-chip:hover { transform: translateY(-2px); background: #FBF3E3; border-color: #C2A15E; }

    @media (prefers-reduced-motion: reduce) {
        .pg-card, .pg-icon, .tl-art, .pg-chip, .stp-fill, .stp-badge { transition: none; }
        .pg-cta::before { animation: none; }
        .faq-body { animation: none; opacity: 1; transform: none; }
    }
</style>
<script>
(function () {
    var root = document.documentElement;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduce || !('IntersectionObserver' in window)) return;
    root.classList.add('js-motion');

    document.addEventListener('DOMContentLoaded', function () {
        // 1) Reveal on scroll
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
        [].forEach.call(document.querySelectorAll('[data-reveal]'), function (el) { io.observe(el); });

        // 2) Counters
        var co = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (!e.isIntersecting) return;
                co.unobserve(e.target);
                var el = e.target, end = parseInt(el.getAttribute('data-count'), 10) || 0, t0 = null, dur = 1400;
                function step(t) {
                    if (t0 === null) t0 = t;
                    var p = Math.min((t - t0) / dur, 1), eased = 1 - Math.pow(1 - p, 3);
                    el.textContent = Math.round(end * eased);
                    if (p < 1) requestAnimationFrame(step);
                }
                el.textContent = '0';
                requestAnimationFrame(step);
            });
        }, { threshold: 0.4 });
        [].forEach.call(document.querySelectorAll('[data-count]'), function (el) { co.observe(el); });

        // 3) Steppers: stages light up one after another
        var so = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (!e.isIntersecting) return;
                so.unobserve(e.target);
                var box = e.target, items = [].slice.call(box.querySelectorAll('.stp-item'));
                box.classList.add('is-run');
                items.forEach(function (it, i) { setTimeout(function () { it.classList.add('is-on'); }, i * 900); });
            });
        }, { threshold: 0.35 });
        [].forEach.call(document.querySelectorAll('[data-stepper]'), function (el) { so.observe(el); });

        // 4) Timeline line follows the scroll
        var tls = [].slice.call(document.querySelectorAll('[data-timeline]'));
        if (tls.length) {
            var ticking = false;
            function update() {
                tls.forEach(function (tl) {
                    var r = tl.getBoundingClientRect(), p = (window.innerHeight * 0.6 - r.top) / r.height;
                    tl.style.setProperty('--p', Math.max(0, Math.min(1, p)).toFixed(3));
                });
                ticking = false;
            }
            window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
            window.addEventListener('resize', update);
            update();
        }
    });
})();
</script>

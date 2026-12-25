{{--
    Partial animasi bersama: Lenis (smooth scroll) + GSAP + ScrollTrigger.

    Cara pakai di halaman mana pun:
        @push('scripts')
            @include('partials.motion')
        @endpush

    Atribut yang dikenali:
        data-split     -> judul muncul per kata saat discroll
        data-reveal    -> fade-up bertahap saat masuk layar
        data-bar       -> bar terisi dari 0
        data-count="N" -> angka count-up ke N
        data-parallax="px" -> parallax (trigger = elemen induk)
--}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.1.20/dist/lenis.min.js"></script>

<style>
    [data-split]:not(.is-split) { visibility: hidden; }
    .split-word { display: inline-block; overflow: hidden; vertical-align: top; padding-bottom: .12em; margin-bottom: -.12em; }
    .split-inner { display: inline-block; will-change: transform; }
    .glass-chip { backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (window.__motionInit) return;
        window.__motionInit = true;

        const splitEls = document.querySelectorAll('[data-split]');
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (typeof gsap === 'undefined' || typeof ScrollTrigger === 'undefined' || reduceMotion) {
            splitEls.forEach(function (el) { el.classList.add('is-split'); });

            // FALLBACK: pastikan elemen reveal tetap terlihat kalau GSAP gagal load
            document.querySelectorAll('[data-reveal]').forEach(function (el) {
                el.style.opacity = '1';
                el.style.transform = 'none';
            });

            return;
        }

        gsap.registerPlugin(ScrollTrigger);

        // --- Smooth scroll (Lenis) ---
        if (typeof Lenis !== 'undefined' && !window.lenis) {
            const lenis = new Lenis({ duration: 1.15, smoothWheel: true });
            lenis.on('scroll', ScrollTrigger.update);
            // Berputar hanya selama bergulir, sama dengan resources/js/gerak.js.
            const gulirKe = lenis.scrollTo.bind(lenis);
            let bangun = false;
            const putar = function (waktu) {
                lenis.raf(waktu);
                bangun = lenis.isScrolling === 'smooth';
                if (bangun) requestAnimationFrame(putar);
            };
            lenis.scrollTo = function (tujuan, opsi) {
                gulirKe(tujuan, opsi);
                if (bangun) return;
                bangun = true;
                lenis.time = 0;
                requestAnimationFrame(putar);
            };
            window.lenis = lenis;
        }

        // --- Judul muncul per kata ---
        splitEls.forEach(function (el) {
            const text = el.textContent.trim().replace(/\s+/g, ' ');
            el.setAttribute('aria-label', text);
            el.textContent = '';

            text.split(' ').forEach(function (word, i, arr) {
                const outer = document.createElement('span');
                outer.className = 'split-word';
                outer.setAttribute('aria-hidden', 'true');
                const inner = document.createElement('span');
                inner.className = 'split-inner';
                inner.textContent = word;
                outer.appendChild(inner);
                el.appendChild(outer);
                if (i < arr.length - 1) el.appendChild(document.createTextNode(' '));
            });

            el.classList.add('is-split');
            const words = el.querySelectorAll('.split-inner');
            gsap.set(words, { yPercent: 115, rotate: 4 });

            gsap.to(words, {
                yPercent: 0, rotate: 0, duration: 0.9, ease: 'power4.out', stagger: 0.07,
                scrollTrigger: { trigger: el, start: 'top 88%', toggleActions: 'play none none none' }
            });
        });

        // --- Fade-up bertahap ---
        gsap.set('[data-reveal]', { y: 40, opacity: 0 });
        ScrollTrigger.batch('[data-reveal]', {
            start: 'top 92%',
            onEnter: function (batch) {
                gsap.to(batch, { y: 0, opacity: 1, duration: 0.8, ease: 'power3.out', stagger: 0.1, overwrite: true });
            }
        });

        // --- Bar terisi dari 0 ---
        document.querySelectorAll('[data-bar]').forEach(function (bar) {
            gsap.from(bar, {
                width: 0, duration: 1.2, ease: 'power3.out',
                scrollTrigger: { trigger: bar, start: 'top 95%' }
            });
        });

        // --- Count-up ---
        document.querySelectorAll('[data-count]').forEach(function (el) {
            const target = parseInt(el.dataset.count, 10) || 0;
            const obj = { v: 0 };
            gsap.to(obj, {
                v: target, duration: 1.4, ease: 'power2.out',
                onUpdate: function () { el.textContent = Math.round(obj.v); },
                scrollTrigger: { trigger: el, start: 'top 95%', once: true }
            });
        });

        // --- Parallax ---
        document.querySelectorAll('[data-parallax]').forEach(function (el) {
            gsap.to(el, {
                y: parseFloat(el.dataset.parallax), ease: 'none',
                scrollTrigger: { trigger: el.parentElement, start: 'top top', end: 'bottom top', scrub: true }
            });
        });

        window.addEventListener('load', function () { ScrollTrigger.refresh(); });
    });
</script>
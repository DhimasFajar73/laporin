{{--
    Pencarian langsung (live search) untuk semua form GET yang memiliki
    input[name="search"].

    Cara kerja:
    - Mengetik pada kolom search atau mengubah filter akan mengambil hasil
      terbaru lewat fetch tanpa reload halaman.
    - Bagian yang diperbarui adalah <section> terdekat yang memuat form
      (toolbar + tabel + pagination), sehingga hasil langsung muncul.
    - Fokus dan posisi kursor pada kolom search tetap dipertahankan.
    - Jika fetch gagal, halaman dimuat ulang secara normal sebagai fallback.
--}}
<script>
(function () {
    'use strict';

    const DEBOUNCE_MS = 300;
    const timers = new WeakMap();
    const controllers = new WeakMap();

    function isLiveForm(form) {
        if (!form || form.tagName !== 'FORM') return false;
        if (form.hasAttribute('data-live-search-off')) return false;
        if ((form.getAttribute('method') || 'get').toLowerCase() !== 'get') return false;

        return !!form.querySelector('input[name="search"]');
    }

    function buildUrl(form) {
        const url = new URL(
            form.getAttribute('action') || window.location.href,
            window.location.href
        );
        const data = new FormData(form);

        url.search = '';

        data.forEach(function (value, key) {
            if (key === '_token' || key === 'page') return;
            if (String(value).length === 0) return;

            url.searchParams.append(key, value);
        });

        return url;
    }

    function findSection(form) {
        return form.closest('section') || form.parentElement;
    }

    function findFetchedSection(doc, form) {
        const action = form.getAttribute('action') || '';
        const forms = Array.from(doc.querySelectorAll('form')).filter(function (candidate) {
            return candidate.querySelector('input[name="search"]') &&
                (candidate.getAttribute('action') || '') === action;
        });

        if (!forms.length) return null;

        return forms[0].closest('section') || forms[0].parentElement;
    }

    function refreshIcons() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    }

    function abortPending(form) {
        const controller = controllers.get(form);

        if (!controller) return;

        controller.abort();
        controllers.delete(form);

        const section = findSection(form);

        if (section) {
            section.style.opacity = '';
            section.style.pointerEvents = '';
            section.removeAttribute('aria-busy');
        }
    }

    function load(form, force) {
        const section = findSection(form);

        if (!section) return;

        const url = buildUrl(form);

        if (url.origin !== window.location.origin) {
            window.location.assign(url.toString());
            return;
        }

        const searchInput = form.querySelector('input[name="search"]');

        if (!force && searchInput && searchInput.value === form.dataset.liveSearchValue) {
            return;
        }

        abortPending(form);

        const controller = new AbortController();
        controllers.set(form, controller);

        const active = document.activeElement;
        const activeName = active && form.contains(active)
            ? active.getAttribute('name')
            : null;
        const activeIsSelect = !!(active && active.tagName === 'SELECT');
        const activeStart = active && typeof active.selectionStart === 'number'
            ? active.selectionStart
            : null;
        const activeEnd = active && typeof active.selectionEnd === 'number'
            ? active.selectionEnd
            : null;

        section.style.opacity = '0.55';
        section.style.pointerEvents = 'none';
        section.setAttribute('aria-busy', 'true');

        fetch(url.toString(), {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'text/html',
            },
            credentials: 'same-origin',
            signal: controller.signal,
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }

                return response.text();
            })
            .then(function (html) {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const incoming = findFetchedSection(doc, form);

                if (!incoming) {
                    throw new Error('Bagian hasil pencarian tidak ditemukan.');
                }

                section.innerHTML = incoming.innerHTML;

                if (window.history && window.history.replaceState) {
                    window.history.replaceState(
                        null,
                        '',
                        url.pathname + url.search + url.hash
                    );
                }

                refreshIcons();

                const newForm = Array.from(section.querySelectorAll('form')).find(isLiveForm);

                if (newForm) {
                    const newSearch = newForm.querySelector('input[name="search"]');

                    newForm.dataset.liveSearchValue = newSearch ? newSearch.value : '';

                    if (activeName) {
                        const focusTarget = newForm.querySelector(
                            '[name="' + activeName.replace(/"/g, '\\"') + '"]'
                        );

                        if (focusTarget) {
                            focusTarget.focus({ preventScroll: true });

                            if (!activeIsSelect && typeof focusTarget.setSelectionRange === 'function') {
                                const end = focusTarget.value.length;
                                focusTarget.setSelectionRange(
                                    Math.min(activeStart ?? end, end),
                                    Math.min(activeEnd ?? end, end)
                                );
                            }
                        }
                    }
                }

                section.dispatchEvent(new CustomEvent('live-search:updated', {
                    bubbles: true,
                }));
            })
            .catch(function (error) {
                if (error && error.name === 'AbortError') return;

                // Fallback terakhir: muat halaman seperti submit biasa.
                window.location.assign(url.toString());
            })
            .finally(function () {
                // Jangan reset indikator jika sudah ada request yang lebih baru.
                if (controllers.get(form) !== controller) return;

                controllers.delete(form);
                section.style.opacity = '';
                section.style.pointerEvents = '';
                section.removeAttribute('aria-busy');
            });
    }

    document.addEventListener('input', function (event) {
        const input = event.target.closest('input[name="search"], input[type="search"]');

        if (!input || event.isComposing) return;

        const form = input.form;

        if (!isLiveForm(form)) return;

        abortPending(form);
        clearTimeout(timers.get(form));

        timers.set(form, setTimeout(function () {
            load(form);
        }, DEBOUNCE_MS));
    });

    document.addEventListener('change', function (event) {
        const field = event.target.closest('select, input[type="date"], input[type="month"]');

        if (!field || field.name === 'search') return;

        const form = field.form;

        if (!isLiveForm(form)) return;

        abortPending(form);
        clearTimeout(timers.get(form));

        timers.set(form, setTimeout(function () {
            load(form, true);
        }, 50));
    });

    // Intersepsi submit (tombol Cari / Enter) agar tetap memakai fetch.
    document.addEventListener('submit', function (event) {
        const form = event.target;

        if (!isLiveForm(form)) return;

        event.preventDefault();
        event.stopImmediatePropagation();

        abortPending(form);
        clearTimeout(timers.get(form));

        load(form, true);
    }, true);

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('form').forEach(function (form) {
            if (!isLiveForm(form)) return;

            const input = form.querySelector('input[name="search"]');
            form.dataset.liveSearchValue = input ? input.value : '';
        });
    });
})();
</script>

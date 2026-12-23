@once
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const setRuleState = function (item, valid) {
                    const dot = item.querySelector('[data-dot]');
                    item.classList.toggle('text-emerald-600', valid);
                    item.classList.toggle('font-medium', valid);
                    item.classList.toggle('text-slate-400', !valid);
                    if (dot) {
                        dot.classList.toggle('bg-emerald-500', valid);
                        dot.classList.toggle('bg-slate-300', !valid);
                    }
                };

                document.querySelectorAll('[data-password-requirements]').forEach(function (list) {
                    const input = document.getElementById(list.dataset.passwordRequirements);
                    if (!input) return;

                    const rules = {
                        length: function (value) { return value.length >= 8; },
                        max: function (value) { return value.length > 0 && value.length <= 72; },
                        upper: function (value) { return /[A-Z]/.test(value); },
                        lower: function (value) { return /[a-z]/.test(value); },
                        number: function (value) { return /[0-9]/.test(value); },
                    };

                    const update = function () {
                        const value = input.value || '';
                        list.querySelectorAll('[data-rule]').forEach(function (item) {
                            const check = rules[item.dataset.rule];
                            if (check) setRuleState(item, check(value));
                        });
                    };

                    input.addEventListener('input', update);
                    update();
                });

                // Pesan langsung di bawah input, tanpa menunggu form dikirim.
                const liveMessage = function (input, className) {
                    const el = document.createElement('p');
                    el.className = 'mt-1.5 text-xs font-medium ' + className;
                    el.setAttribute('aria-live', 'polite');
                    el.hidden = true;
                    (input.closest('.relative') || input).insertAdjacentElement('afterend', el);
                    return el;
                };

                // validate(value) mengembalikan pesan error, atau '' jika valid.
                const bindLiveValidation = function (input, validate) {
                    const error = liveMessage(input, 'text-red-600');
                    let touched = false;

                    const update = function () {
                        const message = validate((input.value || '').trim());
                        input.setCustomValidity(message);
                        error.textContent = touched ? message : '';
                        error.hidden = !error.textContent;
                    };

                    input.addEventListener('input', update);
                    input.addEventListener('blur', function () {
                        touched = true;
                        update();
                    });
                    input.addEventListener('invalid', function () {
                        touched = true;
                        update();
                    });

                    update();
                    return update;
                };

                // Konfirmasi password harus sama dengan password.
                document.querySelectorAll('[data-password-requirements]').forEach(function (list) {
                    const password = document.getElementById(list.dataset.passwordRequirements);
                    const confirmation = document.getElementById(list.dataset.passwordRequirements + '_confirmation');
                    if (!password || !confirmation) return;

                    const update = bindLiveValidation(confirmation, function () {
                        return confirmation.value !== '' && confirmation.value !== password.value
                            ? 'Konfirmasi password belum sama.'
                            : '';
                    });
                    password.addEventListener('input', update);
                });

                // Harus konsisten dengan App\Rules\PhoneNumber.
                document.querySelectorAll('[data-validate-phone]').forEach(function (input) {
                    bindLiveValidation(input, function (value) {
                        if (value === '') return '';

                        if (!/^\+?[0-9\s\-().]+$/.test(value)) {
                            return 'Nomor telepon hanya boleh berisi angka, spasi, tanda hubung, titik, kurung, atau awalan +.';
                        }

                        const digits = value.replace(/\D+/g, '').length;
                        return digits < 10 || digits > 15
                            ? 'Nomor telepon harus 10 sampai 15 digit (sekarang ' + digits + ' digit).'
                            : '';
                    });
                });

                // Harus konsisten dengan rule "email" dan App\Rules\EmailDomain.
                // Salah ketik domain (mis. gmail.coj) hanya diberi saran, tidak
                // ditolak, karena formatnya tetap sah.
                const suggestedDomains = ['gmail.com', 'yahoo.com', 'yahoo.co.id', 'outlook.com', 'hotmail.com', 'icloud.com'];
                const otherDomains = ['ymail.com', 'mail.com', 'email.com', 'yahoo.co.uk', 'yahoo.co.in'];

                const editDistance = function (a, b) {
                    let row = Array.from({ length: b.length + 1 }, function (_, i) { return i; });
                    for (let i = 1; i <= a.length; i++) {
                        const next = [i];
                        for (let j = 1; j <= b.length; j++) {
                            next[j] = Math.min(
                                row[j] + 1,
                                next[j - 1] + 1,
                                row[j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1)
                            );
                        }
                        row = next;
                    }
                    return row[b.length];
                };

                const suggestEmail = function (value) {
                    const at = value.lastIndexOf('@');
                    const domain = value.slice(at + 1).toLowerCase();
                    if (at < 1 || !domain || suggestedDomains.concat(otherDomains).includes(domain)) return '';

                    const closest = suggestedDomains
                        .map(function (d) { return { domain: d, distance: editDistance(domain, d) }; })
                        .sort(function (a, b) { return a.distance - b.distance; })[0];

                    return closest.distance <= 2 ? value.slice(0, at + 1) + closest.domain : '';
                };

                document.querySelectorAll('[data-validate-email]').forEach(function (input) {
                    const hint = liveMessage(input, 'text-amber-700');

                    bindLiveValidation(input, function (value) {
                        return value === '' || /^[^@\s]+@[^@\s]+\.[a-z0-9-]{2,}$/i.test(value)
                            ? ''
                            : 'Format email belum benar. Contoh: nama@gmail.com.';
                    });

                    const updateHint = function () {
                        const suggestion = suggestEmail((input.value || '').trim());
                        hint.hidden = !suggestion;
                        hint.textContent = '';
                        if (!suggestion) return;

                        const button = document.createElement('button');
                        button.type = 'button';
                        button.className = 'font-bold underline';
                        button.textContent = suggestion;
                        button.addEventListener('click', function () {
                            input.value = suggestion;
                            input.dispatchEvent(new Event('input', { bubbles: true }));
                            updateHint();
                            input.focus();
                        });
                        hint.append('Maksud Anda ', button, '?');
                    };

                    input.addEventListener('input', function () { hint.hidden = true; });
                    input.addEventListener('blur', updateHint);
                    updateHint();
                });
            });
        </script>
    @endpush
@endonce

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

                // Validasi sisi klien nomor telepon agar konsisten dengan aturan backend
                // (8-15 digit; hanya angka, spasi, tanda hubung, titik, kurung, dan awalan +).
                const phoneMessage = 'Nomor telepon harus terdiri dari 8 sampai 15 digit angka dan hanya boleh berisi angka, spasi, tanda hubung, titik, kurung, atau awalan +.';

                document.querySelectorAll('[data-validate-phone]').forEach(function (input) {
                    const validate = function () {
                        const value = (input.value || '').trim();
                        if (value === '') {
                            input.setCustomValidity('');
                            return true;
                        }

                        const allowed = /^\+?[0-9\s\-().]+$/.test(value);
                        const digits = value.replace(/\D+/g, '');
                        const valid = allowed && digits.length >= 8 && digits.length <= 15 && value.length <= 30;

                        input.setCustomValidity(valid ? '' : phoneMessage);
                        return valid;
                    };

                    input.addEventListener('input', validate);
                    input.addEventListener('blur', validate);
                    input.addEventListener('invalid', validate);

                    const form = input.closest('form');
                    if (form) {
                        form.addEventListener('submit', function (event) {
                            if (!validate()) {
                                event.preventDefault();
                                input.reportValidity();
                            }
                        });
                    }
                });
            });
        </script>
    @endpush
@endonce

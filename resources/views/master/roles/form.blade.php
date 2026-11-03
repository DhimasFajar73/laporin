@php
    $selected = array_map(
        fn ($token) => strtolower(trim((string) $token)),
        $selected ?? []
    );

    $locked = $locked ?? false;

    $totalSelectedProfile = 0;
    $totalSelectedPermission = 0;

    foreach ($profiles as $key => $profile) {
        if (in_array(strtolower($key), $selected, true)) {
            $totalSelectedProfile++;
        }
    }

    foreach ($permissions as $key => $label) {
        if (in_array(strtolower($key), $selected, true)) {
            $totalSelectedPermission++;
        }
    }

    $totalSelected = $totalSelectedProfile + $totalSelectedPermission;
@endphp

{{-- ============================================ --}}
{{-- INFORMASI DASAR ROLE --}}
{{-- ============================================ --}}
<div class="mb-6">
    <div class="flex items-center gap-2 mb-4">
        <div class="w-8 h-8 rounded-lg bg-slate-900 flex items-center justify-center shrink-0">
            <i data-lucide="shield" class="w-4 h-4 text-white"></i>
        </div>
        <div>
            <h3 class="font-bold text-slate-900">Informasi Role</h3>
            <p class="text-xs text-slate-500">Nama dan deskripsi role.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="nama_role" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                Nama Role <span class="text-red-500">*</span>
            </label>

            <input
                type="text"
                name="nama_role"
                id="nama_role"
                value="{{ old('nama_role', $role->nama_role ?? '') }}"
                required
                maxlength="50"
                placeholder="Contoh: Data Entry"
                @disabled($locked)
                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900
                       {{ $locked ? 'bg-slate-50 cursor-not-allowed text-slate-500' : 'bg-white text-slate-900' }}"
            >

            @error('nama_role')
                <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="deskripsi" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                Deskripsi
            </label>

            <input
                type="text"
                name="deskripsi"
                id="deskripsi"
                value="{{ old('deskripsi', $role->deskripsi ?? '') }}"
                maxlength="255"
                placeholder="Deskripsi singkat role"
                @disabled($locked)
                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900
                       {{ $locked ? 'bg-slate-50 cursor-not-allowed text-slate-500' : 'bg-white text-slate-900' }}"
            >

            @error('deskripsi')
                <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>
    </div>

    @if($locked)
        <p class="text-xs text-amber-700 mt-3 flex items-start gap-2">
            <i data-lucide="lock" class="w-4 h-4 shrink-0"></i>
            Role yang sedang digunakan akun ini dikunci untuk mencegah hilangnya akses.
        </p>
    @endif
</div>


{{-- ============================================ --}}
{{-- COUNTER PERMISSION --}}
{{-- ============================================ --}}
<div class="mb-5 p-3 rounded-xl bg-slate-50 border border-slate-200">
    <div class="flex flex-wrap items-center gap-2 text-sm text-slate-600">
        <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
        <span>Token akses terpilih:</span>

        <strong
            id="total-selected"
            class="text-slate-900"
        >{{ $totalSelected }}</strong>

        <span
            id="selected-detail"
            class="text-xs text-slate-400"
        >
            ({{ $totalSelectedProfile }} profil + {{ $totalSelectedPermission }} permission individual)
        </span>
    </div>

    <p class="text-xs text-slate-500 mt-1">
        Profil dapat memberikan beberapa permission sekaligus. Permission individual
        dapat ditambahkan untuk menyesuaikan akses role.
    </p>
</div>


{{-- ============================================ --}}
{{-- ACCESS PROFILE --}}
{{-- ============================================ --}}
<div class="mb-7" data-section="profile">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
        <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-blue-100 flex items-center justify-center shrink-0">
                <i data-lucide="layers" class="w-4 h-4 text-blue-600"></i>
            </div>

            <div>
                <h3 class="font-bold text-slate-900">Access Profile</h3>
                <p class="text-xs text-slate-500">
                    Pilih profil siap pakai sesuai tanggung jawab pengguna.
                </p>
            </div>
        </div>

        @unless($locked)
            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    onclick="selectAllSection('profile')"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 hover:bg-slate-50"
                >
                    Pilih Semua
                </button>

                <button
                    type="button"
                    onclick="unselectAllSection('profile')"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 hover:bg-slate-50"
                >
                    Kosongkan
                </button>
            </div>
        @endunless
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
        @foreach($profiles as $key => $profile)
            @php
                $isChecked = in_array(
                    strtolower($key),
                    $selected,
                    true
                );
            @endphp

            <label
                class="role-permission-item group relative flex items-start gap-3 p-3.5 rounded-xl border-2 transition
                       {{ $isChecked ? 'border-slate-900 bg-slate-50' : 'border-slate-200 bg-white hover:border-slate-300' }}
                       {{ $locked ? 'cursor-not-allowed opacity-60' : 'cursor-pointer' }}"
                data-section-item="profile"
            >
                <input
                    type="checkbox"
                    name="hak_akses[]"
                    value="{{ $key }}"
                    @checked($isChecked)
                    @disabled($locked)
                    class="role-permission-checkbox mt-0.5 w-4 h-4 rounded border-slate-300 text-slate-900 shrink-0"
                >

                <span class="flex-1 min-w-0">
                    <span class="block font-semibold text-sm text-slate-900">
                        {{ $profile['label'] }}
                    </span>

                    <span class="block mt-1 text-[11px] text-slate-500 leading-relaxed break-words">
                        {{ implode(', ', $profile['permissions'] ?? []) }}
                    </span>
                </span>

                <span class="absolute top-3 right-3 w-5 h-5 rounded-full bg-slate-900 flex items-center justify-center
                             opacity-0 scale-50 transition-all group-has-[:checked]:opacity-100 group-has-[:checked]:scale-100">
                    <i data-lucide="check" class="w-3 h-3 text-white"></i>
                </span>
            </label>
        @endforeach
    </div>
</div>


{{-- ============================================ --}}
{{-- PERMISSION INDIVIDUAL BERDASARKAN MODUL --}}
{{-- ============================================ --}}
<div data-section="permission">
    <div class="flex items-center gap-2 mb-4">
        <div class="w-8 h-8 rounded-lg bg-purple-100 flex items-center justify-center shrink-0">
            <i data-lucide="key-round" class="w-4 h-4 text-purple-600"></i>
        </div>

        <div>
            <h3 class="font-bold text-slate-900">Permission Individual</h3>
            <p class="text-xs text-slate-500">
                Sesuaikan akses secara terperinci berdasarkan halaman dan tindakan.
            </p>
        </div>
    </div>

    @unless($locked)
        <div class="flex flex-wrap gap-2 mb-4">
            <button
                type="button"
                onclick="selectAllSection('permission')"
                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 hover:bg-slate-50"
            >
                Pilih Semua Permission
            </button>

            <button
                type="button"
                onclick="unselectAllSection('permission')"
                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 hover:bg-slate-50"
            >
                Kosongkan Permission
            </button>
        </div>
    @endunless

    <div class="space-y-5">
        @foreach($permissionGroups as $groupKey => $group)
            <section class="rounded-xl border border-slate-200 overflow-hidden">
                <div class="px-4 py-3 bg-slate-50 border-b border-slate-200">
                    <h4 class="text-sm font-bold text-slate-800">
                        {{ $group['label'] ?? $groupKey }}
                    </h4>

                    @if(!empty($group['description']))
                        <p class="text-xs text-slate-500 mt-1">
                            {{ $group['description'] }}
                        </p>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 p-3">
                    @foreach($group['permissions'] ?? [] as $permissionKey)
                        @if(isset($permissions[$permissionKey]))
                            @php
                                $isChecked = in_array(
                                    strtolower($permissionKey),
                                    $selected,
                                    true
                                );
                            @endphp

                            <label
                                class="role-permission-item group relative flex items-start gap-3 p-3 rounded-xl border-2 transition
                                       {{ $isChecked ? 'border-slate-900 bg-slate-50' : 'border-slate-200 bg-white hover:border-slate-300' }}
                                       {{ $locked ? 'cursor-not-allowed opacity-60' : 'cursor-pointer' }}"
                                data-section-item="permission"
                            >
                                <input
                                    type="checkbox"
                                    name="hak_akses[]"
                                    value="{{ $permissionKey }}"
                                    @checked($isChecked)
                                    @disabled($locked)
                                    class="role-permission-checkbox mt-0.5 w-4 h-4 rounded border-slate-300 text-slate-900 shrink-0"
                                >

                                <span class="flex-1 min-w-0">
                                    <span class="block font-mono font-semibold text-xs text-slate-900 break-words">
                                        {{ $permissionKey }}
                                    </span>

                                    <span class="block mt-1 text-[11px] text-slate-500 leading-relaxed">
                                        {{ $permissions[$permissionKey] }}
                                    </span>
                                </span>

                                <span class="absolute top-2 right-2 w-4 h-4 rounded-full bg-slate-900 flex items-center justify-center
                                             opacity-0 scale-50 transition-all group-has-[:checked]:opacity-100 group-has-[:checked]:scale-100">
                                    <i data-lucide="check" class="w-2.5 h-2.5 text-white"></i>
                                </span>
                            </label>
                        @endif
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</div>


{{-- ============================================ --}}
{{-- VALIDATION ERROR HAK AKSES --}}
{{-- ============================================ --}}
@error('hak_akses')
    <p class="text-sm text-red-600 mt-3">{{ $message }}</p>
@enderror

@error('hak_akses.*')
    <p class="text-sm text-red-600 mt-3">{{ $message }}</p>
@enderror


{{-- ============================================ --}}
{{-- JAVASCRIPT --}}
{{-- ============================================ --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const checkboxes = document.querySelectorAll('.role-permission-checkbox');

    function updateCounter() {
        let profileCount = 0;
        let permissionCount = 0;

        checkboxes.forEach(function (checkbox) {
            if (!checkbox.checked) {
                return;
            }

            const card = checkbox.closest('[data-section-item]');

            if (!card) {
                return;
            }

            const section = card.getAttribute('data-section-item');

            if (section === 'profile') {
                profileCount++;
            } else if (section === 'permission') {
                permissionCount++;
            }
        });

        const total = document.getElementById('total-selected');
        const detail = document.getElementById('selected-detail');

        if (total) {
            total.textContent = profileCount + permissionCount;
        }

        if (detail) {
            detail.textContent =
                '(' + profileCount + ' profil + ' +
                permissionCount + ' permission individual)';
        }
    }

    function updateVisual(checkbox) {
        const card = checkbox.closest('.role-permission-item');

        if (!card) {
            return;
        }

        if (checkbox.checked) {
            card.classList.add('border-slate-900', 'bg-slate-50');
            card.classList.remove('border-slate-200', 'bg-white', 'hover:border-slate-300');
        } else {
            card.classList.remove('border-slate-900', 'bg-slate-50');
            card.classList.add('border-slate-200', 'bg-white', 'hover:border-slate-300');
        }
    }

    checkboxes.forEach(function (checkbox) {
        checkbox.addEventListener('change', function () {
            updateVisual(this);
            updateCounter();
        });

        updateVisual(checkbox);
    });

    window.selectAllSection = function (sectionName) {
        document
            .querySelectorAll(
                '[data-section-item="' + sectionName + '"] .role-permission-checkbox'
            )
            .forEach(function (checkbox) {
                if (checkbox.disabled) {
                    return;
                }

                checkbox.checked = true;
                updateVisual(checkbox);
            });

        updateCounter();
    };

    window.unselectAllSection = function (sectionName) {
        document
            .querySelectorAll(
                '[data-section-item="' + sectionName + '"] .role-permission-checkbox'
            )
            .forEach(function (checkbox) {
                if (checkbox.disabled) {
                    return;
                }

                checkbox.checked = false;
                updateVisual(checkbox);
            });

        updateCounter();
    };

    updateCounter();
});
</script>
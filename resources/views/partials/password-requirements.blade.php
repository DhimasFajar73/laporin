@php
    $passwordFieldId = $field ?? 'password';
@endphp

@include('partials.client-validation')

<ul data-password-requirements="{{ $passwordFieldId }}" class="mt-2 grid grid-cols-1 gap-1.5 text-[11px] sm:grid-cols-2" aria-live="polite">
    <li data-rule="length" class="flex items-center gap-1.5 text-slate-400 transition">
        <span data-dot class="h-1.5 w-1.5 shrink-0 rounded-full bg-slate-300 transition"></span>
        Minimal 8 karakter
    </li>
    <li data-rule="max" class="flex items-center gap-1.5 text-slate-400 transition">
        <span data-dot class="h-1.5 w-1.5 shrink-0 rounded-full bg-slate-300 transition"></span>
        Maksimal 72 karakter
    </li>
    <li data-rule="upper" class="flex items-center gap-1.5 text-slate-400 transition">
        <span data-dot class="h-1.5 w-1.5 shrink-0 rounded-full bg-slate-300 transition"></span>
        Mengandung huruf besar (A-Z)
    </li>
    <li data-rule="lower" class="flex items-center gap-1.5 text-slate-400 transition">
        <span data-dot class="h-1.5 w-1.5 shrink-0 rounded-full bg-slate-300 transition"></span>
        Mengandung huruf kecil (a-z)
    </li>
    <li data-rule="number" class="flex items-center gap-1.5 text-slate-400 transition">
        <span data-dot class="h-1.5 w-1.5 shrink-0 rounded-full bg-slate-300 transition"></span>
        Mengandung angka (0-9)
    </li>
</ul>

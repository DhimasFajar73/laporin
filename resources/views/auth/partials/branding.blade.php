    {{-- PANEL KIRI: BRANDING --}}
    <div class="hidden lg:flex lg:w-[45%] bg-slate-900 relative overflow-hidden flex-col justify-between p-8 xl:p-12">
        <div class="absolute top-0 right-0 w-72 xl:w-96 h-72 xl:h-96 bg-brand-400/20 rounded-full blur-3xl -translate-y-1/2 translate-x-1/2 pointer-events-none"></div>
        <div class="absolute bottom-0 left-0 w-72 xl:w-96 h-72 xl:h-96 bg-brand-400/10 rounded-full blur-3xl translate-y-1/2 -translate-x-1/2 pointer-events-none"></div>

        <div class="relative z-10">
            <a href="/" class="inline-flex items-center">
                <img src="{{ asset('images/Long.svg') }}" alt="LaporIN" class="h-9 xl:h-10 w-auto max-w-full object-contain">
            </a>
        </div>

        <div class="relative z-10 max-w-md">
            <h1 class="text-3xl xl:text-4xl font-bold text-white leading-tight mb-4 xl:mb-6">
                Sistem Monitoring &amp;
                <span class="text-brand-300">Pelaporan Kerusakan</span>
                Infrastruktur Industri
            </h1>
            <p class="text-slate-400 text-sm xl:text-base leading-relaxed mb-8 xl:mb-10">
                Laporkan kerusakan infrastruktur dengan cepat, akurat, dan terintegrasi dalam satu platform.
            </p>

            <div class="space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-brand-300/20 flex items-center justify-center shrink-0">
                        <i data-lucide="check" class="w-4 h-4 text-brand-300"></i>
                    </div>
                    <span class="text-slate-300 text-sm">Pelaporan real-time</span>
                </div>
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-brand-300/20 flex items-center justify-center shrink-0">
                        <i data-lucide="check" class="w-4 h-4 text-brand-300"></i>
                    </div>
                    <span class="text-slate-300 text-sm">Monitoring terpusat</span>
                </div>
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-brand-300/20 flex items-center justify-center shrink-0">
                        <i data-lucide="check" class="w-4 h-4 text-brand-300"></i>
                    </div>
                    <span class="text-slate-300 text-sm">Data aman &amp; terpercaya</span>
                </div>
            </div>
        </div>

        <div class="relative z-10 text-slate-500 text-xs">
            © {{ date('Y') }} LaporIN. All rights reserved.
        </div>
    </div>

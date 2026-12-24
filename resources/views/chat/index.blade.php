@extends('layouts.app')

@section('title', 'Pesan')
@section('heading', 'Pesan')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')
<div x-data="chatApp({{ (int) auth()->id() }})" x-cloak
     class="flex h-[calc(100dvh-112px-env(safe-area-inset-bottom,0px))] overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-sm lg:h-[calc(100dvh-2rem)]">

    {{-- ============ DAFTAR PERCAKAPAN ============ --}}
    <aside class="w-full shrink-0 flex-col border-r border-slate-200/70 md:flex md:w-80"
           :class="active ? 'hidden' : 'flex'">

        <div class="flex flex-col gap-3 border-b border-slate-100 p-4">
            <div class="flex items-center justify-between gap-2">
                <h1 class="text-xl font-extrabold tracking-tight text-slate-900"
                    x-text="mode === 'list' ? 'Pesan' : (mode === 'group' ? 'Grup Baru' : 'Pesan Baru')"></h1>

                <button type="button" x-show="mode === 'list'" @click="showContacts('new')"
                        class="rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
                    + Pesan Baru
                </button>
                <button type="button" x-show="mode !== 'list'" @click="mode = 'list'"
                        class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-100">
                    Batal
                </button>
            </div>

            <template x-if="mode === 'list'">
                <input type="text" x-model="filter" placeholder="Cari percakapan..." aria-label="Cari percakapan"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-slate-400">
            </template>
            <template x-if="mode !== 'list'">
                <div class="space-y-2">
                    <input type="text" x-show="mode === 'group'" x-model="groupName" maxlength="150"
                           placeholder="Nama grup" aria-label="Nama grup"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-slate-400">
                    <input type="text" x-model="contactQuery" @input.debounce.300ms="loadContacts()"
                           placeholder="Cari nama, NIK, atau role..." aria-label="Cari kontak"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-slate-400">
                </div>
            </template>
        </div>

        <p x-show="error && !active" x-text="error" role="alert"
           class="mx-4 mt-3 rounded-xl bg-red-50 px-3 py-2 text-xs font-medium text-red-600"></p>

        {{-- Percakapan --}}
        <div x-show="mode === 'list'" class="flex-1 overflow-y-auto p-2">
            <template x-for="c in filteredConversations" :key="c.id">
                <button type="button" @click="openConversation(c)"
                        class="flex w-full items-center gap-3 rounded-2xl p-3 text-left transition hover:bg-slate-50"
                        :class="active?.id === c.id && 'bg-slate-100'">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-slate-900 text-sm font-semibold text-brand-300">
                        <template x-if="c.foto"><img :src="c.foto" alt="" class="h-full w-full object-cover"></template>
                        <template x-if="!c.foto"><span x-text="c.inisial"></span></template>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-baseline justify-between gap-2">
                            <span class="truncate text-sm font-bold text-slate-900" x-text="c.nama"></span>
                            <span class="shrink-0 text-[11px] text-slate-400" x-text="c.last ? shortTime(c.last.waktu) : ''"></span>
                        </span>
                        <span class="mt-0.5 flex items-center justify-between gap-2">
                            <span class="truncate text-xs" :class="c.unread ? 'font-semibold text-slate-800' : 'text-slate-500'"
                                  x-text="previewText(c)"></span>
                            <span x-show="c.unread" x-text="c.unread > 99 ? '99+' : c.unread"
                                  class="shrink-0 rounded-full bg-red-500 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white"></span>
                        </span>
                    </span>
                </button>
            </template>

            <p x-show="loaded && !filteredConversations.length" class="px-4 py-12 text-center text-sm text-slate-500"
               x-text="filter ? 'Percakapan tidak ditemukan.' : 'Belum ada percakapan. Tekan Pesan Baru untuk memulai.'"></p>
        </div>

        {{-- Kontak --}}
        <div x-show="mode !== 'list'" class="flex-1 overflow-y-auto p-2">
            <button type="button" x-show="mode === 'new'" @click="showContacts('group')"
                    class="mb-1 w-full rounded-2xl p-3 text-left text-sm font-semibold text-brand-700 transition hover:bg-brand-50">
                + Buat grup
            </button>

            <template x-for="u in contacts" :key="u.id">
                <button type="button" @click="pickContact(u)" :disabled="busy"
                        class="flex w-full items-center gap-3 rounded-2xl p-3 text-left transition hover:bg-slate-50">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-slate-900 text-xs font-semibold text-brand-300">
                        <template x-if="u.foto"><img :src="u.foto" alt="" class="h-full w-full object-cover"></template>
                        <template x-if="!u.foto"><span x-text="u.inisial"></span></template>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold text-slate-900" x-text="u.nama"></span>
                        <span class="block truncate text-xs text-slate-500" x-text="u.role"></span>
                    </span>
                    <span x-show="mode === 'group' && selected.includes(u.id)" class="text-sm font-bold text-brand-600">✓</span>
                </button>
            </template>
            <p x-show="!contacts.length" class="px-4 py-10 text-center text-sm text-slate-500">Kontak tidak ditemukan.</p>
        </div>

        <div x-show="mode === 'group'" class="border-t border-slate-100 p-3">
            <button type="button" @click="createGroup()" :disabled="busy || !groupName.trim() || !selected.length"
                    class="w-full rounded-2xl bg-slate-900 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:opacity-40">
                Buat Grup (<span x-text="selected.length"></span> anggota)
            </button>
        </div>
    </aside>

    {{-- ============ ISI PERCAKAPAN ============ --}}
    <section class="min-w-0 flex-1 flex-col md:flex" :class="active ? 'flex' : 'hidden'">

        <div x-show="!active" class="m-auto px-6 text-center">
            <p class="text-sm font-semibold text-slate-800">Pilih percakapan</p>
            <p class="mt-1 text-xs text-slate-500">Atau mulai pesan baru dengan rekan kerja Anda.</p>
        </div>

        <template x-if="active">
            <div class="flex min-h-0 flex-1 flex-col">
                <header class="flex items-center gap-3 border-b border-slate-100 p-3 sm:px-5">
                    <button type="button" @click="closeConversation()" aria-label="Kembali ke daftar pesan"
                            class="flex h-10 w-10 items-center justify-center rounded-xl text-xl text-slate-600 hover:bg-slate-100 md:hidden">←</button>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-slate-900 text-xs font-semibold text-brand-300">
                        <template x-if="active.foto"><img :src="active.foto" alt="" class="h-full w-full object-cover"></template>
                        <template x-if="!active.foto"><span x-text="active.inisial"></span></template>
                    </span>
                    <div class="min-w-0">
                        <h2 class="truncate text-sm font-bold text-slate-900" x-text="active.nama"></h2>
                        <p class="truncate text-xs text-slate-500" x-text="active.keterangan" :title="active.keterangan"></p>
                    </div>
                    <button type="button" x-show="active.type === 'group'" @click="toggleMembers()"
                            class="ml-auto shrink-0 rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-100"
                            x-text="membersOpen ? 'Tutup' : 'Anggota'"></button>
                </header>

                {{-- Anggota grup --}}
                <div x-show="membersOpen" class="max-h-[60%] shrink-0 overflow-y-auto border-b border-slate-100 p-3 sm:px-5">
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-bold text-slate-700"><span x-text="members.length"></span> anggota</p>
                        <div class="flex gap-2">
                            <button type="button" x-show="isAdmin" @click="toggleAdding()"
                                    class="rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-800"
                                    x-text="adding ? 'Selesai' : '+ Tambah'"></button>
                            <button type="button" @click="removeMember({ id: me })" :disabled="busy"
                                    class="rounded-xl border border-red-200 px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50">Keluar grup</button>
                        </div>
                    </div>

                    <div x-show="adding" class="mb-3 rounded-2xl bg-slate-50 p-2">
                        <input type="text" x-model="contactQuery" @input.debounce.300ms="loadContacts()"
                               placeholder="Cari orang untuk ditambahkan..." aria-label="Cari orang untuk ditambahkan"
                               class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none focus:border-slate-400">
                        <template x-for="u in addableContacts" :key="u.id">
                            <button type="button" @click="addMember(u)" :disabled="busy"
                                    class="mt-1 flex w-full items-center justify-between gap-2 rounded-xl px-3 py-2 text-left text-sm hover:bg-white">
                                <span class="min-w-0 truncate"><span class="font-semibold" x-text="u.nama"></span> <span class="text-xs text-slate-500" x-text="u.role"></span></span>
                                <span class="shrink-0 text-xs font-semibold text-brand-700">Tambah</span>
                            </button>
                        </template>
                        <p x-show="!addableContacts.length" class="p-3 text-center text-xs text-slate-500">Tidak ada orang lain yang dapat ditambahkan.</p>
                    </div>

                    <template x-for="u in members" :key="u.id">
                        <div class="flex items-center justify-between gap-2 py-1.5 text-sm">
                            <span class="min-w-0 truncate">
                                <span class="font-semibold text-slate-900" x-text="u.id === me ? 'Anda' : u.nama"></span>
                                <span class="text-xs text-slate-500" x-text="u.role"></span>
                                <span x-show="u.admin" class="ml-1 rounded-full bg-brand-100 px-2 py-0.5 text-[10px] font-semibold text-brand-700">Admin</span>
                            </span>
                            <button type="button" x-show="isAdmin && u.id !== me" @click="removeMember(u)" :disabled="busy"
                                    class="shrink-0 rounded-lg px-2 py-1 text-xs font-semibold text-red-600 hover:bg-red-50">Keluarkan</button>
                        </div>
                    </template>
                </div>

                <div x-ref="scroller" class="flex-1 space-y-2 overflow-y-auto bg-slate-50 p-3 sm:p-5" aria-live="polite">
                    <div x-show="hasMore" class="text-center">
                        <button type="button" @click="loadOlder()" :disabled="loadingOlder"
                                class="rounded-full border border-slate-200 bg-white px-4 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100">
                            Muat pesan lama
                        </button>
                    </div>
                    <p x-show="threadLoaded && !messages.length" class="py-16 text-center text-sm text-slate-500">
                        Belum ada pesan. Kirim pesan pertama.
                    </p>

                    <template x-for="(m, i) in messages" :key="m.id">
                        <div>
                            <p x-show="i === 0 || dayLabel(messages[i - 1]?.waktu) !== dayLabel(m.waktu)"
                               x-text="dayLabel(m.waktu)" class="py-2 text-center text-[11px] font-semibold text-slate-400"></p>

                            <div class="flex items-center gap-1" :class="m.sender_id === me ? 'justify-end' : 'justify-start'">
                                <template x-if="m.sender_id === me && !m.dihapus">
                                    <div class="flex items-center gap-1">
                                        <div x-show="menuFor === m.id" class="flex gap-1">
                                            <button type="button" @click="startEdit(m)" class="rounded-lg bg-white px-2 py-1.5 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-100">Edit</button>
                                            <button type="button" @click="removeMessage(m)" class="rounded-lg bg-white px-2 py-1.5 text-xs font-semibold text-red-600 shadow-sm hover:bg-red-50">Hapus</button>
                                        </div>
                                        <button type="button" @click="menuFor = menuFor === m.id ? null : m.id" aria-label="Opsi pesan" :aria-expanded="menuFor === m.id"
                                                class="h-8 w-8 rounded-lg text-slate-400 hover:bg-slate-200 hover:text-slate-700">⋮</button>
                                    </div>
                                </template>
                                <div class="max-w-[85%] rounded-2xl px-3.5 py-2 text-sm shadow-sm sm:max-w-[70%]"
                                     :class="m.sender_id === me ? 'bg-slate-900 text-white' : 'border border-slate-200/70 bg-white text-slate-800'">
                                    <p x-show="active.type === 'group' && m.sender_id !== me" x-text="m.sender"
                                       class="mb-0.5 text-xs font-bold text-brand-700"></p>

                                    <template x-for="a in m.lampiran" :key="a.id">
                                        <a :href="a.url" :target="a.gambar ? '_blank' : null" rel="noopener" class="my-1 block">
                                            <template x-if="a.gambar">
                                                <img :src="a.url" :alt="a.nama" loading="lazy" class="max-h-64 rounded-xl object-contain">
                                            </template>
                                            <template x-if="!a.gambar">
                                                <span class="block rounded-xl px-3 py-2" :class="m.sender_id === me ? 'bg-white/10' : 'bg-slate-100'">
                                                    <span class="block break-all font-semibold underline" x-text="a.nama"></span>
                                                    <span class="text-[11px] opacity-70" x-text="fileSize(a.ukuran)"></span>
                                                </span>
                                            </template>
                                        </a>
                                    </template>

                                    <p x-show="m.isi" x-text="m.isi" class="whitespace-pre-wrap break-words"></p>
                                    <p x-show="m.dihapus" class="italic opacity-60">Pesan dihapus</p>
                                    <p class="mt-1 text-right text-[10px] opacity-60">
                                        <span x-show="m.diedit">Diedit ·</span>
                                        <span x-text="clock(m.waktu)"></span>
                                        <span x-show="m.sender_id === me && !m.dihapus" x-text="m.id <= readUpTo ? '· Dibaca' : '· Terkirim'"></span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <footer class="border-t border-slate-100 p-3">
                    <p x-show="error" x-text="error" role="alert"
                       class="mb-2 rounded-xl bg-red-50 px-3 py-2 text-xs font-medium text-red-600"></p>

                    <div x-show="editing" class="mb-2 flex items-center justify-between gap-2 rounded-xl bg-brand-50 px-3 py-2 text-xs font-semibold text-brand-700">
                        <span>Mengedit pesan</span>
                        <button type="button" @click="cancelEdit()" class="underline">Batal</button>
                    </div>

                    <div x-show="files.length && !editing" class="mb-2 flex flex-wrap gap-2">
                        <template x-for="(f, i) in files" :key="i">
                            <span class="inline-flex max-w-full items-center gap-2 rounded-xl bg-slate-100 px-3 py-1.5 text-xs text-slate-700">
                                <span class="truncate" x-text="f.name"></span>
                                <button type="button" @click="files.splice(i, 1)" class="font-bold" aria-label="Hapus berkas">×</button>
                            </span>
                        </template>
                    </div>

                    <div class="flex items-end gap-2">
                        <input type="file" x-ref="file" multiple class="hidden" @change="addFiles($event)"
                               accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv">
                        <button type="button" x-show="!editing" @click="$refs.file.click()" aria-label="Lampirkan berkas" title="Lampirkan berkas"
                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-slate-200 text-slate-600 hover:bg-slate-100">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                        </button>
                        <textarea x-model="draft" x-ref="draft" rows="1" maxlength="4000" placeholder="Tulis pesan..." aria-label="Tulis pesan"
                                  @keydown.escape="cancelEdit()"
                                  @keydown.enter="if (!$event.shiftKey && !$event.isComposing) { $event.preventDefault(); send(); }"
                                  class="max-h-32 min-h-11 flex-1 resize-none rounded-2xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm outline-none [field-sizing:content] focus:border-slate-400"></textarea>
                        <button type="button" @click="send()" :disabled="sending || (!draft.trim() && (editing || !files.length))"
                                class="h-11 shrink-0 rounded-2xl bg-slate-900 px-5 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:opacity-40"
                                x-text="sending ? 'Mengirim' : (editing ? 'Simpan' : 'Kirim')"></button>
                    </div>
                </footer>
            </div>
        </template>
    </section>
</div>
@endsection

@push('scripts')
<script>
function chatApp(me) {
    const base = '/pesan';

    async function api(path, options = {}) {
        let res;
        try {
            res = await fetch(base + path, {
                ...options,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    ...(options.body && !(options.body instanceof FormData) ? { 'Content-Type': 'application/json' } : {}),
                },
            });
        } catch (e) {
            throw new Error('Koneksi terputus. Periksa jaringan lalu coba lagi.');
        }
        if (res.status === 401 || res.status === 419) {
            throw new Error('Sesi Anda berakhir. Muat ulang halaman lalu masuk kembali.');
        }
        if (res.status === 429) {
            throw new Error('Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.');
        }
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            const error = new Error(Object.values(data.errors ?? {})[0]?.[0] ?? data.message ?? 'Terjadi kesalahan.');
            error.status = res.status;
            throw error;
        }
        return data;
    }

    return {
        me, mode: 'list', loaded: false, busy: false, error: '',
        conversations: [], filter: '',
        contacts: [], contactQuery: '', groupName: '', selected: [],
        active: null, messages: [], hasMore: false, readUpTo: 0,
        threadLoaded: false, loadingOlder: false, markedUpTo: 0,
        draft: '', files: [], sending: false, syncedAt: 0,
        menuFor: null, editing: null, savedDraft: '',
        membersOpen: false, members: [], isAdmin: false, adding: false,

        async init() {
            window.addEventListener('chat:updated', () => this.sync());
            document.addEventListener('visibilitychange', () => { if (!document.hidden) this.sync(); });

            await this.loadConversations();
            const wanted = Number(new URLSearchParams(location.search).get('c'));
            const found = this.conversations.find((c) => c.id === wanted);
            if (found) this.openConversation(found);

            this.schedulePoll();
        },

        // Cadangan bila WebSocket mati: polling cepat. Bila tersambung: jarang.
        schedulePoll() {
            const connected = window.Echo?.connector?.pusher?.connection?.state === 'connected';
            setTimeout(async () => {
                if (!document.hidden) await this.sync();
                this.schedulePoll();
            }, connected ? 30000 : 4000);
        },

        async sync() {
            await Promise.all([this.loadConversations(), this.loadNew(), this.membersOpen ? this.loadMembers() : null]);
        },

        get filteredConversations() {
            const q = this.filter.trim().toLowerCase();
            return q ? this.conversations.filter((c) => c.nama.toLowerCase().includes(q)) : this.conversations;
        },

        async loadConversations() {
            try {
                this.conversations = (await api('/percakapan')).data;
                const current = this.conversations.find((c) => c.id === this.active?.id);
                if (current) this.active = current;
                this.loaded = true;
            } catch (e) {
                if (!this.loaded) this.error = e.message;
            }
        },

        showContacts(mode) {
            this.mode = mode;
            this.error = '';
            this.selected = [];
            this.groupName = '';
            this.contactQuery = '';
            this.loadContacts();
        },

        async loadContacts() {
            const q = this.contactQuery;
            try {
                const { data } = await api('/kontak?q=' + encodeURIComponent(q));
                if (q === this.contactQuery) this.contacts = data;
            } catch (e) { this.error = e.message; }
        },

        pickContact(user) {
            if (this.mode === 'group') {
                this.selected = this.selected.includes(user.id)
                    ? this.selected.filter((id) => id !== user.id)
                    : [...this.selected, user.id];
                return;
            }
            this.create({ type: 'personal', user_ids: [user.id] });
        },

        createGroup() {
            this.create({ type: 'group', name: this.groupName.trim(), user_ids: this.selected });
        },

        async create(payload) {
            if (this.busy) return;
            this.busy = true;
            this.error = '';
            try {
                const { data } = await api('/percakapan', { method: 'POST', body: JSON.stringify(payload) });
                this.mode = 'list';
                this.openConversation(data);
                this.loadConversations();
            } catch (e) {
                this.error = e.message;
            } finally {
                this.busy = false;
            }
        },

        async openConversation(conversation) {
            if (this.active?.id === conversation.id) return;
            Object.assign(this, {
                active: conversation, messages: [], hasMore: false, readUpTo: 0, threadLoaded: false,
                markedUpTo: 0, draft: '', files: [], error: '', syncedAt: 0, menuFor: null, editing: null, savedDraft: '',
                membersOpen: false, members: [], isAdmin: false, adding: false,
            });
            history.replaceState(null, '', base + '?c=' + conversation.id);
            try {
                const res = await api(`/percakapan/${conversation.id}/pesan`);
                if (this.active?.id !== conversation.id) return;
                this.merge(res.data);
                this.hasMore = res.has_more;
                this.readUpTo = res.read_up_to;
                this.syncedAt = res.server_time;
                this.threadLoaded = true;
                this.scrollToBottom();
                this.markRead();
            } catch (e) {
                if (this.active?.id === conversation.id) this.error = e.message;
            }
        },

        closeConversation() {
            this.active = null;
            this.error = '';
            history.replaceState(null, '', base);
        },

        merge(list) {
            const known = new Set(this.messages.map((m) => m.id));
            const fresh = list.filter((m) => !known.has(m.id));
            if (fresh.length) this.messages = [...this.messages, ...fresh].sort((a, b) => a.id - b.id);
            return fresh;
        },

        applyChanges(list) {
            if (!list.length) return;
            const byId = new Map(list.map((m) => [m.id, m]));
            this.messages = this.messages.map((m) => byId.get(m.id) ?? m);
            if (this.editing && byId.get(this.editing)?.dihapus) this.cancelEdit();
        },

        async loadNew() {
            const id = this.active?.id;
            if (!id || !this.threadLoaded) return;
            const box = this.$refs.scroller;
            const nearBottom = !box || box.scrollHeight - box.scrollTop - box.clientHeight < 120;
            // Mundur sedikit agar pesan yang tersimpan hampir bersamaan tidak terlewat.
            let after = Math.max(0, (this.messages.at(-1)?.id ?? 0) - 10);
            if (this.hasMore) after = Math.max(after, this.messages[0].id);
            try {
                let res, fresh = [];
                do {
                    res = await api(`/percakapan/${id}/pesan?after=${after}&since=${this.syncedAt}`);
                    if (this.active?.id !== id) return;
                    fresh = fresh.concat(this.merge(res.data));
                    this.applyChanges(res.changed);
                    after = res.data.at(-1)?.id ?? after;
                } while (res.has_more);
                this.readUpTo = res.read_up_to;
                this.syncedAt = res.server_time;
                if (fresh.length && (nearBottom || fresh.some((m) => m.sender_id === me))) this.scrollToBottom();
                this.markRead();
            } catch (e) {
                // Dikeluarkan dari grup. Galat lain dicoba lagi pada sinkronisasi berikutnya.
                if (e.status === 403 && this.active?.id === id) {
                    this.closeConversation();
                    this.error = 'Anda bukan lagi anggota percakapan ini.';
                }
            }
        },

        async loadOlder() {
            const id = this.active.id, box = this.$refs.scroller;
            this.loadingOlder = true;
            try {
                const res = await api(`/percakapan/${id}/pesan?before=${this.messages[0].id}`);
                if (this.active?.id !== id) return;
                const height = box.scrollHeight, top = box.scrollTop;
                this.merge(res.data);
                this.hasMore = res.has_more;
                this.$nextTick(() => { box.scrollTop = top + box.scrollHeight - height; });
            } catch (e) {
                this.error = e.message;
            } finally {
                this.loadingOlder = false;
            }
        },

        async markRead() {
            const id = this.active?.id;
            const last = this.messages.filter((m) => m.sender_id !== me).at(-1)?.id ?? 0;
            if (!id || document.hidden || last <= this.markedUpTo) return;
            this.markedUpTo = last;
            try {
                await api(`/percakapan/${id}/baca`, { method: 'POST', body: JSON.stringify({ up_to: last }) });
                const row = this.conversations.find((c) => c.id === id);
                if (row) row.unread = 0;
                window.dispatchEvent(new CustomEvent('chat:badge'));
            } catch (e) {
                if (this.active?.id === id) this.markedUpTo = 0;
            }
        },

        addFiles(event) {
            const all = [...this.files, ...event.target.files];
            event.target.value = '';
            this.error = '';
            if (all.length > 5) { this.error = 'Maksimal 5 berkas per pesan.'; return; }
            if (all.some((f) => f.size > 5 * 1024 * 1024)) { this.error = 'Ukuran setiap berkas maksimal 5 MB.'; return; }
            this.files = all;
        },

        startEdit(m) {
            if (!this.editing) this.savedDraft = this.draft;
            this.editing = m.id;
            this.menuFor = null;
            this.draft = m.isi ?? '';
            this.$nextTick(() => this.$refs.draft?.focus());
        },

        cancelEdit() {
            if (!this.editing) return;
            this.editing = null;
            this.draft = this.savedDraft;
            this.savedDraft = '';
        },

        async saveEdit() {
            const id = this.editing, isi = this.draft.trim();
            if (this.sending || !isi) return;
            this.sending = true;
            this.error = '';
            try {
                const { data } = await api('/pesan/' + id, { method: 'PUT', body: JSON.stringify({ isi }) });
                this.applyChanges([data]);
                if (this.editing === id) this.cancelEdit();
                this.loadConversations();
            } catch (e) {
                this.error = e.message;
            } finally {
                this.sending = false;
            }
        },

        async removeMessage(m) {
            this.menuFor = null;
            if (!confirm('Hapus pesan ini untuk semua orang? Isi dan lampirannya tidak dapat dikembalikan.')) return;
            this.error = '';
            try {
                const { data } = await api('/pesan/' + m.id, { method: 'DELETE' });
                this.applyChanges([data]);
                this.loadConversations();
            } catch (e) { this.error = e.message; }
        },

        toggleMembers() {
            this.membersOpen = !this.membersOpen;
            this.adding = false;
            if (this.membersOpen) this.loadMembers();
        },

        toggleAdding() {
            this.adding = !this.adding;
            this.contactQuery = '';
            if (this.adding) this.loadContacts();
        },

        get addableContacts() {
            const ids = new Set(this.members.map((u) => u.id));
            return this.contacts.filter((u) => !ids.has(u.id));
        },

        setMembers(res, id) {
            if (this.active?.id !== id) return;
            this.members = res.data;
            this.isAdmin = res.is_admin;
            if (!res.is_admin) this.adding = false;
        },

        async loadMembers() {
            const id = this.active?.id;
            if (!id) return;
            try {
                this.setMembers(await api(`/percakapan/${id}/anggota`), id);
            } catch (e) { if (e.status !== 403) this.error = e.message; }
        },

        async addMember(user) {
            const id = this.active.id;
            this.busy = true;
            this.error = '';
            try {
                this.setMembers(await api(`/percakapan/${id}/anggota`, { method: 'POST', body: JSON.stringify({ user_ids: [user.id] }) }), id);
                this.loadConversations();
            } catch (e) { this.error = e.message; } finally { this.busy = false; }
        },

        async removeMember(user) {
            const id = this.active.id, self = user.id === me;
            if (!confirm(self ? 'Keluar dari grup ini?' : `Keluarkan ${user.nama} dari grup?`)) return;
            this.busy = true;
            this.error = '';
            try {
                const res = await api(`/percakapan/${id}/anggota/${user.id}`, { method: 'DELETE' });
                if (self) this.closeConversation(); else this.setMembers(res, id);
                this.loadConversations();
            } catch (e) { this.error = e.message; } finally { this.busy = false; }
        },

        async send() {
            if (this.editing) return this.saveEdit();
            const text = this.draft.trim();
            if (this.sending || !this.active || (!text && !this.files.length)) return;
            const id = this.active.id;
            const body = new FormData();
            if (text) body.append('isi', text);
            this.files.forEach((f) => body.append('files[]', f));

            this.sending = true;
            this.error = '';
            try {
                await api(`/percakapan/${id}/pesan`, { method: 'POST', body });
                if (this.active?.id === id) {
                    this.draft = '';
                    this.files = [];
                }
                await this.sync();
            } catch (e) {
                if (this.active?.id === id) this.error = e.message;
            } finally {
                this.sending = false;
                this.$nextTick(() => this.$refs.draft?.focus());
            }
        },

        scrollToBottom() {
            this.$nextTick(() => {
                const box = this.$refs.scroller;
                if (!box) return;
                box.scrollTop = box.scrollHeight;
                // Gambar menambah tinggi setelah selesai dimuat.
                box.querySelectorAll('img').forEach((img) => {
                    if (!img.complete) img.addEventListener('load', () => { box.scrollTop = box.scrollHeight; }, { once: true });
                });
            });
        },

        previewText(c) {
            if (!c.last) return 'Belum ada pesan';
            if (c.last.sender_id === me) return 'Anda: ' + c.last.preview;
            return c.type === 'group' ? `${c.last.sender}: ${c.last.preview}` : c.last.preview;
        },
        clock(iso) { return new Date(iso).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }); },
        dayLabel(iso) {
            if (!iso) return '';
            const day = new Date(iso), today = new Date(), yesterday = new Date();
            yesterday.setDate(today.getDate() - 1);
            if (day.toDateString() === today.toDateString()) return 'Hari ini';
            if (day.toDateString() === yesterday.toDateString()) return 'Kemarin';
            return day.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
        },
        shortTime(iso) {
            const label = this.dayLabel(iso);
            if (label === 'Hari ini') return this.clock(iso);
            return label === 'Kemarin' ? label : new Date(iso).toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: '2-digit' });
        },
        fileSize(bytes) {
            return bytes >= 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
        },
    };
}
</script>
@endpush

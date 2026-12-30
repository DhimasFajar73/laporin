<?php

namespace App\Http\Controllers;

use App\Events\ChatUpdated;
use App\Helpers\AvatarHelper;
use App\Jobs\SendChatPushJob;
use App\Models\ChatAttachment;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\ChatMessageRead;
use App\Models\ChatParticipant;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Support\Formatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class ChatController extends Controller
{
    private const PAGE_SIZE = 30;

    private const SYNC_SIZE = 100;

    private const MAX_MEMBERS = 50;

    private const MAKS_SEMATAN = 5;

    /** Isi pesan terenkripsi, jadi pencarian membuka pesan terbaru satu per satu sampai batas ini. */
    private const BATAS_CARI = 2000;

    /** Sama dengan middleware route `laporan.show`. */
    private const HAK_BUKA_LAPORAN = ['laporan.history', 'laporan.verify', 'laporan.queue', 'dashboard.analytics'];

    /** Lampiran bersifat privat: tidak boleh berada di disk public. */
    private const DISK = 'local';

    public function index()
    {
        return view('chat.index');
    }

    /**
     * Daftar user aktif yang dapat dihubungi.
     */
    public function contacts(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $q = trim((string) ($data['q'] ?? ''));

        $users = $this->activeUsers()
            ->with('role')
            ->whereKeyNot($request->user()->id_user)
            ->when($q !== '', fn (Builder $query) => $query->where(
                fn (Builder $sub) => $sub
                    ->where('nama_user', 'like', '%' . $q . '%')
                    ->orWhere('nik', 'like', '%' . $q . '%')
                    ->orWhereHas('role', fn (Builder $role) => $role->where('nama_role', 'like', '%' . $q . '%'))
            ))
            ->orderBy('nama_user')
            ->limit(50)
            ->get();

        return response()->json([
            'data' => $users->map(fn (User $user) => $this->userPayload($user))->values(),
        ]);
    }

    public function unread(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id_user;

        $total = ChatMessage::query()
            ->terlihatOleh($userId)
            ->belumDibacaOleh($userId)
            ->count();

        return response()->json([
            'total' => $total,
            'bisu' => ChatParticipant::where('id_user', $userId)
                ->whereNotNull('dibisukan_pada')
                ->pluck('id_conversation'),
        ]);
    }

    public function conversations(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id_user;

        $conversations = $this->conversationQuery($userId)
            ->whereHas('participants', fn (Builder $q) => $q->where('id_user', $userId))
            // Percakapan pribadi yang masih kosong hanya terlihat oleh pembuatnya.
            ->where(fn (Builder $q) => $q
                ->where('conversation_type', 'group')
                ->orWhere('created_by', $userId)
                ->orWhereHas('messages'))
            ->orderByRaw('CASE WHEN EXISTS (SELECT 1 FROM chat_participants cp WHERE cp.id_conversation = chat_conversations.id_conversation AND cp.id_user = ? AND cp.disematkan_pada IS NOT NULL) THEN 0 ELSE 1 END', [$userId])
            ->orderByDesc('last_message_id')
            ->orderByDesc('id_conversation')
            ->limit(200)
            ->get();

        return response()->json([
            'data' => $conversations
                ->map(fn (ChatConversation $c) => $this->conversationPayload($c, $userId))
                ->values(),
        ]);
    }

    /**
     * Membuka percakapan pribadi (dibuat sekali per pasangan) atau membuat grup.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $userId = (int) $user->id_user;

        $data = $request->validate([
            'type' => ['required', Rule::in(['personal', 'group'])],
            'name' => ['required_if:type,group', 'nullable', 'string', 'max:150'],
            'user_ids' => ['required', 'array', 'min:1', 'max:' . (self::MAX_MEMBERS - 1)],
            'user_ids.*' => ['integer', 'distinct', Rule::notIn([$userId])],
        ], [
            'name.required_if' => 'Nama grup wajib diisi.',
            'user_ids.required' => 'Pilih minimal satu orang.',
            'user_ids.max' => 'Grup maksimal berisi 50 orang.',
            'user_ids.*.not_in' => 'Anda tidak dapat mengirim pesan ke diri sendiri.',
        ]);

        $memberIds = array_map('intval', $data['user_ids']);

        if ($data['type'] === 'personal' && count($memberIds) !== 1) {
            throw ValidationException::withMessages([
                'user_ids' => 'Percakapan pribadi hanya untuk satu penerima.',
            ]);
        }

        if ($this->activeUsers()->whereKey($memberIds)->count() !== count($memberIds)) {
            throw ValidationException::withMessages([
                'user_ids' => 'Ada pengguna yang tidak ditemukan atau sudah nonaktif.',
            ]);
        }

        $conversation = DB::transaction(function () use ($data, $userId, $memberIds) {
            if ($data['type'] === 'personal') {
                $conversation = ChatConversation::firstOrCreate(
                    [
                        'personal_user_one_id' => min($userId, $memberIds[0]),
                        'personal_user_two_id' => max($userId, $memberIds[0]),
                    ],
                    ['conversation_type' => 'personal', 'created_by' => $userId]
                );
            } else {
                $conversation = ChatConversation::create([
                    'conversation_type' => 'group',
                    'name' => $data['name'],
                    'created_by' => $userId,
                ]);
            }

            if ($conversation->wasRecentlyCreated) {
                foreach ([$userId, ...$memberIds] as $id) {
                    ChatParticipant::create([
                        'id_conversation' => $conversation->id_conversation,
                        'id_user' => $id,
                        'role_in_conversation' => $conversation->isGroup() && $id === $userId ? 'admin' : 'member',
                        'joined_at' => now(),
                    ]);
                }
            }

            return $conversation;
        });

        if ($conversation->wasRecentlyCreated && $conversation->isGroup()) {
            event(new ChatUpdated(
                'conversation',
                (int) $conversation->id_conversation,
                [$userId, ...$memberIds],
                $userId,
                $user->nama_user,
                'Menambahkan Anda ke grup ' . $conversation->name
            ));
        }

        $fresh = $this->conversationQuery($userId)->findOrFail($conversation->id_conversation);

        return response()->json(
            ['data' => $this->conversationPayload($fresh, $userId)],
            $conversation->wasRecentlyCreated ? 201 : 200
        );
    }

    /**
     * Pesan terbaru yang cocok dari setiap percakapan.
     */
    public function search(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);
        $userId = (int) $request->user()->id_user;
        $q = trim($data['q']);
        $found = [];

        $messages = ChatMessage::query()
            ->terlihatOleh($userId)
            ->whereNull('removed_at')
            ->whereNotNull('isi')
            ->orderByDesc('id_message')
            ->limit(self::BATAS_CARI)
            ->get(['id_message', 'id_conversation', 'id_sender', 'isi', 'created_at']);

        foreach ($messages as $message) {
            if (isset($found[$message->id_conversation])) {
                continue;
            }

            $isi = (string) $message->isi;
            $posisi = $q === '' ? false : mb_stripos($isi, $q);

            if ($posisi !== false) {
                $mulai = max(0, $posisi - 20);
                $found[$message->id_conversation] = [
                    'conversation_id' => (int) $message->id_conversation,
                    'sender_id' => (int) $message->id_sender,
                    'preview' => ($mulai ? '…' : '') . mb_substr($isi, $mulai, 100),
                    'waktu' => $message->created_at->toIso8601String(),
                ];
            }
        }

        return response()->json(['data' => array_values($found)]);
    }

    /**
     * Sematan bersifat pribadi: hanya mengubah urutan daftar milik pengguna ini.
     */
    public function pin(Request $request, ChatConversation $conversation): JsonResponse
    {
        $userId = (int) $request->user()->id_user;
        $this->authorizeParticipant($conversation, $userId);
        $pin = $request->validate(['sematkan' => ['required', 'boolean']])['sematkan'];

        DB::transaction(function () use ($conversation, $userId, $pin) {
            // Kunci semua baris milik pengguna agar batas sematan tetap benar dari dua tab.
            $rows = ChatParticipant::where('id_user', $userId)->lockForUpdate()->get();
            $row = $rows->firstWhere('id_conversation', $conversation->id_conversation);
            abort_if($row === null, 403, 'Anda bukan peserta percakapan ini.');

            if (!$pin) {
                $row->update(['disematkan_pada' => null]);

                return;
            }

            if ($row->disematkan_pada) {
                return;
            }

            if ($rows->whereNotNull('disematkan_pada')->count() >= self::MAKS_SEMATAN) {
                throw ValidationException::withMessages([
                    'sematkan' => 'Sudah ' . self::MAKS_SEMATAN . ' chat disematkan. Lepas salah satu dulu.',
                ]);
            }

            $row->update(['disematkan_pada' => now()]);
        });

        return response()->json(['disematkan' => (bool) $pin]);
    }

    /**
     * Chat yang dibisukan tidak memunculkan notifikasi; angka belum dibaca tetap bertambah.
     */
    public function mute(Request $request, ChatConversation $conversation): JsonResponse
    {
        $userId = (int) $request->user()->id_user;
        $this->authorizeParticipant($conversation, $userId);
        $mute = (bool) $request->validate(['bisukan' => ['required', 'boolean']])['bisukan'];

        $conversation->participants()
            ->where('id_user', $userId)
            ->update(['dibisukan_pada' => $mute ? now() : null]);

        return response()->json(['dibisukan' => $mute]);
    }

    /**
     * Hapus chat dari daftar pengguna ini saja. Peserta lain tetap melihat semua pesan.
     */
    public function clear(Request $request, ChatConversation $conversation): JsonResponse
    {
        $userId = (int) $request->user()->id_user;
        $this->authorizeParticipant($conversation, $userId);

        $conversation->participants()->where('id_user', $userId)->update([
            'dihapus_sampai' => (int) $conversation->messages()->max('id_message'),
            'disematkan_pada' => null,
        ]);

        // Tab lain milik pengguna yang sama ikut diperbarui.
        event(new ChatUpdated('changed', (int) $conversation->id_conversation, [$userId], $userId));

        return response()->json(['dihapus' => true]);
    }

    /**
     * Laporan yang boleh dibuka pengirim, untuk disisipkan nomor tiketnya ke pesan.
     */
    public function reports(Request $request): JsonResponse
    {
        $user = $request->user();
        $q = trim((string) ($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? ''));

        if (!$user->hasAnyPermission(self::HAK_BUKA_LAPORAN)) {
            return response()->json(['data' => []]);
        }

        $candidates = LaporanKerusakan::query()
            ->with('mesin')
            ->when($q !== '', fn (Builder $query) => $query->where(
                fn (Builder $sub) => $sub
                    ->where('nomor_tiket', 'like', '%' . $q . '%')
                    ->orWhereHas('mesin', fn (Builder $mesin) => $mesin
                        ->where('nama_mesin', 'like', '%' . $q . '%')
                        ->orWhere('kode_mesin', 'like', '%' . $q . '%'))
            ))
            ->unless($user->hasPermission('dashboard.analytics'), fn (Builder $query) => $query->where(
                // Saringan kasar supaya sedikit yang diperiksa; keputusannya tetap di LaporanKerusakanPolicy.
                fn (Builder $sub) => $sub
                    ->where('id_user', $user->id_user)
                    ->orWhereIn('status_laporan', ['menunggu_verifikasi_leader', 'disetujui_leader'])
                    ->orWhereHas('verifikasi', fn (Builder $v) => $v->where('id_leader', $user->id_user))
                    ->orWhereIn('id_line_produksi', $user->leaderLines()->select('id_line_produksi'))
                    ->orWhere(fn (Builder $t) => $t->responsibleTechnician((int) $user->id_user))
            ))
            ->orderByDesc('id_laporan_kerusakan')
            ->limit(150)
            ->get();

        return response()->json([
            'data' => $candidates->lazy()
                ->filter(fn (LaporanKerusakan $laporan) => $user->can('view', $laporan))
                ->take(30)
                ->map(fn (LaporanKerusakan $laporan) => [
                    'tiket' => $laporan->nomor_tiket,
                    'mesin' => $laporan->mesin?->nama_mesin ?? 'Mesin tidak ditemukan',
                    'badge' => Formatter::statusLaporanBadge($laporan->status_laporan),
                ])
                ->values()
                ->all(),
        ]);
    }

    /**
     * Tujuan nomor tiket yang diklik di dalam pesan.
     */
    public function ticket(Request $request, string $nomor): RedirectResponse
    {
        $user = $request->user();
        $laporan = LaporanKerusakan::where('nomor_tiket', $nomor)->first();

        if ($laporan && $user->hasAnyPermission(self::HAK_BUKA_LAPORAN) && $user->can('view', $laporan)) {
            return redirect()->route('laporan.show', $laporan->id_laporan_kerusakan);
        }

        // Pesan yang sama untuk tiket yang tidak ada dan yang tidak boleh dibuka.
        return redirect()->route('chat.index')->with('warning', "Laporan {$nomor} tidak dapat Anda buka.");
    }

    /**
     * Tanpa parameter: halaman terbaru. `before`: riwayat lama. `after`: pesan baru.
     */
    public function messages(Request $request, ChatConversation $conversation): JsonResponse
    {
        $userId = (int) $request->user()->id_user;
        $this->authorizeParticipant($conversation, $userId);

        $data = $request->validate([
            'after' => ['nullable', 'integer', 'min:0'],
            'before' => ['nullable', 'integer', 'min:1'],
            'since' => ['nullable', 'integer', 'min:0'],
        ]);

        // Mundur beberapa detik agar perubahan yang sedang disimpan tidak terlewat.
        $serverTime = now()->subSeconds(5)->timestamp;

        $visible = fn () => $conversation->messages()
            ->terlihatOleh($userId)
            ->with([
                'sender' => fn ($q) => $q->withTrashed()->with('role'),
                'attachments',
            ]);

        $query = $visible();

        // Pesan lama yang diedit/dihapus sejak sinkronisasi terakhir.
        $changed = collect();

        if (isset($data['since'])) {
            $since = Carbon::createFromTimestamp((int) $data['since'], config('app.timezone'));
            $changed = $visible()
                ->where(fn ($q) => $q->where('edited_at', '>=', $since)->orWhere('removed_at', '>=', $since))
                ->orderByDesc('id_message')
                ->limit(self::SYNC_SIZE)
                ->get();
        }

        if (isset($data['after'])) {
            $messages = $query->where('id_message', '>', $data['after'])
                ->orderBy('id_message')
                ->limit(self::SYNC_SIZE)
                ->get();
            $hasMore = $messages->count() === self::SYNC_SIZE;
        } else {
            $messages = $query
                ->when(isset($data['before']), fn ($q) => $q->where('id_message', '<', $data['before']))
                ->orderByDesc('id_message')
                ->limit(self::PAGE_SIZE + 1)
                ->get();
            $hasMore = $messages->count() > self::PAGE_SIZE;
            $messages = $messages->take(self::PAGE_SIZE)->reverse();
        }

        return response()->json([
            'data' => $messages->map(fn (ChatMessage $m) => $this->messagePayload($m))->values(),
            'changed' => $changed->map(fn (ChatMessage $m) => $this->messagePayload($m))->values(),
            'server_time' => $serverTime,
            'has_more' => $hasMore,
            'read_up_to' => $this->readUpTo($conversation, $userId),
        ]);
    }

    public function send(Request $request, ChatConversation $conversation): JsonResponse
    {
        $user = $request->user();
        $userId = (int) $user->id_user;
        $this->authorizeParticipant($conversation, $userId);

        $data = $request->validate([
            'isi' => ['nullable', 'required_without:files', 'string', 'max:4000'],
            'files' => ['nullable', 'array', 'max:5'],
            'files.*' => ['file', 'max:5120', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv'],
        ], [
            'isi.required_without' => 'Tulis pesan atau pilih berkas terlebih dahulu.',
            'isi.max' => 'Pesan maksimal 4000 karakter.',
            'files.max' => 'Maksimal 5 berkas per pesan.',
            'files.*.max' => 'Ukuran setiap berkas maksimal 5 MB.',
            'files.*.uploaded' => 'Berkas gagal diunggah.',
            'files.*.mimes' => 'Jenis berkas tidak didukung. Gunakan gambar, PDF, Office, TXT, atau CSV.',
        ]);

        if ($conversation->isPersonal()) {
            $otherId = (int) $conversation->personal_user_one_id === $userId
                ? $conversation->personal_user_two_id
                : $conversation->personal_user_one_id;

            if (!$this->activeUsers()->whereKey($otherId)->exists()) {
                throw ValidationException::withMessages([
                    'isi' => 'Penerima sudah nonaktif sehingga pesan tidak dapat dikirim.',
                ]);
            }
        }

        $files = $data['files'] ?? [];
        $stored = [];

        try {
            foreach ($files as $file) {
                $path = $file->store('chat/' . $conversation->id_conversation, self::DISK);

                if (!$path) {
                    throw new \RuntimeException('Lampiran chat gagal disimpan.');
                }

                $stored[] = [
                    'original_filename' => mb_substr($file->getClientOriginalName(), 0, 255),
                    'file_path' => $path,
                    'mime_type' => mb_substr((string) $file->getMimeType(), 0, 100),
                    'file_size' => $file->getSize(),
                ];
            }

            $message = DB::transaction(function () use ($conversation, $userId, $data, $stored) {
                $type = 'text';

                if ($stored !== []) {
                    $type = collect($stored)->every(fn ($f) => str_starts_with($f['mime_type'], 'image/'))
                        ? 'image'
                        : 'document';
                }

                $message = ChatMessage::create([
                    'id_conversation' => $conversation->id_conversation,
                    'id_sender' => $userId,
                    'message_type' => $type,
                    'isi' => $data['isi'] ?? null,
                ]);

                $message->attachments()->createMany($stored);

                return $message;
            });
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete(array_column($stored, 'file_path'));

            throw $e;
        }

        event(new ChatUpdated(
            'message',
            (int) $conversation->id_conversation,
            $this->participantIds($conversation),
            $userId,
            $user->nama_user,
            ChatUpdated::previewOf($message)
        ));

        // Pesan sudah tersimpan; antrean yang bermasalah tidak boleh membuatnya tampak gagal terkirim.
        rescue(fn () => SendChatPushJob::untuk((int) $conversation->id_conversation, $userId));

        return response()->json([
            'data' => $this->messagePayload($message->load(['sender.role', 'attachments'])),
        ], 201);
    }

    public function updateMessage(Request $request, ChatMessage $message): JsonResponse
    {
        $userId = (int) $request->user()->id_user;
        $conversation = $message->conversation()->firstOrFail();
        $this->authorizeParticipant($conversation, $userId);

        $data = $request->validate([
            'isi' => ['required', 'string', 'max:4000'],
        ], [
            'isi.required' => 'Isi pesan tidak boleh kosong.',
            'isi.max' => 'Pesan maksimal 4000 karakter.',
        ]);

        $message = DB::transaction(function () use ($message, $userId, $data) {
            $locked = $this->lockOwnMessage($message, $userId);

            if ($locked->isi !== $data['isi']) {
                $locked->update(['isi' => $data['isi'], 'edited_at' => now()]);
            }

            return $locked;
        });

        $this->broadcastChange('changed', $conversation, $userId);

        return response()->json([
            'data' => $this->messagePayload($message->load(['sender.role', 'attachments'])),
        ]);
    }

    /**
     * Hapus untuk semua: isi dan berkas benar-benar dibuang, penandanya tetap ada.
     */
    public function destroyMessage(Request $request, ChatMessage $message): JsonResponse
    {
        $userId = (int) $request->user()->id_user;
        $conversation = $message->conversation()->firstOrFail();
        $this->authorizeParticipant($conversation, $userId);

        $paths = DB::transaction(function () use ($message, $userId) {
            $locked = $this->lockOwnMessage($message, $userId);
            $paths = $locked->attachments()->pluck('file_path')->all();

            $locked->attachments()->delete();
            $locked->update(['isi' => null, 'removed_at' => now()]);

            return $paths;
        });

        Storage::disk(self::DISK)->delete($paths);
        $this->broadcastChange('changed', $conversation, $userId);

        return response()->json([
            'data' => $this->messagePayload($message->fresh(['sender.role', 'attachments'])),
        ]);
    }

    public function members(Request $request, ChatConversation $conversation): JsonResponse
    {
        $userId = (int) $request->user()->id_user;
        $this->authorizeGroup($conversation, $userId);
        $this->pastikanAdaAdmin($conversation);

        return $this->memberResponse($conversation, $userId);
    }

    public function addMembers(Request $request, ChatConversation $conversation): JsonResponse
    {
        $user = $request->user();
        $userId = (int) $user->id_user;
        $this->authorizeGroup($conversation, $userId, true);

        $data = $request->validate([
            'user_ids' => ['required', 'array', 'min:1', 'max:49'],
            'user_ids.*' => ['integer', 'distinct'],
        ], ['user_ids.required' => 'Pilih minimal satu orang.']);

        $ids = array_map('intval', $data['user_ids']);

        if ($this->activeUsers()->whereKey($ids)->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'user_ids' => 'Ada pengguna yang tidak ditemukan atau sudah nonaktif.',
            ]);
        }

        $added = DB::transaction(function () use ($conversation, $ids) {
            // Kunci grup agar batas anggota tetap benar saat ada permintaan bersamaan.
            ChatConversation::whereKey($conversation->id_conversation)->lockForUpdate()->firstOrFail();

            $current = $this->participantIds($conversation);
            $added = array_values(array_diff($ids, $current));

            if (count($current) + count($added) > self::MAX_MEMBERS) {
                throw ValidationException::withMessages([
                    'user_ids' => 'Grup maksimal berisi ' . self::MAX_MEMBERS . ' orang.',
                ]);
            }

            foreach ($added as $id) {
                $conversation->participants()->create([
                    'id_user' => $id,
                    'role_in_conversation' => 'member',
                    'joined_at' => now(),
                ]);
            }

            return $added;
        });

        if ($added !== []) {
            event(new ChatUpdated(
                'conversation',
                (int) $conversation->id_conversation,
                $added,
                $userId,
                $user->nama_user,
                'Menambahkan Anda ke grup ' . $conversation->name
            ));
            $this->broadcastChange('members', $conversation, $userId, except: $added);
        }

        return $this->memberResponse($conversation, $userId);
    }

    /**
     * Admin mengeluarkan anggota, atau anggota keluar sendiri.
     */
    public function removeMember(Request $request, ChatConversation $conversation, int $user): JsonResponse
    {
        $userId = (int) $request->user()->id_user;
        $this->authorizeGroup($conversation, $userId, $user !== $userId);

        DB::transaction(function () use ($conversation, $user) {
            ChatConversation::whereKey($conversation->id_conversation)->lockForUpdate()->firstOrFail();

            $conversation->participants()->where('id_user', $user)->firstOrFail()->delete();

            $this->pastikanAdaAdmin($conversation);
        });

        $this->broadcastChange('members', $conversation, $userId, also: [$user]);

        return $user === $userId
            ? response()->json(['left' => true])
            : $this->memberResponse($conversation, $userId);
    }

    /** Kabari peserta lain bahwa user sedang menulis. Tidak disimpan. */
    public function typing(Request $request, ChatConversation $conversation): JsonResponse
    {
        $user = $request->user();
        $userId = (int) $user->id_user;
        $this->authorizeParticipant($conversation, $userId);

        event(new ChatUpdated(
            'typing',
            (int) $conversation->id_conversation,
            array_values(array_diff($this->participantIds($conversation), [$userId])),
            $userId,
            $user->nama_user
        ));

        return response()->json(status: 204);
    }

    public function markRead(Request $request, ChatConversation $conversation): JsonResponse
    {
        $userId = (int) $request->user()->id_user;
        $this->authorizeParticipant($conversation, $userId);

        $data = $request->validate(['up_to' => ['required', 'integer', 'min:1']]);

        $ids = $conversation->messages()
            ->where('id_message', '<=', $data['up_to'])
            ->terlihatOleh($userId)
            ->belumDibacaOleh($userId)
            ->pluck('id_message');

        foreach ($ids->chunk(500) as $chunk) {
            // insertOrIgnore: dua tab dapat menandai pesan yang sama bersamaan.
            ChatMessageRead::insertOrIgnore($chunk->map(fn ($id) => [
                'id_message' => $id,
                'id_user' => $userId,
                'read_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ])->all());
        }

        if ($ids->isNotEmpty()) {
            event(new ChatUpdated(
                'read',
                (int) $conversation->id_conversation,
                $this->participantIds($conversation),
                $userId
            ));
        }

        return response()->json(['marked' => $ids->count()]);
    }

    public function attachment(Request $request, ChatAttachment $attachment)
    {
        abort_unless(
            ChatMessage::whereKey($attachment->id_message)
                ->terlihatOleh((int) $request->user()->id_user)
                ->exists(),
            403,
            'Anda tidak dapat membuka lampiran ini.'
        );

        $disk = Storage::disk(self::DISK);
        abort_unless($disk->exists($attachment->file_path), 404);

        $headers = ['Content-Type' => $attachment->mime_type];

        // Hanya gambar yang ditampilkan langsung; dokumen selalu diunduh.
        return str_starts_with($attachment->mime_type, 'image/')
            ? $disk->response($attachment->file_path, $attachment->original_filename, $headers)
            : $disk->download($attachment->file_path, $attachment->original_filename, $headers);
    }

    private function activeUsers(): Builder
    {
        return User::query()
            ->where('status_aktif', true)
            ->where(fn (Builder $q) => $q
                ->whereNull('tanggal_berakhir_join')
                ->orWhereDate('tanggal_berakhir_join', '>', now()->toDateString()));
    }

    private function authorizeParticipant(ChatConversation $conversation, int $userId): void
    {
        abort_unless(
            $conversation->participants()->where('id_user', $userId)->exists(),
            403,
            'Anda bukan peserta percakapan ini.'
        );
    }

    private function authorizeGroup(ChatConversation $conversation, int $userId, bool $admin = false): void
    {
        $this->authorizeParticipant($conversation, $userId);
        abort_unless($conversation->isGroup(), 422, 'Percakapan ini bukan grup.');

        if ($admin) {
            $this->pastikanAdaAdmin($conversation);

            abort_unless(
                $conversation->participants()
                    ->where('id_user', $userId)
                    ->where('role_in_conversation', 'admin')
                    ->exists(),
                403,
                'Hanya admin grup yang dapat mengatur anggota.'
            );
        }
    }

    /**
     * Grup harus selalu punya admin yang aktif. Bila semua admin keluar atau
     * akunnya nonaktif, anggota aktif terlama menggantikan.
     */
    private function pastikanAdaAdmin(ChatConversation $conversation): void
    {
        $aktif = fn () => $conversation->participants()->whereIn('id_user', $this->activeUsers()->select('id_user'));

        if (!$aktif()->where('role_in_conversation', 'admin')->exists()) {
            $aktif()
                ->orderBy('joined_at')
                ->orderBy('id_participant')
                ->first()
                ?->update(['role_in_conversation' => 'admin']);
        }
    }

    private function lockOwnMessage(ChatMessage $message, int $userId): ChatMessage
    {
        $locked = ChatMessage::whereKey($message->id_message)->lockForUpdate()->firstOrFail();

        abort_unless((int) $locked->id_sender === $userId, 403, 'Anda hanya dapat mengubah pesan sendiri.');
        abort_if($locked->removed_at !== null, 422, 'Pesan ini sudah dihapus.');

        return $locked;
    }

    /**
     * @param  array<int, int>  $also
     * @param  array<int, int>  $except
     */
    private function broadcastChange(
        string $aksi,
        ChatConversation $conversation,
        int $userId,
        array $also = [],
        array $except = []
    ): void {
        event(new ChatUpdated(
            $aksi,
            (int) $conversation->id_conversation,
            array_values(array_diff([...$this->participantIds($conversation), ...$also], $except)),
            $userId
        ));
    }

    private function memberResponse(ChatConversation $conversation, int $userId): JsonResponse
    {
        $participants = $conversation->participants()
            ->with(['user' => fn ($q) => $q->withTrashed()->with('role')])
            ->orderBy('role_in_conversation')
            ->orderBy('joined_at')
            ->orderBy('id_participant')
            ->get();

        return response()->json([
            'data' => $participants->filter(fn (ChatParticipant $p) => $p->user)
                ->map(fn (ChatParticipant $p) => [
                    ...$this->userPayload($p->user),
                    'admin' => $p->role_in_conversation === 'admin',
                ])->values(),
            'is_admin' => $participants->contains(
                fn (ChatParticipant $p) => (int) $p->id_user === $userId && $p->role_in_conversation === 'admin'
            ),
        ]);
    }

    /**
     * @return array<int, int>
     */
    private function participantIds(ChatConversation $conversation): array
    {
        return $conversation->participants()
            ->pluck('id_user')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * ID pesan terakhir yang sudah dibaca oleh seluruh peserta lain.
     * Di grup, anggota yang akunnya nonaktif tidak ditunggu.
     */
    private function readUpTo(ChatConversation $conversation, int $userId): int
    {
        $joinedAfter = ChatMessage::query()
            ->selectRaw('MAX(id_message)')
            ->whereColumn('chat_messages.id_conversation', 'chat_participants.id_conversation')
            ->whereColumn('chat_messages.created_at', '<', 'chat_participants.joined_at');

        $lastRead = ChatMessageRead::query()
            ->selectRaw('MAX(chat_message_reads.id_message)')
            ->join('chat_messages', 'chat_messages.id_message', '=', 'chat_message_reads.id_message')
            ->whereColumn('chat_messages.id_conversation', 'chat_participants.id_conversation')
            ->whereColumn('chat_message_reads.id_user', 'chat_participants.id_user');

        // Pesan sebelum anggota baru bergabung tidak menunggu dibaca olehnya.
        return (int) $conversation->participants()
            ->where('id_user', '!=', $userId)
            ->when($conversation->isGroup(), fn ($q) => $q->whereIn('id_user', $this->activeUsers()->select('id_user')))
            ->select('id_participant')
            ->addSelect(['joined_after' => $joinedAfter, 'last_read' => $lastRead])
            ->get()
            ->map(fn (ChatParticipant $p) => max((int) $p->joined_after, (int) $p->last_read))
            ->min();
    }

    private function conversationQuery(int $userId): Builder
    {
        return ChatConversation::query()
            ->with([
                'participants.user' => fn ($q) => $q->withTrashed()->with('role'),
                'latestMessage.sender' => fn ($q) => $q->withTrashed(),
            ])
            ->withMax('messages as last_message_id', 'id_message')
            ->withCount(['messages as unread_count' => function (Builder $q) use ($userId) {
                $q->terlihatOleh($userId)->belumDibacaOleh($userId);
            }]);
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => (int) $user->id_user,
            'nama' => $user->nama_user,
            'role' => $user->role?->nama_role,
            'inisial' => AvatarHelper::initials((string) $user->nama_user),
            'foto' => $user->foto_profil_url,
            'warna' => Formatter::roleBadge($user->role?->nama_role)['class'],
        ];
    }

    private function conversationPayload(ChatConversation $conversation, int $userId): array
    {
        $members = $conversation->participants->pluck('user')->filter();
        $other = $conversation->isPersonal()
            ? $members->first(fn (User $u) => (int) $u->id_user !== $userId)
            : null;
        $name = $conversation->isGroup() ? $conversation->name : ($other?->nama_user ?? 'Pengguna');
        $last = $conversation->latestMessage;
        $mine = $conversation->participants->firstWhere('id_user', $userId);

        if ($last && $mine && ($last->created_at->lt($mine->joined_at) || $last->id_message <= (int) $mine->dihapus_sampai)) {
            $last = null;
        }

        return [
            'id' => (int) $conversation->id_conversation,
            'type' => $conversation->conversation_type,
            'nama' => $name,
            'inisial' => AvatarHelper::initials((string) $name),
            'foto' => $other?->foto_profil_url,
            'keterangan' => $conversation->isGroup()
                ? $members->pluck('nama_user')->join(', ')
                : $other?->role?->nama_role,
            'anggota' => $conversation->isGroup() ? $members->count() : null,
            'warna' => $conversation->isGroup() ? null : Formatter::roleBadge($other?->role?->nama_role)['class'],
            'unread' => (int) $conversation->unread_count,
            'disematkan' => $mine?->disematkan_pada !== null,
            'dibisukan' => $mine?->dibisukan_pada !== null,
            // Dihapus dari daftar dan belum ada pesan baru; hanya muncul lewat pencarian nama.
            'tersembunyi' => $last === null && $mine?->dihapus_sampai !== null,
            'last' => $last ? [
                'preview' => ChatUpdated::previewOf($last),
                'sender_id' => (int) $last->id_sender,
                'sender' => $last->sender?->nama_user,
                'waktu' => $last->created_at->toIso8601String(),
            ] : null,
        ];
    }

    private function messagePayload(ChatMessage $message): array
    {
        return [
            'id' => (int) $message->id_message,
            'sender_id' => (int) $message->id_sender,
            'sender' => $message->sender?->nama_user ?? 'Pengguna',
            'inisial' => AvatarHelper::initials((string) ($message->sender?->nama_user ?? 'Pengguna')),
            'foto' => $message->sender?->foto_profil_url,
            'warna' => Formatter::roleBadge($message->sender?->role?->nama_role)['class'],
            'isi' => $message->isi,
            'diedit' => $message->edited_at !== null && $message->removed_at === null,
            'dihapus' => $message->removed_at !== null,
            'waktu' => $message->created_at->toIso8601String(),
            'lampiran' => $message->attachments->map(fn (ChatAttachment $a) => [
                'id' => (int) $a->id_attachment,
                'nama' => $a->original_filename,
                'ukuran' => (int) $a->file_size,
                'gambar' => str_starts_with($a->mime_type, 'image/'),
                'url' => route('chat.attachment', $a->id_attachment, false),
            ])->values(),
        ];
    }
}

<?php

namespace Tests\Feature;

use App\Events\ChatUpdated;
use App\Models\ChatAttachment;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    private User $operator;

    private User $leader;

    private User $outsider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->operator = $this->makeUser('Operator');
        $this->leader = $this->makeUser('Leader Area');
        $this->outsider = $this->makeUser('Teknisi');
    }

    private function personal(): int
    {
        return $this->actingAs($this->operator)
            ->postJson('/pesan/percakapan', ['type' => 'personal', 'user_ids' => [$this->leader->id_user]])
            ->assertSuccessful()
            ->json('data.id');
    }

    public function test_guest_is_redirected_and_page_renders_for_every_role(): void
    {
        $this->get('/pesan')->assertRedirect(route('login'));
        $this->get('/login')->assertOk()->assertSee('interactive-widget=resizes-content', false);

        foreach (['Operator', 'Leader Area', 'Teknisi', 'Maintenance Support', 'Data Entry', 'CEO'] as $role) {
            $this->actingAs($this->makeUser($role))->get('/pesan')->assertOk()->assertSee('data-pesan-app=', false)->assertSee('interactive-widget=resizes-content', false);
        }
    }

    public function test_personal_conversation_is_unique_per_pair(): void
    {
        $id = $this->personal();

        $this->actingAs($this->leader)
            ->postJson('/pesan/percakapan', ['type' => 'personal', 'user_ids' => [$this->operator->id_user]])
            ->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.nama', $this->operator->nama_user);

        $this->assertSame(1, ChatConversation::count());
        $this->assertDatabaseCount('chat_participants', 2);
    }

    public function test_message_unread_and_read_receipt_flow(): void
    {
        Event::fake([ChatUpdated::class]);
        $id = $this->personal();

        // Percakapan kosong belum terlihat oleh penerima.
        $this->actingAs($this->leader)->getJson('/pesan/percakapan')->assertJsonCount(0, 'data');

        $messageId = $this->actingAs($this->operator)
            ->postJson("/pesan/percakapan/{$id}/pesan", ['isi' => 'Mesin A <b>berhenti</b>'])
            ->assertCreated()
            ->json('data.id');

        Event::assertDispatched(ChatUpdated::class, fn (ChatUpdated $e) => $e->aksi === 'message'
            && collect($e->recipientIds)->sort()->values()->all()
                === collect([$this->operator->id_user, $this->leader->id_user])->sort()->values()->all());

        $this->getJson('/pesan/belum-dibaca')->assertJsonPath('total', 0);
        $this->getJson("/pesan/percakapan/{$id}/pesan")->assertJsonPath('read_up_to', 0);

        $this->actingAs($this->leader)->getJson('/pesan/belum-dibaca')->assertJsonPath('total', 1);
        $this->getJson('/pesan/percakapan')
            ->assertJsonPath('data.0.unread', 1)
            ->assertJsonPath('data.0.last.preview', 'Mesin A <b>berhenti</b>');
        $this->postJson("/pesan/percakapan/{$id}/baca", ['up_to' => $messageId])->assertJsonPath('marked', 1);
        $this->postJson("/pesan/percakapan/{$id}/baca", ['up_to' => $messageId])->assertJsonPath('marked', 0);
        $this->getJson('/pesan/belum-dibaca')->assertJsonPath('total', 0);

        $this->actingAs($this->operator)
            ->getJson("/pesan/percakapan/{$id}/pesan")
            ->assertJsonPath('read_up_to', $messageId);
    }

    public function test_non_participant_cannot_access_conversation_or_attachment(): void
    {
        Storage::fake('local');
        $id = $this->personal();

        $this->post("/pesan/percakapan/{$id}/pesan", [
            'files' => [UploadedFile::fake()->create('laporan.pdf', 20, 'application/pdf')],
        ], ['Accept' => 'application/json'])->assertCreated();

        $attachment = ChatAttachment::firstOrFail();
        Storage::disk('local')->assertExists($attachment->file_path);

        $this->actingAs($this->leader)->get("/pesan/lampiran/{$attachment->id_attachment}")
            ->assertOk()
            ->assertDownload('laporan.pdf');

        $this->actingAs($this->outsider);
        $this->get("/pesan/lampiran/{$attachment->id_attachment}")->assertForbidden();
        $this->getJson("/pesan/percakapan/{$id}/pesan")->assertForbidden();
        $this->postJson("/pesan/percakapan/{$id}/pesan", ['isi' => 'x'])->assertForbidden();
        $this->postJson("/pesan/percakapan/{$id}/baca", ['up_to' => 1])->assertForbidden();
        $this->getJson('/pesan/percakapan')->assertJsonCount(0, 'data');
        $this->getJson('/pesan/belum-dibaca')->assertJsonPath('total', 0);
    }

    public function test_group_read_receipt_waits_for_all_members(): void
    {
        $id = $this->actingAs($this->operator)->postJson('/pesan/percakapan', [
            'type' => 'group',
            'name' => 'Tim Line A',
            'user_ids' => [$this->leader->id_user, $this->outsider->id_user],
        ])->assertCreated()->assertJsonPath('data.nama', 'Tim Line A')->json('data.id');

        $messageId = $this->postJson("/pesan/percakapan/{$id}/pesan", ['isi' => 'Halo tim'])->json('data.id');

        $this->actingAs($this->leader)->postJson("/pesan/percakapan/{$id}/baca", ['up_to' => $messageId]);
        $this->actingAs($this->operator)->getJson("/pesan/percakapan/{$id}/pesan")->assertJsonPath('read_up_to', 0);

        $this->actingAs($this->outsider)->postJson("/pesan/percakapan/{$id}/baca", ['up_to' => $messageId]);
        $this->actingAs($this->operator)->getJson("/pesan/percakapan/{$id}/pesan")->assertJsonPath('read_up_to', $messageId);
    }

    public function test_message_pagination_and_sync(): void
    {
        $id = $this->personal();
        $conversation = ChatConversation::findOrFail($id);
        $ids = [];

        for ($i = 1; $i <= 35; $i++) {
            $ids[] = $conversation->messages()->create([
                'id_sender' => $this->operator->id_user,
                'message_type' => 'text',
                'isi' => 'Pesan ' . $i,
            ])->id_message;
        }

        $this->getJson("/pesan/percakapan/{$id}/pesan")
            ->assertJsonCount(30, 'data')
            ->assertJsonPath('has_more', true)
            ->assertJsonPath('data.29.isi', 'Pesan 35');
        $this->getJson("/pesan/percakapan/{$id}/pesan?before={$ids[5]}")
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('has_more', false);
        $this->getJson("/pesan/percakapan/{$id}/pesan?after={$ids[32]}")
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.isi', 'Pesan 34');
    }

    public function test_validation_and_inactive_recipient(): void
    {
        $id = $this->personal();

        $this->postJson("/pesan/percakapan/{$id}/pesan", ['isi' => '   '])->assertJsonValidationErrors('isi');
        $this->post("/pesan/percakapan/{$id}/pesan", [
            'files' => [UploadedFile::fake()->create('virus.php', 1, 'text/x-php')],
        ], ['Accept' => 'application/json'])->assertJsonValidationErrors('files.0');
        $this->postJson('/pesan/percakapan', ['type' => 'personal', 'user_ids' => [$this->operator->id_user]])
            ->assertJsonValidationErrors('user_ids.0');
        $this->postJson('/pesan/percakapan', ['type' => 'group', 'user_ids' => [$this->leader->id_user]])
            ->assertJsonValidationErrors('name');

        $this->leader->update(['status_aktif' => false]);

        $this->postJson("/pesan/percakapan/{$id}/pesan", ['isi' => 'Halo'])->assertJsonValidationErrors('isi');
        $this->getJson('/pesan/kontak')->assertJsonMissing(['id' => $this->leader->id_user]);
    }

    public function test_message_is_saved_when_websocket_server_is_down(): void
    {
        $id = $this->personal();
        $this->useDeadReverb();

        $this->postJson("/pesan/percakapan/{$id}/pesan", ['isi' => 'Tetap terkirim'])->assertCreated();
        $this->assertSame('Tetap terkirim', ChatMessage::firstOrFail()->isi);
    }

    public function test_report_action_succeeds_when_websocket_server_is_down(): void
    {
        $data = $this->makeMasterData();
        $laporan = $this->makeReport($this->operator, $data['mesinA']);
        $this->placeLeader($this->leader, $data['lineA']->id_line_produksi);
        $this->useDeadReverb();

        $this->actingAs($this->leader)->post(route('leader.laporan.verify', $laporan), [
            'hasil_verifikasi' => 'disetujui',
            'tingkat_urgensi' => 'tinggi',
            'catatan_verifikasi' => 'Segera ditangani.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('disetujui_leader', $laporan->fresh()->status_laporan);
    }

    private function useDeadReverb(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'k',
            'broadcasting.connections.reverb.secret' => 's',
            'broadcasting.connections.reverb.app_id' => '1',
            'broadcasting.connections.reverb.options' => ['host' => '127.0.0.1', 'port' => 9, 'scheme' => 'http', 'useTLS' => false],
        ]);
    }

    private function group(User ...$members): int
    {
        return $this->actingAs($this->operator)->postJson('/pesan/percakapan', [
            'type' => 'group',
            'name' => 'Tim',
            'user_ids' => array_map(fn (User $u) => $u->id_user, $members),
        ])->assertCreated()->json('data.id');
    }

    public function test_message_body_is_encrypted_in_database(): void
    {
        $id = $this->personal();
        $this->postJson("/pesan/percakapan/{$id}/pesan", ['isi' => 'Rahasia pabrik'])
            ->assertJsonPath('data.isi', 'Rahasia pabrik');

        $raw = DB::table('chat_messages')->value('isi');
        $this->assertStringNotContainsString('Rahasia', $raw);
        $this->assertSame('Rahasia pabrik', Crypt::decryptString($raw));

        // Baris rusak tidak menggagalkan seluruh percakapan.
        DB::table('chat_messages')->update(['isi' => 'rusak']);
        $this->getJson("/pesan/percakapan/{$id}/pesan")->assertOk()
            ->assertJsonPath('data.0.isi', '[Pesan tidak dapat dibuka]');
    }

    public function test_longest_message_fits_encrypted_column(): void
    {
        $id = $this->personal();
        $isi = str_repeat('😀', 4000);

        $this->postJson("/pesan/percakapan/{$id}/pesan", ['isi' => $isi])->assertCreated();
        // Batas kolom TEXT MySQL.
        $this->assertLessThan(65535, strlen(DB::table('chat_messages')->value('isi')));
    }

    public function test_migration_encrypts_existing_plaintext_once_and_can_be_reverted(): void
    {
        $id = $this->personal();
        $migration = require database_path('migrations/2026_12_23_000001_encrypt_and_extend_chat_messages_table.php');
        $migration->down();
        DB::table('chat_messages')->insert([
            'id_conversation' => $id, 'id_sender' => $this->operator->id_user, 'message_type' => 'text',
            'isi' => 'Pesan lama', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $migration->up();
        $this->assertNotSame('Pesan lama', DB::table('chat_messages')->value('isi'));
        $this->assertSame('Pesan lama', ChatMessage::firstOrFail()->isi);

        $migration->down();
        $this->assertSame('Pesan lama', DB::table('chat_messages')->value('isi'));
        $migration->up();
    }

    public function test_sender_can_edit_and_delete_own_message_only(): void
    {
        Storage::fake('local');
        $id = $this->personal();
        $messageId = $this->post("/pesan/percakapan/{$id}/pesan", [
            'isi' => 'Awal',
            'files' => [UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')],
        ], ['Accept' => 'application/json'])->json('data.id');
        $path = ChatAttachment::firstOrFail()->file_path;
        $since = now()->subSecond()->timestamp;

        $this->actingAs($this->leader);
        $this->putJson("/pesan/pesan/{$messageId}", ['isi' => 'x'])->assertForbidden();
        $this->deleteJson("/pesan/pesan/{$messageId}")->assertForbidden();
        $this->actingAs($this->outsider)->deleteJson("/pesan/pesan/{$messageId}")->assertForbidden();

        $this->actingAs($this->operator);
        $this->putJson("/pesan/pesan/{$messageId}", ['isi' => ' '])->assertJsonValidationErrors('isi');
        $this->putJson("/pesan/pesan/{$messageId}", ['isi' => 'Revisi'])
            ->assertOk()->assertJsonPath('data.isi', 'Revisi')->assertJsonPath('data.diedit', true);

        $this->actingAs($this->leader)
            ->getJson("/pesan/percakapan/{$id}/pesan?after={$messageId}&since={$since}")
            ->assertJsonCount(0, 'data')->assertJsonPath('changed.0.isi', 'Revisi');

        $this->actingAs($this->operator)->deleteJson("/pesan/pesan/{$messageId}")
            ->assertOk()->assertJsonPath('data.dihapus', true)->assertJsonPath('data.isi', null);
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseCount('chat_attachments', 0);
        $this->putJson("/pesan/pesan/{$messageId}", ['isi' => 'lagi'])->assertStatus(422);

        $this->actingAs($this->leader)->getJson('/pesan/belum-dibaca')->assertJsonPath('total', 0);
        $this->getJson('/pesan/percakapan')->assertJsonPath('data.0.last.preview', 'Pesan dihapus');
    }

    public function test_group_admin_manages_members_and_new_member_sees_only_new_messages(): void
    {
        $id = $this->group($this->leader);
        $old = $this->postJson("/pesan/percakapan/{$id}/pesan", ['isi' => 'Sebelum'])->json('data.id');
        $this->actingAs($this->leader)->postJson("/pesan/percakapan/{$id}/baca", ['up_to' => $old]);
        $this->postJson("/pesan/percakapan/{$id}/anggota", ['user_ids' => [$this->outsider->id_user]])->assertForbidden();
        $this->deleteJson("/pesan/percakapan/{$id}/anggota/{$this->operator->id_user}")->assertForbidden();

        $this->travel(5)->seconds();
        $this->actingAs($this->operator)
            ->postJson("/pesan/percakapan/{$id}/anggota", ['user_ids' => [$this->outsider->id_user]])
            ->assertOk()->assertJsonCount(3, 'data')->assertJsonPath('is_admin', true);
        $this->getJson("/pesan/percakapan/{$id}/pesan")->assertJsonPath('read_up_to', $old);

        $this->actingAs($this->outsider)->getJson("/pesan/percakapan/{$id}/pesan")->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/pesan/percakapan')->assertJsonPath('data.0.last', null)->assertJsonPath('data.0.unread', 0);
        $this->getJson('/pesan/belum-dibaca')->assertJsonPath('total', 0);

        $this->actingAs($this->operator)->postJson("/pesan/percakapan/{$id}/pesan", ['isi' => 'Sesudah']);
        $this->actingAs($this->outsider)->getJson("/pesan/percakapan/{$id}/pesan")
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.isi', 'Sesudah');

        $this->actingAs($this->operator)
            ->deleteJson("/pesan/percakapan/{$id}/anggota/{$this->outsider->id_user}")->assertOk()->assertJsonCount(2, 'data');
        $this->actingAs($this->outsider)->getJson("/pesan/percakapan/{$id}/pesan")->assertForbidden();
        $this->getJson('/pesan/belum-dibaca')->assertJsonPath('total', 0);
    }

    public function test_remaining_member_becomes_admin_when_last_admin_leaves(): void
    {
        $id = $this->group($this->leader, $this->outsider);

        $this->deleteJson("/pesan/percakapan/{$id}/anggota/{$this->operator->id_user}")->assertOk()->assertJsonPath('left', true);
        $this->actingAs($this->leader)->getJson("/pesan/percakapan/{$id}/anggota")
            ->assertJsonPath('is_admin', true)->assertJsonCount(2, 'data');
    }

    public function test_group_gets_active_admin_when_admin_is_deactivated(): void
    {
        // Urutan anggota: leader (nonaktif), lalu outsider.
        $id = $this->group($this->leader, $this->outsider);
        $this->operator->update(['status_aktif' => false]);
        $this->leader->update(['status_aktif' => false]);
        $baru = $this->makeUser('Teknisi');

        $this->actingAs($this->outsider)->getJson("/pesan/percakapan/{$id}/anggota")->assertOk()->assertJsonPath('is_admin', true);
        $this->postJson("/pesan/percakapan/{$id}/anggota", ['user_ids' => [$baru->id_user]])->assertOk();
        $this->deleteJson("/pesan/percakapan/{$id}/anggota/{$this->operator->id_user}")->assertOk();

        // Selama ada admin aktif, anggota lain tidak ikut naik.
        $this->actingAs($baru)->getJson("/pesan/percakapan/{$id}/anggota")->assertJsonPath('is_admin', false);
    }

    public function test_leaving_admin_is_replaced_by_active_member(): void
    {
        $id = $this->group($this->leader, $this->outsider);
        $this->leader->update(['status_aktif' => false]);

        $this->deleteJson("/pesan/percakapan/{$id}/anggota/{$this->operator->id_user}")->assertOk();
        $this->assertDatabaseHas('chat_participants', [
            'id_conversation' => $id, 'id_user' => $this->outsider->id_user, 'role_in_conversation' => 'admin',
        ]);
    }

    public function test_group_read_receipt_ignores_deactivated_members(): void
    {
        $id = $this->group($this->leader, $this->outsider);
        $pesan = $this->postJson("/pesan/percakapan/{$id}/pesan", ['isi' => 'Halo'])->json('data.id');
        $this->actingAs($this->leader)->postJson("/pesan/percakapan/{$id}/baca", ['up_to' => $pesan]);

        $this->actingAs($this->operator)->getJson("/pesan/percakapan/{$id}/pesan")->assertJsonPath('read_up_to', 0);
        $this->outsider->update(['status_aktif' => false]);
        $this->getJson("/pesan/percakapan/{$id}/pesan")->assertJsonPath('read_up_to', $pesan);

        // Tidak ada lagi yang bisa membaca.
        $this->leader->update(['status_aktif' => false]);
        $this->getJson("/pesan/percakapan/{$id}/pesan")->assertJsonPath('read_up_to', 0);
    }

    public function test_personal_conversation_rejects_member_changes(): void
    {
        $id = $this->personal();

        $this->postJson("/pesan/percakapan/{$id}/anggota", ['user_ids' => [$this->outsider->id_user]])->assertStatus(422);
        $this->deleteJson("/pesan/percakapan/{$id}/anggota/{$this->operator->id_user}")->assertStatus(422);
    }

    public function test_csp_allows_configured_reverb_origin(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.options' => ['host' => '127.0.0.1', 'port' => 8080, 'scheme' => 'http'],
        ]);

        $this->assertStringContainsString(
            'ws://127.0.0.1:8080',
            $this->get('/login')->headers->get('Content-Security-Policy')
        );
    }
}

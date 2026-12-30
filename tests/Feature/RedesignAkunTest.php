<?php

namespace Tests\Feature;

use App\Events\ChatUpdated;
use App\Models\ChatParticipant;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Notifications\LaporanStatusNotification;
use App\Support\Perangkat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class RedesignAkunTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    private User $operator;

    private User $leader;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->operator = $this->makeUser('Operator');
        $this->leader = $this->makeUser('Leader Area');
        Event::fake([ChatUpdated::class]);
    }

    private function chat(?User $lawan = null): int
    {
        return $this->actingAs($this->operator)
            ->postJson('/pesan/percakapan', ['type' => 'personal', 'user_ids' => [($lawan ?? $this->leader)->id_user]])
            ->assertSuccessful()
            ->json('data.id');
    }

    private function tulis(User $dari, int $chat, string $isi): int
    {
        return $this->actingAs($dari)->postJson("/pesan/percakapan/{$chat}/pesan", ['isi' => $isi])->assertCreated()->json('data.id');
    }

    private function daftar(User $user): array
    {
        return $this->actingAs($user)->getJson('/pesan/percakapan')->assertOk()->json('data');
    }

    public function test_pinned_chat_is_first_for_that_user_only(): void
    {
        $lama = $this->chat();
        $this->tulis($this->operator, $lama, 'Lama');
        $baru = $this->chat($this->makeUser('Teknisi'));
        $this->tulis($this->operator, $baru, 'Baru');
        $this->assertSame([$baru, $lama], array_column($this->daftar($this->operator), 'id'));

        $this->actingAs($this->operator)->putJson("/pesan/percakapan/{$lama}/sematan", ['sematkan' => true])->assertOk();

        $daftar = $this->daftar($this->operator);
        $this->assertSame([$lama, $baru], array_column($daftar, 'id'));
        $this->assertTrue($daftar[0]['disematkan']);
        $this->assertFalse($this->daftar($this->leader)[0]['disematkan']);

        $this->actingAs($this->operator)->putJson("/pesan/percakapan/{$lama}/sematan", ['sematkan' => false])->assertOk();
        $this->assertSame([$baru, $lama], array_column($this->daftar($this->operator), 'id'));
    }

    public function test_at_most_five_chats_can_be_pinned(): void
    {
        $chats = collect(range(1, 6))->map(fn () => $this->chat($this->makeUser('Teknisi')));

        foreach ($chats->take(5) as $id) {
            $this->actingAs($this->operator)->putJson("/pesan/percakapan/{$id}/sematan", ['sematkan' => true])->assertOk();
        }

        $this->putJson("/pesan/percakapan/{$chats->last()}/sematan", ['sematkan' => true])->assertUnprocessable();
        // Menyematkan ulang yang sudah tersemat bukan sematan keenam.
        $this->putJson("/pesan/percakapan/{$chats->first()}/sematan", ['sematkan' => true])->assertOk();
        $this->assertSame(5, ChatParticipant::whereNotNull('disematkan_pada')->count());
    }

    public function test_cleared_chat_is_hidden_for_that_user_until_a_new_message(): void
    {
        $id = $this->chat();
        $this->tulis($this->leader, $id, 'Pesan lama');
        $this->actingAs($this->operator)->putJson("/pesan/percakapan/{$id}/sematan", ['sematkan' => true])->assertOk();

        $this->deleteJson("/pesan/percakapan/{$id}")->assertOk();

        $milikOperator = $this->daftar($this->operator)[0];
        $this->assertTrue($milikOperator['tersembunyi']);
        $this->assertFalse($milikOperator['disematkan']);
        $this->assertNull($milikOperator['last']);
        $this->getJson('/pesan/belum-dibaca')->assertJsonPath('total', 0);
        $this->getJson("/pesan/percakapan/{$id}/pesan")->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/pesan/cari?q=lama')->assertJsonCount(0, 'data');

        // Lawan bicara tidak terpengaruh.
        $this->assertFalse($this->daftar($this->leader)[0]['tersembunyi']);
        $this->getJson("/pesan/percakapan/{$id}/pesan")->assertJsonCount(1, 'data');

        $this->tulis($this->leader, $id, 'Pesan baru');
        $milikOperator = $this->daftar($this->operator)[0];
        $this->assertFalse($milikOperator['tersembunyi']);
        $this->assertSame(1, $milikOperator['unread']);
        $this->getJson("/pesan/percakapan/{$id}/pesan")->assertJsonCount(1, 'data')->assertJsonPath('data.0.isi', 'Pesan baru');
    }

    public function test_only_participants_can_pin_or_clear(): void
    {
        $id = $this->chat();
        $luar = $this->makeUser('Teknisi');

        $this->actingAs($luar)->putJson("/pesan/percakapan/{$id}/sematan", ['sematkan' => true])->assertForbidden();
        $this->actingAs($luar)->deleteJson("/pesan/percakapan/{$id}")->assertForbidden();
    }

    public function test_search_finds_encrypted_text_only_in_own_chats(): void
    {
        $id = $this->chat();
        $this->tulis($this->operator, $id, 'Bearing conveyor sudah aus');
        $this->tulis($this->operator, $id, 'Oke');

        $this->getJson('/pesan/cari?q=BEARING')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.conversation_id', $id)
            ->assertJsonPath('data.0.preview', 'Bearing conveyor sudah aus');
        $this->actingAs($this->makeUser('Teknisi'))->getJson('/pesan/cari?q=bearing')->assertJsonCount(0, 'data');
    }

    public function test_report_picker_and_ticket_link_follow_report_access(): void
    {
        $laporan = $this->laporan('ditolak_leader');

        $this->actingAs($this->operator)->getJson('/pesan/laporan?q=' . $laporan->nomor_tiket)->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.tiket', $laporan->nomor_tiket);
        $this->get(route('chat.ticket', $laporan->nomor_tiket))->assertRedirect(route('laporan.show', $laporan->id_laporan_kerusakan));

        foreach (['Operator', 'Teknisi', 'Leader Area', 'Data Entry'] as $role) {
            $this->actingAs($this->makeUser($role))->getJson('/pesan/laporan')->assertOk()->assertJsonCount(0, 'data');
            $this->get(route('chat.ticket', $laporan->nomor_tiket))->assertRedirect(route('chat.index'))->assertSessionHas('warning');
        }
    }

    public function test_temporary_password_uses_its_own_page_and_normal_change_uses_popup(): void
    {
        $this->actingAs($this->operator)->get(route('profile.password'))
            ->assertRedirect(route('profile.edit'))->assertSessionHas('buka_password');
        $this->get(route('profile.edit'))->assertSee('data-buka-awal', false);

        $this->operator->forceFill(['wajib_ganti_password' => true])->save();
        $this->get(route('profile.password'))->assertOk()->assertSee('Password sementara')->assertDontSee('id="sidebar"', false);

        $this->post(route('profile.password.update'), ['password_lama' => 'Password123', 'password' => 'Password123', 'password_confirmation' => 'Password123'])
            ->assertSessionHasErrors('password');
        $this->post(route('profile.password.update'), ['password_lama' => 'Password123', 'password' => 'PasswordBaru9', 'password_confirmation' => 'PasswordBaru9'])
            ->assertRedirect(route('dashboard'));
        $this->assertFalse($this->operator->fresh()->wajib_ganti_password);
    }

    public function test_notifications_can_be_searched_and_marked_read_one_by_one(): void
    {
        $laporan = $this->laporan('selesai');
        $this->operator->notify(new LaporanStatusNotification($laporan, 'Laporan Conveyor dinyatakan selesai.'));
        $this->operator->notify(new LaporanStatusNotification($laporan, 'Tingkat urgensi laporan diubah menjadi Tinggi.'));
        $satu = $this->operator->notifications()->get()->first(fn ($n) => str_contains($n->data['pesan'], 'Conveyor'));

        $this->actingAs($this->operator)->get(route('notifications.index', ['search' => 'CONVEYOR']))->assertOk()
            ->assertViewHas('daftar', fn ($daftar) => $daftar->total() === 1);
        $this->get(route('notifications.index', ['search' => ['x']]))->assertOk();

        $this->postJson(route('notifications.mark-read', $satu->id))->assertOk()->assertJsonPath('belum', 1);
        $this->get(route('notifications.index', ['filter' => 'belum']))
            ->assertViewHas('daftar', fn ($daftar) => $daftar->total() === 1)
            ->assertSee('Urgensi laporan diubah');

        $this->actingAs($this->leader)->postJson(route('notifications.mark-read', $satu->id))->assertNotFound();
    }

    public function test_device_names_are_readable(): void
    {
        $this->assertSame('Chrome di Android', Perangkat::nama('Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/130.0 Mobile Safari/537.36'));
        $this->assertSame('Edge di Windows', Perangkat::nama('Mozilla/5.0 (Windows NT 10.0) Chrome/130.0 Safari/537.36 Edg/130.0'));
        $this->assertSame('Browser', Perangkat::nama(null));
    }

    private function laporan(string $status): LaporanKerusakan
    {
        return $this->makeReport($this->operator, $this->makeMasterData()['mesinA'], ['status_laporan' => $status, 'nomor_tiket' => 'LPN-20261224091530-K7D']);
    }
}

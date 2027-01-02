<?php

namespace Tests\Feature;

use App\Jobs\SendTelegramNotificationJob;
use App\Models\NotificationDeliveryLog;
use App\Models\Role;
use App\Models\TelegramConnection;
use App\Models\User;
use App\Services\Notifications\TelegramBotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

/** Data Entry boleh mengurus akun CEO, tetapi semua CEO aktif harus tahu. */
class KabarCeoTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    private User $admin;

    private User $ceo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->admin = $this->makeUser('Data Entry', ['nama_user' => 'Sari']);
        $this->ceo = $this->makeUser('CEO', ['nama_user' => 'Hendra']);
        $this->actingAs($this->admin)->withSession(['auth.password_confirmed_at' => now()->getTimestamp()]);
        Http::preventStrayRequests();
    }

    /** @return list<string> */
    private function kabar(User $user): array
    {
        return $user->notifications()->get()->pluck('data.pesan')->all();
    }

    private function idRole(string $nama): int
    {
        return Role::where('nama_role', $nama)->value('id_role');
    }

    private function impor(array $data, bool $lama): void
    {
        $this->postJson(route('master.users.import.simpan'), [
            'awal' => true,
            'sumber' => 'Data tempelan',
            'baris' => [['no' => 2, 'lama' => $lama, 'data' => $data]],
        ])->assertOk()->assertJson(['tertunda' => 0]);
    }

    private function resetSandi(User $user)
    {
        return $this->post(route('master.users.reset-password', $user), [
            'password_baru' => 'SandiBaru123!',
            'password_baru_confirmation' => 'SandiBaru123!',
        ]);
    }

    public function test_membuat_akun_ceo_dikabarkan_ke_ceo_lama_saja(): void
    {
        $nonaktif = $this->makeUser('CEO', ['status_aktif' => false]);

        $this->post(route('master.users.store'), [
            'nik_cara' => 'sendiri', 'nik' => 'CEOBARU', 'id_role' => $this->idRole('CEO'), 'nama_user' => 'Budi',
            'password' => 'SandiBaru123!', 'password_confirmation' => 'SandiBaru123!', 'status_aktif' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertSame(["Sari ({$this->admin->nik}) membuat akun CEO Budi (CEOBARU). Periksa Audit Log bila Anda tidak mengetahuinya."], $this->kabar($this->ceo));
        $this->assertSame([], $this->kabar(User::where('nik', 'CEOBARU')->first()));
        $this->assertSame([], $this->kabar($nonaktif));
        $this->assertSame([], $this->kabar($this->admin));
    }

    public function test_menjadikan_ceo_dan_mengubah_status_dikabarkan(): void
    {
        $user = $this->makeUser('Operator', ['nama_user' => 'Budi']);
        $isi = ['id_role' => $this->idRole('CEO'), 'status_aktif' => 1];

        $this->put(route('master.users.update', $user), $isi)->assertSessionHasNoErrors();
        $this->assertStringContainsString('menjadikan Budi (' . $user->nik . ') CEO.', $this->kabar($this->ceo)[0]);

        // Menyimpan ulang tanpa perubahan tidak mengabari lagi.
        $this->put(route('master.users.update', $user), $isi)->assertSessionHasNoErrors();
        $this->assertCount(1, $this->kabar($this->ceo));

        $this->put(route('master.users.update', $user), ['status_aktif' => 0, 'alasan_nonaktif' => 'Uji'])->assertSessionHasNoErrors();
        $this->assertStringContainsString('menonaktifkan akun CEO Budi', implode(' ', $this->kabar($this->ceo)));

        $this->put(route('master.users.update', $user), $isi)->assertSessionHasNoErrors();
        $this->assertStringContainsString('mengaktifkan akun CEO Budi', implode(' ', $this->kabar($this->ceo)));
    }

    public function test_reset_password_ceo_dikabarkan_termasuk_ke_pemilik_akun(): void
    {
        $lain = $this->makeUser('CEO');

        $this->resetSandi($this->ceo)->assertSessionHasNoErrors();

        $this->assertStringContainsString('mereset password akun CEO Hendra', $this->kabar($this->ceo)[0]);
        $this->assertCount(1, $this->kabar($lain));
    }

    public function test_user_biasa_tidak_menimbulkan_kabar(): void
    {
        $user = $this->makeUser('Operator');

        $this->resetSandi($user)->assertSessionHasNoErrors();
        $this->put(route('master.users.update', $user), ['id_role' => $this->idRole('Teknisi'), 'status_aktif' => 1])->assertSessionHasNoErrors();

        $this->assertSame([], $this->kabar($this->ceo));
    }

    public function test_import_mengabari_dengan_aturan_yang_sama(): void
    {
        $this->impor(['nama_user' => 'Budi', 'nik' => 'CEOIMPOR', 'role' => 'CEO'], false);
        $this->assertStringContainsString('membuat akun CEO Budi (CEOIMPOR)', $this->kabar($this->ceo)[0]);

        $operator = $this->makeUser('Operator', ['nama_user' => 'Tono']);
        $this->impor(['nama_user' => 'Tono', 'nik' => $operator->nik, 'role' => 'CEO'], true);
        $this->assertStringContainsString('menjadikan Tono', implode(' ', $this->kabar($this->ceo)));

        $this->impor(['nama_user' => 'Hendra', 'nik' => $this->ceo->nik, 'password' => 'SandiBaru123!'], true);
        $this->assertStringContainsString('mereset password akun CEO Hendra', implode(' ', $this->kabar($this->ceo)));

        $jumlah = count($this->kabar($this->ceo));
        $this->impor(['nama_user' => 'Hendra', 'nik' => $this->ceo->nik, 'kota_lahir' => 'Batam'], true);
        $this->assertCount($jumlah, $this->kabar($this->ceo));
    }

    public function test_mengubah_izin_role_ke_atau_dari_ceo_dikabarkan(): void
    {
        $role = Role::where('nama_role', 'Teknisi')->first();
        $this->put(route('master.roles.update', $role), ['nama_role' => 'Teknisi', 'hak_akses' => ['teknisi', 'ceo']])->assertSessionHasNoErrors();
        $this->assertStringContainsString('mengubah izin role Teknisi yang memuat akses CEO', $this->kabar($this->ceo)[0]);

        // Akses dicabut dari role CEO: pemegangnya tetap dikabari walau bukan CEO lagi.
        $this->put(route('master.roles.update', $this->ceo->role), ['nama_role' => 'Pengawas', 'hak_akses' => ['operator']])->assertSessionHasNoErrors();
        $this->assertStringContainsString('role Pengawas', implode(' ', $this->kabar($this->ceo)));
    }

    public function test_kabar_tampil_dan_membuka_audit_log(): void
    {
        $this->resetSandi($this->ceo);
        $this->ceo->refresh()->forceFill(['wajib_ganti_password' => false])->save();
        $kabar = $this->ceo->notifications()->first();

        $this->actingAs($this->ceo);
        $this->get(route('notifications.index'))->assertOk()->assertSee('Akun CEO diubah');
        $this->get(route('notifications.read', $kabar->id))->assertRedirect(route('system.audit-log.index'));
        $this->assertNotNull($kabar->fresh()->read_at);
    }

    public function test_kabar_dikirim_ke_telegram_tanpa_laporan(): void
    {
        config(['telegram.enabled' => true, 'telegram.bot_token' => '123456:TEST-BOT-TOKEN', 'telegram.bot_username' => 'UjiBot', 'queue.default' => 'null']);
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
        TelegramConnection::create(['id_user' => $this->ceo->id_user, 'chat_id' => '777', 'connected_at' => now()]);

        $this->resetSandi($this->ceo)->assertSessionHasNoErrors();

        $log = NotificationDeliveryLog::sole();
        (new SendTelegramNotificationJob($log->id))->handle(app(TelegramBotService::class));

        $this->assertSame('sent', $log->fresh()->status);
        Http::assertSent(fn ($r) => $r['chat_id'] == '777' && str_contains($r['text'], 'mereset password akun CEO Hendra') && !str_contains($r['text'], 'SandiBaru123!'));
    }
}

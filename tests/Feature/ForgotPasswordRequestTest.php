<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class ForgotPasswordRequestTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    protected User $operator;

    protected User $dataEntry;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withSession(['auth.password_confirmed_at' => now()->getTimestamp()]);

        $this->seedRoles();
        $this->operator = $this->makeUser('Operator');
        $this->dataEntry = $this->makeUser('Data Entry');
    }

    private function requestReset(string $nik)
    {
        return $this->from(route('password.forgot'))
            ->post(route('password.forgot.store'), ['nik' => $nik]);
    }

    public function test_login_page_links_to_forgot_password_page(): void
    {
        $this->get(route('login'))->assertOk()->assertSee(route('password.forgot'));
        $this->get(route('password.forgot'))->assertOk()->assertSee('Kirim permintaan');
        $this->actingAs($this->operator)->get(route('password.forgot'))->assertRedirect();
    }

    public function test_request_notifies_only_active_users_who_can_reset_passwords(): void
    {
        $secondDataEntry = $this->makeUser('Data Entry');
        $inactiveDataEntry = $this->makeUser('Data Entry', ['status_aktif' => false]);
        $leader = $this->makeUser('Leader Area');
        $oldPassword = $this->operator->password;

        $this->requestReset(' ' . strtolower($this->operator->nik) . ' ')
            ->assertRedirect(route('password.forgot'))
            ->assertSessionHas('success');

        $this->assertSame(1, $this->dataEntry->notifications()->count());
        $this->assertSame(1, $secondDataEntry->notifications()->count());
        $this->assertSame(0, $inactiveDataEntry->notifications()->count());
        $this->assertSame(0, $leader->notifications()->count());

        $data = $this->dataEntry->notifications()->first()->data;
        $this->assertSame($this->operator->id_user, $data['reset_user_id']);
        $this->assertStringContainsString($this->operator->nik, $data['pesan']);

        // Permintaan saja tidak boleh mengubah akun.
        $this->assertSame($oldPassword, $this->operator->fresh()->password);
        $this->assertFalse($this->operator->fresh()->wajib_ganti_password);
        $this->assertSame(1, AuditLog::where('action', 'PASSWORD_RESET_REQUEST')
            ->where('subject_id', $this->operator->id_user)->count());
    }

    public function test_response_does_not_reveal_whether_nik_is_registered_or_active(): void
    {
        $inactive = $this->makeUser('Operator', ['status_aktif' => false]);

        $messages = collect([$this->operator->nik, 'TIDAKADA1', $inactive->nik])
            ->map(fn ($nik) => $this->requestReset($nik)->assertSessionHasNoErrors()->getSession()->get('success'));

        $this->assertCount(1, $messages->unique());
        $this->assertSame(1, $this->dataEntry->notifications()->count());
    }

    public function test_repeated_request_for_same_account_is_not_notified_twice(): void
    {
        $this->requestReset($this->operator->nik)->assertSessionHas('success');
        $this->requestReset($this->operator->nik)->assertSessionHas('success');
        $this->assertSame(1, $this->dataEntry->notifications()->count());

        $this->travel(16)->minutes();
        $this->requestReset($this->operator->nik);
        $this->assertSame(2, $this->dataEntry->notifications()->count());
    }

    public function test_requests_are_limited_per_ip_and_nik_is_required(): void
    {
        $this->requestReset('')->assertSessionHasErrors('nik');

        for ($i = 0; $i < 10; $i++) {
            $this->requestReset('SALAH' . $i)->assertSessionHasNoErrors();
        }

        $this->requestReset($this->operator->nik)->assertSessionHasErrors('nik');
        $this->assertSame(0, $this->dataEntry->notifications()->count());
    }

    public function test_notification_opens_reset_form_only_with_permission(): void
    {
        $this->requestReset($this->operator->nik);
        $notification = $this->dataEntry->notifications()->first();

        $this->actingAs($this->dataEntry)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Permintaan reset password')
            ->assertSee(route('notifications.read', $notification->id));

        $this->get(route('notifications.read', $notification->id))
            ->assertRedirect(route('master.users.edit', $this->operator) . '#reset-password');
        $this->assertNotNull($notification->fresh()->read_at);
        $this->get(route('master.users.edit', $this->operator))
            ->assertOk()->assertSee('id="reset-password"', false);

        // Data Entry yang kemudian pindah role tidak boleh diarahkan ke form.
        $this->dataEntry->update(['id_role' => $this->operator->id_role]);
        $this->actingAs($this->dataEntry->fresh())
            ->get(route('notifications.read', $notification->id))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('warning');
    }

    public function test_finished_reset_clears_request_for_all_data_entry(): void
    {
        $secondDataEntry = $this->makeUser('Data Entry');
        $otherOperator = $this->makeUser('Operator');
        $this->requestReset($this->operator->nik);
        $this->requestReset($otherOperator->nik);

        $this->actingAs($this->dataEntry)
            ->post(route('master.users.reset-password', $this->operator), [
                'password_baru' => 'Sementara#2026',
                'password_baru_confirmation' => 'Sementara#2026',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue($this->operator->fresh()->wajib_ganti_password);
        $this->assertSame(1, $secondDataEntry->unreadNotifications()->count());
        $this->assertSame(
            $otherOperator->id_user,
            $secondDataEntry->unreadNotifications()->first()->data['reset_user_id']
        );
    }
}

<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class ValidationProfileAndAccessTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    protected array $master;

    protected User $operator;

    protected User $dataEntry;

    protected User $leader;

    protected User $teknisi;

    protected User $support;

    protected User $ceo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withSession(['auth.password_confirmed_at' => now()->getTimestamp()]);

        $this->seedRoles();
        $this->master = $this->makeMasterData();

        $this->operator = $this->makeUser('Operator');
        $this->dataEntry = $this->makeUser('Data Entry');
        $this->leader = $this->makeUser('Leader Area');
        $this->teknisi = $this->makeUser('Teknisi');
        $this->support = $this->makeUser('Maintenance Support');
        $this->ceo = $this->makeUser('CEO');

        $this->placeOperator($this->operator, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);
        $this->placeLeader($this->leader, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);
        $this->placeTeknisi($this->teknisi, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);

        Storage::fake('public');
    }

    public function test_password_page_shows_requirements_and_backend_rejects_weak_passwords(): void
    {
        $page = $this->actingAs($this->operator)
            ->get(route('profile.edit'))
            ->assertOk();

        $page->assertSee('Minimal 8 karakter');
        $page->assertSee('maxlength="72"', false);
        $page->assertSee('Huruf besar');
        $page->assertSee('Huruf kecil');
        $page->assertSee('Angka');
        $page->assertSee('data-password-requirements="password"', false);

        $this->actingAs($this->operator)
            ->from(route('profile.password'))
            ->post(route('profile.password.update'), [
                'password_lama' => 'Password123',
                'password' => 'lemah',
                'password_confirmation' => 'lemah',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('Password123', $this->operator->fresh()->password));

        // Melebihi 72 karakter.
        $tooLong = str_repeat('Aa1', 25);

        $this->actingAs($this->operator)
            ->from(route('profile.password'))
            ->post(route('profile.password.update'), [
                'password_lama' => 'Password123',
                'password' => $tooLong,
                'password_confirmation' => $tooLong,
            ])
            ->assertSessionHasErrors('password');

        // Konfirmasi tidak cocok.
        $this->actingAs($this->operator)
            ->from(route('profile.password'))
            ->post(route('profile.password.update'), [
                'password_lama' => 'Password123',
                'password' => 'PasswordBaru9',
                'password_confirmation' => 'PasswordBaru8',
            ])
            ->assertSessionHasErrors('password');

        // Password lama salah.
        $this->actingAs($this->operator)
            ->from(route('profile.password'))
            ->post(route('profile.password.update'), [
                'password_lama' => 'SalahPassword1',
                'password' => 'PasswordBaru9',
                'password_confirmation' => 'PasswordBaru9',
            ])
            ->assertSessionHasErrors('password_lama');

        $this->actingAs($this->operator)
            ->post(route('profile.password.update'), [
                'password_lama' => 'Password123',
                'password' => 'PasswordBaru9',
                'password_confirmation' => 'PasswordBaru9',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('PasswordBaru9', $this->operator->fresh()->password));
    }

    public function test_user_management_validates_password_email_and_phone(): void
    {
        $createPage = $this->actingAs($this->dataEntry)
            ->get(route('master.users.create'))
            ->assertOk();

        $createPage->assertSee('data-password-requirements="password"', false);
        $createPage->assertSee('data-validate-phone', false);
        $createPage->assertSee('Minimal 8 karakter');

        $operatorRole = Role::where('nama_role', 'Operator')->firstOrFail();

        $this->actingAs($this->dataEntry)
            ->from(route('master.users.create'))
            ->post(route('master.users.store'), [
                'nama_user' => 'User Tidak Valid',
                'id_role' => $operatorRole->id_role,
                'email' => 'bukan-email',
                'nomor_telepon' => '12ab',
                'password' => 'lemah',
                'password_confirmation' => 'lemah',
                'status_aktif' => '1',
            ])
            ->assertSessionHasErrors(['email', 'nomor_telepon', 'password']);

        $this->assertDatabaseMissing('users', ['nama_user' => 'User Tidak Valid']);

        $email = 'operator.baru@example.test';

        $response = $this->actingAs($this->dataEntry)
            ->post(route('master.users.store'), [
                'nama_user' => 'Operator Baru',
                'id_role' => $operatorRole->id_role,
                'email' => $email,
                'nomor_telepon' => '+62 812-3456-7890',
                'password' => 'PasswordKuat9',
                'password_confirmation' => 'PasswordKuat9',
                'status_aktif' => '1',
            ])
            ->assertSessionHas('success');

        $created = User::where('email', $email)->firstOrFail();
        $response->assertRedirect(route('master.users.edit', $created));
        $this->assertTrue(Hash::check('PasswordKuat9', $created->password));
        $this->assertSame('+62 812-3456-7890', $created->nomor_telepon);

        // Email duplikat ditolak.
        $this->actingAs($this->dataEntry)
            ->from(route('master.users.create'))
            ->post(route('master.users.store'), [
                'nama_user' => 'Operator Duplikat',
                'id_role' => $operatorRole->id_role,
                'email' => $email,
                'password' => 'PasswordKuat9',
                'password_confirmation' => 'PasswordKuat9',
                'status_aktif' => '1',
            ])
            ->assertSessionHasErrors('email');

        // Halaman edit menampilkan checklist reset password.
        $this->actingAs($this->dataEntry)
            ->get(route('master.users.edit', $this->operator))
            ->assertOk()
            ->assertSee('data-password-requirements="password_baru"', false);

        // Reset password tetap wajib password kuat.
        $this->actingAs($this->dataEntry)
            ->from(route('master.users.edit', $this->operator))
            ->post(route('master.users.reset-password', $this->operator), [
                'password_baru' => 'lemah',
                'password_baru_confirmation' => 'lemah',
            ])
            ->assertSessionHasErrors('password_baru');

        $this->actingAs($this->dataEntry)
            ->post(route('master.users.reset-password', $this->operator), [
                'password_baru' => 'ResetKuat9',
                'password_baru_confirmation' => 'ResetKuat9',
            ])
            ->assertRedirect(route('master.users.edit', $this->operator));

        $this->assertTrue(Hash::check('ResetKuat9', $this->operator->fresh()->password));
        $this->assertTrue((bool) $this->operator->fresh()->wajib_ganti_password);
    }

    public function test_profile_normalization_validates_email_phone_and_birth_date(): void
    {
        $page = $this->actingAs($this->operator)
            ->get(route('profile.edit'))
            ->assertOk();

        $page->assertSee('data-periksa="data-diri"', false);

        $this->actingAs($this->operator)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'email' => 'bukan-email',
                'nomor_telepon' => '12ab',
                'tanggal_lahir' => now()->addDay()->toDateString(),
                'kota_lahir' => 'Bandung',
            ])
            ->assertSessionHasErrors(['email', 'nomor_telepon', 'tanggal_lahir']);

        // Email milik user lain ditolak.
        $this->actingAs($this->operator)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'email' => $this->leader->email,
                'nomor_telepon' => '081234567890',
            ])
            ->assertSessionHasErrors('email');

        // Nomor kurang dari 10 digit ditolak.
        $this->actingAs($this->operator)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'email' => 'operator.valid@example.test',
                'nomor_telepon' => '0812-345',
            ])
            ->assertSessionHasErrors('nomor_telepon');

        $this->actingAs($this->operator)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'email' => 'operator.valid@example.test',
                'nomor_telepon' => '+62 812-3456-7890',
                'tanggal_lahir' => now()->subYears(25)->toDateString(),
                'kota_lahir' => 'Bandung',
            ])
            ->assertSessionHasNoErrors();

        $fresh = $this->operator->fresh();
        $this->assertSame('operator.valid@example.test', $fresh->email);
        $this->assertSame('+62 812-3456-7890', $fresh->nomor_telepon);
        $this->assertSame('Bandung', $fresh->kota_lahir);
    }

    public function test_profile_photo_replacement_preserves_old_file_on_invalid_upload_and_deletes_after_success(): void
    {
        Storage::disk('public')->put('foto_profil/lama.jpg', 'old');
        $this->operator->update(['foto_profil' => 'foto_profil/lama.jpg']);

        // File bukan gambar ditolak dan foto lama tetap ada.
        $this->actingAs($this->operator)
            ->from(route('profile.edit'))
            ->post(route('profile.foto.update'), [
                'foto_profil' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'),
            ])
            ->assertSessionHasErrors('foto_profil');

        $this->assertSame('foto_profil/lama.jpg', $this->operator->fresh()->foto_profil);
        Storage::disk('public')->assertExists('foto_profil/lama.jpg');

        $newPhoto = UploadedFile::fake()->image('baru.jpg', 120, 120);

        $this->actingAs($this->operator)
            ->from(route('profile.edit'))
            ->post(route('profile.foto.update'), [
                'foto_profil' => $newPhoto,
            ])
            ->assertSessionHas('success');

        $fresh = $this->operator->fresh();
        $this->assertNotSame('foto_profil/lama.jpg', $fresh->foto_profil);
        $this->assertStringStartsWith('foto_profil/', $fresh->foto_profil);
        Storage::disk('public')->assertExists($fresh->foto_profil);
        Storage::disk('public')->assertMissing('foto_profil/lama.jpg');

        $this->actingAs($this->operator)
            ->delete(route('profile.foto.delete'))
            ->assertSessionHas('success');

        $this->assertNull($this->operator->fresh()->foto_profil);
        Storage::disk('public')->assertMissing($fresh->foto_profil);
    }

    public function test_six_roles_have_expected_page_access(): void
    {
        $cases = [
            [$this->operator, 'laporan.create', 200],
            [$this->operator, 'laporan.index', 200],
            [$this->operator, 'master.users.index', 403],
            [$this->operator, 'leader.laporan.index', 403],
            [$this->operator, 'teknisi.laporan.index', 403],
            [$this->operator, 'ceo.laporan.index', 403],

            [$this->leader, 'dashboard', 200],
            [$this->leader, 'leader.laporan.index', 200],
            [$this->leader, 'leader.laporan.history', 200],
            [$this->leader, 'laporan.index', 200],
            [$this->leader, 'laporan.create', 403],
            [$this->leader, 'teknisi.laporan.index', 403],
            [$this->leader, 'master.users.index', 403],
            [$this->leader, 'ceo.laporan.index', 403],

            [$this->teknisi, 'teknisi.laporan.index', 200],
            [$this->teknisi, 'laporan.index', 200],
            [$this->teknisi, 'laporan.create', 403],
            [$this->teknisi, 'leader.laporan.index', 403],
            [$this->teknisi, 'master.users.index', 403],

            [$this->support, 'dashboard', 200],
            [$this->support, 'mesin.index', 200],
            [$this->support, 'master.users.index', 403],
            [$this->support, 'laporan.index', 403],
            [$this->support, 'laporan.create', 403],

            [$this->dataEntry, 'dashboard', 200],
            [$this->dataEntry, 'master.users.index', 200],
            [$this->dataEntry, 'master.users.create', 200],
            [$this->dataEntry, 'master.roles.index', 200],
            [$this->dataEntry, 'laporan.index', 403],
            [$this->dataEntry, 'laporan.create', 403],
            [$this->dataEntry, 'leader.laporan.index', 403],

            [$this->ceo, 'dashboard', 200],
            [$this->ceo, 'ceo.laporan.index', 200],
            [$this->ceo, 'ceo.laporan.history', 200],
            [$this->ceo, 'laporan.create', 403],
            [$this->ceo, 'laporan.index', 403],
            [$this->ceo, 'master.users.index', 403],
            [$this->ceo, 'leader.laporan.index', 403],
            [$this->ceo, 'teknisi.laporan.index', 403],
        ];

        foreach ($cases as [$user, $routeName, $expectedStatus]) {
            $response = $this->actingAs($user)->get(route($routeName));

            $this->assertSame(
                $expectedStatus,
                $response->status(),
                "Route {$routeName} untuk {$user->nama_user} diharapkan {$expectedStatus}, didapat {$response->status()}."
            );
        }
    }

    public function test_array_filters_in_the_address_are_ignored(): void
    {
        $operator = $this->makeUser('Operator');
        $ceo = $this->makeUser('CEO');

        $this->actingAs($operator)->get('/laporan?status[]=x&search[]=y')->assertOk();
        $this->actingAs($ceo)->get('/ceo/laporan?periode[]=x&search[]=y')->assertOk();
    }
}

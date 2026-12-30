<?php

namespace Tests\Feature;

use App\Models\LampiranLaporan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class LampiranLaporanEndpointTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    protected array $master;

    protected User $operator;

    protected User $leader;

    protected User $ceo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->master = $this->makeMasterData();

        $this->operator = $this->makeUser('Operator');
        $this->leader = $this->makeUser('Leader Area');
        $this->ceo = $this->makeUser('CEO');

        $this->placeOperator($this->operator, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);
        $this->placeLeader($this->leader, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);

        Storage::fake('public');
        Storage::fake('local');
    }

    protected function fixtureBytes(string $type): string
    {
        return match ($type) {
            'jpg', 'jpeg' => base64_decode(
                '/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AVN//2Q=='
            ),
            'png' => base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9Zl9sAAAAASUVORK5CYII='
            ),
            'webp' => base64_decode(
                'UklGRiQAAABXRUJQVlA4IBgAAAAwAQCdASoBAAEAAwA0JaQAA3AA/vuUAAA='
            ),
            'pdf' => "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n",
        };
    }

    protected function makeAttachment(
        LaporanKerusakan $laporan,
        string $path,
        string $bytes,
        string $mimeType
    ): LampiranLaporan {
        Storage::disk('public')->put($path, $bytes);

        return LampiranLaporan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'jenis' => 'kerusakan',
            'file_path' => $path,
            'file_type' => $mimeType,
            'diunggah_oleh' => $this->operator->id_user,
        ]);
    }

    public function test_config_files_do_not_emit_leading_output_that_corrupts_binary_responses(): void
    {
        foreach (glob(config_path('*.php')) as $configFile) {
            $contents = file_get_contents($configFile);

            $this->assertStringStartsWith(
                '<?php',
                $contents,
                basename($configFile) . ' must not emit output before the PHP opening tag.'
            );
        }
    }

    public function test_owner_receives_inline_attachment_with_expected_mime_and_body_for_supported_formats(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);

        $cases = [
            ['laporan/kerusakan/foto.jpg', 'jpg', 'image/jpeg'],
            ['laporan/kerusakan/foto.jpeg', 'jpeg', 'image/jpeg'],
            ['laporan/kerusakan/foto.png', 'png', 'image/png'],
            ['laporan/kerusakan/foto.webp', 'webp', 'image/webp'],
            ['laporan/kerusakan/dokumen.pdf', 'pdf', 'application/pdf'],
        ];

        foreach ($cases as [$path, $fixtureType, $expectedMime]) {
            $bytes = $this->fixtureBytes($fixtureType);
            $lampiran = $this->makeAttachment($laporan, $path, $bytes, $expectedMime);

            $response = $this->actingAs($this->operator)
                ->get(route('laporan.lampiran', [$laporan, $lampiran]));

            $response->assertOk();
            $this->assertSame($expectedMime, $response->headers->get('Content-Type'));
            $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
            $this->assertStringStartsWith('inline;', (string) $response->headers->get('Content-Disposition'));
            $this->assertStringContainsString(basename($path), (string) $response->headers->get('Content-Disposition'));
            $this->assertSame($bytes, $response->streamedContent());
        }
    }

    public function test_lampiran_baru_tidak_masuk_folder_yang_bisa_dibuka_tanpa_login(): void
    {
        $this->actingAs($this->operator)->post(route('laporan.store'), [
            'id_mesin' => $this->master['mesinA']->id_mesin,
            'deskripsi_kerusakan' => 'Mesin berhenti mendadak dan berbunyi keras.',
            'tingkat_urgensi' => 'tinggi',
            'lampiran' => [UploadedFile::fake()->createWithContent('foto.png', $this->fixtureBytes('png'))],
        ])->assertSessionHasNoErrors();

        $lampiran = LampiranLaporan::sole();
        Storage::disk('local')->assertExists($lampiran->file_path);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $alamat = route('laporan.lampiran', [$lampiran->id_laporan_kerusakan, $lampiran]);
        $this->actingAs($this->leader)->get($alamat)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAs($this->makeUser('Operator'))->get($alamat)->assertForbidden();
    }

    public function test_legacy_attachment_path_and_generic_mime_fallbacks_are_supported(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);
        $jpegBytes = $this->fixtureBytes('jpg');

        $legacy = $this->makeAttachment(
            $laporan,
            'laporan/kerusakan/arsip/lama-2025.jpg',
            $jpegBytes,
            'image/jpeg'
        );

        $response = $this->actingAs($this->operator)
            ->get(route('laporan.lampiran', [$laporan, $legacy]));

        $response->assertOk();
        $this->assertSame('image/jpeg', $response->headers->get('Content-Type'));
        $this->assertSame($jpegBytes, $response->streamedContent());

        foreach (['', 'application/octet-stream'] as $index => $storedMime) {
            $fallback = $this->makeAttachment(
                $laporan,
                "laporan/kerusakan/legacy-{$index}.jpg",
                $jpegBytes,
                $storedMime
            );

            $fallbackResponse = $this->actingAs($this->operator)
                ->get(route('laporan.lampiran', [$laporan, $fallback]));

            $fallbackResponse->assertOk();
            $this->assertSame('image/jpeg', $fallbackResponse->headers->get('Content-Type'));
            $this->assertSame($jpegBytes, $fallbackResponse->streamedContent());
        }
    }

    public function test_detail_links_and_authorized_leader_and_ceo_can_open_attachment(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);
        $bytes = $this->fixtureBytes('png');
        $lampiran = $this->makeAttachment(
            $laporan,
            'laporan/kerusakan/bukti.png',
            $bytes,
            'image/png'
        );
        $attachmentUrl = route('laporan.lampiran', [$laporan, $lampiran]);

        $this->actingAs($this->operator)
            ->get(route('laporan.show', $laporan))
            ->assertOk()
            ->assertSee($attachmentUrl, false);

        foreach ([$this->leader, $this->ceo] as $user) {
            $response = $this->actingAs($user)->get($attachmentUrl);
            $response->assertOk();
            $this->assertSame('image/png', $response->headers->get('Content-Type'));
            $this->assertSame($bytes, $response->streamedContent());
        }
    }

    public function test_missing_physical_attachment_returns_not_found(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);
        $lampiran = LampiranLaporan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'jenis' => 'kerusakan',
            'file_path' => 'laporan/kerusakan/tidak-ada.jpg',
            'file_type' => 'image/jpeg',
            'diunggah_oleh' => $this->operator->id_user,
        ]);

        $this->actingAs($this->operator)
            ->get(route('laporan.lampiran', [$laporan, $lampiran]))
            ->assertNotFound();
    }

    public function test_unauthorized_users_are_denied_attachment_access(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);
        $lampiran = $this->makeAttachment(
            $laporan,
            'laporan/kerusakan/rahasia.jpg',
            $this->fixtureBytes('jpg'),
            'image/jpeg'
        );
        $url = route('laporan.lampiran', [$laporan, $lampiran]);

        $otherOperator = $this->makeUser('Operator');
        $this->actingAs($otherOperator)->get($url)->assertForbidden();

        $teknisiLineB = $this->makeUser('Teknisi');
        $this->placeTeknisi(
            $teknisiLineB,
            $this->master['lineB']->id_line_produksi,
            $this->master['shift']->id_shift
        );
        $this->actingAs($teknisiLineB)->get($url)->assertForbidden();

        auth()->logout();
        $this->get($url)->assertRedirect(route('login'));
    }

    public function test_attachment_from_another_report_cannot_be_opened_through_cross_report_url(): void
    {
        $laporanA = $this->makeReport($this->operator, $this->master['mesinA']);
        $laporanB = $this->makeReport($this->operator, $this->master['mesinB']);
        $lampiranA = $this->makeAttachment(
            $laporanA,
            'laporan/kerusakan/milik-a.jpg',
            $this->fixtureBytes('jpg'),
            'image/jpeg'
        );

        $this->actingAs($this->operator)
            ->get(route('laporan.lampiran', [$laporanA, $lampiranA]))
            ->assertOk();

        $this->actingAs($this->operator)
            ->get(route('laporan.lampiran', [$laporanB, $lampiranA]))
            ->assertNotFound();
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class PasangAplikasiTest extends TestCase
{
    use BuildsLaporinData, RefreshDatabase;

    public function test_manifest_is_complete_and_its_icons_match_their_sizes(): void
    {
        $manifest = json_decode(file_get_contents(public_path('site.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('LaporIN', $manifest['name']);
        $this->assertSame('LaporIN', $manifest['short_name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertContains('maskable', array_column($manifest['icons'], 'purpose'));

        foreach ($manifest['icons'] as $ikon) {
            [$lebar, $tinggi] = getimagesize(public_path($ikon['src']));
            $this->assertSame($ikon['sizes'], "{$lebar}x{$tinggi}");
        }

        // Aplikasi yang dibuka tanpa login diarahkan ke halaman masuk.
        $this->get($manifest['start_url'])->assertRedirect(route('login'));
    }

    public function test_install_button_is_on_login_page_and_in_the_menu(): void
    {
        $this->seedRoles();
        $manifest = 'rel="manifest" href="' . asset('site.webmanifest') . '"';

        $this->get('/')->assertOk()->assertSee($manifest, false)->assertDontSee('beforeinstallprompt', false);
        $this->get(route('login'))->assertOk()->assertSee($manifest, false)->assertSee('data-pasang', false)->assertSee('beforeinstallprompt', false);
        $this->actingAs($this->makeUser('Operator'))->get(route('dashboard'))->assertOk()->assertSee($manifest, false)->assertSee('data-pasang', false);
    }
}

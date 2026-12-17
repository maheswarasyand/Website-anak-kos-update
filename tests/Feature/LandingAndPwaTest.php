<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\KosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingAndPwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_see_the_public_landing_page_with_real_kos_numbers(): void
    {
        $this->seed(KosSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertSee('Temukan kos.')
            ->assertSee('Daftar')
            ->assertSee(route('register'), false)
            ->assertSee('kamar tersedia')
            ->assertSee('rel="manifest"', false)
            ->assertSee('apple-touch-icon', false)
            ->assertSee('og:title', false);
    }

    public function test_landing_page_still_works_without_any_kos_data(): void
    {
        $this->get('/')->assertOk()->assertSee('Katalog belum terisi.')->assertSee(route('rooms.demo'), false);
    }

    public function test_signed_in_users_can_access_landing_and_dashboard(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertOk()->assertSee(route('dashboard'), false);
    }

    public function test_offline_page_is_public(): void
    {
        $this->get(route('offline'))->assertOk()->assertSee('Kamu sedang offline')->assertSee('Coba lagi');
    }

    public function test_manifest_is_valid_and_all_icons_exist(): void
    {
        $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('SmartKos', $manifest['name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('id', $manifest['lang']);
        $this->assertMatchesRegularExpression('/^#[0-9A-Fa-f]{6}$/', $manifest['theme_color']);

        $purposes = collect($manifest['icons'])->pluck('purpose')->all();
        $this->assertContains('any', $purposes);
        $this->assertContains('maskable', $purposes);

        foreach ($manifest['icons'] as $icon) {
            $path = public_path($icon['src']);
            $this->assertFileExists($path);
            [$width, $height] = getimagesize($path);
            $this->assertSame($icon['sizes'], $width.'x'.$height);
        }

        foreach ($manifest['shortcuts'] as $shortcut) {
            $this->assertNotEmpty($shortcut['url']);
        }
    }

    public function test_service_worker_never_caches_pages_and_falls_back_to_the_offline_screen(): void
    {
        $worker = (string) file_get_contents(public_path('sw.js'));

        $this->assertStringContainsString("const OFFLINE_URL = '/offline'", $worker);
        $this->assertStringContainsString("request.mode === 'navigate'", $worker);
        $this->assertStringContainsString('fetch(request).catch(() => caches.match(OFFLINE_URL))', $worker);
        $this->assertStringContainsString("request.method !== 'GET'", $worker);
        // Hanya aset statis yang disimpan, bukan halaman pengguna.
        $this->assertStringNotContainsString("'/dashboard'", $worker);
    }

    public function test_app_and_auth_pages_ship_the_pwa_tags(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('rel="manifest"', false);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('theme-color', false)
            ->assertDontSee('data-install-app', false)
            ->assertDontSee('Pasang aplikasi');
    }
}

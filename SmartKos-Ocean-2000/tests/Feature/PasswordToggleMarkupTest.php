<?php

namespace Tests\Feature;

use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Memastikan setiap tombol "Tampilkan" menunjuk ke kolom kata sandi yang benar,
 * dan kode JavaScript penanganannya ikut dimuat.
 */
class PasswordToggleMarkupTest extends TestCase
{
    use RefreshDatabase;

    private function assertTogglesAreWired(string $html, int $expected): void
    {
        $dom = new DOMDocument;
        @$dom->loadHTML($html);
        $xpath = new DOMXPath($dom);

        $buttons = $xpath->query('//*[@data-password-toggle]');
        $this->assertSame($expected, $buttons->length);

        foreach ($buttons as $button) {
            $target = $button->getAttribute('aria-controls');
            $this->assertNotSame('', $target, 'Tombol harus punya aria-controls.');

            $inputs = $xpath->query('//input[@id="'.$target.'"][@type="password"][@data-password-input]');
            $this->assertSame(1, $inputs->length, "Kolom #{$target} untuk tombol tampilkan tidak ditemukan.");
        }
    }

    public function test_login_and_register_toggles_point_to_real_password_fields(): void
    {
        $this->assertTogglesAreWired($this->get(route('login'))->getContent(), 1);
        $this->assertTogglesAreWired($this->get(route('register'))->getContent(), 2);
    }

    public function test_profile_toggles_point_to_real_password_fields(): void
    {
        $this->actingAs(User::factory()->create());

        $this->assertTogglesAreWired($this->get(route('profile.edit'))->getContent(), 3);
    }

    public function test_the_toggle_script_is_part_of_the_app_bundle_entry(): void
    {
        $entry = (string) file_get_contents(resource_path('js/app.js'));
        $script = (string) file_get_contents(resource_path('js/password-toggle.js'));

        $this->assertStringContainsString("import './password-toggle.js'", $entry);
        $this->assertStringContainsString('[data-password-toggle]', $script);
        $this->assertStringContainsString("input.type = reveal ? 'text' : 'password'", $script);
    }
}

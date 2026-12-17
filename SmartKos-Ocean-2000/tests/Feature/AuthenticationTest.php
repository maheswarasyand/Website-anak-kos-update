<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_login_and_registration_forms(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk ke akunmu')
            ->assertSee('data-password-toggle', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Buat akun')
            ->assertSee('data-password-toggle', false);
    }

    public function test_user_can_register_and_see_their_name_on_the_dashboard(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Ari Mahasiswa',
            'email' => ' Ari@Example.Test ',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'name' => 'Ari Mahasiswa',
            'email' => 'ari@example.test',
            'is_admin' => false,
        ]);

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->post(route('login'), [
            'email' => ' ARI@EXAMPLE.TEST ',
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ari Mahasiswa');
    }

    public function test_registered_user_can_log_in_and_log_out(): void
    {
        $user = User::factory()->create([
            'name' => 'Budi User',
            'email' => 'budi@example.test',
        ]);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertSee('Budi User');

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_invalid_credentials_return_a_login_error(): void
    {
        $this->post(route('login'), [
            'email' => 'missing@example.test',
            'password' => 'incorrect-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_guest_is_redirected_to_login_before_opening_user_pages(): void
    {
        $this->get(route('tasks.index'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_regular_user_cannot_access_the_filament_admin_panel(): void
    {
        $this->app['env'] = 'production';

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_guest_opening_the_admin_panel_is_sent_to_the_website_login_and_comes_back_after_login(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->assertSame(url('/admin'), session('url.intended'));

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->post(route('login'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(url('/admin'));

        $this->get('/admin')->assertOk();
    }

    public function test_the_old_admin_login_address_leads_to_the_website_login(): void
    {
        $this->get('/admin/login')->assertRedirect(route('login'));
        $this->assertSame(url('/admin'), session('url.intended'));

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->get('/admin/login')->assertRedirect('/admin');
    }

    public function test_a_regular_user_who_follows_the_admin_link_sees_a_friendly_access_denied_page(): void
    {
        $user = User::factory()->create();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('dashboard'));

        $this->get('/admin')
            ->assertForbidden()
            ->assertSee('Akses ditolak')
            ->assertSee('Kembali ke beranda');
    }

    public function test_the_login_page_explains_admin_login_only_when_coming_from_the_admin_panel(): void
    {
        $this->get(route('login'))->assertOk()->assertDontSee('Masuk untuk membuka panel admin')->assertSee(route('home'));

        $this->withSession(['url.intended' => url('/admin')])
            ->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk untuk membuka panel admin');
    }

    public function test_the_admin_panel_links_back_to_the_website_and_signs_out_through_it(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Kembali ke website')
            ->assertSee(route('logout'), false);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_unknown_pages_show_the_branded_not_found_page(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Kembali ke beranda');
    }

    public function test_admin_can_access_filament_and_the_frontend(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->post(route('login'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin);

        $this->get('/admin')
            ->assertOk();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee($admin->name);
    }

    public function test_configured_admin_seeder_creates_an_account_that_can_access_both_surfaces(): void
    {
        config([
            'admin.name' => 'Admin Perusahaan',
            'admin.email' => ' ADMIN@EXAMPLE.TEST ',
            'admin.password' => 'StrongAdminPass123!',
        ]);

        $this->seed(AdminUserSeeder::class);

        $admin = User::query()->where('email', 'admin@example.test')->firstOrFail();
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('StrongAdminPass123!', $admin->password));

        $this->post(route('login'), [
            'email' => 'admin@example.test',
            'password' => 'StrongAdminPass123!',
        ])->assertRedirect(route('dashboard'));

        $this->get('/admin')->assertOk();
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_user_can_update_profile_avatar_name_and_password(): void
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'name' => 'Nama Lama',
        ]);
        $oldAvatarPath = 'avatars/old-avatar.jpg';
        Storage::disk('public')->put($oldAvatarPath, 'old avatar');
        $user->forceFill(['avatar_path' => $oldAvatarPath])->save();

        $response = $this->actingAs($user)->patch(route('profile.update'), [
            'name' => 'Nama Baru',
            'avatar' => UploadedFile::fake()->image('avatar.png'),
            'current_password' => 'password',
            'password' => 'ChangedPass123!',
            'password_confirmation' => 'ChangedPass123!',
        ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('status', 'Profil berhasil diperbarui.');

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertTrue(Hash::check('ChangedPass123!', $user->password));
        $this->assertNotNull($user->avatar_path);
        Storage::disk('public')->assertExists($user->avatar_path);
        Storage::disk('public')->assertMissing($oldAvatarPath);

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Nama Baru')
            ->assertSee('Foto avatar')
            ->assertSee(url('storage/'.$user->avatar_path), false);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee(url('storage/'.$user->avatar_path), false);
    }

    public function test_replacing_avatar_removes_the_old_file_and_keeps_the_existing_password(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $oldAvatarPath = 'avatars/old-avatar.jpg';
        Storage::disk('public')->put($oldAvatarPath, 'old avatar');
        $user->forceFill(['avatar_path' => $oldAvatarPath])->save();

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'avatar' => UploadedFile::fake()->image('new-avatar.png'),
        ])->assertRedirect(route('profile.edit'));

        $user->refresh();
        $this->assertNotSame($oldAvatarPath, $user->avatar_path);
        $this->assertTrue(Hash::check('password', $user->password));
        Storage::disk('public')->assertExists($user->avatar_path);
        Storage::disk('public')->assertMissing($oldAvatarPath);
    }

    public function test_user_can_replace_avatar_with_current_password_filled_and_new_password_blank(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'avatar' => UploadedFile::fake()->image('new-avatar.png'),
            'current_password' => 'not-changing-password',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('profile.edit'));

        $user->refresh();
        $this->assertNotNull($user->avatar_path);
        $this->assertTrue(Hash::check('password', $user->password));
        Storage::disk('public')->assertExists($user->avatar_path);
    }

    public function test_user_can_update_name_without_changing_their_password(): void
    {
        $user = User::factory()->create([
            'name' => 'Nama Lama',
        ]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Nama Baru',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertSame('Nama Baru', $user->fresh()->name);
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_profile_password_change_requires_the_current_password(): void
    {
        $user = User::factory()->create([
            'name' => 'Nama Tetap',
        ]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Nama Seharusnya Tidak Berubah',
                'current_password' => 'wrong-password',
                'password' => 'ChangedPass123!',
                'password_confirmation' => 'ChangedPass123!',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertSame('Nama Tetap', $user->fresh()->name);
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_guest_cannot_open_the_profile_page(): void
    {
        $this->get(route('profile.edit'))
            ->assertRedirect(route('login'));
    }
}

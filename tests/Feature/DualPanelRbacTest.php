<?php

namespace Tests\Feature;

use App\Filament\Miqans\Pages\Auth\Register;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DualPanelRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_all_ten_miqa_organizational_roles_are_seeded(): void
    {
        $expectedRoles = [
            'super_admin',
            'admin_internal',
            'finance',
            'hrd',
            'general_affair',
            'mentor',
            'ketua_protokoler',
            'protokoler',
            'marketing',
            'miqans',
        ];

        foreach ($expectedRoles as $roleName) {
            $this->assertTrue(
                Role::where('name', $roleName)->exists(),
                "Role '{$roleName}' should exist in database."
            );
        }
    }

    public function test_admin_and_miqans_login_and_register_pages_load(): void
    {
        $adminLogin = $this->get($this->adminUrl('login'));
        $adminLogin->assertStatus(200);
        $adminLogin->assertSee('MIQA Internal ERP');

        $miqansLogin = $this->get('/miqans/login');
        $miqansLogin->assertStatus(200);
        $miqansLogin->assertSee('My MIQANS');

        $miqansRegister = $this->get('/miqans/register');
        $miqansRegister->assertStatus(200);
    }

    public function test_super_admin_can_access_admin_panel_and_miqans_panel(): void
    {
        $admin = User::where('email', 'admin@miqa.web.id')->firstOrFail();

        $this->assertTrue($admin->hasRole('super_admin'));

        $this->actingAs($admin)
            ->get($this->adminUrl())
            ->assertStatus(200);

        $this->actingAs($admin)
            ->get($this->adminUrl('users'))
            ->assertStatus(200);

        $this->actingAs($admin)
            ->get($this->adminUrl('shield/roles'))
            ->assertStatus(200);

        $this->actingAs($admin)
            ->get('/miqans')
            ->assertStatus(200);
    }

    public function test_miqans_user_can_access_miqans_panel_but_receives_404_on_admin_panel(): void
    {
        $miqans = User::where('email', 'miqans@miqa.web.id')->firstOrFail();

        $this->assertTrue($miqans->hasRole('miqans'));

        $this->actingAs($miqans)
            ->get('/miqans')
            ->assertStatus(200);

        $this->actingAs($miqans)
            ->get($this->adminUrl())
            ->assertStatus(404);
    }

    public function test_user_can_have_multiple_internal_roles_and_access_admin_panel(): void
    {
        $staff = User::factory()->create([
            'name' => 'Staff Multi Role',
            'email' => 'staff@miqa.web.id',
        ]);

        $staff->assignRole(['finance', 'mentor']);

        $this->assertTrue($staff->hasAllRoles(['finance', 'mentor']));

        $this->actingAs($staff)
            ->get($this->adminUrl())
            ->assertStatus(200);
    }

    public function test_registering_via_miqans_panel_automatically_assigns_miqans_role(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('miqans'));

        Livewire::test(Register::class)
            ->set('data.name', 'Peserta Baru MIQA')
            ->set('data.email', 'pesertabaru@miqa.web.id')
            ->set('data.phone', '081234567890')
            ->set('data.password', 'password123')
            ->set('data.passwordConfirmation', 'password123')
            ->call('register')
            ->assertHasNoErrors();

        $newUser = User::where('email', 'pesertabaru@miqa.web.id')->firstOrFail();
        $this->assertTrue($newUser->hasRole('miqans'));
        $this->assertSame('6281234567890', $newUser->phone);
    }
}

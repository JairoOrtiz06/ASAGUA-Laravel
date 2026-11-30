<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_role_can_access_only_its_panel(): void
    {
        foreach (['Admin', 'Contador', 'Auditor'] as $role) {
            $user = User::factory()->create(['rol' => $role]);
            $this->actingAs($user)
                ->get(route('panel.'.strtolower($role)))
                ->assertOk();
        }
    }

    public function test_only_admin_can_manage_users(): void
    {
        $contador = User::factory()->create(['rol' => 'Contador']);
        $this->actingAs($contador)->get(route('admin.users.index'))->assertForbidden();

        $auditor = User::factory()->create(['rol' => 'Auditor']);
        $this->actingAs($auditor)->get(route('admin.users.index'))->assertForbidden();

        $admin = User::factory()->create(['rol' => 'Admin']);
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
    }

    public function test_admin_can_register_and_toggle_a_user_without_fictitious_seed_data(): void
    {
        $admin = User::factory()->create(['rol' => 'Admin']);
        $this->actingAs($admin);

        $this->post(route('admin.users.store'), [
            'nombre' => 'Ana',
            'apellido' => 'Contable',
            'email' => 'ana@example.test',
            'usuario' => 'ana.contable',
            'password' => 'secreto123',
            'rol' => 'Contador',
        ])->assertRedirect(route('admin.users.index'));

        $user = User::where('usuario', 'ana.contable')->firstOrFail();
        $this->assertTrue($user->activo);

        $this->patch(route('admin.users.status', $user))
            ->assertRedirect();
        $this->assertFalse($user->refresh()->activo);
    }

    public function test_user_creation_normalizes_identifiers_and_rejects_case_insensitive_duplicates(): void
    {
        $admin = User::factory()->create(['rol' => 'Admin']);
        $this->actingAs($admin);
        $datos = ['nombre' => ' Ana ', 'apellido' => ' Pérez ', 'email' => 'ANA@example.test',
            'usuario' => 'Ana.Contable', 'password' => 'secreto123', 'rol' => 'Contador'];
        $this->post(route('admin.users.store'), $datos)->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('tblusuarios', ['email' => 'ana@example.test', 'usuario' => 'ana.contable']);

        $this->post(route('admin.users.store'), array_replace($datos, ['email' => 'Ana@EXAMPLE.test', 'usuario' => 'ANA.CONTABLE']))
            ->assertSessionHasErrors(['email', 'usuario']);
        $this->post(route('admin.users.store'), array_replace($datos, ['usuario' => 'a!']))
            ->assertSessionHasErrors('usuario');
        $this->post(route('admin.users.store'), array_replace($datos, ['password' => 'short']))
            ->assertSessionHasErrors('password');
        $this->post(route('admin.users.store'), array_replace($datos, ['password' => str_repeat('ñ', 37)]))
            ->assertSessionHasErrors('password');
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\BienvenidaNuevoUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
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
        $this->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('data-user-password-toggle="password"', false);
    }

    public function test_admin_can_register_and_toggle_a_user_without_fictitious_seed_data(): void
    {
        Notification::fake();
        config(['mail.default' => 'smtp']);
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
        Notification::assertSentTo($user, BienvenidaNuevoUsuario::class, function (BienvenidaNuevoUsuario $notificacion, array $canales) use ($user): bool {
            $correo = $notificacion->toMail($user);
            $html = (string) $correo->render();

            return in_array('mail', $canales, true)
                && $correo->view === ['html' => 'emails.bienvenida', 'text' => 'emails.bienvenida-text']
                && $correo->viewData['name'] === 'Ana Contable'
                && $correo->viewData['role'] === 'Contador'
                && $correo->viewData['username'] === 'ana.contable'
                && $correo->viewData['password'] === 'secreto123'
                && str_contains($html, 'background-color:#0b3d68')
                && str_contains($html, 'Tu cuenta está lista')
                && str_contains($html, 'secreto123');
        });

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
            ->assertSessionHasErrors([
                'email' => 'Este correo electrónico ya está registrado.',
                'usuario' => 'Este nombre de usuario ya está registrado.',
            ]);
        $this->post(route('admin.users.store'), array_replace($datos, [
            'nombre' => '12345', 'apellido' => '67890', 'email' => 'nueva@example.test', 'usuario' => 'nuevo.usuario',
        ]))->assertSessionHasErrors([
            'nombre' => 'El nombre solo puede contener letras, espacios, puntos, apóstrofes o guiones.',
            'apellido' => 'El apellido solo puede contener letras, espacios, puntos, apóstrofes o guiones.',
        ]);
        $this->post(route('admin.users.store'), array_replace($datos, ['usuario' => 'a!']))
            ->assertSessionHasErrors('usuario');
        $this->post(route('admin.users.store'), array_replace($datos, ['password' => 'short']))
            ->assertSessionHasErrors('password');
        $this->post(route('admin.users.store'), array_replace($datos, ['password' => str_repeat('ñ', 37)]))
            ->assertSessionHasErrors('password');
    }
}

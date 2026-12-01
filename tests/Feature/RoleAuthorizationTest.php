<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\BienvenidaNuevoUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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

    public function test_admin_can_delete_a_new_user_only_with_exact_confirmation(): void
    {
        $admin = User::factory()->create(['rol' => 'Admin']);
        $datos = ['nombre' => 'Ana', 'apellido' => 'Pérez', 'email' => 'ana@example.test',
            'usuario' => 'ana.contable', 'password' => 'secreto123', 'rol' => 'Contador'];
        $this->actingAs($admin)->post(route('admin.users.store'), $datos)->assertRedirect(route('admin.users.index'));
        $usuario = User::where('usuario', 'ana.contable')->firstOrFail();

        $this->get(route('admin.users.edit', $usuario))->assertOk()->assertSee('Eliminar definitivamente');
        $this->delete(route('admin.users.destroy', $usuario), ['confirmar_usuario' => 'ana'])
            ->assertSessionHasErrors('eliminar');
        $this->assertModelExists($usuario);

        $this->actingAs(User::factory()->create(['rol' => 'Contador']))
            ->delete(route('admin.users.destroy', $usuario), ['confirmar_usuario' => $usuario->usuario])
            ->assertForbidden();
        $this->actingAs($admin);
        $this->delete(route('admin.users.destroy', $usuario), ['confirmar_usuario' => $usuario->usuario])
            ->assertRedirect(route('admin.users.index'));
        $this->assertModelMissing($usuario);
    }

    public function test_deletion_preserves_existing_accounts_and_accounts_with_activity(): void
    {
        $admin = User::factory()->create(['rol' => 'Admin']);
        $existente = User::factory()->create();
        $conAcceso = User::factory()->create([
            'rol' => 'Contador',
            'password' => Hash::make('secreto123'),
            'sin_acceso_verificado' => true,
        ]);
        $conReporte = User::factory()->create(['sin_acceso_verificado' => true]);
        DB::table('reportes')->insert([
            'id_usuario' => $conReporte->getKey(),
            'hora' => now(),
            'nombre' => 'Reporte de prueba',
        ]);

        $this->post(route('login.store'), ['usuario' => $conAcceso->usuario, 'password' => 'incorrecta'])
            ->assertSessionHasErrors('usuario');
        $this->assertTrue($conAcceso->fresh()->sin_acceso_verificado);
        $this->post(route('login.store'), ['usuario' => $conAcceso->usuario, 'password' => 'secreto123'])
            ->assertRedirect(route('portal.contador'));
        $this->assertFalse($conAcceso->fresh()->sin_acceso_verificado);

        $this->actingAs($admin);
        foreach ([$existente, $conAcceso, $conReporte] as $usuario) {
            $this->get(route('admin.users.edit', $usuario))->assertOk()->assertDontSee('Eliminar definitivamente');
            $this->delete(route('admin.users.destroy', $usuario), ['confirmar_usuario' => $usuario->usuario])
                ->assertSessionHasErrors('eliminar');
            $this->assertModelExists($usuario);
        }
    }

    public function test_last_admin_cannot_deactivate_delete_or_demote_their_own_account(): void
    {
        $admin = User::factory()->create(['rol' => 'Admin', 'sin_acceso_verificado' => true]);
        User::factory()->create(['rol' => 'Admin', 'activo' => false]);
        User::factory()->create(['rol' => 'Contador']);
        $this->actingAs($admin);

        $this->patch(route('admin.users.status', $admin))->assertSessionHasErrors('usuario');
        $this->delete(route('admin.users.destroy', $admin), ['confirmar_usuario' => $admin->usuario])
            ->assertSessionHasErrors('eliminar');
        $datos = [
            'nombre' => 'Ana',
            'apellido' => 'Pérez',
            'email' => $admin->email,
            'usuario' => $admin->usuario,
            'rol' => 'Contador',
        ];
        $this->put(route('admin.users.update', $admin), $datos)->assertSessionHasErrors('rol');

        $this->assertDatabaseHas('tblusuarios', [
            'id_usuario' => $admin->getKey(), 'activo' => true, 'rol' => 'Admin',
        ]);

        $otroAdmin = User::factory()->create(['rol' => 'Admin']);
        $this->put(route('admin.users.update', $admin), $datos)->assertRedirect(route('admin.users.index'));
        $this->assertSame('Contador', $admin->fresh()->rol);
        $this->assertTrue($otroAdmin->fresh()->activo);
    }

    public function test_admin_can_register_and_toggle_a_user_without_fictitious_seed_data(): void
    {
        Notification::fake();
        config(['mail.default' => 'smtp']);
        config(['app.url' => 'https://asagua.example.test/']);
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
                && $correo->viewData['loginUrl'] === 'https://asagua.example.test/login'
                && str_contains($html, 'href="https://asagua.example.test/login"')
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

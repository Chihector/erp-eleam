<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    private function simularGoogle(string $email, string $id = 'google-123', string $nombre = 'Ana Pérez'): void
    {
        $googleUser = (new SocialiteUser)->map([
            'id' => $id,
            'name' => $nombre,
            'email' => $email,
        ])->setRaw([]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($googleUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_redirige_a_google(): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('redirect')->once()
            ->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get(route('auth.google.redirect'))
            ->assertRedirect('https://accounts.google.com/o/oauth2/auth');
    }

    public function test_callback_inicia_sesion_de_un_usuario_existente(): void
    {
        $this->seed(RoleSeeder::class);

        $usuario = User::factory()->create(['email' => 'jefa@eleam.cl']);
        $usuario->assignRole('jefe de turno');

        $this->simularGoogle('jefa@eleam.cl');

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('filament.admin.pages.dashboard'));

        $this->assertAuthenticatedAs($usuario->fresh());
    }

    public function test_callback_crea_usuario_nuevo_con_rol_minimo(): void
    {
        $this->seed(RoleSeeder::class);

        $this->simularGoogle('nueva@eleam.cl');

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('filament.admin.pages.dashboard'));

        $usuario = User::query()->where('email', 'nueva@eleam.cl')->firstOrFail();

        $this->assertAuthenticatedAs($usuario);
        $this->assertTrue($usuario->hasRole('solo lectura'));
        $this->assertSame('google-123', $usuario->google_id);
    }

    public function test_callback_rechaza_cuenta_sin_rol_de_panel(): void
    {
        $this->seed(RoleSeeder::class);

        $usuario = User::factory()->create(['email' => 'sinrol@eleam.cl']);

        $this->simularGoogle('sinrol@eleam.cl');

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('filament.admin.auth.login'));

        $this->assertGuest();
        $this->assertTrue($usuario->exists);
    }
}

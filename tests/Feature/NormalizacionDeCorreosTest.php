<?php

namespace Tests\Feature;

use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Livewire\Users\Form;
use App\Models\Project;
use App\Models\User;
use App\Notifications\InvitacionDeAcceso;
use App\Support\NormalizacionDeCorreos;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

/**
 * Fase 8.0.3 (bloque E, T-62) · Normalización del correo de las cuentas
 * (users.email): sin espacios alrededor y en minúsculas, en todas las
 * escrituras y, para los datos existentes, con la migración
 * 2026_12_19_120000_normalizar_correos_de_usuarios (NormalizacionDeCorreos).
 *
 * Corre en SQLite (phpunit.xml) y en MariaDB (phpunit.mariadb.xml.dist). Las
 * diferencias de motor se prueban explícitamente: en MariaDB el índice único no
 * distingue mayúsculas, así que el conflicto ni siquiera puede crearse.
 */
class NormalizacionDeCorreosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesSeeder::class);
    }

    private function admin(): User
    {
        return User::factory()->create(['email' => 'admin-t62@ejemplo.test'])->assignRole('admin');
    }

    private function esMariaDb(): bool
    {
        return DB::connection()->getDriverName() === 'mysql';
    }

    /** Inserta una cuenta «histórica» sin pasar por el modelo (sin normalizar). */
    private function historica(string $correo, string $nombre = 'Histórica'): int
    {
        return (int) DB::table('users')->insertGetId([
            'name' => $nombre, 'email' => $correo, 'password' => bcrypt('Clave-Historica-2026'),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    // ── Escrituras nuevas ───────────────────────────────────────────────

    public function test_el_modelo_guarda_el_correo_normalizado(): void
    {
        $u = User::factory()->create(['email' => '  Ana.Perez@Empresa-Ficticia.TEST ']);

        $this->assertSame('ana.perez@empresa-ficticia.test', $u->fresh()->email);
        $this->assertSame('ana.perez@empresa-ficticia.test', DB::table('users')->where('id', $u->id)->value('email'));
    }

    public function test_no_se_aplican_transformaciones_adicionales(): void
    {
        $u = User::factory()->create(['email' => 'Ana.Perez+Pruebas@Empresa-Ficticia.test']);

        $this->assertSame('ana.perez+pruebas@empresa-ficticia.test', $u->fresh()->email, 'conserva puntos y etiquetas');
    }

    public function test_alta_desde_usuarios_normaliza_y_la_invitacion_va_al_correo_normal(): void
    {
        Notification::fake();
        Livewire::actingAs($this->admin())->test(Form::class)->call('crear')
            ->set('name', 'Nueva Persona')->set('email', ' Nueva.Persona@Empresa-Ficticia.TEST')
            ->set('invitar', true)->set('rol', 'creador')
            ->call('guardar')->assertHasNoErrors();

        $u = User::where('email', 'nueva.persona@empresa-ficticia.test')->firstOrFail();
        Notification::assertSentTo($u, InvitacionDeAcceso::class);
        $this->assertSame('nueva.persona@empresa-ficticia.test', $u->routeNotificationFor('mail'));
    }

    public function test_edicion_desde_usuarios_normaliza(): void
    {
        $u = User::factory()->create(['email' => 'editar@empresa-ficticia.test'])->assignRole('creador');

        Livewire::actingAs($this->admin())->test(Form::class)->call('editar', $u->id)
            ->set('email', 'Editado@Empresa-Ficticia.TEST ')->call('guardar')->assertHasNoErrors();

        $this->assertSame('editado@empresa-ficticia.test', $u->fresh()->email);
    }

    public function test_el_perfil_normaliza(): void
    {
        $u = User::factory()->create(['email' => 'perfil@empresa-ficticia.test']);

        (new UpdateUserProfileInformation)->update($u, ['name' => $u->name, 'email' => ' Perfil.Nuevo@Empresa-Ficticia.TEST']);

        $this->assertSame('perfil.nuevo@empresa-ficticia.test', $u->fresh()->email);
    }

    public function test_la_unicidad_no_distingue_mayusculas_y_no_da_500(): void
    {
        User::factory()->create(['email' => 'unica@empresa-ficticia.test']);

        Livewire::actingAs($this->admin())->test(Form::class)->call('crear')
            ->set('name', 'Repetida')->set('email', 'UNICA@Empresa-Ficticia.test')
            ->set('invitar', false)->set('password', 'ClaveSegura123')->set('rol', 'creador')
            ->call('guardar')->assertHasErrors(['email' => 'unique']);

        $this->assertSame(1, User::where('email', 'unica@empresa-ficticia.test')->count());
    }

    // ── Inicio de sesión y recuperación ─────────────────────────────────

    public function test_inicia_sesion_con_cualquier_escritura_del_correo(): void
    {
        User::factory()->create(['email' => 'Login.T62@Empresa-Ficticia.test', 'password' => bcrypt('Clave-T62-2026')]);

        $this->post('/login', ['email' => ' LOGIN.t62@empresa-ficticia.TEST ', 'password' => 'Clave-T62-2026'])
            ->assertRedirect(config('fortify.home'));
        $this->assertAuthenticated();
    }

    public function test_la_recuperacion_encuentra_la_cuenta_y_guarda_el_token_normalizado(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'recuperar.t62@empresa-ficticia.test']);

        $this->post(route('password.email'), ['email' => 'Recuperar.T62@Empresa-Ficticia.TEST'])->assertSessionHasNoErrors();

        $this->assertSame(['recuperar.t62@empresa-ficticia.test'], DB::table('password_reset_tokens')->pluck('email')->all());
    }

    // ── Migración: datos existentes ─────────────────────────────────────

    public function test_la_migracion_normaliza_los_registros_historicos_y_luego_inician_sesion(): void
    {
        $id = $this->historica(' Historica.Uno@Empresa-Ficticia.TEST ');
        DB::table('password_reset_tokens')->insert(['email' => 'Historica.Uno@Empresa-Ficticia.TEST', 'token' => 'x', 'created_at' => now()]);

        $migracion = require database_path('migrations/2026_12_19_120000_normalizar_correos_de_usuarios.php');
        $migracion->up();

        $this->assertSame('historica.uno@empresa-ficticia.test', DB::table('users')->where('id', $id)->value('email'));
        $this->assertSame(['historica.uno@empresa-ficticia.test'], DB::table('password_reset_tokens')->pluck('email')->all());

        $this->post('/login', ['email' => 'HISTORICA.UNO@empresa-ficticia.test', 'password' => 'Clave-Historica-2026'])->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_la_migracion_sin_conflictos_cuenta_lo_cambiado_y_es_idempotente(): void
    {
        $this->historica('Uno@Empresa-Ficticia.test', 'Uno');
        $this->historica('dos@empresa-ficticia.test', 'Dos');
        $this->historica(' Tres@empresa-ficticia.test', 'Tres');

        $this->assertSame(['usuarios' => 2, 'tokens' => 0], NormalizacionDeCorreos::aplicar());
        $this->assertSame(['usuarios' => 0, 'tokens' => 0], NormalizacionDeCorreos::aplicar(), 'una segunda vez no cambia nada');
    }

    public function test_conflictos_por_mayusculas_detienen_la_migracion_sin_cambios(): void
    {
        $primera = $this->historica('conflicto@empresa-ficticia.test', 'Primera');
        if ($this->esMariaDb()) {
            // MariaDB: el índice único no distingue mayúsculas ni espacios finales; el duplicado no puede existir.
            $this->expectException(QueryException::class);
            $this->historica('CONFLICTO@Empresa-Ficticia.test', 'Segunda');

            return;
        }

        $segunda = $this->historica('CONFLICTO@Empresa-Ficticia.test', 'Segunda');
        $this->historica('Otra.Cuenta@Empresa-Ficticia.test', 'Otra'); // normalizable, no debe tocarse
        $antes = NormalizacionDeCorreos::respaldo();

        $this->assertSame([[$primera, $segunda]], NormalizacionDeCorreos::conflictos());

        try {
            NormalizacionDeCorreos::aplicar();
            $this->fail('debía detenerse');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('detenida sin cambios', $e->getMessage());
            $this->assertStringNotContainsString('empresa-ficticia', $e->getMessage(), 'nombra ids, no correos');
        }
        $this->assertSame($antes, NormalizacionDeCorreos::respaldo(), 'no cambió ningún registro');
        $this->assertSame(3, User::count(), 'no fusiona ni borra cuentas');
    }

    public function test_un_fallo_a_mitad_no_deja_cambios_parciales(): void
    {
        $this->historica('Parcial.Uno@Empresa-Ficticia.test');
        $this->historica('Parcial.Dos@Empresa-Ficticia.test');
        $antes = NormalizacionDeCorreos::respaldo();

        $actualizaciones = 0;
        DB::listen(function ($q) use (&$actualizaciones) {
            if (str_starts_with(strtolower($q->sql), 'update') && ++$actualizaciones === 2) {
                throw new RuntimeException('fallo simulado');
            }
        });

        try {
            NormalizacionDeCorreos::aplicar();
            $this->fail('debía fallar');
        } catch (RuntimeException $e) {
            $this->assertSame('fallo simulado', $e->getMessage());
        }
        $this->assertSame($antes, NormalizacionDeCorreos::respaldo(), 'la transacción deshizo el primer cambio');
    }

    public function test_reversion_desde_el_respaldo_conserva_roles_permisos_y_relaciones(): void
    {
        $proyecto = Project::factory()->create();
        $id = $this->historica('Reversion@Empresa-Ficticia.TEST');
        $u = User::findOrFail($id)->assignRole('creador');
        $u->givePermissionTo('construcciones.descargar');
        $u->projects()->attach($proyecto);
        $foto = fn () => [
            DB::table('model_has_roles')->where('model_id', $id)->get()->map(fn ($r) => (array) $r)->all(),
            DB::table('model_has_permissions')->where('model_id', $id)->get()->map(fn ($r) => (array) $r)->all(),
            DB::table('project_user')->where('user_id', $id)->get()->map(fn ($r) => (array) $r)->all(),
        ];
        $relacionesAntes = $foto();
        $respaldo = NormalizacionDeCorreos::respaldo();

        NormalizacionDeCorreos::aplicar();
        $this->assertSame('reversion@empresa-ficticia.test', DB::table('users')->where('id', $id)->value('email'));
        $this->assertSame($relacionesAntes, $foto(), 'la migración no toca roles, permisos ni proyectos');

        $this->assertSame(1, NormalizacionDeCorreos::restaurar($respaldo));
        $this->assertSame($respaldo, NormalizacionDeCorreos::respaldo(), 'vuelve exactamente a lo respaldado');
        $this->assertSame($relacionesAntes, $foto());
        $this->assertSame(0, NormalizacionDeCorreos::restaurar($respaldo), 'restaurar dos veces no cambia nada');
    }

    public function test_restaurar_no_deshace_cambios_posteriores_de_la_persona(): void
    {
        $id = $this->historica('Cambia@Empresa-Ficticia.test');
        $respaldo = NormalizacionDeCorreos::respaldo();
        NormalizacionDeCorreos::aplicar();
        User::findOrFail($id)->forceFill(['email' => 'otro.correo@empresa-ficticia.test'])->save();

        $this->assertSame(0, NormalizacionDeCorreos::restaurar($respaldo));
        $this->assertSame('otro.correo@empresa-ficticia.test', DB::table('users')->where('id', $id)->value('email'));
    }

    public function test_down_se_niega_sin_tocar_los_correos(): void
    {
        $id = $this->historica('Down@Empresa-Ficticia.test');
        $migracion = require database_path('migrations/2026_12_19_120000_normalizar_correos_de_usuarios.php');
        $migracion->up();

        try {
            $migracion->down();
            $this->fail('down() debía negarse.');
        } catch (\RuntimeException $e) {
            $this->assertSame($migracion::MENSAJE_IRREVERSIBLE, $e->getMessage());
            $this->assertStringContainsString('respaldo completo', $e->getMessage());
        }

        $this->assertSame('down@empresa-ficticia.test', DB::table('users')->where('id', $id)->value('email'));
    }

    /**
     * Cierre de la 8.0.3 (estabilización): `migrate:rollback`, `migrate:reset` y
     * `migrate:refresh` se detienen en T-62 con el mensaje del procedimiento; el
     * registro de la migración se conserva (sin falsa reversión), los correos no
     * cambian y `migrate:status` la sigue mostrando como aplicada. Antes, con el
     * down() vacío, Laravel borraba el registro aunque los correos siguieran en
     * minúsculas.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('comandosDeReversion')]
    public function test_los_comandos_de_reversion_se_detienen_y_conservan_el_registro(string $comando, array $opciones): void
    {
        $nombre = '2026_12_19_120000_normalizar_correos_de_usuarios';
        $this->assertSame($nombre, DB::table('migrations')->orderByDesc('id')->value('migration'), 'es la última migración');
        $id = $this->historica('Rollback@Empresa-Ficticia.test');
        \App\Support\NormalizacionDeCorreos::aplicar();
        $registros = DB::table('migrations')->count();
        $tablas = count(\Illuminate\Support\Facades\Schema::getTableListing());

        try {
            \Illuminate\Support\Facades\Artisan::call($comando, $opciones + ['--force' => true]);
            $this->fail("{$comando} debía detenerse en T-62.");
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('no se revierte con migrate:rollback', $e->getMessage());
        }

        $this->assertTrue(DB::table('migrations')->where('migration', $nombre)->exists(), 'el registro de T-62 se conserva');
        $this->assertSame($registros, DB::table('migrations')->count(), 'ninguna otra migración se revirtió');
        $this->assertSame($tablas, count(\Illuminate\Support\Facades\Schema::getTableListing()), 'el esquema no cambió');
        $this->assertSame('rollback@empresa-ficticia.test', DB::table('users')->where('id', $id)->value('email'), 'los correos no cambian');

        \Illuminate\Support\Facades\Artisan::call('migrate:status');
        $this->assertMatchesRegularExpression('/'.$nombre.'\s.*Ran/', \Illuminate\Support\Facades\Artisan::output());
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $this->assertSame($registros, DB::table('migrations')->count(), 'migrate después: nada pendiente');
    }

    /** @return array<string, array{string, array}> */
    public static function comandosDeReversion(): array
    {
        return [
            'migrate:rollback --step=1' => ['migrate:rollback', ['--step' => 1]],
            'migrate:rollback (lote)' => ['migrate:rollback', []],
            'migrate:reset' => ['migrate:reset', []],
            'migrate:refresh' => ['migrate:refresh', []],
        ];
    }
}

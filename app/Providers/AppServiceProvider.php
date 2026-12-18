<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Correo\ConfiguradorDeCorreo;
use App\Services\Correo\SeguridadDelTransporte;
use App\Services\Correo\Transporte\FabricaDeTransporteSmtp;
use App\Services\Estilo\CatalogoDeEstilos;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        /*
         * Una vez por petición, no una vez por proceso.
         *
         * Con «singleton» el catálogo se lee al arrancar y se queda así.
         * En web da igual —cada petición levanta su contenedor—, pero el
         * «queue:work» vive días: un estilo agregado después de arrancarlo
         * no existía para él, y como «resolver» cae al predeterminado
         * cuando no encuentra el id, las construcciones salían con el
         * estilo equivocado sin que nada lo dijera.
         *
         * «scoped» es lo mismo dentro de una petición o de un trabajo, pero
         * el worker lo olvida entre trabajos (Worker::daemon llama a
         * forgetScopedInstances), así que cada construcción vuelve a mirar
         * el disco. Cuesta un glob y cuatro require.
         */
        $this->app->scoped(CatalogoDeEstilos::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Cada estilo del entregable trae su propia plantilla:
        // view('estilos::netjer-corporativo.documento').
        View::addNamespace('estilos', resource_path('deliverable/estilos'));

        // El administrador puede todo, sin necesidad de listar cada permiso.
        Gate::before(function (User $user, string $ability, array $argumentos = []) {
            // Excepciones: hay bajas que ni el admin debe poder hacer, porque
            // dejarían el sistema sin manera de volver atrás. Se devuelve null
            // para que decida la política correspondiente.
            $objetivo = $argumentos[0] ?? null;

            // Su propia cuenta: nadie se cierra la puerta a sí mismo.
            $esBajaProhibida = $ability === 'delete'
                && $objetivo instanceof User
                && $user->is($objetivo);

            // La cuenta Super Admin (fase 6.7.1.1): ni el administrador la edita
            // ni la elimina. Decide UserPolicy, que solo deja a la propia cuenta
            // editarse. No es un permiso de más para nadie: solo quita el paso
            // libre del administrador sobre esa cuenta.
            $tocaCuentaProtegida = in_array($ability, ['update', 'delete'], true)
                && $objetivo instanceof User
                && $objetivo->esSuperAdmin();

            if ($esBajaProhibida || $tocaCuentaProtegida) {
                return null;
            }

            return $user->hasRole('admin') ? true : null;
        });

        // Pantallas sin modelo propio: la configuración del sistema.
        Gate::define('administrar-sistema', fn (User $user) => $user->hasRole('admin'));

        /*
         * La configuración de correo del portal se aplica sola.
         *
         * Se engancha a la primera vez que alguien pide el gestor de correo,
         * que es justo antes del primer envío del proceso. Así no hay que
         * acordarse de llamar al configurador en cada sitio donde se manda
         * algo —olvidarlo haría que ese correo saliera con lo del .env, sin
         * ruido ni error—, y una migración sobre una base vacía nunca toca
         * la tabla de ajustes, porque no manda correos.
         */
        /*
         * Fase 6.7.3.1a (T-57): todo transporte «smtp» (portal, .env,
         * MAIL_URL, failover, roundrobin) se crea con el socket protegido:
         * si el cifrado es obligatorio, no sale nada hasta que TLS esté
         * establecido de verdad, ni siquiera si el servidor rechaza EHLO.
         */
        $this->app->resolving('mail.manager', function (MailManager $correo): void {
            $correo->extend('smtp', fn (array $config) => app(FabricaDeTransporteSmtp::class)->crear($config));
        });

        $this->app->resolving('mail.manager', function (): void {
            try {
                app(ConfiguradorDeCorreo::class)->aplicar();
            } catch (\Throwable $error) {
                // Sin tabla de ajustes todavía, o sin base: se sigue con el .env.
                report($error);
            } finally {
                // Fase 6.7.3.1 (T-54): el .env de respaldo pasa por las mismas reglas.
                app(SeguridadDelTransporte::class)->proteger();
            }
        });

        /*
         * La puerta del panel.
         *
         * No nombra ningún rol a propósito: los roles se crean desde el
         * portal, y una lista fija en el middleware dejaría fuera a todos los
         * que se creen después. Basta con tener algún permiso, así que un rol
         * recién creado y todavía vacío no abre nada hasta que se le marque
         * algo. El administrador entra por Gate::before, arriba.
         */
        Gate::define('acceder-al-panel', fn (User $user) => $user->getAllPermissions()->isNotEmpty());
    }
}

<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\InvitacionDeAcceso;
use App\Notifications\RestablecerContrasena;
use App\Support\CorreoDeUsuario;
use App\Support\CuentaProtegida;
use App\Support\Iniciales;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasProfilePhoto;
    use HasRoles;
    use Notifiable;
    use TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    /** Proyectos asignados a este usuario. @return BelongsToMany<Project, $this> */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class)->withTimestamps();
    }

    /** ¿Puede trabajar este proyecto? El admin puede con todos. */
    /**
     * ¿Alcanza todo el contenido del sistema?
     *
     * Hoy sí, para todo el mundo: el 27/11/2026 se decidió que esto es un
     * taller compartido y no un sistema de carpetas privadas. Cualquiera
     * que entre al panel ve todos los clientes y todos los proyectos; lo
     * que distingue a un rol de otro son los permisos de acción —crear,
     * editar, construir— y la administración del sistema, que sigue
     * siendo solo de admin.
     *
     * **Este método es el interruptor.** Todas las consultas y políticas
     * que antes filtraban por asignación pasan por aquí. Para volver al
     * modelo anterior —cada quien solo sus proyectos asignados— basta con
     * devolver «$this->hasRole('admin')».
     *
     * La asignación de creadores a un proyecto no desaparece: sigue
     * sirviendo para saber quién está a cargo y para avisarle cuando se le
     * asigna algo. Lo que ya no hace es limitar el acceso.
     */
    public function veTodoElContenido(): bool
    {
        return true;
    }

    public function puedeVerProyecto(Project $project): bool
    {
        return $this->veTodoElContenido()
            || $this->projects()->whereKey($project->getKey())->exists();
    }

    /**
     * El correo de «olvidé mi contraseña», en español.
     *
     * Laravel manda uno igual pero en inglés y firmado con APP_NAME. El
     * mecanismo no cambia: el token y su validación siguen siendo los de
     * Fortify.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new RestablecerContrasena($token));
    }

    /**
     * La invitación de alta: un enlace para que elija su contraseña.
     *
     * Usa el mismo token que el restablecimiento —no hay una segunda
     * puerta de entrada—; lo único distinto es el texto del correo.
     *
     * **Puede fallar.** Si el servidor de correo no responde, esto lanza;
     * quien llame decide qué hacer. El alta no debe deshacerse por eso: la
     * cuenta existe y la persona puede entrar por «olvidé mi contraseña».
     */
    public function enviarInvitacion(): void
    {
        $this->notify(new InvitacionDeAcceso(Password::broker()->createToken($this)));
    }

    /**
     * La cuenta Super Admin (fase 6.7.1.1).
     *
     * Lo decide el rol «super-admin», que solo se asigna desde consola
     * (php artisan user:super-admin); la columna cuenta_protegida es el
     * candado de unicidad en la base. Esta cuenta tiene además el rol admin,
     * así que entra a todo lo de administración sin una segunda vía de
     * autorización; lo que la distingue es que nadie la modifica ni la
     * elimina desde el portal (UserPolicy y CuentaProtegida).
     */
    public function esSuperAdmin(): bool
    {
        return $this->hasRole(CuentaProtegida::ROL);
    }

    /**
     * Imagen predeterminada cuando no hay foto (fase 6.7.6, T-52).
     *
     * Jetstream la pide a ui-avatars.com, mandándole las iniciales y sin
     * funcionar sin Internet. `profile_photo_url` va en `$appends`, así que
     * esa dirección salía también en cualquier serialización del usuario.
     * Aquí se arma una imagen SVG local con las iniciales (data URI): no sale
     * nada del servidor. La interfaz no la usa (pinta <x-avatar>); queda
     * como respaldo para cualquier otro uso de profile_photo_url.
     */
    protected function defaultProfilePhotoUrl(): string
    {
        $iniciales = e(Iniciales::de($this->name) ?: '?');

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 64 64">'
            .'<rect width="64" height="64" fill="#EDE8DC"/>'
            .'<text x="32" y="32" dy=".35em" text-anchor="middle" fill="#524525" '
            .'font-family="Inter, system-ui, sans-serif" font-size="24" font-weight="600">'.$iniciales.'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /** La contraseña actual es provisional: hay que cambiarla antes de seguir. */
    public function debeCambiarPassword(): bool
    {
        return (bool) $this->debe_cambiar_password;
    }

    /** La provisional generada por consola ya no sirve (pasó su vigencia). */
    public function passwordProvisionalVencida(): bool
    {
        return $this->debeCambiarPassword()
            && $this->password_provisional_vence !== null
            && $this->password_provisional_vence->isPast();
    }

    /**
     * Marca la contraseña recién puesta como provisional. Sin guardar: quien
     * llama decide cuándo (normalmente junto con la contraseña).
     */
    public function marcarPasswordProvisional(?\DateTimeInterface $vence = null): static
    {
        return $this->forceFill([
            'debe_cambiar_password' => true,
            'password_provisional_vence' => $vence,
        ]);
    }

    /** La contraseña la eligió la persona: deja de ser provisional. Sin guardar. */
    public function retirarPasswordProvisional(): static
    {
        return $this->forceFill([
            'debe_cambiar_password' => false,
            'password_provisional_vence' => null,
        ]);
    }

    /**
     * Fase 8.0.3 (T-62): el correo con el que se inicia sesión se guarda siempre
     * normalizado (sin espacios alrededor y en minúsculas), venga de donde venga
     * (formulario de usuarios, perfil, comandos, invitaciones).
     */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn ($valor) => CorreoDeUsuario::normalizar($valor));
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'cuenta_protegida' => 'boolean',
            'debe_cambiar_password' => 'boolean',
            'password_provisional_vence' => 'datetime',
        ];
    }
}

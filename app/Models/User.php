<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Notifications\InvitacionDeAcceso;
use App\Notifications\RestablecerContrasena;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Password;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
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

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}

<?php

namespace App\Livewire\Settings;

use App\Notifications\CorreoDePrueba;
use App\Services\Ajustes\AjustesDelSistema;
use App\Services\Correo\ConfiguradorDeCorreo;
use App\Services\Media\AlmacenDeLogos;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use WireUi\Traits\WireUiActions;

/**
 * Datos de la empresa que entrega los documentos. Son los mismos para todos
 * los clientes, así que viven en una sola pantalla y solo los toca el admin.
 */
class Form extends Component
{
    use WireUiActions;
    use WithFileUploads;

    public string $empresa_nombre = '';

    public string $empresa_sitio = '';

    public string $empresa_correo = '';

    public string $empresa_telefono = '';

    public string $pie_documento = '';

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $logo = null;

    public string $logoActual = '';

    /** A dónde mandar el correo de prueba. */
    public string $correoDePrueba = '';

    public bool $correo_activo = false;

    public string $correo_servidor = 'smtp.office365.com';

    public string $correo_puerto = '587';

    public string $correo_cifrado = 'tls';

    public string $correo_usuario = '';

    /**
     * Siempre vacía al abrir la pantalla, a propósito.
     *
     * Nunca se muestra la guardada —ni siquiera en puntitos con el valor
     * detrás— y dejarla en blanco al guardar significa «déjala como está».
     */
    public string $correo_clave = '';

    public string $correo_remitente = '';

    public string $correo_remitente_nombre = '';

    /** Si ya hay una contraseña guardada, para poder decirlo sin enseñarla. */
    public bool $hayClaveGuardada = false;

    public function mount(AjustesDelSistema $ajustes): void
    {
        $this->authorize('administrar-sistema');

        $guardados = $ajustes->todos();

        $this->empresa_nombre = $guardados['empresa_nombre'];
        $this->empresa_sitio = $guardados['empresa_sitio'];
        $this->empresa_correo = $guardados['empresa_correo'];
        $this->empresa_telefono = $guardados['empresa_telefono'];
        $this->pie_documento = $guardados['pie_documento'];
        $this->logoActual = $guardados['empresa_logo'];

        $this->correo_activo = $guardados['correo_activo'] === '1';
        $this->correo_servidor = $guardados['correo_servidor'];
        $this->correo_puerto = $guardados['correo_puerto'];
        $this->correo_cifrado = $guardados['correo_cifrado'];
        $this->correo_usuario = $guardados['correo_usuario'];
        $this->correo_remitente = $guardados['correo_remitente'];
        $this->correo_remitente_nombre = $guardados['correo_remitente_nombre'];
        $this->hayClaveGuardada = filled($ajustes->claveDeCorreo());
    }

    /**
     * El correo se guarda aparte de los datos de la empresa.
     *
     * Son dos pestañas y dos botones: guardar el nombre de la empresa no
     * debería obligar a tener el SMTP bien puesto, ni al revés.
     */
    public function guardarCorreo(AjustesDelSistema $ajustes, ConfiguradorDeCorreo $correo): void
    {
        $this->authorize('administrar-sistema');

        $datos = $this->validate([
            'correo_activo' => ['boolean'],
            'correo_servidor' => ['required_if:correo_activo,true', 'nullable', 'string', 'max:255'],
            'correo_puerto' => ['required_if:correo_activo,true', 'nullable', 'integer', 'min:1', 'max:65535'],
            'correo_cifrado' => ['required', 'in:tls,ssl'],
            'correo_usuario' => ['required_if:correo_activo,true', 'nullable', 'email', 'max:255'],
            'correo_clave' => ['nullable', 'string', 'max:255'],
            'correo_remitente' => ['nullable', 'email', 'max:255'],
            'correo_remitente_nombre' => ['nullable', 'string', 'max:120'],
        ], [], [
            'correo_servidor' => 'servidor',
            'correo_puerto' => 'puerto',
            'correo_cifrado' => 'cifrado',
            'correo_usuario' => 'usuario',
            'correo_clave' => 'contraseña',
            'correo_remitente' => 'correo remitente',
            'correo_remitente_nombre' => 'nombre del remitente',
        ]);

        // Encender sin contraseña dejaría el correo roto en silencio.
        if ($this->correo_activo && blank($this->correo_clave) && ! $this->hayClaveGuardada) {
            $this->addError('correo_clave', 'Hace falta la contraseña para encender el correo.');

            return;
        }

        $ajustes->guardar([
            'correo_activo' => $this->correo_activo ? '1' : '0',
            'correo_servidor' => $datos['correo_servidor'],
            'correo_puerto' => $datos['correo_puerto'],
            'correo_cifrado' => $datos['correo_cifrado'],
            'correo_usuario' => $datos['correo_usuario'],
            'correo_clave' => $datos['correo_clave'],
            'correo_remitente' => $datos['correo_remitente'],
            'correo_remitente_nombre' => $datos['correo_remitente_nombre'],
        ]);

        if (filled($this->correo_clave)) {
            $this->hayClaveGuardada = true;
        }

        $this->reset('correo_clave');
        $correo->aplicar();

        $this->notification()->success(
            'Correo guardado',
            $this->correo_activo
                ? 'Prueba el envío con el botón de abajo.'
                : 'Queda apagado: no saldrá ningún correo.'
        );
    }

    protected function rules(): array
    {
        return [
            'empresa_nombre' => ['required', 'string', 'max:120'],
            'empresa_sitio' => ['nullable', 'string', 'max:255'],
            'empresa_correo' => ['nullable', 'email', 'max:255'],
            'empresa_telefono' => ['nullable', 'string', 'max:50'],
            'pie_documento' => ['nullable', 'string', 'max:160'],
            'logo' => app(AlmacenDeLogos::class)->reglaDeValidacion(),
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'empresa_nombre' => 'nombre de la empresa',
            'empresa_sitio' => 'sitio web',
            'empresa_correo' => 'correo',
            'empresa_telefono' => 'teléfono',
            'pie_documento' => 'pie del documento',
            'logo' => 'logo',
        ];
    }

    /**
     * Se revisa al elegir el archivo, no al guardar: la vista muestra una
     * miniatura y un PDF ahí reventaría la pantalla antes de poder avisar.
     */
    public function updatedLogo(): void
    {
        try {
            $this->validateOnly('logo');
        } catch (ValidationException $error) {
            $this->reset('logo');

            throw $error;
        }
    }

    public function guardar(AjustesDelSistema $ajustes, AlmacenDeLogos $logos): void
    {
        $this->authorize('administrar-sistema');

        $datos = $this->validate();

        if ($this->logo) {
            $logos->eliminar($this->logoActual);
            $this->logoActual = $logos->guardar($this->logo, 'empresa');
            $this->logo = null;
        }

        $ajustes->guardar([
            'empresa_nombre' => $datos['empresa_nombre'],
            'empresa_sitio' => $datos['empresa_sitio'],
            'empresa_correo' => $datos['empresa_correo'],
            'empresa_telefono' => $datos['empresa_telefono'],
            'pie_documento' => $datos['pie_documento'],
            'empresa_logo' => $this->logoActual,
        ]);

        $this->notification()->success('Configuración guardada', 'Los documentos nuevos ya usan estos datos.');
    }

    public function quitarLogo(AjustesDelSistema $ajustes, AlmacenDeLogos $logos): void
    {
        $this->authorize('administrar-sistema');

        $logos->eliminar($this->logoActual);
        $this->logoActual = '';
        $ajustes->guardar(['empresa_logo' => '']);

        $this->notification()->success('Logo quitado');
    }

    /**
     * Manda un correo de prueba y dice qué pasó.
     *
     * **Va sin cola, a propósito.** El valor de este botón está en que el
     * error del servidor de correo —«autenticación rechazada», «no se pudo
     * conectar»— llegue entero a la pantalla. Encolarlo lo escondería en
     * el log de un worker, que es justo lo que uno no quiere cuando está
     * averiguando por qué no salen los correos.
     */
    public function probarCorreo(ConfiguradorDeCorreo $correo): void
    {
        $this->authorize('administrar-sistema');

        $this->validate(
            ['correoDePrueba' => ['required', 'email']],
            [],
            ['correoDePrueba' => 'correo de prueba']
        );

        if (! $correo->estaListo()) {
            $this->notification()->warning(
                'El correo no está configurado',
                'Enciende el correo y guarda el servidor, el usuario y la contraseña '
                .'antes de probar.'
            );

            return;
        }

        /*
         * A mano y no por el enganche del AppServiceProvider: en esta misma
         * petición ya puede haberse resuelto el gestor de correo con la
         * configuración anterior, y lo que se quiere probar es lo que se
         * acaba de guardar.
         */
        $correo->aplicar();

        try {
            Notification::route('mail', $this->correoDePrueba)->notify(new CorreoDePrueba);

            $this->notification()->success(
                'Correo enviado',
                "Salió hacia {$this->correoDePrueba}. Si no llega, revisa la bandeja de no deseados."
            );
        } catch (\Throwable $error) {
            report($error);

            $this->notification()->error('No se pudo enviar', $error->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.settings.form', [
            'urlLogo' => app(AlmacenDeLogos::class)->url($this->logoActual),
        ]);
    }
}

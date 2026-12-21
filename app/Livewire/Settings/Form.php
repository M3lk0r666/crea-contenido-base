<?php

namespace App\Livewire\Settings;

use App\Notifications\CorreoDePrueba;
use App\Services\Ajustes\AjustesDelSistema;
use App\Services\Correo\ConfiguradorDeCorreo;
use App\Services\Correo\DiagnosticoDeCorreo;
use App\Services\Correo\SeguridadDelTransporte;
use App\Services\Media\AlmacenDeLogos;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\Mailer\Exception\TransportException;
use WireUi\Traits\WireUiActions;

/**
 * Datos de la empresa que entrega los documentos. Son los mismos para todos
 * los clientes, así que viven en una sola pantalla y solo los toca el admin.
 */
class Form extends Component
{
    use WireUiActions;
    use WithFileUploads;

    /**
     * Cuál de las dos empresas emite.
     *
     * Es el interruptor: cambiarlo cambia de golpe el logo, el nombre, el
     * color y el pie, tanto en el portal como en lo que se entrega.
     */
    public int $emisorActivo = 1;

    /**
     * Los dos emisores con sus datos, tal como los guarda AjustesDelSistema.
     *
     * Se editan los dos en la misma pantalla a propósito: así cambiar de
     * empresa es marcar una casilla y no volver a capturar cinco campos.
     *
     * @var array<int, array<string, string>>
     */
    public array $emisores = [];

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $logo1 = null;

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $logo2 = null;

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

    /**
     * Resultado de la última prueba de envío, para mostrarlo junto al botón
     * (fase 6.7.3, solo presentación): tipo (aceptado, autenticacion,
     * conexion, error, sin-configurar), destinatario y detalle técnico.
     *
     * @var array<string, string>|null
     */
    public ?array $resultadoPrueba = null;

    public function mount(AjustesDelSistema $ajustes): void
    {
        $this->authorize('administrar-sistema');

        $guardados = $ajustes->todos();

        $this->emisores = $ajustes->emisores();
        $this->emisorActivo = $ajustes->emisorActivo();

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
        // Una prueba anterior hablaba de la configuración de antes.
        $this->resultadoPrueba = null;
        $correo->aplicar();

        $this->notification()->success(
            'Correo guardado',
            $this->correo_activo
                ? 'Guardado. Haz una prueba de envío para comprobar la conexión.'
                // Apagado no es «sin correo»: se sigue con lo que diga el .env (ConfiguradorDeCorreo).
                : 'Queda apagado: el portal no usa estos datos y el correo sale con la configuración del servidor, si la tiene.'
        );
    }

    protected function rules(): array
    {
        $deLogo = app(AlmacenDeLogos::class)->reglaDeValidacion();

        $reglas = [
            'emisorActivo' => ['required', 'integer', Rule::in(AjustesDelSistema::EMISORES)],
            'logo1' => $deLogo,
            'logo2' => $deLogo,
        ];

        foreach (AjustesDelSistema::EMISORES as $n) {
            $reglas["emisores.{$n}.nombre"] = [
                /*
                 * Solo el que emite tiene que estar completo. El otro puede
                 * quedarse a medias mientras se captura: obligar a llenar
                 * los dos para guardar uno sería un estorbo.
                 */
                Rule::requiredIf(fn () => $this->emisorActivo === $n),
                'nullable', 'string', 'max:120',
            ];
            $reglas["emisores.{$n}.sitio"] = ['nullable', 'string', 'max:255'];
            $reglas["emisores.{$n}.correo"] = ['nullable', 'email', 'max:255'];
            $reglas["emisores.{$n}.telefono"] = ['nullable', 'string', 'max:50'];
            // Seis dígitos con almohadilla: es lo que entiende el correo.
            $reglas["emisores.{$n}.color"] = ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'];
            $reglas["emisores.{$n}.pie"] = ['nullable', 'string', 'max:160'];
            $reglas["emisores.{$n}.logo"] = ['nullable', 'string'];
        }

        return $reglas;
    }

    protected function validationAttributes(): array
    {
        $nombres = ['emisorActivo' => 'empresa que emite'];

        foreach (AjustesDelSistema::EMISORES as $n) {
            $nombres["emisores.{$n}.nombre"] = "nombre de la empresa {$n}";
            $nombres["emisores.{$n}.sitio"] = "sitio web de la empresa {$n}";
            $nombres["emisores.{$n}.correo"] = "correo de la empresa {$n}";
            $nombres["emisores.{$n}.telefono"] = "teléfono de la empresa {$n}";
            $nombres["emisores.{$n}.color"] = "color de marca de la empresa {$n}";
            $nombres["emisores.{$n}.pie"] = "pie del documento de la empresa {$n}";
            $nombres["logo{$n}"] = "logo de la empresa {$n}";
        }

        return $nombres;
    }

    /**
     * Se revisa al elegir el archivo, no al guardar: la vista muestra una
     * miniatura y un PDF ahí reventaría la pantalla antes de poder avisar.
     */
    public function updatedLogo1(): void
    {
        $this->revisarElLogo(1);
    }

    public function updatedLogo2(): void
    {
        $this->revisarElLogo(2);
    }

    private function revisarElLogo(int $numero): void
    {
        try {
            $this->validateOnly("logo{$numero}");
        } catch (ValidationException $error) {
            $this->reset("logo{$numero}");

            throw $error;
        }
    }

    public function guardar(AjustesDelSistema $ajustes, AlmacenDeLogos $logos): void
    {
        $this->authorize('administrar-sistema');

        $this->validate();

        foreach (AjustesDelSistema::EMISORES as $n) {
            $subido = $this->{"logo{$n}"};

            if ($subido) {
                // El logo viejo se borra solo cuando ya hay uno nuevo bueno.
                $logos->eliminar($this->emisores[$n]['logo'] ?? '');
                $this->emisores[$n]['logo'] = $logos->guardar($subido, "emisor{$n}");
                $this->{"logo{$n}"} = null;
            }

            $ajustes->guardarEmisor($n, $this->emisores[$n]);
        }

        $ajustes->guardar(['emisor_activo' => (string) $this->emisorActivo]);

        $this->notification()->success(
            'Configuración guardada',
            ($this->emisores[$this->emisorActivo]['nombre'] ?: 'La empresa activa')
                .' es quien emite: el portal y los documentos nuevos usan su marca.'
        );
    }

    /**
     * Pide confirmación antes de quitar un logo guardado (fase 6.7.3, R-39).
     *
     * Quitar actúa en el momento —borra el archivo y guarda el ajuste—, sin
     * esperar a «Guardar cambios», así que el diálogo lo dice. Descartar una
     * imagen recién elegida y sin guardar no pasa por aquí.
     */
    public function confirmarQuitarLogo(int $numero): void
    {
        $this->authorize('administrar-sistema');

        if (! in_array($numero, AjustesDelSistema::EMISORES, true) || blank($this->emisores[$numero]['logo'] ?? '')) {
            return;
        }

        $empresa = $this->emisores[$numero]['nombre'] ?: 'la empresa '.$numero;

        $this->dialog()->confirm([
            'title' => '¿Quitar el logotipo?',
            'description' => "Se quitará ahora mismo el logotipo de {$empresa}, sin esperar a «Guardar cambios». "
                .'Los documentos que se construyan después saldrán sin él; los ya construidos no cambian. '
                .'Podrás cargar uno nuevo después.',
            'icon' => 'error',
            'accept' => ['label' => 'Sí, quitar', 'method' => 'quitarLogo', 'params' => $numero, 'color' => 'negative'],
            'reject' => ['label' => 'Cancelar'],
        ]);
    }

    public function quitarLogo(int $numero, AjustesDelSistema $ajustes, AlmacenDeLogos $logos): void
    {
        $this->authorize('administrar-sistema');

        if (! in_array($numero, AjustesDelSistema::EMISORES, true)) {
            return;
        }

        $logos->eliminar($this->emisores[$numero]['logo'] ?? '');
        $this->emisores[$numero]['logo'] = '';
        $ajustes->guardarEmisor($numero, ['logo' => '']);

        $this->notification()->success('Logotipo quitado');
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

        $this->resultadoPrueba = null;

        $this->validate(
            ['correoDePrueba' => ['required', 'email']],
            [],
            ['correoDePrueba' => 'correo de prueba']
        );

        if (! $correo->estaListo()) {
            $this->resultadoPrueba = ['tipo' => 'sin-configurar', 'para' => $this->correoDePrueba, 'diagnostico' => DiagnosticoDeCorreo::incompleta()];

            return;
        }

        /*
         * A mano y no por el enganche del AppServiceProvider: en esta misma
         * petición ya puede haberse resuelto el gestor de correo con la
         * configuración anterior, y lo que se quiere probar es lo que se
         * acaba de guardar. aplicar() también deja puestas las reglas de
         * SeguridadDelTransporte (STARTTLS obligatorio, certificado
         * verificado).
         */
        $correo->aplicar();

        try {
            Notification::route('mail', $this->correoDePrueba)->notify(new CorreoDePrueba);

            $this->resultadoPrueba = ['tipo' => 'aceptado', 'para' => $this->correoDePrueba,
                'diagnostico' => ['modalidad' => SeguridadDelTransporte::modalidad((array) config('mail.mailers.smtp'))]];
        } catch (\Throwable $error) {
            // Fase 8.0.3 (P-04): solo los fallos del transporte de correo se diagnostican
            // aquí; cualquier otro error (programación, base de datos) sigue su curso.
            if (! DiagnosticoDeCorreo::esDeCorreo($error)) {
                throw $error;
            }
            /*
             * Fase 6.7.3.1 (T-55): ni report() ni el mensaje de la excepción.
             * El mensaje de Symfony lleva el usuario y, si el servidor repite
             * lo recibido, la credencial en base64. Se guarda y se muestra
             * solo el diagnóstico estructurado (lista cerrada + código SMTP).
             */
            $diagnostico = DiagnosticoDeCorreo::registrar($error, 'prueba-de-envio', (array) config('mail.mailers.smtp'));

            $this->resultadoPrueba = [
                'tipo' => self::tipoPorCategoria($diagnostico['categoria']),
                'para' => $this->correoDePrueba,
                'diagnostico' => $diagnostico,
            ];
        }
    }

    /**
     * El estado que se dice en pantalla, a partir de la categoría del
     * diagnóstico (solo presentación). «seguridad» agrupa lo que corta antes
     * de autenticar: sin STARTTLS, TLS fallido o certificado inválido.
     */
    private static function tipoPorCategoria(string $categoria): string
    {
        return match ($categoria) {
            'cifrado-no-establecido', 'starttls-no-disponible', 'negociacion-tls', 'certificado', 'certificado-nombre' => 'seguridad',
            'autenticacion' => 'autenticacion',
            'dns', 'tiempo-agotado', 'servidor-no-disponible', 'conexion', 'saludo-rechazado' => 'conexion',
            default => 'error',
        };
    }

    /** Agrupa un mensaje de transporte (lo usa la prueba de clasificación). */
    private static function tipoDeFallo(string $mensaje): string
    {
        return self::tipoPorCategoria(
            DiagnosticoDeCorreo::desde(new TransportException($mensaje))['categoria']
        );
    }

    public function render()
    {
        $almacen = app(AlmacenDeLogos::class);

        $ajustes = app(AjustesDelSistema::class);

        return view('livewire.settings.form', [
            // Lo guardado, no lo escrito: la prueba de envío usa esto (solo para mostrarlo).
            'correoListo' => app(ConfiguradorDeCorreo::class)->estaListo(),
            'correoGuardadoActivo' => $ajustes->obtener('correo_activo') === '1',
            // Hay contraseña guardada pero no se puede descifrar (APP_KEY distinta).
            'claveIlegible' => filled($ajustes->obtener('correo_clave')) && blank($ajustes->claveDeCorreo()),
            // La dirección del logo guardado de cada emisor, para la miniatura.
            'urlLogos' => array_map(
                fn (array $emisor) => $almacen->url($emisor['logo'] ?? ''),
                $this->emisores
            ),
        ]);
    }
}

{{--
    Selector de tema compartido de Welcome y las pantallas de acceso
    (fases 6.7.4 y 6.7.5). Misma clave y mismos valores que el App Shell
    («portal-tema»: claro | oscuro); no hay un tercer modo. Es un botón
    type="button": no envía formularios ni toca sus campos. Sin Alpine ni
    Livewire, para funcionar también donde no se cargan.
--}}
<button type="button" id="cambiar-tema" aria-pressed="false" data-tip="Cambiar a modo oscuro"
    {{ $attributes->merge(['class' => 'ui-btn ui-btn-terciario ui-btn-icono']) }}>
    <span class="sr-only">Modo oscuro</span>
    <i class="ri-moon-line dark:hidden" aria-hidden="true"></i>
    <i class="ri-sun-line hidden dark:inline-block" aria-hidden="true"></i>
</button>

@once
    <script>
        (function () {
            var boton = document.getElementById('cambiar-tema');
            var raiz = document.documentElement;

            function reflejar() {
                var oscuro = raiz.classList.contains('dark');
                boton.setAttribute('aria-pressed', oscuro ? 'true' : 'false');
                boton.setAttribute('data-tip', oscuro ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
            }

            reflejar();
            boton.addEventListener('click', function () {
                var oscuro = !raiz.classList.contains('dark');
                raiz.classList.toggle('dark', oscuro);
                try {
                    localStorage.setItem('portal-tema', oscuro ? 'oscuro' : 'claro');
                } catch (e) {}
                reflejar();
            });
        })();
    </script>
@endonce

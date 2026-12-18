{{--
    Tema del portal antes de pintar (fases 6.7.4 y 6.7.5): la misma clave
    «portal-tema» (claro | oscuro) que el App Shell. Sin preferencia guardada,
    claro; no se consulta el sistema operativo. Va en el <head>, antes de
    @vite, para que no destelle. Lo usan Welcome y las pantallas de acceso;
    el App Shell conserva su propio script (layouts/admin.blade.php).
--}}
<script>
    try {
        if (localStorage.getItem('portal-tema') === 'oscuro') {
            document.documentElement.classList.add('dark');
        }
    } catch (e) {}
</script>

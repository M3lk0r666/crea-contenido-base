Funciona.

Este mensaje salió del sistema de documentación de {{ $empresa }} para
comprobar que el correo está bien configurado.

Configuración usada:
@foreach ($datos as $fila)
- {{ $fila[0] }}: {{ $fila[1] }}
@endforeach

Como estás leyendo esto, las invitaciones de alta y los enlaces para
restablecer contraseñas ya pueden salir por este mismo buzón.

--
Mensaje automático de {{ $empresa }}. Por favor no respondas a este correo.

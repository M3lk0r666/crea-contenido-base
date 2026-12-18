-- Fase 6.7.5.1 (R-77) · Base independiente de pruebas en XAMPP (MariaDB 10.4.32).
-- Ejecutar UNA vez desde phpMyAdmin (pestaña SQL), con un usuario administrador.
-- Antes de ejecutar: cambia CAMBIA-ESTA-CLAVE por una clave solo para pruebas
-- (no la guardes en ningún archivo del proyecto; el script la pedirá al correr).
-- No toca crea_contenido ni ninguna otra base.

CREATE DATABASE IF NOT EXISTS crea_contenido_pruebas
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Usuario limitado: solo puede trabajar dentro de crea_contenido_pruebas.
-- (Laravel se conecta por 127.0.0.1; según la configuración de XAMPP, MariaDB
--  lo identifica como 127.0.0.1 o como localhost, por eso se crean los dos.)
CREATE USER IF NOT EXISTS 'crea_pruebas'@'127.0.0.1' IDENTIFIED BY 'CAMBIA-ESTA-CLAVE';
CREATE USER IF NOT EXISTS 'crea_pruebas'@'localhost' IDENTIFIED BY 'CAMBIA-ESTA-CLAVE';

-- Las pruebas crean, vacían y borran tablas en cada ejecución (RefreshDatabase):
-- necesitan todos los privilegios, pero solo sobre esta base.
GRANT ALL PRIVILEGES ON crea_contenido_pruebas.* TO 'crea_pruebas'@'127.0.0.1';
GRANT ALL PRIVILEGES ON crea_contenido_pruebas.* TO 'crea_pruebas'@'localhost';
FLUSH PRIVILEGES;

-- Comprobación: debe mostrar solo crea_contenido_pruebas (y information_schema).
-- SHOW GRANTS FOR 'crea_pruebas'@'127.0.0.1';

<?php
/**
 * config.php
 * -----------------------------------------------------------------------------
 * Credenciales y parámetros de conexión a la base de datos.
 *
 * Estos son los valores por defecto de XAMPP. Si cambiaste la contraseña
 * de root o el puerto de MySQL, ajústalos aquí.
 * -----------------------------------------------------------------------------
 */

return [
    'host'    => '127.0.0.1',      // Servidor MySQL (localhost)
    'port'    => 3306,             // Puerto de MySQL (XAMPP usa 3306 por defecto)
    'dbname'  => 'mercadoindustrial', // Nombre de la base de datos
    'user'    => 'root',          // Usuario (XAMPP por defecto: root)
    'pass'    => '',              // Contraseña (XAMPP por defecto: vacía)
    'charset' => 'utf8mb4',       // Juego de caracteres (soporta emojis y acentos)
];

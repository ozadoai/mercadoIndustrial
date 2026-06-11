<?php
/**
 * crear_tablas.php
 * -----------------------------------------------------------------------------
 * Crea el esquema inicial del marketplace usando la clase Database.
 * Refleja el modelo de negocio: tiendas que publican productos, marcas,
 * servicios y empleos.
 *
 * Ábrelo UNA vez en el navegador:
 *   http://localhost/mercadoindustrial/api/crear_tablas.php
 *
 * Usa CREATE TABLE IF NOT EXISTS, así que es seguro ejecutarlo varias veces.
 * -----------------------------------------------------------------------------
 */

header('Content-Type: text/plain; charset=utf-8');
require_once __DIR__ . '/Database.php';

try {
    $db = Database::getInstance();

    // ---- TIENDAS / PROVEEDORES --------------------------------------------
    $db->createTable('tiendas', [
        'id'          => 'INT AUTO_INCREMENT PRIMARY KEY',
        'nombre'      => 'VARCHAR(150) NOT NULL',
        'descripcion' => 'TEXT NULL',
        'email'       => 'VARCHAR(150) NOT NULL',
        'telefono'    => 'VARCHAR(30) NULL',
        'ciudad'      => 'VARCHAR(100) NULL',
        'logo'        => 'VARCHAR(255) NULL',
        'verificada'  => 'TINYINT(1) NOT NULL DEFAULT 0',
        'creado_en'   => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
    ]);
    echo "✔ Tabla 'tiendas' lista\n";

    // ---- MARCAS ------------------------------------------------------------
    $db->createTable('marcas', [
        'id'        => 'INT AUTO_INCREMENT PRIMARY KEY',
        'nombre'    => 'VARCHAR(120) NOT NULL',
        'logo'      => 'VARCHAR(255) NULL',
        'tienda_id' => 'INT NULL',
        'creado_en' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
    ]);
    echo "✔ Tabla 'marcas' lista\n";

    // ---- CATEGORÍAS --------------------------------------------------------
    $db->createTable('categorias', [
        'id'     => 'INT AUTO_INCREMENT PRIMARY KEY',
        'nombre' => 'VARCHAR(120) NOT NULL',
        'slug'   => 'VARCHAR(120) NOT NULL UNIQUE',
    ]);
    echo "✔ Tabla 'categorias' lista\n";

    // ---- PRODUCTOS ---------------------------------------------------------
    $db->createTable('productos', [
        'id'           => 'INT AUTO_INCREMENT PRIMARY KEY',
        'nombre'       => 'VARCHAR(180) NOT NULL',
        'descripcion'  => 'TEXT NULL',
        'precio'       => 'DECIMAL(12,2) NULL',
        'moneda'       => "VARCHAR(10) NOT NULL DEFAULT 'COP'",
        'imagen'       => 'VARCHAR(255) NULL',
        'categoria'    => 'VARCHAR(120) NULL',
        'tienda_id'    => 'INT NULL',
        'destacado'    => 'TINYINT(1) NOT NULL DEFAULT 0',
        'estado'       => "VARCHAR(20) NOT NULL DEFAULT 'activo'",
        'creado_en'    => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
    ]);
    echo "✔ Tabla 'productos' lista\n";

    // ---- SERVICIOS ---------------------------------------------------------
    $db->createTable('servicios', [
        'id'          => 'INT AUTO_INCREMENT PRIMARY KEY',
        'nombre'      => 'VARCHAR(180) NOT NULL',
        'descripcion' => 'TEXT NULL',
        'tienda_id'   => 'INT NULL',
        'creado_en'   => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
    ]);
    echo "✔ Tabla 'servicios' lista\n";

    // ---- EMPLEOS -----------------------------------------------------------
    $db->createTable('empleos', [
        'id'          => 'INT AUTO_INCREMENT PRIMARY KEY',
        'titulo'      => 'VARCHAR(180) NOT NULL',
        'descripcion' => 'TEXT NULL',
        'ciudad'      => 'VARCHAR(100) NULL',
        'salario'     => 'VARCHAR(100) NULL',
        'tienda_id'   => 'INT NULL',
        'creado_en'   => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
    ]);
    echo "✔ Tabla 'empleos' lista\n";

    echo "\n✅ Esquema creado correctamente.\n";
    echo "Tablas actuales: " . implode(', ', $db->listTables()) . "\n";

} catch (Throwable $e) {
    http_response_code(500);
    echo "✘ Error: " . $e->getMessage() . "\n";
}

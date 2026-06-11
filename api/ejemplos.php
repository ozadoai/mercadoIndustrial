<?php
/**
 * ejemplos.php
 * -----------------------------------------------------------------------------
 * Demuestra cómo usar la clase Database para cada operación.
 * Ejecuta primero crear_tablas.php para tener las tablas.
 *
 * Ábrelo en el navegador:
 *   http://localhost/mercadoindustrial/api/ejemplos.php
 * -----------------------------------------------------------------------------
 */

header('Content-Type: text/plain; charset=utf-8');
require_once __DIR__ . '/Database.php';

$db = Database::getInstance();

echo "==========================================================\n";
echo " EJEMPLOS DE USO — clase Database (mercadoindustrial)\n";
echo "==========================================================\n\n";

/* ----------------------------------------------------------------------------
   1) INSERTAR un registro  → devuelve el ID nuevo
---------------------------------------------------------------------------- */
$tiendaId = $db->insert('tiendas', [
    'nombre'      => 'FerreTools LTDA.',
    'descripcion' => 'Distribuidor de herramientas eléctricas y manuales.',
    'email'       => 'ventas@ferretools.com',
    'telefono'    => '3001234567',
    'ciudad'      => 'Bogotá',
    'verificada'  => 1,
]);
echo "1) INSERT tienda  → nuevo ID = {$tiendaId}\n";

$productoId = $db->insert('productos', [
    'nombre'    => 'Taladro percutor 750W',
    'precio'    => 85900,
    'categoria' => 'Herramientas eléctricas',
    'tienda_id' => $tiendaId,
    'destacado' => 1,
]);
echo "   INSERT producto → nuevo ID = {$productoId}\n\n";

/* ----------------------------------------------------------------------------
   2) INSERTAR varios a la vez
---------------------------------------------------------------------------- */
$n = $db->insertMany('productos', [
    ['nombre' => 'Juego de llaves mixtas 12 piezas', 'precio' => 64500, 'categoria' => 'Herramientas manuales', 'tienda_id' => $tiendaId],
    ['nombre' => 'Amoladora angular 4 1/2" 850W',    'precio' => 129900, 'categoria' => 'Herramientas eléctricas', 'tienda_id' => $tiendaId],
    ['nombre' => 'Multímetro digital 600V',          'precio' => 78900,  'categoria' => 'Medición', 'tienda_id' => $tiendaId],
]);
echo "2) INSERT múltiple → {$n} productos insertados\n\n";

/* ----------------------------------------------------------------------------
   3) CONSULTAR varias filas con condiciones y orden
---------------------------------------------------------------------------- */
$productos = $db->select('productos',
    ['tienda_id' => $tiendaId],                          // WHERE tienda_id = ...
    ['order' => 'precio DESC', 'limit' => 10]            // ORDER BY + LIMIT
);
echo "3) SELECT productos de la tienda {$tiendaId}:\n";
foreach ($productos as $p) {
    echo "   - [{$p['id']}] {$p['nombre']} — \${$p['precio']}\n";
}
echo "\n";

/* ----------------------------------------------------------------------------
   4) CONSULTAR una sola fila
---------------------------------------------------------------------------- */
$uno = $db->selectOne('productos', ['id' => $productoId]);
echo "4) SELECT ONE → {$uno['nombre']} (\${$uno['precio']})\n\n";

/* ----------------------------------------------------------------------------
   5) ACTUALIZAR / EDITAR
---------------------------------------------------------------------------- */
$afectadas = $db->update('productos',
    ['precio' => 79900, 'destacado' => 1],   // nuevos valores
    ['id' => $productoId]                     // WHERE id = ...
);
echo "5) UPDATE producto {$productoId} → filas afectadas: {$afectadas}\n\n";

/* ----------------------------------------------------------------------------
   6) CONTAR y comprobar existencia
---------------------------------------------------------------------------- */
$total = $db->count('productos', ['tienda_id' => $tiendaId]);
$hay   = $db->exists('productos', ['categoria' => 'Medición']) ? 'sí' : 'no';
echo "6) COUNT productos de la tienda = {$total}\n";
echo "   ¿Existe algún producto de 'Medición'? {$hay}\n\n";

/* ----------------------------------------------------------------------------
   7) CONSULTA personalizada (SQL libre con parámetros preparados)
---------------------------------------------------------------------------- */
$caros = $db->query(
    'SELECT nombre, precio FROM productos WHERE precio > :min ORDER BY precio DESC',
    ['min' => 70000]
);
echo "7) QUERY personalizada (precio > 70000):\n";
foreach ($caros as $c) {
    echo "   - {$c['nombre']} (\${$c['precio']})\n";
}
echo "\n";

/* ----------------------------------------------------------------------------
   8) ELIMINAR
---------------------------------------------------------------------------- */
// (Comentado para no borrar los datos de demo. Descomenta para probar.)
// $borradas = $db->delete('productos', ['id' => $productoId]);
// echo "8) DELETE producto {$productoId} → filas borradas: {$borradas}\n\n";
echo "8) DELETE → ejemplo disponible (comentado en el código)\n\n";

/* ----------------------------------------------------------------------------
   9) TRANSACCIÓN (varias operaciones que se confirman juntas)
---------------------------------------------------------------------------- */
try {
    $db->beginTransaction();
    $sid = $db->insert('servicios', [
        'nombre'      => 'Mantenimiento industrial preventivo',
        'descripcion' => 'Servicio técnico in situ.',
        'tienda_id'   => $tiendaId,
    ]);
    $db->insert('empleos', [
        'titulo'    => 'Operario de almacén industrial',
        'ciudad'    => 'Bogotá',
        'salario'   => '$1.500.000 COP',
        'tienda_id' => $tiendaId,
    ]);
    $db->commit();
    echo "9) TRANSACCIÓN confirmada (servicio {$sid} + empleo)\n\n";
} catch (Throwable $e) {
    $db->rollBack();
    echo "9) TRANSACCIÓN revertida: " . $e->getMessage() . "\n\n";
}

echo "==========================================================\n";
echo " Listo. Revisa los datos en phpMyAdmin.\n";
echo "==========================================================\n";

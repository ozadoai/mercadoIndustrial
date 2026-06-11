<?php
/**
 * test_conexion.php
 * -----------------------------------------------------------------------------
 * Abre este archivo en el navegador para verificar que la conexión funciona:
 *   http://localhost/mercadoindustrial/api/test_conexion.php
 *
 * Te dirá si conectó, qué versión de MySQL hay y qué tablas existen.
 * -----------------------------------------------------------------------------
 */

header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/Database.php';

echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8">';
echo '<title>Prueba de conexión — Mercado Industrial</title>';
echo '<style>body{font-family:Inter,Arial,sans-serif;max-width:720px;margin:40px auto;padding:0 20px;color:#111}'
    . '.ok{color:#1FAE3A;font-weight:700}.err{color:#d33;font-weight:700}'
    . 'code{background:#f4f4f5;padding:2px 6px;border-radius:6px}'
    . 'li{margin:4px 0}h1{font-size:1.4rem}</style></head><body>';
echo '<h1>Prueba de conexión — base de datos <code>mercadoindustrial</code></h1>';

try {
    $db = Database::getInstance();

    echo '<p class="ok">✔ Conexión establecida correctamente.</p>';

    // Versión del servidor
    $version = $db->pdo()->getAttribute(PDO::ATTR_SERVER_VERSION);
    echo "<p>Servidor MySQL/MariaDB: <code>{$version}</code></p>";

    // Tablas existentes
    $tablas = $db->listTables();
    if (empty($tablas)) {
        echo '<p>La base de datos existe pero <strong>no tiene tablas todavía</strong>.</p>';
        echo '<p>Puedes crear las tablas de ejemplo abriendo <code>crear_tablas.php</code>.</p>';
    } else {
        echo '<p>Tablas encontradas (' . count($tablas) . '):</p><ul>';
        foreach ($tablas as $t) {
            $n = $db->count($t);
            echo "<li><code>{$t}</code> — {$n} registro(s)</li>";
        }
        echo '</ul>';
    }
} catch (Throwable $e) {
    echo '<p class="err">✘ No se pudo conectar.</p>';
    echo '<p><strong>Detalle:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p>Revisa que en XAMPP estén iniciados <strong>Apache</strong> y <strong>MySQL</strong>, '
       . 'y que los datos de <code>config.php</code> sean correctos.</p>';
}

echo '</body></html>';

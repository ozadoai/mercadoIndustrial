<?php
/**
 * Database.php
 * -----------------------------------------------------------------------------
 * Clase puente para la base de datos "mercadoindustrial".
 *
 * Centraliza TODAS las operaciones con MySQL usando PDO y consultas preparadas
 * (prepared statements), lo que protege contra inyección SQL.
 *
 * Métodos disponibles:
 *   - select()        Consultar varias filas (SELECT)
 *   - selectOne()     Consultar una sola fila
 *   - insert()        Insertar un registro (devuelve el ID nuevo)
 *   - update()        Actualizar registros (devuelve filas afectadas)
 *   - delete()        Eliminar registros (devuelve filas afectadas)
 *   - count()         Contar registros
 *   - exists()        Saber si existe un registro
 *   - query()         Ejecutar cualquier SQL preparado (SELECT)
 *   - execute()       Ejecutar cualquier SQL que no devuelva filas (DDL/DML)
 *   - createTable()   Crear una tabla
 *   - dropTable()     Eliminar una tabla
 *   - tableExists()   Saber si una tabla existe
 *   - beginTransaction() / commit() / rollBack()  Transacciones
 *
 * Uso básico:
 *   require_once __DIR__ . '/Database.php';
 *   $db = Database::getInstance();
 *   $productos = $db->select('productos', ['categoria' => 'Soldadura']);
 * -----------------------------------------------------------------------------
 */

class Database
{
    /** @var PDO|null Conexión PDO activa */
    private $pdo;

    /** @var Database|null Instancia única (patrón singleton) */
    private static $instance = null;

    /**
     * Constructor: abre la conexión usando los datos de config.php
     */
    public function __construct(array $config = null)
    {
        if ($config === null) {
            $config = require __DIR__ . '/config.php';
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['dbname'],
            $config['charset']
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,      // Lanza excepciones ante errores
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,           // Devuelve arrays asociativos
            PDO::ATTR_EMULATE_PREPARES   => false,                     // Usa prepares reales del servidor
        ];

        try {
            $this->pdo = new PDO($dsn, $config['user'], $config['pass'], $options);
        } catch (PDOException $e) {
            // En producción no muestres el mensaje crudo; aquí ayuda a depurar.
            throw new RuntimeException('Error de conexión a la base de datos: ' . $e->getMessage());
        }
    }

    /**
     * Devuelve siempre la misma instancia (evita abrir muchas conexiones).
     */
    public static function getInstance(array $config = null): Database
    {
        if (self::$instance === null) {
            self::$instance = new self($config);
        }
        return self::$instance;
    }

    /**
     * Acceso directo al objeto PDO por si necesitas algo avanzado.
     */
    public function pdo(): PDO
    {
        return $this->pdo;
    }

    /* =========================================================================
       CONSULTAR (SELECT)
       ========================================================================= */

    /**
     * Consulta varias filas de una tabla.
     *
     * @param string $table    Nombre de la tabla
     * @param array  $where    Condiciones ['columna' => valor]
     * @param array  $options  ['columns'=>'*', 'order'=>'id DESC', 'limit'=>10, 'offset'=>0]
     * @return array Lista de filas (cada fila es un array asociativo)
     */
    public function select(string $table, array $where = [], array $options = []): array
    {
        $columns = $options['columns'] ?? '*';
        $sql = "SELECT {$columns} FROM " . $this->quoteIdent($table);

        [$whereSql, $params] = $this->buildWhere($where);
        $sql .= $whereSql;

        if (!empty($options['order'])) {
            $sql .= ' ORDER BY ' . $options['order'];
        }
        if (isset($options['limit'])) {
            $sql .= ' LIMIT ' . (int) $options['limit'];
            if (isset($options['offset'])) {
                $sql .= ' OFFSET ' . (int) $options['offset'];
            }
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Consulta una sola fila. Devuelve el array de la fila o null si no existe.
     */
    public function selectOne(string $table, array $where = [], array $options = []): ?array
    {
        $options['limit'] = 1;
        $rows = $this->select($table, $where, $options);
        return $rows[0] ?? null;
    }

    /**
     * Cuenta registros que cumplen las condiciones.
     */
    public function count(string $table, array $where = []): int
    {
        $sql = 'SELECT COUNT(*) AS total FROM ' . $this->quoteIdent($table);
        [$whereSql, $params] = $this->buildWhere($where);
        $sql .= $whereSql;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Indica si existe al menos un registro con esas condiciones.
     */
    public function exists(string $table, array $where = []): bool
    {
        return $this->count($table, $where) > 0;
    }

    /* =========================================================================
       INSERTAR
       ========================================================================= */

    /**
     * Inserta un registro.
     *
     * @param string $table Nombre de la tabla
     * @param array  $data  ['columna' => valor, ...]
     * @return int ID autogenerado del registro insertado
     */
    public function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $placeholders = array_map(fn($c) => ':' . $c, $columns);

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->quoteIdent($table),
            implode(', ', array_map([$this, 'quoteIdent'], $columns)),
            implode(', ', $placeholders)
        );

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($this->prefixKeys($data));
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Inserta varios registros de una sola vez (todos deben tener las mismas columnas).
     *
     * @param string $table
     * @param array  $rows  Lista de arrays asociativos
     * @return int Número de filas insertadas
     */
    public function insertMany(string $table, array $rows): int
    {
        if (empty($rows)) {
            return 0;
        }
        $columns = array_keys($rows[0]);
        $colSql = implode(', ', array_map([$this, 'quoteIdent'], $columns));

        $allPlaceholders = [];
        $params = [];
        foreach ($rows as $i => $row) {
            $rowPlaceholders = [];
            foreach ($columns as $col) {
                $key = ':' . $col . '_' . $i;
                $rowPlaceholders[] = $key;
                $params[$key] = $row[$col] ?? null;
            }
            $allPlaceholders[] = '(' . implode(', ', $rowPlaceholders) . ')';
        }

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES %s',
            $this->quoteIdent($table),
            $colSql,
            implode(', ', $allPlaceholders)
        );

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /* =========================================================================
       ACTUALIZAR / EDITAR
       ========================================================================= */

    /**
     * Actualiza registros.
     *
     * @param string $table Nombre de la tabla
     * @param array  $data  Columnas a cambiar ['columna' => nuevoValor]
     * @param array  $where Condiciones ['columna' => valor]   (¡obligatorio para no afectar toda la tabla!)
     * @return int Número de filas afectadas
     */
    public function update(string $table, array $data, array $where): int
    {
        if (empty($where)) {
            throw new InvalidArgumentException('update() requiere condiciones WHERE para evitar modificar toda la tabla.');
        }

        $setParts = [];
        $params = [];
        foreach ($data as $col => $val) {
            $setParts[] = $this->quoteIdent($col) . ' = :set_' . $col;
            $params['set_' . $col] = $val;
        }

        [$whereSql, $whereParams] = $this->buildWhere($where, 'w_');
        $params = array_merge($params, $whereParams);

        $sql = sprintf(
            'UPDATE %s SET %s%s',
            $this->quoteIdent($table),
            implode(', ', $setParts),
            $whereSql
        );

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /* =========================================================================
       ELIMINAR
       ========================================================================= */

    /**
     * Elimina registros.
     *
     * @param string $table Nombre de la tabla
     * @param array  $where Condiciones (¡obligatorio para no borrar toda la tabla!)
     * @return int Número de filas eliminadas
     */
    public function delete(string $table, array $where): int
    {
        if (empty($where)) {
            throw new InvalidArgumentException('delete() requiere condiciones WHERE para evitar borrar toda la tabla.');
        }

        [$whereSql, $params] = $this->buildWhere($where);
        $sql = 'DELETE FROM ' . $this->quoteIdent($table) . $whereSql;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /* =========================================================================
       CONSULTAS PERSONALIZADAS (SQL libre)
       ========================================================================= */

    /**
     * Ejecuta una consulta SELECT personalizada con parámetros preparados.
     *
     * Ejemplo:
     *   $db->query('SELECT * FROM productos WHERE precio > :p', ['p' => 50000]);
     *
     * @return array Filas resultantes
     */
    public function query(string $sql, array $params = []): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Ejecuta cualquier sentencia que NO devuelva filas (INSERT/UPDATE/DELETE/DDL).
     *
     * @return int Número de filas afectadas
     */
    public function execute(string $sql, array $params = []): int
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /* =========================================================================
       CREAR / ELIMINAR TABLAS
       ========================================================================= */

    /**
     * Crea una tabla.
     *
     * @param string $table       Nombre de la tabla
     * @param array  $columns     ['nombre_columna' => 'definición SQL']
     *                            Ej: ['id' => 'INT AUTO_INCREMENT PRIMARY KEY', 'nombre' => 'VARCHAR(150) NOT NULL']
     * @param bool   $ifNotExists Usar IF NOT EXISTS (true por defecto)
     * @return bool
     */
    public function createTable(string $table, array $columns, bool $ifNotExists = true): bool
    {
        $defs = [];
        foreach ($columns as $name => $definition) {
            $defs[] = $this->quoteIdent($name) . ' ' . $definition;
        }

        $sql = sprintf(
            'CREATE TABLE %s%s (%s) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
            $ifNotExists ? 'IF NOT EXISTS ' : '',
            $this->quoteIdent($table),
            implode(', ', $defs)
        );

        $this->pdo->exec($sql);
        return true;
    }

    /**
     * Elimina una tabla.
     */
    public function dropTable(string $table, bool $ifExists = true): bool
    {
        $sql = 'DROP TABLE ' . ($ifExists ? 'IF EXISTS ' : '') . $this->quoteIdent($table);
        $this->pdo->exec($sql);
        return true;
    }

    /**
     * Comprueba si una tabla existe en la base de datos actual.
     */
    public function tableExists(string $table): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = :t'
        );
        $stmt->execute(['t' => $table]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Devuelve la lista de tablas de la base de datos.
     */
    public function listTables(): array
    {
        $stmt = $this->pdo->query('SHOW TABLES');
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /* =========================================================================
       TRANSACCIONES
       ========================================================================= */

    public function beginTransaction(): bool { return $this->pdo->beginTransaction(); }
    public function commit(): bool           { return $this->pdo->commit(); }
    public function rollBack(): bool         { return $this->pdo->rollBack(); }

    /* =========================================================================
       AYUDANTES INTERNOS (privados)
       ========================================================================= */

    /**
     * Construye la cláusula WHERE con parámetros preparados.
     * Devuelve [string $sql, array $params].
     */
    private function buildWhere(array $where, string $prefix = ''): array
    {
        if (empty($where)) {
            return ['', []];
        }
        $parts = [];
        $params = [];
        foreach ($where as $col => $val) {
            $key = $prefix . $col;
            if (is_array($val)) {
                // Soporta WHERE columna IN (...)
                $inKeys = [];
                foreach ($val as $i => $v) {
                    $k = $key . '_in_' . $i;
                    $inKeys[] = ':' . $k;
                    $params[$k] = $v;
                }
                $parts[] = $this->quoteIdent($col) . ' IN (' . implode(', ', $inKeys) . ')';
            } elseif ($val === null) {
                $parts[] = $this->quoteIdent($col) . ' IS NULL';
            } else {
                $parts[] = $this->quoteIdent($col) . ' = :' . $key;
                $params[$key] = $val;
            }
        }
        return [' WHERE ' . implode(' AND ', $parts), $params];
    }

    /**
     * Agrega ":" como prefijo a las claves para bind de parámetros.
     */
    private function prefixKeys(array $data): array
    {
        $out = [];
        foreach ($data as $k => $v) {
            $out[$k] = $v;
        }
        return $out;
    }

    /**
     * Protege identificadores (tablas/columnas) con backticks.
     * Solo permite caracteres válidos para evitar inyección por nombre.
     */
    private function quoteIdent(string $ident): string
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $ident)) {
            throw new InvalidArgumentException("Identificador no válido: {$ident}");
        }
        return '`' . $ident . '`';
    }
}

<?php
/**
 * Capa de Abstracción de Datos - Repository Pattern
 * Facultad de Ingeniería UCV
 *
 * Soporta: JSON (legacy), MySQL, PostgreSQL (Neon), Vercel Postgres
 * Configuración vía variables de entorno / .env
 */

if (!defined('DATA_DIR')) {
    require_once dirname(__FILE__) . '/../config/config.php';
}

require_once dirname(__FILE__) . '/storage.php';

/**
 * Interfaz común para todos los repositorios
 */
interface RepositoryInterface {
    public function read($key);
    public function write($key, $data);
    public function append($key, $record);
    public function delete($key, $index);
    public function update($key, $index, $record);
}

/**
 * Repositorio basado en archivos JSON (implementación legacy/local)
 */
class JsonRepository implements RepositoryInterface {
    public function read($key) {
        return Storage::read($key);
    }
    public function write($key, $data) {
        return Storage::write($key, $data);
    }
    public function append($key, $record) {
        return Storage::append($key, $record);
    }
    public function delete($key, $index) {
        return Storage::delete($key, $index);
    }
    public function update($key, $index, $record) {
        return Storage::update($key, $index, $record);
    }
}

/**
 * Repositorio basado en Base de Datos Relacional vía PDO
 * Soporta MySQL y PostgreSQL (Neon, Vercel Postgres, etc.)
 * 
 * Tablas esperadas (ver scripts/schema.sql):
 * - config_textos (clave PK, valor JSONB, actualizado_en)
 * - registros_app (id BIGSERIAL PK, clave, datos_json JSONB, creado_en)
 */
class DbRepository implements RepositoryInterface {
    private static $pdo = null;
    private static $driver = 'pgsql';

    private static function getConnection() {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        // Configuración desde constantes (definidas en bootstrap.php desde .env)
        $driver = defined('DB_DRIVER') ? DB_DRIVER : 'pgsql';
        $host   = defined('DB_HOST')   ? DB_HOST   : 'localhost';
        $port   = defined('DB_PORT')   ? DB_PORT   : ($driver === 'pgsql' ? 5432 : 3306);
        $dbname = defined('DB_NAME')   ? DB_NAME   : 'facultad_ucv';
        $user   = defined('DB_USER')   ? DB_USER   : 'postgres';
        $pass   = defined('DB_PASS')   ? DB_PASS   : '';
        $sslmode = defined('DB_SSL_MODE') ? DB_SSL_MODE : 'require';

        self::$driver = $driver;

        if ($driver === 'pgsql') {
            $dsn = "pgsql:host={$host};port={$port};dbname={$dbname};sslmode={$sslmode}";
        } else {
            $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
        }

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_PERSISTENT         => true,  // Importante para serverless
        ];

        try {
            self::$pdo = new PDO($dsn, $user, $pass, $options);
            // Configurar zona horaria
            self::$pdo->exec("SET timezone = 'America/Caracas'");
        } catch (PDOException $e) {
            error_log('Database connection error: ' . $e->getMessage());
            return null;
        }

        return self::$pdo;
    }

    private static function queryOne($sql, $params = []) {
        $pdo = self::getConnection();
        if ($pdo === null) return null;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    private static function queryAll($sql, $params = []) {
        $pdo = self::getConnection();
        if ($pdo === null) return [];
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function read($key) {
        $row = self::queryOne(
            "SELECT valor FROM config_textos WHERE clave = :clave",
            [':clave' => $key]
        );
        if ($row === false || $row === null) {
            return [];
        }
        $valor = $row['valor'];
        // En Postgres JSONB viene como array/objeto PHP ya decodificado
        if (is_string($valor)) {
            $decoded = json_decode($valor, true);
            if (is_array($decoded)) return $decoded;
            return [$valor];
        }
        if (is_array($valor)) return $valor;
        return [$valor];
    }

    public function write($key, $data) {
        $valor = is_array($data) ? json_encode($data, JSON_UNESCAPED_UNICODE) : (string)$data;
        $pdo = self::getConnection();
        if ($pdo === null) return false;
        
        try {
            // UPSERT compatible con Postgres y MySQL
            if (self::$driver === 'pgsql') {
                $sql = "
                    INSERT INTO config_textos (clave, valor, actualizado_en)
                    VALUES (:clave, :valor::jsonb, NOW())
                    ON CONFLICT (clave) DO UPDATE SET
                        valor = EXCLUDED.valor,
                        actualizado_en = NOW()
                ";
            } else {
                $sql = "
                    INSERT INTO config_textos (clave, valor, actualizado_en)
                    VALUES (:clave, :valor, NOW())
                    ON DUPLICATE KEY UPDATE valor = :valor, actualizado_en = NOW()
                ";
            }
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':clave' => $key, ':valor' => $valor]);
            return true;
        } catch (PDOException $e) {
            error_log('DbRepository write error: ' . $e->getMessage());
            return false;
        }
    }

    public function append($key, $record) {
        $pdo = self::getConnection();
        if ($pdo === null) return false;
        
        try {
            $json = json_encode($record, JSON_UNESCAPED_UNICODE);
            $stmt = $pdo->prepare("
                INSERT INTO registros_app (clave, datos_json, creado_en)
                VALUES (:clave, :datos_json::jsonb, NOW())
            ");
            $stmt->execute([':clave' => $key, ':datos_json' => $json]);
            return true;
        } catch (PDOException $e) {
            error_log('DbRepository append error: ' . $e->getMessage());
            return false;
        }
    }

    public function delete($key, $index) {
        $pdo = self::getConnection();
        if ($pdo === null) return false;
        
        try {
            $stmt = $pdo->prepare("DELETE FROM registros_app WHERE clave = :clave AND id = :id");
            $stmt->execute([':clave' => $key, ':id' => $index]);
            return true;
        } catch (PDOException $e) {
            error_log('DbRepository delete error: ' . $e->getMessage());
            return false;
        }
    }

    public function update($key, $index, $record) {
        $pdo = self::getConnection();
        if ($pdo === null) return false;
        
        try {
            $json = json_encode($record, JSON_UNESCAPED_UNICODE);
            $stmt = $pdo->prepare("
                UPDATE registros_app SET datos_json = :datos_json::jsonb WHERE clave = :clave AND id = :id
            ");
            $stmt->execute([':datos_json' => $json, ':clave' => $key, ':id' => $index]);
            return true;
        } catch (PDOException $e) {
            error_log('DbRepository update error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Métodos adicionales para consultas específicas
     */
    public function findRegistros($key, $limit = 100, $offset = 0) {
        return self::queryAll(
            "SELECT id, datos_json, creado_en FROM registros_app WHERE clave = :clave ORDER BY creado_en DESC LIMIT :limit OFFSET :offset",
            [':clave' => $key, ':limit' => $limit, ':offset' => $offset]
        );
    }

    public function countRegistros($key) {
        $row = self::queryOne("SELECT COUNT(*) as total FROM registros_app WHERE clave = :clave", [':clave' => $key]);
        return $row ? (int)$row['total'] : 0;
    }
}

/**
 * Factory para obtener el repositorio activo según USE_DATABASE
 */
class RepositoryFactory {
    public static function getRepository() {
        // En Vercel/producción: USE_DATABASE=true desde .env
        if (defined('USE_DATABASE') && USE_DATABASE === true) {
            return new DbRepository();
        }
        // En desarrollo local sin DB: JSON
        return new JsonRepository();
    }
}

// Instancia global de repositorio
$repository = RepositoryFactory::getRepository();
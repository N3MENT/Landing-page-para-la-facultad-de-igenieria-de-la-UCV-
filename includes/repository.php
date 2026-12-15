<?php
/**
 * Capa de Abstracción de Datos - Repository Pattern
 * Facultad de Ingeniería UCV
 *
 * Permite alternar entre almacenamiento JSON (legacy/sencillo)
 * y Base de Datos Relacional (MySQL/PostgreSQL vía PDO)
 * con una sola variable de configuración: USE_DATABASE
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
 * Repositorio basado en archivos JSON (implementación actual)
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
 * Soporta MySQL y PostgreSQL
 */
class DbRepository implements RepositoryInterface {
    private static $pdo = null;
    private static $dsn = '';
    private static $user = '';
    private static $pass = '';

    private static function getConnection() {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $driver = defined('DB_DRIVER') ? DB_DRIVER : 'mysql';
        $host = defined('DB_HOST') ? DB_HOST : 'localhost';
        $port = defined('DB_PORT') ? DB_PORT : ($driver === 'pgsql' ? 5432 : 3306);
        $dbname = defined('DB_NAME') ? DB_NAME : 'facultad_ucv';
        self::$user = defined('DB_USER') ? DB_USER : 'root';
        self::$pass = defined('DB_PASS') ? DB_PASS : '';

        if ($driver === 'pgsql') {
            self::$dsn = "pgsql:host={$host};port={$port};dbname={$dbname}";
        } else {
            self::$dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
        }

        $options = array(
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        );

        try {
            self::$pdo = new PDO(self::$dsn, self::$user, self::$pass, $options);
        } catch (PDOException $e) {
            error_log('Database connection error: ' . $e->getMessage());
            return null;
        }

        return self::$pdo;
    }

    private static function queryOne($sql, $params = array()) {
        $pdo = self::getConnection();
        if ($pdo === null) return null;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    private static function queryAll($sql, $params = array()) {
        $pdo = self::getConnection();
        if ($pdo === null) return array();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function read($key) {
        $row = self::queryOne(
            "SELECT valor FROM config_textos WHERE clave = :clave",
            array(':clave' => $key)
        );
        if ($row === false || $row === null) {
            return array();
        }
        $valor = $row['valor'];
        if (is_string($valor) && (substr($valor, 0, 1) === '[' || substr($valor, 0, 1) === '{')) {
            $decoded = json_decode($valor, true);
            if (is_array($decoded)) return $decoded;
        }
        return array($valor);
    }

    public function write($key, $data) {
        $valor = is_array($data) ? json_encode($data) : (string)$data;
        $pdo = self::getConnection();
        if ($pdo === null) return false;
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("
                INSERT INTO config_textos (clave, valor, actualizado_en)
                VALUES (:clave, :valor, NOW())
                ON DUPLICATE KEY UPDATE valor = :valor, actualizado_en = NOW()
            ");
            $stmt->execute(array(':clave' => $key, ':valor' => $valor));
            $pdo->commit();
            return true;
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log('DbRepository write error: ' . $e->getMessage());
            return false;
        }
    }

    public function append($key, $record) {
        $pdo = self::getConnection();
        if ($pdo === null) return false;
        try {
            $json = json_encode($record);
            $stmt = $pdo->prepare("
                INSERT INTO registros_app (clave, datos_json, creado_en)
                VALUES (:clave, :datos_json, NOW())
            ");
            $stmt->execute(array(':clave' => $key, ':datos_json' => $json));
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
            $stmt->execute(array(':clave' => $key, ':id' => $index));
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
            $json = json_encode($record);
            $stmt = $pdo->prepare("
                UPDATE registros_app SET datos_json = :datos_json WHERE clave = :clave AND id = :id
            ");
            $stmt->execute(array(':datos_json' => $json, ':clave' => $key, ':id' => $index));
            return true;
        } catch (PDOException $e) {
            error_log('DbRepository update error: ' . $e->getMessage());
            return false;
        }
    }
}

/**
 * Factory para obtener el repositorio activo según USE_DATABASE
 */
class RepositoryFactory {
    public static function getRepository() {
        if (defined('USE_DATABASE') && USE_DATABASE === true) {
            return new DbRepository();
        }
        return new JsonRepository();
    }
}

// Instancia global de repositorio
$repository = RepositoryFactory::getRepository();
?>
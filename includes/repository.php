<?php
/**
 * Capa de Abstracción de Datos - Repository Pattern
 * Facultad de Ingeniería UCV
 *
 * Soporta: JSON (legacy/local), Supabase (API REST, producción Vercel),
 *          MySQL/PostgreSQL (PDO, servidores Apache tradicionales)
 * Configuración vía variables de entorno / .env
 *
 * Contrato común para todas las implementaciones:
 *   read($key)            -> array (clave de config = asociativo; claves append = lista 0..n-1)
 *   write($key, $data)    -> bool  (upsert de clave de configuración)
 *   append($key, $record) -> bool  (agrega registro a una lista)
 *   update($key, $idx, $r)-> bool  (actualiza por POSICIÓN dentro de la lista)
 *   delete($key, $idx)    -> bool  (elimina por POSICIÓN dentro de la lista)
 *   deleteKey($key)       -> bool  (elimina por completo una clave de configuración)
 *   listConfigKeys()      -> array (claves de configuración disponibles)
 */

if (!defined('DATA_DIR')) {
    require_once dirname(__FILE__) . '/../config/config.php';
}

require_once dirname(__FILE__) . '/storage.php';
require_once dirname(__FILE__) . '/supabase.php';
require_once dirname(__FILE__) . '/modulos_map.php';

/**
 * Interfaz común para todos los repositorios
 */
interface RepositoryInterface {
    public function read($key);
    public function write($key, $data);
    public function append($key, $record);
    public function delete($key, $index);
    public function update($key, $index, $record);
    public function deleteKey($key);
    public function listConfigKeys();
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
    public function deleteKey($key) {
        $file = DATA_DIR . $key . '.json';
        return (!file_exists($file)) || @unlink($file);
    }
    public function listConfigKeys() {
        $out = array();
        $files = @glob(DATA_DIR . '*.json');
        if (is_array($files)) {
            foreach ($files as $f) {
                $out[] = array(
                    'clave' => basename($f, '.json'),
                    'actualizado_en' => date('c', (int)@filemtime($f)),
                );
            }
        }
        return $out;
    }
}

/**
 * Repositorio Supabase (API REST / PostgREST + Storage)
 * Diseñado para Vercel serverless: sin disco local, sin conexiones PDO persistentes.
 */
class SupabaseRepository implements RepositoryInterface {
    /** Cache por petición para evitar GET repetidos */
    private static $cache = array();

    /**
     * Tablas normalizadas gestionadas con CRUD real desde el panel admin.
     * El orden de las filas debe coincidir entre lectura, edición y borrado.
     */
    private static $tablasCrud = array(
        'eventos'        => array('tabla' => 'eventos',        'orden' => 'fecha_inicio.asc,id.asc'),
        'noticias'       => array('tabla' => 'noticias',       'orden' => 'orden.asc,id.asc'),
        'departamentos'  => array('tabla' => 'departamentos',  'orden' => 'orden.asc,id.asc'),
    );

    private static function invalidate($key) {
        unset(self::$cache[$key]);
    }

    /** @return array|null Filas de una tabla normalizada (o null si no corresponde) */
    private static function leerTablaCrud($key) {
        if (!isset(self::$tablasCrud[$key])) {
            return null;
        }
        $cfg = self::$tablasCrud[$key];
        $res = Supabase::rest('GET', $cfg['tabla'], null, array(), array(
            'select' => '*',
            'order'  => $cfg['orden'],
        ));
        if ($res['status'] !== 200 || !is_array($res['body'])) {
            return array();
        }
        return $res['body'];
    }

    /** @return int|null Id de la fila normalizada en la posición $index */
    private static function idTablaCrud($key, $index) {
        if (!isset(self::$tablasCrud[$key])) {
            return null;
        }
        $cfg = self::$tablasCrud[$key];
        $res = Supabase::rest('GET', $cfg['tabla'], null, array(), array(
            'select' => 'id',
            'order'  => $cfg['orden'],
        ));
        if ($res['status'] !== 200 || !is_array($res['body']) || !isset($res['body'][$index]['id'])) {
            return null;
        }
        return $res['body'][$index]['id'];
    }

    /** Normaliza valores vacíos para columnas date/int/boolean de tablas normalizadas */
    private static function limpiarFilaCrud($key, $record) {
        if (!is_array($record)) {
            return array();
        }
        $dateFields = ($key === 'eventos') ? array('fecha_inicio', 'fecha_fin')
            : (($key === 'noticias') ? array('fecha') : array());
        foreach ($dateFields as $f) {
            if (array_key_exists($f, $record) && trim((string)$record[$f]) === '') {
                $record[$f] = null;
            }
        }
        foreach (array('orden', 'destacada', 'activo') as $f) {
            if (array_key_exists($f, $record) && $record[$f] === '') {
                unset($record[$f]);
            }
        }
        if (isset($record['orden']) && $record['orden'] !== '') {
            $record['orden'] = (int)$record['orden'];
        }
        foreach (array('destacada', 'activo') as $f) {
            if (array_key_exists($f, $record)) {
                $record[$f] = (bool)$record[$f];
            }
        }
        // created_at / actualizado_en los gestiona Postgres
        unset($record['id'], $record['actualizado_en'], $record['creado_en']);
        return $record;
    }

    /**
     * Lee una lista de registros (registros_app) como arreglo posicional 0..n-1
     * @return array<int, array>
     */
    private function readRegistros($key) {
        $res = Supabase::rest('GET', 'registros_app', null, array(), array(
            'clave' => 'eq.' . $key,
            'select' => 'id,datos_json',
            'order' => 'id.asc',
        ));
        if ($res['status'] !== 200 || !is_array($res['body'])) {
            return array();
        }
        $lista = array();
        foreach ($res['body'] as $row) {
            $v = isset($row['datos_json']) ? $row['datos_json'] : null;
            $lista[] = is_array($v) ? $v : array($v);
        }
        return $lista;
    }

    public function read($key) {
        if (isset(self::$cache[$key])) {
            return self::$cache[$key];
        }

        // 0a) Tablas normalizadas con CRUD desde el panel admin (incluye inactivos)
        if (isset(self::$tablasCrud[$key])) {
            $filas = self::leerTablaCrud($key);
            self::$cache[$key] = $filas;
            return $filas;
        }

        // 0) Tablas normalizadas (vista única de módulos). Si la tabla tiene
        //    datos, manda sobre registros_app; si está vacía se usa el legacy.
        $mapeado = ModulosMap::lista($key);
        if (is_array($mapeado) && count($mapeado) > 0) {
            self::$cache[$key] = $mapeado;
            return $mapeado;
        }

        // 1) Clave de configuración (config_textos)
        $res = Supabase::rest('GET', 'config_textos', null, array(), array(
            'clave' => 'eq.' . $key,
            'select' => 'valor',
            'limit' => '1',
        ));
        if ($res['status'] === 200 && is_array($res['body']) && count($res['body']) > 0) {
            $valor = $res['body'][0]['valor'];
            $resultado = is_array($valor) ? $valor : array($valor);
            self::$cache[$key] = $resultado;
            return $resultado;
        }

        // 2) Lista de registros (registros_app): precios, horarios, eventos, contactos...
        $lista = $this->readRegistros($key);
        self::$cache[$key] = $lista;
        return $lista;
    }

    public function write($key, $data) {
        $res = Supabase::rest('POST', 'config_textos', array(
            array('clave' => $key, 'valor' => $data),
        ), array(
            'Prefer: resolution=merge-duplicates,return=minimal',
        ));
        self::invalidate($key);
        if (class_exists('ModulosMap')) { ModulosMap::invalidate(); }
        return ($res['status'] >= 200 && $res['status'] < 300);
    }

    public function append($key, $record) {
        if (isset(self::$tablasCrud[$key])) {
            $fila = self::limpiarFilaCrud($key, $record);
            $res = Supabase::rest('POST', self::$tablasCrud[$key]['tabla'], $fila, array(
                'Prefer: return=minimal',
            ));
            self::invalidate($key);
            if (class_exists('ModulosMap')) { ModulosMap::invalidate(); }
            return ($res['status'] >= 200 && $res['status'] < 300);
        }
        // Los formularios públicos pasan a la tabla normalizada de mensajes.
        if ($key === 'contactos' || $key === 'inscripciones') {
            $fila = array(
                'tipo' => ($key === 'inscripciones')
                    ? 'aspirante'
                    : (isset($record['tipo']) && $record['tipo'] !== '' ? $record['tipo'] : 'contacto-general'),
            );
            $campos = array(
                'numero_solicitud', 'fecha_hora', 'nombre', 'email', 'telefono', 'carrera',
                'asunto', 'mensaje', 'ip', 'tipo_documento', 'numero_documento',
                'programa_interes', 'modalidad_preferida', 'turno_preferido',
                'trimestre_ingreso', 'nivel_educativo_previo', 'institucion_procedencia',
                'perfil_aspirante', 'comentarios_consulta',
            );
            foreach ($campos as $campo) {
                if (isset($record[$campo]) && $record[$campo] !== '') {
                    $fila[$campo] = $record[$campo];
                }
            }
            if (isset($record['fecha']) && $record['fecha'] !== '' && !isset($fila['fecha_hora'])) {
                $fila['fecha_hora'] = $record['fecha'];
            }
            if (isset($record['mensaje']) && $record['mensaje'] !== '' && !isset($fila['comentarios_consulta'])) {
                $fila['comentarios_consulta'] = $record['mensaje'];
            }
            $res = Supabase::rest('POST', 'mensajes_contacto', $fila, array(
                'Prefer: return=minimal',
            ));
            self::invalidate($key);
            if (class_exists('ModulosMap')) { ModulosMap::invalidate(); }
            return ($res['status'] >= 200 && $res['status'] < 300);
        }

        $res = Supabase::rest('POST', 'registros_app', array(
            'clave' => $key,
            'datos_json' => $record,
        ), array(
            'Prefer: return=minimal',
        ));
        self::invalidate($key);
        if (class_exists('ModulosMap')) { ModulosMap::invalidate(); }
        return ($res['status'] >= 200 && $res['status'] < 300);
    }

    public function update($key, $index, $record) {
        if (isset(self::$tablasCrud[$key])) {
            $id = self::idTablaCrud($key, $index);
            if ($id === null) {
                return false;
            }
            $fila = self::limpiarFilaCrud($key, $record);
            $res = Supabase::rest('PATCH', self::$tablasCrud[$key]['tabla'], $fila, array(
                'Prefer: return=minimal',
            ), array('id' => 'eq.' . $id));
            self::invalidate($key);
            if (class_exists('ModulosMap')) { ModulosMap::invalidate(); }
            return ($res['status'] >= 200 && $res['status'] < 300);
        }
        $filas = $this->readRegistros($key);
        if (!isset($filas[$index])) {
            return false;
        }
        // Recuperar el id real de la fila en la posición indicada
        $res = Supabase::rest('GET', 'registros_app', null, array(), array(
            'clave' => 'eq.' . $key,
            'select' => 'id',
            'order' => 'id.asc',
        ));
        if ($res['status'] !== 200 || !isset($res['body'][$index]['id'])) {
            return false;
        }
        $id = $res['body'][$index]['id'];
        $upd = Supabase::rest('PATCH', 'registros_app', array('datos_json' => $record), array(
            'Prefer: return=minimal',
        ), array('id' => 'eq.' . $id));
        self::invalidate($key);
        if (class_exists('ModulosMap')) { ModulosMap::invalidate(); }
        return ($upd['status'] >= 200 && $upd['status'] < 300);
    }

    public function delete($key, $index) {
        if (isset(self::$tablasCrud[$key])) {
            $id = self::idTablaCrud($key, $index);
            if ($id === null) {
                return false;
            }
            $res = Supabase::rest('DELETE', self::$tablasCrud[$key]['tabla'], null, array(
                'Prefer: return=minimal',
            ), array('id' => 'eq.' . $id));
            self::invalidate($key);
            if (class_exists('ModulosMap')) { ModulosMap::invalidate(); }
            return ($res['status'] >= 200 && $res['status'] < 300);
        }
        $res = Supabase::rest('GET', 'registros_app', null, array(), array(
            'clave' => 'eq.' . $key,
            'select' => 'id',
            'order' => 'id.asc',
        ));
        if ($res['status'] !== 200 || !isset($res['body'][$index]['id'])) {
            return false;
        }
        $id = $res['body'][$index]['id'];
        $del = Supabase::rest('DELETE', 'registros_app', null, array(
            'Prefer: return=minimal',
        ), array('id' => 'eq.' . $id));
        self::invalidate($key);
        if (class_exists('ModulosMap')) { ModulosMap::invalidate(); }
        return ($del['status'] >= 200 && $del['status'] < 300);
    }

    public function deleteKey($key) {
        $del = Supabase::rest('DELETE', 'config_textos', null, array(
            'Prefer: return=minimal',
        ), array('clave' => 'eq.' . $key));
        self::invalidate($key);
        if (class_exists('ModulosMap')) { ModulosMap::invalidate(); }
        return ($del['status'] >= 200 && $del['status'] < 300);
    }

    public function listConfigKeys() {
        $res = Supabase::rest('GET', 'config_textos', null, array(), array(
            'select' => 'clave,actualizado_en',
            'order' => 'clave.asc',
        ));
        if ($res['status'] !== 200 || !is_array($res['body'])) {
            return array();
        }
        return $res['body'];
    }
}

/**
 * Repositorio basado en Base de Datos Relacional vía PDO
 * Soporta MySQL y PostgreSQL (Neon, Vercel Postgres, etc.)
 *
 * Tablas esperadas (ver database/schema.sql y database/supabase_schema.sql):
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

    /**
     * Lee una clave: primero config_textos (configuración), luego
     * registros_app (listas append: precios, horarios, eventos, contactos...).
     * Corrige la asimetría lectura/escritura que vaciaba los listados en modo BD.
     */
    public function read($key) {
        $row = self::queryOne(
            "SELECT valor FROM config_textos WHERE clave = :clave",
            [':clave' => $key]
        );
        if (is_array($row) && array_key_exists('valor', $row)) {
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

        $filas = self::queryAll(
            "SELECT datos_json FROM registros_app WHERE clave = :clave ORDER BY id ASC",
            [':clave' => $key]
        );
        $lista = [];
        foreach ($filas as $f) {
            $v = $f['datos_json'];
            if (is_string($v)) {
                $decoded = json_decode($v, true);
                $v = is_array($decoded) ? $decoded : [$v];
            }
            $lista[] = is_array($v) ? $v : [$v];
        }
        return $lista;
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

    /**
     * Obtiene el id real de la fila en la posición $index (lista ordenada por id)
     */
    private static function idByPosition($key, $index) {
        $filas = self::queryAll(
            "SELECT id FROM registros_app WHERE clave = :clave ORDER BY id ASC",
            [':clave' => $key]
        );
        if (!isset($filas[$index]['id'])) return null;
        return (int)$filas[$index]['id'];
    }

    public function delete($key, $index) {
        $id = self::idByPosition($key, $index);
        if ($id === null) return false;
        $pdo = self::getConnection();
        if ($pdo === null) return false;

        try {
            $stmt = $pdo->prepare("DELETE FROM registros_app WHERE clave = :clave AND id = :id");
            $stmt->execute([':clave' => $key, ':id' => $id]);
            return true;
        } catch (PDOException $e) {
            error_log('DbRepository delete error: ' . $e->getMessage());
            return false;
        }
    }

    public function update($key, $index, $record) {
        $id = self::idByPosition($key, $index);
        if ($id === null) return false;
        $pdo = self::getConnection();
        if ($pdo === null) return false;

        try {
            $json = json_encode($record, JSON_UNESCAPED_UNICODE);
            $stmt = $pdo->prepare("
                UPDATE registros_app SET datos_json = :datos_json::jsonb WHERE clave = :clave AND id = :id
            ");
            $stmt->execute([':datos_json' => $json, ':clave' => $key, ':id' => $id]);
            return true;
        } catch (PDOException $e) {
            error_log('DbRepository update error: ' . $e->getMessage());
            return false;
        }
    }

    public function deleteKey($key) {
        $pdo = self::getConnection();
        if ($pdo === null) return false;
        try {
            $stmt = $pdo->prepare("DELETE FROM config_textos WHERE clave = :clave");
            $stmt->execute([':clave' => $key]);
            return true;
        } catch (PDOException $e) {
            error_log('DbRepository deleteKey error: ' . $e->getMessage());
            return false;
        }
    }

    public function listConfigKeys() {
        return self::queryAll("SELECT clave, actualizado_en FROM config_textos ORDER BY clave");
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
 * Factory para obtener el repositorio activo.
 * Prioridad: Supabase (Vercel/producción) > BD relacional > JSON local.
 */
class RepositoryFactory {
    public static function getRepository() {
        // 1. Supabase vía API REST (producción serverless / Vercel)
        if (Supabase::configured()) {
            return new SupabaseRepository();
        }
        // 2. Base de datos relacional vía PDO (servidor Apache tradicional)
        if (defined('USE_DATABASE') && USE_DATABASE === true) {
            return new DbRepository();
        }
        // 3. Archivos JSON (desarrollo local)
        return new JsonRepository();
    }

    /**
     * true si los datos se guardan fuera del disco local
     * (Supabase o BD relacional) → sesiones/rate-limit deben usar el repositorio.
     */
    public static function isRemote() {
        if (Supabase::configured()) return true;
        return (defined('USE_DATABASE') && USE_DATABASE === true);
    }
}

// Instancia global de repositorio
$repository = RepositoryFactory::getRepository();

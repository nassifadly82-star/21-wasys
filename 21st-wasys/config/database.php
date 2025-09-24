<?php
/**
 * Database Configuration and Connection Class
 */

if (!defined("WASYS_ACCESS")) exit("Access denied");

class Database {
    private $host = DB_HOST;
    private $dbname = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    private $charset = DB_CHARSET;
    private $pdo = null;
    private static $instance = null;
    
    private function __construct() {
        $this->connect();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function connect() {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset={$this->charset}";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            
            $this->pdo = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            throw new Exception("Database connection failed");
        }
    }
    
    public function getConnection() {
        return $this->pdo;
    }
    
    public function select($query, $params = []) {
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Database select error: " . $e->getMessage());
            return false;
        }
    }
    
    public function insert($query, $params = []) {
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log("Database insert error: " . $e->getMessage());
            return false;
        }
    }
    
    public function update($query, $params = []) {
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("Database update error: " . $e->getMessage());
            return false;
        }
    }
    
    public function delete($query, $params = []) {
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("Database delete error: " . $e->getMessage());
            return false;
        }
    }
}
?>
<?php
/**
 * WaSys Database Management Class
 * 
 * كلاس إدارة قاعدة البيانات للنظام
 * يوفر طرق آمنة وفعالة للتعامل مع قاعدة البيانات
 * 
 * @package WaSys
 * @author WaSys Team
 * @version 1.0
 */

class Database {
    private $connection;
    private $host;
    private $username;
    private $password;
    private $database;
    private $charset;
    private $lastError;
    private $transactionActive = false;
    private static $instance = null;
    
    /**
     * Constructor - إعداد إعدادات قاعدة البيانات
     */
    public function __construct($host = null, $username = null, $password = null, $database = null, $charset = 'utf8mb4') {
        // استخدام الإعدادات من config.php إذا لم يتم توفير معاملات
        $this->host = $host ?: DB_HOST;
        $this->username = $username ?: DB_USER;
        $this->password = $password ?: DB_PASS;
        $this->database = $database ?: DB_NAME;
        $this->charset = $charset;
        
        $this->connect();
    }
    
    /**
     * Singleton Pattern - الحصول على نسخة واحدة من الكلاس
     */
    public static function getInstance($host = null, $username = null, $password = null, $database = null) {
        if (self::$instance === null) {
            self::$instance = new self($host, $username, $password, $database);
        }
        return self::$instance;
    }
    
    /**
     * الاتصال بقاعدة البيانات
     */
    private function connect() {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->database};charset={$this->charset}";
            
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->charset}",
                PDO::ATTR_PERSISTENT => false,
                PDO::ATTR_TIMEOUT => 30
            ];
            
            $this->connection = new PDO($dsn, $this->username, $this->password, $options);
            
            // تحديد المنطقة الزمنية
            $this->connection->exec("SET time_zone = '+00:00'");
            
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            $this->logError('Database connection failed: ' . $e->getMessage());
            throw new Exception('Database connection failed: ' . $e->getMessage());
        }
    }
    
    /**
     * التحقق من صحة الاتصال
     */
    public function isConnected() {
        try {
            if ($this->connection === null) {
                return false;
            }
            
            $stmt = $this->connection->query('SELECT 1');
            return $stmt !== false;
            
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * إعادة الاتصال في حالة انقطاعه
     */
    public function reconnect() {
        $this->connection = null;
        $this->connect();
    }
    
    /**
     * تنفيذ استعلام SELECT مع معاملات آمنة
     */
    public function select($query, $params = [], $fetchMode = PDO::FETCH_ASSOC) {
        try {
            $stmt = $this->connection->prepare($query);
            
            // ربط المعاملات
            $this->bindParams($stmt, $params);
            
            $stmt->execute();
            
            // إرجاع النتائج حسب نوع الاستعلام
            if (stripos($query, 'LIMIT 1') !== false || stripos($query, 'COUNT(') !== false) {
                return $stmt->fetch($fetchMode);
            }
            
            return $stmt->fetchAll($fetchMode);
            
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            $this->logError('Select query failed: ' . $e->getMessage() . ' Query: ' . $query);
            return false;
        }
    }
    
    /**
     * تنفيذ استعلام INSERT
     */
    public function insert($table, $data) {
        try {
            $columns = implode(',', array_keys($data));
            $placeholders = ':' . implode(', :', array_keys($data));
            
            $query = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
            
            $stmt = $this->connection->prepare($query);
            
            foreach ($data as $key => $value) {
                $stmt->bindValue(":$key", $value, $this->getPDOType($value));
            }
            
            $result = $stmt->execute();
            
            if ($result) {
                return $this->connection->lastInsertId();
            }
            
            return false;
            
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            $this->logError('Insert query failed: ' . $e->getMessage() . ' Table: ' . $table);
            return false;
        }
    }
    
    /**
     * تنفيذ استعلام UPDATE
     */
    public function update($table, $data, $where, $whereParams = []) {
        try {
            $setParts = [];
            foreach (array_keys($data) as $key) {
                $setParts[] = "{$key} = :{$key}";
            }
            $setClause = implode(', ', $setParts);
            
            $query = "UPDATE {$table} SET {$setClause} WHERE {$where}";
            
            $stmt = $this->connection->prepare($query);
            
            // ربط بيانات التحديث
            foreach ($data as $key => $value) {
                $stmt->bindValue(":$key", $value, $this->getPDOType($value));
            }
            
            // ربط معاملات WHERE
            foreach ($whereParams as $key => $value) {
                $stmt->bindValue($key, $value, $this->getPDOType($value));
            }
            
            $result = $stmt->execute();
            return $result ? $stmt->rowCount() : false;
            
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            $this->logError('Update query failed: ' . $e->getMessage() . ' Table: ' . $table);
            return false;
        }
    }
    
    /**
     * تنفيذ استعلام DELETE
     */
    public function delete($table, $where, $whereParams = []) {
        try {
            $query = "DELETE FROM {$table} WHERE {$where}";
            
            $stmt = $this->connection->prepare($query);
            
            foreach ($whereParams as $key => $value) {
                $stmt->bindValue($key, $value, $this->getPDOType($value));
            }
            
            $result = $stmt->execute();
            return $result ? $stmt->rowCount() : false;
            
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            $this->logError('Delete query failed: ' . $e->getMessage() . ' Table: ' . $table);
            return false;
        }
    }
    
    /**
     * تنفيذ استعلام مخصص
     */
    public function execute($query, $params = []) {
        try {
            $stmt = $this->connection->prepare($query);
            
            $this->bindParams($stmt, $params);
            
            $result = $stmt->execute();
            
            // إرجاع عدد الصفوف المتأثرة للعمليات غير SELECT
            if (stripos($query, 'SELECT') === 0) {
                return $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
            
            return $result ? $stmt->rowCount() : false;
            
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            $this->logError('Execute query failed: ' . $e->getMessage() . ' Query: ' . $query);
            return false;
        }
    }
    
    /**
     * الحصول على صف واحد فقط
     */
    public function selectOne($query, $params = []) {
        try {
            // إضافة LIMIT 1 إذا لم تكن موجودة
            if (stripos($query, 'LIMIT') === false) {
                $query .= ' LIMIT 1';
            }
            
            $stmt = $this->connection->prepare($query);
            $this->bindParams($stmt, $params);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            $this->logError('SelectOne query failed: ' . $e->getMessage() . ' Query: ' . $query);
            return false;
        }
    }
    
    /**
     * الحصول على عدد الصفوف
     */
    public function count($table, $where = '1', $whereParams = []) {
        try {
            $query = "SELECT COUNT(*) as count FROM {$table} WHERE {$where}";
            
            $stmt = $this->connection->prepare($query);
            
            foreach ($whereParams as $key => $value) {
                $stmt->bindValue($key, $value, $this->getPDOType($value));
            }
            
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $result ? (int)$result['count'] : 0;
            
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            $this->logError('Count query failed: ' . $e->getMessage() . ' Table: ' . $table);
            return 0;
        }
    }
    
    /**
     * التحقق من وجود سجل
     */
    public function exists($table, $where, $whereParams = []) {
        return $this->count($table, $where, $whereParams) > 0;
    }
    
    /**
     * بدء Transaction
     */
    public function beginTransaction() {
        try {
            if (!$this->transactionActive) {
                $result = $this->connection->beginTransaction();
                $this->transactionActive = $result;
                return $result;
            }
            return true;
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            $this->logError('Begin transaction failed: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * تأكيد Transaction
     */
    public function commit() {
        try {
            if ($this->transactionActive) {
                $result = $this->connection->commit();
                $this->transactionActive = false;
                return $result;
            }
            return true;
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            $this->logError('Commit transaction failed: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * إلغاء Transaction
     */
    public function rollback() {
        try {
            if ($this->transactionActive) {
                $result = $this->connection->rollback();
                $this->transactionActive = false;
                return $result;
            }
            return true;
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            $this->logError('Rollback transaction failed: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * الحصول على آخر خطأ
     */
    public function getLastError() {
        return $this->lastError;
    }
    
    /**
     * مساعد: ربط المعاملات مع PDO Statement
     */
    private function bindParams($stmt, $params) {
        if (!is_array($params)) {
            return;
        }
        
        foreach ($params as $key => $value) {
            $paramKey = is_numeric($key) ? $key + 1 : $key;
            $stmt->bindValue($paramKey, $value, $this->getPDOType($value));
        }
    }
    
    /**
     * مساعد: تحديد نوع PDO المناسب للقيمة
     */
    private function getPDOType($value) {
        if (is_int($value)) {
            return PDO::PARAM_INT;
        } elseif (is_bool($value)) {
            return PDO::PARAM_BOOL;
        } elseif (is_null($value)) {
            return PDO::PARAM_NULL;
        } else {
            return PDO::PARAM_STR;
        }
    }
    
    /**
     * تسجيل الأخطاء
     */
    private function logError($message) {
        // تسجيل في ملف الأخطاء إذا كان متاحاً
        if (function_exists('logError')) {
            logError($message, 'database_error.log');
        } else {
            // تسجيل أساسي
            error_log("[" . date('Y-m-d H:i:s') . "] Database Error: $message");
        }
    }
    
    /**
     * تنظيف الاتصال عند الإغلاق
     */
    public function __destruct() {
        if ($this->transactionActive) {
            $this->rollback();
        }
        $this->connection = null;
    }
    
    /**
     * الحصول على معلومات قاعدة البيانات
     */
    public function getInfo() {
        try {
            $info = [
                'server_version' => $this->connection->getAttribute(PDO::ATTR_SERVER_VERSION),
                'client_version' => $this->connection->getAttribute(PDO::ATTR_CLIENT_VERSION),
                'driver_name' => $this->connection->getAttribute(PDO::ATTR_DRIVER_NAME),
                'server_info' => $this->connection->getAttribute(PDO::ATTR_SERVER_INFO),
                'connection_status' => $this->connection->getAttribute(PDO::ATTR_CONNECTION_STATUS),
                'database_name' => $this->database,
                'charset' => $this->charset
            ];
            
            return $info;
            
        } catch (PDOException $e) {
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * تنفيذ عدة استعلامات في transaction واحد
     */
    public function transaction($callback) {
        try {
            $this->beginTransaction();
            
            $result = $callback($this);
            
            if ($result === false) {
                $this->rollback();
                return false;
            }
            
            $this->commit();
            return $result;
            
        } catch (Exception $e) {
            $this->rollback();
            $this->lastError = $e->getMessage();
            $this->logError('Transaction failed: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * تنظيف وتحسين الجداول
     */
    public function optimize($table = null) {
        try {
            if ($table) {
                return $this->connection->exec("OPTIMIZE TABLE {$table}");
            } else {
                // تحسين جميع الجداول
                $tables = $this->select("SHOW TABLES");
                $optimized = 0;
                
                foreach ($tables as $table) {
                    $tableName = array_values($table)[0];
                    if ($this->connection->exec("OPTIMIZE TABLE {$tableName}")) {
                        $optimized++;
                    }
                }
                
                return $optimized;
            }
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            $this->logError('Optimize failed: ' . $e->getMessage());
            return false;
        }
    }
}
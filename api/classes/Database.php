<?php
/**
 * Database Connection Class
 * Author: Ryan Coleman <coleman.ryan@gmail.com>
 */

class Database {
    private $connection = null;
    private $host;
    private $dbname;
    private $username;
    private $password;
    private $charset;

    public function __construct() {
        $this->host = DB_HOST;
        $this->dbname = DB_NAME;
        $this->username = DB_USER;
        $this->password = DB_PASS;
        $this->charset = DB_CHARSET;
    }

    /**
     * Get database connection
     * @return PDO
     * @throws Exception
     */
    public function getConnection() {
        if ($this->connection === null) {
            try {
                $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset={$this->charset}";
                
                $options = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->charset} COLLATE {$this->charset}_unicode_ci"
                ];

                $this->connection = new PDO($dsn, $this->username, $this->password, $options);
                
                // Set timezone
                $this->connection->exec("SET time_zone = '+00:00'");
                
            } catch (PDOException $e) {
                throw new Exception("Database connection failed: " . $e->getMessage());
            }
        }

        return $this->connection;
    }

    /**
     * Check if database connection is active
     * @return bool
     */
    public function isConnected() {
        try {
            if ($this->connection === null) {
                return false;
            }
            
            $this->connection->query('SELECT 1');
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Close database connection
     */
    public function closeConnection() {
        $this->connection = null;
    }

    /**
     * Begin transaction
     */
    public function beginTransaction() {
        $this->getConnection()->beginTransaction();
    }

    /**
     * Commit transaction
     */
    public function commit() {
        $this->getConnection()->commit();
    }

    /**
     * Rollback transaction
     */
    public function rollback() {
        $this->getConnection()->rollback();
    }

    /**
     * Execute a prepared statement with parameters
     * @param string $sql
     * @param array $params
     * @return PDOStatement
     * @throws Exception
     */
    public function execute($sql, $params = []) {
        try {
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            throw new Exception("Database query failed: " . $e->getMessage());
        }
    }

    /**
     * Fetch single record
     * @param string $sql
     * @param array $params
     * @return array|false
     */
    public function fetchOne($sql, $params = []) {
        $stmt = $this->execute($sql, $params);
        return $stmt->fetch();
    }

    /**
     * Fetch all records
     * @param string $sql
     * @param array $params
     * @return array
     */
    public function fetchAll($sql, $params = []) {
        $stmt = $this->execute($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Insert record and return last insert ID
     * @param string $sql
     * @param array $params
     * @return string
     */
    public function insert($sql, $params = []) {
        $this->execute($sql, $params);
        return $this->getConnection()->lastInsertId();
    }

    /**
     * Get table status for health checks
     * @return array
     */
    public function getTableStatus() {
        try {
            $sql = "SHOW TABLE STATUS";
            return $this->fetchAll($sql);
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get database size in MB
     * @return float
     */
    public function getDatabaseSize() {
        try {
            $sql = "SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS 'size_mb'
                    FROM information_schema.tables 
                    WHERE table_schema = ?";
            $result = $this->fetchOne($sql, [$this->dbname]);
            return (float) ($result['size_mb'] ?? 0);
        } catch (Exception $e) {
            return 0;
        }
    }

    /**
     * Health check for database
     * @return array
     */
    public function healthCheck() {
        return [
            'connected' => $this->isConnected(),
            'database' => $this->dbname,
            'size_mb' => $this->getDatabaseSize(),
            'tables' => count($this->getTableStatus()),
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }
}
?>

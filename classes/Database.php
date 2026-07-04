<?php
class Database
{
    private $host;
    private $db_name;
    private $username;
    private $password;

    public $pdo;  // Changed from $DB_CON to $pdo for consistency with modern PDO usage

    // Automatically determine if environment is production
    private $isProduction;

    public function __construct()
    {
        // Use configuration from config.php
        $this->host = DB_HOST;
        $this->db_name = DB_NAME;
        $this->username = DB_USER;
        $this->password = DB_PASS;

        // Detect environment
        $this->isProduction = defined('IS_PRODUCTION') ? IS_PRODUCTION : false;

        // Create connection
        $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset=" . DB_CHARSET;

        $options = [
            PDO::ATTR_ERRMODE            => $this->isProduction ? PDO::ERRMODE_SILENT : PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // Real prepared statements
        ];

        try {
            $this->pdo = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $e) {
            // Never echo raw connection details to the client in any environment —
            // log server-side only and always return a generic message.
            error_log("Failed to connect to MySQL: " . $e->getMessage());
            die('Database connection error. Please try again later.');
        }
    }



    /**
     * Optimized prepared statement execution for SELECT queries.
     * Returns a PDOStatement (fetchable) or false on failure.
     */
    public function prepareSelect($query, $params = [])
    {
        return $this->executePrepared($query, $params, true);
    }

    /**
     * Optimized prepared statement execution for INSERT/UPDATE/DELETE.
     * Returns true on success, false on failure.
     */
    public function prepareExecute($query, $params = [])
    {
        $result = $this->executePrepared($query, $params, false);
        return $result !== false;
    }

    /**
     * Internal method to handle prepared statement execution.
     *
     * @param string $query
     * @param array  $params
     * @param bool   $returnStatement  If true, returns PDOStatement; else returns true on success
     * @return PDOStatement|true|false
     */
    private function executePrepared($query, $params = [], $returnStatement = false)
    {
        try {
            $stmt = $this->pdo->prepare($query);
            if (!$stmt) {
                // Never echo raw query text to the client in any environment —
                // log server-side only and return a generic failure signal.
                error_log('Prepare failed. | Query: ' . $query);
                return false;
            }

            $stmt->execute($params);

            if ($returnStatement) {
                return $stmt; // Caller can fetch rows
            }

            return true;
        } catch (PDOException $e) {
            error_log('Query error: ' . $e->getMessage() . ' | Query: ' . $query);
            return false;
        }
    }

    /**
     * Escape string safely using PDO (not needed with prepared statements, but kept for legacy).
     */
    public function escapeString($string)
    {
        return substr($this->pdo->quote($string), 1, -1); // Removes surrounding quotes
    }

    /**
     * Get last insert ID
     */
    public function getLastInsertId()
    {
        return $this->pdo->lastInsertId();
    }

    /**
     * Get the PDO connection instance
     */
    public function getConnection()
    {
        return $this->pdo;
    }

    /**
     * Get the last database error (useful in production when ERRMODE_SILENT)
     */
    public function getLastError()
    {
        $error = $this->pdo->errorInfo();
        return $error[2] ?? 'Unknown database error';
    }

    /**
     * Begin a transaction
     */
    public function beginTransaction()
    {
        return $this->pdo->beginTransaction();
    }

    /**
     * Commit a transaction
     */
    public function commit()
    {
        return $this->pdo->commit();
    }

    /**
     * Roll back a transaction
     */
    public function rollBack()
    {
        return $this->pdo->rollBack();
    }
}
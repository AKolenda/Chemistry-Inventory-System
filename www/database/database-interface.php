<?php


class DatabaseInterface {
    public $dbconnection;

    public function __construct($config) {


        $host = $config['host'] ?? '127.0.0.1';
        $port = $config['port'] ?? '3306';
        $dbname = $config['dbname'];
        $charset = $config['charset'] ?? 'utf8mb4';
        $username = $config['username'];
        $password = $config['password'];

        $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=$charset";
        $mode = [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]; // might add code to dynamically change. Might not

        try {
            $this->dbconnection = new PDO($dsn, $username, $password, $mode);
        } catch (PDOException $e) {
            exit($e->getMessage());
        }
    }

    public function __destruct() {
        $this->dbconnection = null;
    }

    // to disconnect
    public function disconnect() {
        $this->dbconnection = null;
    }


    public function run($sql, $params = []) {
        $statement = $this->dbconnection->prepare($sql);

        $statement->execute($params);

        return $statement;
    }


    public function get_last_insert_id() {
        return $this->dbconnection->lastInsertId();
    }
}

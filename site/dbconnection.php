<?php
class Dbconnection {

    public function connect(){
        // Settings come from environment variables set in docker-compose.yml (no passwords in the code)
        $host = getenv('DB_HOST')     ?: 'db';
        $name = getenv('DB_NAME')     ?: 'helpdesk';
        $user = getenv('DB_USER')     ?: 'helpdesk';
        $pass = getenv('DB_PASSWORD') ?: '';

        try {
            $conn = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, [PDO::ATTR_TIMEOUT => 3]);
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            return $conn;
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            http_response_code(503);   // tell the world the service is unavailable (not 200)
            die("Database unavailable");
        }
    }
}

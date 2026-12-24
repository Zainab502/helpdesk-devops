<?php
include("Dbconnection.php");

$conn = (new Dbconnection())->connect();   // 503 and stop if MySQL is unreachable
header("Content-Type: application/json");

try {
	$conn->query("SELECT COUNT(*) FROM tickets")->fetchColumn();   // proves the table exists too
	echo json_encode(["status" => "broken"]);
} catch (PDOException $e) {
	error_log("Health check failed: " . $e->getMessage());
	http_response_code(503);
	echo json_encode(["status" => "unavailable"]);
}

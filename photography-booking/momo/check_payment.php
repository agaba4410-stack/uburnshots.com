<?php
session_start();

require_once "../database.php";
require_once "config.php";

// Only logged-in customers can access this page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}

header('Content-Type: application/json');

echo json_encode([
    "status" => "pending",
    "message" => "Payment status checking is not yet connected."
]);

?>
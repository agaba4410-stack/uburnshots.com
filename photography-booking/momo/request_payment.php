<?php
session_start();

require_once "../database.php";
require_once "config.php";

// Ensure the customer is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}

$message = "MTN MoMo sandbox integration is being prepared.";
?>
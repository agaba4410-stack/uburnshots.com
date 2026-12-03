<?php

require_once "config.php";

// MTN payment callback endpoint (sandbox preparation)

header('Content-Type: application/json');

http_response_code(200);

echo json_encode([
    "status" => "received",
    "message" => "Callback endpoint is ready for integration."
]);

?>
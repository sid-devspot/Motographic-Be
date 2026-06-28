<?php

require_once '../config/cors.php';
require_once '../config/database.php';

$result = $conn->query("
SELECT
    id,
    title
FROM products
WHERE status='Published'
ORDER BY title ASC
");

$products = [];

while ($row = $result->fetch_assoc()) {

    $products[] = $row;

}

echo json_encode([
    "status" => true,
    "data" => $products
]);
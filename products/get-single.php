<?php

require_once '../config/cors.php';
require_once '../config/database.php';

// ==========================
// Get Product ID
// ==========================

$id = intval($_GET["id"] ?? 0);

if ($id == 0) {

    echo json_encode([
        "status" => false,
        "message" => "Invalid product."
    ]);

    exit;
}

// ==========================
// Fetch Product
// ==========================

$stmt = $conn->prepare("
SELECT *
FROM products
WHERE id=?
");

$stmt->bind_param("i", $id);

$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {

    echo json_encode([
        "status" => false,
        "message" => "Product not found."
    ]);

    exit;
}

// ==========================
// Response
// ==========================

echo json_encode([
    "status" => true,
    "data" => $result->fetch_assoc()
]);

$stmt->close();
$conn->close();
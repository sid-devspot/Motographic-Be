<?php

require_once '../config/auth.php';
require_once '../config/cors.php';
require_once '../config/database.php';

$user = verifyToken();

$data = json_decode(file_get_contents("php://input"), true);

$id = intval($data["id"] ?? 0);

// ========================================
// Validation
// ========================================

if ($id == 0) {

    echo json_encode([
        "status" => false,
        "message" => "Invalid product."
    ]);

    exit;
}

// ========================================
// Get Existing Image
// ========================================

$get = $conn->prepare("
SELECT image
FROM products
WHERE id=?
");

$get->bind_param("i", $id);
$get->execute();

$result = $get->get_result();

if ($result->num_rows == 0) {

    echo json_encode([
        "status" => false,
        "message" => "Product not found."
    ]);

    exit;
}

$product = $result->fetch_assoc();

$image = $product["image"];

// ========================================
// Delete Uploaded Image
// ========================================

if (
    $image != "" &&
    strpos($image, "uploads/products/") === 0 &&
    file_exists("../" . $image)
) {

    unlink("../" . $image);

}

// ========================================
// Delete Product
// ========================================

$stmt = $conn->prepare("
DELETE FROM products
WHERE id=?
");

$stmt->bind_param("i", $id);

if ($stmt->execute()) {

    echo json_encode([
        "status" => true,
        "message" => "Product deleted successfully."
    ]);

} else {

    echo json_encode([
        "status" => false,
        "message" => "Delete failed."
    ]);

}
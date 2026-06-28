<?php

require_once '../config/auth.php';
require_once '../config/cors.php';
require_once '../config/database.php';

$user = verifyToken();

// ========================================
// Get ID
// ========================================

$data = json_decode(file_get_contents("php://input"), true);

$id = intval($data["id"] ?? 0);

if ($id == 0) {

    echo json_encode([
        "status" => false,
        "message" => "Invalid review id."
    ]);

    exit;
}

// ========================================
// Get Review
// ========================================

$get = $conn->prepare("
SELECT image
FROM reviews
WHERE id=?
");

$get->bind_param("i", $id);
$get->execute();

$result = $get->get_result();

if ($result->num_rows == 0) {

    echo json_encode([
        "status" => false,
        "message" => "Review not found."
    ]);

    exit;
}

$review = $result->fetch_assoc();

$image = $review["image"];

// ========================================
// Delete Uploaded Image
// ========================================

if (
    $image != "" &&
    strpos($image, "uploads/reviews/") === 0 &&
    file_exists("../" . $image)
) {

    unlink("../" . $image);

}

// ========================================
// Delete Record
// ========================================

$stmt = $conn->prepare("
DELETE FROM reviews
WHERE id=?
");

$stmt->bind_param("i", $id);

if ($stmt->execute()) {

    echo json_encode([
        "status" => true,
        "message" => "Review deleted successfully."
    ]);

} else {

    echo json_encode([
        "status" => false,
        "message" => "Delete failed.",
        "error" => $stmt->error
    ]);

}
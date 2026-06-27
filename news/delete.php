<?php

require_once '../config/auth.php';
require_once '../config/cors.php';
require_once '../config/database.php';

$user = verifyToken();

$data = json_decode(file_get_contents("php://input"), true);

$id = intval($data["id"] ?? 0);

if ($id == 0) {

    echo json_encode([
        "status" => false,
        "message" => "Invalid news ID."
    ]);

    exit;
}

// ===========================
// Get Existing Image
// ===========================

$get = $conn->prepare("SELECT image FROM news WHERE id=?");
$get->bind_param("i", $id);
$get->execute();

$result = $get->get_result();

if ($result->num_rows == 0) {

    echo json_encode([
        "status" => false,
        "message" => "News not found."
    ]);

    exit;
}

$news = $result->fetch_assoc();

$image = $news["image"];

// ===========================
// Delete Uploaded Image
// ===========================

if (
    !empty($image) &&
    strpos($image, "uploads/news/") === 0
) {

    $imagePath = __DIR__ . "/../" . $image;

    if (file_exists($imagePath)) {
        unlink($imagePath);
    }
}

// ===========================
// Delete Database Record
// ===========================

$stmt = $conn->prepare("DELETE FROM news WHERE id=?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {

    echo json_encode([
        "status" => true,
        "message" => "News deleted successfully."
    ]);

} else {

    echo json_encode([
        "status" => false,
        "message" => "Delete failed."
    ]);

}
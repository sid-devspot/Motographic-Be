<?php

require_once '../config/auth.php';
require_once '../config/cors.php';
require_once '../config/database.php';

header('Content-Type: application/json');

$user = verifyToken();

// ======================================================
// Get ID
// ======================================================

$data = json_decode(file_get_contents("php://input"), true);

$id = intval($data["id"] ?? 0);

if ($id == 0) {

    echo json_encode([
        "status" => false,
        "message" => "Invalid story id."
    ]);

    exit;
}

// ======================================================
// Get Existing Story
// ======================================================

$get = $conn->prepare("
SELECT image
FROM stories
WHERE id=?
");

if (!$get) {

    die(json_encode([
        "status" => false,
        "error" => $conn->error
    ]));

}

$get->bind_param("i", $id);

$get->execute();

$result = $get->get_result();

if ($result->num_rows == 0) {

    echo json_encode([
        "status" => false,
        "message" => "Story not found."
    ]);

    exit;
}

$story = $result->fetch_assoc();

// ======================================================
// Delete Uploaded Image
// ======================================================

$image = $story["image"];

if (
    $image != "" &&
    strpos($image, "uploads/stories/") === 0 &&
    file_exists("../" . $image)
) {

    unlink("../" . $image);

}

// ======================================================
// Delete Story
// ======================================================

$stmt = $conn->prepare("
DELETE FROM stories
WHERE id=?
");

if (!$stmt) {

    die(json_encode([
        "status" => false,
        "error" => $conn->error
    ]));

}

$stmt->bind_param("i", $id);

if ($stmt->execute()) {

    echo json_encode([
        "status" => true,
        "message" => "Story deleted successfully."
    ]);

} else {

    echo json_encode([
        "status" => false,
        "message" => "Unable to delete story.",
        "error" => $stmt->error
    ]);

}

// ======================================================
// Cleanup
// ======================================================

$stmt->close();
$get->close();
$conn->close();
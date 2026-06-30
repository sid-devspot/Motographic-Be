<?php

require_once '../config/cors.php';
require_once '../config/database.php';

header('Content-Type: application/json');

// ======================================================
// Validation
// ======================================================

$id = intval($_GET["id"] ?? 0);

if ($id == 0) {

    echo json_encode([
        "status" => false,
        "message" => "Invalid news id."
    ]);

    exit;
}

// ======================================================
// Get News
// ======================================================

$stmt = $conn->prepare("
SELECT
    id,
    title,
    slug,
    short_description,
    description,
    image,
    author,
    category,
    tags,
    created_at
FROM news
WHERE id = ?
AND status = 'Published'
LIMIT 1
");

if (!$stmt) {

    echo json_encode([
        "status" => false,
        "message" => "Prepare failed.",
        "error" => $conn->error
    ]);

    exit;
}

$stmt->bind_param("i", $id);

$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {

    echo json_encode([
        "status" => false,
        "message" => "News not found."
    ]);

    exit;
}

$news = $result->fetch_assoc();

// ======================================================
// Response
// ======================================================

echo json_encode([
    "status" => true,
    "data" => $news
]);

// ======================================================
// Cleanup
// ======================================================

$stmt->close();

$conn->close();
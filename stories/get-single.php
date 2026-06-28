<?php

require_once '../config/cors.php';
require_once '../config/database.php';

// ======================================================
// Get ID
// ======================================================

$id = intval($_GET["id"] ?? 0);

if ($id == 0) {

    echo json_encode([
        "status" => false,
        "message" => "Invalid story id."
    ]);

    exit;
}

// ======================================================
// Fetch Story
// ======================================================

$stmt = $conn->prepare("
SELECT

    s.*,

    p.title AS product_title,
    r.title AS review_title

FROM stories s

LEFT JOIN products p
    ON p.id = s.product_id

LEFT JOIN reviews r
    ON r.id = s.review_id

WHERE s.id = ?
");

if (!$stmt) {

    die(json_encode([
        "status" => false,
        "error" => $conn->error
    ]));

}

$stmt->bind_param("i", $id);

$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {

    echo json_encode([
        "status" => false,
        "message" => "Story not found."
    ]);

    exit;
}

$data = $result->fetch_assoc();

// ======================================================
// Reference Title
// ======================================================

switch ($data["story_type"]) {

    case "product":
        $data["reference_title"] = $data["product_title"];
        break;

    case "review":
        $data["reference_title"] = $data["review_title"];
        break;

    case "custom":
    default:
        $data["reference_title"] = $data["linked_title"];
        break;
}

unset($data["product_title"]);
unset($data["review_title"]);

// ======================================================
// Response
// ======================================================

echo json_encode([
    "status" => true,
    "data" => $data
]);

$stmt->close();
$conn->close();
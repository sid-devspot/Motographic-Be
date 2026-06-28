<?php

require_once '../config/cors.php';
require_once '../config/database.php';

// ========================================
// Get ID
// ========================================

$id = intval($_GET["id"] ?? 0);

if ($id <= 0) {

    echo json_encode([
        "status" => false,
        "message" => "Invalid review id."
    ]);

    exit;
}

// ========================================
// Fetch Review
// ========================================

$sql = "
SELECT

    r.*,

    CASE
        WHEN r.review_type = 'custom'
            THEN r.product_name
        ELSE
            p.title
    END AS product_name

FROM reviews r

LEFT JOIN products p
    ON p.id = r.product_id

WHERE r.id = ?
";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    echo json_encode([
        "status" => false,
        "message" => "Database prepare failed.",
        "error" => $conn->error
    ]);

    exit;
}

$stmt->bind_param("i", $id);

$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {

    echo json_encode([
        "status" => false,
        "message" => "Review not found."
    ]);

    exit;
}

$review = $result->fetch_assoc();

// ========================================
// Response
// ========================================

echo json_encode([
    "status" => true,
    "data" => $review
]);
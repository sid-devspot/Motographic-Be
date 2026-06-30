<?php

require_once '../config/cors.php';
require_once '../config/database.php';

header('Content-Type: application/json');

// ======================================================
// Pagination
// ======================================================

$page = max(1, intval($_GET['page'] ?? 1));

$limit = max(1, intval($_GET['limit'] ?? 12));

$offset = ($page - 1) * $limit;

// ======================================================
// Total Records
// ======================================================

$totalQuery = $conn->query("
SELECT COUNT(*) AS total
FROM news
WHERE status='Published'
");

$totalRecords = $totalQuery->fetch_assoc()['total'];

$totalPages = ceil($totalRecords / $limit);

// ======================================================
// Get News
// ======================================================

$stmt = $conn->prepare("
SELECT
    id,
    title,
    slug,
    image,
    short_description,
    author,
    category,
    tags,
    created_at
FROM news
WHERE status='Published'
ORDER BY created_at DESC
LIMIT ?, ?
");

$stmt->bind_param(
    "ii",
    $offset,
    $limit
);

$stmt->execute();

$result = $stmt->get_result();

$data = [];

while ($row = $result->fetch_assoc()) {

    $data[] = $row;

}

// ======================================================
// Response
// ======================================================

echo json_encode([

    "status" => true,

    "data" => $data,

    "pagination" => [

        "page" => $page,

        "limit" => $limit,

        "totalPages" => $totalPages,

        "totalRecords" => (int)$totalRecords

    ]

]);

$stmt->close();

$conn->close();
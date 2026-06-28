<?php

require_once '../config/cors.php';
require_once '../config/database.php';

// ========================================
// Pagination
// ========================================

$page = isset($_GET["page"]) ? intval($_GET["page"]) : 1;

if ($page < 1) {
    $page = 1;
}

$limit = isset($_GET["limit"]) ? intval($_GET["limit"]) : 10;

if ($limit < 1) {
    $limit = 10;
}

$offset = ($page - 1) * $limit;

// ========================================
// Search
// ========================================

$search = trim($_GET["search"] ?? "");

$where = "";

if ($search != "") {

    $where = "
    WHERE
        r.title LIKE ?
        OR r.brand LIKE ?
        OR r.category LIKE ?
        OR r.product_name LIKE ?
    ";

    $keyword = "%" . $search . "%";
}

// ========================================
// Total Records
// ========================================

if ($search != "") {

    $countSql = "
    SELECT COUNT(*) AS total
    FROM reviews r
    $where
    ";

    $countStmt = $conn->prepare($countSql);

    $countStmt->bind_param(
        "ssss",
        $keyword,
        $keyword,
        $keyword,
        $keyword
    );

} else {

    $countSql = "
    SELECT COUNT(*) AS total
    FROM reviews
    ";

    $countStmt = $conn->prepare($countSql);

}

$countStmt->execute();

$totalRecords = $countStmt
    ->get_result()
    ->fetch_assoc()["total"];

$totalPages = ceil($totalRecords / $limit);

// ========================================
// Get Reviews
// ========================================

if ($search != "") {

    $sql = "
    SELECT

        r.*,

        CASE
            WHEN r.review_type='custom'
                THEN r.product_name
            ELSE
                p.title
        END AS product_name

    FROM reviews r

    LEFT JOIN products p
        ON p.id = r.product_id

    $where

    ORDER BY r.created_at DESC

    LIMIT ?

    OFFSET ?
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "ssssii",
        $keyword,
        $keyword,
        $keyword,
        $keyword,
        $limit,
        $offset
    );

} else {

    $sql = "
    SELECT

        r.*,

        CASE
            WHEN r.review_type='custom'
                THEN r.product_name
            ELSE
                p.title
        END AS product_name

    FROM reviews r

    LEFT JOIN products p
        ON p.id = r.product_id

    ORDER BY r.created_at DESC

    LIMIT ?

    OFFSET ?
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "ii",
        $limit,
        $offset
    );

}

$stmt->execute();

$result = $stmt->get_result();

$reviews = [];

while ($row = $result->fetch_assoc()) {

    $reviews[] = $row;

}

// ========================================
// Response
// ========================================

echo json_encode([
    "status" => true,
    "data" => $reviews,
    "pagination" => [
        "page" => (int)$page,
        "limit" => (int)$limit,
        "totalRecords" => (int)$totalRecords,
        "totalPages" => (int)$totalPages
    ]
]);
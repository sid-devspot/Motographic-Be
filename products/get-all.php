<?php

require_once '../config/cors.php';
require_once '../config/database.php';

// ==========================
// Pagination
// ==========================

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;

if ($page < 1) {
    $page = 1;
}

$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;

if ($limit < 1) {
    $limit = 10;
}

$offset = ($page - 1) * $limit;

// ==========================
// Search
// ==========================

$search = trim($_GET['search'] ?? '');

$where = '';

if ($search != '') {

    $where = "
        WHERE
            title LIKE ?
            OR brand LIKE ?
            OR category LIKE ?
            OR sku LIKE ?
    ";

    $keyword = '%' . $search . '%';
}

// ==========================
// Total Records
// ==========================

if ($search != '') {

    $countSql = "
        SELECT COUNT(*) AS total
        FROM products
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
        FROM products
    ";

    $countStmt = $conn->prepare($countSql);

}

$countStmt->execute();

$countResult = $countStmt->get_result();

$totalRecords = $countResult->fetch_assoc()['total'];

$totalPages = ceil($totalRecords / $limit);

// ==========================
// Fetch Products
// ==========================

if ($search != '') {

    $sql = "
        SELECT *
        FROM products
        $where
        ORDER BY created_at DESC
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
        SELECT *
        FROM products
        ORDER BY created_at DESC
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

$products = [];

while ($row = $result->fetch_assoc()) {

    $products[] = $row;

}

// ==========================
// Response
// ==========================

echo json_encode([
    "status" => true,
    "data" => $products,
    "pagination" => [
        "page" => $page,
        "limit" => $limit,
        "totalRecords" => (int)$totalRecords,
        "totalPages" => (int)$totalPages
    ]
]);
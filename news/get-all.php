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
            OR category LIKE ?
            OR author LIKE ?
    ";

    $keyword = '%' . $search . '%';
}

// ==========================
// Total Records
// ==========================

if ($search != '') {

    $countSql = "
        SELECT COUNT(*) AS total
        FROM news
        $where
    ";

    $countStmt = $conn->prepare($countSql);

    $countStmt->bind_param(
        "sss",
        $keyword,
        $keyword,
        $keyword
    );

} else {

    $countSql = "
        SELECT COUNT(*) AS total
        FROM news
    ";

    $countStmt = $conn->prepare($countSql);

}

$countStmt->execute();

$countResult = $countStmt->get_result();

$totalRecords = $countResult->fetch_assoc()['total'];

$totalPages = ceil($totalRecords / $limit);

// ==========================
// Fetch Records
// ==========================

if ($search != '') {

    $sql = "
        SELECT *
        FROM news
        $where
        ORDER BY created_at DESC
        LIMIT ?
        OFFSET ?
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "sssii",
        $keyword,
        $keyword,
        $keyword,
        $limit,
        $offset
    );

} else {

    $sql = "
        SELECT *
        FROM news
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

$news = [];

while ($row = $result->fetch_assoc()) {

    $news[] = $row;

}

// ==========================
// Response
// ==========================

echo json_encode([
    "status" => true,
    "data" => $news,
    "pagination" => [
        "page" => $page,
        "limit" => $limit,
        "totalRecords" => (int)$totalRecords,
        "totalPages" => (int)$totalPages
    ]
]);
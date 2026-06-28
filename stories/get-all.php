<?php

require_once '../config/cors.php';
require_once '../config/database.php';

// ======================================================
// Pagination
// ======================================================

$page = isset($_GET["page"]) ? intval($_GET["page"]) : 1;

if ($page < 1) {
    $page = 1;
}

$limit = isset($_GET["limit"]) ? intval($_GET["limit"]) : 10;

if ($limit < 1) {
    $limit = 10;
}

$offset = ($page - 1) * $limit;

// ======================================================
// Search
// ======================================================

$search = trim($_GET["search"] ?? "");

$where = "";

if ($search != "") {

    $where = "
    WHERE
        s.title LIKE ?
        OR s.slug LIKE ?
        OR s.story_type LIKE ?
        OR s.linked_title LIKE ?
    ";

    $keyword = "%" . $search . "%";
}

// ======================================================
// Total Records
// ======================================================

if ($search != "") {

    $countSql = "
    SELECT COUNT(*) AS total
    FROM stories s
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
    FROM stories
    ";

    $countStmt = $conn->prepare($countSql);

}

$countStmt->execute();

$totalRecords = $countStmt
    ->get_result()
    ->fetch_assoc()["total"];

$totalPages = ceil($totalRecords / $limit);

// ======================================================
// Fetch Stories
// ======================================================

if ($search != "") {

    $sql = "
    SELECT

        s.*,

        p.title AS product_title,
        r.title AS review_title

    FROM stories s

    LEFT JOIN products p
        ON p.id = s.product_id

    LEFT JOIN reviews r
        ON r.id = s.review_id

    $where

    ORDER BY s.created_at DESC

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

        s.*,

        p.title AS product_title,
        r.title AS review_title

    FROM stories s

    LEFT JOIN products p
        ON p.id = s.product_id

    LEFT JOIN reviews r
        ON r.id = s.review_id

    ORDER BY s.created_at DESC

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

$stories = [];

// ======================================================
// Build Response
// ======================================================

while ($row = $result->fetch_assoc()) {

    switch ($row["story_type"]) {

        case "product":
            $row["reference_title"] = $row["product_title"];
            break;

        case "review":
            $row["reference_title"] = $row["review_title"];
            break;

        case "custom":
        default:
            $row["reference_title"] = $row["linked_title"];
            break;
    }

    unset($row["product_title"]);
    unset($row["review_title"]);

    $stories[] = $row;
}

// ======================================================
// Response
// ======================================================

echo json_encode([
    "status" => true,
    "data" => $stories,
    "pagination" => [
        "page" => $page,
        "limit" => $limit,
        "totalRecords" => (int)$totalRecords,
        "totalPages" => (int)$totalPages
    ]
]);

// ======================================================
// Cleanup
// ======================================================

$stmt->close();
$countStmt->close();
$conn->close();
<?php

require_once '../config/auth.php';
require_once '../config/cors.php';
require_once '../config/database.php';

header('Content-Type: application/json');

$user = verifyToken();

// ======================================================
// Statistics
// ======================================================

$stats = [];

// Products

$result = $conn->query("
SELECT COUNT(*) AS total
FROM products
");

$stats["products"] = (int)$result->fetch_assoc()["total"];
// Reviews

$result = $conn->query("
SELECT COUNT(*) AS total
FROM reviews
");

$stats["reviews"] = (int)$result->fetch_assoc()["total"];

// News

$result = $conn->query("
SELECT COUNT(*) AS total
FROM news
");

$stats["news"] = (int)$result->fetch_assoc()["total"];

// Stories

$result = $conn->query("
SELECT COUNT(*) AS total
FROM stories
");

$stats["stories"] = (int)$result->fetch_assoc()["total"];

// ======================================================
// Latest Products
// ======================================================

$latestProducts = [];

$result = $conn->query("
SELECT
    id,
    title,
    image,
    brand,
    category,
    status,
    created_at
FROM products
ORDER BY created_at DESC
LIMIT 5
");

while ($row = $result->fetch_assoc()) {

    $latestProducts[] = $row;

}

// ======================================================
// Latest Reviews
// ======================================================

$latestReviews = [];

$result = $conn->query("
SELECT
    id,
    title,
    image,
    review_type,
    overall_rating,
    status,
    created_at
FROM reviews
ORDER BY created_at DESC
LIMIT 5
");

while ($row = $result->fetch_assoc()) {

    $latestReviews[] = $row;

}

// ======================================================
// Latest News
// ======================================================

$latestNews = [];

$result = $conn->query("
SELECT
    id,
    title,
    image,
    category,
    author,
    status,
    created_at
FROM news
ORDER BY created_at DESC
LIMIT 5
");

while ($row = $result->fetch_assoc()) {

    $latestNews[] = $row;

}

// ======================================================
// Latest Stories
// ======================================================

$latestStories = [];

$result = $conn->query("
SELECT

    s.id,
    s.title,
    s.image,
    s.story_type,
    s.featured,
    s.status,
    s.created_at,

    p.title AS product_title,
    r.title AS review_title

FROM stories s

LEFT JOIN products p
    ON p.id = s.product_id

LEFT JOIN reviews r
    ON r.id = s.review_id

ORDER BY s.created_at DESC

LIMIT 5
");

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

    $latestStories[] = $row;
}

// ======================================================
// Response
// ======================================================

echo json_encode([

    "status" => true,

    "stats" => $stats,

    "latestProducts" => $latestProducts,

    "latestReviews" => $latestReviews,

    "latestNews" => $latestNews,

    "latestStories" => $latestStories

]);

// ======================================================
// Cleanup
// ======================================================

$conn->close();
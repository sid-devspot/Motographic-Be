<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/auth.php';
require_once '../config/cors.php';
require_once '../config/database.php';

header('Content-Type: application/json');

$user = verifyToken();

// ========================================
// Form Data
// ========================================

$title = trim($_POST["title"] ?? "");
$slug = trim($_POST["slug"] ?? "");

$review_type = trim($_POST["review_type"] ?? "product");

$product_id = intval($_POST["product_id"] ?? 0);
$product_name = trim($_POST["product_name"] ?? "");

$brand = trim($_POST["brand"] ?? "");
$category = trim($_POST["category"] ?? "");

$short_description = trim($_POST["short_description"] ?? "");
$description = trim($_POST["description"] ?? "");

$overall_rating = floatval($_POST["overall_rating"] ?? 5);

$performance_rating = floatval($_POST["performance_rating"] ?? 5);
$quality_rating = floatval($_POST["quality_rating"] ?? 5);
$durability_rating = floatval($_POST["durability_rating"] ?? 5);
$value_rating = floatval($_POST["value_rating"] ?? 5);
$design_rating = floatval($_POST["design_rating"] ?? 5);

$pros = trim($_POST["pros"] ?? "");
$cons = trim($_POST["cons"] ?? "");
$verdict = trim($_POST["verdict"] ?? "");

$meta_title = trim($_POST["meta_title"] ?? "");
$meta_description = trim($_POST["meta_description"] ?? "");
$meta_keywords = trim($_POST["meta_keywords"] ?? "");

$status = trim($_POST["status"] ?? "Published");

// ========================================
// Validation
// ========================================

if (
    empty($title) ||
    empty($brand) ||
    empty($category)
) {

    echo json_encode([
        "status" => false,
        "message" => "Please fill all required fields."
    ]);
    exit;
}

if ($review_type === "product" && $product_id == 0) {

    echo json_encode([
        "status" => false,
        "message" => "Please select a product."
    ]);
    exit;
}

if ($review_type === "custom" && empty($product_name)) {

    echo json_encode([
        "status" => false,
        "message" => "Please enter a product name."
    ]);
    exit;
}

// ========================================
// Slug Validation
// ========================================

$check = $conn->prepare("
SELECT id
FROM reviews
WHERE slug=?
");

if (!$check) {

    die(json_encode([
        "status" => false,
        "error" => $conn->error
    ]));

}

$check->bind_param("s", $slug);
$check->execute();

if ($check->get_result()->num_rows > 0) {

    echo json_encode([
        "status" => false,
        "message" => "Slug already exists."
    ]);

    exit;
}

// ========================================
// Image Upload
// ========================================

$image = "";

if (
    isset($_FILES["image"]) &&
    $_FILES["image"]["error"] === UPLOAD_ERR_OK
) {

    $uploadDir = __DIR__ . "/../uploads/reviews/";

    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $extension = strtolower(
        pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION)
    );

    $allowed = ["jpg", "jpeg", "png", "webp"];

    if (!in_array($extension, $allowed)) {

        echo json_encode([
            "status" => false,
            "message" => "Invalid image format."
        ]);
        exit;
    }

    $filename = uniqid("review_") . "." . $extension;

    if (!move_uploaded_file(
        $_FILES["image"]["tmp_name"],
        $uploadDir . $filename
    )) {

        echo json_encode([
            "status" => false,
            "message" => "Failed to upload image."
        ]);
        exit;
    }

    $image = "uploads/reviews/" . $filename;

} else {

    $image = trim($_POST["image_url"] ?? "");

}

if ($image === "") {

    echo json_encode([
        "status" => false,
        "message" => "Please upload an image."
    ]);

    exit;
}

// ========================================
// Cleanup
// ========================================

if ($review_type === "product") {

    $product_name = "";

}

if ($review_type === "custom") {
    $product_id = null;
}

// ========================================
// Insert
// ========================================

$stmt = $conn->prepare("
INSERT INTO reviews
(
title,
slug,
review_type,
product_id,
product_name,
brand,
category,
short_description,
description,
image,
overall_rating,
performance_rating,
quality_rating,
durability_rating,
value_rating,
design_rating,
pros,
cons,
verdict,
meta_title,
meta_description,
meta_keywords,
status
)
VALUES
(
?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?
)
");

if (!$stmt) {

    die(json_encode([
        "status" => false,
        "message" => "Prepare failed.",
        "error" => $conn->error
    ]));

}

// ======================================================
// 23 Parameters
//
// title               s
// slug                s
// review_type         s
// product_id          i
// product_name        s
// brand               s
// category            s
// short_description   s
// description         s
// image               s
// overall_rating      d
// performance_rating  d
// quality_rating      d
// durability_rating   d
// value_rating        d
// design_rating       d
// pros                s
// cons                s
// verdict             s
// meta_title          s
// meta_description    s
// meta_keywords       s
// status              s
// ======================================================

$stmt->bind_param(

    "sssissssssddddddsssssss",

    $title,
    $slug,
    $review_type,
    $product_id,
    $product_name,
    $brand,
    $category,
    $short_description,
    $description,
    $image,

    $overall_rating,
    $performance_rating,
    $quality_rating,
    $durability_rating,
    $value_rating,
    $design_rating,

    $pros,
    $cons,
    $verdict,
    $meta_title,
    $meta_description,
    $meta_keywords,
    $status

);

if (!$stmt->execute()) {

    echo json_encode([
        "status" => false,
        "message" => "Database insert failed.",
        "error" => $stmt->error
    ]);

} else {

    echo json_encode([
        "status" => true,
        "message" => "Review created successfully."
    ]);

}

$stmt->close();
$check->close();
$conn->close();
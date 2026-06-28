<?php

require_once '../config/auth.php';
require_once '../config/cors.php';
require_once '../config/database.php';

// Temporary Debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$user = verifyToken();

// ========================================
// Form Data
// ========================================

$title = trim($_POST["title"] ?? "");
$slug = trim($_POST["slug"] ?? "");
$sku = trim($_POST["sku"] ?? "");

$brand = trim($_POST["brand"] ?? "");
$category = trim($_POST["category"] ?? "");

$short_description = trim($_POST["short_description"] ?? "");
$description = trim($_POST["description"] ?? "");

$selling_price = floatval($_POST["selling_price"] ?? 0);
$original_price = floatval($_POST["original_price"] ?? 0);

$weight = trim($_POST["weight"] ?? "");
$country = trim($_POST["country"] ?? "");

$features = trim($_POST["features"] ?? "");

$amazon_url = trim($_POST["amazon_url"] ?? "");
$flipkart_url = trim($_POST["flipkart_url"] ?? "");
$official_url = trim($_POST["official_url"] ?? "");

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

// ========================================
// Slug Validation
// ========================================

$check = $conn->prepare("SELECT id FROM products WHERE slug=?");

if (!$check) {
    die(json_encode([
        "status" => false,
        "message" => $conn->error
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
    $_FILES["image"]["error"] == UPLOAD_ERR_OK
) {

    $uploadDir = __DIR__ . "/../uploads/products/";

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

    $filename = uniqid("product_") . "." . $extension;

    if (
        !move_uploaded_file(
            $_FILES["image"]["tmp_name"],
            $uploadDir . $filename
        )
    ) {

        echo json_encode([
            "status" => false,
            "message" => "Image upload failed."
        ]);

        exit;
    }

    $image = "uploads/products/" . $filename;

} else {

    $image = trim($_POST["image_url"] ?? "");
}

if ($image == "") {

    echo json_encode([
        "status" => false,
        "message" => "Please upload an image."
    ]);

    exit;
}

// ========================================
// Insert
// ========================================

$sql = "
INSERT INTO products
(
title,
slug,
sku,
brand,
category,
short_description,
description,
image,
selling_price,
original_price,
weight,
country,
features,
amazon_url,
flipkart_url,
official_url,
meta_title,
meta_description,
meta_keywords,
status
)
VALUES
(
?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?
)
";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    echo json_encode([
        "status" => false,
        "message" => "Prepare failed.",
        "error" => $conn->error
    ]);

    exit;
}

$stmt->bind_param(
    "ssssssssddssssssssss",

    $title,
    $slug,
    $sku,
    $brand,
    $category,
    $short_description,
    $description,
    $image,
    $selling_price,
    $original_price,
    $weight,
    $country,
    $features,
    $amazon_url,
    $flipkart_url,
    $official_url,
    $meta_title,
    $meta_description,
    $meta_keywords,
    $status
);

if ($stmt->execute()) {

    echo json_encode([
        "status" => true,
        "message" => "Product created successfully."
    ]);

} else {

    echo json_encode([
        "status" => false,
        "message" => "Database insert failed.",
        "mysql_error" => $stmt->error,
        "errno" => $stmt->errno
    ]);
}
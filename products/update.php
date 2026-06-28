<?php

require_once '../config/auth.php';
require_once '../config/cors.php';
require_once '../config/database.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

$user = verifyToken();

// ========================================
// Form Data
// ========================================

$id = intval($_POST["id"] ?? 0);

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
    $id <= 0 ||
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
// Check Product
// ========================================

$get = $conn->prepare("SELECT image FROM products WHERE id=?");

$get->bind_param("i", $id);

$get->execute();

$result = $get->get_result();

if ($result->num_rows == 0) {

    echo json_encode([
        "status" => false,
        "message" => "Product not found."
    ]);

    exit;
}

$product = $result->fetch_assoc();

$image = $product["image"];

// ========================================
// Check Duplicate Slug
// ========================================

$check = $conn->prepare("
SELECT id
FROM products
WHERE slug=?
AND id<>?
");

$check->bind_param(
    "si",
    $slug,
    $id
);

$check->execute();

if ($check->get_result()->num_rows > 0) {

    echo json_encode([
        "status" => false,
        "message" => "Slug already exists."
    ]);

    exit;
}

// ========================================
// Upload Image
// ========================================

if (
    isset($_FILES["image"]) &&
    $_FILES["image"]["error"] == UPLOAD_ERR_OK
) {

    if (
        !empty($image) &&
        strpos($image, "uploads/products/") === 0 &&
        file_exists("../" . $image)
    ) {

        unlink("../" . $image);
    }

    $uploadDir = __DIR__ . "/../uploads/products/";

    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $extension = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));

    $allowed = ["jpg", "jpeg", "png", "webp"];

    if (!in_array($extension, $allowed)) {

        echo json_encode([
            "status" => false,
            "message" => "Invalid image."
        ]);

        exit;
    }

    $filename = uniqid("product_") . "." . $extension;

    move_uploaded_file(
        $_FILES["image"]["tmp_name"],
        $uploadDir . $filename
    );

    $image = "uploads/products/" . $filename;

} elseif (!empty($_POST["image_url"])) {

    if (
        !empty($image) &&
        strpos($image, "uploads/products/") === 0 &&
        file_exists("../" . $image)
    ) {

        unlink("../" . $image);
    }

    $image = trim($_POST["image_url"]);
}

// ========================================
// Update
// ========================================

$sql = "
UPDATE products
SET
title=?,
slug=?,
sku=?,
brand=?,
category=?,
short_description=?,
description=?,
image=?,
selling_price=?,
original_price=?,
weight=?,
country=?,
features=?,
amazon_url=?,
flipkart_url=?,
official_url=?,
meta_title=?,
meta_description=?,
meta_keywords=?,
status=?
WHERE id=?
";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    die(json_encode([
        "status" => false,
        "error" => $conn->error
    ]));
}

$stmt->bind_param(

    "ssssssssddssssssssssi",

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
    $status,
    $id

);

if ($stmt->execute()) {

    echo json_encode([
        "status" => true,
        "message" => "Product updated successfully."
    ]);

} else {

    echo json_encode([
        "status" => false,
        "message" => "Update failed.",
        "error" => $stmt->error,
        "errno" => $stmt->errno
    ]);
}
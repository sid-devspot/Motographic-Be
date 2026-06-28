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

$id = intval($_POST["id"] ?? 0);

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
    $id == 0 ||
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
AND id<>?
");

if (!$check) {

    die(json_encode([
        "status" => false,
        "error" => $conn->error
    ]));

}

$check->bind_param("si", $slug, $id);
$check->execute();

if ($check->get_result()->num_rows > 0) {

    echo json_encode([
        "status" => false,
        "message" => "Slug already exists."
    ]);

    exit;
}

// ========================================
// Existing Review
// ========================================

$get = $conn->prepare("
SELECT image
FROM reviews
WHERE id=?
");

$get->bind_param("i", $id);
$get->execute();

$result = $get->get_result();

if ($result->num_rows == 0) {

    echo json_encode([
        "status" => false,
        "message" => "Review not found."
    ]);

    exit;
}

$review = $result->fetch_assoc();

$image = $review["image"];

// ========================================
// Image Upload
// ========================================

if (
    isset($_FILES["image"]) &&
    $_FILES["image"]["error"] === UPLOAD_ERR_OK
) {

    if (
        $image != "" &&
        strpos($image, "uploads/reviews/") === 0 &&
        file_exists("../" . $image)
    ) {

        unlink("../" . $image);

    }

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

}
elseif (!empty($_POST["image_url"])) {

    if (
        $image != "" &&
        strpos($image, "uploads/reviews/") === 0 &&
        file_exists("../" . $image)
    ) {

        unlink("../" . $image);

    }

    $image = trim($_POST["image_url"]);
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
// Update
// ========================================

$stmt = $conn->prepare("
UPDATE reviews
SET
    title=?,
    slug=?,
    review_type=?,
    product_id=?,
    product_name=?,
    brand=?,
    category=?,
    short_description=?,
    description=?,
    image=?,
    overall_rating=?,
    performance_rating=?,
    quality_rating=?,
    durability_rating=?,
    value_rating=?,
    design_rating=?,
    pros=?,
    cons=?,
    verdict=?,
    meta_title=?,
    meta_description=?,
    meta_keywords=?,
    status=?
WHERE id=?
");

if (!$stmt) {

    die(json_encode([
        "status" => false,
        "message" => "Prepare failed.",
        "error" => $conn->error
    ]));

}

// ======================================================
// 24 Parameters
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
// id                  i
// ======================================================

$stmt->bind_param(

    "sssissssssddddddsssssssi",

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
    $status,

    $id

);

if (!$stmt->execute()) {

    echo json_encode([
        "status" => false,
        "message" => "Update failed.",
        "error" => $stmt->error
    ]);

} else {

    echo json_encode([
        "status" => true,
        "message" => "Review updated successfully."
    ]);

}

$stmt->close();
$get->close();
$check->close();
$conn->close();
<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/auth.php';
require_once '../config/cors.php';
require_once '../config/database.php';

header('Content-Type: application/json');

$user = verifyToken();

// ======================================================
// Form Data
// ======================================================

$title = trim($_POST["title"] ?? "");
$slug = trim($_POST["slug"] ?? "");

$story_type = trim($_POST["story_type"] ?? "product");

$product_id = intval($_POST["product_id"] ?? 0);
$review_id = intval($_POST["review_id"] ?? 0);

$linked_title = trim($_POST["linked_title"] ?? "");

$short_description = trim($_POST["short_description"] ?? "");
$description = trim($_POST["description"] ?? "");

$external_link = trim($_POST["external_link"] ?? "");

$meta_title = trim($_POST["meta_title"] ?? "");
$meta_description = trim($_POST["meta_description"] ?? "");
$meta_keywords = trim($_POST["meta_keywords"] ?? "");

$featured = trim($_POST["featured"] ?? "No");
$status = trim($_POST["status"] ?? "Published");

// ======================================================
// Validation
// ======================================================

if (
    empty($title) ||
    empty($short_description) ||
    empty($description)
) {

    echo json_encode([
        "status" => false,
        "message" => "Please fill all required fields."
    ]);
    exit;
}

switch ($story_type) {

    case "product":

        if ($product_id == 0) {

            echo json_encode([
                "status" => false,
                "message" => "Please select a product."
            ]);
            exit;
        }

        break;

    case "review":

        if ($review_id == 0) {

            echo json_encode([
                "status" => false,
                "message" => "Please select a review."
            ]);
            exit;
        }

        break;

    case "custom":

        if ($linked_title == "") {

            echo json_encode([
                "status" => false,
                "message" => "Please enter a custom title."
            ]);
            exit;
        }

        break;
}

// ======================================================
// Slug Validation
// ======================================================

$check = $conn->prepare("
SELECT id
FROM stories
WHERE slug=?
");

if (!$check) {

    die(json_encode([
        "status"=>false,
        "error"=>$conn->error
    ]));
}

$check->bind_param("s",$slug);
$check->execute();

if($check->get_result()->num_rows>0){

    echo json_encode([
        "status"=>false,
        "message"=>"Slug already exists."
    ]);

    exit;
}

// ======================================================
// Image Upload
// ======================================================

$image = "";

if (
    isset($_FILES["image"]) &&
    $_FILES["image"]["error"] === UPLOAD_ERR_OK
) {

    $uploadDir = __DIR__ . "/../uploads/stories/";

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

    $filename = uniqid("story_") . "." . $extension;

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

    $image = "uploads/stories/" . $filename;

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

// ======================================================
// Cleanup
// ======================================================

switch ($story_type) {

    case "product":

        $review_id = null;
        $linked_title = "";

        break;

    case "review":

        $product_id = null;
        $linked_title = "";

        break;

    case "custom":

        $product_id = null;
        $review_id = null;

        break;
}

// ======================================================
// Insert
// ======================================================

$stmt = $conn->prepare("
INSERT INTO stories
(
    title,
    slug,
    story_type,
    product_id,
    review_id,
    linked_title,
    short_description,
    description,
    image,
    external_link,
    meta_title,
    meta_description,
    meta_keywords,
    featured,
    status
)
VALUES
(
    ?,?,?,?,?,?,?,?,?,?,?,?,?,?,?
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
// Bind Parameters
//
// title               s
// slug                s
// story_type          s
// product_id          i
// review_id           i
// linked_title        s
// short_description   s
// description         s
// image               s
// external_link       s
// meta_title          s
// meta_description    s
// meta_keywords       s
// featured            s
// status              s
// ======================================================

$stmt->bind_param(

    "sssiissssssssss",

    $title,
    $slug,
    $story_type,
    $product_id,
    $review_id,
    $linked_title,
    $short_description,
    $description,
    $image,
    $external_link,
    $meta_title,
    $meta_description,
    $meta_keywords,
    $featured,
    $status

);

// ======================================================
// Execute
// ======================================================

if (!$stmt->execute()) {

    echo json_encode([
        "status" => false,
        "message" => "Database insert failed.",
        "error" => $stmt->error
    ]);

} else {

    echo json_encode([
        "status" => true,
        "message" => "Story created successfully."
    ]);

}

// ======================================================
// Cleanup
// ======================================================

$stmt->close();
$check->close();
$conn->close();
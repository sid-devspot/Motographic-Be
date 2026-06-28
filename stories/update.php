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

$id = intval($_POST["id"] ?? 0);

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
    $id == 0 ||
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

// ======================================================
// Existing Story
// ======================================================

$get = $conn->prepare("
SELECT image
FROM stories
WHERE id=?
");

$get->bind_param("i", $id);
$get->execute();

$result = $get->get_result();

if ($result->num_rows == 0) {

    echo json_encode([
        "status" => false,
        "message" => "Story not found."
    ]);

    exit;
}

$story = $result->fetch_assoc();

$image = $story["image"];

// ======================================================
// Image Upload
// ======================================================

if (
    isset($_FILES["image"]) &&
    $_FILES["image"]["error"] === UPLOAD_ERR_OK
) {

    // Delete old uploaded image
    if (
        $image != "" &&
        strpos($image, "uploads/stories/") === 0 &&
        file_exists("../" . $image)
    ) {

        unlink("../" . $image);

    }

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

}

// ======================================================
// Image URL
// ======================================================

elseif (!empty($_POST["image_url"])) {

    if (
        $image != "" &&
        strpos($image, "uploads/stories/") === 0 &&
        file_exists("../" . $image)
    ) {

        unlink("../" . $image);

    }

    $image = trim($_POST["image_url"]);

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
// Update
// ======================================================

$stmt = $conn->prepare("
UPDATE stories
SET
    title=?,
    slug=?,
    story_type=?,
    product_id=?,
    review_id=?,
    linked_title=?,
    short_description=?,
    description=?,
    image=?,
    external_link=?,
    meta_title=?,
    meta_description=?,
    meta_keywords=?,
    featured=?,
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
// id                  i
// ======================================================

$stmt->bind_param(

    "sssiissssssssssi",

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
    $status,
    $id

);

// ======================================================
// Execute
// ======================================================

if (!$stmt->execute()) {

    echo json_encode([
        "status" => false,
        "message" => "Update failed.",
        "error" => $stmt->error
    ]);

} else {

    echo json_encode([
        "status" => true,
        "message" => "Story updated successfully."
    ]);

}

// ======================================================
// Cleanup
// ======================================================

$stmt->close();
$get->close();
$check->close();
$conn->close();
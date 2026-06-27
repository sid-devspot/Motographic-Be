<?php

require_once '../config/auth.php';
require_once '../config/cors.php';
require_once '../config/database.php';

$user = verifyToken();

// =========================
// Form Data
// =========================

$title = trim($_POST["title"] ?? "");
$slug = trim($_POST["slug"] ?? "");
$short_description = trim($_POST["short_description"] ?? "");
$description = trim($_POST["description"] ?? "");
$author = trim($_POST["author"] ?? "Motographic");
$category = trim($_POST["category"] ?? "");
$tags = trim($_POST["tags"] ?? "");
$status = trim($_POST["status"] ?? "Published");

// =========================
// Validation
// =========================

if (
    $title == "" ||
    $description == "" ||
    $category == ""
) {

    echo json_encode([
        "status" => false,
        "message" => "Please fill all required fields."
    ]);

    exit;
}

// =========================
// Slug Validation
// =========================

$check = $conn->prepare("SELECT id FROM news WHERE slug=?");
$check->bind_param("s", $slug);
$check->execute();

if ($check->get_result()->num_rows > 0) {

    echo json_encode([
        "status" => false,
        "message" => "Slug already exists."
    ]);

    exit;
}

// =========================
// Image Upload
// =========================

$image = "";

if (isset($_FILES["image"]) && $_FILES["image"]["error"] == UPLOAD_ERR_OK) {

    $uploadDir = __DIR__ . "/../uploads/news/";

    if (!file_exists($uploadDir)) {

        if (!mkdir($uploadDir, 0777, true)) {

            echo json_encode([
                "status" => false,
                "message" => "Unable to create upload directory.",
                "directory" => $uploadDir
            ]);

            exit;
        }
    }

    $extension = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));

    $allowed = ["jpg", "jpeg", "png", "webp"];

    if (!in_array($extension, $allowed)) {

        echo json_encode([
            "status" => false,
            "message" => "Invalid image format."
        ]);

        exit;
    }

    $filename = uniqid("news_") . "." . $extension;

    $destination = $uploadDir . $filename;

    $uploaded = move_uploaded_file(
        $_FILES["image"]["tmp_name"],
        $destination
    );

    if (!$uploaded) {

        echo json_encode([
            "status" => false,
            "message" => "Failed to upload image.",
            "tmp_name" => $_FILES["image"]["tmp_name"],
            "destination" => $destination,
            "error_code" => $_FILES["image"]["error"],
            "file_exists_tmp" => file_exists($_FILES["image"]["tmp_name"]),
            "is_uploaded_file" => is_uploaded_file($_FILES["image"]["tmp_name"]),
            "directory_exists" => file_exists($uploadDir),
            "directory_writable" => is_writable($uploadDir),
            "php_upload_tmp_dir" => ini_get("upload_tmp_dir"),
            "upload_max_filesize" => ini_get("upload_max_filesize"),
            "post_max_size" => ini_get("post_max_size")
        ]);

        exit;
    }

    $image = "uploads/news/" . $filename;

} else {

    $image = trim($_POST["image_url"] ?? "");

}

if ($image == "") {

    echo json_encode([
        "status" => false,
        "message" => "Please upload an image or provide an image URL."
    ]);

    exit;
}

// =========================
// Insert
// =========================

$stmt = $conn->prepare("
INSERT INTO news
(
title,
slug,
short_description,
description,
image,
author,
category,
tags,
status
)
VALUES
(
?,?,?,?,?,?,?,?,?
)
");

$stmt->bind_param(
    "sssssssss",
    $title,
    $slug,
    $short_description,
    $description,
    $image,
    $author,
    $category,
    $tags,
    $status
);

if ($stmt->execute()) {

    echo json_encode([
        "status" => true,
        "message" => "News created successfully.",
        "image" => $image
    ]);

} else {

    echo json_encode([
        "status" => false,
        "message" => "Database insert failed.",
        "db_error" => $stmt->error
    ]);
}
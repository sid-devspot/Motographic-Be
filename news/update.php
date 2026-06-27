<?php

require_once '../config/auth.php';
require_once '../config/cors.php';
require_once '../config/database.php';

$user = verifyToken();

// ===========================
// Form Data
// ===========================

$id = intval($_POST["id"] ?? 0);

$title = trim($_POST["title"] ?? "");
$slug = trim($_POST["slug"] ?? "");
$short_description = trim($_POST["short_description"] ?? "");
$description = trim($_POST["description"] ?? "");
$author = trim($_POST["author"] ?? "");
$category = trim($_POST["category"] ?? "");
$tags = trim($_POST["tags"] ?? "");
$status = trim($_POST["status"] ?? "");

// ===========================
// Validation
// ===========================

if (
    $id == 0 ||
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

// ===========================
// Get Existing News
// ===========================

$get = $conn->prepare("SELECT image FROM news WHERE id=?");
$get->bind_param("i", $id);
$get->execute();

$result = $get->get_result();

if ($result->num_rows == 0) {

    echo json_encode([
        "status" => false,
        "message" => "News not found."
    ]);

    exit;
}

$oldData = $result->fetch_assoc();

$image = $oldData["image"];

// ===========================
// Upload New Image
// ===========================

if (isset($_FILES["image"]) && $_FILES["image"]["error"] == UPLOAD_ERR_OK) {

    $uploadDir = __DIR__ . "/../uploads/news/";

    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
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

    // Upload first
    if (!move_uploaded_file($_FILES["image"]["tmp_name"], $destination)) {

        echo json_encode([
            "status" => false,
            "message" => "Image upload failed."
        ]);

        exit;
    }

    // Upload successful
    // Delete previous uploaded image

    if (
        !empty($image) &&
        strpos($image, "uploads/news/") === 0
    ) {

        $oldFile = __DIR__ . "/../" . $image;

        if (file_exists($oldFile)) {
            unlink($oldFile);
        }
    }

    $image = "uploads/news/" . $filename;
}

// ===========================
// Image URL
// ===========================

elseif (!empty($_POST["image_url"])) {

    // Delete old uploaded image only if switching to URL

    if (
        !empty($image) &&
        strpos($image, "uploads/news/") === 0
    ) {

        $oldFile = __DIR__ . "/../" . $image;

        if (file_exists($oldFile)) {
            unlink($oldFile);
        }
    }

    $image = trim($_POST["image_url"]);
}

// ===========================
// If nothing selected,
// keep existing image
// ===========================

// $image already contains old image

// ===========================
// Update Database
// ===========================

$stmt = $conn->prepare("
UPDATE news
SET
title=?,
slug=?,
short_description=?,
description=?,
image=?,
author=?,
category=?,
tags=?,
status=?
WHERE id=?
");

$stmt->bind_param(
    "sssssssssi",
    $title,
    $slug,
    $short_description,
    $description,
    $image,
    $author,
    $category,
    $tags,
    $status,
    $id
);

if ($stmt->execute()) {

    echo json_encode([
        "status" => true,
        "message" => "News updated successfully."
    ]);

} else {

    echo json_encode([
        "status" => false,
        "message" => "Update failed."
    ]);

}
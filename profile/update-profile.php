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

$full_name = trim($_POST["full_name"] ?? "");

$username = trim($_POST["username"] ?? "");

$email = trim($_POST["email"] ?? "");

$phone = trim($_POST["phone"] ?? "");

$bio = trim($_POST["bio"] ?? "");

// ======================================================

// Validation

// ======================================================

if (

    empty($full_name) ||

    empty($username) ||

    empty($email)

) {

    echo json_encode([

        "status" => false,

        "message" => "Please fill all required fields."

    ]);

    exit;

}

// ======================================================

// Existing Profile

// ======================================================

$get = $conn->prepare("

SELECT

    id,

    image

FROM admin_profile

LIMIT 1

");

if (!$get) {

    echo json_encode([

        "status" => false,

        "message" => "Prepare failed.",

        "error" => $conn->error

    ]);

    exit;

}

$get->execute();

$result = $get->get_result();

if ($result->num_rows == 0) {

    echo json_encode([

        "status" => false,

        "message" => "Profile not found."

    ]);

    exit;

}

$profile = $result->fetch_assoc();

$id = $profile["id"];

$image = $profile["image"];

// ======================================================

// Username Validation

// ======================================================

$check = $conn->prepare("

SELECT id

FROM admin_profile

WHERE username = ?

AND id <> ?

");

$check->bind_param(

    "si",

    $username,

    $id

);

$check->execute();

if ($check->get_result()->num_rows > 0) {

    echo json_encode([

        "status" => false,

        "message" => "Username already exists."

    ]);

    exit;

}

// ======================================================

// Email Validation

// ======================================================

$check = $conn->prepare("

SELECT id

FROM admin_profile

WHERE email = ?

AND id <> ?

");

$check->bind_param(

    "si",

    $email,

    $id

);

$check->execute();

if ($check->get_result()->num_rows > 0) {

    echo json_encode([

        "status" => false,

        "message" => "Email already exists."

    ]);

    exit;

}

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

        strpos($image, "uploads/profile/") === 0 &&

        file_exists("../" . $image)

    ) {

        unlink("../" . $image);

    }

    $uploadDir = __DIR__ . "/../uploads/profile/";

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

    $filename = uniqid("profile_") . "." . $extension;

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

    $image = "uploads/profile/" . $filename;

}

// ======================================================

// Image URL

// ======================================================

elseif (!empty($_POST["image_url"])) {

    // Delete old uploaded image

    if (

        $image != "" &&

        strpos($image, "uploads/profile/") === 0 &&

        file_exists("../" . $image)

    ) {

        unlink("../" . $image);

    }

    $image = trim($_POST["image_url"]);

}

// ======================================================
// Update Profile
// ======================================================

$stmt = $conn->prepare("
UPDATE admin_profile
SET
    full_name = ?,
    username = ?,
    email = ?,
    phone = ?,
    bio = ?,
    image = ?
WHERE id = ?
");

if (!$stmt) {

    echo json_encode([
        "status" => false,
        "message" => "Prepare failed.",
        "error" => $conn->error
    ]);

    exit;
}

// ======================================================
// Bind Parameters
//
// full_name    s
// username     s
// email        s
// phone        s
// bio          s
// image        s
// id           i
// ======================================================

$stmt->bind_param(

    "ssssssi",

    $full_name,
    $username,
    $email,
    $phone,
    $bio,
    $image,
    $id

);

// ======================================================
// Execute
// ======================================================

if (!$stmt->execute()) {

    echo json_encode([
        "status" => false,
        "message" => "Profile update failed.",
        "error" => $stmt->error
    ]);

} else {

    echo json_encode([
        "status" => true,
        "message" => "Profile updated successfully."
    ]);

}

// ======================================================
// Cleanup
// ======================================================

$get->close();

$check->close();

$stmt->close();

$conn->close();
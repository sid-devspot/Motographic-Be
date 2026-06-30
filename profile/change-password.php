<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/auth.php';
require_once '../config/cors.php';
require_once '../config/database.php';

header('Content-Type: application/json');

$user = verifyToken();

// ======================================================
// Logged-in Admin
// ======================================================

$adminId = $user->data->id;

// ======================================================
// Form Data
// ======================================================

$current_password = trim($_POST["current_password"] ?? "");

$new_password = trim($_POST["new_password"] ?? "");

$confirm_password = trim($_POST["confirm_password"] ?? "");

// ======================================================
// Validation
// ======================================================

if (
    $current_password == "" ||
    $new_password == "" ||
    $confirm_password == ""
) {

    echo json_encode([
        "status" => false,
        "message" => "Please fill all password fields."
    ]);

    exit;
}

if ($new_password !== $confirm_password) {

    echo json_encode([
        "status" => false,
        "message" => "New passwords do not match."
    ]);

    exit;
}

if (strlen($new_password) < 6) {

    echo json_encode([
        "status" => false,
        "message" => "Password must be at least 6 characters."
    ]);

    exit;
}

// ======================================================
// Get Current Password
// ======================================================

$stmt = $conn->prepare("
SELECT PASSWORD
FROM admins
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

$stmt->bind_param("i", $adminId);

$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {

    echo json_encode([
        "status" => false,
        "message" => "Administrator not found."
    ]);

    exit;
}

$admin = $result->fetch_assoc();

// ======================================================
// Verify Current Password
// ======================================================

if (!password_verify($current_password, $admin["PASSWORD"])) {

    echo json_encode([
        "status" => false,
        "message" => "Current password is incorrect."
    ]);

    exit;
}

// ======================================================
// Hash New Password
// ======================================================

$newHash = password_hash(
    $new_password,
    PASSWORD_DEFAULT
);

// ======================================================
// Update Password
// ======================================================

$update = $conn->prepare("
UPDATE admins
SET PASSWORD = ?
WHERE id = ?
");

if (!$update) {

    echo json_encode([
        "status" => false,
        "message" => "Prepare failed.",
        "error" => $conn->error
    ]);

    exit;
}

$update->bind_param(
    "si",
    $newHash,
    $adminId
);

if (!$update->execute()) {

    echo json_encode([
        "status" => false,
        "message" => "Password update failed.",
        "error" => $update->error
    ]);

} else {

    echo json_encode([
        "status" => true,
        "message" => "Password changed successfully."
    ]);

}

// ======================================================
// Cleanup
// ======================================================

$stmt->close();

$update->close();

$conn->close();
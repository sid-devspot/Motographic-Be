<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/auth.php';
require_once '../config/cors.php';
require_once '../config/database.php';

header('Content-Type: application/json');

$user = verifyToken();

// ======================================================
// Get Profile
// ======================================================

$stmt = $conn->prepare("
SELECT
    id,
    full_name,
    username,
    email,
    phone,
    bio,
    image,
    created_at,
    updated_at
FROM admin_profile
LIMIT 1
");

if (!$stmt) {

    echo json_encode([
        "status" => false,
        "message" => "Prepare failed.",
        "error" => $conn->error
    ]);

    exit;
}

$stmt->execute();

$result = $stmt->get_result();

// ======================================================

// Check Profile

// ======================================================

if ($result->num_rows == 0) {

    echo json_encode([

        "status" => false,

        "message" => "Profile not found."

    ]);

    $stmt->close();

    $conn->close();

    exit;

}

// ======================================================

// Response

// ======================================================

$profile = $result->fetch_assoc();

echo json_encode([

    "status" => true,

    "data" => $profile

]);

// ======================================================

// Cleanup

// ======================================================

$stmt->close();

$conn->close();
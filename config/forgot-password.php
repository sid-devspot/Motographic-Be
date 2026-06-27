<?php
require_once '../config/cors.php';
require_once '../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);

$email = trim($data["email"] ?? "");

$stmt = $conn->prepare("SELECT id FROM admins WHERE email=?");
$stmt->bind_param("s",$email);
$stmt->execute();

$result = $stmt->get_result();

if($result->num_rows>0){

    echo json_encode([
        "status"=>true,
        "message"=>"Email exists. Reset password functionality can be added later."
    ]);

}else{

    echo json_encode([
        "status"=>false,
        "message"=>"Email not found."
    ]);

}
<?php
require_once '../config/cors.php';
require_once '../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);

$fullname = trim($data["fullname"] ?? "");
$email = trim($data["email"] ?? "");
$password = trim($data["password"] ?? "");

if ($fullname == "" || $email == "" || $password == "") {

    echo json_encode([
        "status" => false,
        "message" => "All fields are required."
    ]);

    exit;
}

$check = $conn->prepare("SELECT id FROM admins WHERE email=?");
$check->bind_param("s",$email);
$check->execute();
$result = $check->get_result();

if($result->num_rows>0){

    echo json_encode([
        "status"=>false,
        "message"=>"Email already exists."
    ]);

    exit;
}

$hash = password_hash($password,PASSWORD_DEFAULT);

$stmt = $conn->prepare("INSERT INTO admins(fullname,email,PASSWORD) VALUES(?,?,?)");

$stmt->bind_param("sss",$fullname,$email,$hash);

if($stmt->execute()){

    echo json_encode([
        "status"=>true,
        "message"=>"Registration Successful."
    ]);

}else{

    echo json_encode([
        "status"=>false,
        "message"=>"Registration Failed."
    ]);

}
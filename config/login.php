<?php
require_once 'jwt.php';
require_once 'cors.php';
require_once 'database.php';

$data = json_decode(file_get_contents("php://input"), true);

$email = trim($data["email"] ?? "");
$password = trim($data["password"] ?? "");

$stmt = $conn->prepare("SELECT * FROM admins WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo json_encode([
        "status" => false,
        "message" => "Invalid Email"
    ]);
    exit;
}

$user = $result->fetch_assoc();

if(password_verify($password,$user["PASSWORD"])){
    $token = generateToken($user);

    echo json_encode([

        "status"=>true,

        "token"=>$token,

        "user"=>[

            "id"=>$user["id"],

            "fullname"=>$user["fullname"],

            "email"=>$user["email"]

        ]

    ]);

}else{

    echo json_encode([

        "status"=>false,

        "message"=>"Incorrect Password"

    ]);

}
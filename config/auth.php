<?php
require_once 'jwt.php';

function verifyToken() {
    $headers = getallheaders();
    $authHeader = $headers['Authorization']
    ?? $headers['authorization']
    ?? '';

    if (!$authHeader) {
        http_response_code(401);
        echo json_encode([
            "status"=>false,
            "message"=>"Authorization token missing"
        ]);
        exit;
    }

    $token = str_replace("Bearer ", "", $authHeader);
    
    try{
        return decodeToken($token);
    }catch(Exception $e){
        http_response_code(401);
        echo json_encode([
            "status"=>false,
            "message"=>"Invalid or Expired Token"
        ]);
        exit;
    }
}
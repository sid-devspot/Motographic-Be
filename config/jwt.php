<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$JWT_SECRET = "motographic_super_secret_key_2026";

function generateToken($user)
{
    global $JWT_SECRET;

    $payload = [

        "iat" => time(),

        "exp" => time() + (60 * 60 * 24),

        "data" => [

            "id" => $user["id"],

            "fullname" => $user["fullname"],

            "email" => $user["email"]

        ]

    ];

    return JWT::encode($payload, $JWT_SECRET, "HS256");
}

function decodeToken($token)
{
    global $JWT_SECRET;

    return JWT::decode($token, new Key($JWT_SECRET, "HS256"));
}
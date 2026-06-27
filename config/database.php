<?php

$host = "localhost";
$user = "root";
$password = "";
$database = "motographic";

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die(json_encode([
        "status" => false,
        "message" => "Database Connection Failed"
    ]));
}

$conn->set_charset("utf8");
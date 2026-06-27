<?php

require_once '../config/cors.php';
require_once '../config/database.php';

$id = intval($_GET["id"] ?? 0);

$stmt = $conn->prepare("
SELECT *
FROM news
WHERE id=?
");

$stmt->bind_param("i",$id);
$stmt->execute();

$result = $stmt->get_result();

if($result->num_rows==0){

    echo json_encode([
        "status"=>false,
        "message"=>"News not found."
    ]);

    exit;
}

echo json_encode([
    "status"=>true,
    "data"=>$result->fetch_assoc()
]);
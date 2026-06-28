<?php

require_once '../config/cors.php';
require_once '../config/database.php';

$sql = "
SELECT
    id,
    title
FROM reviews
ORDER BY title ASC
";

$result = $conn->query($sql);

$data = [];

while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode([
    "status" => true,
    "data" => $data
]);
<?php
session_start();
include "../includes/db.php";

header("Content-Type: application/json");

if (!isset($_SESSION["user_id"])) {
    echo json_encode([]);
    exit();
}

$class_id = $_SESSION["class_id"];

// Check if user's class has active subscription
$sub_sql = "SELECT * FROM subscription 
            WHERE class_id = ? 
            AND subscription_status = 'active'
            AND CURDATE() BETWEEN start_date AND end_date
            LIMIT 1";

$sub_stmt = $conn->prepare($sub_sql);
$sub_stmt->bind_param("i", $class_id);
$sub_stmt->execute();
$sub_result = $sub_stmt->get_result();

if ($sub_result->num_rows == 0) {
    echo json_encode([]);
    exit();
}

// Get latest uploaded video/question materials
$sql = "SELECT 
            material_id,
            material_name,
            material_type,
            standard,
            subject,
            created_at
        FROM material
        WHERE status = 'active'
        AND material_type IN ('video', 'question')
        ORDER BY created_at DESC
        LIMIT 6";

$stmt = $conn->prepare($sql);
$stmt->execute();
$result = $stmt->get_result();

$materials = [];

while ($row = $result->fetch_assoc()) {
    $materials[] = $row;
}

echo json_encode($materials);
?>
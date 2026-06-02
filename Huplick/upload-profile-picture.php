<?php
include "includes/auth.php";
include "includes/db.php";

$user_id = $_SESSION["user_id"];

if (!isset($_FILES["profile_image"]) || $_FILES["profile_image"]["error"] !== 0) {
    header("Location: profile.php?upload=failed");
    exit();
}

$file = $_FILES["profile_image"];
$file_name = $file["name"];
$file_tmp = $file["tmp_name"];
$file_size = $file["size"];

$allowed_extensions = ["jpg", "jpeg", "png", "webp"];
$file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

if (!in_array($file_extension, $allowed_extensions)) {
    header("Location: profile.php?upload=type");
    exit();
}

if ($file_size > 2 * 1024 * 1024) {
    header("Location: profile.php?upload=size");
    exit();
}

$upload_folder = "uploads/profile_images/";

if (!is_dir($upload_folder)) {
    mkdir($upload_folder, 0777, true);
}

$new_file_name = "user_" . $user_id . "_" . time() . "." . $file_extension;
$target_path = $upload_folder . $new_file_name;

if (!move_uploaded_file($file_tmp, $target_path)) {
    header("Location: profile.php?upload=failed");
    exit();
}

// Get old profile image
$old_sql = "SELECT profile_image FROM user WHERE user_id = ?";
$old_stmt = $conn->prepare($old_sql);
$old_stmt->bind_param("i", $user_id);
$old_stmt->execute();
$old_result = $old_stmt->get_result();
$old_user = $old_result->fetch_assoc();

// Delete old image if exists
if (!empty($old_user["profile_image"]) && file_exists($old_user["profile_image"])) {
    unlink($old_user["profile_image"]);
}

// Save new image path into database
$sql = "UPDATE user SET profile_image = ? WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $target_path, $user_id);

if ($stmt->execute()) {
    $_SESSION["profile_image"] = $target_path;

    header("Location: profile.php?upload=success");
    exit();
} else {
    header("Location: profile.php?upload=failed");
    exit();
}
?>
<?php
session_start();
include('includes/dbconnection.php');

if (!isset($_SESSION['user_id'])) {
    die("Unauthorized Access.");
}

$pid = intval($_GET['pid'] ?? 0);

if ($pid) {
    $result = mysqli_query($con, "SELECT * FROM photograph WHERE ID = '$pid'");
    if (mysqli_num_rows($result) > 0) {
        $product = mysqli_fetch_assoc($result);
        $filePath = "admin/images/" . $product['Image'];

        if (file_exists($filePath)) {
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
            readfile($filePath);
            exit();
        } else {
            die("File not found.");
        }
    } else {
        die("Invalid product.");
    }
} else {
    die("Invalid request.");
}
?>

<?php
session_start();
include('db.php');

if (!isset($_SESSION['worker_username'])) {
    echo "<script>alert('Unauthorized access! Please log in.'); window.location='login_worker.php';</script>";
    exit();
}

if (isset($_POST['notif_id'])) {
    $notif_id = intval($_POST['notif_id']);

    $update_sql = "UPDATE notifications SET is_read = 1 WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("i", $notif_id);

    if ($update_stmt->execute()) {
        echo "<script>alert('Notification marked as read.'); window.location='worker_home.php';</script>";
    } else {
        echo "<script>alert('Failed to mark notification as read.'); window.location='worker_home.php';</script>";
    }
} else {
    echo "<script>alert('Invalid request.'); window.location='worker_home.php';</script>";
}
?>

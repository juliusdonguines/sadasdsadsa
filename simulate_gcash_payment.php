<?php
$worker_id = $_POST['worker_id'];
$amount = $_POST['amount'];
$gcash_number = $_POST['gcash_number'];
$gcash_pin = $_POST['gcash_pin'];

// Normally, here you would call the GCash API and wait for response
// For simulation:
$success = true;

if ($success) {
    // Store in DB as paid
    // e.g., insert into worker_payments table
    header("Location: payment_success.php?status=success&amount=$amount&worker_id=$worker_id");
    exit;
} else {
    header("Location: payment_failed.php");
    exit;
}

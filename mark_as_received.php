<?php
$conn = new mysqli("localhost", "root", "", "capstone");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $payment_id = $_POST['payment_id'];

    $stmt = $conn->prepare("UPDATE payments SET status = 'received' WHERE id = ?");
    $stmt->bind_param("i", $payment_id);
    
    if ($stmt->execute()) {
        echo "✅ Payment marked as received.";
    } else {
        echo "❌ Error updating payment.";
    }

    echo '<br><a href="worker_payments.php">Back to Payments</a>';
}

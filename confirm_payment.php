<?php
$conn = new mysqli("localhost", "root", "", "your_db");

$payment_id = $_GET['id'];

$query = $conn->prepare("SELECT p.*, w.full_name AS worker_name FROM payments p JOIN workers w ON p.worker_id = w.id WHERE p.id = ?");
$query->bind_param("i", $payment_id);
$query->execute();
$result = $query->get_result();
$row = $result->fetch_assoc();
?>

<h2>Payment Details</h2>

<p><strong>Worker:</strong> <?= htmlspecialchars($row['worker_name']) ?></p>
<p><strong>Total Amount:</strong> ₱<?= number_format($row['total_amount'], 2) ?></p>
<p><strong>Platform Fee (5%):</strong> ₱<?= number_format($row['platform_fee'], 2) ?></p>
<p><strong>Worker Will Receive:</strong> ₱<?= number_format($row['worker_amount'], 2) ?></p>
<p><strong>Send Payment To:</strong> <span style="color:blue; font-weight:bold;"><?= $row['gcash_number'] ?></span></p>

<p style="color:red;">Please send exactly ₱<?= number_format($row['total_amount'], 2) ?> to the above GCash number. Then notify the worker or admin.</p>

<a href="pay_worker.php">Back</a>

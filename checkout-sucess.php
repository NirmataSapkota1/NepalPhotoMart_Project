<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require __DIR__ . '/includes/dbconnection.php';
require __DIR__ . '/includes/header.php';

// Verify eSewa payment (simplified)
if(isset($_GET['pid']) && isset($_GET['refId'])) {
    $txnId = $_GET['pid'];
    $refId = $_GET['refId'];
    
    // In production, you should verify the payment with eSewa API here
    
    // Update order status in database
    $updateQuery = "UPDATE orders SET Status = 'completed', PaymentRef = '$refId' WHERE TransactionID = '$txnId'";
    mysqli_query($con, $updateQuery);
    
    // Clear cart
    unset($_SESSION['cart']);
    
    // Get order details
    $orderQuery = mysqli_query($con, "SELECT * FROM orders WHERE TransactionID = '$txnId'");
    $order = mysqli_fetch_assoc($orderQuery);
} else {
    header("Location: cart.php");
    exit();
}
?>

<section class="order-success py-5">
    <div class="container text-center">
        <div class="success-icon mb-4">
            <i class="fas fa-check-circle text-success" style="font-size: 5rem;"></i>
        </div>
        <h1 class="mb-3">Thank You For Your Order!</h1>
        <p class="lead mb-4">Your order #<?php echo htmlspecialchars($txnId); ?> has been received.</p>
        
        <div class="card mx-auto mb-5" style="max-width: 600px;">
            <div class="card-body">
                <h5 class="card-title mb-4">Order Summary</h5>
                <div class="text-start">
                    <p><strong>Transaction ID:</strong> <?php echo htmlspecialchars($txnId); ?></p>
                    <p><strong>Payment Reference:</strong> <?php echo htmlspecialchars($refId); ?></p>
                    <p><strong>Amount Paid:</strong> $<?php echo number_format($order['Amount'], 2); ?></p>
                    <p><strong>Status:</strong> <span class="badge bg-success">Completed</span></p>
                </div>
            </div>
        </div>
        
        <div class="d-flex justify-content-center gap-3">
            <a href="product.php" class="btn btn
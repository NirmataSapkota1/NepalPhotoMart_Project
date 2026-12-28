<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require __DIR__ . '/includes/dbconnection.php';
require __DIR__ . '/includes/header.php';

if(isset($_GET['pid'])) {
    $txnId = $_GET['pid'];
    
    // Update order status in database
    $updateQuery = "UPDATE orders SET Status = 'failed' WHERE TransactionID = '$txnId'";
    mysqli_query($con, $updateQuery);
}
?>

<section class="order-failed py-5">
    <div class="container text-center">
        <div class="error-icon mb-4">
            <i class="fas fa-times-circle text-danger" style="font-size: 5rem;"></i>
        </div>
        <h1 class="mb-3">Payment Failed</h1>
        <p class="lead mb-4">We couldn't process your payment. Please try again.</p>
        
        <?php if(isset($txnId)): ?>
        <div class="alert alert-info mx-auto mb-5" style="max-width: 600px;">
            <p class="mb-1"><strong>Transaction ID:</strong> <?php echo htmlspecialchars($txnId); ?></p>
            <p class="mb-0">If money was deducted from your account, it will be refunded within 3-5 business days.</p>
        </div>
        <?php endif; ?>
        
        <div class="d-flex justify-content-center gap-3">
            <a href="cart.php" class="btn btn-outline-primary px-4">
                <i class="fas fa-shopping-cart me-2"></i> Back to Cart
            </a>
            <a href="contact.php" class="btn btn-primary px-4">
                <i class="fas fa-headset me-2"></i> Contact Support
            </a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
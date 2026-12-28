<?php
session_start();
include('includes/dbconnection.php');

// Forcefully mark all pending orders as completed for demo purposes
if (isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
    // Get the last purchased product ID
    $result = mysqli_query($con, "SELECT ProductID FROM orders WHERE UserID = '$userId' AND PaymentStatus = 'Pending' ORDER BY ID DESC LIMIT 1");

    if (mysqli_num_rows($result) > 0) {
        $order = mysqli_fetch_assoc($result);
        $pid = $order['ProductID'];

        // Update order status to Completed
        mysqli_query($con, "UPDATE orders SET PaymentStatus = 'Completed', PaymentMethod = 'eSewa' 
                            WHERE UserID = '$userId' AND ProductID = '$pid' AND PaymentStatus = 'Pending'");

        echo "<script>
            alert('🎉 Payment Successful! Thank you for your purchase.');
            window.location.href = 'single-product.php?pid=$pid&paid=true';
        </script>";
    } else {
        echo "<script>
            alert('No pending orders found.');
            window.location.href = 'index.php';
        </script>";
    }
} else {
    echo "<script>
        alert('Session expired. Please login again.');
        window.location.href = 'index.php';
    </script>";
}
?>

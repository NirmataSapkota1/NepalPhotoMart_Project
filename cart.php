<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require __DIR__ . '/includes/dbconnection.php';
require __DIR__ . '/includes/header.php';

// Handle remove item
if(isset($_GET['remove'])) {
    $pid = intval($_GET['remove']);
    if(isset($_SESSION['cart'][$pid])) {
        unset($_SESSION['cart'][$pid]);
    }
    header("Location: cart.php");
    exit();
}

// Handle quantity update
if(isset($_POST['update_cart'])) {
    foreach($_POST['quantity'] as $pid => $quantity) {
        if(isset($_SESSION['cart'][$pid])) {
            $_SESSION['cart'][$pid]['quantity'] = max(1, intval($quantity));
        }
    }
    header("Location: cart.php");
    exit();
}
?>

<section class="shopping-cart py-5">
    <div class="container">
        <h1 class="mb-5">Your Shopping Cart</h1>
        
        <?php if(empty($_SESSION['cart'])): ?>
            <div class="alert alert-info">
                Your cart is empty. <a href="product.php" class="alert-link">Browse photos</a> to add items.
            </div>
        <?php else: ?>
            <form method="post" action="cart.php">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $subtotal = 0;
                            foreach($_SESSION['cart'] as $item): 
                                $total = $item['price'] * $item['quantity'];
                                $subtotal += $total;
                            ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="admin/images/watermark/<?php echo htmlspecialchars($item['image']); ?>" 
                                             class="img-thumbnail me-3" 
                                             style="width: 80px; height: 80px; object-fit: cover;">
                                        <h5 class="mb-0"><?php echo htmlspecialchars($item['title']); ?></h5>
                                    </div>
                                </td>
                                <td>$<?php echo number_format($item['price'], 2); ?></td>
                                <td>
                                    <input type="number" name="quantity[<?php echo $item['id']; ?>]" 
                                           value="<?php echo $item['quantity']; ?>" 
                                           min="1" class="form-control" style="width: 70px;">
                                </td>
                                <td>$<?php echo number_format($total, 2); ?></td>
                                <td>
                                    <a href="cart.php?remove=<?php echo $item['id']; ?>" class="btn btn-sm btn-danger">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <button type="submit" name="update_cart" class="btn btn-outline-secondary">
                            <i class="fas fa-sync-alt me-2"></i> Update Cart
                        </button>
                        <a href="product.php" class="btn btn-outline-primary ms-2">
                            <i class="fas fa-shopping-bag me-2"></i> Continue Shopping
                        </a>
                    </div>
                    <div class="col-md-6">
                        <div class="card cart-summary">
                            <div class="card-body">
                                <h5 class="card-title">Cart Summary</h5>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Subtotal:</span>
                                    <span>$<?php echo number_format($subtotal, 2); ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-3">
                                    <span>Shipping:</span>
                                    <span>FREE</span>
                                </div>
                                <hr>
                                <div class="d-flex justify-content-between fw-bold">
                                    <span>Total:</span>
                                    <span>$<?php echo number_format($subtotal, 2); ?></span>
                                </div>
                                <a href="checkout.php" class="btn btn-primary w-100 mt-3">
                                    Proceed to Checkout
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
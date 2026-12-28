<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require __DIR__ . '/includes/dbconnection.php';

/*
|--------------------------------------------------------------------------
| Cart Check
|--------------------------------------------------------------------------
*/
if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| Calculate Total
|--------------------------------------------------------------------------
*/
$total = 0;

foreach ($_SESSION['cart'] as $item) {
    $total += $item['price'] * $item['quantity'];
}

/*
|--------------------------------------------------------------------------
| Handle Checkout Submission
|--------------------------------------------------------------------------
*/
if (isset($_POST['checkout'])) {

    // Generate unique transaction ID
    $txnId = 'TXN' . time() . rand(1000, 9999);

    // Prepare eSewa parameters
    $amount = $total;
    $taxAmount = 0;
    $serviceCharge = 0;
    $deliveryCharge = 0;

    $totalAmount = $amount + $taxAmount + $serviceCharge + $deliveryCharge;

    /*
    |--------------------------------------------------------------------------
    | eSewa Test Environment
    |--------------------------------------------------------------------------
    */
    $esewaUrl = "https://uat.esewa.com.np/epay/main";

    /*
    |--------------------------------------------------------------------------
    | Production URL
    |--------------------------------------------------------------------------
    | Uncomment this and comment the test URL when going live.
    |--------------------------------------------------------------------------
    */
    // $esewaUrl = "https://esewa.com.np/epay/main";

    $params = [
        'amt'   => $totalAmount,
        'pdc'   => $deliveryCharge,
        'psc'   => $serviceCharge,
        'txAmt' => $taxAmount,
        'tAmt'  => $totalAmount,
        'pid'   => $txnId,
        'scd'   => 'EPAYTEST',

        // Change these URLs to your actual website URLs
        'su'    => 'http://yourdomain.com/checkout-success.php',
        'fu'    => 'http://yourdomain.com/checkout-failure.php'
    ];

    /*
    |--------------------------------------------------------------------------
    | Save Order
    |--------------------------------------------------------------------------
    */
    $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

    $orderData = json_encode($_SESSION['cart']);

    /*
    | Use prepared statement for safer database insertion
    |--------------------------------------------------------------------------
    */
    $insertQuery = "INSERT INTO orders
                    (TransactionID, UserID, OrderData, Amount, Status)
                    VALUES (?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($con, $insertQuery);

    if ($stmt) {

        $status = 'pending';

        mysqli_stmt_bind_param(
            $stmt,
            "sisds",
            $txnId,
            $userId,
            $orderData,
            $totalAmount,
            $status
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    /*
    |--------------------------------------------------------------------------
    | Redirect to eSewa
    |--------------------------------------------------------------------------
    */
    header("Location: " . $esewaUrl . "?" . http_build_query($params));
    exit();
}

/*
|--------------------------------------------------------------------------
| Header
|--------------------------------------------------------------------------
*/
require __DIR__ . '/includes/header.php';
?>

<style>

/* =========================================================
   PAGE PROTECTION
   ========================================================= */

/* Disable text selection */
.checkout,
.checkout *,
.card,
.card *,
.table,
.table *,
h1, h2, h3, h4, h5, h6,
label,
.badge,
.price {
    user-select: none;
    -webkit-user-select: none;
    -moz-user-select: none;
    -ms-user-select: none;
}

/* Allow text selection inside form fields */
input,
textarea,
select {
    user-select: text !important;
    -webkit-user-select: text !important;
    -moz-user-select: text !important;
    -ms-user-select: text !important;
}

/* Disable image dragging */
img {
    -webkit-user-drag: none;
    user-drag: none;
    user-select: none;
    -webkit-user-select: none;
    -moz-user-select: none;
    pointer-events: auto;
}

/* Disable selection on buttons and links */
button,
a,
.btn,
.dropdown-menu,
.dropdown-item {
    user-select: none;
    -webkit-user-select: none;
    -moz-user-select: none;
}

/* Smooth card appearance */
.checkout .card {
    border: none;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
}

/* Payment logo */
.payment-methods img {
    -webkit-user-drag: none;
    user-select: none;
}

</style>

<section class="checkout py-5">

    <div class="container">

        <div class="row">

            <!-- =====================================================
                 BILLING DETAILS
                 ===================================================== -->
            <div class="col-md-7">

                <div class="card mb-4">

                    <div class="card-header bg-primary text-white">

                        <h4 class="mb-0">
                            Billing Details
                        </h4>

                    </div>

                    <div class="card-body">

                        <form method="post" id="checkoutForm">

                            <div class="row mb-3">

                                <div class="col-md-6">

                                    <label class="form-label">
                                        First Name
                                    </label>

                                    <input
                                        type="text"
                                        name="first_name"
                                        class="form-control"
                                        required
                                    >

                                </div>

                                <div class="col-md-6">

                                    <label class="form-label">
                                        Last Name
                                    </label>

                                    <input
                                        type="text"
                                        name="last_name"
                                        class="form-control"
                                        required
                                    >

                                </div>

                            </div>


                            <div class="mb-3">

                                <label class="form-label">
                                    Email
                                </label>

                                <input
                                    type="email"
                                    name="email"
                                    class="form-control"
                                    required
                                >

                            </div>


                            <div class="mb-3">

                                <label class="form-label">
                                    Phone Number
                                </label>

                                <input
                                    type="tel"
                                    name="phone"
                                    class="form-control"
                                    required
                                >

                            </div>


                            <div class="mb-3">

                                <label class="form-label">
                                    Address
                                </label>

                                <input
                                    type="text"
                                    name="address"
                                    class="form-control"
                                    required
                                >

                            </div>


                            <div class="row mb-3">

                                <div class="col-md-6">

                                    <label class="form-label">
                                        City
                                    </label>

                                    <input
                                        type="text"
                                        name="city"
                                        class="form-control"
                                        required
                                    >

                                </div>

                                <div class="col-md-6">

                                    <label class="form-label">
                                        Zip Code
                                    </label>

                                    <input
                                        type="text"
                                        name="zip"
                                        class="form-control"
                                        required
                                    >

                                </div>

                            </div>


                            <div class="form-check mb-4">

                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    id="saveInfo"
                                >

                                <label
                                    class="form-check-label"
                                    for="saveInfo"
                                >
                                    Save this information for next time
                                </label>

                            </div>

                        </form>

                    </div>

                </div>

            </div>


            <!-- =====================================================
                 ORDER SUMMARY
                 ===================================================== -->
            <div class="col-md-5">

                <div class="card">

                    <div class="card-header bg-primary text-white">

                        <h4 class="mb-0">
                            Your Order
                        </h4>

                    </div>

                    <div class="card-body">

                        <table class="table">

                            <thead>

                                <tr>

                                    <th>
                                        Product
                                    </th>

                                    <th>
                                        Total
                                    </th>

                                </tr>

                            </thead>


                            <tbody>

                                <?php foreach ($_SESSION['cart'] as $item): ?>

                                    <tr>

                                        <td>
                                            <?php
                                            echo htmlspecialchars(
                                                $item['title'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            );
                                            ?>

                                            ×

                                            <?php
                                            echo (int)$item['quantity'];
                                            ?>
                                        </td>

                                        <td>
                                            $
                                            <?php
                                            echo number_format(
                                                $item['price'] * $item['quantity'],
                                                2
                                            );
                                            ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>


                                <tr>

                                    <th>
                                        Subtotal
                                    </th>

                                    <td>
                                        $
                                        <?php
                                        echo number_format($total, 2);
                                        ?>
                                    </td>

                                </tr>


                                <tr>

                                    <th>
                                        Shipping
                                    </th>

                                    <td>
                                        FREE
                                    </td>

                                </tr>


                                <tr>

                                    <th>
                                        Total
                                    </th>

                                    <td>
                                        $
                                        <?php
                                        echo number_format($total, 2);
                                        ?>
                                    </td>

                                </tr>

                            </tbody>

                        </table>


                        <!-- =================================================
                             PAYMENT METHOD
                             ================================================= -->
                        <div class="payment-methods mb-4">

                            <h5 class="mb-3">
                                Payment Method
                            </h5>

                            <div class="form-check">

                                <input
                                    class="form-check-input"
                                    type="radio"
                                    name="payment"
                                    id="esewa"
                                    checked
                                >

                                <label
                                    class="form-check-label"
                                    for="esewa"
                                >

                                    <img
                                        src="images/esewa-logo.png"
                                        alt="eSewa"
                                        style="height: 30px;"
                                        draggable="false"
                                    >

                                </label>

                            </div>

                        </div>


                        <!-- =================================================
                             PLACE ORDER
                             ================================================= -->
                        <button
                            type="submit"
                            form="checkoutForm"
                            name="checkout"
                            class="btn btn-primary w-100 py-3"
                        >
                            Place Order
                        </button>

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>


<script>

/* =========================================================
   DISABLE RIGHT CLICK
   ========================================================= */

document.addEventListener('contextmenu', function (e) {

    e.preventDefault();

    return false;

});


/* =========================================================
   DISABLE IMAGE DRAGGING
   ========================================================= */

document.addEventListener('dragstart', function (e) {

    if (e.target.tagName === 'IMG') {

        e.preventDefault();

        return false;

    }

});


/* =========================================================
   DISABLE IMAGE SELECTION
   ========================================================= */

document.addEventListener('selectstart', function (e) {

    if (e.target.tagName === 'IMG') {

        e.preventDefault();

        return false;

    }

});


/* =========================================================
   KEYBOARD PROTECTION
   ========================================================= */

document.addEventListener('keydown', function (e) {

    /*
     * Ctrl + S
     * Save page
     */
    if (
        e.ctrlKey &&
        e.key.toLowerCase() === 's'
    ) {

        e.preventDefault();

        return false;

    }


    /*
     * Ctrl + U
     * View source
     */
    if (
        e.ctrlKey &&
        e.key.toLowerCase() === 'u'
    ) {

        e.preventDefault();

        return false;

    }


    /*
     * Ctrl + Shift + I
     * Developer Tools
     */
    if (
        e.ctrlKey &&
        e.shiftKey &&
        e.key.toLowerCase() === 'i'
    ) {

        e.preventDefault();

        return false;

    }


    /*
     * Ctrl + Shift + J
     * Developer Console
     */
    if (
        e.ctrlKey &&
        e.shiftKey &&
        e.key.toLowerCase() === 'j'
    ) {

        e.preventDefault();

        return false;

    }


    /*
     * Ctrl + Shift + C
     * Inspect Element
     */
    if (
        e.ctrlKey &&
        e.shiftKey &&
        e.key.toLowerCase() === 'c'
    ) {

        e.preventDefault();

        return false;

    }


    /*
     * F12
     * Developer Tools
     */
    if (e.key === 'F12') {

        e.preventDefault();

        return false;

    }

});


/* =========================================================
   EXTRA IMAGE PROTECTION
   ========================================================= */

document.querySelectorAll('img').forEach(function (img) {

    img.addEventListener('contextmenu', function (e) {

        e.preventDefault();

        return false;

    });


    img.addEventListener('dragstart', function (e) {

        e.preventDefault();

        return false;

    });


    img.addEventListener('selectstart', function (e) {

        e.preventDefault();

        return false;

    });

});

</script>


<?php
require __DIR__ . '/includes/footer.php';
?>
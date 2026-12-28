
<?php
session_start();
include('includes/dbconnection.php');

if (!isset($_SESSION['user_id'])) {
    $pid = isset($_GET['pid']) && is_numeric($_GET['pid']) ? intval($_GET['pid']) : 0;
    $quantity = isset($_GET['quantity']) && is_numeric($_GET['quantity']) ? intval($_GET['quantity']) : 1;

    header(
        "Location: auth/login.php?redirect=" .
        urlencode("buy.php?pid=" . $pid . "&quantity=" . $quantity)
    );
    exit();
}

if (!isset($_GET['pid']) || !is_numeric($_GET['pid'])) {
    header("Location: product.php");
    exit();
}

$pid = intval($_GET['pid']);

$quantity = 1;

if (isset($_GET['quantity']) && is_numeric($_GET['quantity'])) {
    $quantity = intval($_GET['quantity']);
}

if ($quantity < 1) {
    $quantity = 1;
}

$ret = mysqli_query(
    $con,
    "SELECT * FROM photograph WHERE ID = '$pid'"
);

if (mysqli_num_rows($ret) == 0) {
    echo "<div class='alert alert-danger text-center mt-5'>Product not found.</div>";
    exit();
}

$product = mysqli_fetch_assoc($ret);

$unitPrice = (float)$product['SellingPricing'];

$totalPrice = $unitPrice * $quantity;

$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $postedQuantity = isset($_POST['quantity'])
        ? intval($_POST['quantity'])
        : 1;

    if ($postedQuantity < 1) {
        $postedQuantity = 1;
    }

    $quantity = $postedQuantity;

    $ret = mysqli_query(
        $con,
        "SELECT SellingPricing FROM photograph WHERE ID = '$pid'"
    );

    if (mysqli_num_rows($ret) == 0) {
        $errorMsg = "Product not found.";
    } else {

        $latestProduct = mysqli_fetch_assoc($ret);

        $unitPrice = (float)$latestProduct['SellingPricing'];

        $totalPrice = $unitPrice * $quantity;

        $userId = intval($_SESSION['user_id']);

        $orderId = "ORDER" . time() . rand(1000, 9999);

        $totalPriceForDB = number_format(
            $totalPrice,
            2,
            '.',
            ''
        );

        $query = "INSERT INTO orders 
            (
                UserID,
                ProductID,
                Quantity,
                TotalAmount,
                OrderDate,
                PaymentStatus,
                OrderID
            ) 
            VALUES 
            (
                '$userId',
                '$pid',
                '$quantity',
                '$totalPriceForDB',
                NOW(),
                'Pending',
                '$orderId'
            )";

        if (mysqli_query($con, $query)) {

            $merchantCode = 'EPAYTEST';

            $secretKey = '8gBm/:&EnhH.1/q';

            $successUrl =
                'http://localhost/main/payment-success.php';

            $failureUrl =
                'http://localhost/main/payment-fail.php';

            $fields = [
                'amount' => $totalPriceForDB,
                'tax_amount' => 0,
                'total_amount' => $totalPriceForDB,
                'transaction_uuid' => $orderId,
                'product_code' => $merchantCode,
                'product_service_charge' => 0,
                'product_delivery_charge' => 0,
                'success_url' => $successUrl,
                'failure_url' => $failureUrl,
                'signed_field_names' =>
                    'total_amount,transaction_uuid,product_code',
            ];

            $signatureString =
                "total_amount={$fields['total_amount']}," .
                "transaction_uuid={$fields['transaction_uuid']}," .
                "product_code={$fields['product_code']}";

            $fields['signature'] = base64_encode(
                hash_hmac(
                    'SHA256',
                    $signatureString,
                    $secretKey,
                    true
                )
            );

            echo "
            <form
                id='esewaForm'
                action='https://rc-epay.esewa.com.np/api/epay/main/v2/form'
                method='POST'
            >";

            foreach ($fields as $key => $value) {

                echo "
                <input
                    type='hidden'
                    name='" . htmlspecialchars($key, ENT_QUOTES, 'UTF-8') . "'
                    value='" . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . "'
                >";
            }

            echo "
            </form>

            <script>
                document.getElementById('esewaForm').submit();
            </script>
            ";

            exit();

        } else {

            $errorMsg = "Order failed. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Confirm Your Purchase</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: linear-gradient(
                to right,
                #f8f9fa,
                #e0f7fa
            );

            font-family: 'Poppins', sans-serif;
        }

        .purchase-card {
            max-width: 800px;
            margin: 80px auto;
            background: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .btn-success {
            background: #28a745;
            border: none;
            transition: all 0.3s ease;
        }

        .btn-success:hover {
            background: #218838;
        }

        .price-box {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
        }

    </style>

</head>

<body>

<div class="container">

    <div class="purchase-card">

        <?php if (!empty($errorMsg)): ?>

            <div class="alert alert-danger text-center">

                <?php
                echo htmlspecialchars(
                    $errorMsg,
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>

            </div>

        <?php endif; ?>

        <div class="mb-3 text-start">

            <button
                onclick="history.back();"
                class="btn btn-outline-secondary"
            >
                ← Go Back
            </button>

        </div>

        <h2 class="text-center mb-4 text-primary">
            Confirm Your Purchase
        </h2>

        <div class="row align-items-center">

            <div class="col-md-6 text-center">

                <img
                    src="admin/images/watermark/<?php echo htmlspecialchars($product['Image'], ENT_QUOTES, 'UTF-8'); ?>"
                    class="img-fluid rounded shadow"
                    alt="Product Image"
                    style="max-height:300px;"
                >

            </div>

            <div class="col-md-6">

                <h3 class="mb-3">

                    <?php
                    echo htmlspecialchars(
                        $product['Title'],
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>

                </h3>

                <div class="price-box mb-3">

                    <p class="mb-2">
                        Unit Price:
                        <strong>
                            NRP
                            <?php
                            echo number_format(
                                $unitPrice,
                                2
                            );
                            ?>
                        </strong>
                    </p>

                    <p class="mb-2">
                        Number of Images:
                        <strong id="quantityDisplay">
                            <?php echo $quantity; ?>
                        </strong>
                    </p>

                    <p class="mb-0">
                        Total Price:
                        <strong
                            id="totalPrice"
                            class="text-success"
                        >
                            NRP
                            <?php
                            echo number_format(
                                $totalPrice,
                                2
                            );
                            ?>
                        </strong>
                    </p>

                </div>

                <form method="POST" id="purchaseForm">

                    <input
                        type="hidden"
                        name="quantity"
                        id="quantity"
                        value="<?php echo $quantity; ?>"
                    >

                    <button
                        type="submit"
                        class="btn btn-success w-100 py-2"
                    >
                        💰 Confirm & Pay with eSewa
                    </button>

                </form>

            </div>

        </div>

    </div>

</div>

<script>

const unitPrice = <?php echo json_encode($unitPrice); ?>;

const quantityInput =
    document.getElementById('quantity');

const quantityDisplay =
    document.getElementById('quantityDisplay');

const totalPriceDisplay =
    document.getElementById('totalPrice');

function updateTotalPrice() {

    let quantity =
        parseInt(quantityInput.value) || 1;

    if (quantity < 1) {
        quantity = 1;
    }

    const total =
        unitPrice * quantity;

    quantityInput.value = quantity;

    quantityDisplay.textContent = quantity;

    totalPriceDisplay.textContent =
        'NRP ' + total.toFixed(2);
}

updateTotalPrice();

</script>

</body>

</html>

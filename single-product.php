
<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_GET['pid'])) {
    header("Location: product.php");
    exit();
}

$pid = intval($_GET['pid']);

include('includes/header.php');

$ret = mysqli_query(
    $con,
    "SELECT 
        photo_type.ID AS atid,
        photo_type.ArtType AS typename,
        photo_medium.ID AS amid,
        photo_medium.ArtMedium AS amname,
        photograph.ID AS apid,
        photgrapher.Name,
        photograph.Title,
        photograph.Dimension,
        photograph.Orientation,
        photograph.Size,
        photograph.Artist,
        photograph.ArtType,
        photograph.ArtMedium,
        photograph.SellingPricing,
        photograph.Description,
        photograph.Image,
        photograph.Image1,
        photograph.Image2,
        photograph.Image3,
        photograph.Image4,
        photograph.RefNum
    FROM photograph
    JOIN photo_type ON photo_type.ID = photograph.ArtType
    JOIN photo_medium ON photo_medium.ID = photograph.ArtMedium
    JOIN photgrapher ON photgrapher.ID = photograph.Artist
    WHERE photograph.ID = '$pid'"
);

if (mysqli_num_rows($ret) == 0) {
    header("Location: product.php");
    exit();
}

$row = mysqli_fetch_array($ret);

$isPurchased = false;

if (isset($_SESSION['user_id'])) {
    $userId = intval($_SESSION['user_id']);

    $checkPurchase = mysqli_query(
        $con,
        "SELECT * FROM orders 
         WHERE UserID = '$userId' 
         AND ProductID = '$pid' 
         AND PaymentStatus = 'Completed'"
    );

    if (mysqli_num_rows($checkPurchase) > 0) {
        $isPurchased = true;
    }
}
?>

<style>
body,
.product-page,
.product-page *,
.product-card,
.product-card *,
.breadcrumb,
.card,
.card *,
.share-buttons,
.nav-tabs,
.tab-content {
    user-select: none;
    -webkit-user-select: none;
    -moz-user-select: none;
    -ms-user-select: none;
}

input,
textarea,
select {
    user-select: text !important;
    -webkit-user-select: text !important;
    -moz-user-select: text !important;
    -ms-user-select: text !important;
}

img {
    -webkit-user-drag: none !important;
    user-drag: none !important;
    user-select: none !important;
    -webkit-user-select: none !important;
    -moz-user-select: none !important;
    -ms-user-select: none !important;
}

#mainImage {
    -webkit-user-drag: none !important;
    user-select: none !important;
    pointer-events: auto;
}

.thumbnail-image img {
    -webkit-user-drag: none !important;
    user-select: none !important;
    pointer-events: none;
}

.product-card img {
    -webkit-user-drag: none !important;
    user-select: none !important;
    pointer-events: none;
}

button,
a,
.btn,
.badge,
.nav-link {
    user-select: none;
    -webkit-user-select: none;
    -moz-user-select: none;
}

.main-image,
.thumbnail-image {
    user-select: none;
    -webkit-user-select: none;
    -moz-user-select: none;
}

.thumbnail-image {
    cursor: pointer;
}
</style>

<section class="py-5 product-page">
    <div class="container">

        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">

                <li class="breadcrumb-item">
                    <a href="index.php">Home</a>
                </li>

                <li class="breadcrumb-item">
                    <a href="product.php">Products</a>
                </li>

                <li class="breadcrumb-item active" aria-current="page">
                    <?php echo htmlspecialchars($row['Title'], ENT_QUOTES, 'UTF-8'); ?>
                </li>

            </ol>
        </nav>

        <div class="row g-4">

            <div class="col-lg-6 animate__animated animate__fadeInLeft">

                <div class="row g-3">

                    <div class="col-12">

                        <div class="main-image border rounded overflow-hidden">

                            <img
                                src="admin/images/watermark/<?php echo htmlspecialchars($row['Image'], ENT_QUOTES, 'UTF-8'); ?>"
                                class="img-fluid w-100"
                                alt="<?php echo htmlspecialchars($row['Title'], ENT_QUOTES, 'UTF-8'); ?>"
                                id="mainImage"
                                draggable="false"
                                oncontextmenu="return false;"
                                style="height: 500px; object-fit: cover;"
                            >

                        </div>

                    </div>

                    <?php

                    $thumbnails = [
                        $row['Image1'],
                        $row['Image2'],
                        $row['Image3'],
                        $row['Image4']
                    ];

                    foreach ($thumbnails as $thumb) {

                        if (!empty($thumb)) {

                            $safeThumb = htmlspecialchars(
                                $thumb,
                                ENT_QUOTES,
                                'UTF-8'
                            );

                    ?>

                    <div class="col-3">

                        <div
                            class="thumbnail-image border rounded overflow-hidden"
                            onclick="changeMainImage('<?php echo $safeThumb; ?>')"
                            oncontextmenu="return false;"
                        >

                            <img
                                src="admin/images/watermark/<?php echo $safeThumb; ?>"
                                class="img-fluid w-100"
                                alt="Product thumbnail"
                                draggable="false"
                                oncontextmenu="return false;"
                                style="height: 100px; object-fit: cover;"
                            >

                        </div>

                    </div>

                    <?php
                        }
                    }
                    ?>

                </div>

            </div>

            <div class="col-lg-6 animate__animated animate__fadeInRight">

                <h1 class="mb-3">
                    <?php echo htmlspecialchars($row['Title'], ENT_QUOTES, 'UTF-8'); ?>
                </h1>

                <div class="d-flex align-items-center mb-3">
                    <span class="badge bg-success">In Stock</span>
                </div>

                <h3 class="price mb-4 text-primary">
                    $<span id="totalPrice">
                        <?php echo number_format($row['SellingPricing'], 2); ?>
                    </span>
                </h3>

                <p class="mb-4">
                    <?php
                    echo htmlspecialchars(
                        substr($row['Description'], 0, 200),
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>...
                </p>

                <div class="d-flex gap-3 mb-4">

                    <div class="input-group" style="width: 120px;">

                        <button
                            class="btn btn-outline-secondary"
                            type="button"
                            id="decrement"
                        >
                            -
                        </button>

                        <input
                            type="text"
                            class="form-control text-center"
                            value="1"
                            id="quantity"
                            readonly
                        >

                        <button
                            class="btn btn-outline-secondary"
                            type="button"
                            id="increment"
                        >
                            +
                        </button>

                    </div>

                    <a
                        href="art-enquiry.php?eid=<?php echo $row['apid']; ?>"
                        class="btn btn-primary px-4 flex-grow-1"
                    >
                        Enquire Now
                    </a>

                    <?php if ($isPurchased): ?>

                        <a
                            href="admin/images/originals/<?php echo htmlspecialchars($row['Image'], ENT_QUOTES, 'UTF-8'); ?>"
                            class="btn btn-primary px-4 flex-grow-1"
                            download
                        >
                            📥 Download Image
                        </a>

                    <?php else: ?>

                        <a
                            href="#"
                            class="btn btn-success px-4 flex-grow-1"
                            onclick="handleBuy('<?php echo $row['apid']; ?>'); return false;"
                        >
                            🛒 Buy Now
                        </a>

                    <?php endif; ?>

                    <button
                        class="btn btn-outline-secondary"
                        type="button"
                    >
                        <i class="far fa-heart"></i>
                    </button>

                </div>

                <div class="card mb-4 border-0 shadow-sm">

                    <div class="card-body">

                        <h5 class="card-title">
                            Product Details
                        </h5>

                        <ul class="list-unstyled">

                            <li class="mb-2">
                                <strong>Artist:</strong>
                                <?php echo htmlspecialchars($row['Name'], ENT_QUOTES, 'UTF-8'); ?>
                            </li>

                            <li class="mb-2">
                                <strong>Dimensions:</strong>
                                <?php echo htmlspecialchars($row['Dimension'], ENT_QUOTES, 'UTF-8'); ?>
                            </li>

                            <li class="mb-2">
                                <strong>Size:</strong>
                                <?php echo htmlspecialchars($row['Size'], ENT_QUOTES, 'UTF-8'); ?>
                            </li>

                            <li class="mb-2">
                                <strong>Orientation:</strong>
                                <?php echo htmlspecialchars($row['Orientation'], ENT_QUOTES, 'UTF-8'); ?>
                            </li>

                            <li class="mb-2">
                                <strong>Type:</strong>
                                <?php echo htmlspecialchars($row['typename'], ENT_QUOTES, 'UTF-8'); ?>
                            </li>

                            <li class="mb-2">
                                <strong>Medium:</strong>
                                <?php echo htmlspecialchars($row['amname'], ENT_QUOTES, 'UTF-8'); ?>
                            </li>

                            <li class="mb-0">
                                <strong>Reference:</strong>
                                <?php echo htmlspecialchars($row['RefNum'], ENT_QUOTES, 'UTF-8'); ?>
                            </li>

                        </ul>

                    </div>

                </div>

                <div class="share-buttons">

                    <span class="me-2">Share:</span>

                    <a href="#" class="text-dark me-2">
                        <i class="fab fa-facebook-f"></i>
                    </a>

                    <a href="#" class="text-dark me-2">
                        <i class="fab fa-twitter"></i>
                    </a>

                    <a href="#" class="text-dark me-2">
                        <i class="fab fa-pinterest"></i>
                    </a>

                    <a href="#" class="text-dark">
                        <i class="fas fa-envelope"></i>
                    </a>

                </div>

            </div>

        </div>

        <div class="row mt-5">

            <div class="col-12">

                <ul
                    class="nav nav-tabs"
                    id="productTabs"
                    role="tablist"
                >

                    <li class="nav-item" role="presentation">

                        <button
                            class="nav-link active"
                            id="description-tab"
                            data-bs-toggle="tab"
                            data-bs-target="#description"
                            type="button"
                        >
                            Description
                        </button>

                    </li>

                    <li class="nav-item" role="presentation">

                        <button
                            class="nav-link"
                            id="specs-tab"
                            data-bs-toggle="tab"
                            data-bs-target="#specs"
                            type="button"
                        >
                            Specifications
                        </button>

                    </li>

                </ul>

                <div class="tab-content p-4 border border-top-0 rounded-bottom">

                    <div
                        class="tab-pane fade show active"
                        id="description"
                        role="tabpanel"
                    >

                        <h4 class="mb-4">
                            About This Photo
                        </h4>

                        <p>
                            <?php
                            echo htmlspecialchars(
                                $row['Description'],
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>
                        </p>

                    </div>

                    <div
                        class="tab-pane fade"
                        id="specs"
                        role="tabpanel"
                    >

                        <div class="row">

                            <div class="col-md-6">

                                <h4 class="mb-4">
                                    Technical Details
                                </h4>

                                <ul class="list-unstyled">

                                    <li class="mb-2">
                                        <strong>Resolution:</strong>
                                        High Resolution (300dpi)
                                    </li>

                                    <li class="mb-2">
                                        <strong>File Format:</strong>
                                        JPEG
                                    </li>

                                    <li class="mb-2">
                                        <strong>Color Profile:</strong>
                                        RGB
                                    </li>

                                    <li class="mb-2">
                                        <strong>License:</strong>
                                        Commercial Use
                                    </li>

                                </ul>

                            </div>

                            <div class="col-md-6">

                                <h4 class="mb-4">
                                    Usage Rights
                                </h4>

                                <ul class="list-unstyled">

                                    <li class="mb-2">
                                        <i class="fas fa-check text-success me-2"></i>
                                        Digital and print media
                                    </li>

                                    <li class="mb-2">
                                        <i class="fas fa-check text-success me-2"></i>
                                        Website and social media
                                    </li>

                                    <li class="mb-2">
                                        <i class="fas fa-check text-success me-2"></i>
                                        Advertising and marketing
                                    </li>

                                    <li class="mb-2">
                                        <i class="fas fa-check text-success me-2"></i>
                                        Unlimited prints
                                    </li>

                                </ul>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>

        <div class="row mt-5">

            <div class="col-12">

                <h3 class="mb-4">
                    You May Also Like
                </h3>

                <div class="row g-4">

                    <?php

                    $relatedQuery = mysqli_query(
                        $con,
                        "SELECT photograph.*, 
                                photgrapher.Name as ArtistName
                         FROM photograph
                         JOIN photgrapher
                             ON photgrapher.ID = photograph.Artist
                         WHERE photograph.ArtType = (
                             SELECT ArtType
                             FROM photograph
                             WHERE ID = '$pid'
                         )
                         AND photograph.ID != '$pid'
                         ORDER BY RAND()
                         LIMIT 4"
                    );

                    while ($related = mysqli_fetch_array($relatedQuery)) {

                    ?>

                    <div class="col-lg-3 col-md-6">

                        <div
                            class="card product-card h-100 border-0 shadow-sm"
                            onclick="window.location.href='single-product.php?pid=<?php echo $related['ID']; ?>';"
                            style="cursor: pointer;"
                        >

                            <div class="position-relative overflow-hidden">

                                <img
                                    src="admin/images/watermark/<?php echo htmlspecialchars($related['Image'], ENT_QUOTES, 'UTF-8'); ?>"
                                    class="card-img-top"
                                    alt="<?php echo htmlspecialchars($related['Title'], ENT_QUOTES, 'UTF-8'); ?>"
                                    draggable="false"
                                    oncontextmenu="return false;"
                                    style="height: 250px; object-fit: cover; width: 100%;"
                                >

                                <?php
                                if (
                                    isset($related['created_at']) &&
                                    $related['created_at'] >
                                    date('Y-m-d', strtotime('-7 days'))
                                ):
                                ?>

                                    <span class="badge bg-success position-absolute top-0 end-0 m-2">
                                        New
                                    </span>

                                <?php endif; ?>

                            </div>

                            <div class="card-body">

                                <h5 class="card-title text-truncate">

                                    <?php
                                    echo htmlspecialchars(
                                        $related['Title'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    );
                                    ?>

                                </h5>

                                <p class="text-muted small mb-2 text-truncate">

                                    By

                                    <?php
                                    echo htmlspecialchars(
                                        $related['ArtistName'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    );
                                    ?>

                                </p>

                                <div class="d-flex justify-content-between align-items-center">

                                    <span class="price fw-bold text-primary">

                                        $

                                        <?php
                                        echo number_format(
                                            $related['SellingPricing'],
                                            2
                                        );
                                        ?>

                                    </span>

                                    <a
                                        href="single-product.php?pid=<?php echo $related['ID']; ?>"
                                        class="btn btn-sm btn-success"
                                    >
                                        Enquire
                                    </a>

                                </div>

                            </div>

                        </div>

                    </div>

                    <?php
                    }
                    ?>

                </div>

            </div>

        </div>

    </div>
</section>

<div
    class="modal fade"
    id="loginModal"
    tabindex="-1"
    aria-hidden="true"
>

    <div class="modal-dialog">

        <div class="modal-content p-4">

            <h5 class="modal-title mb-3">
                Login or Register to Continue
            </h5>

            <?php if (isset($_GET['error'])): ?>

                <div class="alert alert-danger">

                    <?php
                    echo htmlspecialchars(
                        $_GET['error'],
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>

                </div>

            <?php endif; ?>

            <ul
                class="nav nav-tabs mb-3"
                role="tablist"
            >

                <li class="nav-item">

                    <a
                        class="nav-link active"
                        data-bs-toggle="tab"
                        href="#loginTab"
                    >
                        Login
                    </a>

                </li>

                <li class="nav-item">

                    <a
                        class="nav-link"
                        data-bs-toggle="tab"
                        href="#registerTab"
                    >
                        Register
                    </a>

                </li>

            </ul>

            <div class="tab-content">

                <div
                    class="tab-pane fade show active"
                    id="loginTab"
                >

                    <form
                        method="POST"
                        action="auth/login.php"
                        onsubmit="return validateLoginForm();"
                    >

                        <input
                            type="email"
                            name="email"
                            id="loginEmail"
                            class="form-control mb-2"
                            placeholder="Email"
                            required
                        >

                        <input
                            type="password"
                            name="password"
                            id="loginPassword"
                            class="form-control mb-2"
                            placeholder="Password"
                            required
                        >

                        <input
                            type="hidden"
                            name="redirect"
                            value="<?php echo htmlspecialchars($_SERVER['REQUEST_URI'], ENT_QUOTES, 'UTF-8'); ?>"
                        >

                        <div class="form-check mb-2">

                            <input
                                class="form-check-input"
                                type="checkbox"
                                id="loginPolicy"
                                required
                            >

                            <label
                                class="form-check-label"
                                for="loginPolicy"
                            >

                                I accept the

                                <a
                                    href="terms.php"
                                    target="_blank"
                                >
                                    Terms
                                </a>

                                &

                                <a
                                    href="privacy.php"
                                    target="_blank"
                                >
                                    Privacy Policy
                                </a>

                            </label>

                        </div>

                        <div
                            id="loginError"
                            class="text-danger small mb-2"
                        ></div>

                        <button
                            type="submit"
                            class="btn btn-primary w-100"
                        >
                            Login
                        </button>

                    </form>

                </div>

                <div
                    class="tab-pane fade"
                    id="registerTab"
                >

                    <form
                        method="POST"
                        action="auth/register.php"
                        onsubmit="return validateRegisterForm();"
                    >

                        <input
                            type="text"
                            name="fullname"
                            id="registerFullName"
                            class="form-control mb-2"
                            placeholder="Full Name"
                            required
                        >

                        <input
                            type="email"
                            name="email"
                            id="registerEmail"
                            class="form-control mb-2"
                            placeholder="Email"
                            required
                        >

                        <input
                            type="password"
                            name="password"
                            id="registerPassword"
                            class="form-control mb-2"
                            placeholder="Password"
                            required
                        >

                        <div class="form-check mb-2">

                            <input
                                class="form-check-input"
                                type="checkbox"
                                id="registerPolicy"
                                required
                            >

                            <label
                                class="form-check-label"
                                for="registerPolicy"
                            >

                                I accept the

                                <a
                                    href="terms.php"
                                    target="_blank"
                                >
                                    Terms
                                </a>

                                &

                                <a
                                    href="privacy.php"
                                    target="_blank"
                                >
                                    Privacy Policy
                                </a>

                            </label>

                        </div>

                        <div
                            id="registerError"
                            class="text-danger small mb-2"
                        ></div>

                        <button
                            type="submit"
                            class="btn btn-success w-100"
                        >
                            Register
                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>

<?php include('footer.php'); ?>

<script>
function changeMainImage(imageName) {
    const mainImage = document.getElementById('mainImage');

    if (mainImage) {
        mainImage.src = 'admin/images/watermark/' + imageName;
    }
}

function validateLoginForm() {
    const email = document.getElementById('loginEmail').value.trim();
    const password = document.getElementById('loginPassword').value.trim();
    const errorDiv = document.getElementById('loginError');

    errorDiv.textContent = '';

    if (!email || !password) {
        errorDiv.textContent = 'All fields are required.';
        return false;
    }

    return true;
}

function validateRegisterForm() {
    const fullname = document.getElementById('registerFullName').value.trim();
    const email = document.getElementById('registerEmail').value.trim();
    const password = document.getElementById('registerPassword').value.trim();
    const errorDiv = document.getElementById('registerError');

    errorDiv.textContent = '';

    if (!fullname || !email || !password) {
        errorDiv.textContent = 'All fields are required.';
        return false;
    }

    if (password.length < 6) {
        errorDiv.textContent = 'Password must be at least 6 characters long.';
        return false;
    }

    return true;
}

function handleBuy(pid) {
    const isLoggedIn =
        <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;

    const quantityInput = document.getElementById('quantity');
    const quantity = parseInt(quantityInput.value) || 1;

    if (isLoggedIn) {
        window.location.href =
            'buy.php?pid=' + pid + '&quantity=' + quantity;
    } else {
        const loginModal = new bootstrap.Modal(
            document.getElementById('loginModal')
        );

        loginModal.show();
    }
}

const basePrice = <?php echo (float)$row['SellingPricing']; ?>;

const incrementButton = document.getElementById('increment');
const decrementButton = document.getElementById('decrement');
const quantityInput = document.getElementById('quantity');
const totalPrice = document.getElementById('totalPrice');

function updateTotalPrice() {

    const quantity = parseInt(quantityInput.value) || 1;

    const total = basePrice * quantity;

    totalPrice.textContent = total.toFixed(2);
}

if (incrementButton) {

    incrementButton.addEventListener('click', function () {

        let value = parseInt(quantityInput.value) || 1;

        value++;

        quantityInput.value = value;

        updateTotalPrice();
    });
}

if (decrementButton) {

    decrementButton.addEventListener('click', function () {

        let value = parseInt(quantityInput.value) || 1;

        if (value > 1) {

            value--;

            quantityInput.value = value;

            updateTotalPrice();
        }
    });
}

updateTotalPrice();

document.addEventListener('contextmenu', function (e) {
    e.preventDefault();
    return false;
});

document.addEventListener('dragstart', function (e) {

    if (e.target && e.target.tagName === 'IMG') {

        e.preventDefault();

        return false;
    }
});

document.addEventListener('selectstart', function (e) {

    if (e.target && e.target.tagName === 'IMG') {

        e.preventDefault();

        return false;
    }
});

document.addEventListener('keydown', function (e) {

    if (
        e.ctrlKey &&
        e.key.toLowerCase() === 's'
    ) {
        e.preventDefault();
        return false;
    }

    if (
        e.ctrlKey &&
        e.key.toLowerCase() === 'u'
    ) {
        e.preventDefault();
        return false;
    }

    if (
        e.ctrlKey &&
        e.shiftKey &&
        e.key.toLowerCase() === 'i'
    ) {
        e.preventDefault();
        return false;
    }

    if (
        e.ctrlKey &&
        e.shiftKey &&
        e.key.toLowerCase() === 'j'
    ) {
        e.preventDefault();
        return false;
    }

    if (
        e.ctrlKey &&
        e.shiftKey &&
        e.key.toLowerCase() === 'c'
    ) {
        e.preventDefault();
        return false;
    }

    if (e.key === 'F12') {

        e.preventDefault();

        return false;
    }
});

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

document.addEventListener('DOMContentLoaded', function () {

    const animateElements =
        document.querySelectorAll('.animate__animated');

    if (typeof IntersectionObserver !== 'undefined') {

        const observer = new IntersectionObserver(
            function (entries) {

                entries.forEach(function (entry) {

                    if (entry.isIntersecting) {

                        const animation =
                            entry.target.dataset.animate;

                        if (animation) {

                            entry.target.classList.add(animation);
                        }

                        observer.unobserve(entry.target);
                    }

                });

            },
            {
                threshold: 0.1
            }
        );

        animateElements.forEach(function (el) {

            observer.observe(el);
        });
    }

});
</script>

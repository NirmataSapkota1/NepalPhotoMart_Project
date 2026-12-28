<?php 
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require __DIR__ . '/includes/dbconnection.php';
require __DIR__ . '/includes/header.php';




$where = [];
$params = [];
$types = '';

$queryParams = $_GET;



if (
    isset($queryParams['cid']) &&
    is_numeric($queryParams['cid'])
) {

    $where[] = "photograph.ArtType = ?";

    $params[] = $queryParams['cid'];

    $types .= 'i';
}




if (
    isset($queryParams['search']) &&
    !empty($queryParams['search'])
) {

    $where[] =
        "(photograph.Title LIKE ? OR photgrapher.Name LIKE ?)";

    $searchTerm =
        '%' . $queryParams['search'] . '%';

    $params[] = $searchTerm;
    $params[] = $searchTerm;

    $types .= 'ss';
}




if (
    isset($queryParams['min_price']) &&
    is_numeric($queryParams['min_price'])
) {

    $where[] =
        "photograph.SellingPricing >= ?";

    $params[] =
        $queryParams['min_price'];

    $types .= 'd';
}




if (
    isset($queryParams['max_price']) &&
    is_numeric($queryParams['max_price'])
) {

    $where[] =
        "photograph.SellingPricing <= ?";

    $params[] =
        $queryParams['max_price'];

    $types .= 'd';
}



$whereClause =
    $where
        ? "WHERE " . implode(" AND ", $where)
        : "";




$orderBy =
    "ORDER BY photograph.ID DESC";


if (isset($queryParams['sort'])) {

    switch ($queryParams['sort']) {

        case 'newest':

            $orderBy =
                "ORDER BY photograph.ID DESC";

            break;


        case 'price_asc':

            $orderBy =
                "ORDER BY photograph.SellingPricing ASC";

            break;


        case 'price_desc':

            $orderBy =
                "ORDER BY photograph.SellingPricing DESC";

            break;


        case 'popular':

            $orderBy =
                "ORDER BY (
                    SELECT COUNT(*)
                    FROM orders
                    WHERE orders.ProductID = photograph.ID
                ) DESC";

            break;

    }

}




$sql = "

    SELECT
        photograph.*,
        photgrapher.Name AS ArtistName

    FROM photograph

    JOIN photgrapher
        ON photgrapher.ID = photograph.Artist

    $whereClause

    $orderBy

    LIMIT 12

";


$stmt =
    mysqli_prepare(
        $con,
        $sql
    );


if ($whereClause) {

    mysqli_stmt_bind_param(
        $stmt,
        $types,
        ...$params
    );

}


mysqli_stmt_execute($stmt);

$query =
    mysqli_stmt_get_result($stmt);



$artTypesQuery =
    mysqli_query(
        $con,
        "SELECT * FROM photo_type"
    );

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        NepalPhotoMart | Photography Collection
    </title>


    <style>

        

        img {

            -webkit-user-drag: none;

            user-drag: none;

            user-select: none;

            -webkit-user-select: none;

            -moz-user-select: none;

        }


        .product-card {

            user-select: none;

            -webkit-user-select: none;

            -moz-user-select: none;

            transition:
                transform 0.3s ease,
                box-shadow 0.3s ease;

        }


        .product-card:hover {

            transform:
                translateY(-5px);

        }


        .product-card img {

            -webkit-user-drag: none;

            user-drag: none;

            user-select: none;

            -webkit-user-select: none;

            -moz-user-select: none;

            pointer-events: auto;

        }


      

        .page-header,
        .product-card,
        .card-header,
        .card-body,
        .badge,
        .price {

            user-select: none;

            -webkit-user-select: none;

            -moz-user-select: none;

        }


        input,
        textarea {

            user-select: text !important;

            -webkit-user-select: text !important;

            -moz-user-select: text !important;

        }



        .dropdown-menu,
        .dropdown-item,
        button,
        a {

            user-select: none;

            -webkit-user-select: none;

            -moz-user-select: none;

        }

    </style>

</head>


<body>



<section class="page-header bg-dark text-white py-5">

    <div class="container">

        <div class="row">

            <div class="col-md-12 text-center">

                <h1 class="display-5">

                    <?php 

                    if (
                        isset($_GET['artname'])
                    ) {

                        echo htmlspecialchars(
                            $_GET['artname']
                        );

                    } else {

                        echo "Our Photography Collection";

                    }

                    ?>

                </h1>

            </div>

        </div>

    </div>

</section>





<section class="py-5">

    <div class="container">

        <div class="row">



            <div class="col-lg-3 mb-4 mb-lg-0">

                <div
                    class="card border-0 shadow-sm sticky-top"
                    style="top: 120px;"
                >


                    <!-- FILTER HEADER -->

                    <div
                        class="card-header bg-white border-bottom"
                    >

                        <h5 class="mb-0">
                            Filters
                        </h5>

                    </div>


                    <div class="card-body">



                        <div class="mb-4">

                            <h6 class="mb-3">
                                Search
                            </h6>


                            <form
                                method="get"
                                action="product.php"
                            >

                                <input
                                    type="text"
                                    name="search"
                                    class="form-control mb-2"
                                    value="<?php
                                        echo isset($_GET['search'])
                                            ? htmlspecialchars($_GET['search'])
                                            : '';
                                    ?>"
                                    placeholder="Photo name..."
                                >


                                <button
                                    type="submit"
                                    class="btn btn-sm btn-primary w-100"
                                >

                                    Search

                                </button>

                            </form>

                        </div>




                        <div class="mb-4">

                            <h6 class="mb-3">
                                Photo Type
                            </h6>


                            <ul class="list-unstyled">

                                <?php

                                while (
                                    $artType =
                                    mysqli_fetch_array(
                                        $artTypesQuery
                                    )
                                ):

                                ?>

                                    <li class="mb-2">

                                        <a
                                            href="product.php?cid=<?php
                                                echo $artType['ID'];
                                            ?>&artname=<?php
                                                echo urlencode(
                                                    $artType['ArtType']
                                                );
                                            ?>"
                                            class="text-decoration-none
                                            <?php
                                            echo (
                                                isset($_GET['cid']) &&
                                                $_GET['cid'] ==
                                                    $artType['ID']
                                            )
                                                ? 'text-primary fw-bold'
                                                : '';
                                            ?>"
                                        >

                                            <?php

                                            echo htmlspecialchars(
                                                $artType['ArtType']
                                            );

                                            ?>

                                        </a>

                                    </li>

                                <?php endwhile; ?>

                            </ul>

                        </div>



                      

                        <div class="mb-4">

                            <h6 class="mb-3">
                                Price Range
                            </h6>


                            <form
                                method="get"
                                action="product.php"
                            >


                                <?php

                                if (
                                    isset($_GET['cid'])
                                ):

                                ?>

                                    <input
                                        type="hidden"
                                        name="cid"
                                        value="<?php
                                            echo htmlspecialchars(
                                                $_GET['cid']
                                            );
                                        ?>"
                                    >


                                    <input
                                        type="hidden"
                                        name="artname"
                                        value="<?php
                                            echo isset($_GET['artname'])
                                                ? htmlspecialchars(
                                                    $_GET['artname']
                                                )
                                                : '';
                                        ?>"
                                    >

                                <?php endif; ?>


                                <div class="range-slider">


                                    <!-- MIN PRICE -->

                                    <input
                                        type="range"
                                        class="form-range"
                                        min="0"
                                        max="1000000"
                                        step="10"
                                        name="min_price"
                                        value="<?php
                                            echo isset(
                                                $_GET['min_price']
                                            )
                                                ? $_GET['min_price']
                                                : '0';
                                        ?>"
                                    >


                                    <!-- MAX PRICE -->

                                    <input
                                        type="range"
                                        class="form-range"
                                        min="0"
                                        max="1000000"
                                        step="10"
                                        name="max_price"
                                        value="<?php
                                            echo isset(
                                                $_GET['max_price']
                                            )
                                                ? $_GET['max_price']
                                                : '1000000';
                                        ?>"
                                    >


                                    <div
                                        class="d-flex
                                        justify-content-between
                                        mt-2"
                                    >

                                        <span>

                                            NRP

                                            <span id="minValue">

                                                <?php

                                                echo isset(
                                                    $_GET['min_price']
                                                )
                                                    ? $_GET['min_price']
                                                    : '0';

                                                ?>

                                            </span>

                                        </span>


                                        <span>

                                            NRP

                                            <span id="maxValue">

                                                <?php

                                                echo isset(
                                                    $_GET['max_price']
                                                )
                                                    ? $_GET['max_price']
                                                    : '1000000';

                                                ?>

                                            </span>

                                        </span>

                                    </div>

                                </div>


                                <button
                                    type="submit"
                                    class="btn btn-primary w-100 mt-2"
                                >

                                    Apply Price Filter

                                </button>

                            </form>

                        </div>



                       

                        <?php

                        if (!empty($_GET)):

                        ?>

                            <a
                                href="product.php"
                                class="btn btn-outline-secondary w-100"
                            >

                                Reset All Filters

                            </a>

                        <?php endif; ?>


                    </div>

                </div>

            </div>



          

            <div class="col-lg-9">


                <!-- SORTING -->

                <div class="row mb-4">


                    <div class="col-md-6">

                        <p class="mb-0">

                            Showing

                            <?php

                            echo mysqli_num_rows(
                                $query
                            );

                            ?>

                            results

                        </p>

                    </div>


                    <div class="col-md-6 text-md-end">


                        <div
                            class="dropdown d-inline-block"
                        >


                            <button
                                class="btn btn-outline-secondary dropdown-toggle"
                                type="button"
                                id="sortDropdown"
                                data-bs-toggle="dropdown"
                            >

                                <?php

                                $sortText =
                                    "Sort By";


                                if (
                                    isset($_GET['sort'])
                                ) {

                                    switch (
                                        $_GET['sort']
                                    ) {

                                        case 'newest':

                                            $sortText =
                                                "Newest First";

                                            break;


                                        case 'price_asc':

                                            $sortText =
                                                "Price: Low to High";

                                            break;


                                        case 'price_desc':

                                            $sortText =
                                                "Price: High to Low";

                                            break;


                                        case 'popular':

                                            $sortText =
                                                "Most Popular";

                                            break;

                                    }

                                }


                                echo $sortText;

                                ?>

                            </button>


                            <ul
                                class="dropdown-menu dropdown-menu-end"
                            >

                                <li>

                                    <a
                                        class="dropdown-item"
                                        href="?<?php
                                            echo http_build_query(
                                                array_merge(
                                                    $_GET,
                                                    [
                                                        'sort' =>
                                                            'newest'
                                                    ]
                                                )
                                            );
                                        ?>"
                                    >

                                        Newest First

                                    </a>

                                </li>


                                <li>

                                    <a
                                        class="dropdown-item"
                                        href="?<?php
                                            echo http_build_query(
                                                array_merge(
                                                    $_GET,
                                                    [
                                                        'sort' =>
                                                            'price_asc'
                                                    ]
                                                )
                                            );
                                        ?>"
                                    >

                                        Price: Low to High

                                    </a>

                                </li>


                                <li>

                                    <a
                                        class="dropdown-item"
                                        href="?<?php
                                            echo http_build_query(
                                                array_merge(
                                                    $_GET,
                                                    [
                                                        'sort' =>
                                                            'price_desc'
                                                    ]
                                                )
                                            );
                                        ?>"
                                    >

                                        Price: High to Low

                                    </a>

                                </li>


                                <li>

                                    <a
                                        class="dropdown-item"
                                        href="?<?php
                                            echo http_build_query(
                                                array_merge(
                                                    $_GET,
                                                    [
                                                        'sort' =>
                                                            'popular'
                                                    ]
                                                )
                                            );
                                        ?>"
                                    >

                                        Most Popular

                                    </a>

                                </li>

                            </ul>

                        </div>

                    </div>

                </div>




                <div class="row g-4">


                    <?php

                    if (
                        mysqli_num_rows($query) > 0
                    ):

                    ?>


                        <?php

                        while (
                            $row =
                            mysqli_fetch_array($query)
                        ):

                        ?>


                            <div
                                class="col-xl-4 col-md-6"
                            >


                                <div
                                    class="card
                                    product-card
                                    h-100
                                    border-0
                                    shadow-sm"
                                >


                                    <a
                                        href="single-product.php?pid=<?php
                                            echo $row['ID'];
                                        ?>"
                                        class="text-decoration-none text-dark"
                                    >


                                        <!-- IMAGE -->

                                        <div
                                            class="position-relative overflow-hidden"
                                        >

                                            <img
                                                src="admin/images/watermark/<?php
                                                    echo htmlspecialchars(
                                                        $row['Image']
                                                    );
                                                ?>"
                                                class="card-img-top"
                                                alt="<?php
                                                    echo htmlspecialchars(
                                                        $row['Title']
                                                    );
                                                ?>"
                                                style="
                                                    height: 250px;
                                                    object-fit: cover;
                                                "
                                                draggable="false"
                                            >


                                            <!-- NEW BADGE -->

                                            <?php

                                            if (
                                                $row['created_at'] >
                                                date(
                                                    'Y-m-d',
                                                    strtotime(
                                                        '-7 days'
                                                    )
                                                )
                                            ):

                                            ?>

                                                <span
                                                    class="
                                                    badge
                                                    bg-success
                                                    position-absolute
                                                    top-0
                                                    end-0
                                                    m-2
                                                    "
                                                >

                                                    New

                                                </span>

                                            <?php endif; ?>

                                        </div>



                                        <!-- CARD BODY -->

                                        <div
                                            class="card-body"
                                        >


                                            <h5
                                                class="card-title"
                                            >

                                                <?php

                                                echo htmlspecialchars(
                                                    $row['Title']
                                                );

                                                ?>

                                            </h5>


                                            <p
                                                class="
                                                text-muted
                                                small
                                                mb-2
                                                "
                                            >

                                                By

                                                <?php

                                                echo htmlspecialchars(
                                                    $row['ArtistName']
                                                );

                                                ?>

                                            </p>


                                            <div
                                                class="
                                                d-flex
                                                justify-content-between
                                                align-items-center
                                                "
                                            >


                                                <span
                                                    class="
                                                    price
                                                    fw-bold
                                                    text-primary
                                                    "
                                                >

                                                    NRP

                                                    <?php

                                                    echo number_format(
                                                        $row[
                                                            'SellingPricing'
                                                        ],
                                                        2
                                                    );

                                                    ?>

                                                </span>


                                                <span
                                                    class="
                                                    text-success
                                                    small
                                                    "
                                                >

                                                    Click to Enquire

                                                </span>

                                            </div>

                                        </div>

                                    </a>

                                </div>

                            </div>


                        <?php endwhile; ?>


                    <?php else: ?>


                        <!-- NO PRODUCTS -->

                        <div
                            class="col-12 text-center py-5"
                        >

                            <div
                                class="alert alert-info"
                            >

                                No products found matching
                                your criteria.

                            </div>


                            <a
                                href="product.php"
                                class="btn btn-primary"
                            >

                                Browse All Products

                            </a>

                        </div>


                    <?php endif; ?>


                </div>




                <nav
                    aria-label="Page navigation"
                    class="mt-5"
                >

                    <ul
                        class="pagination justify-content-center"
                    >

                        <li
                            class="page-item disabled"
                        >

                            <a
                                class="page-link"
                                href="#"
                                tabindex="-1"
                            >

                                Previous

                            </a>

                        </li>


                        <li
                            class="page-item active"
                        >

                            <a
                                class="page-link"
                                href="#"
                            >

                                1

                            </a>

                        </li>


                        <li class="page-item">

                            <a
                                class="page-link"
                                href="#"
                            >

                                2

                            </a>

                        </li>


                        <li class="page-item">

                            <a
                                class="page-link"
                                href="#"
                            >

                                3

                            </a>

                        </li>


                        <li class="page-item">

                            <a
                                class="page-link"
                                href="#"
                            >

                                Next

                            </a>

                        </li>

                    </ul>

                </nav>


            </div>

        </div>

    </div>

</section>



<?php



require __DIR__ . '/includes/footer.php';

?>




<script>

    document.addEventListener(
        'DOMContentLoaded',
        function() {


           

            const priceMin =
                document.querySelector(
                    'input[name="min_price"]'
                );


            const priceMax =
                document.querySelector(
                    'input[name="max_price"]'
                );


            const minValue =
                document.getElementById(
                    'minValue'
                );


            const maxValue =
                document.getElementById(
                    'maxValue'
                );


            if (
                priceMin &&
                priceMax
            ) {


                /* MIN PRICE */

                priceMin.addEventListener(
                    'input',
                    function() {

                        minValue.textContent =
                            this.value;


                        if (
                            parseInt(
                                priceMax.value
                            ) <
                            parseInt(
                                this.value
                            )
                        ) {

                            priceMax.value =
                                this.value;

                            maxValue.textContent =
                                this.value;

                        }

                    }
                );


                /* MAX PRICE */

                priceMax.addEventListener(
                    'input',
                    function() {

                        maxValue.textContent =
                            this.value;


                        if (
                            parseInt(
                                priceMin.value
                            ) >
                            parseInt(
                                this.value
                            )
                        ) {

                            priceMin.value =
                                this.value;

                            minValue.textContent =
                                this.value;

                        }

                    }
                );

            }

        }
    );



    document.addEventListener(
        'contextmenu',
        function(e) {

            e.preventDefault();

            return false;

        }
    );



   

    document.addEventListener(
        'dragstart',
        function(e) {

            if (
                e.target.tagName === 'IMG'
            ) {

                e.preventDefault();

                return false;

            }

        }
    );



  

    document.addEventListener(
        'selectstart',
        function(e) {

            if (
                e.target.tagName === 'IMG'
            ) {

                e.preventDefault();

                return false;

            }

        }
    );




    document.addEventListener(
        'keydown',
        function(e) {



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


           

            if (
                e.key === 'F12'
            ) {

                e.preventDefault();

                return false;

            }

        }
    );





    document
        .querySelectorAll('img')
        .forEach(
            function(img) {


                /* RIGHT CLICK */

                img.addEventListener(
                    'contextmenu',
                    function(e) {

                        e.preventDefault();

                        return false;

                    }
                );


                /* DRAGGING */

                img.addEventListener(
                    'dragstart',
                    function(e) {

                        e.preventDefault();

                        return false;

                    }
                );


                /* SELECTION */

                img.addEventListener(
                    'selectstart',
                    function(e) {

                        e.preventDefault();

                        return false;

                    }
                );

            }
        );

</script>


</body>

</html>
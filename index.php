<?php
session_start();
error_reporting(0);
include('includes/dbconnection.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title>NepalPhotoMart | Buy & Sell Premium Photography</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

  <style>
    :root {
      --primary: #000000;
      --secondary: #ffffff;
      --accent: #e63946;
      --bg-light: #f8f9fa;
      --text-dark: #212529;
      --text-muted: #6c757d;
      --radius: 0.5rem;
    }

    body {
      font-family: 'Inter', sans-serif;
      background-color: var(--secondary);
      color: var(--text-dark);
    }

    h1, h2, h3, h4, h5 {
      font-family: 'Playfair Display', serif;
    }

    .navbar {
      box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }

    .hero {
      background:
        linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)),
        url('Test/wp1.jpg') center/cover;

      height: 100vh;

      display: flex;
      justify-content: center;
      align-items: center;

      text-align: center;

      color: var(--secondary);
    }

    .hero h1 {
      font-size: 3.5rem;
      margin-bottom: 1rem;
    }

    .btn-accent {
      background-color: var(--accent);
      border: none;
      color: white;
      padding: 0.75rem 2rem;
      border-radius: var(--radius);
    }

    .btn-accent:hover {
      background-color: #d62828;
      color: white;
    }

    .feature {
      text-align: center;
      padding: 2rem;
      background: var(--bg-light);
      border-radius: var(--radius);
      box-shadow: 0 0 15px rgba(0,0,0,0.05);
    }

    .product-card {
      border: none;
      box-shadow: 0 2px 8px rgba(0,0,0,0.08);
      border-radius: var(--radius);
      transition: 0.3s ease;

      /* Prevent selecting content */
      user-select: none;
      -webkit-user-select: none;
      -moz-user-select: none;
    }

    .product-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    }

    .product-card img {
      border-top-left-radius: var(--radius);
      border-top-right-radius: var(--radius);
      height: 240px;
      object-fit: cover;

      /* Prevent image dragging */
      -webkit-user-drag: none;
      user-drag: none;

      /* Prevent selecting image */
      user-select: none;
      -webkit-user-select: none;
      -moz-user-select: none;

      /* Make image behave normally */
      pointer-events: auto;
    }

    /* Prevent text selection on the page */
    .hero,
    .feature,
    .product-card,
    section {
      -webkit-user-select: none;
      -moz-user-select: none;
      user-select: none;
    }

    /* Keep links/buttons clickable */
    a,
    button {
      -webkit-user-select: none;
      -moz-user-select: none;
      user-select: none;
    }

    @media (max-width: 768px) {
      .hero h1 {
        font-size: 2.3rem;
      }

      .hero {
        height: 80vh;
      }
    }
  </style>
</head>

<body>

  <?php include('includes/header.php'); ?>


  <!-- =========================
       HERO SECTION
  ========================== -->
  <section class="hero">

    <div class="container">

      <h1>Buy & Sell High-Quality Photography</h1>

      <p class="lead">
        Explore breathtaking collections or start selling your own art today
      </p>

      <a href="product.php" class="btn btn-accent">
        Explore Gallery
      </a>

    </div>

  </section>


  <!-- =========================
       FEATURES SECTION
  ========================== -->
  <section class="py-5">

    <div class="container">

      <div class="row text-center g-4">

        <!-- Upload & Sell -->
        <div class="col-md-4">

          <div class="feature">

            <i class="fas fa-upload fa-2x mb-3 text-danger"></i>

            <h5>Upload & Sell</h5>

            <p>
              Photographers can upload and sell their original shots easily and securely.
            </p>

          </div>

        </div>


        <!-- Secure Downloads -->
        <div class="col-md-4">

          <div class="feature">

            <i class="fas fa-lock fa-2x mb-3 text-danger"></i>

            <h5>Secure Downloads</h5>

            <p>
              Each purchase is delivered with watermark protection and secure access.
            </p>

          </div>

        </div>


        <!-- Easy Payment -->
        <div class="col-md-4">

          <div class="feature">

            <i class="fas fa-credit-card fa-2x mb-3 text-danger"></i>

            <h5>Easy Payment</h5>

            <p>
              Multiple payment options including eSewa, Cards, and Wallets.
            </p>

          </div>

        </div>

      </div>

    </div>

  </section>


  <!-- =========================
       FEATURED PHOTOS
  ========================== -->
  <section class="py-5 bg-light">

    <div class="container">

      <h2 class="text-center mb-5">
        Featured Photos
      </h2>


      <div class="row g-4">

        <?php

        $query = mysqli_query(
          $con,
          "SELECT photograph.*, 
                  photgrapher.Name as ArtistName 
           FROM photograph 
           JOIN photgrapher 
             ON photgrapher.ID = photograph.Artist 
           ORDER BY RAND() 
           LIMIT 6"
        );

        while ($row = mysqli_fetch_array($query)) {

        ?>

          <div class="col-md-4">

            <div class="card product-card">

              <a href="single-product.php?pid=<?php echo $row['ID']; ?>">

                <img
                  src="admin/images/watermark/<?php echo htmlspecialchars($row['Image']); ?>"
                  class="card-img-top"
                  alt="<?php echo htmlspecialchars($row['Title']); ?>"
                  draggable="false"
                >

              </a>


              <div class="card-body">

                <h5 class="card-title">
                  <?php echo htmlspecialchars($row['Title']); ?>
                </h5>


                <p class="text-muted mb-1">

                  By
                  <?php echo htmlspecialchars($row['ArtistName']); ?>

                </p>


                <p class="fw-bold text-danger">

                  NRP
                  <?php echo number_format($row['SellingPricing'], 2); ?>

                </p>

              </div>

            </div>

          </div>

        <?php

        }

        ?>

      </div>


      <!-- View All -->
      <div class="text-center mt-4">

        <a href="product.php" class="btn btn-outline-dark">
          View All
        </a>

      </div>

    </div>

  </section>


  <!-- =========================
       ABOUT / MISSION SECTION
  ========================== -->
  <section class="py-5">

    <div class="container">

      <div class="row align-items-center g-4">


        <!-- Image -->
        <div class="col-md-6">

          <img
            src="https://images.unsplash.com/photo-1578926375605-eaf7559b1458"
            alt="About Us"
            class="img-fluid rounded"
            draggable="false"
          >

        </div>


        <!-- Content -->
        <div class="col-md-6">

          <h2 class="mb-4">
            Our Mission
          </h2>


          <p>
            We empower photographers to showcase and sell their work globally.
            With user-friendly tools, marketing support, and secure delivery systems,
            ArtVision Gallery is the go-to marketplace for photo art.
          </p>


          <a href="about.php" class="btn btn-accent mt-3">
            More About Us
          </a>

        </div>

      </div>

    </div>

  </section>


  <!-- =========================
       FOOTER
  ========================== -->

  <?php include('includes/footer.php'); ?>


  <!-- Bootstrap -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>


  <!-- =========================
       DISABLE RIGHT CLICK
  ========================== -->

  <script>

    // Disable right-click / context menu
    document.addEventListener('contextmenu', function(e) {
      e.preventDefault();
      return false;
    });


    // Prevent dragging images
    document.addEventListener('dragstart', function(e) {

      if (e.target.tagName === 'IMG') {
        e.preventDefault();
        return false;
      }

    });


    // Prevent opening image context menu specifically
    document.querySelectorAll('img').forEach(function(img) {

      img.addEventListener('contextmenu', function(e) {
        e.preventDefault();
        return false;
      });

      img.addEventListener('dragstart', function(e) {
        e.preventDefault();
        return false;
      });

    });


    // Optional: Disable common save/inspect shortcuts
    document.addEventListener('keydown', function(e) {

      // Ctrl + S
      if (e.ctrlKey && e.key.toLowerCase() === 's') {
        e.preventDefault();
        return false;
      }

      // Ctrl + U
      if (e.ctrlKey && e.key.toLowerCase() === 'u') {
        e.preventDefault();
        return false;
      }

      // Ctrl + Shift + I
      if (
        e.ctrlKey &&
        e.shiftKey &&
        e.key.toLowerCase() === 'i'
      ) {
        e.preventDefault();
        return false;
      }

      // F12
      if (e.key === 'F12') {
        e.preventDefault();
        return false;
      }

    });

  </script>

</body>
</html>
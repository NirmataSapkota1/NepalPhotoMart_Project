<?php
error_reporting(0);
include('includes/dbconnection.php');

if(isset($_POST['send'])) {
    $fullname=$_POST['fullname'];
    $email=$_POST['email'];
    $mobilenumber=$_POST['mobnum'];
    $message=$_POST['message'];
    $enquirynumber = mt_rand(100000000, 999999999);
    $eid=$_GET['eid'];
    
    $query1=mysqli_query($con,"insert into enquiry(Artpdid,FullName,Email,MobileNumber,Message,EnquiryNumber) value('$eid','$fullname','$email','$mobilenumber','$message','$enquirynumber')");
    
    if ($query1) {
        echo '<script>alert("Your enquiry successfully send. Your Enquiry number is "+"'.$enquirynumber.'")</script>';
        echo "<script>window.location.href='index.php'</script>";
    } else {
        echo "<script>alert('Something went wrong.');</script>";  
    }
}
?>
<!DOCTYPE html>
<html lang="zxx">
<head>
    <title>Photo Gallery Management System | Photo Enquiry</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Bootstrap CSS -->
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="css/fontawesome-all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border: none;
        }
        .form-control {
            border-radius: 5px;
            border: 1px solid #ced4da;
            padding: 10px 15px;
            font-size: 14px;
        }
        .form-control:focus {
            box-shadow: none;
            border-color: #80bdff;
        }
        .btn-primary {
            background-color: #4e73df;
            border: none;
            padding: 10px 25px;
            border-radius: 5px;
            font-weight: 500;
        }
        .btn-primary:hover {
            background-color: #2e59d9;
        }
        .form-label {
            font-weight: 500;
            color: #5a5c69;
            font-size: 14px;
            margin-bottom: 5px;
        }
        .title-5 {
            color: #4e73df;
            font-weight: 600;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <?php include_once('includes/header.php');?>
    
    <div class="container-fluid py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="title-5 text-center mb-4">
                    <h3>Photo Enquiry</h3>
                </div>
                <div class="card">
                    <div class="card-body p-4">
                        <form method="post" action="">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="fullname" class="form-label">Full Name</label>
                                        <input type="text" class="form-control" id="fullname" name="fullname" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email</label>
                                        <input type="email" class="form-control" id="email" name="email" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="mobnum" class="form-label">Mobile Number</label>
                                        <input type="text" class="form-control" id="mobnum" name="mobnum" 
                                               maxlength="10" pattern="[0-9]+" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <!-- Empty column to maintain layout -->
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="message" class="form-label">Message</label>
                                <textarea class="form-control" id="message" name="message" rows="4" required></textarea>
                            </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-primary" name="send">Submit Enquiry</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include_once('includes/footer.php');?>

    <!-- Bootstrap JS -->
    <script src="js/jquery-3.5.1.slim.min.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script>
        // Any custom JavaScript can go here
    </script>
</body>
</html>
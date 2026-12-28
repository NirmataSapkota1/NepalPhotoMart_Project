
<?php

session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);


// =====================================================
// HANDLE CLEAR BUTTON FIRST
// =====================================================

if (isset($_POST['clear'])) {

    // Clear only image converter session data
    unset($_SESSION['originalFile']);
    unset($_SESSION['originalType']);
    unset($_SESSION['convertedFile']);
    unset($_SESSION['originalExtension']);
    unset($_SESSION['originalName']);

    // Redirect back to this page
    header("Location: " . basename($_SERVER['PHP_SELF']));
    exit;
}


// =====================================================
// DATABASE + HEADER
// =====================================================

include('includes/dbconnection.php');
include('includes/header.php');


// =====================================================
// CONFIGURATION
// =====================================================

$outputDir = __DIR__ . '/converted/';

$maxFileSize = 20 * 1024 * 1024; // 20MB


// Allowed normal formats
$allowedExtensions = [
    'jpg',
    'jpeg',
    'png',
    'gif',
    'webp',
    'heic',
    'heif'
];


// Create converted directory
if (!file_exists($outputDir)) {

    mkdir(
        $outputDir,
        0755,
        true
    );
}


$errorMessage = '';
$successMessage = '';


// =====================================================
// CHECK IMAGICK
// =====================================================

$imagickAvailable = class_exists('Imagick');


// =====================================================
// GET FILE EXTENSION
// =====================================================

function getFileExtension($filename)
{
    return strtolower(
        pathinfo(
            $filename,
            PATHINFO_EXTENSION
        )
    );
}


// =====================================================
// CHECK REAL IMAGE TYPE
// =====================================================

function isValidImageFile($file)
{
    $extension = getFileExtension(
        $file['name']
    );

    $allowedExtensions = [
        'jpg',
        'jpeg',
        'png',
        'gif',
        'webp',
        'heic',
        'heif'
    ];

    if (!in_array(
        $extension,
        $allowedExtensions
    )) {
        return false;
    }

    return true;
}


// =====================================================
// HANDLE UPLOAD + CONVERSION
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        // =================================================
        // UPLOAD IMAGE
        // =================================================

        if (isset($_FILES['image'])) {

            $file = $_FILES['image'];


            // Upload error
            if (
                $file['error'] !==
                UPLOAD_ERR_OK
            ) {

                throw new Exception(
                    'Upload error. Please try again.'
                );
            }


            // File size
            if (
                $file['size'] >
                $maxFileSize
            ) {

                throw new Exception(
                    'File exceeds the maximum size of 20MB.'
                );
            }


            // Extension
            $extension =
                getFileExtension(
                    $file['name']
                );


            // Check extension
            if (
                !in_array(
                    $extension,
                    $allowedExtensions
                )
            ) {

                throw new Exception(
                    'Unsupported file type. Please upload JPG, PNG, GIF, WEBP, HEIC or HEIF.'
                );
            }


            // =================================================
            // HEIC / HEIF
            // =================================================

            $isHEIC =
                in_array(
                    $extension,
                    ['heic', 'heif']
                );


            if ($isHEIC) {

                /*
                 * HEIC cannot be processed by GD.
                 *
                 * We save it directly and use Imagick
                 * during conversion.
                 */

                if (!$imagickAvailable) {

                    throw new Exception(
                        'HEIC support requires PHP Imagick + ImageMagick. Imagick is not enabled on this server.'
                    );
                }


                // Test whether ImageMagick can read HEIC
                try {

                    $testImage =
                        new Imagick();

                    $testImage->pingImage(
                        $file['tmp_name']
                    );

                    $testImage->clear();
                    $testImage->destroy();

                } catch (Exception $e) {

                    throw new Exception(
                        'Your ImageMagick installation does not have HEIC/HEIF support. Please install ImageMagick with HEIC/libheif support.'
                    );
                }
            }


            // =================================================
            // NORMAL IMAGE VALIDATION
            // =================================================

            if (!$isHEIC) {

                $imageInfo =
                    @getimagesize(
                        $file['tmp_name']
                    );

                if ($imageInfo === false) {

                    throw new Exception(
                        'The uploaded file is not a valid image.'
                    );
                }
            }


            // =================================================
            // SAVE ORIGINAL FILE
            // =================================================

            $filename =
                'original_' .
                uniqid() .
                '.' .
                $extension;


            $filepath =
                $outputDir .
                $filename;


            if (
                !move_uploaded_file(
                    $file['tmp_name'],
                    $filepath
                )
            ) {

                throw new Exception(
                    'Failed to save the uploaded file.'
                );
            }


            // Store session information
            $_SESSION['originalFile'] =
                $filename;

            $_SESSION['originalExtension'] =
                $extension;

            $_SESSION['originalName'] =
                $file['name'];


            $_SESSION['convertedFile'] =
                '';


            $successMessage =
                'Image uploaded successfully.';
        }


        // =================================================
        // CONVERT IMAGE
        // =================================================

        if (
            isset($_POST['convert']) &&
            !empty($_POST['to_format'])
        ) {


            // Check uploaded file
            if (
                empty(
                    $_SESSION['originalFile']
                )
            ) {

                throw new Exception(
                    'No image uploaded.'
                );
            }


            // Original file
            $inputPath =
                $outputDir .
                $_SESSION['originalFile'];


            // Original extension
            $inputExtension =
                $_SESSION['originalExtension'];


            // Output format
            $outputExt =
                strtolower(
                    trim(
                        $_POST['to_format']
                    )
                );


            // Allowed output formats
            $allowedOutputFormats = [
                'jpg',
                'png',
                'gif',
                'webp'
            ];


            if (
                !in_array(
                    $outputExt,
                    $allowedOutputFormats
                )
            ) {

                throw new Exception(
                    'Unsupported output format.'
                );
            }


            // =================================================
            // CREATE OUTPUT FILENAME
            // =================================================

            $outputFilename =
                'converted_' .
                uniqid() .
                '.' .
                $outputExt;


            $outputPath =
                $outputDir .
                $outputFilename;


            // =================================================
            // HEIC / HEIF CONVERSION
            // =================================================

            if (
                $inputExtension === 'heic' ||
                $inputExtension === 'heif'
            ) {


                if (!$imagickAvailable) {

                    throw new Exception(
                        'PHP Imagick is not installed. HEIC conversion cannot be performed.'
                    );
                }


                try {

                    // Create Imagick object
                    $image =
                        new Imagick();


                    // Read HEIC
                    $image->readImage(
                        $inputPath
                    );


                    // Handle orientation
                    if (
                        method_exists(
                            $image,
                            'autoOrient'
                        )
                    ) {

                        $image->autoOrient();
                    }


                    // Set output format
                    $image->setImageFormat(
                        $outputExt
                    );


                    // Quality for JPG / WEBP
                    if (
                        $outputExt === 'jpg' ||
                        $outputExt === 'webp'
                    ) {

                        $image->setImageCompressionQuality(
                            90
                        );
                    }


                    // Remove alpha for JPG
                    if (
                        $outputExt === 'jpg'
                    ) {

                        $background =
                            new Imagick();

                        $background->newImage(
                            $image->getImageWidth(),
                            $image->getImageHeight(),
                            'white'
                        );

                        $background->setImageFormat(
                            'jpg'
                        );

                        $background->compositeImage(
                            $image,
                            Imagick::COMPOSITE_OVER,
                            0,
                            0
                        );

                        $image =
                            $background;
                    }


                    // Write output
                    $result =
                        $image->writeImage(
                            $outputPath
                        );


                    // Clean up
                    $image->clear();
                    $image->destroy();


                    if (!$result) {

                        throw new Exception(
                            'HEIC conversion failed.'
                        );
                    }


                } catch (Exception $e) {

                    throw new Exception(
                        'Unable to convert HEIC/HEIF image: ' .
                        $e->getMessage()
                    );
                }
            }


            // =================================================
            // NORMAL IMAGE CONVERSION USING GD
            // =================================================

            else {


                // Get image type
                $imageInfo =
                    getimagesize(
                        $inputPath
                    );


                if ($imageInfo === false) {

                    throw new Exception(
                        'Unable to read the image.'
                    );
                }


                $inputType =
                    $imageInfo[2];


                // =============================================
                // DECODE IMAGE
                // =============================================

                switch ($inputType) {

                    case IMAGETYPE_JPEG:

                        $image =
                            imagecreatefromjpeg(
                                $inputPath
                            );

                        break;


                    case IMAGETYPE_PNG:

                        $image =
                            imagecreatefrompng(
                                $inputPath
                            );

                        break;


                    case IMAGETYPE_GIF:

                        $image =
                            imagecreatefromgif(
                                $inputPath
                            );

                        break;


                    case IMAGETYPE_WEBP:

                        $image =
                            imagecreatefromwebp(
                                $inputPath
                            );

                        break;


                    default:

                        throw new Exception(
                            'Unsupported input image format.'
                        );
                }


                // Check image
                if (!$image) {

                    throw new Exception(
                        'Unable to read the uploaded image.'
                    );
                }


                // =============================================
                // JPEG
                // =============================================

                if (
                    $outputExt === 'jpg'
                ) {

                    // Create white background
                    $width =
                        imagesx($image);

                    $height =
                        imagesy($image);


                    $background =
                        imagecreatetruecolor(
                            $width,
                            $height
                        );


                    $white =
                        imagecolorallocate(
                            $background,
                            255,
                            255,
                            255
                        );


                    imagefill(
                        $background,
                        0,
                        0,
                        $white
                    );


                    imagecopy(
                        $background,
                        $image,
                        0,
                        0,
                        0,
                        0,
                        $width,
                        $height
                    );


                    $image =
                        $background;


                    $success =
                        imagejpeg(
                            $image,
                            $outputPath,
                            90
                        );
                }


                // =============================================
                // PNG
                // =============================================

                elseif (
                    $outputExt === 'png'
                ) {

                    imagealphablending(
                        $image,
                        false
                    );

                    imagesavealpha(
                        $image,
                        true
                    );


                    $success =
                        imagepng(
                            $image,
                            $outputPath
                        );
                }


                // =============================================
                // GIF
                // =============================================

                elseif (
                    $outputExt === 'gif'
                ) {

                    $success =
                        imagegif(
                            $image,
                            $outputPath
                        );
                }


                // =============================================
                // WEBP
                // =============================================

                elseif (
                    $outputExt === 'webp'
                ) {

                    imagealphablending(
                        $image,
                        false
                    );

                    imagesavealpha(
                        $image,
                        true
                    );


                    $success =
                        imagewebp(
                            $image,
                            $outputPath,
                            90
                        );
                }


                else {

                    $success = false;
                }


                // Check conversion
                if (!$success) {

                    imagedestroy(
                        $image
                    );

                    throw new Exception(
                        'Image conversion failed.'
                    );
                }


                // Free memory
                imagedestroy(
                    $image
                );
            }


            // =================================================
            // SAVE CONVERTED FILE TO SESSION
            // =================================================

            $_SESSION['convertedFile'] =
                $outputFilename;

            unset($_SESSION['originalName']);


            $successMessage =
                'Image converted successfully!';
        }


    } catch (Exception $e) {

        $errorMessage =
            $e->getMessage();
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

    <title>
        Image Converter
    </title>


    <!-- Bootstrap -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <!-- Google Font -->

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >


    <style>

        * {
            box-sizing: border-box;
        }


        body {

            margin: 0;

            font-family:
                'Inter',
                sans-serif;

            background:
                linear-gradient(
                    135deg,
                    #eef2ff 0%,
                    #f8fafc 50%,
                    #e0f2fe 100%
                );

            min-height: 100vh;

            color: #1e293b;
        }


        .converter-wrapper {

            max-width: 850px;

            margin: auto;

            padding:
                50px
                20px
                70px;
        }


        /* HEADER */

        .converter-header {

            text-align: center;

            margin-bottom: 35px;
        }


        .converter-icon {

            width: 72px;

            height: 72px;

            margin:
                0 auto 18px;

            display: flex;

            align-items: center;

            justify-content: center;

            border-radius: 20px;

            background:
                linear-gradient(
                    135deg,
                    #4f46e5,
                    #7c3aed
                );

            color: white;

            font-size: 32px;

            box-shadow:
                0 15px 35px
                rgba(
                    79,
                    70,
                    229,
                    0.25
                );
        }


        .converter-header h2 {

            font-size: 32px;

            font-weight: 800;

            margin-bottom: 10px;

            color: #0f172a;
        }


        .converter-header p {

            color: #64748b;

            margin: 0;

            font-size: 15px;
        }


        /* ALERTS */

        .custom-alert {

            border: none;

            border-radius: 14px;

            padding: 15px 18px;

            margin-bottom: 22px;

            font-size: 14px;

            font-weight: 500;
        }


        .alert-success.custom-alert {

            background: #ecfdf5;

            color: #047857;

            border-left:
                4px solid #10b981;
        }


        .alert-danger.custom-alert {

            background: #fef2f2;

            color: #b91c1c;

            border-left:
                4px solid #ef4444;
        }


        /* CARD */

        .converter-card {

            background:
                rgba(
                    255,
                    255,
                    255,
                    0.96
                );

            border:
                1px solid
                rgba(
                    226,
                    232,
                    240,
                    0.8
                );

            border-radius: 22px;

            padding: 30px;

            margin-bottom: 24px;

            box-shadow:
                0 15px 45px
                rgba(
                    15,
                    23,
                    42,
                    0.08
                );

            transition:
                all 0.25s ease;
        }


        .converter-card:hover {

            transform:
                translateY(-2px);

            box-shadow:
                0 20px 55px
                rgba(
                    15,
                    23,
                    42,
                    0.11
                );
        }


        /* CARD TITLE */

        .card-title {

            display: flex;

            align-items: center;

            gap: 12px;

            margin-bottom: 22px;
        }


        .card-title-icon {

            width: 42px;

            height: 42px;

            display: flex;

            align-items: center;

            justify-content: center;

            border-radius: 12px;

            background: #eef2ff;

            color: #4f46e5;

            font-size: 20px;

            font-weight: 700;
        }


        .card-title h5 {

            margin: 0;

            font-size: 18px;

            font-weight: 700;

            color: #0f172a;
        }


        .card-title span {

            display: block;

            font-size: 12px;

            color: #64748b;

            margin-top: 3px;
        }


        /* FORM */

        .form-label {

            font-size: 13px;

            font-weight: 600;

            color: #334155;

            margin-bottom: 9px;
        }


        .form-control,
        .form-select {

            border:
                1px solid #cbd5e1;

            border-radius: 12px;

            padding:
                12px 14px;

            font-size: 14px;

            min-height: 48px;

            background: #f8fafc;

            transition:
                all 0.2s ease;
        }


        .form-control:focus,
        .form-select:focus {

            border-color: #6366f1;

            background: #fff;

            box-shadow:
                0 0 0 4px
                rgba(
                    99,
                    102,
                    241,
                    0.10
                );
        }


        /* FILE */

        input[type="file"] {

            cursor: pointer;
        }


        .selected-file-name {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-top: 10px;
            padding: 10px 12px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            border-radius: 10px;
            color: #047857;
            font-size: 13px;
            word-break: break-word;
        }

        .selected-file-icon {
            flex: 0 0 auto;
            width: 22px;
            height: 22px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #10b981;
            color: #fff;
            font-size: 12px;
            font-weight: 700;
        }

        input[type="file"]::file-selector-button {

            border: none;

            background: #eef2ff;

            color: #4f46e5;

            font-weight: 600;

            padding:
                9px 14px;

            margin-right: 12px;

            border-radius: 8px;

            cursor: pointer;
        }


        /* BUTTON */

        .btn-main {

            border: none;

            border-radius: 12px;

            padding:
                12px 22px;

            font-size: 14px;

            font-weight: 600;

            transition:
                all 0.25s ease;
        }


        .btn-upload {

            background:
                linear-gradient(
                    135deg,
                    #4f46e5,
                    #6366f1
                );

            color: white;

            box-shadow:
                0 8px 20px
                rgba(
                    79,
                    70,
                    229,
                    0.22
                );
        }


        .btn-upload:hover {

            color: white;

            transform:
                translateY(-2px);

            box-shadow:
                0 12px 25px
                rgba(
                    79,
                    70,
                    229,
                    0.30
                );
        }


        .btn-convert {

            background:
                linear-gradient(
                    135deg,
                    #059669,
                    #10b981
                );

            color: white;

            box-shadow:
                0 8px 20px
                rgba(
                    16,
                    185,
                    129,
                    0.20
                );
        }


        .btn-convert:hover {

            color: white;

            transform:
                translateY(-2px);

            box-shadow:
                0 12px 25px
                rgba(
                    16,
                    185,
                    129,
                    0.30
                );
        }


        /* FORMAT TEXT */

        .supported-formats {

            margin-top: 12px;

            color: #94a3b8;

            font-size: 12px;
        }


        /* RESULT */

        .result-card {

            text-align: center;
        }


        .result-card
        .card-title {

            text-align: left;
        }


        /* IMAGE PREVIEW */

        .image-preview {

            background:
                repeating-conic-gradient(
                    #f1f5f9 0% 25%,
                    #ffffff 0% 50%
                ) 50% / 20px 20px;

            border-radius: 16px;

            padding: 15px;

            margin:
                15px 0 22px;

            border:
                1px solid #e2e8f0;
        }


        .image-preview img {

            display: block;

            max-height: 420px;

            width: auto;

            max-width: 100%;

            margin: auto;

            border-radius: 10px;

            box-shadow:
                0 10px 30px
                rgba(
                    15,
                    23,
                    42,
                    0.12
                );
        }


        /* ACTIONS */

        .result-actions {

            display: flex;

            justify-content: center;

            align-items: center;

            gap: 12px;

            flex-wrap: wrap;
        }


        /* DOWNLOAD */

        .btn-download {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            background: #0f172a;

            color: white;

            border: none;

            border-radius: 11px;

            padding:
                11px 20px;

            font-size: 14px;

            font-weight: 600;

            text-decoration: none;

            transition:
                all 0.2s ease;
        }


        .btn-download:hover {

            background: #1e293b;

            color: white;

            transform:
                translateY(-2px);
        }


        /* CLEAR */

        .btn-clear {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

            background: #fff1f2;

            color: #e11d48;

            border:
                1px solid #fecdd3;

            border-radius: 11px;

            padding:
                10px 18px;

            font-size: 14px;

            font-weight: 600;

            cursor: pointer;

            transition:
                all 0.2s ease;
        }


        .btn-clear:hover {

            background: #e11d48;

            color: white;

            border-color: #e11d48;

            transform:
                translateY(-2px);

            box-shadow:
                0 7px 18px
                rgba(
                    225,
                    29,
                    72,
                    0.20
                );
        }


        /* RESPONSIVE */

        @media (max-width: 576px) {

            .converter-wrapper {

                padding:
                    30px
                    15px
                    50px;
            }


            .converter-header h2 {

                font-size: 26px;
            }


            .converter-card {

                padding: 22px;

                border-radius: 18px;
            }


            .btn-main {

                width: 100%;
            }


            .result-actions {

                flex-direction: column;

                width: 100%;
            }


            .btn-download,
            .btn-clear {

                width: 100%;
            }
        }

    </style>

</head>


<body>


<div class="converter-wrapper">


    <!-- =========================================
         HEADER
    ========================================== -->

    <div class="converter-header">

        <div class="converter-icon">
            🖼️
        </div>


        <h2>
            Image Format Converter
        </h2>


        <p>
            Convert your images quickly and easily
            between different formats.
        </p>

    </div>


    <!-- =========================================
         ALERT
    ========================================== -->

    <?php if ($errorMessage): ?>

        <div class="alert alert-danger custom-alert">

            ⚠️

            <?= htmlspecialchars(
                $errorMessage
            ) ?>

        </div>

    <?php endif; ?>


    <?php if ($successMessage): ?>

        <div class="alert alert-success custom-alert">

            ✓

            <?= htmlspecialchars(
                $successMessage
            ) ?>

        </div>

    <?php endif; ?>


    <!-- =========================================
         UPLOAD
    ========================================== -->

    <form
        method="post"
        enctype="multipart/form-data"
        class="converter-card"
    >


        <div class="card-title">

            <div class="card-title-icon">
                ↑
            </div>


            <div>

                <h5>
                    Upload Image
                </h5>

                <span>
                    Select an image up to 20MB
                </span>

            </div>

        </div>


        <div class="mb-3">


            <label
                for="image"
                class="form-label"
            >

                Select Image

            </label>


            <input
                type="file"
                class="form-control"
                name="image"
                id="image"
                accept=".jpg,.jpeg,.png,.gif,.webp,.heic,.heif,image/jpeg,image/png,image/gif,image/webp,image/heic,image/heif"
                required
            >

            <?php if (!empty($_SESSION['originalName'])): ?>
                <div class="selected-file-name">
                    <span class="selected-file-icon">✓</span>
                    <span>
                        <strong>Selected:</strong>
                        <?= htmlspecialchars($_SESSION['originalName']) ?>
                    </span>
                </div>
            <?php endif; ?>

            <div class="supported-formats">

                Supported formats:
                JPG, PNG, GIF, WEBP,
                <strong>HEIC / HEIF</strong>

            </div>

        </div>


        <button
            type="submit"
            class="btn btn-main btn-upload"
        >

            ↑ &nbsp; Upload Image

        </button>


    </form>


    <!-- =========================================
         CONVERT
    ========================================== -->

    <?php if (
        !empty(
            $_SESSION['originalFile']
        )
    ): ?>


        <form
            method="post"
            class="converter-card"
        >


            <div class="card-title">

                <div class="card-title-icon">
                    ⇄
                </div>


                <div>

                    <h5>
                        Convert Image
                    </h5>

                    <span>
                        Choose your desired output format
                    </span>

                </div>

            </div>


            <div class="mb-3">


                <label
                    class="form-label"
                >

                    Convert To

                </label>


                <select
                    class="form-select"
                    name="to_format"
                    required
                >

                    <option value="">
                        Choose format
                    </option>


                    <option value="jpg">
                        JPG
                    </option>


                    <option value="png">
                        PNG
                    </option>


                    <option value="gif">
                        GIF
                    </option>


                    <option value="webp">
                        WEBP
                    </option>

                </select>


            </div>


            <button
                type="submit"
                name="convert"
                value="1"
                class="btn btn-main btn-convert"
            >

                ⇄ &nbsp; Convert Image

            </button>


        </form>


    <?php endif; ?>


    <!-- =========================================
         RESULT
    ========================================== -->

    <?php if (
        !empty(
            $_SESSION['convertedFile']
        )
    ): ?>


        <div
            class="converter-card result-card"
        >


            <div class="card-title">


                <div class="card-title-icon">
                    ✓
                </div>


                <div>

                    <h5>
                        Converted Image
                    </h5>

                    <span>
                        Your image is ready
                    </span>

                </div>


            </div>


            <!-- IMAGE -->

            <div class="image-preview">


                <img
                    src="converted/<?= htmlspecialchars(
                        $_SESSION['convertedFile']
                    ) ?>"
                    alt="Converted Image"
                >


            </div>


            <!-- BUTTONS -->

            <div class="result-actions">


                <!-- DOWNLOAD -->

                <a
                    href="converted/<?= htmlspecialchars(
                        $_SESSION['convertedFile']
                    ) ?>"
                    download
                    class="btn-download"
                >

                    ↓ &nbsp;
                    Download Image

                </a>


                <!-- CLEAR -->

                <form
                    method="post"
                    class="m-0"
                >


                    <button
                        type="submit"
                        name="clear"
                        value="1"
                        class="btn-clear"
                        onclick="return confirm('Are you sure you want to clear the current image?');"
                    >

                        🗑️ &nbsp;
                        Clear

                    </button>


                </form>


            </div>


        </div>


    <?php endif; ?>


</div>


</body>

</html>
```

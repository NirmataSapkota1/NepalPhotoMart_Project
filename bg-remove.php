
<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

include_once('includes/dbconnection.php');

$headerFile = 'includes/header.php';

$configPath = 'C:/xampp/private/cutoutlabs_config.php';

if (!file_exists($configPath)) {
    die('Cutout Labs configuration file not found.');
}

$config = require $configPath;
$apiKey = $config['api_key'] ?? '';

if (empty($apiKey) || $apiKey === 'PASTE_YOUR_CUTOUTLABS_API_KEY_HERE') {
    die('Please configure your Cutout Labs API key.');
}

$outputDir = __DIR__ . '/processed/';

if (!is_dir($outputDir)) {
    mkdir($outputDir, 0755, true);
}

$errorMessage = '';

if (isset($_GET['new'])) {
    unset($_SESSION['outputFile']);
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image'])) {

    unset($_SESSION['outputFile']);

    try {

        $file = $_FILES['image'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Image upload failed. Error code: ' . $file['error']);
        }

        if (!is_uploaded_file($file['tmp_name'])) {
            throw new Exception('Invalid uploaded file.');
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            throw new Exception('Maximum image size is 5MB.');
        }

        $fileType = mime_content_type($file['tmp_name']);

        $allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (!in_array($fileType, $allowedTypes, true)) {
            throw new Exception('Only JPG, PNG and WebP images are supported.');
        }

        if (!extension_loaded('curl')) {
            throw new Exception('PHP cURL extension is not enabled.');
        }

        /*
        |--------------------------------------------------------------------------
        | Cutout Labs API
        |--------------------------------------------------------------------------
        */

        $ch = curl_init();

        $postFields = [
            'image_file' => new CURLFile(
                $file['tmp_name'],
                $fileType,
                basename($file['name'])
            ),
            'size' => 'auto',
            'format' => 'png'
        ];

        curl_setopt_array($ch, [
            CURLOPT_URL => 'https://api.cutoutlabs.com/v1.0/removebg',
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postFields,
            CURLOPT_HTTPHEADER => [
                'X-Api-Key: ' . $apiKey
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT => 120
        ]);

        $response = curl_exec($ch);

        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        $curlError = curl_error($ch);

        curl_close($ch);

        if ($response === false) {
            throw new Exception('Connection error: ' . $curlError);
        }

        /*
        |--------------------------------------------------------------------------
        | API Error Handling
        |--------------------------------------------------------------------------
        */

        if ($httpCode !== 200) {

            $apiError = json_decode($response, true);

            $message = $apiError['errors'][0]['title']
                ?? $apiError['message']
                ?? $response;

            switch ($httpCode) {
                case 403:
                    $message = 'Invalid or revoked Cutout Labs API key. Check your API key.';
                    break;

                case 400:
                    $message = 'Invalid image or API parameters: ' . $message;
                    break;

                case 402:
                    $message = 'Your monthly free API quota has been exhausted.';
                    break;

                case 429:
                    $message = 'API rate limit reached. Please try again later.';
                    break;

                case 503:
                    $message = 'Cutout Labs service is temporarily unavailable.';
                    break;
            }

            throw new Exception('Cutout Labs API Error (' . $httpCode . '): ' . $message);
        }

        /*
        |--------------------------------------------------------------------------
        | Verify PNG Response
        |--------------------------------------------------------------------------
        */

        if (empty($response)) {
            throw new Exception('Empty response received from Cutout Labs.');
        }

        $imageInfo = @getimagesizefromstring($response);

        if ($imageInfo === false || $imageInfo['mime'] !== 'image/png') {
            throw new Exception('API did not return a valid PNG image.');
        }

        /*
        |--------------------------------------------------------------------------
        | Save Processed Image
        |--------------------------------------------------------------------------
        */

        $outputFilename = 'bgremoved_' . bin2hex(random_bytes(12)) . '.png';

        $outputPath = $outputDir . $outputFilename;

        if (file_put_contents($outputPath, $response, LOCK_EX) === false) {
            throw new Exception('Unable to save processed image.');
        }

        $_SESSION['outputFile'] = $outputFilename;

        // Store remaining API quota if supplied.
        $_SESSION['apiRemaining'] =
            $_SERVER['HTTP_X_QUOTA_REMAINING'] ?? null;

    } catch (Exception $e) {

        $errorMessage = $e->getMessage();

    }
}

$outputFile = $_SESSION['outputFile'] ?? '';

include_once($headerFile);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Professional Background Remover | NepalPhotoMart</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>

        :root {
            --primary: #2a3f54;
            --secondary: #d4af37;
            --success: #4cc9f0;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
            --border-radius: 12px;
            --box-shadow: 0 10px 30px rgba(0,0,0,.08);
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f5f7ff;
            color: var(--dark);
        }

        .main-container {
            min-height: calc(100vh - 80px);
            display: flex;
            align-items: center;
            padding: 2rem 0;
        }

        .remover-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            overflow: hidden;
            width: 100%;
            max-width: 800px;
        }

        .remover-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 1.5rem;
            text-align: center;
        }

        .remover-header h2 {
            font-weight: 700;
        }

        .remover-body {
            padding: 2rem;
        }

        .upload-container {
            position: relative;
            border: 2px dashed #dee2e6;
            border-radius: 12px;
            padding: 3rem 2rem;
            text-align: center;
            cursor: pointer;
            background: rgba(67,97,238,.05);
            transition: .3s;
        }

        .upload-container:hover,
        .upload-container.dragging {
            border-color: var(--primary);
            background: rgba(67,97,238,.12);
        }

        .upload-icon {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 1rem;
        }

        .upload-text {
            font-size: 1.1rem;
            font-weight: 600;
        }

        .upload-subtext {
            color: var(--gray);
            font-size: .9rem;
        }

        .file-input {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .preview-container {
            margin-top: 2rem;
        }

        .image-preview {
            width: 100%;
            height: auto;
            border-radius: 12px;
            box-shadow: var(--box-shadow);
            background-image:
                linear-gradient(45deg,#eee 25%,transparent 25%),
                linear-gradient(-45deg,#eee 25%,transparent 25%),
                linear-gradient(45deg,transparent 75%,#eee 75%),
                linear-gradient(-45deg,transparent 75%,#eee 75%);
            background-size: 20px 20px;
            background-position: 0 0,0 10px,10px -10px,-10px 0;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .download-btn,
        .new-image-btn {
            padding: .85rem 1.5rem;
            border-radius: 12px;
            font-weight: 600;
            text-decoration: none;
            text-align: center;
            flex: 1;
            cursor: pointer;
        }

        .download-btn {
            background: var(--success);
            color: white;
        }

        .download-btn:hover {
            color: white;
            background: #3ab5e0;
        }

        .new-image-btn {
            background: white;
            border: 1px solid var(--primary);
            color: var(--primary);
        }

        .loading-spinner {
            display: none;
            text-align: center;
            padding: 2rem;
        }

        .spinner {
            width: 3rem;
            height: 3rem;
            border: 4px solid #ddd;
            border-top-color: var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: auto auto 1rem;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .watermark {
            text-align: center;
            margin-top: 2rem;
            color: var(--gray);
            font-size: .85rem;
        }

        @media(max-width:768px) {
            .action-buttons {
                flex-direction: column;
            }

            .remover-body {
                padding: 1.5rem;
            }
        }

    </style>
</head>

<body>

<div class="main-container">

    <div class="container">

        <div class="row justify-content-center">

            <div class="col-lg-8">

                <div class="remover-card">

                    <div class="remover-header">

                        <h2>
                            <i class="fas fa-magic me-2"></i>
                            Professional Background Remover
                        </h2>

                        <p class="mb-0">
                            Remove image backgrounds instantly using AI
                        </p>

                    </div>

                    <div class="remover-body">

                        <form method="POST"
                              enctype="multipart/form-data"
                              id="uploadForm">

                            <div class="upload-container" id="uploadContainer">

                                <div class="upload-icon">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                </div>

                                <div class="upload-text">
                                    Drag & drop your image here
                                </div>

                                <div class="upload-subtext">
                                    or click to browse (maximum 5MB)
                                </div>

                                <input
                                    type="file"
                                    name="image"
                                    id="fileInput"
                                    class="file-input"
                                    accept="image/jpeg,image/png,image/webp"
                                    required
                                >

                            </div>

                        </form>

                        <?php if ($errorMessage): ?>

                            <div class="alert alert-danger mt-3">

                                <i class="fas fa-exclamation-circle me-2"></i>

                                <?= htmlspecialchars($errorMessage) ?>

                            </div>

                        <?php endif; ?>

                        <div class="loading-spinner" id="loadingSpinner">

                            <div class="spinner"></div>

                            <p>Removing background using Cutout Labs AI...</p>

                            <small class="text-muted">
                                Please wait. Do not close this page.
                            </small>

                        </div>

                        <?php if ($outputFile && empty($errorMessage)): ?>

                            <div class="preview-container" id="previewContainer">

                                <h5 class="mb-3">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    Background Removed Successfully
                                </h5>

                                <img
                                    src="processed/<?= htmlspecialchars($outputFile) ?>"
                                    class="image-preview"
                                    alt="Background removed image"
                                >

                                <div class="action-buttons">

                                    <a
                                        href="processed/<?= htmlspecialchars($outputFile) ?>"
                                        download="background_removed.png"
                                        class="download-btn"
                                    >
                                        <i class="fas fa-download me-2"></i>
                                        Download PNG
                                    </a>

                                    <a
                                        href="?new=1"
                                        class="new-image-btn"
                                    >
                                        <i class="fas fa-redo me-2"></i>
                                        New Image
                                    </a>

                                </div>

                            </div>

                        <?php endif; ?>

                    </div>

                </div>

                <div class="watermark">
                    Powered by Cutout Labs API | NepalPhotoMart
                </div>

            </div>

        </div>

    </div>

</div>

<script>

const fileInput = document.getElementById('fileInput');
const uploadContainer = document.getElementById('uploadContainer');
const uploadForm = document.getElementById('uploadForm');
const loadingSpinner = document.getElementById('loadingSpinner');

fileInput.addEventListener('change', function() {

    const file = this.files[0];

    if (!file) return;

    if (file.size > 5 * 1024 * 1024) {
        alert('Maximum image size is 5MB.');
        this.value = '';
        return;
    }

    uploadContainer.style.display = 'none';
    loadingSpinner.style.display = 'block';

    uploadForm.submit();

});

uploadContainer.addEventListener('dragover', function(e) {

    e.preventDefault();
    this.classList.add('dragging');

});

uploadContainer.addEventListener('dragleave', function() {

    this.classList.remove('dragging');

});

uploadContainer.addEventListener('drop', function(e) {

    e.preventDefault();

    this.classList.remove('dragging');

    if (e.dataTransfer.files.length > 0) {

        fileInput.files = e.dataTransfer.files;

        fileInput.dispatchEvent(new Event('change'));

    }

});

</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

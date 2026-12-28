<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cloudflare Workers AI configuration
$configFile = 'C:/xampp/private/cloudflare_config.php';
$config = [];

if (is_file($configFile)) {
    $loadedConfig = require $configFile;
    if (is_array($loadedConfig)) {
        $config = $loadedConfig;
    }
}

$accountId = is_string($config['account_id'] ?? null)
    ? trim($config['account_id'])
    : '';
$apiToken = is_string($config['api_token'] ?? null)
    ? trim($config['api_token'])
    : '';

$outputDir = __DIR__ . '/generated/';
if (!is_dir($outputDir) && !mkdir($outputDir, 0755, true)) {
    die('Unable to create generated image directory.');
}

$errorMessage = '';
$generatedImage = $_SESSION['generatedImage'] ?? '';
$isGenerating = false;

// Generate image using Cloudflare Workers AI (FLUX.1 Schnell)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && array_key_exists('text', $_POST)) {
    $isGenerating = true;

    try {
        // Reject unexpected array submissions before calling trim().
        if (!is_string($_POST['text'])) {
            throw new Exception('Invalid prompt. Please enter a text description.');
        }

        $text = trim($_POST['text']);

        if ($text === '') {
            throw new Exception('Please enter an image description.');
        }

        if (strlen($text) > 2048) {
            throw new Exception('The image description must be 2048 characters or fewer.');
        }

        if ($accountId === '' || $apiToken === '') {
            throw new Exception(
                'Cloudflare credentials not found. Check C:/xampp/private/cloudflare_config.php.'
            );
        }

        if (!function_exists('curl_init')) {
            throw new Exception('PHP cURL is disabled. Enable extension=curl in php.ini.');
        }

        $endpoint = 'https://api.cloudflare.com/client/v4/accounts/'
            . rawurlencode($accountId)
            . '/ai/run/@cf/black-forest-labs/flux-1-schnell';

        $payload = [
            'prompt' => $text,
            'steps' => 4
        ];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $endpoint,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $apiToken,
                'Content-Type: application/json',
                'Accept: application/json'
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_TIMEOUT => 300,
            CURLOPT_CONNECTTIMEOUT => 30
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new Exception('Cloudflare connection error: ' . $curlError);
        }

        $result = json_decode($response, true);

        if (!is_array($result)) {
            throw new Exception('Cloudflare returned an invalid API response.');
        }

        if ($httpCode < 200 || $httpCode >= 300 || empty($result['success'])) {
            $apiError = 'Unknown Cloudflare Workers AI error.';
            if (isset($result['errors']) && is_array($result['errors'])) {
                $messages = [];
                foreach ($result['errors'] as $item) {
                    if (is_array($item) && isset($item['message']) && is_string($item['message'])) {
                        $messages[] = $item['message'];
                    }
                }
                if ($messages) {
                    $apiError = implode('; ', $messages);
                }
            }
            throw new Exception('Cloudflare API Error (' . $httpCode . '): ' . $apiError);
        }

        $imageBase64 = $result['result']['image'] ?? null;
        if (!is_string($imageBase64) || $imageBase64 === '') {
            throw new Exception('Cloudflare did not return image data.');
        }

        $imageData = base64_decode($imageBase64, true);
        if ($imageData === false) {
            throw new Exception('Unable to decode the generated image.');
        }

        $imageInfo = getimagesizefromstring($imageData);
        if ($imageInfo === false || $imageInfo['mime'] !== 'image/jpeg') {
            throw new Exception('Cloudflare did not return a valid JPEG image.');
        }

        $generatedFilename = 'generated_' . bin2hex(random_bytes(8)) . '.jpg';
        $generatedPath = $outputDir . $generatedFilename;

        if (file_put_contents($generatedPath, $imageData, LOCK_EX) === false) {
            throw new Exception('Failed to save image. Check the generated folder permissions.');
        }

        $_SESSION['generatedImage'] = $generatedFilename;
        $generatedImage = $generatedFilename;

    } catch (Throwable $e) {
        $errorMessage = $e->getMessage();
    } finally {
        $isGenerating = false;
    }
}

// Include existing project files
include('includes/dbconnection.php');
include('includes/header.php');

// Safe image URL
$imageUrl = '';

if (
    !empty($generatedImage) &&
    preg_match('/^generated_[a-f0-9]+\.jpg$/', $generatedImage) &&
    is_file($outputDir . $generatedImage)
) {
    $imageUrl = 'generated/' . rawurlencode($generatedImage);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>AI Image Generator | NepalPhotoMart</title>

    <!-- Bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <!-- Google Fonts -->
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">

    <!-- Font Awesome -->
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <!-- Animate CSS -->
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">

    <style>

        :root {
            --primary: #2a3f54;
            --primary-dark: #6775b1;
            --secondary: #d4af37;
            --success: #4cc9f0;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
            --light-gray: #e9ecef;
            --border-radius: 12px;
            --box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            --transition: all 0.3s ease;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f5f7ff;
            color: var(--dark);
            line-height: 1.6;
        }

        .main-container {
            min-height: calc(100vh - 80px);
            display: flex;
            align-items: center;
            padding: 2rem 0;
        }

        .generator-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            overflow: hidden;
            border: none;
        }

        .generator-header {
            background: linear-gradient(
                135deg,
                var(--primary),
                var(--secondary)
            );
            color: white;
            padding: 1.5rem;
            text-align: center;
        }

        .generator-header h2 {
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .generator-header p {
            opacity: 0.9;
            margin-bottom: 0;
        }

        .generator-body {
            padding: 2rem;
        }

        .prompt-input {
            border: 2px solid var(--light-gray);
            border-radius: var(--border-radius);
            padding: 1rem;
            font-size: 1rem;
            height: 120px;
            resize: vertical;
            transition: var(--transition);
        }

        .prompt-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(42,63,84,0.15);
            outline: none;
        }

        .generate-btn {
            background: var(--primary);
            border: none;
            padding: 0.75rem 1.5rem;
            font-size: 1rem;
            font-weight: 600;
            border-radius: var(--border-radius);
            transition: var(--transition);
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .generate-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .generate-btn:disabled {
            background: var(--gray);
            cursor: not-allowed;
        }

        .result-container {
            margin-top: 2rem;
            border-radius: var(--border-radius);
            overflow: hidden;
            border: 1px solid var(--light-gray);
            background: white;
        }

        .result-image {
            width: 100%;
            height: auto;
            display: block;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            padding: 1rem;
        }

        .download-btn {
            background: var(--success);
            border: none;
            padding: 0.75rem 1.5rem;
            font-size: 1rem;
            font-weight: 600;
            border-radius: var(--border-radius);
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            flex: 1;
        }

        .download-btn:hover {
            background: #3ab5e0;
            color: white;
            transform: translateY(-2px);
        }

        .new-prompt-btn {
            background: white;
            border: 1px solid var(--primary);
            color: var(--primary);
            padding: 0.75rem 1.5rem;
            font-size: 1rem;
            font-weight: 600;
            border-radius: var(--border-radius);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            flex: 1;
        }

        .new-prompt-btn:hover {
            background: var(--light);
            color: var(--primary-dark);
        }

        .loading-spinner {
            display: none;
            text-align: center;
            padding: 2rem;
        }

        .spinner {
            width: 3rem;
            height: 3rem;
            border: 0.25rem solid rgba(67,97,238,0.2);
            border-top-color: var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 1rem;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .error-alert {
            margin-top: 1rem;
            border-radius: var(--border-radius);
            word-break: break-word;
        }

        .examples-container {
            margin-top: 2rem;
        }

        .examples-title {
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--gray);
            margin-bottom: 0.75rem;
        }

        .examples-list {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .example-chip {
            background: var(--light);
            border: 1px solid var(--light-gray);
            border-radius: 50px;
            padding: 0.35rem 0.75rem;
            font-size: 0.85rem;
            cursor: pointer;
            transition: var(--transition);
        }

        .example-chip:hover {
            background: var(--light-gray);
            border-color: var(--gray);
        }

        .watermark {
            text-align: center;
            margin-top: 2rem;
            font-size: 0.85rem;
            color: var(--gray);
        }

        @media (max-width: 768px) {

            .generator-body {
                padding: 1.5rem;
            }

            .action-buttons {
                flex-direction: column;
            }

        }

    </style>

</head>

<body>

    <!-- Main Content -->

    <div class="main-container">

        <div class="container">

            <div class="row justify-content-center">

                <div class="col-lg-8">

                    <div class="generator-card animate__animated animate__fadeIn">

                        <!-- Header -->

                        <div class="generator-header">

                            <h2>
                                <i class="fas fa-magic me-2"></i>
                                AI Image Generator
                            </h2>

                            <p>
                                Transform your ideas into stunning visuals with AI
                            </p>

                        </div>

                        <!-- Body -->

                        <div class="generator-body">

                            <!-- Prompt Form -->

                            <form method="POST"
                                  id="textForm">

                                <div class="mb-3">

                                    <textarea
                                        name="text"
                                        class="form-control prompt-input"
                                        placeholder="Describe the image you want to generate..."
                                        required
                                        maxlength="4000"
                                        id="promptInput"
                                    ><?= isset($_POST['text']) && is_string($_POST['text']) ? htmlspecialchars($_POST['text'], ENT_QUOTES, 'UTF-8') : '' ?></textarea>

                                </div>

                                <button
                                    type="submit"
                                    class="btn btn-primary generate-btn"
                                    id="generateButton">

                                    <i class="fas fa-bolt me-2"></i>
                                    Generate Image

                                </button>

                            </form>

                            <!-- Examples -->

                            <div class="examples-container">

                                <div class="examples-title">
                                    Try these examples:
                                </div>

                                <div class="examples-list">

                                    <div class="example-chip"
                                         onclick="setExample('A majestic lion in the savanna at sunset')">
                                        Lion in savanna
                                    </div>

                                    <div class="example-chip"
                                         onclick="setExample('Cyberpunk city street with neon lights and rain')">
                                        Cyberpunk city
                                    </div>

                                    <div class="example-chip"
                                         onclick="setExample('Cute astronaut kitten floating in space')">
                                        Astronaut kitten
                                    </div>

                                    <div class="example-chip"
                                         onclick="setExample('Futuristic library on Mars with holographic books')">
                                        Mars library
                                    </div>

                                </div>

                            </div>

                            <!-- Error Message -->

                            <?php if (!empty($errorMessage)): ?>

                                <div class="alert alert-danger error-alert animate__animated animate__fadeIn">

                                    <i class="fas fa-exclamation-circle me-2"></i>

                                    <?= htmlspecialchars(
                                        $errorMessage,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </div>

                            <?php endif; ?>

                            <!-- Loading -->

                            <div class="loading-spinner"
                                 id="loadingSpinner">

                                <div class="spinner"></div>

                                <h5>Generating your image...</h5>

                                <p>
                                    Please wait. This may take a moment.
                                </p>

                            </div>

                            <!-- Generated Image -->

                            <?php if (!empty($imageUrl)): ?>

                                <div class="result-container animate__animated animate__fadeIn"
                                     id="resultContainer">

                                    <img
                                        src="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>"
                                        alt="AI Generated Image"
                                        class="result-image"
                                        id="resultImage">

                                    <div class="action-buttons">

                                        <a
                                            href="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>"
                                            download="<?= htmlspecialchars($generatedImage, ENT_QUOTES, 'UTF-8') ?>"
                                            class="download-btn">

                                            <i class="fas fa-download"></i>
                                            Download Image

                                        </a>

                                        <button
                                            type="button"
                                            class="new-prompt-btn"
                                            id="newPromptButton">

                                            <i class="fas fa-redo"></i>
                                            New Prompt

                                        </button>

                                    </div>

                                </div>

                            <?php endif; ?>

                        </div>

                    </div>

                    <!-- Footer -->

                    <div class="watermark">

                        Powered by NepalPhotoMart

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- Scripts -->

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>

        $(document).ready(function() {

            // Form submission

            $('#textForm').on('submit', function(e) {

                if ($('#promptInput').val().trim() === '') {

                    e.preventDefault();
                    return;

                }

                $('#loadingSpinner').fadeIn();

                $('#generateButton')
                    .prop('disabled', true)
                    .html(
                        '<span class="spinner-border spinner-border-sm me-2"></span> Generating...'
                    );

                $('#resultContainer').hide();

                $('.error-alert').hide();

            });

            // New prompt button

            $('#newPromptButton').on('click', function() {

                $('#promptInput').val('').focus();

                $('#resultContainer').fadeOut();

            });

        });

        // Example prompt function

        function setExample(text) {

            document.getElementById('promptInput').value = text;

            document.getElementById('promptInput').focus();

        }

    </script>

</body>

</html>

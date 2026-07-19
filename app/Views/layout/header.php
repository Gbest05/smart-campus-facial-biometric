<?php
use App\Core\Session;
use App\Helpers\CSRF;
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title ?? 'Smart Campus Face Bio'; ?></title>
    
    <!-- CSS libraries -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.12/dist/sweetalert2.min.css">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Custom Style -->
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/public/css/style.css">
    
    <!-- Inline theme script to prevent flash of white screen -->
    <script>
        (function() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', savedTheme);
        })();
    </script>
</head>
<body class="bg-light-gray">
    <!-- CSRF Token helper for JS AJAX requests -->
    <meta name="csrf-token" content="<?php echo CSRF::generate(); ?>">
    <meta name="app-url" content="<?php echo APP_URL; ?>">

    <!-- Global App Loading Indicator -->
    <div id="app-loading-screen" class="position-fixed w-100 h-100 top-0 start-0 d-none justify-content-center align-items-center" style="background: rgba(0,0,0,0.5); z-index: 9999;">
        <div class="card p-4 d-flex flex-column align-items-center glass-card border-0 text-white">
            <div class="spinner-border text-primary mb-3" role="status" style="width: 3rem; height: 3rem;">
                <span class="visually-hidden">Loading...</span>
            </div>
            <h5 class="m-0 text-dark-theme-white">Processing face data...</h5>
        </div>
    </div>

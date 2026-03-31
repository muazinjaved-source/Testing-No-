<?php
// 500.php
require_once 'config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 - Internal Server Error</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #0f172a; color: white; height: 100vh; display: flex; align-items: center; justify-content: center; text-align: center; }
        .error-code { font-size: 10rem; font-weight: 900; background: linear-gradient(to right, #EF4444, #F97316); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
    </style>
</head>
<body>
    <div class="container">
        <div class="error-code">500</div>
        <h2 class="fw-bold mb-4">Internal Server Error</h2>
        <p class="text-secondary mb-5">Something went wrong on our end. We're working on fixing it.</p>
        <a href="index.html" class="btn btn-danger px-5 py-3 rounded-pill">Go Back Home</a>
    </div>
</body>
</html>

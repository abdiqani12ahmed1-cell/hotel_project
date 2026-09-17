<?php
// Section: Start the shared project session
require_once __DIR__ . '/session.php';

// Section: Set reusable path and page title
$basePath = $basePath ?? '';
$pageTitle = $pageTitle ?? 'Ocean View Hotel';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Section: Document metadata -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Ocean View Hotel offers comfortable rooms and excellent service.">

    <!-- Section: Page title -->
    <title><?= htmlspecialchars($pageTitle) ?></title>

    <!-- Section: Google fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    <!-- Section: Font Awesome icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- Section: Global stylesheet -->
    <link rel="stylesheet" href="<?= htmlspecialchars($basePath) ?>assets/css/style.css?v=20260917-hero">
</head>
<body>
    <!-- Section: Main website wrapper -->
    <div class="site-wrapper">

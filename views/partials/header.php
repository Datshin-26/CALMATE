<?php $assetBase = $assetBase ?? '../'; ?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($_SESSION['theme'] ?? 'light') ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? e($pageTitle) . ' · CalMate' : 'CalMate' ?></title>
<link rel="icon" href="<?= $assetBase ?>assets/icons/favicon.svg">
<link rel="manifest" href="<?= $assetBase ?>manifest.json">

<!-- Bootstrap 5 -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
<!-- Font Awesome -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<!-- SweetAlert2 -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/limonte-sweetalert2/11.10.5/sweetalert2.min.css" rel="stylesheet">
<!-- Google Font -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="<?= $assetBase ?>assets/css/style.css">
</head>
<body>

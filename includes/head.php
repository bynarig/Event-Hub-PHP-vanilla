<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? e($pageTitle) . ' - ' : ''; ?>EventHub</title>
    <link rel="stylesheet" href="<?php echo url('css/style.css'); ?>">
    <script src="<?php echo url('js/main.js'); ?>" defer></script>
</head>
<body>

<?php include __DIR__ . '/header.php'; ?>

<main class="main-content">
    <?php
    $flashMessage = getFlashMessage();
    if ($flashMessage):
    ?>
        <div class="container">
            <div class="alert alert-<?php echo e($flashMessage['type']); ?>">
                <?php
                // Allow HTML for specific messages (like password reset)
                if (isset($flashMessage['html']) && $flashMessage['html'] === true) {
                    echo $flashMessage['message'];
                } else {
                    echo e($flashMessage['message']);
                }
                ?>
            </div>
        </div>
    <?php endif; ?>

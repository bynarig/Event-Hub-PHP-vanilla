<?php
/**
 * Stránka 404 - Nenalezeno
 *
 * Zobrazuje se při přístupu na neexistující stránku.
 * Obsahuje:
 * - Chybový kód 404
 * - Volitelnou custom zprávu
 * - Navigační odkazy
 * - Návrhy pro uživatele
 *
 * @file 404.php
 * @author Yaroslav Shabelnyk
 * @version 1.0.0
 * @package EventHub
 */
require_once __DIR__ . '/config.php';

$pageTitle = '404 - Stránka nenalezena';
http_response_code(404);

// Get custom 404 message if set
$customMessage = get404Message();
?>

<?php require __DIR__ . '/includes/head.php'; ?>

<div class="container">
    <div class="error-page">
        <div class="error-code">
            404
        </div>

        <h1 class="error-title">
            Stránka nenalezena
        </h1>

        <?php if ($customMessage): ?>
            <div class="alert alert-info error-message">
                <?php echo e($customMessage); ?>
            </div>
        <?php endif; ?>

        <p class="error-description">
            Omlouváme se, ale stránka, kterou hledáte, neexistuje nebo byla přesunuta.
        </p>

        <div class="error-actions">
            <a href="<?php echo url('index.php'); ?>" class="btn btn-primary margin-right-medium">
                ← Zpět na úvodní stránku
            </a>
            <a href="<?php echo url('pages/events.php'); ?>" class="btn btn-secondary">
                Katalog událostí
            </a>
        </div>

        <div class="error-suggestions">
            <h3>Co můžete zkusit:</h3>
            <ul class="suggestions-list">
                <li>
                    <strong>✓</strong> Zkontrolujte, zda je URL adresa správně napsaná
                </li>
                <li>
                    <strong>✓</strong> Použijte navigační menu výše pro přechod na jinou stránku
                </li>
                <li>
                    <strong>✓</strong> Navštivte <a href="<?php echo url('pages/events.php'); ?>">katalog událostí</a>
                </li>
                <li>
                    <strong>✓</strong> Vraťte se na <a href="<?php echo url('index.php'); ?>">úvodní stránku</a>
                </li>
            </ul>
        </div>

        <?php if (isLoggedIn()): ?>
        <div class="error-footer">
            <p>
                Nebo <a href="<?php echo url('pages/event-form.php'); ?>">vytvořte novou událost</a>
            </p>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

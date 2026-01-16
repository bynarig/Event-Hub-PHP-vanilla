<?php
/**
 * Profil uživatele
 *
 * Zobrazuje informace o přihlášeném uživateli:
 * - Základní údaje (jméno, email, datum registrace)
 * - Seznam vytvořených událostí
 * - Formulář pro změnu hesla
 *
 * @file pages/profile.php
 * @author Yaroslav Shabelnyk
 * @version 1.0.0
 * @package EventHub
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/users.php';
require_once __DIR__ . '/../includes/events.php';


if (!isLoggedIn()) {
    setFlashMessage('error', 'Pro přístup k profilu se musíte přihlásit');
    redirect(url('pages/login.php'));
}

$currentUser = getCurrentUser();
$pageTitle = 'Můj profil';

$errors = [];
$fieldErrors = [];
$success = false;

// Zpracování změny hesla
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    // CSRF token validation
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Neplatný bezpečnostní token. Zkuste to znovu.';
    }

    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Field-specific validation
    if (empty($currentPassword)) {
        $fieldErrors['current_password'] = 'Aktuální heslo je povinné';
    } elseif (!password_verify($currentPassword, $currentUser['password'])) {
        $fieldErrors['current_password'] = 'Aktuální heslo je nesprávné';
    }

    if (empty($newPassword)) {
        $fieldErrors['new_password'] = 'Nové heslo je povinné';
    } elseif (strlen($newPassword) < 6) {
        $fieldErrors['new_password'] = 'Nové heslo musí mít alespoň 6 znaků';
    }

    // Cross-field validation
    if (empty($confirmPassword)) {
        $fieldErrors['confirm_password'] = 'Potvrzení hesla je povinné';
    } elseif ($newPassword !== $confirmPassword) {
        $fieldErrors['confirm_password'] = 'Nová hesla se neshodují';
    }

    // Convert to general errors
    $errors = array_values($fieldErrors);

    if (empty($errors)) {
        if (changePassword($currentUser['id'], $newPassword)) {
            setFlashMessage('success', 'Heslo bylo úspěšně změněno');
            redirect(url('pages/profile.php'));
        } else {
            $errors[] = 'Nepodařilo se změnit heslo';
        }
    }
}

// Získání uživatelových událostí
$userEvents = getUserEvents($currentUser['id']);

// Pagination settings for events
$eventsPerPage = 50;
$currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$totalEvents = count($userEvents);
$totalPages = max(1, ceil($totalEvents / $eventsPerPage));
$currentPage = min($currentPage, $totalPages);
$offset = ($currentPage - 1) * $eventsPerPage;
$paginatedEvents = array_slice($userEvents, $offset, $eventsPerPage);
?>

<?php require __DIR__ . '/../includes/head.php'; ?>

<div class="container">
    <h1 class="page-title">Můj profil</h1>

    <div class="profile-grid">
        <div class="form-container no-margin">
            <h2>Informace o účtu</h2>
            <div class="account-info">
                <p><strong>Uživatelské jméno:</strong> <?php echo e($currentUser['username']); ?></p>
                <p><strong>Email:</strong> <?php echo e($currentUser['email']); ?></p>
                <p><strong>Registrace:</strong> <?php echo date('d.m.Y', strtotime($currentUser['created_at'])); ?></p>
                <?php if ($currentUser['is_admin']): ?>
                    <p><span class="badge badge-admin">Administrátor</span></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-container no-margin">
            <h2>Změna hesla</h2>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul class="error-list">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo e($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST"  id="password-form" novalidate>
                <div class="form-group <?php echo isset($fieldErrors['current_password']) ? 'has-error' : ''; ?>">
                    <label for="current_password">Aktuální heslo <span class="required-indicator">*</span></label>
                    <input type="password" id="current_password" name="current_password" class="form-control" required>
                    <?php if (isset($fieldErrors['current_password'])): ?>
                        <span class="field-error"><?php echo e($fieldErrors['current_password']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group <?php echo isset($fieldErrors['new_password']) ? 'has-error' : ''; ?>">
                    <label for="new_password">Nové heslo <span class="required-indicator">*</span></label>
                    <input type="password" id="new_password" name="new_password" class="form-control" minlength="6" required>
                    <?php if (isset($fieldErrors['new_password'])): ?>
                        <span class="field-error"><?php echo e($fieldErrors['new_password']); ?></span>
                    <?php endif; ?>
                    <small class="form-hint">Minimálně 6 znaků</small>
                </div>

                <div class="form-group <?php echo isset($fieldErrors['confirm_password']) ? 'has-error' : ''; ?>">
                    <label for="confirm_password">Potvrzení nového hesla <span class="required-indicator">*</span></label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="6" required>
                    <?php if (isset($fieldErrors['confirm_password'])): ?>
                        <span class="field-error"><?php echo e($fieldErrors['confirm_password']); ?></span>
                    <?php endif; ?>
                </div>

                <?php echo csrfField(); ?>

                <button type="submit" name="change_password" class="btn btn-primary btn-block">Změnit heslo</button>
            </form>
        </div>
    </div>

    <div class="table-container">
        <div class="table-header">
            <h2>Moje události (<?php echo $totalEvents; ?>)</h2>
            <a href="<?php echo url('pages/event-form.php'); ?>" class="btn btn-success">Vytvořit novou událost</a>
        </div>

        <?php if (empty($userEvents)): ?>
            <div class="empty-state">
                <h3>Zatím jste nevytvořili žádné události</h3>
                <p>Začněte tím, že vytvoříte svou první událost</p>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Název</th>
                        <th>Datum a čas</th>
                        <th>Místo</th>
                        <th>Vytvořeno</th>
                        <th>Akce</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($paginatedEvents as $event): ?>
                        <?php
                        try {
                            $eventDateTime = new DateTime($event['date'] . ' ' . $event['time']);
                        } catch (Exception $e) {
                            $eventDateTime = new DateTime();
                        }
                        ?>
                        <tr>
                            <td>
                                <a href="<?php echo url('pages/event-detail.php?id=' . $event['id']); ?>">
                                    <?php echo e($event['title']); ?>
                                </a>
                            </td>
                            <td><?php echo $eventDateTime->format('d.m.Y H:i'); ?></td>
                            <td><?php echo e($event['location']); ?></td>
                            <td><?php echo date('d.m.Y', strtotime($event['created_at'])); ?></td>
                            <td>
                                <a href="<?php echo url('pages/event-form.php?id=' . $event['id']); ?>" class="btn btn-secondary btn-small">Upravit</a>
                                <form method="POST" action="<?php echo url('pages/event-delete.php'); ?>" class="inline-form" onsubmit="return confirm('Opravdu chcete smazat tuto událost?');">
                                    <input type="hidden" name="id" value="<?php echo $event['id']; ?>">
                                    <?php echo csrfField(); ?>
                                    <button type="submit" class="btn btn-danger btn-small">Smazat</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($currentPage > 1): ?>
                        <a href="<?php echo url('pages/profile.php?page=1'); ?>" title="První stránka">&laquo;</a>
                        <a href="<?php echo url('pages/profile.php?page=' . ($currentPage - 1)); ?>" title="Předchozí stránka">&lsaquo;</a>
                    <?php else: ?>
                        <span class="disabled">&laquo;</span>
                        <span class="disabled">&lsaquo;</span>
                    <?php endif; ?>

                    <?php
                    $range = 2;
                    $start = max(1, $currentPage - $range);
                    $end = min($totalPages, $currentPage + $range);

                    if ($start > 1): ?>
                        <a href="<?php echo url('pages/profile.php?page=1'); ?>">1</a>
                        <?php if ($start > 2): ?><span class="pagination-ellipsis">...</span><?php endif; ?>
                    <?php endif; ?>

                    <?php for ($i = $start; $i <= $end; $i++): ?>
                        <?php if ($i === $currentPage): ?>
                            <span class="current"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="<?php echo url('pages/profile.php?page=' . $i); ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($end < $totalPages): ?>
                        <?php if ($end < $totalPages - 1): ?><span class="pagination-ellipsis">...</span><?php endif; ?>
                        <a href="<?php echo url('pages/profile.php?page=' . $totalPages); ?>"><?php echo $totalPages; ?></a>
                    <?php endif; ?>

                    <?php if ($currentPage < $totalPages): ?>
                        <a href="<?php echo url('pages/profile.php?page=' . ($currentPage + 1)); ?>" title="Další stránka">&rsaquo;</a>
                        <a href="<?php echo url('pages/profile.php?page=' . $totalPages); ?>" title="Poslední stránka">&raquo;</a>
                    <?php else: ?>
                        <span class="disabled">&rsaquo;</span>
                        <span class="disabled">&raquo;</span>
                    <?php endif; ?>

                    <div class="pagination-goto">
                        <input type="number" class="pagination-input" min="1" max="<?php echo $totalPages; ?>" value="<?php echo $currentPage; ?>" data-base-url="<?php echo url('pages/profile.php?page='); ?>">
                        <span class="pagination-total">z <?php echo $totalPages; ?></span>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>


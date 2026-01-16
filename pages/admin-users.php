<?php
/**
 * Administrace uživatelů
 *
 * Umožňuje administrátorům:
 * - Prohlížet seznam uživatelů
 * - Blokovat/odblokovat uživatele
 * - Povyšovat/degradovat administrátory
 *
 * Přístup pouze pro administrátory.
 *
 * @file pages/admin-users.php
 * @author Yaroslav Shabelnyk
 * @version 1.0.0
 * @package EventHub
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/users.php';


if (!isAdmin()) {
    setFlashMessage('error', 'Nemáte oprávnění pro přístup k této stránce');
    redirect(url('index.php'));
}

$pageTitle = 'Správa uživatelů';

// Zpracování blokování/odblokování
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_block'])) {
    // CSRF token validation
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlashMessage('error', 'Neplatný bezpečnostní token. Zkuste to znovu.');
        redirect(url('pages/admin-users.php'));
    }

    $userId = (int)$_POST['user_id'];
    $blocked = isset($_POST['blocked']) && $_POST['blocked'] === '1';

    if (toggleUserBlock($userId, $blocked)) {
        setFlashMessage('success', $blocked ? 'Uživatel byl zablokován' : 'Uživatel byl odblokován');
    } else {
        setFlashMessage('error', 'Nepodařilo se změnit stav uživatele');
    }
    redirect(url('pages/admin-users.php'));
}

// Zpracování změny admin statusu
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_admin'])) {
    // CSRF token validation
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlashMessage('error', 'Neplatný bezpečnostní token. Zkuste to znovu.');
        redirect(url('pages/admin-users.php'));
    }

    $userId = (int)$_POST['user_id'];
    $makeAdmin = isset($_POST['make_admin']) && $_POST['make_admin'] === '1';
    $currentUser = getCurrentUser();

    // Prevent removing admin rights from yourself
    if (!$makeAdmin && $userId === $currentUser['id']) {
        setFlashMessage('error', 'Nemůžete odebrat admin práva sami sobě');
        redirect(url('pages/admin-users.php'));
    }

    // Prevent removing last admin
    if (!$makeAdmin) {
        $users = getAllUsers();
        $adminCount = count(array_filter($users, function($u) { return $u['is_admin']; }));
        if ($adminCount <= 1) {
            setFlashMessage('error', 'Nemůžete odebrat poslední admin práva');
            redirect(url('pages/admin-users.php'));
        }
    }

    if (toggleUserAdmin($userId, $makeAdmin)) {
        setFlashMessage('success', $makeAdmin ? 'Uživatel byl povýšen na administrátora' : 'Admin práva byla odebrána');
    } else {
        setFlashMessage('error', 'Nepodařilo se změnit admin status');
    }
    redirect(url('pages/admin-users.php'));
}

// Zpracování resetu hesla
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    // CSRF token validation
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlashMessage('error', 'Neplatný bezpečnostní token. Zkuste to znovu.');
        redirect(url('pages/admin-users.php'));
    }

    $userId = (int)$_POST['user_id'];
    $currentUser = getCurrentUser();

    // Admin nemůže resetovat své vlastní heslo tímto způsobem
    if ($userId === $currentUser['id']) {
        setFlashMessage('error', 'Pro změnu vlastního hesla použijte svůj profil');
        redirect(url('pages/admin-users.php'));
    }

    $newPassword = resetUserPassword($userId);
    if ($newPassword !== false) {
        $targetUser = getUserById($userId);
        setFlashMessage('success', 'Heslo pro uživatele "' . e($targetUser['username']) . '" bylo resetováno. Nové heslo: <strong>' . e($newPassword) . '</strong><br><small>Toto heslo se zobrazí pouze jednou. Zapamatujte si ho nebo ho předejte uživateli.</small>', true);
    } else {
        setFlashMessage('error', 'Nepodařilo se resetovat heslo');
    }
    redirect(url('pages/admin-users.php'));
}

// Increase memory for loading all users
ini_set('memory_limit', '512M');
$users = getAllUsers();

// Pagination settings
$usersPerPage = 50;
$currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$totalUsers = count($users);
$totalPages = max(1, ceil($totalUsers / $usersPerPage));
$currentPage = min($currentPage, $totalPages);
$offset = ($currentPage - 1) * $usersPerPage;
$paginatedUsers = array_slice($users, $offset, $usersPerPage);
?>

<?php require __DIR__ . '/../includes/head.php'; ?>

<div class="container">
    <h1 class="page-title">Správa uživatelů</h1>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Uživatelské jméno</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Stav</th>
                    <th>Registrace</th>
                    <th>Akce</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($paginatedUsers as $user): ?>
                    <tr>
                        <td><?php echo $user['id']; ?></td>
                        <td><?php echo e($user['username']); ?></td>
                        <td><?php echo e($user['email']); ?></td>
                        <td>
                            <?php if ($user['is_admin']): ?>
                                <span class="badge badge-admin">Admin</span>
                            <?php else: ?>
                                Uživatel
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($user['is_blocked']): ?>
                                <span class="badge badge-danger">Zablokován</span>
                            <?php else: ?>
                                <span class="badge badge-success">Aktivní</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('d.m.Y', strtotime($user['created_at'])); ?></td>
                        <td>
                            <?php
                            $currentUser = getCurrentUser();
                            $isCurrentUser = $user['id'] === $currentUser['id'];
                            ?>
                            <?php if (!$user['is_admin']): ?>
                                <form method="POST"  class="inline-form-spaced">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <input type="hidden" name="blocked" value="<?php echo $user['is_blocked'] ? '0' : '1'; ?>">
                                    <?php echo csrfField(); ?>
                                    <button type="submit" name="toggle_block" class="btn btn-small <?php echo $user['is_blocked'] ? 'btn-success' : 'btn-danger'; ?>">
                                        <?php echo $user['is_blocked'] ? 'Odblokovat' : 'Zablokovat'; ?>
                                    </button>
                                </form>
                                <form method="POST"  class="inline-form">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <input type="hidden" name="make_admin" value="1">
                                    <?php echo csrfField(); ?>
                                    <button type="submit" name="toggle_admin" class="btn btn-small btn-primary">
                                        Povýšit na admina
                                    </button>
                                </form>
                            <?php else: ?>
                                <?php
                                // Count total admins to prevent removing the last one
                                $adminCount = count(array_filter($users, function($u) { return $u['is_admin']; }));
                                $canRemoveAdmin = $adminCount > 1 && !$isCurrentUser;
                                ?>
                                <?php if ($isCurrentUser): ?>
                                    <span class="text-muted">Váš účet</span>
                                <?php elseif ($canRemoveAdmin): ?>
                                    <form method="POST"  class="inline-form">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <input type="hidden" name="make_admin" value="0">
                                        <?php echo csrfField(); ?>
                                        <button type="submit" name="toggle_admin" class="btn btn-small btn-secondary">
                                            Odebrat admin práva
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">Poslední admin</span>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php
                            // Reset hesla - zobrazit pro všechny uživatele kromě sebe sama
                            if (!$isCurrentUser):
                            ?>
                                <form method="POST"  class="inline-form">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <?php echo csrfField(); ?>
                                    <button type="submit" name="reset_password" class="btn btn-small btn-warning" onclick="return confirm('Opravdu chcete resetovat heslo uživatele <?php echo e($user['username']); ?>?');">
                                        Resetovat heslo
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php if ($currentPage > 1): ?>
                <a href="<?php echo url('pages/admin-users.php?page=1'); ?>" title="První stránka">&laquo;</a>
                <a href="<?php echo url('pages/admin-users.php?page=' . ($currentPage - 1)); ?>" title="Předchozí stránka">&lsaquo;</a>
            <?php else: ?>
                <span class="disabled">&laquo;</span>
                <span class="disabled">&lsaquo;</span>
            <?php endif; ?>

            <?php
            $range = 2;
            $start = max(1, $currentPage - $range);
            $end = min($totalPages, $currentPage + $range);

            if ($start > 1): ?>
                <a href="<?php echo url('pages/admin-users.php?page=1'); ?>">1</a>
                <?php if ($start > 2): ?><span class="pagination-ellipsis">...</span><?php endif; ?>
            <?php endif; ?>

            <?php for ($i = $start; $i <= $end; $i++): ?>
                <?php if ($i === $currentPage): ?>
                    <span class="current"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="<?php echo url('pages/admin-users.php?page=' . $i); ?>"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($end < $totalPages): ?>
                <?php if ($end < $totalPages - 1): ?><span class="pagination-ellipsis">...</span><?php endif; ?>
                <a href="<?php echo url('pages/admin-users.php?page=' . $totalPages); ?>"><?php echo $totalPages; ?></a>
            <?php endif; ?>

            <?php if ($currentPage < $totalPages): ?>
                <a href="<?php echo url('pages/admin-users.php?page=' . ($currentPage + 1)); ?>" title="Další stránka">&rsaquo;</a>
                <a href="<?php echo url('pages/admin-users.php?page=' . $totalPages); ?>" title="Poslední stránka">&raquo;</a>
            <?php else: ?>
                <span class="disabled">&rsaquo;</span>
                <span class="disabled">&raquo;</span>
            <?php endif; ?>

            <div class="pagination-goto">
                <input type="number" class="pagination-input" min="1" max="<?php echo $totalPages; ?>" value="<?php echo $currentPage; ?>" data-base-url="<?php echo url('pages/admin-users.php?page='); ?>">
                <span class="pagination-total">z <?php echo $totalPages; ?></span>
            </div>
        </div>
    <?php endif; ?>

    <p class="text-center text-muted">Celkem uživatelů: <?php echo $totalUsers; ?></p>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

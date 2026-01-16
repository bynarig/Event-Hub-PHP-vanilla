<?php
/**
 * Přihlašovací stránka
 *
 * Zpracovává přihlášení uživatelů. Obsahuje:
 * - Server-side validaci
 * - CSRF ochranu
 * - Kontrolu blokovaných účtů
 * - Přesměrování po úspěšném přihlášení
 *
 * @file pages/login.php
 * @author Yaroslav Shabelnyk
 * @version 1.0.0
 * @package EventHub
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/users.php';


$pageTitle = 'Přihlášení';

$errors = [];
$fieldErrors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token validation
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Neplatný bezpečnostní token. Zkuste to znovu.';
    }

    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Server-side validation
    if (empty($email)) {
        $fieldErrors['email'] = 'Email je povinný';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $fieldErrors['email'] = 'Neplatný formát emailu';
    }

    if (empty($password)) {
        $fieldErrors['password'] = 'Heslo je povinné';
    }

    // Convert field errors to general errors
    $errors = array_merge($errors, array_values($fieldErrors));

    if (empty($errors)) {
        if (loginUser($email, $password)) {
            setFlashMessage('success', 'Byli jste úspěšně přihlášeni!');
            redirect(url('index.php'));
        } else {
            $errors[] = 'Nesprávný email nebo heslo, nebo je váš účet zablokován';
        }
    }
}
?>

<?php require __DIR__ . '/../includes/head.php'; ?>

<div class="container">
    <div class="form-container">
        <h2>Přihlášení</h2>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul class="error-list">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo e($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST"  id="login-form" novalidate>
            <div class="form-group <?php echo isset($fieldErrors['email']) ? 'has-error' : ''; ?>">
                <label for="email">Email <span class="required-indicator">*</span></label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control"
                    value="<?php echo e($email); ?>"
                    required
                    <?php if (isset($fieldErrors['email'])): ?>aria-describedby="email-error"<?php endif; ?>
                >
                <?php if (isset($fieldErrors['email'])): ?>
                    <span class="field-error" id="email-error"><?php echo e($fieldErrors['email']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group <?php echo isset($fieldErrors['password']) ? 'has-error' : ''; ?>">
                <label for="password">Heslo <span class="required-indicator">*</span></label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    required
                    <?php if (isset($fieldErrors['password'])): ?>aria-describedby="password-error"<?php endif; ?>
                >
                <?php if (isset($fieldErrors['password'])): ?>
                    <span class="field-error" id="password-error"><?php echo e($fieldErrors['password']); ?></span>
                <?php endif; ?>
            </div>

            <?php echo csrfField(); ?>

            <button type="submit" class="btn btn-primary btn-block">Přihlásit se</button>
        </form>

        <p class="form-footer">
            Ještě nemáte účet? <a href="<?php echo url('pages/register.php'); ?>">Zaregistrujte se</a>
        </p>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

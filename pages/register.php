<?php
/**
 * Registrační stránka
 *
 * Zpracovává registraci nových uživatelů. Obsahuje:
 * - Server-side validaci všech polí
 * - Client-side validaci (HTML5 + JavaScript)
 * - Kontrolu shody hesel
 * - CSRF ochranu
 * - Předvyplnění formuláře po chybě
 *
 * @file pages/register.php
 * @author Yaroslav Shabelnyk
 * @version 1.0.0
 * @package EventHub
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/users.php';


$pageTitle = 'Registrace';

$errors = [];
$fieldErrors = []; // Field-specific errors
$formData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token validation
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Neplatný bezpečnostní token. Zkuste to znovu.';
    }

    $formData['username'] = sanitizeInput($_POST['username'] ?? '');
    $formData['email'] = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    // Validace uživatelského jména
    if (empty($formData['username'])) {
        $fieldErrors['username'] = 'Uživatelské jméno je povinné';
    } elseif (strlen($formData['username']) < 3) {
        $fieldErrors['username'] = 'Uživatelské jméno musí mít alespoň 3 znaky';
    } elseif (strlen($formData['username']) > 50) {
        $fieldErrors['username'] = 'Uživatelské jméno může mít maximálně 50 znaků';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $formData['username'])) {
        $fieldErrors['username'] = 'Uživatelské jméno může obsahovat pouze písmena, čísla a podtržítka';
    }

    // Validace emailu
    if (empty($formData['email'])) {
        $fieldErrors['email'] = 'Email je povinný';
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $fieldErrors['email'] = 'Neplatný formát emailu';
    } elseif (strlen($formData['email']) > 100) {
        $fieldErrors['email'] = 'Email může mít maximálně 100 znaků';
    }

    // Validace hesla
    if (empty($password)) {
        $fieldErrors['password'] = 'Heslo je povinné';
    } elseif (strlen($password) < 6) {
        $fieldErrors['password'] = 'Heslo musí mít alespoň 6 znaků';
    } elseif (strlen($password) > 100) {
        $fieldErrors['password'] = 'Heslo může mít maximálně 100 znaků';
    }

    // Validace potvrzení hesla - cross-field validation
    if (empty($passwordConfirm)) {
        $fieldErrors['password_confirm'] = 'Potvrzení hesla je povinné';
    } elseif ($password !== $passwordConfirm) {
        $fieldErrors['password_confirm'] = 'Hesla se neshodují';
    }

    // Kontrola duplicity (pouze pokud nejsou jiné chyby)
    if (empty($fieldErrors)) {
        if (getUserByEmail($formData['email'])) {
            $fieldErrors['email'] = 'Email je již registrován';
        }
        if (getUserByUsername($formData['username'])) {
            $fieldErrors['username'] = 'Uživatelské jméno je již použito';
        }
    }

    // Convert field errors to general errors array for display
    $errors = array_values($fieldErrors);

    // Registrace
    if (empty($errors)) {
        if (registerUser($formData['username'], $formData['email'], $password)) {
            setFlashMessage('success', 'Registrace byla úspěšná! Nyní se můžete přihlásit.');
            redirect(url('pages/login.php'));
        } else {
            $errors[] = 'Registrace se nezdařila. Zkuste to prosím znovu.';
        }
    }
}
?>

<?php require __DIR__ . '/../includes/head.php'; ?>

<div class="container">
    <div class="form-container">
        <h2>Registrace</h2>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul class="error-list">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo e($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST"  id="register-form" novalidate>
            <div class="form-group <?php echo isset($fieldErrors['username']) ? 'has-error' : ''; ?>">
                <label for="username">Uživatelské jméno <span class="required-indicator">*</span></label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    class="form-control"
                    value="<?php echo e($formData['username'] ?? ''); ?>"
                    minlength="3"
                    maxlength="50"
                    pattern="[a-zA-Z0-9_]+"
                    required
                    aria-describedby="username-hint<?php echo isset($fieldErrors['username']) ? ' username-error' : ''; ?>"
                >
                <?php if (isset($fieldErrors['username'])): ?>
                    <span class="field-error" id="username-error"><?php echo e($fieldErrors['username']); ?></span>
                <?php endif; ?>
                <small class="form-hint" id="username-hint">Pouze písmena, čísla a podtržítka, minimálně 3 znaky</small>
            </div>

            <div class="form-group <?php echo isset($fieldErrors['email']) ? 'has-error' : ''; ?>">
                <label for="email">Email <span class="required-indicator">*</span></label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control"
                    value="<?php echo e($formData['email'] ?? ''); ?>"
                    maxlength="100"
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
                    minlength="6"
                    maxlength="100"
                    required
                    aria-describedby="password-hint<?php echo isset($fieldErrors['password']) ? ' password-error' : ''; ?>"
                >
                <?php if (isset($fieldErrors['password'])): ?>
                    <span class="field-error" id="password-error"><?php echo e($fieldErrors['password']); ?></span>
                <?php endif; ?>
                <small class="form-hint" id="password-hint">Minimálně 6 znaků</small>
            </div>

            <div class="form-group <?php echo isset($fieldErrors['password_confirm']) ? 'has-error' : ''; ?>">
                <label for="password_confirm">Potvrzení hesla <span class="required-indicator">*</span></label>
                <input
                    type="password"
                    id="password_confirm"
                    name="password_confirm"
                    class="form-control"
                    minlength="6"
                    maxlength="100"
                    required
                    <?php if (isset($fieldErrors['password_confirm'])): ?>aria-describedby="password_confirm-error"<?php endif; ?>
                >
                <?php if (isset($fieldErrors['password_confirm'])): ?>
                    <span class="field-error" id="password_confirm-error"><?php echo e($fieldErrors['password_confirm']); ?></span>
                <?php endif; ?>
                <span id="password-match-indicator"></span>
            </div>

            <?php echo csrfField(); ?>

            <button type="submit" class="btn btn-primary btn-block">Zaregistrovat se</button>
        </form>

        <p class="form-footer">
            Již máte účet? <a href="<?php echo url('pages/login.php'); ?>">Přihlaste se</a>
        </p>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

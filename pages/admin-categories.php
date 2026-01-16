<?php
/**
 * Administrace kategorií
 *
 * Umožňuje administrátorům:
 * - Prohlížet seznam kategorií
 * - Přidávat nové kategorie
 * - Upravovat existující kategorie
 * - Mazat kategorie
 *
 * Přístup pouze pro administrátory.
 *
 * @file pages/admin-categories.php
 * @author Yaroslav Shabelnyk
 * @version 1.0.0
 * @package EventHub
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/categories.php';

if (!isAdmin()) {
    setFlashMessage('error', 'Nemáte oprávnění pro přístup k této stránce');
    redirect(url('index.php'));
}

$pageTitle = 'Správa kategorií';

$errors = [];
$fieldErrors = [];
$formData = [];
$editMode = false;
$editId = 0;

// Zpracování formuláře
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token validation
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Neplatný bezpečnostní token. Zkuste to znovu.';
    }

    if (isset($_POST['create']) || isset($_POST['update'])) {
        $formData['name'] = sanitizeInput($_POST['name'] ?? '');
        $formData['slug'] = sanitizeInput($_POST['slug'] ?? '');

        // Field-specific validation
        if (empty($formData['name'])) {
            $fieldErrors['name'] = 'Název kategorie je povinný';
        } elseif (strlen($formData['name']) < 2) {
            $fieldErrors['name'] = 'Název kategorie musí mít alespoň 2 znaky';
        } elseif (strlen($formData['name']) > 100) {
            $fieldErrors['name'] = 'Název kategorie může mít maximálně 100 znaků';
        }

        if (empty($formData['slug'])) {
            $fieldErrors['slug'] = 'URL slug je povinný';
        } elseif (!preg_match('/^[a-z0-9-]+$/', $formData['slug'])) {
            $fieldErrors['slug'] = 'Slug může obsahovat pouze malá písmena, čísla a pomlčky';
        } elseif (strlen($formData['slug']) > 50) {
            $fieldErrors['slug'] = 'Slug může mít maximálně 50 znaků';
        }

        // Convert to general errors
        $errors = array_values($fieldErrors);

        if (empty($errors)) {
            if (isset($_POST['update'])) {
                $editId = (int)$_POST['id'];
                if (updateCategory($editId, $formData['name'], $formData['slug'])) {
                    setFlashMessage('success', 'Kategorie byla aktualizována');
                    redirect(url('pages/admin-categories.php'));
                } else {
                    $errors[] = 'Nepodařilo se aktualizovat kategorii';
                }
            } else {
                if (createCategory($formData['name'], $formData['slug'])) {
                    setFlashMessage('success', 'Kategorie byla vytvořena');
                    redirect(url('pages/admin-categories.php'));
                } else {
                    $errors[] = 'Nepodařilo se vytvořit kategorii';
                }
            }
        }
    } elseif (isset($_POST['delete'])) {
        $deleteId = (int)$_POST['id'];
        if (deleteCategory($deleteId)) {
            setFlashMessage('success', 'Kategorie byla smazána');
        } else {
            setFlashMessage('error', 'Nepodařilo se smazat kategorii');
        }
        redirect(url('pages/admin-categories.php'));
    }
}

// Načtení kategorie pro úpravu
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $category = getCategoryById($editId);
    if ($category) {
        $editMode = true;
        $formData = $category;
    }
}

$categories = getAllCategories();
?>

<?php require __DIR__ . '/../includes/head.php'; ?>

<div class="container">
    <h1 class="page-title">Správa kategorií</h1>

    <div class="admin-grid">
        <div class="form-container no-margin">
            <h2><?php echo $editMode ? 'Upravit kategorii' : 'Přidat novou kategorii'; ?></h2>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul class="error-list">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo e($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST"  id="category-form" novalidate>
                <?php if ($editMode): ?>
                    <input type="hidden" name="id" value="<?php echo $editId; ?>">
                <?php endif; ?>

                <div class="form-group <?php echo isset($fieldErrors['name']) ? 'has-error' : ''; ?>">
                    <label for="name">Název kategorie <span class="required-indicator">*</span></label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        class="form-control"
                        value="<?php echo e($formData['name'] ?? ''); ?>"
                        minlength="2"
                        maxlength="100"
                        required
                    >
                    <?php if (isset($fieldErrors['name'])): ?>
                        <span class="field-error"><?php echo e($fieldErrors['name']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group <?php echo isset($fieldErrors['slug']) ? 'has-error' : ''; ?>">
                    <label for="slug">URL slug <span class="required-indicator">*</span></label>
                    <input
                        type="text"
                        id="slug"
                        name="slug"
                        class="form-control"
                        value="<?php echo e($formData['slug'] ?? ''); ?>"
                        pattern="[a-z0-9-]+"
                        maxlength="50"
                        required
                    >
                    <?php if (isset($fieldErrors['slug'])): ?>
                        <span class="field-error"><?php echo e($fieldErrors['slug']); ?></span>
                    <?php endif; ?>
                    <small class="form-hint">Pouze malá písmena, čísla a pomlčky (např. koncerty)</small>
                </div>

                <?php if ($editMode): ?>
                    <input type="hidden" name="id" value="<?php echo $editId; ?>">
                <?php endif; ?>

                <?php echo csrfField(); ?>

                <button type="submit" name="<?php echo $editMode ? 'update' : 'create'; ?>" class="btn btn-success btn-block">
                    <?php echo $editMode ? 'Aktualizovat' : 'Přidat kategorii'; ?>
                </button>

                <?php if ($editMode): ?>
                    <a href="<?php echo url('pages/admin-categories.php'); ?>" class="btn btn-secondary btn-block margin-top-small">
                        Zrušit úpravu
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-container no-margin">
            <h2>Seznam kategorií</h2>

            <?php if (empty($categories)): ?>
                <div class="empty-state">
                    <h3>Zatím nejsou žádné kategorie</h3>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Název</th>
                            <th>Slug</th>
                            <th>Akce</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                            <tr>
                                <td><?php echo $category['id']; ?></td>
                                <td><?php echo e($category['name']); ?></td>
                                <td><?php echo e($category['slug']); ?></td>
                                <td>
                                    <a href="<?php echo url('pages/admin-categories.php?edit=' . $category['id']); ?>" class="btn btn-secondary btn-small">
                                        Upravit
                                    </a>
                                    <form method="POST"  class="inline-form" onsubmit="return confirm('Opravdu chcete smazat tuto kategorii?');">
                                        <input type="hidden" name="id" value="<?php echo $category['id']; ?>">
                                        <?php echo csrfField(); ?>
                                        <button type="submit" name="delete" class="btn btn-danger btn-small">
                                            Smazat
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>


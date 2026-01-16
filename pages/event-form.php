<?php
/**
 * Formulář pro vytvoření/úpravu události
 *
 * Zpracovává vytváření nových událostí a editaci existujících.
 * Obsahuje:
 * - Server-side i client-side validaci
 * - Upload obrázků
 * - CSRF ochranu
 * - Kontrolu oprávnění
 * - Předvyplnění formuláře při editaci nebo chybě
 *
 * @file pages/event-form.php
 * @author Yaroslav Shabelnyk
 * @version 1.0.0
 * @package EventHub
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/events.php';
require_once __DIR__ . '/../includes/categories.php';


if (!isLoggedIn()) {
    setFlashMessage('error', 'Pro vytvoření události se musíte přihlásit');
    redirect(url('pages/login.php'));
}

$currentUser = getCurrentUser();
$eventId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$event = null;
$isEdit = false;

// Pokud je to úprava, načteme událost
if ($eventId > 0) {
    $event = getEventById($eventId);
    if (!$event) {
        setFlashMessage('error', 'Událost nebyla nalezena');
        redirect(url('pages/events.php'));
    }

    // Kontrola oprávnění
    if (!canEditEvent($event, $currentUser)) {
        setFlashMessage('error', 'Nemáte oprávnění upravovat tuto událost');
        redirect(url('pages/events.php'));
    }

    $isEdit = true;
}

$pageTitle = $isEdit ? 'Upravit událost' : 'Vytvořit událost';
$categories = getAllCategories();
$errors = [];
$fieldErrors = [];
$formData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token validation
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Neplatný bezpečnostní token. Zkuste to znovu.';
    }

    $formData['title'] = sanitizeInput($_POST['title'] ?? '');
    $formData['description'] = sanitizeInput($_POST['description'] ?? '');
    $formData['date'] = sanitizeInput($_POST['date'] ?? '');
    $formData['time'] = sanitizeInput($_POST['time'] ?? '');
    $formData['location'] = sanitizeInput($_POST['location'] ?? '');
    $formData['address'] = sanitizeInput($_POST['address'] ?? '');
    $formData['category_id'] = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;

    // Field-specific validation
    if (empty($formData['title'])) {
        $fieldErrors['title'] = 'Název události je povinný';
    } elseif (strlen($formData['title']) < 3) {
        $fieldErrors['title'] = 'Název události musí mít alespoň 3 znaky';
    } elseif (strlen($formData['title']) > 200) {
        $fieldErrors['title'] = 'Název události může mít maximálně 200 znaků';
    }

    if (empty($formData['description'])) {
        $fieldErrors['description'] = 'Popis události je povinný';
    } elseif (strlen($formData['description']) < 10) {
        $fieldErrors['description'] = 'Popis události musí mít alespoň 10 znaků';
    } elseif (strlen($formData['description']) > 1000) {
        $fieldErrors['description'] = 'Popis události může mít maximálně 1000 znaků';
    }

    if (empty($formData['date'])) {
        $fieldErrors['date'] = 'Datum je povinné';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $formData['date'])) {
        $fieldErrors['date'] = 'Neplatný formát data';
    } elseif ($formData['date'] < date('Y-m-d') && !$isEdit) {
        $fieldErrors['date'] = 'Datum události nemůže být v minulosti';
    }

    if (empty($formData['time'])) {
        $fieldErrors['time'] = 'Čas je povinný';
    } elseif (!preg_match('/^\d{2}:\d{2}$/', $formData['time'])) {
        $fieldErrors['time'] = 'Neplatný formát času';
    }

    if (empty($formData['location'])) {
        $fieldErrors['location'] = 'Místo konání je povinné';
    } elseif (strlen($formData['location']) > 200) {
        $fieldErrors['location'] = 'Místo konání může mít maximálně 200 znaků';
    }

    if ($formData['category_id'] <= 0) {
        $fieldErrors['category_id'] = 'Vyberte kategorii události';
    } else {
        // Validate category exists
        $categoryExists = false;
        foreach ($categories as $cat) {
            if ($cat['id'] === $formData['category_id']) {
                $categoryExists = true;
                break;
            }
        }
        if (!$categoryExists) {
            $fieldErrors['category_id'] = 'Vybraná kategorie neexistuje';
        }
    }

    // Image upload handling
    $uploadedImage = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['image'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $fieldErrors['image'] = 'Chyba při nahrávání souboru';
        } else {
            // Validate file type
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            if (!in_array($mimeType, $allowedTypes)) {
                $fieldErrors['image'] = 'Povolené formáty: JPG, PNG, GIF, WebP';
            } elseif ($file['size'] > 5 * 1024 * 1024) { // 5MB max
                $fieldErrors['image'] = 'Maximální velikost obrázku je 5MB';
            } else {
                // Generate unique filename
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = uniqid('event_') . '.' . strtolower($extension);
                $uploadPath = __DIR__ . '/../uploads/' . $filename;

                if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                    $uploadedImage = $filename;
                } else {
                    $fieldErrors['image'] = 'Nepodařilo se uložit obrázek';
                }
            }
        }
    }

    // Convert field errors to general errors
    $errors = array_values($fieldErrors);

    // Uložení
    if (empty($errors)) {
        $formData['user_id'] = $currentUser['id'];

        // Add image to form data if uploaded
        if ($uploadedImage) {
            $formData['image'] = $uploadedImage;
        } elseif ($isEdit && isset($event['image'])) {
            $formData['image'] = $event['image']; // Keep existing image
        }

        if ($isEdit) {
            if (updateEvent($eventId, $formData)) {
                setFlashMessage('success', 'Událost byla úspěšně aktualizována');
                redirect(url('pages/event-detail.php?id=' . $eventId));
            } else {
                $errors[] = 'Nepodařilo se aktualizovat událost';
            }
        } else {
            $newEventId = createEvent($formData);
            if ($newEventId) {
                setFlashMessage('success', 'Událost byla úspěšně vytvořena');
                redirect(url('pages/event-detail.php?id=' . $newEventId));
            } else {
                $errors[] = 'Nepodařilo se vytvořit událost';
            }
        }
    }
} elseif ($isEdit) {
    // Předvyplnění formuláře při úpravě
    $formData = $event;
}
?>

<?php require __DIR__ . '/../includes/head.php'; ?>

<div class="container">
    <div class="form-container">
        <h2><?php echo $isEdit ? 'Upravit událost' : 'Vytvořit novou událost'; ?></h2>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul class="error-list">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo e($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST"  id="event-form" enctype="multipart/form-data" novalidate>
            <div class="form-group <?php echo isset($fieldErrors['title']) ? 'has-error' : ''; ?>">
                <label for="title">Název události <span class="required-indicator">*</span></label>
                <input
                    type="text"
                    id="title"
                    name="title"
                    class="form-control"
                    value="<?php echo e($formData['title'] ?? ''); ?>"
                    minlength="3"
                    maxlength="200"
                    required
                    <?php if (isset($fieldErrors['title'])): ?>aria-describedby="title-error"<?php endif; ?>
                >
                <?php if (isset($fieldErrors['title'])): ?>
                    <span class="field-error" id="title-error"><?php echo e($fieldErrors['title']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group <?php echo isset($fieldErrors['category_id']) ? 'has-error' : ''; ?>">
                <label for="category_id">Kategorie <span class="required-indicator">*</span></label>
                <select id="category_id" name="category_id" class="form-control" required <?php if (isset($fieldErrors['category_id'])): ?>aria-describedby="category_id-error"<?php endif; ?>>
                    <option value="">Vyberte kategorii</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo (isset($formData['category_id']) && $formData['category_id'] === $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo e($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($fieldErrors['category_id'])): ?>
                    <span class="field-error" id="category_id-error"><?php echo e($fieldErrors['category_id']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group <?php echo isset($fieldErrors['description']) ? 'has-error' : ''; ?>">
                <label for="description">Popis události <span class="required-indicator">*</span></label>
                <textarea
                    id="description"
                    name="description"
                    class="form-control"
                    rows="6"
                    minlength="10"
                    maxlength="1000"
                    required
                    <?php if (isset($fieldErrors['description'])): ?>aria-describedby="description-error"<?php endif; ?>
                ><?php echo e($formData['description'] ?? ''); ?></textarea>
                <small class="form-hint">Minimálně 10, maximálně 1000 znaků</small>
                <?php if (isset($fieldErrors['description'])): ?>
                    <span class="field-error" id="description-error"><?php echo e($fieldErrors['description']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group <?php echo isset($fieldErrors['date']) ? 'has-error' : ''; ?>">
                <label for="date">Datum <span class="required-indicator">*</span></label>
                <input
                    type="date"
                    id="date"
                    name="date"
                    class="form-control"
                    value="<?php echo e($formData['date'] ?? ''); ?>"
                    min="<?php echo $isEdit ? '' : date('Y-m-d'); ?>"
                    required
                    <?php if (isset($fieldErrors['date'])): ?>aria-describedby="date-error"<?php endif; ?>
                >
                <?php if (isset($fieldErrors['date'])): ?>
                    <span class="field-error" id="date-error"><?php echo e($fieldErrors['date']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group <?php echo isset($fieldErrors['time']) ? 'has-error' : ''; ?>">
                <label for="time">Čas <span class="required-indicator">*</span></label>
                <input
                    type="time"
                    id="time"
                    name="time"
                    class="form-control"
                    value="<?php echo e($formData['time'] ?? ''); ?>"
                    required
                    <?php if (isset($fieldErrors['time'])): ?>aria-describedby="time-error"<?php endif; ?>
                >
                <?php if (isset($fieldErrors['time'])): ?>
                    <span class="field-error" id="time-error"><?php echo e($fieldErrors['time']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group <?php echo isset($fieldErrors['location']) ? 'has-error' : ''; ?>">
                <label for="location">Místo konání <span class="required-indicator">*</span></label>
                <input
                    type="text"
                    id="location"
                    name="location"
                    class="form-control"
                    value="<?php echo e($formData['location'] ?? ''); ?>"
                    maxlength="200"
                    placeholder="např. O2 arena"
                    required
                    <?php if (isset($fieldErrors['location'])): ?>aria-describedby="location-error"<?php endif; ?>
                >
                <?php if (isset($fieldErrors['location'])): ?>
                    <span class="field-error" id="location-error"><?php echo e($fieldErrors['location']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="address">Adresa</label>
                <textarea
                    id="address"
                    name="address"
                    class="form-control"
                    rows="3"
                    placeholder="Detailní adresa místa konání (nepovinné)"
                ><?php echo e($formData['address'] ?? ''); ?></textarea>
            </div>

            <div class="form-group <?php echo isset($fieldErrors['image']) ? 'has-error' : ''; ?>">
                <label for="image">Obrázek události</label>
                <div class="image-upload-container">
                    <input
                        type="file"
                        id="image"
                        name="image"
                        class="form-control"
                        accept="image/jpeg,image/png,image/gif,image/webp"
                        aria-describedby="image-hint<?php echo isset($fieldErrors['image']) ? ' image-error' : ''; ?>"
                    >
                    <small class="form-hint" id="image-hint">Povolené formáty: JPG, PNG, GIF, WebP. Max velikost: 5MB</small>
                    <?php if (isset($fieldErrors['image'])): ?>
                        <span class="field-error" id="image-error"><?php echo e($fieldErrors['image']); ?></span>
                    <?php endif; ?>

                    <img id="image-preview" class="image-preview" src="data:," alt="Náhled obrázku">

                    <?php if ($isEdit && !empty($event['image'])): ?>
                        <div class="current-image">
                            <p>Aktuální obrázek:</p>
                            <img src="<?php echo url('uploads/' . $event['image']); ?>" alt="Aktuální obrázek události">
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php echo csrfField(); ?>

            <button type="submit" class="btn btn-success btn-block">
                <?php echo $isEdit ? 'Uložit změny' : 'Vytvořit událost'; ?>
            </button>

            <a href="<?php echo $isEdit ? url('pages/event-detail.php?id=' . $eventId) : url('pages/events.php'); ?>" class="btn btn-secondary btn-block margin-top-small">
                Zrušit
            </a>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

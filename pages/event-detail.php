<?php
/**
 * Detail události
 *
 * Zobrazuje kompletní informace o události včetně:
 * - Název, popis, datum, čas, místo
 * - Kategorie a organizátor
 * - Obrázek (pokud existuje)
 * - Tlačítka pro úpravu/smazání (dle oprávnění)
 *
 * @file pages/event-detail.php
 * @author Yaroslav Shabelnyk
 * @version 1.0.0
 * @package EventHub
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/events.php';
require_once __DIR__ . '/../includes/categories.php';
require_once __DIR__ . '/../includes/users.php';


$eventId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$event = getEventById($eventId);

if (!$event) {
    trigger404('Událost s ID ' . $eventId . ' nebyla nalezena.');
}

$category = getCategoryById($event['category_id']);
$organizer = getUserById($event['user_id']);
$currentUser = getCurrentUser();
$canEdit = canEditEvent($event, $currentUser);

$pageTitle = $event['title'];
?>

<?php require __DIR__ . '/../includes/head.php'; ?>

<div class="container">
    <div class="event-detail">
        <div class="event-detail-header">
            <h1><?php echo e($event['title']); ?></h1>

            <?php if ($category): ?>
                <span class="event-category"><?php echo e($category['name']); ?></span>
            <?php endif; ?>

            <div class="event-meta">
                <div class="event-meta-item">
                    <strong>📅 Datum:</strong>
                    <?php
                    try {
                        $eventDateTime = new DateTime($event['date'] . ' ' . $event['time']);
                    } catch (Exception $e) {
                        $eventDateTime = new DateTime();
                    }
                    echo $eventDateTime->format('d.m.Y');
                    ?>
                </div>

                <div class="event-meta-item">
                    <strong>🕐 Čas:</strong>
                    <?php echo $eventDateTime->format('H:i'); ?>
                </div>

                <div class="event-meta-item">
                    <strong>📍 Místo:</strong>
                    <?php echo e($event['location']); ?>
                </div>

                <?php if ($organizer): ?>
                    <div class="event-meta-item">
                        <strong>👤 Pořadatel:</strong>
                        <?php echo e($organizer['username']); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="event-detail-body">
            <?php if (!empty($event['image'])): ?>
                <div class="event-image">
                    <img src="<?php echo url('uploads/' . $event['image']); ?>" alt="<?php echo e($event['title']); ?>">
                </div>
            <?php endif; ?>

            <h2>Popis události</h2>
            <p><?php echo nl2br(e($event['description'])); ?></p>

            <?php if (!empty($event['address'])): ?>
                <h2>Adresa</h2>
                <p><?php echo nl2br(e($event['address'])); ?></p>
            <?php endif; ?>

            <h2>Informace</h2>
            <p>
                <strong>Vytvořeno:</strong> <?php echo date('d.m.Y H:i', strtotime($event['created_at'])); ?><br>
                <strong>Naposledy upraveno:</strong> <?php echo date('d.m.Y H:i', strtotime($event['updated_at'])); ?>
            </p>
        </div>

        <?php if ($canEdit): ?>
            <div class="event-actions">
                <a href="<?php echo url('pages/event-form.php?id=' . $event['id']); ?>" class="btn btn-primary">Upravit událost</a>
                <form method="POST" action="<?php echo url('pages/event-delete.php'); ?>" class="inline-form" onsubmit="return confirm('Opravdu chcete smazat tuto událost?');">
                    <input type="hidden" name="id" value="<?php echo $event['id']; ?>">
                    <?php echo csrfField(); ?>
                    <button type="submit" class="btn btn-danger">Smazat událost</button>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <div class="margin-top-medium">
        <a href="<?php echo url('pages/events.php'); ?>" class="btn btn-secondary">← Zpět na katalog</a>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>


<?php
/**
 * Úvodní stránka aplikace EventHub
 *
 * Zobrazuje:
 * - Hero sekci s uvítáním a CTA tlačítky
 * - AJAX vyhledávací widget
 * - Přehled kategorií událostí
 * - Nadcházející události (max 6)
 *
 * @file index.php
 * @author Yaroslav Shabelnyk
 * @version 1.0.0
 * @package EventHub
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/events.php';
require_once __DIR__ . '/includes/categories.php';

$pageTitle = 'Úvodní stránka';

$upcomingEvents = getUpcomingEvents(6);

$categories = getAllCategories();
?>

<?php include __DIR__ . '/includes/head.php'; ?>

<div class="container">
    <div class="hero">
        <h1>Vítejte v EventHub</h1>
        <p>Objevte nejzajímavější události ve vašem okolí</p>
        <?php if (!isLoggedIn()): ?>
            <div class="hero-buttons">
                <a href="<?php echo url('pages/register.php'); ?>" class="btn btn-primary margin-right-medium">Zaregistrujte se</a>
                <a href="<?php echo url('pages/events.php'); ?>" class="btn btn-secondary">Prohlédnout události</a>
            </div>
        <?php else: ?>
            <div class="hero-buttons">
                <a href="<?php echo url('pages/event-form.php'); ?>" class="btn btn-success">Vytvořit novou událost</a>
            </div>
        <?php endif; ?>
    </div>

    <!-- AJAX Search Widget -->
    <div class="search-widget">
        <form id="event-search-form" class="search-form">
            <div class="form-group">
                <label for="event-search">Vyhledat událost:</label>
                <input
                    type="text"
                    id="event-search"
                    class="form-control"
                    placeholder="Zadejte název, místo nebo popis..."
                    autocomplete="off"
                >
            </div>
            <div id="search-results" class="search-results"></div>
        </form>
    </div>

    <section class="categories">
        <h2>Kategorie událostí</h2>
        <div class="category-grid">
            <?php foreach ($categories as $category): ?>
                <a href="<?php echo url('pages/events.php?category=' . $category['id']); ?>" class="category-card">
                    <h3><?php echo e($category['name']); ?></h3>
                    <p>Prohlédnout</p>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="events-section">
        <h2>Nadcházející události</h2>

        <?php if (empty($upcomingEvents)): ?>
            <div class="empty-state">
                <h3>Zatím nejsou naplánované žádné události</h3>
                <p>Buďte první, kdo vytvoří událost!</p>
                <?php if (isLoggedIn()): ?>
                    <a href="<?php echo url('pages/event-form.php'); ?>" class="btn btn-primary margin-top-medium">Vytvořit událost</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="events-grid">
                <?php foreach ($upcomingEvents as $event): ?>
                    <?php
                    $category = getCategoryById($event['category_id']);
                    $eventDateTime = new DateTime($event['date'] . ' ' . $event['time']);
                    ?>
                    <div class="event-card">
                        <div class="event-card-header">
                            <h3><?php echo e($event['title']); ?></h3>
                            <div class="event-date">
                                📅 <?php echo $eventDateTime->format('d.m.Y'); ?> v <?php echo $eventDateTime->format('H:i'); ?>
                            </div>
                        </div>
                        <div class="event-card-body">
                            <div class="event-location">
                                📍 <?php echo e($event['location']); ?>
                            </div>
                            <?php if ($category): ?>
                                <span class="event-category"><?php echo e($category['name']); ?></span>
                            <?php endif; ?>
                            <p class="event-description">
                                <?php
                                $description = $event['description'];
                                echo e(mb_strlen($description) > 100 ? mb_substr($description, 0, 100) . '...' : $description);
                                ?>
                            </p>
                        </div>
                        <div class="event-card-footer">
                            <a href="<?php echo url('pages/event-detail.php?id=' . $event['id']); ?>" class="btn btn-primary btn-small">Detail</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="view-all-link">
                <a href="<?php echo url('pages/events.php'); ?>" class="btn btn-primary">Zobrazit všechny události</a>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>


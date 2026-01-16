<?php
/**
 * Katalog událostí s filtrováním a stránkováním
 *
 * Zobrazuje seznam všech událostí s možností:
 * - Filtrování podle kategorie
 * - Filtrování podle data (od-do)
 * - Server-side stránkování (40 položek/stránka)
 * - Přímý vstup čísla stránky
 *
 * @file pages/events.php
 * @author Yaroslav Shabelnyk
 * @version 1.0.0
 * @package EventHub
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/events.php';
require_once __DIR__ . '/../includes/categories.php';


$pageTitle = 'Katalog událostí';

// Získání filtrů
$categoryFilter = isset($_GET['category']) && $_GET['category'] !== '' ? (int)$_GET['category'] : null;
$dateFrom = !empty($_GET['date_from']) ? $_GET['date_from'] : null;
$dateTo = !empty($_GET['date_to']) ? $_GET['date_to'] : null;
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : null;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

// Získání událostí
$result = getFilteredEvents($page, $categoryFilter, $dateFrom, $dateTo, $searchQuery);
$events = $result['events'];
$totalPages = $result['pages'];
$currentPage = $result['current_page'];

// Získání kategorií pro filtr
$categories = getAllCategories();
?>

<?php require __DIR__ . '/../includes/head.php'; ?>

<div class="container">
    <h1 class="page-title">Katalog událostí</h1>

    <div class="filters">
        <h1>Filtrovat události</h1>
        <form method="GET" class="filter-form">
            <div class="form-group">
                <label for="search">Vyhledat</label>
                <input
                    type="text"
                    id="search"
                    name="search"
                    class="form-control"
                    placeholder="Název, místo nebo popis..."
                    value="<?php echo e($searchQuery ?? ''); ?>"
                >
            </div>

            <div class="form-group">
                <label for="category">Kategorie</label>
                <select id="category" name="category" class="form-control">
                    <option value="">Všechny kategorie</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $categoryFilter === $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo e($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="date_from">Datum od</label>
                <input
                    type="date"
                    id="date_from"
                    name="date_from"
                    class="form-control"
                    value="<?php echo e($dateFrom ?? ''); ?>"
                >
            </div>

            <div class="form-group">
                <label for="date_to">Datum do</label>
                <input
                    type="date"
                    id="date_to"
                    name="date_to"
                    class="form-control"
                    value="<?php echo e($dateTo ?? ''); ?>"
                >
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-primary">Filtrovat</button>
                <a href="<?php echo url('pages/events.php'); ?>" class="btn btn-secondary">Zrušit filtry</a>
            </div>
        </form>
    </div>

    <?php if (empty($events)): ?>
        <div class="empty-state">
            <h1>Nebyly nalezeny žádné události</h1>
            <p>Zkuste změnit kritéria filtrování nebo se vraťte na úvodní stránku</p>
            <a href="<?php echo url('pages/events.php'); ?>" class="btn btn-primary margin-top-medium">Zobrazit všechny události</a>
        </div>
    <?php else: ?>
        <div class="events-grid">
            <?php foreach ($events as $event): ?>
                <?php
                $category = getCategoryById($event['category_id']);
                try {
                    $eventDateTime = new DateTime($event['date'] . ' ' . $event['time']);
                } catch (Exception $e) {
                    $eventDateTime = new DateTime();
                }
                $currentUser = getCurrentUser();
                $canEdit = canEditEvent($event, $currentUser);
                ?>
                <div class="event-card">
                    <div class="event-card-header">
                        <h2><?php echo e($event['title']); ?></h2>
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
                            echo e(mb_strlen($description) > 120 ? mb_substr($description, 0, 120) . '...' : $description);
                            ?>
                        </p>
                    </div>
                    <div class="event-card-footer">
                        <a href="<?php echo url('pages/event-detail.php?id=' . $event['id']); ?>" class="btn btn-primary btn-small">Detail</a>
                        <?php if ($canEdit): ?>
                            <a href="<?php echo url('pages/event-form.php?id=' . $event['id']); ?>" class="btn btn-secondary btn-small">Upravit</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <?php
            // Build query string for pagination links
            $queryParams = [];
            if ($searchQuery) $queryParams[] = 'search=' . urlencode($searchQuery);
            if ($categoryFilter) $queryParams[] = 'category=' . $categoryFilter;
            if ($dateFrom) $queryParams[] = 'date_from=' . urlencode($dateFrom);
            if ($dateTo) $queryParams[] = 'date_to=' . urlencode($dateTo);
            $queryString = $queryParams ? '&' . implode('&', $queryParams) : '';
            ?>
            <div class="pagination">
                <?php if ($currentPage > 1): ?>
                    <a href="?page=1<?php echo $queryString; ?>" class="pagination-first" title="První stránka">«</a>
                    <a href="?page=<?php echo $currentPage - 1; ?><?php echo $queryString; ?>" title="Předchozí stránka">‹</a>
                <?php else: ?>
                    <span class="disabled">«</span>
                    <span class="disabled">‹</span>
                <?php endif; ?>

                <?php
                // Show limited page numbers with ellipsis
                $range = 2; // Pages to show before and after current
                $start = max(1, $currentPage - $range);
                $end = min($totalPages, $currentPage + $range);

                if ($start > 1): ?>
                    <a href="?page=1<?php echo $queryString; ?>">1</a>
                    <?php if ($start > 2): ?>
                        <span class="pagination-ellipsis">...</span>
                    <?php endif; ?>
                <?php endif; ?>

                <?php for ($i = $start; $i <= $end; $i++): ?>
                    <?php if ($i === $currentPage): ?>
                        <span class="current"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?page=<?php echo $i; ?><?php echo $queryString; ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($end < $totalPages): ?>
                    <?php if ($end < $totalPages - 1): ?>
                        <span class="pagination-ellipsis">...</span>
                    <?php endif; ?>
                    <a href="?page=<?php echo $totalPages; ?><?php echo $queryString; ?>"><?php echo $totalPages; ?></a>
                <?php endif; ?>

                <?php if ($currentPage < $totalPages): ?>
                    <a href="?page=<?php echo $currentPage + 1; ?><?php echo $queryString; ?>" title="Další stránka">›</a>
                    <a href="?page=<?php echo $totalPages; ?><?php echo $queryString; ?>" class="pagination-last" title="Poslední stránka">»</a>
                <?php else: ?>
                    <span class="disabled">›</span>
                    <span class="disabled">»</span>
                <?php endif; ?>

                <div class="pagination-goto">
                    <label for="pagination-input" class="sr-only">Přejít na stránku</label>
                    <input
                        type="number"
                        id="pagination-input"
                        class="pagination-input"
                        min="1"
                        max="<?php echo $totalPages; ?>"
                        value="<?php echo $currentPage; ?>"
                        data-base-url="?page="
                        data-query-string="<?php echo e($queryString); ?>"
                        data-max="<?php echo $totalPages; ?>"
                        title="Zadejte číslo stránky a stiskněte Enter"
                    >
                    <span class="pagination-total">/ <?php echo $totalPages; ?></span>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>


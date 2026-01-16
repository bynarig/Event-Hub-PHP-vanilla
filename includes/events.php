<?php
/**
 * Modul pro správu událostí
 *
 * Tento soubor obsahuje všechny funkce pro CRUD operace nad událostmi.
 * Data jsou ukládána v JSON souboru. Podporuje filtrování, stránkování
 * a řazení událostí.
 *
 * @file includes/events.php
 * @author Yaroslav Shabelnyk
 * @version 1.0.0
 * @package EventHub
 *
 * @section Funkce
 * - getAllEvents() - Získání všech událostí
 * - getEventById() - Získání události podle ID
 * - getFilteredEvents() - Filtrování a stránkování událostí
 * - getUpcomingEvents() - Nadcházející události
 * - getUserEvents() - Události konkrétního uživatele
 * - createEvent() - Vytvoření nové události
 * - updateEvent() - Aktualizace události
 * - deleteEvent() - Smazání události
 * - canEditEvent() - Kontrola oprávnění k editaci
 */
require_once __DIR__ . '/../config.php';

/**
 * Získání všech událostí
 * @return array Pole událostí
 */
function getAllEvents(): array
{
    return loadData(EVENTS_FILE);
}

/**
 * Získání události podle ID
 * @param int $id ID události
 * @return array|null Událost nebo null
 */
function getEventById(int $id): ?array
{
    $events = getAllEvents();
    foreach ($events as $event) {
        if ($event['id'] === $id) {
            return $event;
        }
    }
    return null;
}

/**
 * Získání událostí s filtrováním a stránkováním
 * @param int $page Číslo stránky
 * @param int|null $categoryId ID kategorie pro filtrování
 * @param string|null $dateFrom Datum od (YYYY-MM-DD)
 * @param string|null $dateTo Datum do (YYYY-MM-DD)
 * @param string|null $searchQuery Textový vyhledávací dotaz
 * @return array Pole s klíči 'events', 'total', 'pages'
 */
function getFilteredEvents(int $page = 1, ?int $categoryId = null, ?string $dateFrom = null, ?string $dateTo = null, ?string $searchQuery = null): array
{
    $events = getAllEvents();

    // Filtrování podle textového vyhledávání
    if ($searchQuery !== null && $searchQuery !== '') {
        $events = array_filter($events, function($event) use ($searchQuery) {
            $matchesTitle = mb_stripos($event['title'], $searchQuery) !== false;
            $matchesDescription = mb_stripos($event['description'], $searchQuery) !== false;
            $matchesLocation = mb_stripos($event['location'], $searchQuery) !== false;
            return $matchesTitle || $matchesDescription || $matchesLocation;
        });
    }

    // Filtrování podle kategorie
    if ($categoryId !== null) {
        $events = array_filter($events, function($event) use ($categoryId) {
            return $event['category_id'] === $categoryId;
        });
    }

    // Filtrování podle data
    if ($dateFrom !== null) {
        $events = array_filter($events, function($event) use ($dateFrom) {
            return $event['date'] >= $dateFrom;
        });
    }

    if ($dateTo !== null) {
        $events = array_filter($events, function($event) use ($dateTo) {
            return $event['date'] <= $dateTo;
        });
    }

    // Řazení podle data
    usort($events, function($a, $b) {
        return strcmp($a['date'] . ' ' . $a['time'], $b['date'] . ' ' . $b['time']);
    });

    $total = count($events);
    $totalPages = ceil($total / EVENTS_PER_PAGE);
    $page = max(1, min($page, max(1, $totalPages)));
    $offset = ($page - 1) * EVENTS_PER_PAGE;

    $paginatedEvents = array_slice($events, $offset, EVENTS_PER_PAGE);

    return [
        'events' => $paginatedEvents,
        'total' => $total,
        'pages' => $totalPages,
        'current_page' => $page
    ];
}

/**
 * Získání nadcházejících událostí
 * @param int $limit Maximální počet událostí
 * @return array Pole událostí
 */
function getUpcomingEvents(int $limit = 6): array
{
    $events = getAllEvents();
    $now = date('Y-m-d H:i');

    $upcoming = array_filter($events, function($event) use ($now) {
        return ($event['date'] . ' ' . $event['time']) >= $now;
    });

    usort($upcoming, function($a, $b) {
        return strcmp($a['date'] . ' ' . $a['time'], $b['date'] . ' ' . $b['time']);
    });

    return array_slice($upcoming, 0, $limit);
}

/**
 * Získání událostí uživatele
 * @param int $userId ID uživatele
 * @return array Pole událostí
 */
function getUserEvents(int $userId): array
{
    $events = getAllEvents();
    $userEvents = array_filter($events, function($event) use ($userId) {
        return $event['user_id'] === $userId;
    });

    usort($userEvents, function($a, $b) {
        return strcmp($b['created_at'], $a['created_at']);
    });

    return array_values($userEvents);
}

/**
 * Vytvoření nové události
 * @param array $data Data události
 * @return int|false ID nové události nebo false
 */
function createEvent(array $data): false|int
{
    $events = getAllEvents();

    $newEvent = [
        'id' => generateId($events),
        'title' => $data['title'],
        'description' => $data['description'],
        'date' => $data['date'],
        'time' => $data['time'],
        'location' => $data['location'],
        'address' => $data['address'] ?? '',
        'image' => $data['image'] ?? '',
        'category_id' => (int)$data['category_id'],
        'user_id' => (int)$data['user_id'],
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s')
    ];

    $events[] = $newEvent;

    if (saveData(EVENTS_FILE, $events)) {
        return $newEvent['id'];
    }

    return false;
}

/**
 * Aktualizace události
 * @param int $id ID události
 * @param array $data Nová data události
 * @return bool Úspěch operace
 */
function updateEvent(int $id, array $data): bool
{
    $events = getAllEvents();

    foreach ($events as &$event) {
        if ($event['id'] === $id) {
            $event['title'] = $data['title'];
            $event['description'] = $data['description'];
            $event['date'] = $data['date'];
            $event['time'] = $data['time'];
            $event['location'] = $data['location'];
            $event['address'] = $data['address'] ?? '';
            $event['image'] = $data['image'] ?? $event['image'] ?? '';
            $event['category_id'] = (int)$data['category_id'];
            $event['updated_at'] = date('Y-m-d H:i:s');

            return saveData(EVENTS_FILE, $events);
        }
    }

    return false;
}

/**
 * Smazání události
 * @param int $id ID události
 * @return bool Úspěch operace
 */
function deleteEvent(int $id): bool
{
    $events = getAllEvents();

    // Find the event to get image path before deleting
    $eventToDelete = null;
    foreach ($events as $event) {
        if ($event['id'] === $id) {
            $eventToDelete = $event;
            break;
        }
    }

    // Delete the image file if it exists
    if ($eventToDelete && !empty($eventToDelete['image'])) {
        $imagePath = UPLOAD_PATH . '/' . $eventToDelete['image'];
        if (file_exists($imagePath)) {
            unlink($imagePath);
        }
    }

    $filtered = array_filter($events, function($event) use ($id) {
        return $event['id'] !== $id;
    });

    return saveData(EVENTS_FILE, array_values($filtered));
}

/**
 * Kontrola, zda může uživatel upravovat událost
 * @param array $event Událost
 * @param array|null $user Uživatel
 * @return bool Může upravovat
 */
function canEditEvent(array $event, ?array $user): bool
{
    if (!$user) {
        return false;
    }

    if ($user['is_admin']) {
        return true;
    }

    return $event['user_id'] === $user['id'];
}


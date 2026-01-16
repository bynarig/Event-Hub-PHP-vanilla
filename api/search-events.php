<?php
/**
 * AJAX API pro vyhledávání událostí
 *
 * Endpoint pro AJAX vyhledávání událostí.
 * Vyhledává v názvu, popisu a místě konání.
 *
 * @file api/search-events.php
 * @author Yaroslav Shabelnyk
 * @version 1.0.0
 * @package EventHub
 *
 * @api
 * @method GET
 * @param string q Vyhledávací dotaz (min. 2 znaky)
 * @return array JSON pole s výsledky (max. 10 položek)
 *
 * @example
 * GET /api/search-events.php?q=koncert
 * Response: [{"id": 1, "title": "Rockový koncert", ...}]
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/events.php';
require_once __DIR__ . '/../includes/categories.php';

header('Content-Type: application/json');

$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (strlen($query) < 2) {
    echo json_encode([]);
    exit;
}

// Get all events
$allEvents = getAllEvents();
$results = [];

// Search in title, description, and location
$queryLower = mb_strtolower($query);

foreach ($allEvents as $event) {
    $matchesTitle = mb_stripos($event['title'], $query) !== false;
    $matchesDescription = mb_stripos($event['description'], $query) !== false;
    $matchesLocation = mb_stripos($event['location'], $query) !== false;

    if ($matchesTitle || $matchesDescription || $matchesLocation) {
        $results[] = [
            'id' => $event['id'],
            'title' => $event['title'],
            'date' => date('d.m.Y', strtotime($event['date'])),
            'time' => $event['time'],
            'location' => $event['location'],
            'category_id' => $event['category_id']
        ];
    }
}

// Limit results to 10
$results = array_slice($results, 0, 10);

echo json_encode($results, JSON_UNESCAPED_UNICODE);


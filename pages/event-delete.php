<?php
/**
 * Smazání události
 *
 * Zpracovává požadavky na smazání události.
 * Kontroluje:
 * - Přihlášení uživatele
 * - CSRF token
 * - Oprávnění (vlastník nebo admin)
 *
 * @file pages/event-delete.php
 * @author Yaroslav Shabelnyk
 * @version 1.0.0
 * @package EventHub
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/events.php';


if (!isLoggedIn()) {
    setFlashMessage('error', 'Nemáte oprávnění provést tuto akci');
    redirect(url('pages/login.php'));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(url('pages/events.php'));
}

// CSRF token validation
if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlashMessage('error', 'Neplatný bezpečnostní token. Zkuste to znovu.');
    redirect(url('pages/events.php'));
}

$eventId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$event = getEventById($eventId);

if (!$event) {
    setFlashMessage('error', 'Událost nebyla nalezena');
    redirect(url('pages/events.php'));
}

$currentUser = getCurrentUser();
if (!canEditEvent($event, $currentUser)) {
    setFlashMessage('error', 'Nemáte oprávnění smazat tuto událost');
    redirect(url('pages/events.php'));
}

if (deleteEvent($eventId)) {
    setFlashMessage('success', 'Událost byla úspěšně smazána');
} else {
    setFlashMessage('error', 'Nepodařilo se smazat událost');
}

redirect(url('pages/events.php'));


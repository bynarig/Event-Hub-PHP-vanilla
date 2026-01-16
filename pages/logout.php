<?php
/**
 * Odhlášení uživatele
 *
 * Ukončuje session a přesměrovává na úvodní stránku.
 *
 * @file pages/logout.php
 * @author Yaroslav Shabelnyk
 * @version 1.0.0
 * @package EventHub
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/users.php';


logoutUser();
setFlashMessage('success', 'Byli jste úspěšně odhlášeni');
redirect(url('index.php'));


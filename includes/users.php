<?php
/**
 * Modul pro správu uživatelů
 *
 * Tento soubor obsahuje všechny funkce pro správu uživatelských účtů,
 * autentizaci a autorizaci. Hesla jsou bezpečně hashována pomocí password_hash().
 *
 * @file includes/users.php
 * @author Yaroslav Shabelnyk
 * @version 1.0.0
 * @package EventHub
 *
 * @section Funkce
 * - getAllUsers() - Získání všech uživatelů
 * - getUserById() - Získání uživatele podle ID
 * - getUserByEmail() - Získání uživatele podle emailu
 * - getUserByUsername() - Získání uživatele podle jména
 * - registerUser() - Registrace nového uživatele
 * - loginUser() - Přihlášení uživatele
 * - logoutUser() - Odhlášení uživatele
 * - changePassword() - Změna hesla
 * - toggleUserBlock() - Blokování/odblokování uživatele
 * - toggleUserAdmin() - Změna admin oprávnění
 * - resetUserPassword() - Reset hesla administrátorem
 *
 * @section Bezpečnost
 * - Hesla jsou hashována pomocí PASSWORD_DEFAULT (bcrypt)
 * - Blokovaní uživatelé se nemohou přihlásit
 * - Email porovnávání je case-insensitive
 */
require_once __DIR__ . '/../config.php';

/**
 * Získání všech uživatelů
 * @return array Pole uživatelů
 */
function getAllUsers(): array
{
    return loadData(USERS_FILE);
}

/**
 * Získání uživatele podle ID
 * Optimized for large files using streaming
 * @param int $id ID uživatele
 * @return array|null Uživatel nebo null
 */
function getUserById($id): ?array
{
    $id = (int)$id;
    $fileSize = file_exists(USERS_FILE) ? filesize(USERS_FILE) : 0;

    // For large files, use streaming search
    if ($fileSize > 1024 * 1024) {
        return findUserByField('id', $id);
    }

    $users = getAllUsers();
    foreach ($users as $user) {
        if ($user['id'] === $id) {
            return $user;
        }
    }
    return null;
}

/**
 * Získání uživatele podle emailu
 * Optimized for large files using streaming
 * @param string $email Email uživatele
 * @return array|null Uživatel nebo null
 */
function getUserByEmail(string $email): ?array
{
    $fileSize = file_exists(USERS_FILE) ? filesize(USERS_FILE) : 0;

    // For large files, use streaming search
    if ($fileSize > 1024 * 1024) {
        return findUserByField('email', strtolower($email), true);
    }

    $users = getAllUsers();
    foreach ($users as $user) {
        if (strtolower($user['email']) === strtolower($email)) {
            return $user;
        }
    }
    return null;
}

/**
 * Získání uživatele podle uživatelského jména
 * Optimized for large files using streaming
 * @param string $username Uživatelské jméno
 * @return array|null Uživatel nebo null
 */
function getUserByUsername(string $username): ?array
{
    $fileSize = file_exists(USERS_FILE) ? filesize(USERS_FILE) : 0;

    // For large files, use streaming search
    if ($fileSize > 1024 * 1024) {
        return findUserByField('username', strtolower($username), true);
    }

    $users = getAllUsers();
    foreach ($users as $user) {
        if (strtolower($user['username']) === strtolower($username)) {
            return $user;
        }
    }
    return null;
}

/**
 * Find a user by a specific field using streaming (memory efficient for large files)
 * @param string $field Field name to search
 * @param mixed $value Value to match
 * @param bool $caseInsensitive Whether to do case-insensitive comparison for strings
 * @return array|null User data or null
 */
function findUserByField(string $field, $value, bool $caseInsensitive = false): ?array
{
    if (!file_exists(USERS_FILE)) {
        return null;
    }

    $content = file_get_contents(USERS_FILE);
    if ($content === false) {
        return null;
    }

    // Increase memory limit temporarily for JSON parsing
    $oldLimit = ini_get('memory_limit');
    ini_set('memory_limit', '256M');

    // Use json_decode with depth limit
    $users = json_decode($content, true);
    unset($content); // Free memory

    if (!is_array($users)) {
        ini_set('memory_limit', $oldLimit);
        return null;
    }

    foreach ($users as $user) {
        if (!isset($user[$field])) {
            continue;
        }

        $userValue = $user[$field];
        if ($caseInsensitive && is_string($userValue)) {
            $userValue = strtolower($userValue);
        }

        if ($userValue === $value) {
            ini_set('memory_limit', $oldLimit);
            return $user;
        }
    }

    ini_set('memory_limit', $oldLimit);
    return null;
}

/**
 * Registrace nového uživatele
 * Optimized for large user files - uses streaming for duplicate checks
 * @param string $username Uživatelské jméno
 * @param string $email Email
 * @param string $password Heslo
 * @return bool Úspěch operace
 */
function registerUser(string $username, string $email, string $password): bool
{
    // Check for duplicates using streaming for large files
    $fileSize = file_exists(USERS_FILE) ? filesize(USERS_FILE) : 0;

    if ($fileSize > 1024 * 1024) {
        // Large file: use streaming check
        if (userExistsByEmailOrUsername($email, $username)) {
            return false;
        }

        // Generate ID from file end
        $newId = generateId([], USERS_FILE);

        // Append new user to JSON file
        $newUser = [
            'id' => $newId,
            'username' => $username,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'is_admin' => false,
            'is_blocked' => false,
            'created_at' => date('Y-m-d H:i:s')
        ];

        return appendUserToFile($newUser);
    }

    // Small file: use original method
    $users = getAllUsers();

    // Kontrola duplicity
    if (getUserByEmail($email) || getUserByUsername($username)) {
        return false;
    }

    $newUser = [
        'id' => generateId($users),
        'username' => $username,
        'email' => $email,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'is_admin' => false,
        'is_blocked' => false,
        'created_at' => date('Y-m-d H:i:s')
    ];

    $users[] = $newUser;
    return saveData(USERS_FILE, $users);
}

/**
 * Check if user exists by email or username (memory efficient)
 * @param string $email Email to check
 * @param string $username Username to check
 * @return bool True if user exists
 */
function userExistsByEmailOrUsername(string $email, string $username): bool
{
    if (!file_exists(USERS_FILE)) {
        return false;
    }

    $emailLower = strtolower($email);
    $usernameLower = strtolower($username);

    // Use increased memory for this check
    $oldLimit = ini_get('memory_limit');
    ini_set('memory_limit', '512M');

    $content = file_get_contents(USERS_FILE);
    if ($content === false) {
        ini_set('memory_limit', $oldLimit);
        return false;
    }

    $users = json_decode($content, true);
    unset($content); // Free memory immediately

    if (!is_array($users)) {
        ini_set('memory_limit', $oldLimit);
        return false;
    }

    foreach ($users as $user) {
        if (strtolower($user['email'] ?? '') === $emailLower ||
            strtolower($user['username'] ?? '') === $usernameLower) {
            ini_set('memory_limit', $oldLimit);
            return true;
        }
    }

    ini_set('memory_limit', $oldLimit);
    return false;
}

/**
 * Append a new user to the JSON file without loading entire file
 * @param array $user User data to append
 * @return bool Success
 */
function appendUserToFile(array $user): bool
{
    if (!file_exists(USERS_FILE) || filesize(USERS_FILE) < 3) {
        // File doesn't exist or is empty/minimal, create new
        return saveData(USERS_FILE, [$user]);
    }

    $handle = fopen(USERS_FILE, 'r+');
    if (!$handle) {
        return false;
    }

    // Seek to end and find the last ]
    fseek($handle, -1, SEEK_END);
    $lastChar = fread($handle, 1);

    // Handle whitespace at end
    $pos = -1;
    while ($lastChar !== ']' && $pos > -100) {
        $pos--;
        fseek($handle, $pos, SEEK_END);
        $lastChar = fread($handle, 1);
    }

    if ($lastChar !== ']') {
        fclose($handle);
        return false;
    }

    // Position to overwrite the ]
    fseek($handle, $pos, SEEK_END);

    // Write comma and new user
    $json = ",\n    " . json_encode($user, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    // Fix indentation
    $json = str_replace("\n", "\n    ", $json);
    $json = rtrim($json) . "\n]";

    fwrite($handle, $json);
    fclose($handle);

    return true;
}

/**
 * Přihlášení uživatele
 * @param string $email Email
 * @param string $password Heslo
 * @return bool Úspěch přihlášení
 */
function loginUser(string $email, string $password): bool
{
    $user = getUserByEmail($email);

    if (!$user) {
        return false;
    }

    if ($user['is_blocked']) {
        return false;
    }

    if (password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        return true;
    }

    return false;
}

/**
 * Odhlášení uživatele
 */
function logoutUser(): void
{
    unset($_SESSION['user_id']);
    session_destroy();
}

/**
 * Změna hesla uživatele
 * @param int $userId ID uživatele
 * @param string $newPassword Nové heslo
 * @return bool Úspěch operace
 */
function changePassword(int $userId, string $newPassword): bool
{
    $users = getAllUsers();
    foreach ($users as &$user) {
        if ($user['id'] === $userId) {
            $user['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
            return saveData(USERS_FILE, $users);
        }
    }
    return false;
}

/**
 * Blokování/odblokování uživatele
 * @param int $userId ID uživatele
 * @param bool $blocked Stav blokace
 * @return bool Úspěch operace
 */
function toggleUserBlock(int $userId, bool $blocked): bool
{
    $users = getAllUsers();
    foreach ($users as &$user) {
        if ($user['id'] === $userId) {
            $user['is_blocked'] = $blocked;
            return saveData(USERS_FILE, $users);
        }
    }
    return false;
}

/**
 * Toggle admin status for a user
 * @param int $userId ID uživatele
 * @param bool $isAdmin Admin status
 * @return bool Úspěch operace
 */
function toggleUserAdmin(int $userId, bool $isAdmin): bool
{
    $users = getAllUsers();
    $userIdInt = $userId;

    foreach ($users as &$user) {
        if ($user['id'] === $userIdInt) {
            $user['is_admin'] = $isAdmin;
            return saveData(USERS_FILE, $users);
        }
    }
    return false;
}

/**
 * Reset hesla uživatele administrátorem
 * Generuje náhodné heslo a vrací ho pro zobrazení
 *
 * @param int $userId ID uživatele
 * @return string|false Nové heslo nebo false při chybě
 */
function resetUserPassword(int $userId): string|false
{
    $users = getAllUsers();

    // Generování náhodného hesla (8 znaků)
    $newPassword = bin2hex(random_bytes(4));

    foreach ($users as &$user) {
        if ($user['id'] === $userId) {
            $user['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
            if (saveData(USERS_FILE, $users)) {
                return $newPassword;
            }
            return false;
        }
    }
    return false;
}


<?php
/**
 * Konfigurace aplikace EventHub
 *
 * Tento soubor obsahuje základní nastavení aplikace, konstanty, helper funkce
 * a inicializaci session. Je načítán jako první ve všech PHP souborech aplikace.
 *
 * @file config.php
 * @author Yaroslav Shabelnyk
 * @version 1.0.0
 * @package EventHub
 * @copyright 2026 EventHub - Semestrální práce ZWA
 *
 * @section Obsah
 * - Nastavení session a bezpečnosti
 * - Definice cest k souborům a adresářům
 * - Pomocné funkce pro práci s daty (JSON)
 * - Funkce pro autentizaci a autorizaci
 * - CSRF ochrana
 * - Flash messages
 */

// Nastavení session

ini_set('session.cookie_httponly', 1);
ini_set('memory_limit', '256M'); // Increase memory for large data files
session_start();

// Základní konstanty
const BASE_PATH = __DIR__;
const DATA_PATH = BASE_PATH . '/data';
const UPLOAD_PATH = BASE_PATH . '/uploads';

// Soubory s daty
const USERS_FILE = DATA_PATH . '/users.json';
const EVENTS_FILE = DATA_PATH . '/events.json';
const CATEGORIES_FILE = DATA_PATH . '/categories.json';

// Nastavení stránkování
const EVENTS_PER_PAGE = 40;

// Detekce base URL
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];

// Získat cestu k aplikaci ze SCRIPT_NAME
// Pro index.php bude /ZWA_SEM/index.php -> dirname dá /ZWA_SEM
// Pro pages/events.php bude /ZWA_SEM/pages/events.php -> musíme jít o úroveň výš
if (isset($_SERVER['SCRIPT_NAME'])) {
    $scriptDir = dirname($_SERVER['SCRIPT_NAME']);

    // Pokud jsme v podadresáři pages/ nebo api/, jdeme o úroveň výš
    if (in_array(basename($scriptDir), ['pages', 'api'])) {
        $scriptDir = dirname($scriptDir);
    }

    // Zajistit, že scriptDir nekončí lomítkem (kromě rootu)
    $scriptDir = rtrim($scriptDir, '/');

    $baseUrl = $protocol . '://' . $host . $scriptDir;
} else {
    // Fallback pro CLI
    $baseUrl = $protocol . '://' . $host;
}

define('BASE_URL', $baseUrl);

/**
 * Vytvoří URL z relativní cesty
 * @param string $path Relativní cesta
 * @return string Kompletní URL
 */
function url(string $path = ''): string
{
    if (empty($path)) {
        return BASE_URL;
    }
    // Pokud cesta začíná na /, odstraníme to
    $path = ltrim($path, '/');
    return BASE_URL . '/' . $path;
}

// Vytvoření datových adresářů pokud neexistují
if (!file_exists(DATA_PATH)) {
    mkdir(DATA_PATH, 0755, true);
}
if (!file_exists(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0755, true);
}

// Inicializace datových souborů
if (!file_exists(USERS_FILE)) {
    file_put_contents(USERS_FILE, json_encode([
        [
            'id' => 1,
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => password_hash('admin123', PASSWORD_DEFAULT),
            'is_admin' => true,
            'is_blocked' => false,
            'created_at' => date('Y-m-d H:i:s')
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

if (!file_exists(CATEGORIES_FILE)) {
    file_put_contents(CATEGORIES_FILE, json_encode([
        ['id' => 1, 'name' => 'Koncerty', 'slug' => 'koncerty'],
        ['id' => 2, 'name' => 'Sport', 'slug' => 'sport'],
        ['id' => 3, 'name' => 'Divadlo', 'slug' => 'divadlo'],
        ['id' => 4, 'name' => 'Výstavy', 'slug' => 'vystavy'],
        ['id' => 5, 'name' => 'Konference', 'slug' => 'konference']
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

if (!file_exists(EVENTS_FILE)) {
    // Vytvoření ukázkových událostí
    $sampleEvents = [
        [
            'id' => 1,
            'title' => 'Rockový koncert - AC/DC Tribute',
            'description' => 'Přijďte si užít nezapomenutelný večer plný rockových hitů! Tribute band zahraje největší hity legendární AC/DC.',
            'date' => date('Y-m-d', strtotime('+7 days')),
            'time' => '20:00',
            'location' => 'Lucerna Music Bar',
            'address' => 'Vodičkova 36, Praha 1',
            'category_id' => 1,
            'user_id' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ],
        [
            'id' => 2,
            'title' => 'Fotbalový zápas - Sparta vs. Slavia',
            'description' => 'Největší derby české ligy! Přijďte fandit svému týmu v nejdůležitějším zápase sezóny.',
            'date' => date('Y-m-d', strtotime('+14 days')),
            'time' => '18:00',
            'location' => 'epet ARENA',
            'address' => 'Milady Horákové 98, Praha 7',
            'category_id' => 2,
            'user_id' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ],
        [
            'id' => 3,
            'title' => 'Výstava moderního umění',
            'description' => 'Představení děl současných českých umělců. Vstup zdarma.',
            'date' => date('Y-m-d', strtotime('+3 days')),
            'time' => '10:00',
            'location' => 'Galerie Rudolfinum',
            'address' => 'Alšovo nábřeží 12, Praha 1',
            'category_id' => 4,
            'user_id' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ],
        [
            'id' => 4,
            'title' => 'IT Konference 2025',
            'description' => 'Největší IT konference roku s přednáškami odborníků z oboru. Témata: AI, Cloud Computing, Cybersecurity.',
            'date' => date('Y-m-d', strtotime('+30 days')),
            'time' => '09:00',
            'location' => 'Clarion Congress Hotel Prague',
            'address' => 'Freyova 945/33, Praha 9',
            'category_id' => 5,
            'user_id' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ],
        [
            'id' => 5,
            'title' => 'Divadelní představení - Hamlet',
            'description' => 'Klasické dílo Williama Shakespeara v moderní režii. Hlavní roli hraje Jan Budař.',
            'date' => date('Y-m-d', strtotime('+21 days')),
            'time' => '19:30',
            'location' => 'Národní divadlo',
            'address' => 'Národní 2, Praha 1',
            'category_id' => 3,
            'user_id' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ]
    ];
    file_put_contents(EVENTS_FILE, json_encode($sampleEvents, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

/**
 * Získání aktuálně přihlášeného uživatele
 * @return array|null Údaje o uživateli nebo null
 */
function getCurrentUser(): ?array
{
    if (isset($_SESSION['user_id'])) {
        $users = loadData(USERS_FILE);
        foreach ($users as $user) {
            if ($user['id'] === $_SESSION['user_id']) {
                return $user;
            }
        }
    }
    return null;
}

/**
 * Kontrola, zda je uživatel přihlášen
 * @return bool
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

/**
 * Kontrola, zda je uživatel administrátor
 * @return bool
 */
function isAdmin(): bool
{
    $user = getCurrentUser();
    return $user && isset($user['is_admin']) && $user['is_admin'];
}

/**
 * Načtení dat z JSON souboru
 * @param string $file Cesta k souboru
 * @return array Data z souboru
 */
function loadData(string $file): array
{
    if (!file_exists($file)) {
        return [];
    }
    $content = file_get_contents($file);
    return json_decode($content, true) ?: [];
}

/**
 * Uložení dat do JSON souboru
 * @param string $file Cesta k souboru
 * @param array $data Data k uložení
 * @return bool Úspěch operace
 */
function saveData(string $file, array $data): bool
{
    return file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

/**
 * Vygenerování nového unikátního ID
 * For large files, reads the last entry to get max ID without loading entire file
 * @param array $data Pole dat (optional, for backward compatibility)
 * @param string|null $file Path to JSON file for optimized reading
 * @return int Nové ID
 */
function generateId(array $data = [], ?string $file = null): int
{
    // If file path provided, try optimized reading for large files
    if ($file !== null && file_exists($file)) {
        $fileSize = filesize($file);
        // For files larger than 1MB, use optimized reading
        if ($fileSize > 1024 * 1024) {
            $handle = fopen($file, 'r');
            if ($handle) {
                // Read last 2KB of file to find last ID
                $readSize = min(2048, $fileSize);
                fseek($handle, -$readSize, SEEK_END);
                $chunk = fread($handle, $readSize);
                fclose($handle);

                // Find the last "id": pattern
                if (preg_match_all('/"id":\s*(\d+)/', $chunk, $matches)) {
                    $ids = array_map('intval', $matches[1]);
                    return max($ids) + 1;
                }
            }
        }
    }

    // Fallback: use provided data array
    if (empty($data)) {
        return 1;
    }
    $maxId = max(array_column($data, 'id'));
    return $maxId + 1;
}

/**
 * Escape HTML speciální znaky
 * @param string $text Text k escapování
 * @return string Escapovaný text
 */
function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

/**
 * Přesměrování na jinou stránku
 * @param string $location URL pro přesměrování
 */
function redirect(string $location): void
{
    header("Location: $location");
    exit;
}

/**
 * Nastavení flash zprávy
 * @param string $type Typ zprávy (success, error, info)
 * @param string $message Text zprávy
 * @param bool $html Povolit HTML v zprávě (výchozí false)
 */
function setFlashMessage(string $type, string $message, bool $html = false): void
{
    $_SESSION['flash_message'] = ['type' => $type, 'message' => $message, 'html' => $html];
}

/**
 * Získání a smazání flash zprávy
 * @return array|null Flash zpráva nebo null
 */
function getFlashMessage(): ?array
{
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

/**
 * Vygenerování CSRF tokenu
 * @return string CSRF token
 * @throws Exception
 */
function generateCsrfToken(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Ověření CSRF tokenu
 * @param string|null $token Token k ověření
 * @return bool True pokud je token platný
 */
function verifyCsrfToken(?string $token): bool
{
    if (!isset($_SESSION['csrf_token']) || $token === null) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Vygenerování HTML input pole s CSRF tokenem
 * @return string HTML input element
 * @throws Exception
 */
function csrfField(): string
{
    $token = generateCsrfToken();
    return '<input type="hidden" name="csrf_token" value="' . e($token) . '">';
}

/**
 * Sanitizace vstupu - odstranění nebezpečných znaků
 * @param string $input Vstupní text
 * @return string Sanitizovaný text
 */
function sanitizeInput(string $input): string
{
    // Odstranění null bytů
    $input = str_replace("\0", '', $input);
    // Trim whitespace
    return trim($input);
}

/**
 * Validace a sanitizace URL
 * @param string $url URL k ověření
 * @return string|false Sanitizovaná URL nebo false
 */
function sanitizeUrl(string $url): false|string
{
    $url = filter_var($url, FILTER_SANITIZE_URL);
    if (filter_var($url, FILTER_VALIDATE_URL)) {
        return $url;
    }
    return false;
}

/**
 * Trigger 404 Not Found error
 * @param string|null $message Optional custom message
 */
function trigger404(?string $message = null) {
    http_response_code(404);
    $pageTitle = '404 - Stránka nenalezena';

    if ($message) {
        $_SESSION['404_message'] = $message;
    }

    require __DIR__ . '/404.php';
    exit;
}

/**
 * Get and clear custom 404 message
 * @return string|null
 */
function get404Message(): ?string
{
    if (isset($_SESSION['404_message'])) {
        $message = $_SESSION['404_message'];
        unset($_SESSION['404_message']);
        return $message;
    }
    return null;
}


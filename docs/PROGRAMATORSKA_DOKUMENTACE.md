# EventHub - Programátorská dokumentace

## 📋 Obsah

1. [Přehled projektu](#přehled-projektu)
2. [Architektura aplikace](#architektura-aplikace)
3. [Struktura souborů](#struktura-souborů)
4. [Datové struktury](#datové-struktury)
5. [Hlavní moduly](#hlavní-moduly)
6. [Bezpečnost](#bezpečnost)
7. [Frontend](#frontend)
8. [API](#api)
9. [Instalace a konfigurace](#instalace-a-konfigurace)

---

## Přehled projektu

### Technologie
- **Backend:** PHP 8.x (bez frameworků)
- **Frontend:** HTML5, CSS3, JavaScript (vanilla)
- **Úložiště dat:** JSON soubory
- **Styl:** Responzivní dark mode design

### Hlavní funkce
- Registrace a autentizace uživatelů
- CRUD operace nad událostmi
- Správa kategorií
- Filtrování a stránkování
- AJAX vyhledávání
- Uživatelské role (user, admin)

---

## Architektura aplikace

### Návrh
Aplikace používá jednoduchý MVC-like vzor bez frameworku:
- **Model:** Funkce v `includes/` pro práci s daty
- **View:** PHP šablony s HTML
- **Controller:** Logika v jednotlivých PHP stránkách

### Request Flow
```
Uživatel → PHP stránka → config.php → includes/ → JSON data → Response
```

### Diagram komponent
```
┌─────────────────────────────────────────────────────────────┐
│                        Browser                               │
├─────────────────────────────────────────────────────────────┤
│                     PHP Application                          │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────────────┐  │
│  │   Pages     │  │  Includes   │  │     Config          │  │
│  │  (Views)    │→ │  (Models)   │→ │  (Helper functions) │  │
│  └─────────────┘  └─────────────┘  └─────────────────────┘  │
├─────────────────────────────────────────────────────────────┤
│                     JSON Storage                             │
│  ┌────────────┐  ┌─────────────┐  ┌─────────────────────┐   │
│  │ users.json │  │ events.json │  │  categories.json    │   │
│  └────────────┘  └─────────────┘  └─────────────────────┘   │
└─────────────────────────────────────────────────────────────┘
```

---

## Struktura souborů

```
ZWA_SEM/
├── index.php                 # Úvodní stránka
├── config.php               # Konfigurace a helper funkce
├── 404.php                  # Stránka 404
├── error-handler.php        # Obsluha chyb
│
├── api/
│   └── search-events.php    # AJAX endpoint pro vyhledávání
│
├── css/
│   └── style.css            # Hlavní styly (dark mode)
│
├── data/
│   ├── users.json           # Uživatelská data
│   ├── events.json          # Události
│   └── categories.json      # Kategorie
│
├── docs/
│   ├── UZIVATELSKA_PRIRUCKA.md
│   └── PROGRAMATORSKA_DOKUMENTACE.md
│
├── includes/
│   ├── categories.php       # Funkce pro kategorie
│   ├── events.php           # Funkce pro události
│   ├── users.php            # Funkce pro uživatele
│   ├── head.php             # HTML hlavička
│   ├── header.php           # Navigace
│   └── footer.php           # Patička
│
├── js/
│   └── main.js              # JavaScript funkce
│
├── pages/
│   ├── admin-categories.php # Správa kategorií
│   ├── admin-users.php      # Správa uživatelů
│   ├── event-delete.php     # Smazání události
│   ├── event-detail.php     # Detail události
│   ├── event-form.php       # Formulář události
│   ├── events.php           # Katalog událostí
│   ├── login.php            # Přihlášení
│   ├── logout.php           # Odhlášení
│   ├── profile.php          # Profil uživatele
│   └── register.php         # Registrace
│
└── uploads/                 # Nahrané obrázky
```

---

## Datové struktury

### Uživatel (users.json)
```json
{
    "id": 1,
    "username": "admin",
    "email": "admin@example.com",
    "password": "$2y$12$...",  // bcrypt hash
    "is_admin": true,
    "is_blocked": false,
    "created_at": "2026-01-03 12:27:19"
}
```

### Událost (events.json)
```json
{
    "id": 1,
    "title": "Název události",
    "description": "Popis události",
    "date": "2026-01-15",
    "time": "20:00",
    "location": "Místo konání",
    "address": "Ulice 123, Praha",
    "image": "event_123abc.jpg",
    "category_id": 1,
    "user_id": 1,
    "created_at": "2026-01-03 12:27:19",
    "updated_at": "2026-01-03 12:27:19"
}
```

### Kategorie (categories.json)
```json
{
    "id": 1,
    "name": "Koncerty",
    "slug": "koncerty"
}
```

---

## Hlavní moduly

### config.php - Konfigurace

#### Konstanty
```php
const BASE_PATH = __DIR__;           // Kořenový adresář
const DATA_PATH = BASE_PATH . '/data';
const UPLOAD_PATH = BASE_PATH . '/uploads';
const USERS_FILE = DATA_PATH . '/users.json';
const EVENTS_FILE = DATA_PATH . '/events.json';
const CATEGORIES_FILE = DATA_PATH . '/categories.json';
const EVENTS_PER_PAGE = 40;          // Stránkování
```

#### Klíčové funkce

| Funkce | Popis | Návratový typ |
|--------|-------|---------------|
| `url($path)` | Vytvoří absolutní URL | `string` |
| `getCurrentUser()` | Vrátí přihlášeného uživatele | `?array` |
| `isLoggedIn()` | Zkontroluje přihlášení | `bool` |
| `isAdmin()` | Zkontroluje admin práva | `bool` |
| `loadData($file)` | Načte JSON soubor | `array` |
| `saveData($file, $data)` | Uloží do JSON | `bool` |
| `generateId($data)` | Vygeneruje nové ID | `int` |
| `e($text)` | Escapuje HTML (XSS) | `string` |
| `redirect($location)` | Přesměrování | `void` |
| `generateCsrfToken()` | Generuje CSRF token | `string` |
| `verifyCsrfToken($token)` | Ověří CSRF token | `bool` |
| `csrfField()` | HTML input s tokenem | `string` |

### includes/events.php - Události

#### Algoritmus filtrování a stránkování
```php
function getFilteredEvents(
    int $page = 1, 
    ?int $categoryId = null, 
    ?string $dateFrom = null, 
    ?string $dateTo = null
): array {
    // 1. Načtení všech událostí
    $events = getAllEvents();
    
    // 2. Aplikace filtrů (array_filter)
    if ($categoryId !== null) {
        $events = array_filter($events, fn($e) => $e['category_id'] === $categoryId);
    }
    // ... další filtry
    
    // 3. Řazení podle data (usort)
    usort($events, fn($a, $b) => strcmp($a['date'], $b['date']));
    
    // 4. Výpočet stránkování
    $total = count($events);
    $totalPages = ceil($total / EVENTS_PER_PAGE);
    $offset = ($page - 1) * EVENTS_PER_PAGE;
    
    // 5. Výběr stránky (array_slice)
    return [
        'events' => array_slice($events, $offset, EVENTS_PER_PAGE),
        'total' => $total,
        'pages' => $totalPages,
        'current_page' => $page
    ];
}
```

### includes/users.php - Uživatelé

#### Autentizace
```php
function loginUser(string $email, string $password): bool {
    $user = getUserByEmail($email);
    
    // Kontrola existence a blokace
    if (!$user || $user['is_blocked']) {
        return false;
    }
    
    // Ověření hesla
    if (password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        return true;
    }
    
    return false;
}
```

#### Registrace
```php
function registerUser(string $username, string $email, string $password): bool {
    // Kontrola duplicity
    if (getUserByEmail($email) || getUserByUsername($username)) {
        return false;
    }
    
    $newUser = [
        'id' => generateId($users),
        'password' => password_hash($password, PASSWORD_DEFAULT),
        // ... další pole
    ];
    
    return saveData(USERS_FILE, $users);
}
```

---

## Bezpečnost

### XSS ochrana
Všechny uživatelské vstupy jsou escapovány při výstupu:
```php
function e(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

// Použití v šablonách
<p><?php echo e($event['title']); ?></p>
```

### CSRF ochrana
Každý formulář obsahuje CSRF token:
```php
// Generování tokenu
function generateCsrfToken(): string {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Formulář
<form method="POST">
    <?php echo csrfField(); ?>
    <!-- pole formuláře -->
</form>

// Ověření při zpracování
if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlashMessage('error', 'Neplatný bezpečnostní token');
    redirect($returnUrl);
}
```

### Hashování hesel
```php
// Při registraci
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Při přihlášení
if (password_verify($inputPassword, $storedHash)) {
    // Přihlášení úspěšné
}
```

### Validace vstupů
```php
// Server-side validace
$errors = [];

if (empty($title) || mb_strlen($title) > 100) {
    $errors['title'] = 'Název musí být 1-100 znaků';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Neplatný email';
}

// Sanitizace
$input = sanitizeInput($input); // trim, odstranění null bytů
```

### Session bezpečnost
```php
ini_set('session.cookie_httponly', 1); // Ochrana proti XSS
session_start();
```

---

## Frontend

### CSS architektura
- Jeden hlavní soubor `style.css`
- CSS proměnné pro theming (dark mode)
- Responzivní breakpointy
- Print styles

#### CSS proměnné
```css
:root {
    --primary-color: #4a90e2;
    --bg-primary: #1a1a2e;
    --bg-secondary: #16213e;
    --text-color: #e4e4e4;
    --border-color: #2a2a4a;
    /* ... */
}
```

### JavaScript struktura
```javascript
document.addEventListener('DOMContentLoaded', function() {
    initFormValidation();        // Validace formulářů
    initPasswordMatchValidation(); // Kontrola shody hesel
    initImagePreview();          // Náhled obrázku
    initEventSearch();           // AJAX vyhledávání
    initPaginationInput();       // Vstup čísla stránky
});
```

### AJAX vyhledávání
```javascript
function initEventSearch() {
    const searchInput = document.getElementById('event-search');
    
    searchInput.addEventListener('input', debounce(async (e) => {
        const query = e.target.value.trim();
        if (query.length < 2) return;
        
        const response = await fetch(`api/search-events.php?q=${encodeURIComponent(query)}`);
        const results = await response.json();
        displayResults(results);
    }, 300));
}
```

---

## API

### GET /api/search-events.php
Vyhledávání událostí pomocí AJAX.

**Parametry:**
- `q` (string) - Vyhledávací dotaz (min. 2 znaky)

**Response:**
```json
{
    "success": true,
    "results": [
        {
            "id": 1,
            "title": "Koncert",
            "location": "Praha",
            "date": "2026-01-15",
            "time": "20:00",
            "url": "/pages/event-detail.php?id=1"
        }
    ]
}
```

---

## Instalace a konfigurace

### Požadavky
- PHP 8.0+
- Webový server (Apache, Nginx)
- Oprávnění pro zápis do `data/` a `uploads/`

### Instalace
1. Zkopírujte soubory na server
2. Nastavte document root na kořen projektu
3. Ujistěte se, že `data/` a `uploads/` jsou zapisovatelné
4. Otevřete aplikaci v prohlížeči

### Inicializace
Při prvním spuštění se automaticky vytvoří:
- Datové soubory (`users.json`, `events.json`, `categories.json`)
- Výchozí admin účet (`admin@example.com` / `admin123`)
- Ukázkové kategorie a události

### Konfigurace
Upravte konstanty v `config.php`:
```php
const EVENTS_PER_PAGE = 40;  // Počet událostí na stránku
```

---

## Generování PHPDoc dokumentace

Pro vygenerování automatické dokumentace použijte PHPDocumentor:

```bash
# Instalace
composer require --dev phpdocumentor/phpdocumentor

# Generování
./vendor/bin/phpdoc -d . -t docs/api --ignore=data/,uploads/,docs/
```

Nebo pomocí Doxygen:
```bash
# Vytvoření konfigurace
doxygen -g

# Úprava Doxyfile
# INPUT = .
# EXCLUDE = data uploads docs

# Generování
doxygen Doxyfile
```

---

## Testování

### Manuální testování
1. **Registrace:** Otestujte validaci, duplicity, chybové stavy
2. **Přihlášení:** Správné/nesprávné údaje, blokovaný uživatel
3. **CRUD události:** Vytvoření, editace, smazání
4. **Oprávnění:** Uživatel vs admin
5. **XSS:** Vložte `<script>alert('xss')</script>` do formulářů
6. **CSRF:** Zkuste odeslat formulář bez tokenu

### Checklist bezpečnosti
- [ ] XSS: Všechny výstupy jsou escapovány
- [ ] CSRF: Všechny POST formuláře mají token
- [ ] Hesla: Hashována pomocí bcrypt
- [ ] Validace: Server-side i client-side
- [ ] Autorizace: Kontrola oprávnění před akcí

---

*EventHub © 2026 - Semestrální práce ZWA*


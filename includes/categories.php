<?php
/**
 * Modul pro správu kategorií událostí
 *
 * Tento soubor obsahuje všechny funkce pro CRUD operace nad kategoriemi.
 * Kategorie slouží k třídění událostí a usnadnění filtrování.
 *
 * @file includes/categories.php
 * @author Yaroslav Shabelnyk
 * @version 1.0.0
 * @package EventHub
 *
 * @section Funkce
 * - getAllCategories() - Získání všech kategorií
 * - getCategoryById() - Získání kategorie podle ID
 * - createCategory() - Vytvoření nové kategorie
 * - updateCategory() - Aktualizace kategorie
 * - deleteCategory() - Smazání kategorie
 */
require_once __DIR__ . '/../config.php';

/**
 * Získání všech kategorií
 * @return array Pole kategorií
 */
function getAllCategories(): array
{
    return loadData(CATEGORIES_FILE);
}

/**
 * Získání kategorie podle ID
 * @param int $id ID kategorie
 * @return array|null Kategorie nebo null
 */
function getCategoryById(int $id): ?array
{
    $categories = getAllCategories();
    foreach ($categories as $category) {
        if ($category['id'] === $id) {
            return $category;
        }
    }
    return null;
}

/**
 * Vytvoření nové kategorie
 * @param string $name Název kategorie
 * @param string $slug URL slug
 * @return bool Úspěch operace
 */
function createCategory(string $name, string $slug): bool
{
    $categories = getAllCategories();
    $newCategory = [
        'id' => generateId($categories),
        'name' => $name,
        'slug' => $slug
    ];
    $categories[] = $newCategory;
    return saveData(CATEGORIES_FILE, $categories);
}

/**
 * Aktualizace kategorie
 * @param int $id ID kategorie
 * @param string $name Název kategorie
 * @param string $slug URL slug
 * @return bool Úspěch operace
 */
function updateCategory(int $id, string $name, string $slug): bool
{
    $categories = getAllCategories();
    foreach ($categories as &$category) {
        if ($category['id'] === $id) {
            $category['name'] = $name;
            $category['slug'] = $slug;
            return saveData(CATEGORIES_FILE, $categories);
        }
    }
    return false;
}

/**
 * Smazání kategorie
 * @param int $id ID kategorie
 * @return bool Úspěch operace
 */
function deleteCategory(int $id): bool
{
    $categories = getAllCategories();
    $filtered = array_filter($categories, function($cat) use ($id) {
        return $cat['id'] !== $id;
    });
    return saveData(CATEGORIES_FILE, array_values($filtered));
}


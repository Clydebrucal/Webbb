<?php

/* Provides the default recipe categories and database-backed category lookups. */
/** Returns the built-in recipe categories used as the default list. */
function beanstack_default_recipe_categories(): array
{
    return ['Coffee', 'Non-Coffee', 'Tea', 'Frappe', 'Smoothies', 'Pastries', 'Food', 'Other'];
}

/** Loads category names from the configured database connection. */
function beanstack_recipe_categories(): array
{
    global $pdo;
    if (!isset($pdo) || !$pdo instanceof PDO) {
        throw new RuntimeException('Recipe category storage is unavailable.');
    }

    $stmt = $pdo->query('SELECT name FROM recipe_categories ORDER BY name');
    return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/** Returns category names with the number of products assigned to each. */
function beanstack_recipe_category_records(PDO $pdo): array
{
    return $pdo->query(
        'SELECT c.id,c.name,COUNT(p.id) AS product_count
         FROM recipe_categories c
         LEFT JOIN products p ON p.category=c.name
         GROUP BY c.id,c.name
         ORDER BY c.name'
    )->fetchAll(PDO::FETCH_ASSOC);
}

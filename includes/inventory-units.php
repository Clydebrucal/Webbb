<?php

/* Provides inventory unit normalization, conversion, parsing, and display helpers. */
declare(strict_types=1);

/** Resolves supported aliases to a canonical unit and its conversion dimension. */
function beanstack_unit_spec(string $unit): ?array
{
    $normalized = strtolower(trim($unit));
    $aliases = [
        'gram' => 'g',
        'grams' => 'g',
        'kilogram' => 'kg',
        'kilograms' => 'kg',
        'milligram' => 'mg',
        'milligrams' => 'mg',
        'milliliter' => 'ml',
        'milliliters' => 'ml',
        'millilitre' => 'ml',
        'millilitres' => 'ml',
        'l' => 'L',
        'liter' => 'L',
        'litre' => 'L',
        'liters' => 'L',
        'litres' => 'L',
        'ml' => 'mL',
        'mL' => 'mL',
        'piece' => 'pc',
        'pieces' => 'pc',
        'pcs' => 'pc',
        'pc' => 'pc',
    ];
    $normalized = $aliases[$normalized] ?? $normalized;

    $specs = [
        'kg' => ['mass', 1000000.0, true],
        'g' => ['mass', 1000.0, true],
        'mg' => ['mass', 1.0, true],
        'L' => ['volume', 1000.0, true],
        'mL' => ['volume', 1.0, true],
        'pc' => ['count', 1.0, true],
        'bottle' => ['legacy:bottle', 1.0, false],
        'can' => ['legacy:can', 1.0, false],
        'pack' => ['legacy:pack', 1.0, false],
        'box' => ['legacy:box', 1.0, false],
    ];

    if (!isset($specs[$normalized])) {
        return null;
    }

    return [
        'unit' => $normalized,
        'dimension' => $specs[$normalized][0],
        'factor' => $specs[$normalized][1],
        'standard' => $specs[$normalized][2],
    ];
}

/** Returns the canonical units available for standard inventory measurements. */
function beanstack_standard_units(): array
{
    return ['kg', 'g', 'mg', 'L', 'mL', 'pc'];
}

/** Enforces the length and character rules used when saving custom units. */
function beanstack_is_valid_custom_unit(string $unit): bool
{
    $unit = trim($unit);
    return $unit !== ''
        && mb_strlen($unit) <= 30
        && preg_match('/^[\p{L}\p{N}][\p{L}\p{N} ._()\/-]*$/u', $unit) === 1;
}

/** Returns the units safe to convert to; custom and legacy units remain isolated. */
function beanstack_compatible_units(string $unit): array
{
    $spec = beanstack_unit_spec($unit);
    if (!$spec) {
        return trim($unit) !== '' ? [trim($unit)] : [];
    }
    if ($spec['standard'] !== true) {
        return [$spec['unit']];
    }

    return match ($spec['dimension']) {
        'mass' => ['kg', 'g', 'mg'],
        'volume' => ['L', 'mL'],
        'count' => ['pc'],
        default => [],
    };
}

/** Converts within a known dimension, returning null when no safe conversion exists. */
function beanstack_convert_quantity(float $quantity, string $fromUnit, string $toUnit): ?float
{
    if (!is_finite($quantity)) {
        return null;
    }

    $fromLabel = trim($fromUnit);
    $toLabel = trim($toUnit);
    if ($fromLabel !== '' && strcasecmp($fromLabel, $toLabel) === 0
        && (!beanstack_unit_spec($fromLabel) || !beanstack_unit_spec($toLabel))) {
        return $quantity;
    }

    $from = beanstack_unit_spec($fromUnit);
    $to = beanstack_unit_spec($toUnit);
    if (!$from || !$to || $from['dimension'] !== $to['dimension'] || !is_finite($quantity)) {
        return null;
    }

    $converted = $quantity * $from['factor'] / $to['factor'];
    return is_finite($converted) ? $converted : null;
}

/** Parses a plain decimal with at most six fractional digits and a bounded range. */
function beanstack_parse_quantity($rawQuantity, bool $allowZero = false): float
{
    if (!is_string($rawQuantity)) {
        throw new RuntimeException('Enter a valid quantity.');
    }

    $rawQuantity = trim($rawQuantity);
    if (!preg_match('/^(?:\d+(?:\.\d*)?|\.\d+)$/D', $rawQuantity)) {
        throw new RuntimeException('Enter a valid quantity.');
    }

    $fraction = explode('.', $rawQuantity, 2)[1] ?? '';
    if (strlen(rtrim($fraction, '0')) > 6) {
        throw new RuntimeException('Quantity can have no more than six decimal places.');
    }

    $quantity = (float)$rawQuantity;
    if (!is_finite($quantity) || $quantity > 9999999999.999999 || (!$allowZero && $quantity <= 0)) {
        throw new RuntimeException('Enter a quantity within the supported range.');
    }

    return $quantity;
}

/** Rounds quantities to the database's six-decimal precision as a decimal string. */
function beanstack_quantity_for_storage(float $quantity): string
{
    return number_format(round($quantity, 6, PHP_ROUND_HALF_UP), 6, '.', '');
}

/** Returns the canonical label for a known unit or the trimmed custom label. */
function beanstack_display_unit(string $unit): string
{
    $spec = beanstack_unit_spec($unit);
    if (!$spec) {
        return trim($unit);
    }
    return $spec['unit'];
}

/** Formats a unit cost to four decimal places, omitting trailing zeroes. */
function beanstack_format_unit_cost($cost): string
{
    $formatted = number_format((float)$cost, 4, '.', '');
    return rtrim(rtrim($formatted, '0'), '.') ?: '0';
}

/** Formats a quantity to two decimal places while removing a trailing .00. */
function beanstack_format_quantity($quantity): string
{
    $formatted = number_format((float)$quantity, 2, '.', '');
    return str_ends_with($formatted, '.00') ? substr($formatted, 0, -3) : $formatted;
}

/** Formats stock for display, promoting grams and milliliters at 1,000 units. */
function beanstack_format_inventory_display($quantity, string $unit): array
{
    $displayQuantity = (float)$quantity;
    $unitSpec = beanstack_unit_spec($unit);
    $displayUnit = beanstack_display_unit($unit);

    if ($unitSpec && abs($displayQuantity) >= 1000) {
        if ($unitSpec['unit'] === 'mL') {
            $displayQuantity /= 1000;
            $displayUnit = 'L';
        } elseif ($unitSpec['unit'] === 'g') {
            $displayQuantity /= 1000;
            $displayUnit = 'kg';
        }
    }

    $formatted = number_format($displayQuantity, 6, '.', '');
    $formatted = rtrim(rtrim($formatted, '0'), '.');

    return [
        'quantity' => $formatted !== '' ? $formatted : '0',
        'unit' => $displayUnit,
    ];
}

/** Formats a quantity for an inventory edit field without redundant zeroes. */
function beanstack_format_edit_quantity($quantity, string $unit): string
{
    $formatted = number_format((float)$quantity, 2, '.', '');
    $spec = beanstack_unit_spec($unit);
    if ($spec && $spec['dimension'] === 'count') {
        return rtrim(rtrim($formatted, '0'), '.') ?: '0';
    }

    return rtrim(rtrim($formatted, '0'), '.') ?: '0';
}

/** Parses the versioned audit marker used to record inventory-unit changes. */
function beanstack_unit_conversion_from_remarks(string $remarks): ?array
{
    if (!preg_match('/^Unit Conversion v1; old=([A-Za-z]+); new=([A-Za-z]+);/', $remarks, $matches)) {
        return null;
    }

    $oldUnit = beanstack_unit_spec($matches[1]);
    $newUnit = beanstack_unit_spec($matches[2]);
    if (!$oldUnit || !$newUnit) {
        return null;
    }

    return ['old_unit' => $oldUnit['unit'], 'new_unit' => $newUnit['unit']];
}

/** Restores each transaction's effective unit by replaying prior conversion markers. */
function beanstack_apply_transaction_unit_history(PDO $pdo, array $rows): array
{
    if (!$rows) {
        return $rows;
    }

    $ingredientIds = array_values(array_unique(array_map(
        static fn (array $row): int => (int)$row['ingredient_id'],
        $rows
    )));
    $placeholders = implode(',', array_fill(0, count($ingredientIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT id,ingredient_id,created_at,remarks
         FROM inventory_transactions
         WHERE transaction_type='Adjustment'
           AND remarks LIKE 'Unit Conversion v1;%'
           AND ingredient_id IN ({$placeholders})
         ORDER BY created_at,id"
    );
    $stmt->execute($ingredientIds);
    $conversionsByIngredient = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $conversion) {
        $units = beanstack_unit_conversion_from_remarks((string)$conversion['remarks']);
        if ($units === null) {
            continue;
        }
        $conversion['old_unit'] = $units['old_unit'];
        $conversion['new_unit'] = $units['new_unit'];
        $conversionsByIngredient[(int)$conversion['ingredient_id']][] = $conversion;
    }

    foreach ($rows as &$row) {
        $conversions = $conversionsByIngredient[(int)$row['ingredient_id']] ?? [];
        if (!$conversions) {
            continue;
        }

        $effectiveUnit = $conversions[0]['old_unit'];
        foreach ($conversions as $conversion) {
            $isAtOrBeforeTransaction = (string)$conversion['created_at'] < (string)$row['created_at']
                || ((string)$conversion['created_at'] === (string)$row['created_at']
                    && (int)$conversion['id'] <= (int)$row['id']);
            if (!$isAtOrBeforeTransaction) {
                break;
            }
            $effectiveUnit = $conversion['new_unit'];
        }
        $row['unit'] = $effectiveUnit;
    }
    unset($row);

    return $rows;
}

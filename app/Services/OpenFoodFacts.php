<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** Looks up products on openfoodfacts.org. Its data is entered by volunteers, so any value can be missing or wrong. */
class OpenFoodFacts
{
    private const FIELDS = 'product_name,product_name_nl,brands,serving_quantity,serving_quantity_unit,nutriments';

    /**
     * Null when the product is unknown. `kcal` is null when the product has no usable energy value.
     *
     * @return array{name: string, brand: ?string, kcal: ?float, protein: ?float, carbs: ?float, fat: ?float, serving: ?float}|null
     *
     * @throws ConnectionException when the service can't be reached or fails
     */
    public function find(string $barcode): ?array
    {
        $response = Http::withUserAgent('FoodLookup/1.0')
            ->connectTimeout(3)
            ->timeout(6)
            ->get("https://world.openfoodfacts.org/api/v2/product/{$barcode}.json", ['fields' => self::FIELDS]);

        if ($response->status() !== 404 && ! $response->successful()) {
            throw new ConnectionException("Open Food Facts answered {$response->status()}.");
        }

        $product = $response->json('product');
        if (! is_array($product)) {
            return null;
        }

        $nutriments = $product['nutriments'] ?? [];
        $kcal = $this->number($nutriments['energy-kcal_100g'] ?? null, 900);
        if ($kcal === null && ($kj = $this->number($nutriments['energy-kj_100g'] ?? null, 3766)) !== null) {
            $kcal = round($kj / 4.184, 1);
        }
        $unit = strtolower((string) ($product['serving_quantity_unit'] ?? 'g'));

        return [
            'name' => $this->text($product['product_name_nl'] ?? null) ?? $this->text($product['product_name'] ?? null) ?? '',
            'brand' => $this->text(explode(',', (string) ($product['brands'] ?? ''))[0]),
            'kcal' => $kcal,
            'protein' => $this->number($nutriments['proteins_100g'] ?? null, 100),
            'carbs' => $this->number($nutriments['carbohydrates_100g'] ?? null, 100),
            'fat' => $this->number($nutriments['fat_100g'] ?? null, 100),
            'serving' => in_array($unit, ['g', 'ml'], true) ? ($this->number($product['serving_quantity'] ?? null, 2000) ?: null) : null,
        ];
    }

    private function number(mixed $value, float $max): ?float
    {
        return is_numeric($value) && $value >= 0 && $value <= $max ? round((float) $value, 1) : null;
    }

    private function text(mixed $value): ?string
    {
        $text = is_string($value) ? trim($value) : '';

        return $text === '' ? null : mb_substr($text, 0, 120);
    }
}

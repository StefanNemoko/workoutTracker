<?php

namespace App\Services;

use App\Models\Food;
use App\Rules\Barcode;
use Illuminate\Http\Client\ConnectionException;

class FoodService
{
    public function __construct(private OpenFoodFacts $openFoodFacts) {}

    /**
     * Finds a scanned product, first among saved foods, then on Open Food Facts, which is then saved here.
     * Without a usable result, `food` is null and `incompleteProduct` holds what can be filled in already.
     *
     * @return array{barcode: string, food: ?array<string, mixed>, suggestedGrams: ?float, incompleteProduct: ?array<string, mixed>, lookupFailed: bool}
     */
    public function lookup(string $barcode): array
    {
        $barcode = Barcode::normalize($barcode);
        $food = Food::firstWhere('barcode', $barcode);
        $openFoodFactsProduct = null;
        $openFoodFactsUnreachable = false;

        if (! $food) {
            try {
                $openFoodFactsProduct = $this->openFoodFacts->find($barcode);
            } catch (ConnectionException) {
                $openFoodFactsUnreachable = true;
            }
            if ($openFoodFactsProduct && $openFoodFactsProduct['name'] !== '' && $openFoodFactsProduct['kcal'] !== null) {
                $food = Food::createOrFirst(['barcode' => $barcode], $openFoodFactsProduct);
            }
        }

        return [
            'barcode' => $barcode,
            'food' => $food?->toPayload(),
            // The amount starts at what was eaten last time, else the serving size.
            'suggestedGrams' => $food ? ($food->logs()->latest('id')->first()?->grams ?? $food->serving) : null,
            'incompleteProduct' => $food ? null : $openFoodFactsProduct,
            'lookupFailed' => $openFoodFactsUnreachable,
        ];
    }

    /**
     * Saves a product entered from its label. Saving the same barcode again updates it, so retries are safe.
     *
     * @param  array<string, mixed>  $foodValues  barcode, name, brand, kcal, protein, carbs, fat
     * @return array<string, mixed>
     */
    public function save(array $foodValues): array
    {
        $food = Food::updateOrCreate(
            ['barcode' => Barcode::normalize($foodValues['barcode'])],
            collect($foodValues)->except('barcode')->all(),
        );

        return $food->toPayload();
    }

    /**
     * Corrects a food's values, which also changes the days it was eaten on.
     *
     * @param  array<string, mixed>  $foodValues
     * @return array<string, mixed>
     */
    public function update(Food $food, array $foodValues): array
    {
        $food->update($foodValues);

        return $food->toPayload();
    }
}

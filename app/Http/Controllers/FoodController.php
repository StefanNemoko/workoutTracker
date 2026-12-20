<?php

namespace App\Http\Controllers;

use App\Models\Food;
use App\Models\FoodLog;
use App\Rules\Barcode;
use App\Services\OpenFoodFacts;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class FoodController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        $validator = Validator::make($request->only('date'), ['date' => ['required', 'date_format:Y-m-d']]);
        if ($validator->fails()) {
            return redirect('/food?date='.now()->toDateString());
        }
        $date = $validator->validated()['date'];

        return Inertia::render('Food/Index', [
            'date' => $date,
            'entries' => FoodLog::with('food')->where('eaten_on', $date)->orderBy('id')->get()
                ->map(fn (FoodLog $log) => ['uuid' => $log->uuid, 'grams' => $log->grams, 'food' => $log->food->toPayload()])
                ->all(),
        ]);
    }

    /**
     * Finds a scanned product, first among saved foods, then on Open Food Facts, which is then saved here.
     * Without a usable result, `food` is null and `known` holds what can be filled in already.
     */
    public function lookup(string $barcode, OpenFoodFacts $openFoodFacts): JsonResponse
    {
        Validator::make(['barcode' => $barcode], ['barcode' => [new Barcode]])->validate();
        $barcode = Barcode::normalize($barcode);

        $food = Food::firstWhere('barcode', $barcode);
        $known = null;
        $unavailable = false;

        if (! $food) {
            try {
                $known = $openFoodFacts->find($barcode);
            } catch (ConnectionException) {
                $unavailable = true;
            }
            if ($known && $known['name'] !== '' && $known['kcal'] !== null) {
                $food = Food::createOrFirst(['barcode' => $barcode], $known);
            }
        }

        return response()->json([
            'barcode' => $barcode,
            'food' => $food?->toPayload(),
            'grams' => $food ? ($food->logs()->latest('id')->first()?->grams ?? $food->serving) : null,
            'known' => $food ? null : $known,
            'unavailable' => $unavailable,
        ]);
    }

    /** Saving the same barcode again updates that food, so retries are safe. */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, ['barcode' => ['required', new Barcode]]);
        $food = Food::updateOrCreate(['barcode' => Barcode::normalize($data['barcode'])], collect($data)->except('barcode')->all());

        return response()->json($food->toPayload());
    }

    public function update(Request $request, Food $food): JsonResponse
    {
        $food->update($this->validated($request));

        return response()->json($food->toPayload());
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function validated(Request $request, array $extra = []): array
    {
        $part = ['nullable', 'numeric', 'between:0,100', 'decimal:0,1'];

        return $request->validate([
            ...$extra,
            'name' => ['required', 'string', 'max:120'],
            'brand' => ['nullable', 'string', 'max:120'],
            'kcal' => ['required', 'numeric', 'between:0,900', 'decimal:0,1'],
            'protein' => $part,
            'carbs' => $part,
            'fat' => $part,
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\FoodRequest;
use App\Models\Food;
use App\Rules\Barcode;
use App\Services\FoodLogService;
use App\Services\FoodService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class FoodController extends Controller
{
    public function __construct(private FoodService $foods) {}

    /** One day; without a valid day, today. */
    public function index(Request $request, FoodLogService $logs): Response|RedirectResponse
    {
        $dateValidator = Validator::make($request->only('date'), ['date' => ['required', 'date_format:Y-m-d']]);
        if ($dateValidator->fails()) {
            return redirect('/food?date='.now()->toDateString());
        }
        $date = $dateValidator->validated()['date'];

        return Inertia::render('Food/Index', ['date' => $date, 'entries' => $logs->day($date)]);
    }

    public function lookup(string $barcode): JsonResponse
    {
        Validator::make(['barcode' => $barcode], ['barcode' => [new Barcode]])->validate();

        return response()->json($this->foods->lookup($barcode));
    }

    public function store(FoodRequest $request): JsonResponse
    {
        return response()->json($this->foods->save($request->validated()));
    }

    public function update(FoodRequest $request, Food $food): JsonResponse
    {
        return response()->json($this->foods->update($food, $request->validated()));
    }
}

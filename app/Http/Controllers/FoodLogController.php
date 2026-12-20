<?php

namespace App\Http\Controllers;

use App\Http\Requests\FoodLogRequest;
use App\Services\FoodLogService;
use Illuminate\Http\Response;

class FoodLogController extends Controller
{
    public function __construct(private FoodLogService $logs) {}

    public function update(FoodLogRequest $request, string $uuid): Response
    {
        $this->logs->save($uuid, $request->validated());

        return response()->noContent();
    }

    public function destroy(string $uuid): Response
    {
        $this->logs->delete($uuid);

        return response()->noContent();
    }
}

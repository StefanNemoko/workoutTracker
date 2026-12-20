<?php

namespace App\Http\Controllers;

use App\Models\WorkoutSession;
use App\Services\WorkoutHistory;
use Inertia\Inertia;
use Inertia\Response;

class HistoryController extends Controller
{
    public function __construct(private WorkoutHistory $history) {}

    public function index(): Response
    {
        return Inertia::render('History/Index', ['sessions' => $this->history->list()]);
    }

    public function show(WorkoutSession $session): Response
    {
        abort_if($session->finished_at === null, 404);

        return Inertia::render('History/Show', $this->history->details($session));
    }
}

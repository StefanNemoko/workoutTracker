<?php

namespace App\Http\Controllers;

use App\Models\Workout;
use App\Services\SessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SessionController extends Controller
{
    public function __construct(private SessionService $sessions) {}

    public function start(Workout $workout): RedirectResponse
    {
        $this->sessions->start($workout);

        return redirect('/session');
    }

    public function show(): Response|RedirectResponse
    {
        $session = $this->sessions->active();
        if (! $session) {
            return redirect('/');
        }

        return Inertia::render('Session/Show', $this->sessions->details($session));
    }

    public function finish(Request $request): RedirectResponse
    {
        if ($session = $this->sessions->active()) {
            $this->sessions->finish($session, $request->boolean('at_last_set'));
        }

        return redirect('/');
    }

    public function discard(): RedirectResponse
    {
        if ($session = $this->sessions->active()) {
            $this->sessions->discard($session);
        }

        return redirect('/');
    }
}

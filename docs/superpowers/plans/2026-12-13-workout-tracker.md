# Workout Tracker Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A personal, installable workout tracker that logs sets against last time's numbers, times workouts, and shows progression, hosted on a home mini PC.

**Architecture:** One Laravel app serving React pages through Inertia, with SQLite. Pages load through Inertia; saving a set uses a small JSON call, because overlapping Inertia visits cancel each other. All calculations (last time, graph points) happen in PHP. Production is one FrankenPHP container behind a shared Cloudflare Tunnel.

**Tech Stack:** Laravel 13, PHP 8.4 (Docker), Inertia 3, React 19, TypeScript, Tailwind 4, Recharts, `@dnd-kit/core` + `@dnd-kit/sortable`, PHPUnit, Vitest + Testing Library, FrankenPHP, cloudflared.

**Spec:** `docs/superpowers/specs/2026-12-13-workout-tracker-design.md`

## Global Constraints

- PHP runs only in Docker. The development PC has PHP 8.2.12; Laravel 13 needs 8.3 or newer. Docker Desktop must be running. Node 24 runs on the PC.
- One user. No registration, no email. Every route except login, `/up` and static files requires a login.
- Weights in kg, up to two decimals, `null` for bodyweight. A weight of 0 is stored as `null`. Reps are whole numbers from 1.
- Store times in UTC, send them as ISO 8601, and format them in the browser's timezone.
- No offline caching, no service worker, no per-set or rest timers.
- Colours only through the theme variables in Task 1. Text contrast is at least 4.5:1. Touch targets are at least 40px.
- Every commit message ends with the attribution line from the session's instructions.

## Review Focus

1. **Decimal comma:** Dutch phone keyboards type `82,5`. It must save as 82.5, not fail or become 82. (Task 6)
2. **Typed but not ticked:** tapping Finish with changed, unsaved sets must warn before dropping them. (Task 6)
3. **Double tap on Start:** must not create two workouts in progress. (Task 5)
4. **Login expired mid-workout:** saving must say so and keep the typed values, not look saved. (Task 6)
5. **Several sets ticked quickly:** every one must be saved. (Task 6)

## File Structure

```
app/Enums/MuscleGroup.php              groups and their subgroups
app/Models/{Exercise,Workout,WorkoutExercise,WorkoutSession,SessionExercise,SetLog}.php
app/Services/SessionService.php        start, finish, discard, stale check
app/Services/LastPerformance.php       last time's sets per exercise
app/Services/ExerciseStats.php         1RM, best set, graph points
app/Http/Controllers/{Login,Exercise,Workout,Session,SetLog}Controller.php
app/Console/Commands/{SetAccount,BackupDatabase}.php
database/seeders/ExerciseSeeder.php
resources/js/app.tsx                   Inertia start
resources/js/types.ts                  page prop types
resources/js/lib/{api,numbers,time,exercises}.ts
resources/js/components/               AppLayout, Button, ExerciseList, ExerciseForm, SetRow, ConfirmDialog, ProgressChart
resources/js/pages/{Login,Workouts/Index,Workouts/Form,Session/Show,Exercises/Index,Exercises/Show}.tsx
tests/Support/BuildsWorkouts.php       shared test data helpers
bin/dev, compose.dev.yaml, docker/dev.Dockerfile
Dockerfile, compose.yaml, docker/entrypoint.sh, bin/backup.sh
deploy/tunnel/compose.yaml, docs/mini-pc.md
```

---

### Task 1: Project at the root, running with React

**Files:**
- Move: everything in `composer/` (dotfiles included) to the project root
- Modify: `.gitignore`, `.idea/*`, `CLAUDE.md`, `AGENTS.md`, `README.md`, `package.json`, `vite.config.js`, `resources/css/app.css`, `.env`, `.env.example`, `config/database.php`, `bootstrap/app.php`, `tests/TestCase.php`
- Create: `bin/dev`, `compose.dev.yaml`, `docker/dev.Dockerfile`, `tsconfig.json`, `resources/views/app.blade.php`, `resources/js/app.tsx`, `resources/js/components/{AppLayout,Button}.tsx`, `resources/js/pages/Workouts/Index.tsx`
- Delete: `welcome.blade.php`, `resources/js/app.js`, the example tests
- Test: `tests/Feature/HomePageTest.php`

**Interfaces:**
- Produces: `bin/dev <command>` runs a command in the PHP container. `AppLayout({ title, action?, children })` with the bottom tabs Workouts (`/`) and Exercises (`/exercises`). `Button({ variant: 'primary' | 'quiet' | 'danger', ...buttonProps })`.

- [ ] **Step 1: Move the files.** Check that no name clashes except `.gitignore`. Start from Laravel's `.gitignore`, drop `/composer/` and `/.idea`, and add `/.idea/workspace.xml`, `/.superpowers/` and `/backups/`. Untrack `.idea/workspace.xml`. Replace `composer/` paths in `.idea/php.xml` and `.idea/workoutTracker.iml` with root paths, and exclude `vendor` and `node_modules`.
- [ ] **Step 2: Replace `CLAUDE.md` and `AGENTS.md`.** The skeleton's versions tell agents to install PHP on the PC. Write a short guide instead: the `bin/dev` commands, the constraints above, and links to the spec and plan. Do the same for `README.md`.
- [ ] **Step 3: Add the PHP container.** `docker/dev.Dockerfile` uses `php:8.4-cli` with `pdo_sqlite`, `zip`, `intl` and Composer. `compose.dev.yaml` has one service, `app`: the project mounted at `/app`, a named volume at `/data`, port 8000, command `php artisan serve --host=0.0.0.0`. `bin/dev` runs `docker compose -f compose.dev.yaml run --rm app "$@"` with `MSYS_NO_PATHCONV=1`.
  - SQLite's WAL mode is unreliable on Windows folder mounts, so the dev database is `/data/dev.sqlite` in the named volume.
  - Set `DB_DATABASE` in `.env`, **not** in `compose.dev.yaml`. A real container variable would override `phpunit.xml` and tests would wipe the dev database.
- [ ] **Step 4: Verify.** Run `bin/dev composer install`, `bin/dev php artisan key:generate`, `bin/dev sh -c "touch /data/dev.sqlite && php artisan migrate"`. Expected: migrations finish without errors.
- [ ] **Step 5: Commit the baseline** on `master` (`chore: add Laravel project at repository root`, including `docs/`). Check `git status` first: no `.env`, `vendor` or `composer/`. Then create the branch `feat/workout-tracker`.
- [ ] **Step 6: Write the failing test.** In `tests/TestCase.php`, call `$this->withoutVite()` in `setUp`.

```php
public function test_home_renders_the_workouts_page(): void
{
    $this->get('/')->assertOk()
        ->assertInertia(fn ($page) => $page->component('Workouts/Index'));
}
```

- [ ] **Step 7: Run** `bin/dev php artisan test`. Expected: FAIL.
- [ ] **Step 8: Add Inertia and React.** Composer: `inertiajs/inertia-laravel`. npm: `@inertiajs/react react react-dom`, dev: `typescript @types/react @types/react-dom @vitejs/plugin-react vitest jsdom @testing-library/react @testing-library/user-event`. Register `HandleInertiaRequests` in `bootstrap/app.php`. Scripts: `"test": "vitest run"`, `"types": "tsc --noEmit"`. Vitest uses `jsdom`. Import alias `@/` points to `resources/js/`.
- [ ] **Step 9: Set the theme** in `app.css`. Expose these to Tailwind with `@theme inline`, for example `bg-card`. Dark applies through `prefers-color-scheme`.

```css
:root { --bg:#eff9f0; --text:#13070c; --muted:#6b4d57; --card:#e6e1da; --line:#ddc8c4;
        --primary:#6b4d57; --on-primary:#eff9f0; --saved:#ddc8c4; --chart:#6b4d57; --error:#a3122a; }
@media (prefers-color-scheme: dark) {
  :root { --bg:#13070c; --text:#eff9f0; --muted:#ddc8c4; --card:#241519; --line:#3a2629;
          --primary:#896a67; --on-primary:#eff9f0; --saved:#4a3539; --chart:#ddc8c4; --error:#ff9aa5; }
}
```

- [ ] **Step 10: Configure SQLite.** In `config/database.php` set `foreign_key_constraints` true, `journal_mode` `WAL`, `busy_timeout` 5000.
- [ ] **Step 11: Build the layout and a placeholder Workouts page.** The layout respects iPhone safe areas (`viewport-fit=cover`, `env(safe-area-inset-*)`). Inputs use at least 16px text, or iPhones zoom in on focus.
- [ ] **Step 12: Verify.** `bin/dev php artisan test`, `npm run types` and `npm run build` all pass. Start the app and check `http://localhost:8000` at phone size in light and dark.
- [ ] **Step 13: Commit** `feat: set up React pages and theme`.

---

### Task 2: Login

**Files:**
- Create: `app/Http/Controllers/LoginController.php`, `app/Console/Commands/SetAccount.php`, `resources/js/pages/Login.tsx`
- Modify: `routes/web.php`, `bootstrap/app.php`, `.env.example`, `resources/js/components/AppLayout.tsx` (log out)
- Test: `tests/Feature/LoginTest.php`, `tests/Feature/SetAccountTest.php`

**Interfaces:**
- Produces: routes `login` (GET and POST `/login`) and `logout` (POST `/logout`). All later routes go inside the `auth` group. Command `account:set {email}`.

- [ ] **Step 1: Write the failing tests.**

```php
public function test_guests_are_sent_to_login(): void
{
    $this->get('/')->assertRedirect('/login');
}

public function test_login_remembers_the_phone(): void
{
    $user = User::factory()->create(['password' => 'correct-horse-battery']);
    $this->post('/login', ['email' => $user->email, 'password' => 'correct-horse-battery'])
        ->assertRedirect('/')->assertCookie(Auth::guard()->getRecallerName());
    $this->assertAuthenticatedAs($user);
}

public function test_sixth_wrong_attempt_is_blocked_per_visitor(): void
{
    User::factory()->create(['email' => 'me@example.com', 'password' => 'correct-horse-battery']);
    $try = fn (string $ip, string $password) => $this->withHeader('X-Forwarded-For', $ip)
        ->post('/login', ['email' => 'me@example.com', 'password' => $password]);
    foreach (range(1, 5) as $i) { $try('203.0.113.1', 'wrong'); }
    $try('203.0.113.1', 'correct-horse-battery')->assertSessionHasErrors('email');
    $this->assertGuest();
    $try('203.0.113.2', 'correct-horse-battery')->assertRedirect('/');
}
```

`SetAccountTest`: running `account:set me@example.com` with the password prompt answered creates one user; running it again with a new email and password changes that same user (`User::count()` stays 1), clears `remember_token` and empties Laravel's `sessions` table; a password under 12 characters fails and changes nothing.

- [ ] **Step 2: Run** `bin/dev php artisan test`. Expected: FAIL.
- [ ] **Step 3: Implement.** Always log in with `remember: true` and regenerate the session. Limit to 5 failed attempts a minute per email and IP, cleared on success. Use `trustProxies(at: '*', headers: HEADER_X_FORWARDED_FOR | HEADER_X_FORWARDED_PROTO)`; this is safe because only the tunnel can reach the container. Wrong email and wrong password give the same message: "Email or password is incorrect." Set `SESSION_LIFETIME=43200`. Update `HomePageTest` to act as a user.
- [ ] **Step 4: Run** the tests. Expected: PASS. Log in by hand once.
- [ ] **Step 5: Commit** `feat: add login and account command`.

---

### Task 3: Exercise catalog

**Files:**
- Create: `app/Enums/MuscleGroup.php`, `app/Models/Exercise.php`, its migration and factory, `database/seeders/ExerciseSeeder.php`, `app/Http/Controllers/ExerciseController.php`, `resources/js/{types.ts,lib/api.ts,lib/exercises.ts,components/ExerciseList.tsx,components/ExerciseForm.tsx,pages/Exercises/Index.tsx}`
- Modify: `routes/web.php`
- Test: `tests/Feature/ExerciseTest.php`, `resources/js/lib/exercises.test.ts`

**Interfaces:**
- Produces:
  - `enum MuscleGroup: string { Chest, Back, Shoulders, Arms, Legs, Core }`, lowercase values, `subgroups(): array`.
  - `exercises`: `name`, `muscle_group`, `subgroup` nullable, `is_custom`, `archived_at` nullable. Scope `available()` excludes archived ones.
  - TypeScript `Exercise = { id: number; name: string; muscleGroup: string; subgroup: string | null; isCustom: boolean; best: string | null }`.
  - `api<T>(method, url, body?): Promise<T>` throws `ApiError { kind: 'offline' | 'login' | 'invalid' | 'server'; message: string }`. It sends the `XSRF-TOKEN` cookie as `X-XSRF-TOKEN`. 401 and 419 map to `login`, 422 to `invalid`, a rejected fetch to `offline`.
  - `groupExercises(items, query, group): { group, subgroups: { name: string | null, items }[] }[]`.
  - `ExerciseList({ exercises, onSelect })` with search and group buttons, reused by Task 4.
  - Routes: GET `/exercises`, POST `/exercises` (returns the created exercise as JSON, status 201), PUT and DELETE `/exercises/{exercise}` (DELETE archives).

Groups, exactly: Back: Lats, Upper back, Lower back. Shoulders: Front, Side and rear. Arms: Biceps, Triceps, Forearms. Legs: Quads, Hamstrings and glutes, Calves. Chest and Core have none.

- [ ] **Step 1: Write the failing tests.** PHP, one test each:
  - The seeder creates between 55 and 70 built-in exercises, covers every group and subgroup, and running it twice doesn't change the count.
  - POST `{name:'Landmine press', muscle_group:'shoulders', subgroup:'Front'}` returns 201 with `isCustom` true.
  - Subgroup `Biceps` with group `legs` returns 422, as does a missing subgroup for a group that has them, and a name already used by an available exercise (ignoring case).
  - Renaming or archiving a built-in exercise returns 403. An archived own exercise no longer appears in `/exercises`.

```ts
const items = [ex('Barbell curl', 'arms', 'Biceps'), ex('Squat', 'legs', 'Quads'), ex('Bench press', 'chest', null)];
it('keeps the fixed group order', () =>
  expect(groupExercises(items, '', null).map(g => g.group)).toEqual(['chest', 'arms', 'legs']));
it('searches without case and hides empty groups', () =>
  expect(groupExercises(items, 'CURL', null).map(g => g.group)).toEqual(['arms']));
it('filters by group', () =>
  expect(groupExercises(items, '', 'legs')[0].subgroups[0].items[0].name).toBe('Squat'));
```

- [ ] **Step 2: Run** `bin/dev php artisan test` and `npm test`. Expected: FAIL.
- [ ] **Step 3: Implement** the backend and `lib` files. The seeder matches on built-in name.
- [ ] **Step 4: Build the Exercises page** to match `timer-and-exercises.html`, with the new colours. `best` is `null` for now and shows "Not done yet". Own exercises have rename and archive actions, with a confirmation for archive.
- [ ] **Step 5: Run** both test suites and `npm run types`. Expected: PASS. Seed, then check search, filters and adding an exercise by hand.
- [ ] **Step 6: Commit** `feat: add categorized exercises`.

---

### Task 4: Building workouts

**Files:**
- Create: `app/Models/{Workout,WorkoutExercise}.php`, migrations, factories, `app/Http/Controllers/WorkoutController.php`, `resources/js/pages/Workouts/Form.tsx`, `resources/js/components/ConfirmDialog.tsx`, `tests/Support/BuildsWorkouts.php`
- Modify: `routes/web.php`, `resources/js/pages/Workouts/Index.tsx`, `resources/js/types.ts`
- Test: `tests/Feature/WorkoutTest.php`

**Interfaces:**
- Consumes: `ExerciseList`, `ExerciseForm`, `Exercise`.
- Produces:
  - `workouts`: `name`, soft deletes. `workout_exercises`: `workout_id`, `exercise_id`, `position`, `target_sets`, unique on workout and exercise. `Workout::exercises()` returns `WorkoutExercise` rows ordered by `position`.
  - Routes: GET `/`, GET `/workouts/create`, POST `/workouts`, GET `/workouts/{workout}/edit`, PUT and DELETE `/workouts/{workout}`. Body: `{ name, exercises: [{ exercise_id, target_sets }] }`, in order.
  - `BuildsWorkouts`: `makeWorkout(string $name, array $setsByExerciseName): Workout`, creating missing exercises as Chest.
  - `ConfirmDialog({ open, title, message, confirmLabel, onConfirm, onCancel })`.

- [ ] **Step 1: Write the failing tests.**

```php
public function test_saves_exercises_in_the_given_order(): void
{
    [$a, $b] = Exercise::factory()->count(2)->create();
    $this->post('/workouts', ['name' => 'Push day', 'exercises' => [
        ['exercise_id' => $b->id, 'target_sets' => 3], ['exercise_id' => $a->id, 'target_sets' => 5],
    ]])->assertRedirect('/');
    $this->assertSame([[$b->id, 3], [$a->id, 5]],
        Workout::sole()->exercises->map(fn ($e) => [$e->exercise_id, $e->target_sets])->all());
}
```

One more test each: updating replaces, reorders and removes exercises; validation rejects an empty name, no exercises, the same exercise twice, and `target_sets` outside 1 to 20; an archived exercise is rejected for a new workout but accepted when the workout already has it; deleting hides the workout from `/` but keeps its row.

- [ ] **Step 2: Run** `bin/dev php artisan test`. Expected: FAIL.
- [ ] **Step 3: Implement** the backend. Save inside a transaction.
- [ ] **Step 4: Build the form and list** to match `main-screens-v3.html`. Reorder with `@dnd-kit/sortable` using a drag handle with `touch-action: none`, so scrolling still works, plus keyboard support. "+ Add exercise" opens `ExerciseList` in a full-screen sheet, hiding exercises already added. Creating an exercise there uses the JSON call, so the half-built workout isn't lost. With no workouts, the home page shows "Build your first workout" and a button.
- [ ] **Step 5: Run** tests and types. Expected: PASS. Build, reorder, edit and delete a workout by hand with touch emulation.
- [ ] **Step 6: Commit** `feat: build custom workouts`.

---

### Task 5: Workout sessions on the server

**Files:**
- Create: `app/Models/{WorkoutSession,SessionExercise,SetLog}.php`, migrations, `app/Services/{SessionService,LastPerformance}.php`, `app/Http/Controllers/{SessionController,SetLogController}.php`
- Modify: `routes/web.php`, `WorkoutController` (home data), `tests/Support/BuildsWorkouts.php`
- Test: `tests/Feature/{SessionTest,SetLogTest,LastPerformanceTest,HomeOrderTest}.php`

**Interfaces:**
- Consumes: `makeWorkout`.
- Produces:
  - `workout_sessions`: `workout_id`, `workout_name`, `started_at`, `finished_at` nullable. `session_exercises`: `workout_session_id`, `exercise_id`, `position`, `target_sets`. `set_logs`: `session_exercise_id`, `set_number`, `reps`, `weight` decimal(6,2) nullable, timestamps, unique on session exercise and set number. `weight` is cast to float.
  - `SessionService`: `active(): ?WorkoutSession`, `start(Workout $workout): WorkoutSession`, `finish(WorkoutSession $session, bool $atLastSet = false): void`, `discard(WorkoutSession $session): void`, `isStale(WorkoutSession $session): bool`.
  - `LastPerformance::for(array $exerciseIds): array`, keyed by exercise id: `['date' => Carbon, 'workoutId' => int, 'workoutName' => string, 'sets' => [['number' => int, 'weight' => ?float, 'reps' => int], ...]]`. Exercises without history are absent.
  - Routes: POST `/workouts/{workout}/start`, GET `/session`, POST `/session/finish` (`at_last_set` optional), DELETE `/session`, PUT and DELETE `/session-exercises/{sessionExercise}/sets/{number}` (JSON).
  - `Session/Show` props: `session: { id, workoutName, startedAt, stale: boolean, lastSetAt: string | null }`, `exercises: { id, exerciseId, name, targetSets, sets: SetValue[], last: { date, workoutName: string | null, sets: SetValue[] } | null }[]`, with `SetValue = { number: number; weight: number | null; reps: number }`. `last.workoutName` is set only when it was a different workout.
  - Home props: `workouts: { id, name, exerciseCount, lastDoneAt: string | null }[]`, `active: { workoutName, startedAt } | null`.
  - `BuildsWorkouts::logSession(Workout $workout, string $finishedAt, array $setsByExerciseName): WorkoutSession`, sets as `[weight, reps]`, started one hour earlier.

- [ ] **Step 1: Write the failing tests.**

```php
public function test_starting_twice_keeps_one_session(): void
{
    $push = $this->makeWorkout('Push', ['Bench' => 3]);
    $this->post("/workouts/{$push->id}/start")->assertRedirect('/session');
    $this->post("/workouts/{$push->id}/start")->assertRedirect('/session');
    $this->assertSame(1, WorkoutSession::count());
}

public function test_saving_the_same_set_twice_updates_it(): void
{
    $session = app(SessionService::class)->start($this->makeWorkout('Push', ['Bench' => 3]));
    $url = "/session-exercises/{$session->exercises[0]->id}/sets/1";
    $this->putJson($url, ['weight' => 80, 'reps' => 7])->assertOk();
    $this->putJson($url, ['weight' => 82.5, 'reps' => 6])->assertOk();
    $this->assertSame([[82.5, 6]], SetLog::all()->map(fn ($s) => [$s->weight, $s->reps])->all());
}

public function test_last_time_comes_from_the_newest_finished_workout_with_sets(): void
{
    $push = $this->makeWorkout('Push', ['Bench' => 3]);
    $arms = $this->makeWorkout('Arms', ['Bench' => 3]);
    $this->logSession($push, '2026-12-01 18:00', ['Bench' => [[80, 5]]]);
    $this->logSession($arms, '2026-12-05 18:00', ['Bench' => [[70, 10]]]);
    $this->logSession($push, '2026-12-08 18:00', ['Bench' => []]);
    $id = Exercise::firstWhere('name', 'Bench')->id;
    $last = app(LastPerformance::class)->for([$id])[$id];
    $this->assertSame('Arms', $last['workoutName']);
    $this->assertSame([['number' => 1, 'weight' => 70.0, 'reps' => 10]], $last['sets']);
}
```

One more test each:
  - A set in the workout in progress doesn't count as last time.
  - Starting workout B while A is in progress redirects to `/session`, still showing A.
  - Editing a workout afterwards doesn't change a started session's exercises.
  - Weight 0 is stored as `null`. Reps 0, reps 2.5, weight -1, weight 10000 and set number 0 or 51 return 422.
  - Finish sets `finished_at`. Finish with no sets deletes the session. Discard deletes its sets too.
  - With time frozen, a session is not stale at exactly 4 hours after its last set and is stale one second later. With no sets, the start time counts instead. `at_last_set` finishes at the last set's `created_at`, even if a set was corrected later.
  - GET `/session` without an active session redirects to `/`. A set of a finished session can be corrected and deleted.
  - Home order: never-done first, then the one done longest ago. Deleting a workout keeps its sessions.

- [ ] **Step 2: Run** `bin/dev php artisan test`. Expected: FAIL.
- [ ] **Step 3: Implement.** Guard against two active sessions in the database, and have `start` return the existing session if the insert hits it:

```sql
CREATE UNIQUE INDEX one_active_session ON workout_sessions ((finished_at IS NULL)) WHERE finished_at IS NULL;
```

- [ ] **Step 4: Run** the tests. Expected: PASS.
- [ ] **Step 5: Commit** `feat: record workout sessions`.

---

### Task 6: Logging screen

**Files:**
- Create: `resources/js/lib/{numbers,time}.ts`, `resources/js/components/SetRow.tsx`, `resources/js/pages/Session/Show.tsx`
- Modify: `resources/js/pages/Workouts/Index.tsx` (Start, Resume, last done), `resources/js/types.ts`
- Test: `resources/js/lib/{numbers,time}.test.ts`, `resources/js/components/SetRow.test.tsx`, `resources/js/pages/Session/Show.test.tsx`

**Interfaces:**
- Consumes: Task 5 routes and props, `api`, `ApiError`, `ConfirmDialog`.
- Produces:
  - `parseWeight(text: string): number | null | undefined` (`null` is bodyweight, `undefined` is invalid), `parseReps(text: string): number | undefined`, `formatWeight(weight: number | null): string`, `formatSet(set: SetValue): string`.
  - `formatElapsed(ms: number): string`, `daysAgo(iso: string, now: Date): string`, `formatDate(iso: string): string`.
  - `SetRow({ sessionExerciseId, number, last, initial, saved, onSaved, onDeleted, onDirtyChange })`, reused by Task 7 for corrections.

- [ ] **Step 1: Write the failing tests.**

```ts
it.each([['82,5', 82.5], ['82.5', 82.5], [' 80 ', 80], ['', null], ['0', null],
         ['abc', undefined], ['-5', undefined], ['80.555', undefined]])('weight %s', (t, v) =>
  expect(parseWeight(t)).toBe(v));
it.each([['7', 7], ['0', undefined], ['', undefined], ['2.5', undefined]])('reps %s', (t, v) =>
  expect(parseReps(t)).toBe(v));
it('formats sets', () => {
  expect(formatSet({ number: 1, weight: 82.5, reps: 6 })).toBe('82.5 × 6');
  expect(formatSet({ number: 1, weight: null, reps: 12 })).toBe('12 reps');
});
it('formats elapsed time', () => {
  expect(formatElapsed(1_456_000)).toBe('24:16');
  expect(formatElapsed(3_725_000)).toBe('1:02:05');
});
```

`SetRow.test.tsx`, with `fetch` mocked:
  - While the request is pending, the row doesn't look saved. After success the ✓ has `aria-pressed="true"`.
  - On each of a rejected fetch, 500 and 419, the typed `85` and `4` stay, ✓ isn't pressed, and the message is respectively "No connection. Tap ✓ to try again.", "Couldn't save. Tap ✓ to try again.", and "You've been logged out. Log in again to save this set."
  - Changing a saved set's reps makes it unsaved until ✓ is tapped again.

`Show.test.tsx`:
  - Ticking three sets without waiting sends three PUT requests and all three end up saved.
  - Finish with a changed, unticked set shows "1 set isn't saved yet" and only finishes after confirming. Untouched prefilled sets don't trigger it.
  - With fake timers and `startedAt` 24:16 ago, the timer shows `24:16`, and a jump of one hour shows `1:24:16`.

- [ ] **Step 2: Run** `npm test`. Expected: FAIL.
- [ ] **Step 3: Implement** to match `main-screens-v3.html`:
  - Rows per exercise: the highest of target sets, saved set numbers and added sets. Prefill from last time's same set number, else the row above, else blank.
  - The timer is `now - startedAt`, recalculated every second and when the page becomes visible again, in a sticky header.
  - Weight uses `inputmode="decimal"`, reps `inputmode="numeric"`, both as text inputs so a comma gets through.
  - Deleting a saved set is an action on the row and returns it to unsaved.
  - Use `api`, not Inertia visits, for sets. Reload the page data when the app becomes visible again, without overwriting unsaved input.
  - If `stale`: with sets, offer "Finish at {time of last set}" or "Keep going"; without sets, "Discard" or "Keep going".
  - Finishing with no saved sets confirms: "Nothing was logged. Discard this workout?"
  - The logged-out message links to login in a new tab, so typed values survive.
- [ ] **Step 4: Add Start and Resume** to the home page. Disable Start while its request runs. While a workout is in progress, show the Resume banner with its timer and hide the Start buttons.
- [ ] **Step 5: Run** `npm test`, `npm run types` and `bin/dev php artisan test`. Expected: PASS. Log a full workout by hand at phone size: reload halfway, switch the network off and on while saving, and finish.
- [ ] **Step 6: Commit** `feat: log workouts with a running timer`.

---

### Task 7: Progression

**Files:**
- Create: `app/Services/ExerciseStats.php`, `resources/js/components/ProgressChart.tsx`, `resources/js/pages/Exercises/Show.tsx`
- Modify: `ExerciseController` (show, `best`), `routes/web.php`, `Session/Show.tsx` (exercise name links to its history)
- Test: `tests/Unit/ExerciseStatsTest.php`, `tests/Feature/ExerciseHistoryTest.php`, `resources/js/components/ProgressChart.test.tsx`

**Interfaces:**
- Consumes: `LastPerformance`, `logSession`, `SetRow`, `formatSet`, `formatDate`.
- Produces:
  - `ExerciseStats`: `oneRepMax(float $weight, int $reps): float`, `bestSet(array $sets): array`, `point(array $sets): array{oneRepMax: ?float, weight: ?float, volume: ?float, reps: int}`. Values are rounded to one decimal.
  - GET `/exercises/{exercise}`, including archived ones. Props: `exercise`, `metrics: Metric[]`, `sessions: { id, finishedAt, startedAt, workoutName, sessionExerciseId, sets: SetValue[], point }[]`, newest first, finished sessions with sets only. `Metric = 'oneRepMax' | 'weight' | 'volume' | 'reps'`.
  - `ProgressChart({ sessions, metric })`.

- [ ] **Step 1: Write the failing tests.**

```php
public function test_calculates_a_graph_point(): void
{
    $stats = new ExerciseStats;
    $this->assertSame(98.7, $stats->oneRepMax(80, 7));
    $this->assertSame(100.0, $stats->oneRepMax(100, 1));
    $set = fn (?float $weight, int $reps) => ['number' => 1, 'weight' => $weight, 'reps' => $reps];
    $this->assertSame(['oneRepMax' => 98.7, 'weight' => 80.0, 'volume' => 1440.0, 'reps' => 7],
        $stats->point([$set(80, 7), $set(80, 6), $set(80, 5)]));
    $this->assertSame(['oneRepMax' => null, 'weight' => null, 'volume' => null, 'reps' => 12],
        $stats->point([$set(null, 12), $set(null, 9)]));
    $this->assertSame(['oneRepMax' => 13.3, 'weight' => 10.0, 'volume' => 100.0, 'reps' => 15],
        $stats->point([$set(null, 15), $set(10, 10)]));
}
```

Feature tests, one each: `metrics` is `['oneRepMax','weight','volume']` for weighted only, `['reps']` for bodyweight only, and `['oneRepMax','weight','volume','reps']` for both; sessions from different workouts appear together, newest first; the workout in progress is excluded; history remains after the workout is deleted and after the exercise is archived; the Exercises list's `best` is `80 × 7` for that day, taken from the most recent workout only.

`ProgressChart.test.tsx`: given three sessions, it starts with the newest one's value and sets shown; selecting the first point shows that day's date and every set; one session renders a single point; no sessions shows "Log this exercise to see your progress here."

- [ ] **Step 2: Run** both suites. Expected: FAIL.
- [ ] **Step 3: Implement** the stats and endpoint.
- [ ] **Step 4: Build the page** to match option A in `exercise-history.html`, in the new colours. Recharts line, 2px, with points spaced by real date, horizontal gridlines only, and large touch areas. The y-axis fits the data rather than starting at 0. The reading above the chart shows value, date and all sets. Each past session below shows its workout name, duration and sets, with an Edit action that shows `SetRow`s and refreshes the graph.
- [ ] **Step 5: Run** everything. Expected: PASS. Check by hand with 1, 8 and 60 sessions, in light and dark.
- [ ] **Step 6: Commit** `feat: show exercise progression`.

---

### Task 8: Installable app

**Files:**
- Create: `public/manifest.webmanifest`, `public/icons/{icon.svg,icon-192.png,icon-512.png,maskable-512.png,apple-touch-icon.png}`, `resources/js/components/ConnectionBanner.tsx`
- Modify: `resources/views/app.blade.php`, `AppLayout.tsx`
- Test: `tests/Feature/PwaTest.php`, `resources/js/components/ConnectionBanner.test.tsx`

- [ ] **Step 1: Write the failing tests.** PHP: the manifest parses as JSON with `display` `standalone`, `start_url` `/`, name "Workout Tracker", `background_color` and `theme_color` `#eff9f0`, and every listed icon file exists at its stated pixel size; `/login` links to the manifest and the Apple icon. React: an `offline` event shows "No connection. Check your wifi."; an `online` event hides it.
- [ ] **Step 2: Run** both suites. Expected: FAIL.
- [ ] **Step 3: Implement.** Icon: a simple dumbbell in `#eff9f0` on `#6b4d57`, opaque background, with the maskable version inside the safe zone. Add `theme-color` tags for light and dark. A failed Inertia page load because of the network shows the same banner.
- [ ] **Step 4: Run** the tests. Expected: PASS. In Chrome's Application panel, the manifest shows no installability errors.
- [ ] **Step 5: Commit** `feat: make the app installable`.

---

### Task 9: Production container and backups

**Files:**
- Create: `Dockerfile`, `.dockerignore`, `compose.yaml`, `docker/entrypoint.sh`, `.env.production.example`, `app/Console/Commands/BackupDatabase.php`, `bin/backup.sh`
- Test: `tests/Feature/BackupDatabaseTest.php`

**Interfaces:**
- Produces: `backup:run` writes `workout-YYYYMMDD-HHMMSS.sqlite` to `config('backup.path')` (`/data/backups`). Compose service and network alias `workout`, port 80, on the external network `web`, with no published ports.

- [ ] **Step 1: Write the failing tests.** `VACUUM INTO` can't run inside a transaction, so use `DatabaseMigrations`, not `RefreshDatabase`. Assert: the snapshot opens as a SQLite database containing a logged set; files older than 14 days are deleted while newer ones and unrelated files stay; if the snapshot fails, the command exits non-zero and deletes nothing.
- [ ] **Step 2: Run** them. Expected: FAIL.
- [ ] **Step 3: Implement** `backup:run` with `VACUUM INTO`.
- [ ] **Step 4: Build the image.** Stages: Composer without dev packages, Node build, then `dunglas/frankenphp:1-php8.4` with `SERVER_NAME=:80`. No fixed platform, since the mini PC's processor is unknown. The entrypoint stops on any error and runs, in order: `backup:run` if the database exists, `migrate --force`, the exercise seeder, `optimize`, then the server. Data is in the volume at `/data`. Use `restart: unless-stopped` and a health check on `/up`. Production settings: `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, logs to stderr.
- [ ] **Step 5: Write `bin/backup.sh`** for the mini PC's cron: run `backup:run` in the container, copy the backups out to `./backups`, then `rclone copy` them to `$BACKUP_REMOTE`. It exits non-zero and prints why if any step fails or `BACKUP_REMOTE` is unset.
- [ ] **Step 6: Verify in the real container.** Build it and run it with a temporary override that publishes port 8080 and turns off the secure cookie. Create the account, log a workout, restart the container and see that the data is still there. Then do a restore: back up, add a set, stop, put the snapshot back and delete the `-wal` and `-shm` files, start, and confirm the added set is gone.
- [ ] **Step 7: Commit** `feat: add production container and backups`.

---

### Task 10: Mini PC guide and final check

**Files:**
- Create: `deploy/tunnel/compose.yaml`, `docs/mini-pc.md`
- Modify: `README.md`

- [ ] **Step 1: Add the shared tunnel.** One `cloudflare/cloudflared` service at a pinned version, using `TUNNEL_TOKEN` from its own `.env`, on the external network `web`, `restart: unless-stopped`. The guide has the owner copy it to `/srv/tunnel`, outside any project.
- [ ] **Step 2: Write the guide**, checking every Cloudflare step against its current docs. Sections:
  1. Install Docker, create the `web` network, and make Docker start at boot.
  2. Create the tunnel and start it. Home Assistant's existing setup isn't changed.
  3. Get the code onto the mini PC (a private Git repository, or `rsync` without one), fill in `.env`, generate `APP_KEY`, start, and run `account:set`.
  4. Point `workout.<domain>` at `http://workout:80`.
  5. Install on iPhone (Safari, Add to Home Screen) and Android.
  6. Set up `rclone` and the nightly cron job, and check that a copy arrived.
  7. Update, restore, and what to check when the app doesn't open.
  8. Add another project: its own folder, Compose file, volume and subdomain on the `web` network.
- [ ] **Step 3: Validate** both Compose files with `docker compose config`. Run all PHP and JavaScript tests, types and `pint --test`. Expected: all pass.
- [ ] **Step 4: Walk the whole flow** in a phone-sized browser against the production container: log in, build a workout, log it, finish, see the graph, correct a set, delete the workout, and see the history remain.
- [ ] **Step 5: Commit** `docs: add mini PC guide`.
- [ ] **Step 6: Hand over.** The owner follows the guide, installs the app through the real subdomain and logs a workout. The project isn't finished until that works.

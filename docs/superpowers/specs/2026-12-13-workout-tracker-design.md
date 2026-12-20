# Workout Tracker Design

"My call" marks something the builder side decided; the owner can overrule it. Everything else was stated or agreed by the owner.

## Intent

A personal workout tracker, used on a phone in the gym. It logs strength workouts, shows what was done last time on each exercise, and makes progression easy to see through graphs and a complete set history.

This is a completely new project. It doesn't reuse code, data or the server from the older React Native WorkoutTracker.

## Goals

- Create custom workouts from a categorized exercise list.
- Log weight and reps per set, with last time's numbers visible for each set.
- Time the whole workout automatically.
- See graphs and every previous set and rep for any exercise.
- Install on a phone as a PWA with a React interface.
- Run at home on the owner's mini PC, on a subdomain of a domain they already own, leaving room for later projects.

## Non-goals

- Offline use. The gym has wifi.
- Multiple users, public sign-up, or password reset by email.
- Per-set timers or rest timers.
- Cardio, planned cycles and deloads, notes, body weight tracking, importing old data, units other than kg.
- Changing the exercise list of a workout that is already in progress (my call for the first version).
- The calorie tracker and other later projects. They get their own designs.

## Anti-goals

- Progression that is hard to find or read. The owner's older project notes name this as Hevy's main weakness.
- Losing a set that the app showed as saved.
- One project on the mini PC being able to break another.

## Approaches

| Approach | Trade-off |
|---|---|
| **Mini PC + Cloudflare Tunnel (chosen)** | Data stays at home, no startup wait, and room for more projects. The owner is responsible for uptime, updates and backups. |
| Cloud Run + Neon Postgres | Free with little upkeep, but a wait after idling, and data sits with a third party. |
| Cloud Run + Firestore | Free and all on Google, but Laravel's normal database tools don't support it. |
| Small Google VM | All on Google, but its public IP probably costs about $3.65 a month. |

The owner first asked for free GCP hosting, then proposed the mini PC, which they already have and want to use for several projects.

## Screens

Mockups are in `.superpowers/brainstorm/637-1797192459/content/`: `exercise-history.html` (option A was chosen), `main-screens-v3.html` (final colours), and the Exercises screen in `timer-and-exercises.html`. Ignore the per-set timer in that last file; it was rejected.

Four bottom tabs: **Workouts**, **History**, **Exercises** and **Food** (see `2026-12-20-food-tracking-design.md`). Light and dark follow the phone (my call).

### Colours

The owner chose the palette `#eff9f0`, `#ddc8c4`, `#896a67`, `#6b4d57`, `#13070c`. How each is used, and the in-between shades, are my call:

| Role | Light | Dark |
|---|---|---|
| Background | `#eff9f0` | `#13070c` |
| Main text | `#13070c` | `#eff9f0` |
| Secondary text | `#6b4d57` | `#ddc8c4` |
| Cards (in-between shade) | `#e6e1da` | `#241519` |
| Borders, quiet buttons | `#ddc8c4` | `#3a2629` (in-between shade) |
| Main buttons, with `#eff9f0` text | `#6b4d57` | `#896a67` |
| Saved set row | `#ddc8c4` | `#4a3539` (in-between shade) |
| Graph line and points | `#6b4d57` | `#ddc8c4` |

Text must keep at least 4.5:1 contrast. Don't put `#896a67` text on `#ddc8c4` or `#13070c`; both fall short. The palette has no error colour, so errors use a separate red with an icon and text. Define colours once as theme variables. The older mockups' blue and green are superseded.

### Workouts (home)

- Lists workouts, the one done longest ago first. Never-done workouts come before all others (my call).
- Each shows its exercise count, when it was last done, and **Start**. Workouts can be created, edited and deleted.
- If a workout is in progress, a **Resume** banner replaces starting another. Only one can be in progress (my call).

### Logging

```
Push day                 24:16
Bench press      Last time: 12 Dec
 #   Last      kg     Reps
 1   80 x 7   [80]    [7]    (✓)
 2   80 x 6   [80]    [6]    (✓)
 [ + Add set ]
 [ Finish workout ]
```

- **Workout timer:** starts by itself when the owner taps Start, and stays visible while scrolling. It is calculated from the saved start time, so locking the phone or closing the app doesn't affect it. Finish stops it and saves the duration. There is no pause (my call).
- **Last time** means the most recent finished workout with at least one saved set of that exercise, whichever workout it was. If it was a different workout, its name is shown.
- Inputs are prefilled from the same set number last time. With no matching set, they copy the set above; with no history at all, they are blank (my call).
- Tapping ✓ saves the set to the server. It only looks saved once the server confirms. On failure, the entered values stay on screen with an error and a retry, and retrying can't create a duplicate.
- Sets can be added, skipped by not ticking them, and corrected or deleted after saving.
- Closing the app and returning restores the workout as it was saved.
- Finishing with no saved sets discards the workout after a confirmation. A workout in progress can also be discarded (my call).
- If a workout is resumed more than 4 hours after its last saved set (or after it started, if it has none), the app offers to finish it using the time of that last set, so a forgotten Finish doesn't record a 20-hour workout. With no saved sets, it offers to discard it (my call).
- Tapping an exercise name opens its history without ending the workout.

### Building a workout

- A name, plus an ordered list of exercises, each with a number of sets.
- Exercises can be reordered by dragging. An exercise can appear once per workout (my call).
- **Add exercise** opens the same categorized, searchable list as the Exercises tab.

### Exercises

- Grouped by muscle, with search and a filter per group:
  - Chest
  - Back: lats, upper back, lower back
  - Shoulders: front, side and rear
  - Arms: biceps, triceps, forearms
  - Legs: quads, hamstrings and glutes, calves
  - Core
- Each shows the best set from the last time it was done, or "Not done yet". Best means the highest est. 1RM, or the most reps when no weight was used (my call).
- Includes a built-in list of roughly 60 common exercises (my call). The owner can add their own, choosing a group and, where there is one, a subgroup. Own exercises can be renamed and archived; built-in ones can't (my call).

### Workout history

- Lists finished workouts with at least one saved set, newest first, with date, duration, and number of exercises and sets.
- Tapping one shows every exercise done that day with its sets. Skipped exercises are left out. Sets can be corrected or deleted here. Tapping an exercise opens its own history.

### Exercise history

- Graph at the top, every past session with all its sets below, newest first.
- Graph buttons: **Est. 1RM** (default), **Weight**, **Volume**. One point per finished workout, spaced by date. Tapping a point shows that day's sets.
  - Est. 1RM: highest value of `weight x (1 + reps / 30)` across the sets; for a single rep, the weight itself.
  - Weight: the heaviest set. Volume: the sum of weight x reps.
- **Bodyweight exercises:** weight is left empty, or holds only the added weight. If an exercise has never had a weight, the graph shows the most reps in a set instead. If it has both kinds, **Reps** is an extra button and the weight graphs use only weighted sets (my call).
- Past sets can be corrected or deleted here. Each session shows the workout's name and total duration (my call).

## Technical design

### Application

- One Laravel 13 app with React through Inertia, in TypeScript (my call). No separate public API.
- The fresh Laravel install currently sits in `composer/`, which the root `.gitignore` excludes entirely, so no app code would be committed. Move it to the project root, merge the ignore files, keep `.env` and `vendor/` ignored, and also ignore `.superpowers/`. Update the paths in `.idea`, or have the IDE regenerate them.
- Laravel 13 needs PHP 8.3 or newer, but the PHP on the development PC's path is 8.2.12. Develop and test in Docker, or install a newer PHP first.
- SQLite in WAL mode, with foreign keys on (my call).
- Times are stored in UTC and shown in the phone's timezone.

### Data

- **exercises:** name, muscle group, subgroup, built-in or own, archived.
- **workouts** and **workout_exercises:** name; exercise, order, number of sets.
- **sessions:** workout, name at the time, started, finished. Use a table name that doesn't clash with Laravel's own `sessions` table.
- **session_exercises:** the exercise list copied when the workout starts, so later edits to a workout don't change past or current sessions.
- **sets:** session exercise, set number, reps (whole, at least 1), weight (kg, up to two decimals, empty for bodyweight), time saved. Unique on session exercise and set number, which makes retries safe.

Deleting a workout or archiving an exercise hides it and keeps its history and graphs. An archived exercise with history stays reachable through past sessions.

Because there is one user, rows carry no owner.

### Access

- One account, created and given a new password by commands run on the mini PC. No registration page.
- The phone stays logged in. Login attempts are rate limited, using the real visitor address passed on by Cloudflare rather than the tunnel's address.
- Every page and action except login needs a login.

### PWA

- Manifest, icons and full-screen display, installable on iPhone and Android.
- No offline caching. Without a connection, the app says so plainly where it can.

### Hosting

- The mini PC runs Linux with Docker. The distribution and processor type are unknown, so images are built on the machine itself.
- **Shared tunnel:** one `cloudflared` container in its own folder and Compose file, outside any project, with its own shared Docker network.
- **Per project:** its own Compose file, data volume and subdomain. No ports are opened on the router or published to the internet.
- The tracker gets one container, on that shared network. Adding a project means starting its containers and adding a hostname to the tunnel.
- Home Assistant runs on a different PC and isn't touched.
- Containers restart after a reboot. Deploying an update runs migrations, after taking a backup.

### Backups

- A nightly consistent SQLite snapshot (not a plain copy of a live file), keeping 14 days on the mini PC.
- Each is also copied off the mini PC. The destination is configurable through a general copy tool.
- The guide covers restoring, and a restore is tested once.

## Testing

- Automated tests for last-time lookup across workouts, graph calculations including bodyweight, duplicate-safe saves, starting, resuming and finishing workouts, history surviving deletion, and access without a login.
- The builder checks the whole flow in a phone-sized browser and in the production container.
- The owner installs it on their phone through the real subdomain and logs a workout. The project isn't finished until that works.

## Deliverables

- The app, its Docker setup, the shared tunnel setup, and a step-by-step guide for the mini PC: first install, getting the code onto it, updates, restore and adding another project.
- Changes to the owner's Cloudflare account and mini PC are done by the owner following the guide.

## Left to the builder

- Charting and drag-and-drop libraries, web server image, exact tables and routes, and the exact built-in exercise list.

## The owner supplies

- The domain and subdomain name, managed in Cloudflare.
- The mini PC with Linux and Docker.
- A destination for off-machine backups.

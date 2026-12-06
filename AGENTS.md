# AGENTS.md

Guidance for anyone (human or agent) changing this repo. Language Learner is a
small, single-user Anki-style flashcard app for Jaden. Keep it small.

## Stack

- Laravel 13, SQLite, Passport (OAuth for MCP), `laravel/mcp`. Single-user app with no accounts: one shared `APP_ACCESS_KEY` gates everything. Browsers enter it once on `/access` (`RequireAccessKey`, remembered cookie), then `AuthenticateAsSingleUser` signs in the one user; the Android app sends it as a Bearer token to `/api/v1` (`AuthenticateWithAccessKey`). Empty key = no gate (local dev).
- Inertia 3 + React 19 + TypeScript + Tailwind 4 (Laravel React starter kit), Wayfinder typed routes, vite-plus (`vp`).

## Where things live

| Area               | Files                                                                                                                                                                                                       |
| ------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Decks + cards CRUD | `routes/decks.php`, `DeckController`, `CardController`, `resources/js/pages/decks/*`, `pages/cards/form.tsx`                                                                                                |
| CSV import         | `routes/import.php`, `App\Services\CsvImporter`, `CsvImportController`, `pages/decks/import.tsx`                                                                                                            |
| Review (RWKV)      | `routes/review.php`, `App\Services\Review\*`, `ReviewController`, `pages/review/show.tsx`, `rwkv-sidecar/`                                                                                                  |
| AI sections        | `routes/generation.php`, `App\Services\Generation\*`, `pages/cards/show.tsx`, `components/generated-section.tsx`                                                                                            |
| Letter quiz        | `routes/letters.php`, `App\Services\Script\*`, `App\Services\Review\Script*`, `LetterController`, `pages/letters/*`                                                                                         |
| Reading            | `routes/reading.php`, `App\Services\Reading\*`, `PassageGenerator`, `Passage*Controller`, `pages/reading/*`                                                                                                 |
| Chat               | `routes/chat.php`, `App\Services\Chat\ChatSessions`, `Chat*Controller`, `pages/chat/*`                                                                                                                      |
| Credits            | `App\Services\Credits\*`, `Settings\CreditsController`, `pages/settings/credits.tsx`, `components/credit-tick.tsx`                                                                                          |
| Access + API       | `routes/access.php`, `routes/api.php`, `AccessKey`, `RequireAccessKey`, `AuthenticateWithAccessKey`, `ReplayIdempotentRequest`, `Api\*Controller`, `Http\Resources\*`, `Requests\Api\*`, `pages/access.tsx` |
| MCP server         | `routes/ai.php`, `App\Mcp\Servers\LanguageLearnerServer`, `App\Mcp\Tools\*`                                                                                                                                 |

Web UI and MCP tools share the same services. Business rules go in the service, never duplicated in a controller or tool.

## Coding standards

1. **Readable flow.** A method reads top to bottom like the steps it performs. Early returns over nested `if`s.
2. **Meaningful helpers.** Extract a private method when it names a step (`isHeaderRow`, `remainingNewBudget`), not to shave lines. One helper with one caller is fine if the name explains something.
3. **Explicit ownership.** Every deck/card/passage lookup is scoped to the signed-in user (`$user->decks()`, `$user->passages()`, or card → deck → `user_id`). Missing or foreign records are a 404 (web) or a clear error (MCP). Each file has one owner area (table above); don't reach across areas except through a service's public methods.
4. **No speculative code.** No interfaces with one implementation, no config for values that never change, no scaffolding "for later".
5. **Mark deliberate shortcuts** with a `ponytail:` comment naming the limit and the upgrade path.
6. **Comments explain why**, not what.
7. **Target-language text** is always rendered with `<TargetText>` (or `dir="auto"`) so Arabic and other RTL scripts display correctly. Never hardcode a language; per-language behaviour lives in `LanguageRegistry`.
8. **Secrets** stay in `.env`. Never log, print or commit API keys or OAuth keys.

## UI

Before any UI change, read `DESIGN.md`.

Friendly, cartoonish, chunky: the `sticker` utility (ink border + hard offset shadow), soft bright colours (`grape`, `sunny`, `mint`, `coral`, `sky`), big buttons, Baloo Bhaijaan 2 for headings and target-language text, Nunito for body. Sentence case, no all-caps labels. Mobile first.

## Verification (no automated tests by design)

```bash
composer install
php artisan migrate:fresh --force
npm run build
npm run check          # vp lint + format check
npm run types:check    # tsc
vendor/bin/pint --test
vendor/bin/phpstan analyse
```

Then click through the app by hand. Do not add test suites or CI test jobs.

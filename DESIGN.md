# Design

Language Learner is a personal flashcard workbook, not a generic SaaS dashboard. This file records the look that already ships, the letter-quiz signature added in `feat/letter-quiz`, and the reader signature added in `feat/reading`. Read it before changing UI.

## Direction

Friendly, cartoonish, chunky. Essence: **sticker workbook pages**.

Audience: Jaden, studying Levantine Arabic (and later other languages). Every screen has one job: pick a deck, review a card, answer the next letter item, or read a passage.

## Tokens

Defined in `resources/css/app.css` (`:root`, `.dark`, `@theme`). Use these names, not raw hex or leftover palette classes like `bg-indigo-500`.

| Token      | Light     | Role                              |
| ---------- | --------- | --------------------------------- |
| ink        | `#24204a` | outlines, body text, hard shadows |
| grape      | `#7b5cff` | primary actions                   |
| sunny      | `#ffd23f` | secondary actions, celebration    |
| mint       | `#3ddc97` | success, Good, review-state       |
| coral      | `#ff6b6b` | Again, mistakes, learning-state   |
| sky        | `#4cc9f0` | Easy, new-state, accents          |
| paper      | `#ffffff` | sticker surfaces                  |
| background | `#eef4ff` | page                              |

Dark theme is already designed in `.dark` (lifted purple surfaces, lighter grape). Keep contrast at AA.

Type: **Baloo Bhaijaan 2** (`font-display`) for headings and everyday target-language text, **Nunito** (`font-sans`) for body, and **Noto Naskh Arabic** (`font-arabic` / `letter-form`) for the four positional letter forms, which need a face that ships those glyphs. Body 16px+. Target-language text uses `<TargetText>` (`dir="auto"`) and the `target-text` utility.

Spacing: 4px grid (Tailwind defaults). Radius: `1rem` (`rounded-2xl` / `rounded-3xl` on stickers). Shadow: hard ink offset (`shadow-pop`, `shadow-pop-sm`). The `sticker` utility is the card: thick ink border + offset shadow.

Copy is sentence case. No all-caps labels. Buttons say what happens.

## Layout

`AppLayout` is a chunky top bar, content in `max-w-5xl`, quiz/review columns in `max-w-2xl`. Left-aligned. Mobile first, down to 375px. Do not add a sidebar or a marketing hero.

Primary navigation in the top bar: Decks, Reading, Chat, Letters. The current section is visually marked.

## Signature moves

1. **Stickers + hard shadows** (already shipped) — the app's overall signature.
2. **Letters: the four-form strip** — a giant glyph on a sticker, with isolated / initial / medial / final shown as a family. Non-connectors visually explain why two cells match. It lives on the Letters reference chart. The quiz itself stays quiet: a "Start quiz" sticker, then one giant glyph and four chunky choices (mint for right, coral for a miss, a sky or coral progress pill for the first pass or a repeat round), then a sunny score sticker listing the missed letters.
3. **Reader: every word is a button** — the passage is large target text (`text-3xl` / `text-4xl`) in a sticker, laid out word by word so each word is tappable and can carry its romanization underneath (interlinear). Words that are already cards get a mint underline; words a generated passage introduces get a sunny highlight; everything else stays plain so the text reads cleanly. Tapping opens a sticker panel pinned to the bottom of the screen (thumb reach on phones) with the meaning and "Add to a deck".

## Motion

One feedback moment is enough (a reveal). Animate only `transform` / `opacity`, under ~300ms, ease-out, and respect `prefers-reduced-motion`.

## Changelog

- 2026-12-06: The Learn more box is one button plus one guide document. Inside it, tables and lists are quieter (thin dividers, no ink borders) so a long guide reads as a document.
- 2026-12-05: Added the /access key page. Deliberately quieter than the sticker look (soft glow, one pill input with an arrow button), since it's a doorway, not a workbook page.
- 2026-12-04: Added Chat: a scenario pane and a tutor pane side by side on desktop, switched with two tabs on a phone. Chat joins the top bar; below `sm` the logo hides so the four links and Settings fit at 375px.
- 2026-12-04: Letters is a reference chart plus the letter quiz. Removed practice words, vowel-mark and form drills, and unlock rules from the web UI and the MCP letter tools.
- 2026-12-03: Simplified the letter quiz to one "Start quiz" button: every letter once in random order, missed letters repeated until right, then a score. Removed the mode buttons, count pills, scheduler banner and rating buttons from the letter screens.
- 2026-12-03: Added Settings → Credits (balance sticker, spend box, purchase history, recent earnings) and the "+credits" tick after each review and letter-quiz rating.
- 2026-11-24: Added Reading to the top bar and the reader's tappable-word signature.
- 2026-11-22: Documented the existing sticker tokens, added the letter-quiz four-form strip as a signature move, and added Noto Naskh Arabic for those forms.

## Future ideas (not planned yet)

### Passive card trigger (approved idea, 2026-12-03)

While Jaden is working in other apps and waiting on AI builds or decisions, surface a single due review card as a notification or lightweight overlay instead of reaching for short-form video, so dead time turns into card reps.

- Zero navigation: the card appears on its own, with no opening the app or picking a deck.
- One-tap answer straight from the notification or overlay (reveal, then Again / Hard / Good / Easy).
- Scheduling stays on the server: the client only fetches the next due card and posts the rating; RWKV decides the interval.
- Likely home: the Android app (notification) and possibly a desktop overlay.
- Status: future feature idea only. Do not build yet.

### Home screen widget (approved idea, 2026-12-03)

An Android home-screen widget that shows the next due card, or a "pick up where you left off" state, and opens straight into reviewing when tapped, with no navigating through the app first.

- The app itself stays comprehensive; the widget is the zero-friction entry point, for example grinding cards between sets at the gym.
- Tapping the widget lands directly in the review session for that card or deck.
- Scheduling stays on the server (RWKV), same as the passive card trigger.
- Status: future feature idea only. Do not build yet.

### Credit economy / reward system (approved idea, 2026-12-03; core shipped 2026-12-03)

**Shipped:** `recall_before` is saved on every review log; each word or letter review pays `1 + 4 * (1 - recall_before)` credits (flat 1 when there is no recall score) into a signed `credit_ledger` (`App\Services\Credits\CreditLedger`); Settings → Credits shows the balance, the manual spend box and purchase history; review and letter-quiz screens show a small "+credits" tick. The reverse-casino techniques and the session engine below are still ideas only.

Jaden earns credits by reviewing cards and spends them on things he actually wants to buy (for example, Google AI Pro), so grinding cards feels like earning toward a real purchase rather than collecting abstract points.

- Units: plain credits with 2 decimals (shipped).
- Earning: base 1 credit per card review, plus a difficulty bonus so the value reflects effort. Easy one-shot cards (he knows the word immediately) are worth less, harder cards are worth more.
- Difficulty bonus: derived from the RWKV scheduler's recall probability (`recall_before`, 0 to 1), which the model computes before he answers, so the rating he picks can't game it. Low recall means a harder card and a bigger bonus. Example formula: `credits = 1 + k * (1 - recall_before)`; with k = 4, 95% recall earns about 1.2 credits and 40% recall earns about 3.4.
- First-ever reviews have no recall score yet and earn the flat 1 credit.
- Prerequisite (shipped): `ReviewScheduler` now persists the `recall_before` that the sidecar's `/commit` returns on each review log.
- Redemption (shipped): a simple manual subtract box on Settings → Credits, not a separate store page. He types what he's buying and the amount, and it is subtracted from the balance.
- Purchase history (shipped): every subtraction is saved to a purchase history log (what, amount, when).
- Rewards are real purchases he picks, not in-app badges.

#### Reverse casino techniques (ideas only, not to build yet)

Same psychological levers casinos use to keep people playing, flipped so the player earns credits (and learns) instead of losing money.

| Casino technique                                       | Reverse casino version                                                                                                                           |
| ------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------ |
| Variable rewards (unpredictable payouts)               | Occasional surprise bonus multipliers on a review, on top of the predictable base + difficulty credits                                           |
| Near-miss effect ("almost won")                        | Show how close he is to the next goal ("0.6 credits from Google AI Pro") and to the next streak tier, so stopping feels like quitting just short |
| Escalating small wins / every spin "pays"              | Every review pays something, with a combo multiplier that climbs during an unbroken session                                                      |
| Sensory feedback (lights, coin sounds)                 | Credit counter tick-up animation, a coin sound, and Android haptics on each answer; one feedback moment, under ~300ms, respecting reduced motion |
| Time distortion (no clocks or windows)                 | Review flows card to card with no stop screens and no clock in the session view                                                                  |
| No cash-out prompts / friction to leave                | The end-of-session screen offers "one more card" first; cashing out credits stays easy, since spending them is the reward                        |
| Ambient design (warm, immersive, chips abstract money) | The sticker-workbook look with sunny celebration accents; credits can show as dollars toward a named goal so earning feels real                  |
| Loss chasing ("win it back")                           | Comeback bonus for re-learning a lapsed card, so a miss becomes a chance to earn more                                                            |

- Status: future feature idea only. Do not build yet.

### Casino-style session engine (approved idea, 2026-12-03)

Instead of only paying out credits from the RWKV recall probability, add a session-layer engine on top that creates casino-like engagement loops for learning. Examples:

- Pop-up goals like "5 more cards to unlock this bonus".
- Combo multipliers that climb during an unbroken review session.
- Surprise bonus multipliers on random reviews.
- Near-miss goal proximity, e.g. "0.6 credits from affording Google AI Pro".
- Comeback bonus for relearning forgotten (lapsed) cards.

**Can it sit on top of the existing RWKV scheduler?** Yes. The model doesn't need rebuilding. The scheduler already answers the two questions the engine needs: which cards are due (`StudyQueue` / `ScriptStudyQueue`) and how hard each answer was (`recall_before`). The engine only reads those results and decides payouts, so recall scoring and intervals stay exactly as they are.

Sketch of the architecture:

1. **Scheduler (unchanged).** `ReviewScheduler::review()` commits the answer to the sidecar as today. The only change is persisting `recall_before` on each review log (already the credit-economy prerequisite) and returning it with the result.
2. **Review-recorded event.** After the review transaction, fire one event carrying the review log: rating, state before, lapses, `recall_before`, timestamp.
3. **Session engine (new Laravel service).** Listens to that event and owns all game state:
    - `review_sessions`: start, last answer time, current combo, cards answered. A session ends after a gap (e.g. 10 minutes idle).
    - Payout rules run in order: base 1 credit, difficulty bonus from `recall_before`, combo multiplier, random surprise multiplier, comeback bonus when the card was relearning after a lapse.
    - Goals/quests ("5 more cards to unlock") are simple rules checked after each review.
4. **Credit ledger.** One `credit_ledger` table with earn rows (review id, amount, breakdown of which rules fired) and spend rows from the Settings subtract box. The balance is the sum; purchase history is the spend rows.
5. **Clients.** The review response (web, and later the Android API) includes the payout breakdown, the combo, and any goal progress, so the UI can show the tick-up, the pop-up, and the near-miss line.

Guardrails so the game layer never corrupts the scheduler:

- The engine never writes to the sidecar or changes intervals. It is read-only toward scheduling.
- "One more card" only pulls cards that are genuinely due, or new cards within the daily limit. Forcing extra early reviews would feed the model distorted history.
- The combo should not break on Again, otherwise there's a pull to press Good on a card he forgot, which feeds the model wrong ratings. Break it on idle gaps instead.
- Avoid speed bonuses: answer time (`duration_ms`) is a model input, so rushing would skew it.

- Status: future feature idea only. Do not build yet.

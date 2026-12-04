# Language Learner

A personal, single-user Anki-style flashcard app. It works for any language. The first decks are Levantine Arabic.

- Decks and cards: create, edit, delete, and search inside a deck
- CSV import with a preview that flags errors and duplicates before anything is saved
- Spaced-repetition review scheduled by an **RWKV memory model** (the anki-rwkv "Small" model) running in a small local Python service. Again / Hard / Good / Easy, short learning steps, a daily new-card limit per deck, and the next interval shown on each button
- AI-generated card sections from the Claude API: conjugation tables, plurals, roots, example sentences and more, chosen per language
- An Arabic letter quiz: one button runs through every letter in random order, repeats the ones you missed, and gives you a score. Every answer is logged in the same RWKV review history as your words. The Letters page also has a reference chart with each letter's four positional forms and the non-connecting letters
- A reading section: paste or write a passage, or have Claude write a short graded one built on the words in your decks. Tap any word for its romanization and meaning and add it as a card in one step, toggle romanization and translation, and mark passages read
- Chat: Claude sets up a short role-play scene in your language (romanized), plays the other person, and an English tutor pane answers questions about it on the side
- Credits: every review and letter-quiz answer earns credits (more for cards you were about to forget), which you spend on real things you want from Settings → Credits
- An MCP server with OAuth, so a chatbot can manage decks, run vocabulary reviews, run letter quizzes, and hand you passages to read remotely

Stack: Laravel 13, SQLite, Inertia 3 + React 19 + TypeScript + Tailwind 4, Passport and `laravel/mcp` for the MCP server. It is a local single-user app: there is no login page, and every visit is signed in as the one user in the database.

## Setup on Windows

You need PHP 8.3+ (with the `pdo_sqlite`, `mbstring`, `intl` and `openssl` extensions), Composer and Node 22+.

```powershell
git clone https://github.com/waspflannel/language-learner.git
cd language-learner
composer install
copy .env.example .env
php artisan key:generate
New-Item -ItemType File database\database.sqlite
php artisan migrate
php artisan passport:keys
npm install
npm run build
uv run --project rwkv-sidecar python rwkv-sidecar/fetch_weights.py   # once: downloads the scheduler model
powershell -ExecutionPolicy Bypass -File scripts\start-rwkv.ps1    # starts the scheduler hidden
php artisan serve
```

The scheduler needs [uv](https://docs.astral.sh/uv/) (it installs Python and numpy for you). See [RWKV scheduler](#rwkv-scheduler) below.

Open http://127.0.0.1:8000. The app signs in automatically as the existing user (or creates a default one on a fresh database). There is no login, register, or profile page. `php artisan app:create-user you@example.com --name=Jaden` is optional if you want to set that user's email by hand.

For development with hot reload, run `composer run dev` instead of `npm run build` + `php artisan serve`.

## `.env` keys

| Key                    | What it does                                                                                                                   |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------------ |
| `APP_URL`              | The public URL of the app. OAuth/MCP metadata is built from it, so set it to the HTTPS URL the bot will use.                   |
| `APP_TIMEZONE`         | Your local timezone, for example `America/Toronto`. The daily new-card limit resets at midnight in this zone.                  |
| `ANTHROPIC_API_KEY`    | Claude API key for AI sections. Leave it empty to turn AI sections off; the rest of the app still works.                       |
| `ANTHROPIC_MODEL`      | The Claude model used for generation. Defaults to `claude-sonnet-5-5`.                                                         |
| `MCP_REDIRECT_DOMAINS` | Comma-separated callback URL prefixes OAuth clients may use, for example `https://grok.com`. Empty allows any (see MCP below). |

Never commit `.env`.

## Importing a CSV

Open a deck and click **Import CSV**. Upload a file or paste rows:

```csv
word,romanized,translation,part_of_speech
بيت,beit,house,noun
كتب,katab,to write,verb
"منيح",mnee7,"good, fine",adjective
```

- Columns are `word, romanized, translation`, plus an optional fourth `part_of_speech` (noun, verb, adjective, adverb, phrase or other).
- The header row is optional.
- Files must be UTF-8. In Excel, use **Save As → CSV UTF-8**. A UTF-8 byte-order mark is fine, and UTF-16 files are converted.
- **Preview** shows every row as ready, duplicate (the word is already in the deck or earlier in the file) or error (with the reason). **Import** saves only the ready rows.

## Reviewing

**Study** on a deck shows due learning cards first, then due reviews, then new cards up to the deck's daily new-card limit. Keys: <kbd>Space</kbd> shows the answer, and <kbd>1</kbd>–<kbd>4</kbd> rate it Again / Hard / Good / Easy. New cards go through learning steps of 1m and 10m, a lapse goes through a 10m relearning step, and every other interval comes from the RWKV model at your desired retention (Settings → Study, 90% by default). The time you take to answer is recorded, because the model uses it.

## Letter quiz

Open **Letters** in the top bar. The alphabet grid is a reference chart: tap a letter to see its four forms (isolated, initial, medial, final). Non-connecting letters (ا د ذ ر ز و) have no distinct initial or medial form.

**Letter quiz** opens the quiz; **Start quiz** begins it. Every letter shows once, in random order, with four choices to pick from, each a letter name and its sound such as "Ayn (3)" or "Haa (7, heavy h)" (click or keys A–D). You see right or wrong straight away and it moves on. After the last letter, the ones you missed come back in a repeat round, and again until you get each one right. Then you get your score: letters right first time out of the total, and which ones you missed.

Each answer is logged through the RWKV scheduler like a vocabulary review: a right pick counts as Good, a miss as Again. There is no separate rating step. The MCP `get-due-letters` tool is the same letters-only quiz, with a daily budget of 8 new letters. The web quiz introduces every letter at once, so the day of your first quiz uses up that budget and MCP adds no new letters until the next day.

Letter data is static (no seeder). After pulling this change, run `php artisan migrate` so the `script_reviews` tables exist.

## Reading

Open **Reading** in the top bar.

- **Write** pastes or types a passage (any language, up to 8000 characters). Tick **Gloss with AI** to have Claude romanize and translate every word in one call; untick it and only words that are already cards show a meaning. You can gloss later from the reader.
- **Generate** asks Claude for a short passage (60–120 words) on a topic, at beginner or intermediate level. It uses mostly words from your decks in that language, adds 5 to 8 new ones (highlighted), and comes back already glossed. Pick a deck to build on that deck first.
- In the reader, tap a word to see its romanization and meaning. Words that are already cards are underlined in mint. **Add to a deck** files the word as a card in a deck of the same language (a word already in that deck is skipped). **Romanization** shows each word's reading under it; **Translation** shows the whole passage in English. **Mark as read** when you finish.

Matching words to cards ignores vowel marks and tatweel, but it is an exact match otherwise: a word with a prefix like ال or و does not match the bare card. Text only, no audio.

After pulling this change, run `php artisan migrate` so the `passages` table exists. Generate and gloss need `ANTHROPIC_API_KEY`.

## Chat

Open **Chat** in the top bar. Pick a language and level, optionally a situation, and **Start chat**. Claude writes a short scene and the other person's first line. Reply in the **Scenario** pane; ask the **Tutor** pane anything in English (what a word means, how to say something). Target-language text is romanized only. A message is saved only once the AI answers; if a call fails, your text stays in the box with **Try again**. Each chat holds up to 200 messages.

After pulling this change, run `php artisan migrate` so the `chat_sessions` and `chat_messages` tables exist. Chat needs `ANTHROPIC_API_KEY`.

## Credits

Every rating you give on a word card, and every letter-quiz answer, earns credits: `1 + 4 × (1 − recall)`, where recall is the RWKV model's chance (0 to 1) that you remembered the item, computed before you answered, so the rating you pick can't change it. A card at 95% recall pays about 1.20 and one at 40% about 3.40. An item's first-ever review, or a review while the scheduler is down, pays a flat 1. A small "+credits" tick shows after each rating or letter answer, and the MCP `submit-review` / `submit-letter-review` tools return `credits_earned`.

**Settings → Credits** shows your balance, a box to spend credits (what you're buying and how many; you can't spend more than you have), your purchase history and your latest earnings.

Credits live in one `credit_ledger` table: earn rows are positive, spend rows negative, and the balance is the sum. Earned credits stay earned after `app:reset-scheduling --wipe-history`.

After pulling this change, run `php artisan migrate` so the `credit_ledger` table and the `recall_before` columns exist. Reviews made before it earn nothing retroactively.

## AI sections

On a card's page, pick one or more sections and click **Generate**. Each result is saved, so it is generated once; **Regenerate** replaces it. Which sections you can pick depends on the deck's language and the card's part of speech (`app/Services/Generation/LanguageRegistry.php`):

- **Levantine Arabic**: Levantine verb conjugation (b- present, bare present, رح future, past, imperative, plus the MSA form when it differs), broken plurals, gender and dual, adjective forms, 3-letter root and related words, example sentences, common phrases, usage notes.
- **Modern Standard Arabic** and **Spanish**: their own versions of the same kinds of sections.
- **Any other language**: a generic set (conjugation, plurals, adjective forms and related words where the language has them, plus examples, phrases and usage notes).

To add a language, add one entry to `LanguageRegistry`.

## Connecting the MCP server (Grok Bot or any MCP client)

- **MCP URL:** `https://<your-host>/mcp` (Streamable HTTP, OAuth 2.1 with PKCE)
- **Scope:** `mcp:use`

1. The app has to be reachable over HTTPS from the bot, for example through a Cloudflare Tunnel or ngrok pointed at `php artisan serve`. Set `APP_URL` to that HTTPS URL. Behind a proxy, also trust it (`$middleware->trustProxies(at: '*')` in `bootstrap/app.php`).
2. Run `php artisan passport:keys` once, if you haven't already.
3. In the bot, add a remote MCP server with the URL above. The bot discovers everything else by itself:
    - `/.well-known/oauth-protected-resource` and `/.well-known/oauth-authorization-server` (metadata)
    - `POST /oauth/register` (dynamic client registration)
    - `/oauth/authorize` (consent) and `POST /oauth/token`
4. A browser window opens on the app. Log in if asked, check that the client name and the redirect host on the consent screen are what you expect, then click **Approve**.
5. Done. Access tokens last 1 day and refresh tokens 30 days; the bot refreshes them itself.

Once you know the bot's callback domain, set `MCP_REDIRECT_DOMAINS` so no other client can register.

### MCP tools

| Tool                   | What it does                                                                     |
| ---------------------- | -------------------------------------------------------------------------------- |
| `list-decks`           | Your decks, with card counts and what is due now                                 |
| `create-deck`          | Create a deck (name, language, optional description and new cards per day)       |
| `search-cards`         | List or search cards in a deck                                                   |
| `add-cards`            | Add one or more cards; duplicate words are skipped and reported                  |
| `update-card`          | Change a card's word, romanization, translation or part of speech                |
| `delete-card`          | Delete a card                                                                    |
| `import-csv`           | Import CSV text into a deck; returns counts and the rows with errors             |
| `get-due-cards`        | Cards due now, with the next interval for each rating                            |
| `submit-review`        | Rate a card again / hard / good / easy (or 1–4); returns the credits it earned   |
| `generate-section`     | Generate an AI section for a card                                                |
| `get-card`             | A card with its scheduling state, generated sections and available section types |
| `deck-stats`           | Totals, counts by state, due counts and recent review activity                   |
| `list-script`          | Alphabet and extra signs for a language, plus your progress                      |
| `get-due-letters`      | Letters due now (modes: mixed or letters; both are letters only)                 |
| `submit-letter-review` | Rate a letter-quiz item again / hard / good / easy (or 1-4); returns credits     |
| `list-passages`        | Your reading passages, with read state and how many words are not cards yet      |
| `create-passage`       | Save a passage someone wrote; `gloss: true` romanizes and translates each word   |
| `generate-passage`     | Have the AI write a graded passage built on your cards, already glossed          |
| `get-passage`          | A passage in full: body, romanization, translation, and its word tokens          |
| `gloss-passage`        | Romanize and translate every word of a saved passage                             |
| `add-passage-word`     | Add a word from a passage as a card (by token index or text); skips duplicates   |
| `mark-passage-read`    | Mark a passage read                                                              |

## RWKV scheduler

Scheduling runs in `rwkv-sidecar/`, a small Python + numpy HTTP service on `127.0.0.1:8765` (localhost only). It replays your whole review history (words and letters together) through the RWKV model and answers "what interval does this rating give?". Laravel stays the source of truth: the service only keeps a cache in memory and rebuilds it from the database whenever it restarts.

- **Model:** `rwkv-small-two-head` from the [anki-rwkv release `rwkv-family-2026-11-13`](https://github.com/JSchoreels/anki-rwkv/releases/tag/rwkv-family-2026-11-13). `fetch_weights.py` downloads it, checks its SHA-256 and unpacks it into `storage/rwkv/model` (gitignored). **The weights are for personal use only** (see `storage/rwkv/model/WEIGHTS-NOTICE.md`), so never commit or redistribute them.
- **Start / stop on Windows:** `scripts\start-rwkv.ps1` (hidden, logs in `storage\rwkv\sidecar.log`) and `scripts\stop-rwkv.ps1`. Or run it in a terminal with `composer rwkv`.
- **Status:** Settings → Study shows whether the scheduler is reachable.
- **If it is down:** reviewing still works. Learning steps don't need the model. A card that would get a model interval comes back in 1 day instead and is marked as waiting. Study pages show a banner, and the waiting cards get their real interval as soon as the scheduler answers again.
- **Self-checks:** `uv run --project rwkv-sidecar python rwkv-sidecar/check_features.py` (input features match the model's test vectors) and `uv run --project rwkv-sidecar python storage/rwkv/model/testvectors/check_testvectors.py --rows 400 --no-parallel` (the model itself).

### Reset scheduling

```powershell
php artisan app:reset-scheduling                  # every card and letter back to new, review history kept
php artisan app:reset-scheduling --wipe-history   # same, and delete all review logs too
```

Both ask for confirmation (`--force` skips it). Keeping the history is better: the model reads it, so even reset cards start from what it already knows about you.

## Checks

There are no automated tests by design. Before pushing:

```bash
npm run build && npm run check && npm run types:check
vendor/bin/pint --test && vendor/bin/phpstan analyse
```

See `AGENTS.md` for coding standards.

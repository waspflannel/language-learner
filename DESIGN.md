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

Primary navigation in the top bar: Decks, Reading, Letters. The current section is visually marked.

## Signature moves

1. **Stickers + hard shadows** (already shipped) — the app's overall signature.
2. **Letter quiz: the four-form strip** — a giant glyph on a sticker, with isolated / initial / medial / final shown as a family. Non-connectors visually explain why two cells match. Everything else on the quiz stays quiet.
3. **Reader: every word is a button** — the passage is large target text (`text-3xl` / `text-4xl`) in a sticker, laid out word by word so each word is tappable and can carry its romanization underneath (interlinear). Words that are already cards get a mint underline; words a generated passage introduces get a sunny highlight; everything else stays plain so the text reads cleanly. Tapping opens a sticker panel pinned to the bottom of the screen (thumb reach on phones) with the meaning and "Add to a deck".

## Motion

One feedback moment is enough (a reveal). Animate only `transform` / `opacity`, under ~300ms, ease-out, and respect `prefers-reduced-motion`.

## Changelog

- 2026-11-24: Added Reading to the top bar and the reader's tappable-word signature.
- 2026-11-22: Documented the existing sticker tokens, added the letter-quiz four-form strip as a signature move, and added Noto Naskh Arabic for those forms.

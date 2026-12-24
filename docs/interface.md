# Interface guide

One stylesheet, one script, shared components and templates. Design each screen in Arabic first, then check English.

## Where things are

| Part | File |
|---|---|
| Colours, type sizes, spacing, components | `public/assets/app.css` (tokens at the top) |
| Photos, drafts, sending with progress, steps, saved pages | `public/assets/app.js` |
| Page shell: header, tabs, footer | `app/layout.php`, `app/menu.php` |
| Shared components: trust labels, crop and photo pickers, rows, empty states, field errors | `app/ui.php` |
| Screens | `app/views/*.php`, drawn with `view('name', [...])` |
| One plant record, care tasks, merging old lists | `app/plants.php` |

## Rules

- Use the six type sizes and the named colours. Green is for actions; terracotta is for prices and warnings.
- Every control is at least 44 px tall. Nothing is smaller than 13 px, except the count on the bell.
- Show where advice comes from with `trust('ai' | 'member' | 'draft' | 'expert')`. Do not invent other labels.
- Use `plural()` for counts, because Arabic has several plural forms. Use digits 0–9 in both languages.
- Name the field when validation fails: `$err['title'] = …` with `fattr()` and `ferr()`.
- Photo forms use `photo_picker()`, `collect_photos()` and `claim_photos()`, so an error never loses a photo.
- No inline scripts: the security policy blocks `onclick` and `onchange`. Use `data-confirm` and `data-autosubmit`.
- Never show pesticide doses or fertiliser amounts.

## One plant record (schema 6)

`garden_plants` is the only plant list. The first request after release copies entries from the older lists:

- Care calendar entries are copied when that crop is not in the garden inventory. If it is, the grower is asked on My plants whether they are the same.
- Crops ticked in My crops become plants whose quantity is not set.
- `care_trees` and `my_crops` are kept and no longer written to.

A code rollback is safe: only tables and columns were added. Plants added after the release will not appear in the old Care calendar.
Back up the database before the first release that contains this change.

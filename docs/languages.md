# Languages in Bidar

The language picker saves a browser preference and updates the member’s language when signed in. The greeting uses a display spelling of the first name. Account names and member content remain as entered. Urdu and Arabic use right-to-left layout.

## Adding a label

Use `L($arabic, $english)` for a static label or an existing key from `t()`. Use `sprintf` after translation to insert values. Add the exact English source as a key in the appropriate file directly under `app/translations`. The three entries are Bengali, Hindi and Urdu in that order. Preserve spaces and formatting tokens. The source is the fallback when a label changes. Keep names, IDs, URLs and user-provided instructions outside translation keys.

The hand-edited catalogs take priority over the larger offline translation catalogs. The latter are divided by language and the low three bits of the English source CRC32 for smaller diffs. The site makes no requests to a translation provider for these lookups. Draft translations were generated locally with [IndicTrans2 by Gala et al.](https://github.com/AI4Bharat/IndicTrans2) using its [English to Indic model](https://huggingface.co/ai4bharat/indictrans2-en-indic-dist-200M). A reviewer can override a draft in a hand-edited file without replacing the base catalog. Technical guidance also exposes its English text for comparison. New editorial content falls back to the supplied text until a translation is added.

Use single-quoted static labels with `say(ar, en)` or `tr(en, ar)` in the browser. Run `php bin/locale-assets.php` from the checkout after editing those labels or the location catalog. Commit the resulting three browser catalogs. Language and greeting tests run with the garden contract in CI.

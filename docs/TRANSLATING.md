# Translating Family Fun

Family Fun ships in English. Every word the platform shows, on family pages,
in page scripts and on the steward screens, comes from the translation files
in `lang/`. Adding a language means adding one folder of files. No code
changes.

## Add a language

1. **Pick the language code.** Use the short code browsers use: `fr` for
   French, `yo` for Yoruba, `pt-BR` for Brazilian Portuguese. The folder name
   is the code.
2. **Copy the English folder.** Copy `lang/en/` to `lang/{code}/`, for
   example `lang/fr/`.
3. **Name the language in itself.** In `lang/fr/common.php`, set
   `'language' => 'Français'`. The language picker shows this name.
4. **Translate the values, never the keys.** In every file, change only the
   text on the right of `=>`:

   ```php
   'nav' => [
       'home' => 'Accueil',   // the key 'home' stays as it is
   ```

5. **Keep the placeholders.** A word that starts with a colon is filled in by
   the platform: `:name`, `:count`, `:family`, `:time`. Keep it exactly,
   anywhere in your sentence:

   ```php
   'greeting' => ['morning' => 'Bonjour, :name'],
   ```

6. **Keep the plural choices.** Lines with `|` choose a wording by number.
   Keep the parts in braces and brackets, and translate each wording. Add or
   remove parts to suit the language's own plural rules:

   ```php
   'places' => '{1} un endroit|[2,*] :count endroits',
   ```

7. **Date and time formats.** Each `format` list (for example in
   `nights.php`) holds date patterns, not words. Change them to the order
   your language writes dates in (the letters are
   [Carbon's isoFormat tokens](https://carbon.nesbot.com/docs/#api-localization)),
   but do not translate the letters. Month and day names, "3 minutes ago" and
   number separators come from the date and number libraries, which already
   speak most languages.
8. **Steward screens.** The steward screens use Filament, which brings its
   own translations for many languages. Our own labels on those screens are
   in the same `lang/{code}/` files as everything else.
9. **Laravel's messages.** Form errors such as "The name field is required"
   come from Laravel. To translate them, run
   `php artisan lang:publish` once and translate `lang/{code}/validation.php`.
10. **Check it.** Run the tests (below). Then open any page with
    `?lang={code}` at the end of the address, for example
    `https://family.example/home?lang=fr`, and look around.

As soon as a second folder exists, a language picker appears at the foot of
every page. Each browser remembers the language chosen on it (in a cookie
called `ff_lang`), so a grandparent's tablet can speak one language and a
grandchild's phone another. Browsers that have not chosen use the install's
own language, `APP_LOCALE` in the environment (English by default).

## What is not translated

- The family's own words: names, homes, quizzes, articles and notes.
- Scripture (the King James Version) and the sermon quotes, which are always
  shown exactly as they are in their source.
- The classic games in `public/classic/`, which are kept as the
  self-contained pages they are (see `docs/BUILD-PLAN.md`).

## Testing without a second language: the pseudo-locale

The pseudo-locale, `en-XA`, is English made strange on purpose. Every string
is accented, wrapped in `⟦ ⟧` and made 40% longer:

> ⟦Ĝööð ɱöŕñíñĝ, :name ~~~~~⟧

Any word on a page *without* the marks did not come from the translation
files and would stay in English in every language. Any page that breaks or
cuts words off with the longer text would break in a wordier language too.

- Open any page with `?lang=en-XA` to see it. It is never offered in the
  picker. Set `FF_PSEUDO_LOCALE=false` to turn it off entirely.
- `tests/Feature/PseudoLocaleTest.php` opens every page of the platform,
  family pages and steward screens, in the pseudo-locale and fails on any
  word that is neither marked nor the family's own data.
- `tests/Browser/offline.spec.js` does the same in a browser after the page
  scripts have run, at 360 px wide, and fails on any page that scrolls
  sideways or cuts off a button's or heading's words.
- `tests/Feature/TranslationCheckTest.php` reads the Blade templates and
  page scripts and fails on hard-coded text.

## For developers: adding words

- In Blade: `{{ __('file.key') }}`, or `trans_choice('file.key', $n)` for
  plurals. Add the English line to `lang/en/file.php`.
- In page scripts: never write words in the script. Pass them in the page's
  JSON data block from a translation file and read them from there (see
  `public/app/shell.js` and `resources/views/layouts/app.blade.php`). For
  plurals use `FF.choice()`; for dates, times and numbers use the browser's
  `Intl` with `document.documentElement.lang`.
- Numbers in PHP: `Illuminate\Support\Number::format()`, which follows the
  page's language.

<?php

// Languages (Milestone 12). A language is installed when lang/{code}/ holds
// its translation files (docs/TRANSLATING.md). The pseudo-locale is a test
// language made on the fly from English: every string accented, marked with
// ⟦ ⟧ and made 40% longer, so a missed string or a layout that breaks with
// longer words shows at once. It is never offered in the language picker; it
// is chosen only by opening a page with ?lang=en-XA.
return [
    // The install's own language, for browsers that have not chosen one.
    'default' => env('APP_LOCALE', 'en'),
    'pseudo' => (bool) env('FF_PSEUDO_LOCALE', true),
    'pseudo_code' => 'en-XA',
    // How long a browser remembers the language chosen on it.
    'cookie' => 'ff_lang',
    'cookie_days' => 400,
];

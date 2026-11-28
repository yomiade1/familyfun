<?php

/*
 * Every user-facing word goes through the translation files (lang/), never
 * straight into a Blade file or a page script. This test reads the Blade
 * files and the family-facing scripts and fails on text that is not.
 */

/** Returns the hard-coded text found in one Blade template. */
function hardCodedInBlade(string $blade): array
{
    $found = [];

    // Inline scripts: check their string literals like any page script.
    preg_match_all('#<script\b(?![^>]*application/json)[^>]*>(.*?)</script>#is', $blade, $scripts);
    foreach ($scripts[1] as $js) {
        $found = [...$found, ...hardCodedInScript($js)];
    }

    $html = preg_replace([
        '/\{\{--.*?--\}\}/s',                  // Blade comments
        '/<!--.*?-->/s',                        // HTML comments
        '/@php\b.*?@endphp/s',                  // PHP blocks
        '#<script\b.*?</script>#is',            // scripts (checked above)
        '#<style\b.*?</style>#is',
        '#<svg\b.*?</svg>#is',                  // pictures; decorative and aria-hidden
        '/\{\{.*?\}\}/s', '/\{!!.*?!!\}/s',     // echoes: translated values
    ], ' ', $blade);
    // Blade directives, with their arguments (nested brackets allowed).
    $html = preg_replace('/@[a-zA-Z]+(\s*\((?:[^()]|(?1))*\))?/', ' ', $html);

    // Attributes people read or hear.
    preg_match_all('/\b(aria-label|placeholder|title|alt|content|label)\s*=\s*"([^"]*)"/i', $html, $attrs, PREG_SET_ORDER);
    foreach ($attrs as [$all, $name, $value]) {
        if (strtolower($name) === 'content' && ! preg_match('/name="description"/', $html)) {
            continue;
        }
        if (preg_match('/[A-Za-z]{2,}/', $value) && ! preg_match('/^(width=|light dark|#)/', $value)) {
            $found[] = "{$name}=\"{$value}\"";
        }
    }

    // Text between tags.
    $text = preg_replace('/<[^>]*>/', "\n", $html);
    foreach (preg_split('/\n+/', $text) as $line) {
        $line = trim(html_entity_decode($line));
        if (preg_match('/[A-Za-z]{2,}/', $line)) {
            $found[] = $line;
        }
    }

    return $found;
}

/** Returns string literals in a script that read like words for people. */
function hardCodedInScript(string $js): array
{
    $js = preg_replace(['#/\*.*?\*/#s', '#(?<![:\'"])//[^\n]*#'], ' ', $js);
    preg_match_all('/([\'"`])((?:\\\\.|(?!\1).)*)\1/s', $js, $m);

    return array_values(array_filter($m[2], fn (string $s) => preg_match('/[A-Za-z]{2,}[,.!?]?\s+[A-Za-z]{2,}/', $s)
        && ! preg_match('/^(use strict$|prefers-|\(prefers)/', $s)));
}

it('finds hard-coded text, so the check itself works', function () {
    expect(hardCodedInBlade('<p>Hello there</p>'))->toBe(['Hello there'])
        ->and(hardCodedInBlade('<p>{{ __(\'a.b\') }}</p>'))->toBe([])
        ->and(hardCodedInBlade('<button aria-label="Close it">x</button>'))->toBe(['aria-label="Close it"'])
        ->and(hardCodedInBlade('@if ($a) Welcome home @endif'))->toBe(['Welcome home'])
        ->and(hardCodedInBlade("<script>toast('Data saver on');</script>"))->toBe(['Data saver on'])
        ->and(hardCodedInScript("el.textContent = t('liteOn');"))->toBe([]);
});

it('has no hard-coded user-facing text in any Blade file', function () {
    $problems = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views')));
    foreach ($files as $file) {
        if (str_ends_with($file->getFilename(), '.blade.php')) {
            foreach (hardCodedInBlade(file_get_contents($file->getPathname())) as $text) {
                $problems[] = str_replace(resource_path('views').'/', '', $file->getPathname()).': '.$text;
            }
        }
    }

    expect($problems)->toBe([]);
});

it('has no hard-coded user-facing text in the platform scripts', function () {
    $problems = [];
    foreach (glob(public_path('app/*.js')) as $file) {
        foreach (hardCodedInScript(file_get_contents($file)) as $text) {
            $problems[] = basename($file).': '.$text;
        }
    }

    expect($problems)->toBe([]);
});

it('has every translation key used in the views', function () {
    $missing = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views')));
    foreach ($files as $file) {
        if (! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }
        preg_match_all("/__\\('([a-z_]+\\.[a-z0-9_.-]+)'/", file_get_contents($file->getPathname()), $m);
        foreach ($m[1] as $key) {
            if (! trans()->has($key)) {
                $missing[] = $key;
            }
        }
    }

    expect($missing)->toBe([]);
});

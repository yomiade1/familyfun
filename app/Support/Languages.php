<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The languages installed on this install: one folder each in lang/, named
 * by its language code (lang/en, lang/fr, ...), holding the same files as
 * lang/en. Each names itself in common.language. The picker appears only
 * when more than one is installed (docs/TRANSLATING.md).
 */
class Languages
{
    /** @var array<string, string>|null */
    private ?array $installed = null;

    /** @return array<string, string> Language code => its own name for itself, English first. */
    public function installed(): array
    {
        if ($this->installed !== null) {
            return $this->installed;
        }
        $found = [];
        foreach (glob(lang_path('*'), GLOB_ONLYDIR) ?: [] as $dir) {
            $code = basename($dir);
            if ($code === 'vendor' || ! preg_match('/^[a-z]{2,3}([_-][A-Za-z0-9]{2,8})*$/', $code) || ! is_file("$dir/common.php")) {
                continue;
            }
            $file = require "$dir/common.php";
            $found[$code] = is_array($file) && is_string($file['language'] ?? null) && $file['language'] !== '' ? $file['language'] : $code;
        }
        uksort($found, fn (string $a, string $b) => [$a !== 'en', $a] <=> [$b !== 'en', $b]);

        return $this->installed = $found;
    }

    /** True when there is a choice to make, so the picker is shown. */
    public function hasChoice(): bool
    {
        return count($this->installed()) > 1;
    }

    public function pseudo(): string
    {
        return (string) config('languages.pseudo_code');
    }

    /** True for an installed language, and for the pseudo-locale where it is allowed. */
    public function supports(?string $code): bool
    {
        if ($code === null || $code === '') {
            return false;
        }
        if ($code === $this->pseudo()) {
            return (bool) config('languages.pseudo');
        }

        return array_key_exists($code, $this->installed());
    }

    /** The language for this request: the one chosen on this browser, else the install's own. */
    public function forRequest(Request $request): string
    {
        $chosen = $request->cookies->get((string) config('languages.cookie'));

        return is_string($chosen) && $this->supports($chosen) ? $chosen : (string) config('languages.default');
    }
}

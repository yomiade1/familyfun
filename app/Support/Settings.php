<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The family's settings, typed and cached.
 *
 * Values are kept as JSON in the `settings` table. Every read comes from one
 * cached array, which is forgotten on every write, so a change made on the
 * steward screens shows on every page at the next load.
 */
class Settings
{
    public const CACHE_KEY = 'familyfun.settings.v1';

    /** @var array<string, mixed> Every known key and its default. */
    public const DEFAULTS = [
        'family_name' => null,
        'accent' => 'sunrise',
        'timezone' => 'UTC',
        'data_saver_default' => false,
        'setup_complete' => false,
        // Milestone 5: family-written Bible and Message packs wait for a
        // steward when on; and the state of the installed sermon text.
        'approval_required' => false,
        'sermon_text' => null,
        // Milestone 8: the league (players, houses, badges) is shown to the
        // family. A steward can hide it for families who would rather not
        // rank children.
        'league_shown' => true,
        // Milestone 9: the ready-made phrases children choose from for notes
        // in the Village, as a list of {key, text}. Null: the phrases in
        // lang/en/village.php.
        'village_phrases' => null,
        // Milestone 13: demo mode. Null when off; when on, the ids of every
        // row the sample family added, by table, so they can all be removed.
        'demo' => null,
    ];

    /** @var array<string, mixed>|null */
    private ?array $loaded = null;

    public function familyName(): string
    {
        $name = trim((string) $this->get('family_name'));

        return $name !== '' ? $name : __('common.default_family');
    }

    /** True when a family name has been set (not the placeholder). */
    public function hasFamilyName(): bool
    {
        return trim((string) $this->get('family_name')) !== '';
    }

    public function accent(): string
    {
        $accent = (string) $this->get('accent');

        return self::isAccent($accent) ? $accent : self::DEFAULTS['accent'];
    }

    /** The accent's main colour, for Filament. */
    public function accentColour(): string
    {
        return config('familyfun.accents.'.$this->accent())[0];
    }

    public function timezone(): string
    {
        $tz = (string) $this->get('timezone');

        return self::isTimezone($tz) ? $tz : self::DEFAULTS['timezone'];
    }

    public function dataSaverDefault(): bool
    {
        return (bool) $this->get('data_saver_default');
    }

    /** True when family-written Bible and Message packs wait for a steward's approval. */
    public function approvalRequired(): bool
    {
        return (bool) $this->get('approval_required');
    }

    /** True unless a steward has hidden the league. */
    public function leagueShown(): bool
    {
        return (bool) $this->get('league_shown');
    }

    /**
     * The installed sermon text: state (installing, installed, failed),
     * counts, source and time; null when it has never been installed.
     *
     * @return array<string, mixed>|null
     */
    public function sermonText(): ?array
    {
        $value = $this->get('sermon_text');

        return is_array($value) ? $value : null;
    }

    /** @return array<string, list<int>>|null the rows demo mode added, or null when it is off */
    public function demo(): ?array
    {
        $demo = $this->get('demo');

        return is_array($demo) ? $demo : null;
    }

    public function setupComplete(): bool
    {
        return (bool) $this->get('setup_complete');
    }

    /** @param  array<string, mixed>  $values */
    public function set(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, self::DEFAULTS)) {
                throw new InvalidArgumentException("Unknown setting [{$key}].");
            }
        }

        DB::transaction(function () use ($values) {
            foreach ($values as $key => $value) {
                Setting::query()->updateOrCreate(['key' => $key], ['value' => json_encode($value)]);
            }
        });

        $this->flush();
    }

    public function flush(): void
    {
        $this->loaded = null;
        Cache::forget(self::CACHE_KEY);
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->loaded ??= array_replace(self::DEFAULTS, Cache::rememberForever(
            self::CACHE_KEY,
            fn () => Setting::query()->pluck('value', 'key')
                ->map(fn ($v) => json_decode((string) $v, true))
                ->only(array_keys(self::DEFAULTS))
                ->all(),
        ));
    }

    public function get(string $key): mixed
    {
        return $this->all()[$key] ?? null;
    }

    public static function isAccent(string $accent): bool
    {
        return array_key_exists($accent, config('familyfun.accents'));
    }

    public static function isTimezone(string $tz): bool
    {
        return in_array($tz, timezone_identifiers_list(), true);
    }
}

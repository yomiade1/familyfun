<?php

namespace App\Support;

use App\Models\LiveGame;
use App\Models\LivePlayer;
use App\Models\Note;
use App\Models\Pack;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;

/**
 * "Family moments" on Home, built from what really happened: live games won
 * quizzes the family made, and badges earned (Milestone 8, while the league
 * is shown), and notes left in the Village (Milestone 9; who left one, and
 * at which home, never its words).
 *
 * Live games are kept for 24 hours after they finish (Milestone 6), so a win
 * shows for a day.
 */
class Moments
{
    /** How far back new quizzes are shown, in days. */
    public const DAYS = 30;

    /**
     * @return Collection<int, array{avatar: string, text: string, at: Carbon}>
     */
    public function recent(int $limit = 6): Collection
    {
        $badges = app(Settings::class)->leagueShown() ? $this->badges() : collect();

        return $this->wins()->concat($this->newPacks())->concat($badges)->concat($this->notes())
            ->sortByDesc(fn (array $m) => $m['at']->getTimestamp())
            ->take($limit)->values();
    }

    /** Finished live games played to the end by two or more, and who won. */
    private function wins(): Collection
    {
        return LiveGame::query()->with('pack')->where('state', LiveGame::FINISHED)->whereNotNull('finished_at')
            ->latest('finished_at')->limit(20)->get()
            ->filter(fn (LiveGame $g) => count($g->question_ids) > 0 && $g->question_index >= count($g->question_ids) - 1)
            ->map(function (LiveGame $game) {
                $players = LivePlayer::query()->with('person')->where('live_game_id', $game->id)
                    ->orderByDesc('score')->orderBy('id')->get();
                $top = $players->first();
                if ($players->count() < 2 || ! $top || $top->score <= 0 || ! $top->person || ! $game->pack) {
                    return null;
                }

                return [
                    'avatar' => $top->person->avatarEmoji(),
                    'text' => __('nights.moments.won_with', ['name' => $top->person->name, 'title' => $game->pack->title, 'points' => Number::format($top->score)]),
                    'at' => $game->finished_at,
                ];
            })->filter()->values();
    }

    /**
     * Badges earned lately (Milestone 8), by people still in the family.
     * Not shown while a steward has hidden the league.
     */
    private function badges(): Collection
    {
        return DB::table('badge_person')
            ->join('badges', 'badges.id', '=', 'badge_person.badge_id')
            ->join('people', 'people.id', '=', 'badge_person.person_id')
            ->where('people.active', true)
            ->where('badge_person.awarded_at', '>=', now()->subDays(self::DAYS))
            ->orderByDesc('badge_person.awarded_at')->limit(10)
            ->get(['people.name', 'people.avatar', 'badges.key', 'badge_person.awarded_at'])
            ->map(fn ($row) => [
                'avatar' => config('familyfun.avatars.'.$row->avatar, '🙂'),
                'text' => __('league.moment', ['name' => $row->name, 'badge' => __("league.badges.{$row->key}.name")]),
                'at' => Carbon::parse($row->awarded_at),
            ]);
    }

    /** Notes left in the Village lately: who left one and at which home, not what it says. */
    private function notes(): Collection
    {
        return Note::query()->with(['from', 'home'])->where('kind', Note::NOTE)
            ->where('created_at', '>=', now()->subDays(self::DAYS))
            ->whereHas('from', fn ($q) => $q->where('active', true))
            ->whereHas('home', fn ($q) => $q->where('active', true))
            ->latest('created_at')->limit(10)->get()
            ->map(fn (Note $note) => [
                'avatar' => $note->from->avatarEmoji(),
                'text' => __('village.moment', ['name' => $note->from->name, 'home' => $note->home->name]),
                'at' => $note->created_at,
            ]);
    }

    /** Quizzes written by the family and published lately, that this person can see. */
    private function newPacks(): Collection
    {
        return Pack::query()->with('author')->published()->where('origin', 'family')
            ->whereNotNull('approved_at')->where('approved_at', '>=', now()->subDays(self::DAYS))
            ->latest('approved_at')->limit(10)->get()
            ->map(fn (Pack $pack) => [
                'avatar' => $pack->author?->avatarEmoji() ?? '🎲',
                'text' => __('nights.moments.new_pack', ['name' => $pack->author?->name ?? __('nights.moments.family'), 'title' => $pack->title]),
                'at' => $pack->approved_at,
            ]);
    }
}

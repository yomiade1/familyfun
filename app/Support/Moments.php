<?php

namespace App\Support;

use App\Models\LiveGame;
use App\Models\LivePlayer;
use App\Models\Pack;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * "Family moments" on Home, built from what really happened: live games won
 * and quizzes the family made. Badges (Milestone 8) and notes (Milestone 9)
 * join the feed when those milestones add them.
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
        return $this->wins()->concat($this->newPacks())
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
                    'text' => __('nights.moments.won_with', ['name' => $top->person->name, 'title' => $game->pack->title, 'points' => number_format($top->score)]),
                    'at' => $game->finished_at,
                ];
            })->filter()->values();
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

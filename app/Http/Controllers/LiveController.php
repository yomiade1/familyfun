<?php

namespace App\Http\Controllers;

use App\Live\LiveGames;
use App\Models\LiveGame;
use App\Models\LivePlayer;
use App\Models\Pack;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\View\View;

/**
 * The live quiz (Milestone 6), following the protocol in
 * docs/BUILD-PLAN.md, section 4:
 *
 * - POST /live             host a published pack; the host's lobby opens
 * - POST /live/join        join with the six-digit code (from Home and the landing page)
 * - GET  /join?code=…      the landing page's form when signed out: after signing in, the game's page
 * - GET  /live/{code}      the game screen
 * - GET  /live/{code}/state  the whole state for this player (on load, on reconnect, and every three seconds without the socket)
 * - POST /live/{code}/answer  an answer, by ordinary POST so a flaky socket never loses one
 * - POST /live/{code}/advance the host moves the game on
 * - POST /live/{code}/react   a reaction from the fixed set
 * - GET  /live/{code}/quote   the quote behind the answer just shown
 */
class LiveController
{
    public function __construct(private LiveGames $live) {}

    public function host(Request $request): RedirectResponse
    {
        $me = $request->user();
        $pack = Pack::query()->find((int) $request->input('pack'));
        abort_unless($pack && $pack->isVisibleTo($me), 404);
        abort_unless($this->live->canHost($me, $pack), 403, __('live.cannot_host'));

        $game = $this->live->host($me, $pack);

        // "Play again" from the podium: the players of the old game are offered the new code.
        $old = $request->filled('again') ? LiveGame::query()->find((int) $request->input('again')) : null;
        if ($old && $old->host_id === $me->id && $old->isFinished()) {
            $this->live->offerAgain($old, $game);
        }

        return redirect("/live/{$game->code}");
    }

    public function join(Request $request): RedirectResponse
    {
        $code = preg_replace('/\D/', '', (string) $request->input('code'));
        $game = $this->live->find($code);
        if (! $game) {
            return back()->withInput()->with('join_error', strlen($code) === 6 ? __('live.join.not_found') : __('live.join.short'));
        }
        $this->live->join($game, $request->user());

        return redirect("/live/{$game->code}");
    }

    /** The landing page's form, used signed out: signing in comes back here. */
    public function joinLink(Request $request): RedirectResponse
    {
        $code = preg_replace('/\D/', '', (string) $request->query('code'));
        $game = $this->live->find($code);
        if (! $game) {
            return redirect('/home')->with('toast', strlen($code) === 6 ? __('live.join.not_found') : __('live.join.short'));
        }

        return redirect("/live/{$game->code}");
    }

    public function show(Request $request, string $code): View
    {
        $game = $this->game($code, allowFinished: true);
        $me = $request->user();
        $player = $this->live->player($game, $me);

        return view('live.show', [
            'game' => $game->load('pack', 'host'),
            'player' => $player,
            'boot' => [
                'code' => $game->code,
                'channel' => $game->channel(),
                'joined' => $player !== null,
                'me' => $me->id,
                'host' => $game->host_id === $me->id,
                'socket' => $this->socket(),
                'poll' => (int) config('live.poll_ms'),
                'keepalive' => (int) config('live.keepalive_ms'),
                'minPlayers' => (int) config('live.min_players'),
                'reactions' => config('live.reactions'),
                'strings' => __('live.js'),
            ],
        ]);
    }

    public function state(Request $request, string $code): JsonResponse
    {
        [$game, $player] = $this->playing($request, $code);
        // Polling: nothing new since the version (and reaction) the player has.
        if ($request->filled('v') && (int) $request->query('v') === $game->version
            && (int) $request->query('r', 0) >= (int) collect($this->live->reactions($game))->max('n')) {
            // A tiny answer rather than 204: an empty reply through a compressing
            // proxy can reach the browser with a body, which it then refuses.
            return response()->json(['same' => true]);
        }

        return response()->json($this->live->state($game, $player), 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function answer(Request $request, string $code): JsonResponse
    {
        [$game, $player] = $this->playing($request, $code);
        $data = $request->validate([
            'i' => ['required', 'integer', 'min:0'],
            'choice' => ['required', 'integer', 'min:0', 'max:3'],
            'ms' => ['nullable', 'integer'],
        ]);
        $result = $this->live->answer($game, $player, (int) $data['i'], (int) $data['choice'], isset($data['ms']) ? (int) $data['ms'] : null);
        abort_if($result === 'invalid', 422);

        return response()->json(['result' => $result, 'v' => $game->fresh()->version]);
    }

    public function advance(Request $request, string $code): JsonResponse
    {
        [$game] = $this->playing($request, $code);
        abort_unless($game->host_id === $request->user()->id, 403);
        $version = (int) $request->input('v');
        $done = $game->state === LiveGame::LOBBY ? $this->live->start($game) : $this->live->advance($game, $version);

        return response()->json(['done' => $done, 'v' => $game->version]);
    }

    public function react(Request $request, string $code): JsonResponse
    {
        [$game, $player] = $this->playing($request, $code);
        $e = (int) $request->input('e', -1);
        abort_unless($e >= 0 && $e < count(config('live.reactions')), 422);
        $this->live->react($game, $player, $e);

        return response()->json(['ok' => true]);
    }

    public function quote(Request $request, string $code): JsonResponse
    {
        [$game] = $this->playing($request, $code);
        $quote = $this->live->quote($game);
        abort_if($quote === null, 404);

        return response()->json($quote, 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** Presence channel sign-in for the socket: only the game's players. */
    public function socketAuth(Request $request): mixed
    {
        return Broadcast::auth($request);
    }

    /** The game, after applying whatever is due, and this person's place in it. @return array{0: LiveGame, 1: LivePlayer} */
    private function playing(Request $request, string $code): array
    {
        $game = $this->game($code, allowFinished: true);
        $player = $this->live->player($game, $request->user());
        abort_if($player === null, 403);
        $this->live->seen($game, $player);
        $this->live->tick($game);

        return [$game, $player];
    }

    private function game(string $code, bool $allowFinished): LiveGame
    {
        $game = LiveGame::query()->where('code', $code)
            ->when(! $allowFinished, fn ($q) => $q->whereNull('finished_at'))
            ->orderByRaw('finished_at is null desc')->latest('id')->first();
        abort_if($game === null, 404);

        return $this->live->tick($game);
    }

    /** Where the browser opens the socket, or null when there is no socket server. */
    private function socket(): ?array
    {
        if (config('broadcasting.default') !== 'reverb') {
            return null;
        }

        return [
            'url' => config('live.socket_url') ?: null, // null: this domain's /live-socket
            'key' => config('broadcasting.connections.reverb.key'),
        ];
    }
}

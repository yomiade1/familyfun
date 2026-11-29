<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** A person's own preferences (Milestone 12). */
class MeController extends Controller
{
    /** Data saver on or off for this person: it follows them to any device that has made no choice of its own. */
    public function dataSaver(Request $request): JsonResponse
    {
        $data = $request->validate(['on' => ['required', 'boolean']]);
        $me = $request->user();
        $me->forceFill(['data_saver' => (bool) $data['on']])->saveQuietly();

        return response()->json(['on' => $me->data_saver]);
    }
}

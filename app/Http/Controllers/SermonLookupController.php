<?php

namespace App\Http\Controllers;

use App\Models\Sermon;
use App\Models\SermonParagraph;
use App\Support\SermonText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The Studio's sermon picker: the catalogue, one paragraph, and the installed text. */
class SermonLookupController
{
    public function catalogue(Request $request): JsonResponse
    {
        $q = trim(mb_substr((string) $request->query('q', ''), 0, 60));
        if ($q === '') {
            return response()->json(['sermons' => []]);
        }

        return response()->json(['sermons' => Sermon::query()->search($q)->orderBy('code')->limit(12)->get()
            ->map(fn (Sermon $s) => ['code' => $s->code, 'label' => $s->label()])]);
    }

    public function paragraph(string $code, int $number): JsonResponse
    {
        $sermon = Sermon::query()->where('code', $code)->firstOrFail();
        $text = SermonParagraph::query()->where('sermon_id', $sermon->id)->where('number', $number)->value('text');
        abort_if($text === null, 404);

        return response()->json(['code' => $sermon->code, 'label' => $sermon->label(), 'number' => $number, 'text' => $text]);
    }

    public function search(Request $request, SermonText $text): JsonResponse
    {
        $code = (string) $request->query('code', '');
        $in = $code !== '' ? Sermon::query()->where('code', $code)->first() : null;
        $found = $text->search(mb_substr((string) $request->query('q', ''), 0, 120), $in);

        return response()->json(['results' => $found->map(fn (SermonParagraph $p) => [
            'code' => $p->sermon->code, 'label' => $p->sermon->label(), 'number' => $p->number,
            'snippet' => mb_substr($p->text, 0, 160),
        ])]);
    }
}

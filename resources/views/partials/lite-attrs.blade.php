@php
    // Data saver (Milestone 12): this device's choice wins, then the person's own, then the browser's
    // save-data or 2G signal, then the steward's default (partials/lite-script).
    $liteMe = ($offline ?? false) ? null : auth()->user();
    $liteAttrs = ['data-lite-default' => $settings->dataSaverDefault() ? '1' : '0'];
    if ($liteMe instanceof \App\Models\Person) {
        if ($liteMe->data_saver !== null) {
            $liteAttrs['data-lite-person'] = $liteMe->data_saver ? '1' : '0';
        }
        $liteAttrs['data-me'] = (string) $liteMe->id;
    }
    if (strtolower((string) request()->header('Save-Data')) === 'on') {
        $liteAttrs['data-lite-hint'] = '1';
    }
@endphp
{!! collect($liteAttrs)->map(fn ($v, $k) => $k.'="'.e($v).'"')->implode(' ') !!}
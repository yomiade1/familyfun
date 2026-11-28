@if ($person->home){{ $person->home->city }} · @endif @if ($person->birth_year){{ __('who.age', ['age' => now()->year - $person->birth_year]) }} · @endif

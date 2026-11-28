<?php

namespace App\Filament\Resources\People;

use App\Filament\Resources\People\Pages\CreatePerson;
use App\Filament\Resources\People\Pages\EditPerson;
use App\Filament\Resources\People\Pages\InvitationLink;
use App\Filament\Resources\People\Pages\ListPeople;
use App\Models\Home;
use App\Models\Invitation;
use App\Models\Person;
use App\Support\Invitations;
use App\Support\People;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * People: add, edit and deactivate them, and make personal invitation links
 * for adults. People are never deleted, so what they made stays.
 */
class PersonResource extends Resource
{
    protected static ?string $model = Person::class;

    protected static ?string $slug = 'people';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('people.nav');
    }

    public static function getModelLabel(): string
    {
        return __('people.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('people.plural');
    }

    public static function form(Schema $schema): Schema
    {
        $avatars = collect(config('familyfun.avatars'))->map(fn (string $e, string $k) => $e.'  '.__("avatars.$k"))->all();
        $roles = collect(Person::ROLES)->mapWithKeys(fn (string $r) => [$r => __("people.roles.$r")])->all();
        $isMe = fn (?Person $record) => $record && $record->id === auth()->id();
        $year = (int) now()->year;

        return $schema->components([
            Section::make(__('people.section'))
                ->description(__('people.section_help'))
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label(__('people.name'))
                        ->required()
                        ->maxLength(config('familyfun.person_name_max')),
                    Select::make('avatar')
                        ->label(__('people.avatar'))
                        ->options($avatars)
                        ->default('owl')
                        ->required()
                        ->in(array_keys($avatars)),
                    Select::make('role')
                        ->label(__('people.role'))
                        ->helperText(fn (?Person $record) => $isMe($record) ? __('people.errors.own_role') : __('people.role_help'))
                        ->options($roles)
                        ->default(Person::ADULT)
                        ->required()
                        ->in(array_keys($roles))
                        ->disabled($isMe)
                        ->live(),
                    Select::make('guardian_id')
                        ->label(__('people.guardian'))
                        ->helperText(__('people.guardian_help'))
                        ->options(fn (?Person $record) => Person::query()->active()->grownUps()
                            ->when($record, fn ($q) => $q->whereKeyNot($record->id))
                            ->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->visible(fn (Get $get) => $get('role') === Person::CHILD)
                        ->required(fn (Get $get) => $get('role') === Person::CHILD),
                    Select::make('home_id')
                        ->label(__('people.home'))
                        ->options(fn () => Home::query()->active()->ordered()->get()->mapWithKeys(fn (Home $h) => [$h->id => $h->name.' · '.$h->city])->all())
                        ->placeholder(__('people.no_home')),
                    TextInput::make('birth_year')
                        ->label(__('people.birth_year'))
                        ->helperText(__('people.birth_year_help'))
                        ->integer()
                        ->minValue($year - 120)
                        ->maxValue($year),
                    Toggle::make('active')
                        ->label(__('people.active'))
                        ->helperText(fn (?Person $record) => $isMe($record) ? __('people.errors.own_role') : __('people.active_help'))
                        ->default(true)
                        ->disabled($isMe)
                        ->hiddenOn('create'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->modifyQueryUsing(fn ($query) => $query->with(['home', 'guardian']))
            ->columns([
                TextColumn::make('name')
                    ->label(__('people.name'))
                    ->formatStateUsing(fn (Person $record) => $record->avatarEmoji().'  '.$record->name.($record->id === auth()->id() ? ' ('.__('people.you').')' : ''))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('role')
                    ->label(__('people.role'))
                    ->formatStateUsing(fn (string $state) => __("people.roles.$state"))
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        Person::STEWARD => 'primary', Person::CHILD => 'success', default => 'gray'
                    }),
                TextColumn::make('home.city')->label(__('people.home'))->placeholder('—'),
                TextColumn::make('guardian.name')->label(__('people.guardian'))->placeholder('—'),
                TextColumn::make('sign_in')
                    ->label(__('people.sign_in'))
                    ->state(fn (Person $record) => self::signInStatus($record)),
                IconColumn::make('active')->label(__('people.active'))->boolean(),
            ])
            ->filters([
                TernaryFilter::make('active')->label(__('people.filters.active'))->default(true),
            ])
            ->recordActions([
                EditAction::make(),
                self::inviteAction(),
                self::activeAction(),
            ]);
    }

    public static function signInStatus(Person $person): string
    {
        if (! $person->active) {
            return __('people.status.inactive');
        }
        if ($person->isChild()) {
            return __('people.status.taps');
        }
        if ($person->isLocked()) {
            return __('people.status.locked', ['time' => $person->locked_until->timezone(config('app.timezone'))->format('H:i')]);
        }
        $open = Invitation::query()->open()->where('person_id', $person->id)->latest('id')->first();
        if ($open) {
            return __('people.status.invited', ['date' => $open->expires_at->toFormattedDateString()]);
        }

        return $person->pin_hash ? __('people.status.pin') : __('people.status.needs_link');
    }

    /** Makes a personal link and opens the page that shows it, once. */
    public static function inviteAction(): Action
    {
        return Action::make('invite')
            ->label(__('people.invite'))
            ->icon(Heroicon::OutlinedLink)
            ->visible(fn (Person $record) => Gate::allows('invite', $record))
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedLink)
            ->modalHeading(fn (Person $record) => __('people.invite_heading', ['name' => $record->name]))
            ->modalDescription(fn (Person $record) => __('people.invite_body', ['name' => $record->name, 'days' => Invitations::DAYS]))
            ->modalSubmitActionLabel(__('people.invite_confirm'))
            ->action(function (Person $record, Action $action) {
                Gate::authorize('invite', $record);
                $url = app(Invitations::class)->create($record, auth()->user());
                session()->flash(InvitationLink::sessionKey($record), $url);
                $action->redirect(self::getUrl('invitation', ['record' => $record]));
            });
    }

    /** Deactivate or reactivate: people are never deleted. */
    public static function activeAction(): Action
    {
        return Action::make('toggleActive')
            ->label(fn (Person $record) => $record->active ? __('people.deactivate') : __('people.reactivate'))
            ->icon(fn (Person $record) => $record->active ? Heroicon::OutlinedUserMinus : Heroicon::OutlinedUserPlus)
            ->color(fn (Person $record) => $record->active ? 'danger' : 'gray')
            ->hidden(fn (Person $record) => $record->id === auth()->id())
            ->requiresConfirmation(fn (Person $record) => $record->active)
            ->modalHeading(fn (Person $record) => __('people.deactivate_heading', ['name' => $record->name]))
            ->modalDescription(fn (Person $record) => __('people.deactivate_body', ['name' => $record->name]))
            ->action(function (Person $record) {
                try {
                    People::setActive($record, ! $record->active, auth()->user());
                } catch (ValidationException $e) {
                    Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();

                    return;
                }
                Notification::make()->success()
                    ->title(__($record->active ? 'people.reactivated' : 'people.deactivated', ['name' => $record->name]))
                    ->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPeople::route('/'),
            'create' => CreatePerson::route('/create'),
            'edit' => EditPerson::route('/{record}/edit'),
            'invitation' => InvitationLink::route('/{record}/invitation'),
        ];
    }
}

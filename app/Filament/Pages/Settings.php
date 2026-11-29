<?php

namespace App\Filament\Pages;

use App\Models\Person;
use App\Support\Demo;
use App\Support\Settings as FamilySettings;
use App\Support\Village;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * The family's settings: the same fields as first-run setup, plus the
 * data-saver default, quiz approval, whether the league is shown and the
 * Village's ready-made phrases for children's notes. Changes show on every page at the next load.
 *
 * @property-read Schema $form
 */
class Settings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $slug = 'settings';

    protected static ?int $navigationSort = 1;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return __('steward.settings.title');
    }

    public function getTitle(): string|Htmlable
    {
        return __('steward.settings.title');
    }

    public function mount(FamilySettings $settings): void
    {
        $me = $this->steward();

        $this->form->fill([
            'family_name' => $settings->hasFamilyName() ? $settings->familyName() : '',
            'accent' => $settings->accent(),
            'timezone' => $settings->timezone(),
            'data_saver_default' => $settings->dataSaverDefault(),
            'approval_required' => $settings->approvalRequired(),
            'league_shown' => $settings->leagueShown(),
            'village_phrases' => app(Village::class)->phraseList(),
            'name' => $me->name,
            'avatar' => $me->avatar,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $avatars = collect(config('familyfun.avatars'))
            ->map(fn (string $emoji, string $key) => $emoji.'  '.__("avatars.$key"))
            ->all();
        $accents = collect(config('familyfun.accents'))
            ->map(fn ($colours, string $key) => __("accents.$key"))
            ->all();
        $timezones = array_combine(timezone_identifiers_list(), timezone_identifiers_list());

        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('steward.settings.family'))
                    ->description(__('steward.settings.family_description'))
                    ->schema([
                        TextInput::make('family_name')
                            ->label(__('steward.settings.name'))
                            ->required()
                            ->maxLength(config('familyfun.family_name_max')),
                        Radio::make('accent')
                            ->label(__('steward.settings.accent'))
                            ->options($accents)
                            ->inline()
                            ->required()
                            ->in(array_keys($accents)),
                        Select::make('timezone')
                            ->label(__('steward.settings.timezone'))
                            ->options($timezones)
                            ->searchable()
                            ->required()
                            ->in(array_keys($timezones)),
                        Toggle::make('data_saver_default')
                            ->label(__('steward.settings.data_saver'))
                            ->helperText(__('steward.settings.data_saver_help')),
                    ]),
                Section::make(__('steward.settings.quizzes'))
                    ->description(__('steward.settings.quizzes_description'))
                    ->schema([
                        Toggle::make('approval_required')
                            ->label(__('steward.settings.approval_required'))
                            ->helperText(__('steward.settings.approval_required_help')),
                    ]),
                Section::make(__('steward.settings.league'))
                    ->description(__('steward.settings.league_description'))
                    ->schema([
                        Toggle::make('league_shown')
                            ->label(__('steward.settings.league_shown'))
                            ->helperText(__('steward.settings.league_shown_help')),
                    ]),
                Section::make(__('village.steward.phrases'))
                    ->description(__('village.steward.phrases_description'))
                    ->schema([
                        Repeater::make('village_phrases')
                            ->label(__('village.steward.phrases'))
                            ->hiddenLabel()
                            ->schema([
                                Hidden::make('key'),
                                TextInput::make('text')
                                    ->label(__('village.steward.phrase'))
                                    ->helperText(__('village.steward.phrase_max'))
                                    ->required()
                                    ->maxLength(80),
                            ])
                            ->addActionLabel(__('village.steward.add_phrase'))
                            ->reorderable()
                            ->defaultItems(0),
                    ]),
                Section::make(__('steward.settings.you'))
                    ->description(__('steward.settings.you_description'))
                    ->schema([
                        TextInput::make('name')
                            ->label(__('steward.settings.person_name'))
                            ->required()
                            ->maxLength(config('familyfun.person_name_max')),
                        Select::make('avatar')
                            ->label(__('steward.settings.avatar'))
                            ->options($avatars)
                            ->required()
                            ->in(array_keys($avatars)),
                        TextInput::make('pin')
                            ->label(__('steward.settings.pin'))
                            ->helperText(__('steward.settings.pin_help'))
                            ->password()
                            ->revealable()
                            ->inputMode('numeric')
                            ->autocomplete('new-password')
                            ->regex('/^\d{4,6}$/')
                            ->validationMessages(['regex' => __('validation_custom.pin')])
                            ->confirmed()
                            ->dehydrated(fn ($state) => filled($state)),
                        TextInput::make('pin_confirmation')
                            ->label(__('steward.settings.pin_confirm'))
                            ->password()
                            ->inputMode('numeric')
                            ->autocomplete('new-password')
                            ->dehydrated(false),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label(__('steward.settings.save'))
                            ->submit('save')
                            ->keyBindings(['mod+s']),
                    ]),
                ]),
            // Demo mode (Milestone 13), apart from the form: it acts at once.
            Section::make(__('demo.section'))
                ->id('demo')
                ->description(__('demo.section_help'))
                ->schema([
                    Text::make(fn () => app(Demo::class)->isOn() ? __('demo.is_on') : __('demo.is_off'))->weight('bold'),
                ])
                ->footerActions([$this->demoOnAction(), $this->demoOffAction()]),
        ]);
    }

    public function demoOnAction(): Action
    {
        return Action::make('demoOn')->label(__('demo.on'))->icon(Heroicon::OutlinedSparkles)
            ->requiresConfirmation()->modalDescription(__('demo.on_confirm'))
            ->visible(fn () => ! app(Demo::class)->isOn())
            ->action(function () {
                try {
                    app(Demo::class)->on();
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }
                Notification::make()->success()->title(__('demo.turned_on'))->send();
            });
    }

    public function demoOffAction(): Action
    {
        return Action::make('demoOff')->label(__('demo.off'))->icon(Heroicon::OutlinedTrash)->color('danger')
            ->requiresConfirmation()->modalDescription(__('demo.off_confirm'))
            ->visible(fn () => app(Demo::class)->isOn())
            ->action(function () {
                app(Demo::class)->off();
                Notification::make()->success()->title(__('demo.turned_off'))->send();
            });
    }

    public function save(FamilySettings $settings): void
    {
        $data = $this->form->getState();

        $settings->set([
            'family_name' => trim($data['family_name']),
            'accent' => $data['accent'],
            'timezone' => $data['timezone'],
            'data_saver_default' => (bool) ($data['data_saver_default'] ?? false),
            'approval_required' => (bool) ($data['approval_required'] ?? false),
            'league_shown' => (bool) ($data['league_shown'] ?? false),
        ]);
        app(Village::class)->savePhrases(array_values($data['village_phrases'] ?? []));

        $me = $this->steward();
        $me->name = trim($data['name']);
        $me->avatar = $data['avatar'];
        if (filled($data['pin'] ?? null)) {
            $me->pin_hash = Hash::make($data['pin']);
        }
        $me->save();

        Notification::make()->success()->title(__('steward.settings.saved'))->send();

        // Reload so the new name and colours show here too.
        $this->redirect(static::getUrl());
    }

    private function steward(): Person
    {
        /** @var Person */
        return auth()->user();
    }
}

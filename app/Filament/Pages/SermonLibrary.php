<?php

namespace App\Filament\Pages;

use App\Jobs\InstallSermonText;
use App\Models\Sermon;
use App\Models\SermonParagraph;
use App\Support\SermonText;
use App\Support\Settings as FamilySettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;

/**
 * The sermon library: the bundled catalogue, and the optional full text,
 * which a steward installs (upload or one download of the pinned commit) or
 * removes. Installing runs in the background.
 */
class SermonLibrary extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $slug = 'sermon-library';

    protected static ?int $navigationSort = 6;

    public static function getNavigationLabel(): string
    {
        return __('sermons.nav');
    }

    public function getTitle(): string|Htmlable
    {
        return __('sermons.title');
    }

    public function stateText(): string
    {
        $state = app(FamilySettings::class)->sermonText();
        if ($state === null) {
            return __('sermons.state.none');
        }

        return match ($state['state'] ?? null) {
            'installing' => __('sermons.state.installing'),
            'installed' => __('sermons.state.installed', [
                'sermons' => Number::format($state['sermons'] ?? 0), 'paragraphs' => Number::format($state['paragraphs'] ?? SermonParagraph::query()->count()),
                'when' => Carbon::parse($state['at'])->timezone(app(FamilySettings::class)->timezone())->isoFormat('LL'),
                'source' => __('sermons.source.'.($state['source'] ?? 'upload')),
            ]),
            default => __('sermons.state.failed', ['error' => $state['error'] ?? '']),
        };
    }

    public function content(Schema $schema): Schema
    {
        $commit = substr(config('familyfun.sermon_library.commit'), 0, 12);

        return $schema->components([
            Section::make(__('sermons.catalogue'))->schema([
                Text::make(__('sermons.catalogue_help', ['count' => Number::format(Sermon::query()->count())])),
            ]),
            Section::make(__('sermons.text'))->description(__('sermons.text_help'))->schema([
                Text::make(fn () => $this->stateText())->weight('bold'),
                Text::make(__('sermons.download_help', ['commit' => $commit])),
                Text::make(__('sermons.upload_help')),
                Text::make(__('sermons.remove_help')),
            ])->footerActions([$this->downloadAction(), $this->uploadAction(), $this->removeAction()]),
        ]);
    }

    public function downloadAction(): Action
    {
        return Action::make('download')->label(__('sermons.download'))->icon(Heroicon::OutlinedCloudArrowDown)
            ->requiresConfirmation()->modalDescription(__('sermons.download_help', ['commit' => substr(config('familyfun.sermon_library.commit'), 0, 12)]))
            ->action(function () {
                InstallSermonText::dispatch('download');
                Notification::make()->success()->title(__('sermons.started'))->send();
            });
    }

    public function uploadAction(): Action
    {
        return Action::make('upload')->label(__('sermons.upload'))->icon(Heroicon::OutlinedArrowUpTray)->color('gray')
            ->schema([
                FileUpload::make('archive')->label(__('sermons.archive'))->helperText(__('sermons.upload_help'))
                    ->disk('local')->directory('sermon-uploads')->required()
                    ->acceptedFileTypes(['application/zip', 'application/x-zip-compressed', 'application/gzip', 'application/x-gzip', 'application/x-tar', 'application/octet-stream'])
                    ->maxSize(300 * 1024),
            ])
            ->action(function (array $data) {
                InstallSermonText::dispatch('upload', storage_path('app/private/'.$data['archive']));
                Notification::make()->success()->title(__('sermons.started'))->send();
            });
    }

    public function removeAction(): Action
    {
        return Action::make('remove')->label(__('sermons.remove'))->icon(Heroicon::OutlinedTrash)->color('danger')
            ->requiresConfirmation()->modalDescription(__('sermons.remove_help'))
            ->visible(fn () => SermonParagraph::query()->exists())
            ->action(function () {
                app(SermonText::class)->remove();
                Notification::make()->success()->title(__('sermons.removed'))->send();
            });
    }
}

<?php

namespace App\Filament\Pages;

use App\Support\Backups as BackupStore;
use App\Support\Settings as FamilySettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Number;
use RuntimeException;

/**
 * Backups (Milestone 13): make one and download it, see the ones kept on the
 * server (nightly, seven days), add one from a computer, and how restoring
 * is done.
 */
class Backups extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?string $slug = 'backups';

    protected static ?int $navigationSort = 7;

    protected string $view = 'filament.backups';

    public static function getNavigationLabel(): string
    {
        return __('backups.nav');
    }

    public function getTitle(): string|Htmlable
    {
        return __('backups.title');
    }

    /** @return list<array{name: string, when: string, why: string, size: string, url: string}> */
    public function backups(): array
    {
        $tz = app(FamilySettings::class)->timezone();

        return array_map(fn (array $b) => [
            'name' => $b['name'],
            'when' => $b['at']->copy()->timezone($tz)->isoFormat('LLL'),
            'why' => __('backups.reasons.'.$b['reason']),
            'size' => Number::fileSize($b['size'], 1),
            'url' => route('backups.download', $b['name']),
        ], app(BackupStore::class)->list());
    }

    protected function getHeaderActions(): array
    {
        return [$this->makeAction(), $this->uploadAction()];
    }

    public function makeAction(): Action
    {
        return Action::make('make')->label(__('backups.make'))->icon(Heroicon::OutlinedArrowDownTray)
            ->action(function () {
                $path = app(BackupStore::class)->create('manual');
                Notification::make()->success()->title(__('backups.made'))->send();

                // The browser downloads it; this page stays.
                return redirect()->route('backups.download', basename($path));
            });
    }

    public function uploadAction(): Action
    {
        return Action::make('upload')->label(__('backups.upload'))->icon(Heroicon::OutlinedArrowUpTray)->color('gray')
            ->modalDescription(__('backups.upload_help'))
            ->schema([
                FileUpload::make('backup')->label(__('backups.file'))
                    ->disk('local')->directory('backup-uploads')->required()
                    ->acceptedFileTypes(['application/zip', 'application/x-zip-compressed', 'application/octet-stream'])
                    ->maxSize(300 * 1024),
            ])
            ->action(function (array $data) {
                $store = app(BackupStore::class);
                $file = storage_path('app/private/'.$data['backup']);
                try {
                    $store->manifest($file);
                } catch (RuntimeException $e) {
                    File::delete($file);
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }
                $stamp = 'familyfun-'.now('UTC')->format('Ymd-His').'-uploaded';
                $target = $store->folder().'/'.$stamp.'.zip';
                for ($n = 2; is_file($target); $n++) {
                    $target = $store->folder().'/'.$stamp.'-'.$n.'.zip';
                }
                File::move($file, $target);
                Notification::make()->success()->title(__('backups.uploaded'))->send();
            });
    }
}

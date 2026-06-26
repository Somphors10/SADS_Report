<?php

namespace App\Filament\Pages;

use App\Services\GitlabBoardService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\View as ViewComponent;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class GitlabReport extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $slug = 'gitlab-report';

    protected static ?string $navigationLabel = 'Board View';

    protected static ?string $title = 'GitLab Board Report';

    protected static string | \UnitEnum | null $navigationGroup = 'GitLab';

    protected static ?int $navigationSort = 2;

    public array $boardReport = [];

    public function mount(GitlabBoardService $service): void
    {
        try {
            $this->boardReport = $service->getBoardReport();
        } catch (\Throwable) {
            $this->boardReport = [];
        }
    }

    /**
     * Kept so older cached Livewire requests do not crash the page.
     */
    public function generateImage(): void
    {
        Notification::make()
            ->title('Image export is disabled')
            ->body('Use GitLab Report in the sidebar to view tasks in a table.')
            ->warning()
            ->send();
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            ViewComponent::make('filament.pages.gitlab-report-content')
                ->viewData(fn (): array => [
                    'boardReport' => $this->boardReport,
                    'generatedImagePath' => null,
                ]),
        ]);
    }
}

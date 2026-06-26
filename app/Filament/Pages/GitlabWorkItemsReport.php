<?php

namespace App\Filament\Pages;

use App\Services\GitlabWorkItemService;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class GitlabWorkItemsReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string | \BackedEnum | null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static ?string $navigationLabel = 'GitLab Report';

    protected static ?string $title = 'GitLab Task Report';

    protected static ?string $slug = 'gitlab-work-items';

    protected static string | \UnitEnum | null $navigationGroup = 'GitLab';

    protected static ?int $navigationSort = 1;

    public ?string $loadError = null;

    public function mount(): void
    {
        $this->mountInteractsWithTable();
        $this->refreshLoadError();
    }

    public function refreshLoadError(): void
    {
        try {
            app(GitlabWorkItemService::class)->getWorkItems();
            $this->loadError = null;
        } catch (\Throwable $exception) {
            $this->loadError = $exception->getMessage();
        }
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(function (?string $sortColumn, ?string $sortDirection, ?string $search, ?array $filters): Collection {
                if (filled($this->loadError)) {
                    return collect();
                }

                try {
                    $records = app(GitlabWorkItemService::class)->getWorkItems();
                } catch (\Throwable) {
                    return collect();
                }

                $collection = collect($records);

                $state = data_get($filters, 'state.value');

                if (filled($state)) {
                    $collection = $collection->where('state', $state);
                }

                $priority = data_get($filters, 'priority.value');

                if (filled($priority)) {
                    $collection = $collection->where('priority', $priority);
                }

                if (filled($search)) {
                    $needle = Str::lower($search);

                    $collection = $collection->filter(function (array $record) use ($needle): bool {
                        return Str::contains(Str::lower($record['title'] ?? ''), $needle)
                            || Str::contains(Str::lower($record['assignee']['name'] ?? ''), $needle)
                            || Str::contains(Str::lower($record['author']['name'] ?? ''), $needle)
                            || Str::contains(Str::lower(implode(' ', $record['labels'] ?? [])), $needle);
                    });
                }

                if (filled($sortColumn)) {
                    $collection = $collection->sortBy(
                        $sortColumn,
                        SORT_REGULAR,
                        $sortDirection === 'desc',
                    );
                }

                return $collection;
            })
            ->columns([
                TextColumn::make('iid')
                    ->label('#')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('title')
                    ->label('Task Name')
                    ->searchable()
                    ->wrap()
                    ->url(fn (array $record): string => $record['web_url'])
                    ->openUrlInNewTab()
                    ->color('primary'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Open' => 'info',
                        'Closed' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('priority')
                    ->label('Priority')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'High' => 'danger',
                        'Medium' => 'warning',
                        'Low' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('assignee.name')
                    ->label('Owner')
                    ->placeholder('Unassigned'),
                TextColumn::make('labels')
                    ->label('Labels')
                    ->formatStateUsing(function (mixed $state): string {
                        if (is_array($state)) {
                            return implode(', ', $state);
                        }

                        return (string) ($state ?? '');
                    })
                    ->wrap()
                    ->limit(40)
                    ->tooltip(function (array $record): ?string {
                        $labels = $record['labels'] ?? [];

                        if (is_string($labels)) {
                            return filled($labels) ? $labels : null;
                        }

                        return filled($labels) ? implode(', ', $labels) : null;
                    }),
                TextColumn::make('createdAt')
                    ->label('Created')
                    ->date('M j, Y')
                    ->sortable(),
                TextColumn::make('dueDate')
                    ->label('Due Date')
                    ->date('M j, Y')
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('state')
                    ->label('Status')
                    ->options([
                        'OPEN' => 'Open',
                        'CLOSED' => 'Closed',
                    ]),
                SelectFilter::make('priority')
                    ->options([
                        'High' => 'High',
                        'Medium' => 'Medium',
                        'Low' => 'Low',
                        'None' => 'None',
                    ]),
            ])
            ->defaultSort('createdAt', 'desc')
            ->striped()
            ->paginated([10, 25, 50, 100])
            ->emptyStateHeading(fn (): string => filled($this->loadError)
                ? 'Could not load GitLab data'
                : 'No work items found')
            ->emptyStateDescription(fn (): ?string => $this->loadError)
            ->poll('60s');
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                EmbeddedTable::make(),
            ]);
    }
}

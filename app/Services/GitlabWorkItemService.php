<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class GitlabWorkItemService
{
    protected string $baseUrl;

    protected ?string $token;

    protected string $projectPath;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('gitlab.base_url'), '/');
        $this->token = trim((string) (config('gitlab.token') ?? ''));
        $this->projectPath = config('gitlab.project_path');
    }

    protected function assertValidToken(): void
    {
        if (blank($this->token)) {
            throw new RuntimeException('GitLab token is missing. Set GITLAB_PERSONAL_ACCESS_TOKEN in your .env file.');
        }

        if (str_starts_with($this->token, 'glft-')) {
            throw new RuntimeException(
                'Your token is a Feed token (glft-). Create a Personal Access Token (glpat-) with read_api scope in GitLab → Edit profile → Access tokens, then update GITLAB_PERSONAL_ACCESS_TOKEN in .env.'
            );
        }
    }

    /**
     * Fetch work items from GitLab GraphQL API and return them keyed by IID.
     *
     * @return array<int|string, array<string, mixed>>
     */
    public function getWorkItems(): array
    {
        $this->assertValidToken();

        $query = <<<'GRAPHQL'
        query ($fullPath: ID!, $first: Int!) {
            project(fullPath: $fullPath) {
                workItems(first: $first) {
                    nodes {
                        iid
                        title
                        state
                        createdAt
                        updatedAt
                        author {
                            name
                        }
                        widgets {
                            ... on WorkItemWidgetLabels {
                                labels {
                                    nodes {
                                        title
                                        color
                                    }
                                }
                            }
                            ... on WorkItemWidgetAssignees {
                                assignees {
                                    nodes {
                                        name
                                        username
                                    }
                                }
                            }
                            ... on WorkItemWidgetStartAndDueDate {
                                startDate
                                dueDate
                            }
                        }
                    }
                }
            }
        }
        GRAPHQL;

        $response = Http::withToken($this->token)
            ->withOptions(['verify' => false])
            ->post("{$this->baseUrl}/api/graphql", [
                'query' => $query,
                'variables' => [
                    'fullPath' => $this->projectPath,
                    'first' => 100,
                ],
            ]);

        $response->throw();

        $payload = $response->json();

        if (! empty($payload['errors'])) {
            $message = $payload['errors'][0]['message'] ?? 'GitLab GraphQL request failed.';

            if ($message === 'Invalid token') {
                $message = 'Invalid token. Use a Personal Access Token (glpat-) with read_api scope, not a Feed token (glft-).';
            }

            throw new RuntimeException($message);
        }

        $nodes = data_get($payload, 'data.project.workItems.nodes', []);

        $records = [];

        foreach ($nodes as $node) {
            $iid = $node['iid'];
            $labels = $this->extractLabels($node);
            $assignees = $this->extractAssignees($node);
            $dates = $this->extractDates($node);

            $records[$iid] = [
                'iid' => $iid,
                'title' => $node['title'] ?? '',
                'state' => $node['state'] ?? '',
                'status' => $this->formatState($node['state'] ?? ''),
                'priority' => $this->extractPriority($labels),
                'createdAt' => $node['createdAt'] ?? null,
                'updatedAt' => $node['updatedAt'] ?? null,
                'startDate' => $dates['startDate'],
                'dueDate' => $dates['dueDate'],
                'author' => [
                    'name' => data_get($node, 'author.name'),
                ],
                'assignee' => [
                    'name' => $assignees[0] ?? 'Unassigned',
                ],
                'labels' => $labels,
                'web_url' => "{$this->baseUrl}/{$this->projectPath}/-/work_items/{$iid}",
            ];
        }

        return $records;
    }

    protected function formatState(string $state): string
    {
        return match (Str::upper($state)) {
            'OPEN' => 'Open',
            'CLOSED' => 'Closed',
            default => Str::headline(Str::lower($state)),
        };
    }

    /**
     * @param  array<int, string>  $labels
     */
    protected function extractPriority(array $labels): string
    {
        foreach ($labels as $label) {
            $normalized = Str::lower($label);

            if (Str::contains($normalized, ['priority::high', 'high priority', 'priority: high']) || $normalized === 'high') {
                return 'High';
            }

            if (Str::contains($normalized, ['priority::medium', 'medium priority', 'priority: medium']) || $normalized === 'medium') {
                return 'Medium';
            }

            if (Str::contains($normalized, ['priority::low', 'low priority', 'priority: low']) || $normalized === 'low') {
                return 'Low';
            }
        }

        return 'None';
    }

    /**
     * @return array<int, string>
     */
    protected function extractLabels(array $node): array
    {
        return collect($node['widgets'] ?? [])
            ->flatMap(fn (array $widget): Collection => collect(data_get($widget, 'labels.nodes', []))->pluck('title'))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    protected function extractAssignees(array $node): array
    {
        return collect($node['widgets'] ?? [])
            ->flatMap(fn (array $widget): Collection => collect(data_get($widget, 'assignees.nodes', []))->pluck('name'))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array{startDate: ?string, dueDate: ?string}
     */
    protected function extractDates(array $node): array
    {
        foreach ($node['widgets'] ?? [] as $widget) {
            if (isset($widget['startDate']) || isset($widget['dueDate'])) {
                return [
                    'startDate' => $widget['startDate'] ?? null,
                    'dueDate' => $widget['dueDate'] ?? null,
                ];
            }
        }

        return [
            'startDate' => null,
            'dueDate' => null,
        ];
    }
}

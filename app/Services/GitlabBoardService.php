<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GitlabBoardService
{
    protected string $baseUrl;
    protected ?string $token;
    protected string $projectPath;

    public function __construct()
    {
        $this->baseUrl = config('gitlab.base_url');
        $this->token = config('gitlab.token') ?? '';
        $this->projectPath = config('gitlab.project_path');
    }

    /** Get the numeric project ID from the path */
    protected function getProjectId(): int
    {
        $response = Http::withToken($this->token)
            ->withOptions(['verify' => false])
            ->get("{$this->baseUrl}/projects/" . urlencode($this->projectPath));

        $response->throw();
        return $response->json('id');
    }

    /** Get all board lists (columns) for the project */
    public function getBoardLists(): array
    {
        $projectId = $this->getProjectId();
        $response = Http::withToken($this->token)
            ->withOptions(['verify' => false])
            ->get("{$this->baseUrl}/projects/{$projectId}/board_lists");
        $response->throw();
        return $response->json();
    }

    /** Get the issues that belong to a specific board list */
    public function getIssuesForList(int $listId): array
    {
        $projectId = $this->getProjectId();
        $response = Http::withToken($this->token)
            ->withOptions(['verify' => false])
            ->get("{$this->baseUrl}/projects/{$projectId}/board_lists/{$listId}/issues");
        $response->throw();
        return $response->json();
    }

    /** Public method – returns a ready‑to‑display structure */
    public function getBoardReport(): array
    {
        $lists = $this->getBoardLists();
        $report = [];
        foreach ($lists as $list) {
            $issues = $this->getIssuesForList($list['id']);
            $issues = collect($issues)->map(fn($i) => [
                'iid' => $i['iid'],
                'title' => $i['title'],
                'description' => $i['description'] ?? '',
                'state' => $i['state'],
                'labels' => $i['labels'],
                'assignee' => $i['assignee'] ? $i['assignee']['name'] : null,
                'created_at' => $i['created_at'],
                'updated_at' => $i['updated_at'],
                'web_url' => $i['web_url'],
            ])->toArray();

            $report[] = [
                'list_id' => $list['id'],
                'list_name' => $list['label'] ?? $list['list_type'],
                'issues' => $issues,
            ];
        }
        return $report;
    }
}

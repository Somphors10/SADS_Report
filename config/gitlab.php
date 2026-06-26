<?php

return [
    'base_url' => env('GITLAB_BASE_URL', 'https://gitlab.com'),
    'token' => env('GITLAB_PERSONAL_ACCESS_TOKEN', env('GITLAB_TOKEN')),
    'project_path' => env('GITLAB_PROJECT_PATH', 'vongsrey/sads'),
    'board_id' => env('GITLAB_BOARD_ID'),
];

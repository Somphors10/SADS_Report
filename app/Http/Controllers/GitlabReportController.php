<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\GitlabBoardService;
use Illuminate\Http\Response;

class GitlabReportController extends Controller
{
    /**
     * Return the GitLab board report as JSON.
     */
    /**
     * Return the GitLab board report as a JSON response.
     */
    public function index(GitlabBoardService $service): Response
    {
        $report = $service->getBoardReport();
        return response()->json($report);
    }

    /**
     * Render a styled board view for the web.
     */
    public function board(GitlabBoardService $service)
    {
        $boardReport = $service->getBoardReport();
        return view('gitlab-board', ['boardReport' => $boardReport]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Actions\GenerateInspectorReportPdfAction;
use App\Http\Requests\ExportInspectorReportRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\ActiveProjectService;
use App\Services\HomeService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HomeController extends Controller
{
    public function __construct(private readonly HomeService $home) {}

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $project = app(ActiveProjectService::class)->current($user);
        abort_if($project === null, 404);

        return Inertia::render('home', $this->home->data($user, $project, $request->all()));
    }

    public function report(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $project = app(ActiveProjectService::class)->current($user);
        abort_if($project === null, 404);

        $data = $this->home->data($user, $project, $request->all());

        return Inertia::render('report', [
            'analysis' => $data['analysis'],
            'meta' => $data['meta'],
        ]);
    }

    public function exportInspectorReportPdf(
        ExportInspectorReportRequest $request,
        GenerateInspectorReportPdfAction $generate,
    ): StreamedResponse {
        /** @var User $user */
        $user = $request->user();
        $project = app(ActiveProjectService::class)->current($user);
        abort_if($project === null, 404);

        $report = $this->home->sirReport($user, $project, $request->validated());
        $contents = $generate->execute($user, $project, $report);

        return response()->streamDownload(function () use ($contents): void {
            echo $contents;
        }, $this->reportFileName($project), [
            'Content-Type' => 'application/pdf',
        ]);
    }

    private function reportFileName(Project $project): string
    {
        return 'Laporan-Inspeksi-'.Str::slug($project->code).'-'.now()->format('Ymd-His').'.pdf';
    }
}

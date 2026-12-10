<?php

namespace App\Actions;

use App\Enums\InspectionStatus;
use App\Models\Inspection;
use App\Models\InspectionReport;
use App\Models\User;
use App\Services\TiptapTextNormalizer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class GenerateInspectionPdfAction
{
    public function __construct(private readonly TiptapTextNormalizer $normalizer) {}

    public function execute(User $actor, Inspection $inspection): InspectionReport
    {
        return DB::transaction(function () use ($actor, $inspection): InspectionReport {
            Inspection::query()->whereKey($inspection->getKey())->lockForUpdate()->firstOrFail();

            $version = (int) (InspectionReport::query()
                ->where('inspection_id', $inspection->getKey())
                ->max('version') ?? 0) + 1;

            $inspection->loadMissing([
                'project',
                'category:id,name',
                'workPackage:id,name',
                'photos' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
                'statusLogs' => fn ($query) => $query->orderBy('id'),
            ]);

            $contents = Pdf::loadView('inspection-report', [
                'logo' => $this->logoDataUri(),
                'projectName' => $inspection->project->name.' · PT Jaya CM',
                'inspection' => [
                    'document_number' => $inspection->document_number,
                    'inspection_date' => $inspection->inspected_at->format('d/m/Y'),
                    'category' => $inspection->category?->name ?? '-',
                    'work_area' => $this->workArea($inspection),
                    'inspector_name' => $inspection->inspector_name,
                    'description' => $this->normalizer->normalize($inspection->description),
                    'follow_up' => $this->normalizer->normalize($inspection->follow_up),
                    'status_awal' => $this->initialStatus($inspection),
                ],
                'photos' => $this->photos($inspection),
            ])->setPaper('a4')->setWarnings(false)->output();

            $path = "inspection-reports/{$inspection->project_id}/{$inspection->getKey()}/sir-v{$version}.pdf";

            if (! Storage::disk('local')->put($path, $contents)) {
                throw new RuntimeException('PDF SIR gagal disimpan.');
            }

            return InspectionReport::create([
                'inspection_id' => $inspection->getKey(),
                'version' => $version,
                'file_path' => $path,
                'generated_by' => $actor->getKey(),
            ]);
        });
    }

    private function logoDataUri(): ?string
    {
        $path = public_path('images/logo/logo-01.png');

        if (! is_file($path)) {
            return null;
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            return null;
        }

        return 'data:'.(mime_content_type($path) ?: 'image/png').';base64,'.base64_encode($contents);
    }

    private function workArea(Inspection $inspection): string
    {
        return implode(' · ', array_filter([
            $inspection->workPackage?->name,
            $inspection->work_area,
        ]));
    }

    private function initialStatus(Inspection $inspection): string
    {
        $first = $inspection->statusLogs->first();

        return $this->statusLabel($first?->from_status ?? $first?->to_status ?? $inspection->status->value);
    }

    private function photos(Inspection $inspection): array
    {
        $photos = [];

        foreach ($inspection->photos as $photo) {
            $contents = Storage::disk($photo->disk)->get($photo->path);

            if ($contents === null) {
                continue;
            }

            $photos[] = [
                'data_uri' => 'data:'.$photo->mime_type.';base64,'.base64_encode($contents),
                'caption' => $photo->caption ?? $photo->original_name ?? 'Foto',
            ];
        }

        return $photos;
    }

    private function statusLabel(?string $status): string
    {
        if ($status === null) {
            return '-';
        }

        return InspectionStatus::tryFrom($status)?->label() ?? $status;
    }
}

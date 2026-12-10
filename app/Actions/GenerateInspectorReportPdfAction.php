<?php

namespace App\Actions;

use App\Models\Project;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;

class GenerateInspectorReportPdfAction
{
    /** @param array<string, mixed> $report */
    public function execute(User $actor, Project $project, array $report): string
    {
        /** @var array<string, mixed> $sir */
        $sir = $report['sir'];
        /** @var array<string, mixed> $summary */
        $summary = $sir['summary'];
        /** @var array<string, mixed> $filters */
        $filters = $report['filters'];
        /** @var array<int, array<string, mixed>> $categories */
        $categories = $sir['categories'];

        return Pdf::loadView('inspector-report', [
            'logo' => $this->logoDataUri(),
            'projectName' => $project->name.' · PT Jaya CM',
            'filters' => $this->filters($filters),
            'monitoring' => [
                ['label' => 'Total SIR', 'value' => $this->integer($summary['total'])],
                ['label' => 'SIR Closed', 'value' => $this->integer($summary['closed'])],
                ['label' => 'SIR Open', 'value' => $this->integer($summary['open'])],
                ['label' => 'Closing Rate', 'value' => $this->percent($summary['closing_rate'])],
            ],
            'distribution' => array_map(fn (array $row): array => [
                'name' => (string) $row['name'],
                'total' => $this->integer($row['total']),
                'percent' => $this->percent($row['percent']),
            ], $categories),
            'performance' => array_map(fn (array $row): array => [
                'name' => (string) $row['name'],
                'total' => $this->integer($row['total']),
                'closed' => $this->integer($row['closed']),
                'open' => $this->integer($row['open']),
                'closing_rate' => $this->percent($row['closing_rate']),
            ], $categories),
            'generated_at' => now()->format('d/m/Y H:i'),
            'generated_by' => $actor->name,
        ])->setPaper('a4', 'portrait')->setWarnings(false)->output();
    }

    /** @param array<string, mixed> $filters @return array<int, array{label: string, value: string}> */
    private function filters(array $filters): array
    {
        $period = (string) $filters['period'];
        $groupScope = (string) $filters['group_scope'];
        $aging = (string) $filters['aging'];

        return [
            ['label' => 'Periode', 'value' => match ($period) {
                '7d' => '7 hari terakhir',
                '30d' => '30 hari terakhir',
                'month' => 'Bulan ini',
                default => 'Semua',
            }],
            ['label' => 'Lingkup tim', 'value' => $groupScope === 'mine' ? 'Tim saya' : 'Semua tim'],
            ['label' => 'Tim', 'value' => $filters['group_name'] === null ? 'Semua tim' : (string) $filters['group_name']],
            ['label' => 'Kategori', 'value' => $filters['category_name'] === null ? 'Semua kategori' : (string) $filters['category_name']],
            ['label' => 'Umur SIR open', 'value' => match ($aging) {
                'lt7' => '< 7 hari',
                '7to13' => '7–13 hari',
                'gte14' => '≥ 14 hari',
                default => 'Semua umur',
            }],
        ];
    }

    private function integer(mixed $value): string
    {
        return number_format((int) $value, 0, ',', '.');
    }

    private function percent(mixed $value): string
    {
        if ($value === null) {
            return '—';
        }

        return number_format((float) $value, 1, ',', '.').'%';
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
}

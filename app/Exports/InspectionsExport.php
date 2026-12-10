<?php

namespace App\Exports;

use App\Models\Inspection;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithFreezePane;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

class InspectionsExport implements FromQuery, WithColumnWidths, WithCustomStartCell, WithDrawings, WithEvents, WithFreezePane, WithHeadings, WithMapping
{
    private const HEADER_ROW = 4;

    private const FIRST_DATA_ROW = 5;

    /** @var array<int, string> */
    private const INDONESIAN_MONTHS = [
        'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember',
    ];

    /** @var array<int, string|null> Jalur file foto (atau null) per baris data, mengikuti urutan map(). */
    private array $photoPaths = [];

    /** @param Builder<Inspection> $query */
    public function __construct(
        private readonly Builder $query,
        private readonly ?string $projectName = null,
        private readonly ?string $projectCode = null,
    ) {}

    /** @return Builder<Inspection> */
    public function query(): Builder
    {
        return $this->query->with('findingPhotos');
    }

    public function startCell(): string
    {
        return 'A'.self::HEADER_ROW;
    }

    public function freezePane(): string
    {
        return 'A'.self::FIRST_DATA_ROW;
    }

    /** @return array<string, int> */
    public function columnWidths(): array
    {
        return [
            'A' => 16,
            'B' => 16,
            'C' => 16,
            'D' => 16,
            'E' => 22,
            'F' => 20,
            'G' => 40,
            'H' => 18,
            'I' => 30,
            'J' => 10,
        ];
    }

    /** @return array<int, string> */
    public function headings(): array
    {
        return [
            'No. Dokumen',
            'Tanggal Inspeksi',
            'Kategori',
            'Inspector',
            'Nama Pekerjaan',
            'Area Pekerjaan',
            'Temuan',
            'Foto',
            'Tindak Lanjut',
            'Status',
        ];
    }

    /** @return array<int, mixed> */
    public function map(mixed $row): array
    {
        if (! $row instanceof Inspection) {
            $this->photoPaths[] = null;

            return [];
        }

        $photo = $row->findingPhotos->first();
        $this->photoPaths[] = $photo !== null && Storage::disk($photo->disk)->exists($photo->path)
            ? Storage::disk($photo->disk)->path($photo->path)
            : null;

        return [
            $row->document_number,
            $row->inspected_at === null ? '' : $this->formatDate($row->inspected_at),
            $row->category?->name ?? '',
            $row->inspector_name,
            $row->work_name ?? '',
            $row->work_area,
            $this->plainText($row->description),
            $photo?->original_name ?? '',
            $this->plainText($row->follow_up),
            $row->status->label(),
        ];
    }

    /** @return array<int, Drawing> */
    public function drawings(): array
    {
        $drawings = [];

        $logoPath = public_path('images/logo/logo-01.png');
        if (is_file($logoPath)) {
            $logo = new Drawing;
            $logo->setName('Logo');
            $logo->setPath($logoPath);
            $logo->setCoordinates('A1');
            $logo->setHeight(36);
            $logo->setResizeProportional(true);
            $drawings[] = $logo;
        }

        foreach ($this->photoPaths as $index => $path) {
            if ($path === null) {
                continue;
            }

            $drawing = new Drawing;
            $drawing->setPath($path);
            $drawing->setCoordinates('H'.(self::FIRST_DATA_ROW + $index));
            $drawing->setHeight(64);
            $drawing->setResizeProportional(true);
            $drawings[] = $drawing;
        }

        return $drawings;
    }

    /** @return array<string, callable> */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();

                $sheet->mergeCells('A2:J2');
                $sheet->setCellValue('A2', 'SITE INSPECTION REPORT');
                $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(16);
                $sheet->getRowDimension(2)->setRowHeight(24);

                if ($this->projectName !== null) {
                    $projectLabel = 'Proyek: '.$this->projectName.($this->projectCode !== null ? " ({$this->projectCode})" : '');
                    $sheet->mergeCells('A3:J3');
                    $sheet->setCellValue('A3', $projectLabel);
                    $sheet->getStyle('A3')->getFont()->setSize(11)->setItalic(true);
                }

                $sheet->getRowDimension(1)->setRowHeight(28);
                $sheet->getRowDimension(self::HEADER_ROW)->setRowHeight(30);
                $headerStyle = $sheet->getStyle('A'.self::HEADER_ROW.':J'.self::HEADER_ROW);
                $headerStyle->getFont()->setBold(true);
                $headerStyle->getFill()->setFillType('solid')->getStartColor()->setRGB('D9E2F3');
                $headerStyle->getAlignment()->setHorizontal('center')->setVertical('center')->setWrapText(true);

                $highestRow = $sheet->getHighestRow();
                if ($highestRow >= self::FIRST_DATA_ROW) {
                    foreach (['E', 'F', 'G', 'I'] as $column) {
                        $sheet->getStyle("{$column}".self::FIRST_DATA_ROW.":{$column}{$highestRow}")
                            ->getAlignment()->setVertical('top')->setWrapText(true);
                    }

                    $sheet->getStyle('A'.self::HEADER_ROW.":J{$highestRow}")->getBorders()
                        ->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new Color('BFBFBF'));
                }

                foreach ($this->photoPaths as $index => $path) {
                    if ($path !== null) {
                        $sheet->getRowDimension(self::FIRST_DATA_ROW + $index)->setRowHeight(52);
                    }
                }
            },
        ];
    }

    private function formatDate(CarbonInterface $date): string
    {
        return $date->day.' '.self::INDONESIAN_MONTHS[$date->month - 1].' '.$date->year;
    }

    private function plainText(?string $html): string
    {
        $text = html_entity_decode(strip_tags($html ?? ''), ENT_QUOTES, 'UTF-8');

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }
}

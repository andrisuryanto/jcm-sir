<?php

namespace App\Exports;

use App\Enums\ApprovalStatus;
use App\Models\Memo;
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

class MemosExport implements FromQuery, WithColumnWidths, WithCustomStartCell, WithDrawings, WithEvents, WithFreezePane, WithHeadings, WithMapping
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

    /** @param Builder<Memo> $query */
    public function __construct(
        private readonly Builder $query,
        private readonly ?string $projectName = null,
        private readonly ?string $projectCode = null,
    ) {}

    /** @return Builder<Memo> */
    public function query(): Builder
    {
        return $this->query->with('photos');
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
            'A' => 18,
            'B' => 15,
            'C' => 18,
            'D' => 18,
            'E' => 22,
            'F' => 24,
            'G' => 20,
            'H' => 45,
            'I' => 35,
            'J' => 18,
            'K' => 18,
            'L' => 15,
            'M' => 15,
        ];
    }

    /** @return array<int, string> */
    public function headings(): array
    {
        return [
            'No. Dokumen',
            'Tanggal Terbit',
            'Aspek',
            'Dikeluarkan Oleh',
            'Kepada',
            'Nama Pekerjaan',
            'Area Pekerjaan',
            'Isi Memo',
            'Instruksi',
            'Foto',
            'Status',
            'Tanggal Diterima',
            'Tanggal Ditutup',
        ];
    }

    /** @return array<int, mixed> */
    public function map(mixed $row): array
    {
        if (! $row instanceof Memo) {
            $this->photoPaths[] = null;

            return [];
        }

        $photo = $row->photos->first();
        $this->photoPaths[] = $photo !== null && Storage::disk($photo->disk)->exists($photo->path)
            ? Storage::disk($photo->disk)->path($photo->path)
            : null;

        return [
            $row->document_number ?? 'Memo #'.$row->getKey(),
            $this->formatDate($row->issued_at),
            $row->aspects->pluck('name')->implode(', '),
            $row->issuer_name,
            $row->addressee,
            $row->work_name ?? '',
            $row->work_area,
            $this->plainText($row->body),
            $this->plainText($row->instruction),
            $photo?->original_name ?? '',
            $this->statusLabel($row),
            $this->formatDate($row->received_at),
            $this->formatDate($row->closed_at),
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
            $drawing->setCoordinates('J'.(self::FIRST_DATA_ROW + $index));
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

                $sheet->mergeCells('A2:M2');
                $sheet->setCellValue('A2', 'MEMO');
                $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(16);
                $sheet->getRowDimension(2)->setRowHeight(24);

                if ($this->projectName !== null) {
                    $projectLabel = 'Proyek: '.$this->projectName.($this->projectCode !== null ? " ({$this->projectCode})" : '');
                    $sheet->mergeCells('A3:M3');
                    $sheet->setCellValue('A3', $projectLabel);
                    $sheet->getStyle('A3')->getFont()->setSize(11)->setItalic(true);
                }

                $sheet->getRowDimension(1)->setRowHeight(28);
                $sheet->getRowDimension(self::HEADER_ROW)->setRowHeight(30);
                $headerStyle = $sheet->getStyle('A'.self::HEADER_ROW.':M'.self::HEADER_ROW);
                $headerStyle->getFont()->setBold(true);
                $headerStyle->getFill()->setFillType('solid')->getStartColor()->setRGB('D9E2F3');
                $headerStyle->getAlignment()->setHorizontal('center')->setVertical('center')->setWrapText(true);

                $highestRow = $sheet->getHighestRow();
                if ($highestRow >= self::FIRST_DATA_ROW) {
                    foreach (['C', 'E', 'F', 'G', 'H', 'I'] as $column) {
                        $sheet->getStyle("{$column}".self::FIRST_DATA_ROW.":{$column}{$highestRow}")
                            ->getAlignment()->setVertical('top')->setWrapText(true);
                    }

                    $sheet->getStyle('A'.self::HEADER_ROW.":M{$highestRow}")->getBorders()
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

    private function statusLabel(Memo $memo): string
    {
        if ($memo->approval_status === ApprovalStatus::Pending) {
            return 'Menunggu Persetujuan';
        }

        if ($memo->approval_status === ApprovalStatus::Rejected) {
            return 'Ditolak';
        }

        if ($memo->status === null) {
            return $memo->approval_status->label();
        }

        if ($memo->isOverdue()) {
            return 'Terlambat';
        }

        return $memo->status->label();
    }

    private function formatDate(?CarbonInterface $date): string
    {
        if ($date === null) {
            return '';
        }

        return $date->day.' '.self::INDONESIAN_MONTHS[$date->month - 1].' '.$date->year;
    }

    private function plainText(?string $html): string
    {
        $text = html_entity_decode(strip_tags($html ?? ''), ENT_QUOTES, 'UTF-8');

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }
}

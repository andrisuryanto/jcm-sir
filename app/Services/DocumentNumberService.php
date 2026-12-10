<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Models\DocumentSequence;
use App\Models\Project;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DocumentNumberService
{
    private const ROMAN_MONTHS = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    /**
     * Hasilkan nomor dokumen berikutnya untuk proyek (urutan reset per tahun).
     *
     * PENTING: metode ini HARUS dipanggil di dalam DB::transaction yang SAMA
     * dengan pembuatan Inspection. Jangan bungkus dengan transaksi terpisah.
     * Dengan begitu:
     *   - Jika penyimpanan inspeksi gagal, increment di-rollback bersama.
     *   - lockForUpdate() menjaga nomor tetap unik saat ada simpan bersamaan.
     *
     * Contoh pemakaian:
     *   DB::transaction(function () use ($project, $data) {
     *       $number = app(DocumentNumberService::class)->next($project);
     *       Inspection::create([...$data, 'document_number' => $number]);
     *   });
     */
    public function next(
        Project $project,
        ?CarbonInterface $date = null,
        DocumentType|string $documentType = DocumentType::Inspection,
    ): string {
        $date ??= now();
        $type = $this->normalizeType($documentType);

        // createOrFirst aman terhadap race condition saat baris tahun baru dibuat bersamaan.
        $sequence = DocumentSequence::query()->createOrFirst(
            ['project_id' => $project->id, 'document_type' => $type->value, 'year' => $date->year],
            ['last_number' => 0],
        );

        // Kunci baris agar tidak ada dua request yang mendapat nomor yang sama.
        // Harus berjalan di dalam transaksi pemanggil.
        $locked = DocumentSequence::query()
            ->whereKey($sequence->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        $locked->increment('last_number');

        return $this->format(
            $this->patternFor($project, $type),
            $project->code,
            $locked->last_number,
            $date,
        );
    }

    /** Pratinjau tanpa menaikkan urutan; dipakai wizard setup Phase 3. */
    public function preview(Project $project, DocumentType|string $documentType, ?CarbonInterface $date = null): string
    {
        $date ??= now();

        return $this->format(
            $this->patternFor($project, $this->normalizeType($documentType)),
            $project->code,
            1,
            $date,
        );
    }

    /** @throws InvalidArgumentException */
    public function assertValidPattern(string $pattern): void
    {
        // ASSUMPTION: pola minimal memuat {seq} dan {year} agar nomor tetap unik per tahun.
        foreach (['{seq}', '{year}'] as $token) {
            if (! str_contains($pattern, $token)) {
                throw new InvalidArgumentException("Format nomor harus memuat token {$token}.");
            }
        }
    }

    private function normalizeType(DocumentType|string $documentType): DocumentType
    {
        return $documentType instanceof DocumentType
            ? $documentType
            : DocumentType::fromValue($documentType);
    }

    private function patternFor(Project $project, DocumentType $documentType): string
    {
        return match ($documentType) {
            DocumentType::Inspection => $project->number_format,
            DocumentType::Memo => $project->memo_number_format,
        };
    }

    private function format(string $pattern, string $code, int $seq, CarbonInterface $date): string
    {
        return strtr($pattern, [
            '{seq}' => str_pad((string) $seq, 3, '0', STR_PAD_LEFT),
            '{month_roman}' => self::ROMAN_MONTHS[$date->month],
            '{year}' => (string) $date->year,
            '{code}' => $code,
        ]);
    }
}

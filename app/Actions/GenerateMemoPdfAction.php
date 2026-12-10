<?php

namespace App\Actions;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStatus;
use App\Models\Approval;
use App\Models\Memo;
use App\Models\MemoPhoto;
use App\Models\User;
use App\Services\TiptapTextNormalizer;
use Barryvdh\DomPDF\Facade\Pdf;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Facades\Storage;

class GenerateMemoPdfAction
{
    public function __construct(private readonly TiptapTextNormalizer $normalizer) {}

    public function execute(User $actor, Memo $memo, string $mode): string
    {
        $memo->loadMissing([
            'project:id,code,name,settings',
            'inspection:id,document_number,work_area,status',
            'workPackage:id,name',
            'aspects:id,name',
            'photos' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
            'approvals' => fn ($query) => $query->with('decider:id,name')->latest('id'),
        ]);

        $isFinal = $mode === 'final' && $memo->isPublished();
        $approval = $memo->approvals->first(
            fn (Approval $item) => $item->status === ApprovalDecision::Approved
                && $item->verification_token !== null,
        );
        $verificationUrl = ($isFinal
            && $memo->approval_status === ApprovalStatus::Approved
            && $approval?->verification_token !== null)
            ? route('verification.show', $approval->verification_token)
            : null;

        return Pdf::loadView('memo-report', [
            'logo' => $this->logoDataUri(),
            'projectName' => $memo->project->name.' · PT Jaya CM',
            'label' => $isFinal ? 'FINAL' : 'DRAFT',
            'memo' => [
                'document_number' => $memo->document_number ?? '-',
                'issued_at' => $memo->issued_at?->format('d/m/Y') ?? '-',
                'status' => $memo->approval_status->label(),
                'addressee' => $memo->addressee,
                'attention_to' => $memo->attention_to ?? '-',
                'aspect' => $memo->aspects->pluck('name')->join(', ') ?: '-',
                'inspection_number' => $memo->inspection?->document_number ?? '-',
                'work_name' => $memo->work_name ?? $memo->workPackage?->name ?? '-',
                'work_area' => $memo->work_area,
                'issuer_name' => $memo->issuer_name,
                'issuer_position' => $memo->issuer_position ?? '-',
                'cc' => implode(', ', $memo->cc ?? []) ?: '-',
                'deadline_at' => $memo->deadlineAt()?->format('d/m/Y') ?? '-',
                'received_at' => $memo->received_at?->format('d/m/Y') ?? '-',
                'closed_at' => $memo->closed_at?->format('d/m/Y') ?? '-',
                'closing_note' => $memo->closing_note,
                'body' => $this->normalizer->normalize($memo->body),
                'instruction' => $this->normalizer->normalize($memo->instruction),
            ],
            'aspects' => $memo->aspects
                ->map(fn ($aspect): array => ['name' => $aspect->name, 'checked' => true])
                ->values()
                ->all(),
            'photos' => $this->photos($memo),
            'approval' => $isFinal && $memo->approval_status === ApprovalStatus::Approved
                ? [
                    'name' => $approval?->approver_name ?? $approval?->decider?->name ?? '-',
                    'position' => $approval?->approver_position
                        ?? $approval?->approver_job_title
                        ?? '-',
                    'decided_at' => $approval?->decided_at?->format('d/m/Y H:i') ?? '-',
                    'verification_url' => $verificationUrl,
                    'verification_qr' => $this->verificationQrDataUri($verificationUrl),
                ]
                : null,
            'published_without_approval' => $isFinal
                && $memo->approval_status === ApprovalStatus::NotRequired,
            'generated_at' => now()->format('d/m/Y H:i'),
            'generated_by' => $actor->name,
        ])->setPaper('a4')->setWarnings(false)->output();
    }

    private function verificationQrDataUri(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        return (new Builder(
            writer: new PngWriter,
            data: $url,
            size: 320,
            margin: 8,
        ))->build()->getDataUri();
    }

    private function photos(Memo $memo): array
    {
        $photos = [];

        foreach ($memo->photos as $photo) {
            $contents = Storage::disk($photo->disk)->get($photo->path);

            if ($contents === null) {
                continue;
            }

            $photos[] = [
                'data_uri' => 'data:'.$photo->mime_type.';base64,'.base64_encode($contents),
                'caption' => $this->caption($photo),
            ];
        }

        return $photos;
    }

    private function caption(MemoPhoto $photo): string
    {
        $label = $photo->type?->label() ?? 'Foto';
        $caption = $photo->caption ?? $photo->original_name;

        return $caption === null ? $label : $label.' · '.$caption;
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

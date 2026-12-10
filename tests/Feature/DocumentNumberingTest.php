<?php

namespace Tests\Feature;

use App\Enums\DocumentType;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\SystemRole;
use App\Models\DocumentSequence;
use App\Models\InspectionCategory;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkArea;
use App\Models\WorkPackage;
use App\Services\ActiveProjectService;
use App\Services\DocumentNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentNumberingTest extends TestCase
{
    use RefreshDatabase;

    public function test_sir_creation_still_increments_one_sequence_per_year(): void
    {
        Storage::fake('local');

        $project = $this->project('SIRSEQ');
        $category = InspectionCategory::create([
            'project_id' => $project->id,
            'name' => 'Struktur',
        ]);

        $inspector = User::factory()->create([
            'nrp' => 'NRPSIRSEQ01',
            'system_role' => SystemRole::User,
        ]);
        $project->users()->attach($inspector->id, [
            'role' => ProjectRole::Inspector->value,
            'position_title' => 'Inspector',
        ]);

        $workPackage = WorkPackage::create([
            'project_id' => $project->id,
            'name' => 'Pekerjaan Struktur',
        ]);
        $workArea = WorkArea::create([
            'project_id' => $project->id,
            'name' => 'Area A',
        ]);

        foreach (['satu.jpg', 'dua.jpg'] as $fileName) {
            $this->actingAs($inspector)
                ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
                ->post(route('findings.store'), [
                    'category_id' => $category->id,
                    'inspector_name' => $inspector->name,
                    'inspected_at' => now()->toDateTimeString(),
                    'work_package_id' => $workPackage->id,
                    'work_area_id' => $workArea->id,
                    'description' => 'Temuan lapangan',
                    'photos' => [UploadedFile::fake()->image($fileName)],
                ])
                ->assertRedirect(route('findings.index'));
        }

        $this->assertSame(
            ['SIR/001/SIRSEQ/'.now()->year, 'SIR/002/SIRSEQ/'.now()->year],
            $project->inspections()->orderBy('id')->pluck('document_number')->all(),
        );

        $this->assertDatabaseHas('document_sequences', [
            'project_id' => $project->id,
            'document_type' => 'inspection',
            'year' => now()->year,
            'last_number' => 2,
        ]);
    }

    public function test_memo_and_inspection_sequences_are_independent(): void
    {
        $project = $this->project('MEMSEQ');
        $numbers = app(DocumentNumberService::class);

        $sir = $numbers->next($project, now(), DocumentType::Inspection);
        $memo = $numbers->next($project, now(), DocumentType::Memo);
        $sirAgain = $numbers->next($project, now(), 'sir');

        $this->assertSame('SIR/001/MEMSEQ/'.now()->year, $sir);
        $this->assertSame('MEMO/001/MEMSEQ/'.now()->year, $memo);
        $this->assertSame('SIR/002/MEMSEQ/'.now()->year, $sirAgain);

        $this->assertSame(2, DocumentSequence::query()->where('project_id', $project->id)->count());
        $this->assertSame(2, DocumentSequence::query()
            ->where('project_id', $project->id)
            ->where('document_type', DocumentType::Inspection)
            ->value('last_number'));
        $this->assertSame(1, DocumentSequence::query()
            ->where('project_id', $project->id)
            ->where('document_type', DocumentType::Memo)
            ->value('last_number'));

        $this->assertSame(
            'MEMO/001/MEMSEQ/'.now()->year,
            $numbers->preview($project, 'memo'),
        );
        $this->assertSame(
            'SIR/001/MEMSEQ/'.now()->year,
            $numbers->preview($project, 'inspection'),
        );
    }

    public function test_existing_legacy_sequence_row_is_reused_by_default_type(): void
    {
        $project = $this->project('LEGACY');

        DocumentSequence::query()->create([
            'project_id' => $project->id,
            'year' => now()->year,
            'last_number' => 7,
        ]);

        $number = DB::transaction(fn () => app(DocumentNumberService::class)->next($project));

        $this->assertSame('SIR/008/LEGACY/'.now()->year, $number);
        $this->assertSame(1, DocumentSequence::query()->where('project_id', $project->id)->count());
    }

    private function project(string $code): Project
    {
        return Project::create([
            'code' => $code,
            'name' => 'Proyek '.$code,
            'status' => ProjectStatus::Active,
            'number_format' => 'SIR/{seq}/{code}/{year}',
            'memo_number_format' => 'MEMO/{seq}/{code}/{year}',
        ]);
    }
}

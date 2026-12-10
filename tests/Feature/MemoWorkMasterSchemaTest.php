<?php

namespace Tests\Feature;

use App\Models\Memo;
use App\Models\WorkPackage;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MemoWorkMasterSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_memo_work_master_columns_exist(): void
    {
        $this->assertTrue(Schema::hasColumns('work_packages', [
            'contractor',
            'attention_to',
        ]));
        $this->assertTrue(Schema::hasColumns('memos', [
            'work_package_id',
            'work_name_needs_review',
        ]));
    }

    public function test_memo_can_reference_work_package_with_contractor_and_review_flag(): void
    {
        $memo = Memo::factory()->create();

        $package = WorkPackage::create([
            'project_id' => $memo->project_id,
            'name' => 'Pengecoran Kolom Struktur',
            'contractor' => 'PT XYZ',
            'attention_to' => 'Manager Konstruksi',
        ]);

        $memo->update([
            'work_package_id' => $package->id,
            'work_name' => $package->name,
            'work_name_needs_review' => true,
        ]);

        $this->assertInstanceOf(BelongsTo::class, $memo->workPackage());
        $this->assertInstanceOf(HasMany::class, $package->memos());
        $this->assertTrue($memo->fresh()->workPackage->is($package));
        $this->assertTrue($memo->fresh()->work_name_needs_review);
        $this->assertSame('PT XYZ', $package->fresh()->contractor);
        $this->assertSame('Manager Konstruksi', $package->fresh()->attention_to);
    }
}

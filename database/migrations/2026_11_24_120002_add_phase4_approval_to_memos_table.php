<?php

use App\Enums\ApprovalStatus;
use App\Enums\MemoStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('memos', function (Blueprint $table): void {
            $table->string('approval_status', 20)
                ->default(ApprovalStatus::Draft->value)
                ->after('document_number');
            $table->date('issued_at')->nullable()->change();
            $table->string('status', 20)->nullable()->change();
        });

        DB::table('memos')
            ->whereNotNull('document_number')
            ->update(['approval_status' => ApprovalStatus::NotRequired->value]);

        DB::table('memos')
            ->whereNull('document_number')
            ->update([
                'approval_status' => ApprovalStatus::Draft->value,
                'issued_at' => null,
                'status' => null,
            ]);
    }

    public function down(): void
    {
        DB::table('memos')
            ->whereNull('status')
            ->update(['status' => MemoStatus::Open->value]);

        DB::table('memos')
            ->whereNull('issued_at')
            ->update(['issued_at' => DB::raw('COALESCE(DATE(created_at), CURRENT_DATE)')]);

        Schema::table('memos', function (Blueprint $table): void {
            $table->date('issued_at')->nullable(false)->change();
            $table->string('status', 20)->default(MemoStatus::Open->value)->nullable(false)->change();
        });

        Schema::table('memos', function (Blueprint $table): void {
            $table->dropColumn('approval_status');
        });
    }
};

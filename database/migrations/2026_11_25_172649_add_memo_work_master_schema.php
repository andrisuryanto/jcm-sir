<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_packages', function (Blueprint $table): void {
            $table->string('contractor', 150)->nullable()->after('name');
            $table->string('attention_to', 150)->nullable()->after('contractor');
        });

        Schema::table('memos', function (Blueprint $table): void {
            $table->foreignId('work_package_id')->nullable()->after('work_name')
                ->constrained('work_packages')->nullOnDelete();
            $table->boolean('work_name_needs_review')
                ->default(false)
                ->after('work_package_id');
        });
    }

    public function down(): void
    {
        Schema::table('memos', function (Blueprint $table): void {
            $table->dropForeign(['work_package_id']);
            $table->dropColumn(['work_package_id', 'work_name_needs_review']);
        });

        Schema::table('work_packages', function (Blueprint $table): void {
            $table->dropColumn(['contractor', 'attention_to']);
        });
    }
};

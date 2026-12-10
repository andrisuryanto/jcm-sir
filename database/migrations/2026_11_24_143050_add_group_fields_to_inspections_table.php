<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inspections', function (Blueprint $table): void {
            $table->foreignId('group_id')
                ->nullable()
                ->after('category_id')
                ->constrained('inspection_groups')
                ->restrictOnDelete();
            $table->foreignId('updated_by')
                ->nullable()
                ->after('closed_by')
                ->constrained('users')
                ->nullOnDelete();
            $table->index(['project_id', 'group_id']);
        });
    }

    public function down(): void
    {
        Schema::table('inspections', function (Blueprint $table): void {
            $table->dropIndex(['project_id', 'group_id']);
            $table->dropConstrainedForeignId('updated_by');
            $table->dropConstrainedForeignId('group_id');
        });
    }
};

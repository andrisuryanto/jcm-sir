<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_sequences', function (Blueprint $table): void {
            $table->string('document_type', 30)
                ->default('inspection')
                ->after('project_id');
            // MySQL memakai unique lama sebagai indeks pendukung FK project_id.
            $table->index('project_id');

            $table->dropUnique(['project_id', 'year']);
            $table->unique(['project_id', 'document_type', 'year']);
        });
    }

    public function down(): void
    {
        Schema::table('document_sequences', function (Blueprint $table): void {
            $table->dropUnique(['project_id', 'document_type', 'year']);
            $table->unique(['project_id', 'year']);
            $table->dropColumn('document_type');
            $table->dropIndex(['project_id']);
        });
    }
};

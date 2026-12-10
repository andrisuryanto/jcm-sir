<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained();
            $table->string('document_number', 60);
            $table->foreignId('category_id')->constrained('inspection_categories');
            $table->foreignId('created_by')->constrained('users');

            // Salinan saat dokumen dibuat, agar dokumen lama tidak berubah bila data pengguna berubah.
            $table->string('inspector_name', 100);
            $table->string('inspector_position', 100)->nullable();

            $table->dateTime('inspected_at');
            $table->string('work_area', 150);
            $table->text('description');
            $table->text('follow_up')->nullable();

            $table->string('status', 20)->default('open');
            $table->dateTime('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users');
            $table->text('closing_note')->nullable();

            // Field tambahan per proyek (belum dipakai di Phase 1).
            $table->json('extra_data')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['project_id', 'document_number']);
            $table->index(['project_id', 'status']);
            $table->index(['project_id', 'category_id']);
            $table->index(['project_id', 'inspected_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inspections');
    }
};

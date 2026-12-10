<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('memos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained();
            $table->foreignId('inspection_id')->constrained();
            // Nullable sebagai persiapan Phase 4: draft belum bernomor resmi.
            $table->string('document_number', 60)->nullable();
            $table->foreignId('aspect_id')->constrained('memo_aspects');
            $table->foreignId('created_by')->constrained('users');
            $table->string('issuer_name', 100);
            $table->string('issuer_position', 100)->nullable();
            $table->string('addressee', 150);
            $table->string('attention_to', 150)->nullable();
            $table->string('work_name', 150)->nullable();
            $table->string('work_area', 150);
            $table->text('body');
            $table->text('instruction');
            $table->json('cc')->nullable();
            $table->unsignedSmallInteger('deadline_days');
            $table->date('issued_at');
            $table->date('received_at')->nullable();
            $table->string('status', 20)->default('open');
            $table->dateTime('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users');
            $table->text('closing_note')->nullable();
            $table->json('extra_data')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['project_id', 'document_number']);
            $table->index(['project_id', 'status']);
            $table->index(['inspection_id']);
            $table->index(['project_id', 'issued_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('memos');
    }
};

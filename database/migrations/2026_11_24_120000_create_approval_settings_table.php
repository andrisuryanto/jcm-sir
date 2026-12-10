<?php

use App\Enums\DocumentType;
use App\Enums\ProjectRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('document_type', 30)->default(DocumentType::Memo->value);
            $table->boolean('is_required')->default(true);
            $table->string('approver_role', 20)->default(ProjectRole::ProjectHead->value);
            $table->timestamps();

            $table->unique(['project_id', 'document_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_settings');
    }
};

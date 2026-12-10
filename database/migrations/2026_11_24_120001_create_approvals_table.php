<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approvals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('approvable_type', 60);
            $table->unsignedBigInteger('approvable_id');
            $table->unsignedSmallInteger('round');
            $table->string('status', 20);
            $table->foreignId('submitted_by')->constrained('users');
            $table->dateTime('submitted_at');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->string('verification_token', 64)->nullable()->unique();
            $table->string('approver_name', 100)->nullable();
            $table->string('approver_position', 100)->nullable();
            $table->string('approver_job_title', 100)->nullable();
            $table->unsignedTinyInteger('approver_job_title_level')->nullable();
            $table->timestamps();

            $table->unique(['approvable_type', 'approvable_id', 'round']);
            $table->index(['approvable_type', 'approvable_id']);
            $table->index(['project_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approvals');
    }
};

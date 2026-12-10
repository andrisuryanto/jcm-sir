<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_activation_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('project_code', 3);
            $table->string('requester_nrp', 30)->index();
            $table->string('requester_name');
            $table->string('status', 20)->default('pending');
            $table->timestamp('processed_at')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('project_code');
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_activation_requests');
    }
};

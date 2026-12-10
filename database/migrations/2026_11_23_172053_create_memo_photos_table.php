<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('memo_photos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('memo_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_photo_id')->nullable()->constrained('inspection_photos')->nullOnDelete();
            $table->string('type', 20)->default('documentation');
            $table->string('disk', 20)->default('local');
            $table->string('path', 255);
            $table->string('original_name', 150)->nullable();
            $table->string('mime_type', 50);
            $table->unsignedInteger('size_bytes');
            $table->string('caption', 200)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreignId('uploaded_by')->constrained('users');
            $table->timestamps();

            $table->index(['memo_id', 'type']);
            $table->index('source_photo_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('memo_photos');
    }
};

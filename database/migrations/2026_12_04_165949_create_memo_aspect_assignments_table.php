<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('memo_aspect_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('memo_id')->constrained()->cascadeOnDelete();
            $table->foreignId('aspect_id')->constrained('memo_aspects')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['memo_id', 'aspect_id']);
            $table->index(['aspect_id']);
        });

        $now = now();
        DB::table('memos')
            ->whereNotNull('aspect_id')
            ->orderBy('id')
            ->chunkById(500, function ($memos) use ($now): void {
                $rows = $memos->map(fn (object $memo): array => [
                    'memo_id' => $memo->id,
                    'aspect_id' => $memo->aspect_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();

                DB::table('memo_aspect_assignments')->insertOrIgnore($rows);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('memo_aspect_assignments');
    }
};

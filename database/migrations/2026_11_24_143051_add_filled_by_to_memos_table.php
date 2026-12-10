<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('memos', function (Blueprint $table): void {
            $table->foreignId('updated_by')
                ->nullable()
                ->after('closed_by')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('memos', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('updated_by');
        });
    }
};

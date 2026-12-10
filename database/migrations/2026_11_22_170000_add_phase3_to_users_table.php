<?php

use App\Enums\SystemRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 3: NRP sebagai identitas login, peran sistem, dan status akun.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('nrp', 30)->nullable()->unique()->after('id');
        });

        // ASSUMPTION: akun yang dibuat Phase 1 belum punya NRP; hasilkan NRP deterministik
        // agar kolom bisa menjadi wajib tanpa kehilangan akun lama.
        DB::table('users')->whereNull('nrp')->orderBy('id')->each(function (object $user): void {
            DB::table('users')->where('id', $user->id)->update([
                'nrp' => sprintf('NRP%06d', $user->id),
            ]);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('nrp', 30)->nullable(false)->change();
            $table->string('email')->nullable()->change();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('role', 'system_role');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('system_role', 20)->default(SystemRole::User->value)->change();
            $table->unsignedTinyInteger('job_title_level')->nullable()->after('position_title');
            $table->boolean('must_change_password')->default(false)->after('system_role');
            $table->timestamp('last_login_at')->nullable()->after('must_change_password');
            $table->foreignId('created_by')->nullable()->after('last_login_at')
                ->constrained('users')->nullOnDelete();
        });

        DB::table('users')->where('system_role', 'admin')
            ->update(['system_role' => SystemRole::Admin->value]);
        DB::table('users')->where('system_role', '!=', SystemRole::Admin->value)
            ->update(['system_role' => SystemRole::User->value]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['created_by']);
            $table->dropColumn([
                'job_title_level',
                'must_change_password',
                'last_login_at',
                'created_by',
            ]);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('system_role', 'role');
        });

        // ASSUMPTION: email lama wajib diisi; isi placeholder untuk baris yang dikosongkan Phase 3.
        DB::table('users')->whereNull('email')->orderBy('id')->each(function (object $user): void {
            DB::table('users')->where('id', $user->id)->update([
                'email' => sprintf('legacy-%d@consup.invalid', $user->id),
            ]);
        });

        DB::table('users')->where('role', SystemRole::Admin->value)
            ->update(['role' => 'admin']);
        DB::table('users')->where('role', '!=', SystemRole::Admin->value)
            ->update(['role' => 'inspector']);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('email')->nullable(false)->change();
            $table->string('role', 20)->default('inspector')->change();
            $table->dropUnique(['nrp']);
            $table->dropColumn('nrp');
        });
    }
};

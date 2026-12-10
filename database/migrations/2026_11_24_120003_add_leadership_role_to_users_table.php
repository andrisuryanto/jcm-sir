<?php

use App\Enums\DocumentType;
use App\Enums\JobTitleLevel;
use App\Enums\LeadershipRole;
use App\Enums\ProjectRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('leadership_role', 30)
                ->nullable()
                ->after('job_title_level');
        });

        $eligibleProjectIds = DB::table('project_user')
            ->join('users', 'users.id', '=', 'project_user.user_id')
            ->where('users.job_title_level', JobTitleLevel::ProjectLead->value)
            ->whereIn('users.leadership_role', LeadershipRole::values())
            ->where(function ($query): void {
                $query->where('project_user.role', ProjectRole::ProjectHead->value)
                    ->orWhere('users.leadership_role', LeadershipRole::ProjectHead->value);
            })
            ->distinct()
            ->pluck('project_user.project_id');

        DB::table('projects')->orderBy('id')->each(function (object $project) use ($eligibleProjectIds): void {
            DB::table('approval_settings')->insertOrIgnore([
                'project_id' => $project->id,
                'document_type' => DocumentType::Memo->value,
                'is_required' => $eligibleProjectIds->contains($project->id),
                'approver_role' => ProjectRole::ProjectHead->value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('leadership_role');
        });
    }
};

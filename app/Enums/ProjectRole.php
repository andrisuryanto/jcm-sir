<?php

namespace App\Enums;

enum ProjectRole: string
{
    case ProjectAdmin = 'project_admin';
    case ProjectHead = 'project_head';
    case Coordinator = 'coordinator';
    case Inspector = 'inspector';
    case Viewer = 'viewer';

    public function isProjectAdmin(): bool
    {
        return $this === self::ProjectAdmin;
    }

    public function isProjectHead(): bool
    {
        return $this === self::ProjectHead;
    }

    public function canApproveMemo(): bool
    {
        return $this->isProjectHead();
    }

    /** [Asumsi Phase 3] Kompatibilitas lama; bukan untuk otorisasi dokumen Phase 5. */
    public function canCreateInspection(): bool
    {
        return in_array($this, [self::ProjectAdmin, self::Coordinator, self::Inspector], true);
    }

    /** Phase 5: hanya Koordinator dan Inspector yang membuat SIR/memo. */
    public function canCreateDocument(): bool
    {
        return in_array($this, [self::Coordinator, self::Inspector], true);
    }

    public function canSetupProject(): bool
    {
        return $this->isProjectAdmin();
    }

    public function canManageMembers(): bool
    {
        return $this->isProjectAdmin();
    }

    public function label(): string
    {
        return match ($this) {
            self::ProjectAdmin => 'Admin Proyek',
            self::ProjectHead => 'Kepala Proyek',
            self::Coordinator => 'Koordinator',
            self::Inspector => 'Inspector',
            self::Viewer => 'Viewer',
        };
    }

    public static function forJobTitleLevel(?int $level): self
    {
        return $level === JobTitleLevel::ProjectLead->value
            ? self::Coordinator
            : self::Inspector;
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

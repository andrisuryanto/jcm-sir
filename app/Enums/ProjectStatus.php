<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Setup = 'setup';
    case Active = 'active';
    case Archived = 'archived';

    public function isSetup(): bool
    {
        return $this === self::Setup;
    }

    public function isActive(): bool
    {
        return $this === self::Active;
    }

    public function isArchived(): bool
    {
        return $this === self::Archived;
    }

    /** BP-10: proyek setup/tidak aktif tidak boleh dipakai membuat dokumen. */
    public function canCreateDocuments(): bool
    {
        return $this->isActive();
    }

    public function label(): string
    {
        return match ($this) {
            self::Setup => 'Setup',
            self::Active => 'Aktif',
            self::Archived => 'Arsip',
        };
    }
}

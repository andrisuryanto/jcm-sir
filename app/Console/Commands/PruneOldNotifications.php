<?php

namespace App\Console\Commands;

use App\Services\NotificationViewService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('notifications:prune {--days=90 : Hari retensi notifikasi}')]
#[Description('Hapus notifikasi yang lebih tua dari masa retensi.')]
class PruneOldNotifications extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(NotificationViewService $notifications): int
    {
        $days = (int) $this->option('days');

        if ($days < 1) {
            $this->error('Jumlah hari retensi harus lebih besar dari nol.');

            return self::FAILURE;
        }

        $deleted = $notifications->pruneOlderThan($days);
        $this->info("{$deleted} notifikasi lama dihapus.");

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Services\LibraryService;
use Illuminate\Console\Command;

class ExpireReservations extends Command
{
    protected $signature = 'library:expire-reservations';

    protected $description = '1 өдрийн дотор авагдаагүй захиалгуудыг цуцална';

    public function handle(LibraryService $library): int
    {
        $n = $library->expireOverdueReservations();
        $this->info("{$n} захиалга цуцлагдлаа.");

        return self::SUCCESS;
    }
}

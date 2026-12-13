<?php

use Illuminate\Support\Facades\Schedule;

// `php artisan schedule:work` ажиллаж байвал минут тутам шалгана.
// Ажиллаагүй байсан ч хайлт/захиалга/олголтын үед автоматаар шалгагддаг.
Schedule::command('library:expire-reservations')->everyMinute();

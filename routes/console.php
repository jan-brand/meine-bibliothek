<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

\Illuminate\Support\Facades\Schedule::command('library:backup --keep=14')->dailyAt('03:00')->timezone('Europe/Berlin')->withoutOverlapping();

\Illuminate\Support\Facades\Schedule::command('library:backup-full --keep=7')->weeklyOn(7, '04:00')->timezone('Europe/Berlin')->withoutOverlapping();

\Illuminate\Support\Facades\Schedule::command('library:backup-external')->weeklyOn(7, '05:00')->timezone('Europe/Berlin')->withoutOverlapping()->when(fn()=>filled(config('library_backup.external_directory')) && filled(config('library_backup.key_file')));

\Illuminate\Support\Facades\Schedule::call(fn()=>\Illuminate\Support\Facades\DB::table('scan_pairs')->where('expires_at','<=',now())->delete())->hourly();

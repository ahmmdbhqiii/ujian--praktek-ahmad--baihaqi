<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('absensi:tandai-alpa')
    ->everyTenMinutes()
    ->timezone(config('app.timezone', 'Asia/Jakarta'))
    ->withoutOverlapping();
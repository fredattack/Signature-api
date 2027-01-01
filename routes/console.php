<?php

use App\Models\FanNotice;
use App\Models\FanReport;
use App\Models\Session;
use Illuminate\Support\Facades\Schedule;

// The expired sessions leave with their IP address
Schedule::command('model:prune', ['--model' => [Session::class]])->hourly();

// The reports of the fans and what was decided are kept for a year
Schedule::command('model:prune', ['--model' => [FanReport::class, FanNotice::class]])->daily();

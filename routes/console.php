<?php

use App\Models\Session;
use Illuminate\Support\Facades\Schedule;

// The expired sessions leave with their IP address
Schedule::command('model:prune', ['--model' => [Session::class]])->hourly();

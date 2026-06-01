<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('currency:sync')->dailyAt('01:00')->onOneServer();

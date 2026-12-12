<?php

use App\Models\Listing;
use Illuminate\Support\Facades\Schedule;

Schedule::call(fn () => Listing::expire())->everyMinute();

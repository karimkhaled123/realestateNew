<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('site:prune')->daily();

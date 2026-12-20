<?php

use App\Models\Course;
use App\Services\PredictionRunner;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('sprs:predict {course? : Course code, for example "CSC 213". Leave out to run all courses}', function (PredictionRunner $runner) {
    $courses = $this->argument('course')
        ? Course::where('code', $this->argument('course'))->get()
        : Course::orderBy('code')->get();
    if ($courses->isEmpty()) {
        $this->error('No matching course.');

        return 1;
    }
    $failed = 0;
    foreach ($courses as $course) {
        $run = $runner->run($course);
        $line = "{$course->code} week {$course->current_week}: {$run->status}, {$run->students} students. {$run->message}";
        $run->status === 'ok' ? $this->info($line) : $this->error($line);
        $failed += $run->status === 'ok' ? 0 : 1;
    }

    return $failed ? 1 : 0;
})->purpose('Run risk predictions for one course or all courses');

Artisan::command('sprs:demo-setup', function (App\Services\PredictionClient $client) {
    if (App\Models\Prediction::exists()) {
        $this->info('Predictions already exist. Nothing to do.');

        return 0;
    }
    if (! $client->health()) {
        $this->error('The prediction service is not running at '.config('sprs.service_url').'. Start it first.');

        return 1;
    }
    Database\Seeders\DemoSeeder::predictAndAddCases();
    $this->info('First predictions and demo cases created.');

    return 0;
})->purpose('Create the first predictions and sample cases for the demo data, if there are none yet');

Artisan::command('sprs:demo-reset {--force : Skip the confirmation question}', function (App\Services\PredictionClient $client) {
    if (! $client->health()) {
        $this->error('The prediction service is not running at '.config('sprs.service_url').'. Start it first.');

        return 1;
    }
    if (! $this->option('force') && ! $this->confirm('This deletes all data and rebuilds the demo with today\'s dates. Continue?')) {
        return 1;
    }
    $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
    Database\Seeders\DemoSeeder::predictAndAddCases();
    $this->info('Demo rebuilt. Dates, due actions and cases now start from today.');

    return 0;
})->purpose('Rebuild the demo data so its dates start from today (use before a presentation)');

// Nightly predictions, as in the original design. Needs "php artisan schedule:work" (or cron) running.
Schedule::command('sprs:predict')->dailyAt('02:00');

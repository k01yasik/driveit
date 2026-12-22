<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        //
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('posts:sync-scheduled-search')
            ->everyMinute()->withoutOverlapping();
        $schedule->command('notifications:maintenance-due')
            ->dailyAt('03:10')->withoutOverlapping();
        $schedule->command('logs:prune')
            ->dailyAt('03:20')->withoutOverlapping();
        $schedule->command('notifications:digest')
            ->everyMinute()->withoutOverlapping();
        $schedule->command('seo:write-robots')
            ->dailyAt('03:30')->withoutOverlapping();
        $schedule->command('system:heartbeat')
            ->everyMinute()->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}

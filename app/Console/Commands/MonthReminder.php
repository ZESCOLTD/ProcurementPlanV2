<?php

namespace App\Console\Commands;

use App\Mail\ComingDueMonthlyMail;
use App\Models\Document;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class MonthReminder extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:month-reminder';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        Mail::to(
            [
                'ccmoonde@zesco.co.zm',
                'ekmboroma@zesco.co.zm',
                'omar@zesco.co.zm'
            ]
        )
            ->send(new ComingDueMonthlyMail());
    }
}

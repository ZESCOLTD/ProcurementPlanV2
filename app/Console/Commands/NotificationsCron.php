<?php

namespace App\Console\Commands;

use App\Mail\NotificationsMail;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificationsCron extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notify:cron';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        //        $authors = User::with(['roles' => function($query) {
//            $query->whereIn('name', [config('roles.Focal Point Person')]);
//        }])->get();


//        $recipients_dataset = User::select('id', 'name', 'email')
//            ->select('id', 'name', 'email')
//            ->where('con_st_code',"ACT")
//            ->role(config('roles.Focal Point Person'))
//            ->get();


//        $users = User::whereHas('roles', function($q){
//            $q->whereIn('name', [config('roles.Focal Point Person')]);
//        })->get();


        $recipients_dataset = User::select('id', 'name', 'email')
            ->select('id', 'name', 'email')
            ->where('con_st_code', "ACT")
            ->whereHas('roles', function ($q) {
                $q->whereIn('name', [config('roles.Focal Point Person')]);
            })
            ->get();

        $recipients = [];
        foreach ($recipients_dataset as $key => $item) {
            $recipients[] = [
                "name" => $item->name,
                "email" => $item->email
            ];
        }

//        Log::info($recipients);


        $subject = "MMEIS Reminder";
        $url = config('app.url');

        $this->sendEmailNotification($recipients, $subject, $url, 1);

        return 0;
    }

    public function sendEmailNotification($recipients, $subject, $url, $days)
    {


        Log::info('Demo:Cron Command Run successfully!' );

        $days_word = $days > 1 ? $days . ' days' : $days . ' day';

        $month = now()->englishMonth;//gives a description

        $details = [
            'url' => $url,
            'subject' => $subject,
            'name' => $subject,
            'body' => "<p>This is an automated reminder to let you know that the <strong>input for projects/strategic focus KPI output</strong> for the month of  $month  are due </p>",
        ];

        try {
            retry(1, function () use ($recipients, $details) {
//                Mail::to($recipients)
                Mail::to([])
                    ->cc("ccmoonde@zesco.co.zm")
                    ->send(new NotificationsMail($details));
            }, 100

            );
        } catch (\Exception $e) {
        }


    }
}

<?php

namespace App\Console\Commands;

use App\Models\PhrisUserDetails;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncPHCMS extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sync:phcms';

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

        $rows = PhrisUserDetails::whereIn('con_per_no', User::select('man_no')->where('con_st_code','ACT')->get()->toArray())->get();

        Log::info("Loading employees to update:" . $rows);

        $bar = $this->output->createProgressBar($rows->count());
        $bar->start();



        \DB::transaction(function () use ($bar, $rows) {

            foreach ($rows as $key => $item) {


              $result =   User::updateOrCreate(
                    [
                        'man_no' => $item->con_per_no,
                    ],
                    $item->toArray()
                );

                $bar->advance();

                Log::info("Loading employees updated:" . $result);

            }

        });


        $bar->finish();
        Log::info("Loading employees completed: " . now()->format('d M Y'));
        return 0;
    }
}

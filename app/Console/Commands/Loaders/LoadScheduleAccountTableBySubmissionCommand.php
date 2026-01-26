<?php

namespace App\Console\Commands\Loaders;

use App\Models\ScheduleAccount;
use App\Models\Submission;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;

class LoadScheduleAccountTableBySubmissionCommand extends Command
{
    protected $signature = 'load:schedule-account-table-by-submission';

    protected $description = 'Command description';

    public function handle(): void
    {
        Submission::query()
            ->whereNotNull('account_code')
            ->orderBy('account_code')
            ->chunk(500, function ($rows) {
                \DB::transaction(function () use ($rows) {
                    foreach ($rows as $item) {

                        // Convert to array but exclude "RN"
                        $data = Arr::except($item->toArray(), ['RN']);

                        ScheduleAccount::create([

//                            'annual_tag' => session()->get('current_budget'),
                            'annual_tag' => $item->annual_tag,
                            'version' => $item->version,

                            'procurement_description' => $item->procurement_description,
//                        'schedule_level'=>

                            'account_code' => $item->account_code,
//                        'account_name'=>


                            'quantity' => $item->quantity,
//                        'currency'=>
                            'unit_cost' => $item->unit_cost,
                            'budget_amount' => $item->budget_amount,

//                            'unit_name'=>
                            'bu_code' => $item->bu_code,
                            'bu_name' => $item->bu_name,
                            'cc_code' => $item->cc_code,
                            'cc_name' => $item->cc_name,

                        ]);
                    }
                });

            });
    }
}

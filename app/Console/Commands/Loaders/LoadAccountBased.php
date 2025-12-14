<?php

namespace App\Console\Commands;

use App\Models\BudgetSystem\BudgetSystemJVLocal;
use App\Models\BudgetSystemJV;
use App\Models\JVitem;
use App\Models\OrganogramMappingView;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class LoadAccountBased extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'load:account';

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
       $rows = BudgetSystemJVLocal::whereNotNull('account_code')
           ->where('budget_id', 205)
           ->count();

        $bar = $this->output->createProgressBar($rows);
        $bar->start();

        BudgetSystemJVLocal::orderBy('account_code')
            ->where('budget_id', 205)
            ->chunk(500, function ($rows) use ($bar) {

                \DB::transaction(function () use ($bar, $rows) {

                    foreach ($rows as $key => $row) {

//                        $article = ArticleCombined::where('code_article', trim($row->article_code))->first();
                        $organoGram = OrganogramMappingView::query()
                            ->where('bu_code', trim($row->user_unit_bu_code))
                            ->where('cc_code', trim($row->user_unit_cc_code))
                            ->first();

                        $annual_tag = 2025;

                        JVitem::updateOrCreate(
                            [
                                'budget_transaction_id' => $row->budget_id,
                                'annual_tag' => $annual_tag,

                                'reporting_line_category_id' => $row->reporting_line_category_id ?? null,
                                'reporting_line_category' => $row->reporting_line_category ?? null,
                                'reporting_line_id' => $row->reporting_line_id ?? null,
                                'reporting_line' => $row->reporting_line ?? null,
                                'account_id' => $row->account_id ?? null,
                                'account_code' => $row->account_code ?? null,
                                'account_name' => $row->account_name ?? null,

                                'bu_code' => $row->user_unit_bu_code,
                                'cc_code' => $row->user_unit_cc_code,
                            ],
                            [
                                'budget_transaction_id' => $row->budget_id,
                                'annual_tag' => $annual_tag,

                                'reporting_line_category_id' => $row->reporting_line_category_id ?? null,
                                'reporting_line_category' => $row->reporting_line_category ?? null,
                                'reporting_line_id' => $row->reporting_line_id ?? null,
                                'reporting_line' => $row->reporting_line ?? null,
                                'account_id' => $row->account_id ?? null,
                                'account_code' => $row->account_code ?? null,
                                'account_name' => $row->account_name ?? null,

                                'currency' => $row['currency_name'] ?? "ZMW",

                                'january' => (double)trim($row['january'] ?? 00),
                                'february' => (double)trim($row['february'] ?? 00),
                                'march' => (double)trim($row['march'] ?? 00),
                                'april' => (double)trim($row['april'] ?? 00),
                                'may' => (double)trim($row['may'] ?? 00),
                                'june' => (double)trim($row['june'] ?? 00),
                                'july' => (double)trim($row['july'] ?? 00),
                                'august' => (double)trim($row['august'] ?? 00),
                                'september' => (double)trim($row['september'] ?? 00),
                                'october' => (double)trim($row['october'] ?? 00),
                                'november' => (double)trim($row['november'] ?? 00),
                                'december' => (double)trim($row['december'] ?? 00),
                                'total' => (double)trim($row['total'] ?? 00),

                                'budget_amount' => (double)trim($row['total'] ?? 00),


                                'unit_name' => ($organoGram->bu_description ?? 'Undefined') . ' ' . ($organoGram->cc_description ?? 'Undefined'),


                                'bu_code' => $row->user_unit_bu_code,
                                'cc_code' => $row->user_unit_cc_code,

                                'bu_name' => $organoGram->bu_description ?? "Undefined",
                                'cc_name' => $organoGram->cc_description ?? "Undefined",

//                        'directorate' => str_replace('"', '``', str_replace("'", "`", trim(strtoupper($row['directorate'] ?? "----" )))),
//                                'directorate' => !is_null($row->directorate) ? trim($row->directorate->name) : "----",
                                'directorate' => !is_null($organoGram) ? trim($organoGram->level_1) : (!is_null($row->directorate) ? trim($row->directorate->name) : "----"),


//                                'created_by_name' => $row->created_by_name ?? null,

                            ]);


                        $bar->advance();

                    }

                });

            });


        $bar->finish();
        Log::info("Loading Budget items completed:" . now()->format('d M Y'));
        return 0;
    }
}

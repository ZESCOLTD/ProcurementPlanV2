<?php

namespace App\Console\Commands\Loaders;


use App\Models\BudgetSystem\ArticleCombined;
use App\Models\BudgetSystem\BudgetSystemTransactions;
use App\Models\BudgetSystem\OpexTransaction;
use App\Models\BudgetSystem\OrganogramMappingView;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class LoadOpexTransactionsCommand extends Command
{
    protected $signature = 'load:opex-transactions';

    protected $description = 'Command description';

    public function handle()
    {

        $rows = OpexTransaction::whereNotNull('article_code')
            ->with('directorate')
            ->where('budget_id', 105)
            ->count();

        $bar = $this->output->createProgressBar($rows);
        $bar->start();

        OpexTransaction::orderBy('article_code')
            ->with('directorate')
            ->where('budget_id', 105)
            ->chunk(500, function ($rows) use ($bar) {

                \DB::transaction(function () use ($bar, $rows) {

                    foreach ($rows as $key => $row) {

                        $article = ArticleCombined::where('code_article', trim($row->article_code))->first();

                        $organoGram = OrganogramMappingView::query()
                            ->where('bu_code', trim($row->user_unit_bu_code))
                            ->where('cc_code', trim($row->user_unit_cc_code))
                            ->first();

                        $annual_tag = 2025;

                        BudgetSystemTransactions::updateOrCreate(
                            [
                                'annual_tag' => $annual_tag,

                                'article_code' => $article->code_article ?? null,
                                'bu_code' => $row->user_unit_bu_code,
                                'cc_code' => $row->user_unit_cc_code,
                            ],
                            [
                                'budget_transaction_id' => $row->id,
                                'annual_tag' => $annual_tag,
                                'procurement_description' => null,
                                'expense_type_id' => 1,

                                'capex_budget_id' => $row->code,


                                'article_code' => $article->code_article ?? null,
                                'article_description' => $article->description ?? null,

                                'code_group' => $article->code_group ?? "----",
                                'code_group_description' => $article->code_group_description ?? "----",

                                'code_subgroup' => $article->code_subgroup ?? "----",
                                'code_sub_group_description' => $article->code_sub_group_description ?? "----",

                                'code_class' => $article->code_class ?? "----",
                                'code_class_description' => $article->code_class_description ?? "----",

//                        'price_map' => $article->price_map ?? 0,
                                'price_map' => $row->market_price ?? 0,
                                'unit_of_measure' => $article->unit_of_measure ?? "----",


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

                                'budget_amount' => (double)trim($row['total_amount'] ?? 00),


                                'unit_name' => ($organoGram->bu_description ?? 'Undefined') . ' ' . ($organoGram->cc_description ?? 'Undefined'),


                                'bu_code' => $row->user_unit_bu_code,
                                'cc_code' => $row->user_unit_cc_code,

                                'bu_name' => $organoGram->bu_description ?? "Undefined",
                                'cc_name' => $organoGram->cc_description ?? "Undefined",

//                        'directorate' => str_replace('"', '``', str_replace("'", "`", trim(strtoupper($row['directorate'] ?? "----" )))),
//                                'directorate' => !is_null($row->directorate) ? trim($row->directorate->name) : "----",
                                'directorate' => !is_null($organoGram) ? trim($organoGram->level_1) : (!is_null($row->directorate) ? trim($row->directorate->name) : "----"),
                                'location' => null,
                                'functional_section' => null,

//                        'created_by_man_no' => Auth::user()->man_no,
                                'created_by_name' => $row->created_by_name,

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

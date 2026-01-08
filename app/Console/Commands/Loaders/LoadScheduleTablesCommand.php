<?php

namespace App\Console\Commands\Loaders;

use App\Models\AggregationCorporateArticle;
use App\Models\AggregationCorporateClass;
use App\Models\AggregationCorporateGroup;
use App\Models\AggregationCorporateSubGroup;
use App\Models\ScheduleArticle;
use App\Models\ScheduleClass;
use App\Models\ScheduleGroup;
use App\Models\ScheduleSubGroup;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;

class LoadScheduleTablesCommand extends Command
{
    protected $signature = 'load:schedule-tables';

    protected $description = 'Command description';

    public function handle()
    {

        AggregationCorporateArticle::query()
//            ->whereNotNull('article_code')
            ->orderBy('article_code')
            ->chunk(500, function ($rows) {
                \DB::transaction(function () use ($rows) {
                    foreach ($rows as $item) {

                        // Convert to array but exclude "RN"
                        $data = Arr::except($item->toArray(), ['RN']);

                        ScheduleArticle::create(
//                            [
//                                'article_code' => $item->article_code,
//                                'annual_tag' => $item->annual_tag,
//                                'quantity' => $item->quantity,
//                                'budget_amount' => $item->budget_amount
//                            ],
                            $data
                        );
                    }
                });

            });


        AggregationCorporateClass::query()
//            ->whereNotNull('article_code')
            ->orderBy('code_class')
            ->orderBy('code_subgroup')
            ->orderBy('code_group')
            ->chunk(500, function ($rows) {
                \DB::transaction(function () use ($rows) {
                    foreach ($rows as $item) {
                        ScheduleClass::create(
//                            [
//                                'code_class' => $item->code_class,
//                                'code_subgroup' => $item->code_subgroup,
//                                'code_group' => $item->code_group,
//                                'annual_tag' => $item->annual_tag
//                            ],
                            $item->toArray()
                        );
                    }
                });

            });


        AggregationCorporateSubGroup::query()
//            ->whereNotNull('article_code')
            ->orderBy('code_subgroup')
            ->chunk(500, function ($rows) {

                \DB::transaction(function () use ($rows) {
                    foreach ($rows as $item) {
                        ScheduleSubGroup::create(
//                            [
//                                'code_subgroup' => $item->code_subgroup,
//                                'code_group' => $item->code_group,
//                                'annual_tag' => $item->annual_tag
//                            ],
                            $item->toArray()
                        );
                    }
                });

            });


        AggregationCorporateGroup::query()
//            ->whereNotNull('article_code')
            ->orderBy('code_group')
            ->chunk(100, function ($rows) {
                \DB::transaction(function () use ($rows) {
                    foreach ($rows as $item) {
                        ScheduleGroup::create(
//                            [
//                                'code_group' => $item->code_group,
//                                'annual_tag' => $item->annual_tag
//                            ],
                            $item->toArray()
                        );
                    }
                });

            });

        return 0;
    }
}

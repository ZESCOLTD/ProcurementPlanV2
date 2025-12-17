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
use App\Models\SubmissionAggregationCorporateArticle;
use App\Models\SubmissionAggregationCorporateClass;
use App\Models\SubmissionAggregationCorporateGroup;
use App\Models\SubmissionAggregationCorporateSubGroup;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;

class LoadScheduleTableBySubmissionCommand extends Command
{
    protected $signature = 'load:schedule-table-by-submission';

    protected $description = 'Command description';

    public function handle(): void
    {
        SubmissionAggregationCorporateArticle::query()
            ->whereNotNull('article_code')
            ->orderBy('article_code')
            ->chunk(500, function ($rows) {
                \DB::transaction(function () use ($rows) {
                    foreach ($rows as $item) {

                        // Convert to array but exclude "RN"
                        $data = Arr::except($item->toArray(), ['RN']);

                        ScheduleArticle::updateOrCreate(
                            [
                                'article_code' => $item->article_code,
                                'annual_tag' => $item->annual_tag,
                                'quantity' => $item->quantity,
                                'budget_amount' => $item->budget_amount
                            ],
                            $data
                        );
                    }
                });

            });


        SubmissionAggregationCorporateClass::query()
            ->whereNotNull('article_code')
            ->orderBy('code_class')
            ->orderBy('code_subgroup')
            ->orderBy('code_group')
            ->chunk(500, function ($rows) {
                \DB::transaction(function () use ($rows) {
                    foreach ($rows as $item) {
                        ScheduleClass::updateOrCreate(
                            [
                                'code_class' => $item->code_class,
                                'code_subgroup' => $item->code_subgroup,
                                'code_group' => $item->code_group,
                                'annual_tag' => $item->annual_tag
                            ],
                            $item->toArray()
                        );
                    }
                });

            });


        SubmissionAggregationCorporateSubGroup::query()
            ->whereNotNull('article_code')
            ->orderBy('code_subgroup')
            ->chunk(500, function ($rows) {

                \DB::transaction(function () use ($rows) {
                    foreach ($rows as $item) {
                        ScheduleSubGroup::updateOrCreate(
                            [
                                'code_subgroup' => $item->code_subgroup,
                                'code_group' => $item->code_group,
                                'annual_tag' => $item->annual_tag
                            ],
                            $item->toArray()
                        );
                    }
                });

            });


        SubmissionAggregationCorporateGroup::query()
            ->whereNotNull('article_code')
            ->orderBy('code_group')
            ->chunk(100, function ($rows) {
                \DB::transaction(function () use ($rows) {
                    foreach ($rows as $item) {
                        ScheduleGroup::updateOrCreate(
                            [
                                'code_group' => $item->code_group,
                                'annual_tag' => $item->annual_tag
                            ],
                            $item->toArray()
                        );
                    }
                });

            });
    }
}

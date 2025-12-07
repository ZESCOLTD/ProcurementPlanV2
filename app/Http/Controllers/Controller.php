<?php

namespace App\Http\Controllers;

use App\Models\BudgetSystem\ArticleCombined;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;


    public function getArticleCodes(Request $request)
    {
        $search = strtolower(trim($request->search));
        $page = (int)$request->page;

        $resultCount = 25;

        $offset = ($page - 1) * $resultCount;

        if ($search == '') {
            $dataset = ArticleCombined::
            select('code_article', 'description', 'unit_of_measure')
                ->orderby('code_article', 'asc')
                ->skip($offset)
                ->take($resultCount)
                ->get();

            $count = ArticleCombined::count();
        } else {

            $count = ArticleCombined::
            select('code_article', 'description', 'unit_of_measure')
                ->where(function ($query) use ($search) {
                    $query->whereRaw("LOWER(description) LIKE LOWER('%{$search}%')")
                        ->orWhereRaw("LOWER(code_article) LIKE LOWER('%{$search}%')");
                })
                ->count();

            $dataset = ArticleCombined::
            select('code_article', 'description', 'unit_of_measure')
                ->where(function ($query) use ($search) {
                    $query->whereRaw("LOWER(description) LIKE LOWER('%{$search}%')")
                        ->orWhereRaw("LOWER(code_article) LIKE LOWER('%{$search}%')");
                })
                ->orderby('description', 'asc')
                ->skip($offset)
                ->take($resultCount)
                ->get();

        }


        $endCount = $offset + $resultCount;
        $morePages = $count > $endCount;


        $results = [];
        foreach ($dataset as $item) {
            $results[] = [
                "id" => $item->code_article,
                "text" => $item->code_article . ":" . $item->description,
            ];
        }


        $response = [
            "results" => $results,
            "pagination" => ["more" => $morePages]
        ];

        return response()->json($response);
    }

    public function getArticleCode(Request $request)
    {

        $dataset = ArticleCombined::select('code_article', 'description', 'price_map', 'unit_of_measure')
            //->whereRaw("LOWER(name_supplier) LIKE '%{$search}%'")
            ->where('code_article', $request->article_code)
            ->first();


        $results = [
            "id" => $dataset->code_article,
            "text" => $dataset->code_article . ":" . $dataset->description,
            "unit_of_measure" => $dataset->unit_of_measure ?? "EACH",
            "description" => $dataset->description,
            "price_map" => $dataset->price_map ?? 0,

        ];

        return response()->json($results);
    }
}

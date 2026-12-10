<?php

namespace App\Http\Livewire\Submission\Article;

use App\Http\Livewire\Submission\Concerns\EditsSubmission;
use App\Models\BudgetSystem\ArticleCombined;
use App\Models\Submission;
use Livewire\Component;

class ArticleForm extends Component
{
    use EditsSubmission;

    /** Code picked in the article search box. */
    public $selectedArticleCode;

    public function mount(Submission $submission)
    {
        $this->initialiseSubmission($submission);

        $this->selectedArticleCode = $this->submission->article_code;
    }

    protected function codeColumn(): string
    {
        return 'article_code';
    }

    protected function kind(): string
    {
        return 'article';
    }

    protected function budgetMin(): int
    {
        return 1;
    }

    protected function itemRules(): array
    {
        return [
            'submission.article_code' => ['required', 'string', 'min:3', 'max:191'],
            'submission.article_description' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }

    /** Catalogue fields come from the catalogue only, never from the browser. */
    protected function derivedFields(): array
    {
        return [
            'article_description',
            'code_group', 'code_group_description',
            'code_subgroup', 'code_sub_group_description',
            'code_class', 'code_class_description',
            'price_map', 'unit_of_measure',
        ];
    }

    public function updatedSelectedArticleCode($value)
    {
        $this->resetErrorBag('selectedArticleCode');
        $this->resetErrorBag('submission.article_code');

        if (blank($value)) {
            $this->submission->article_code = null;
            $this->submission->article_description = null;

            return;
        }

        $article = $this->findArticle($value);

        if (!$article) {
            $this->addError('selectedArticleCode', 'That article was not found in the catalogue.');

            return;
        }

        $this->fillArticle($this->submission, $article);
    }

    /** Use the catalogue (MAP) price as the unit cost. */
    public function useCatalogPrice()
    {
        if (is_numeric($this->submission->price_map)) {
            $this->submission->unit_cost = $this->submission->price_map;
        }
    }

    protected function beforeSave(Submission $model, array $data): bool
    {
        $code = $data['article_code'];

        // An untouched code on an existing record keeps its stored catalogue details.
        if ($model->exists && $code === $this->original['code']) {
            return true;
        }

        $article = $this->findArticle($code);

        if (!$article) {
            $this->addError('selectedArticleCode', "Article {$code} was not found in the catalogue.");

            return false;
        }

        $this->fillArticle($model, $article);

        return true;
    }

    private function findArticle($code): ?ArticleCombined
    {
        return ArticleCombined::where('code_article', trim((string)$code))->first();
    }

    private function fillArticle(Submission $target, ArticleCombined $article): void
    {
        $target->article_code = trim((string)$article->code_article);
        $target->article_description = trim((string)$article->description);

        $target->code_group = $article->code_group;
        $target->code_group_description = $article->code_group_description;
        $target->code_subgroup = $article->code_subgroup;
        $target->code_sub_group_description = $article->code_sub_group_description;
        $target->code_class = $article->code_class;
        $target->code_class_description = $article->code_class_description;

        $target->price_map = $article->price_map ?? 0;
        $target->unit_of_measure = $article->unit_of_measure;
    }

    public function render()
    {
        return view('livewire.submission.article.article-form');
    }
}

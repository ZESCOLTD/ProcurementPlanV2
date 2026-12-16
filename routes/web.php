<?php

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    // Someone already signed in goes straight to the dashboard instead of seeing the login page again.
    return auth()->check() ? redirect()->route('home') : view('auth.login');
});

Auth::routes(['reset' => false, 'register' => false]);

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

Route::middleware(['auth'])->group(function () {
    Route::post('/scope', [App\Http\Controllers\ScopeController::class, 'update'])->name('scope.update');
    Route::view('/profile', 'profile')->name('profile');
    Route::view('/profile/{manNo}', 'profile')->where('manNo', '[A-Za-z0-9._-]+')->name('profile.show');
    Route::get('/budget/index', \App\Http\Livewire\Budget\BudgetIndex::class)->name('budget.index');
    Route::get('/budget/create', \App\Http\Livewire\Budget\BudgetForm::class)->middleware('permission:budgets.manage')->name('budget.create');
    Route::get('/budget/{budget}/edit', \App\Http\Livewire\Budget\BudgetForm::class)->middleware('permission:budgets.manage')->name('budget.edit');

    // Administration: users and roles (see config/access.php)
    Route::get('/admin/users', \App\Http\Livewire\Admin\UserIndex::class)->middleware('permission:users.view,users.manage')->name('admin.users');
    Route::get('/admin/roles', \App\Http\Livewire\Admin\RoleIndex::class)->middleware('permission:roles.manage')->name('admin.roles');
});


Route::middleware(['auth','needs.budget'])->prefix('aggregation')->group(function () {
    Route::get('/corporate/group/index', App\Http\Livewire\AggregationCorporate\Group\GroupIndex::class)->name('corporate.group.index');
    Route::get('/corporate/group/{codeGroup}/sub-group/index', App\Http\Livewire\AggregationCorporate\SubGroup\SubGroupIndex::class)->name('corporate.group.codeGroup.sub-group.index');
    Route::get('/corporate/group/{codeGroup}/sub-group/{codeSubGroup}/class/index', App\Http\Livewire\AggregationCorporate\Class\ClassIndex::class)
        ->name('corporate.group.codeGroup.sub-group.codeSubGroup.class.index');

    Route::get('/corporate/sub-group/index', App\Http\Livewire\AggregationCorporate\SubGroup\SubGroupIndex::class)->name('corporate.sub-group.index');

    Route::get('/corporate/class/index', App\Http\Livewire\AggregationCorporate\Class\ClassIndex::class)->name('corporate.class.index');
    Route::get('/corporate/group/{codeGroup}/sub-group/{codeSubGroup}/class/{codeClass}/article/index', App\Http\Livewire\AggregationCorporate\Article\ArticleIndex::class)
        ->name('corporate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.index');

    Route::get('/corporate/article/index', App\Http\Livewire\AggregationCorporate\Article\ArticleIndex::class)->name('corporate.article.index');
    Route::get('/corporate/group/{codeGroup}/sub-group/{codeSubGroup}/class/{codeClass}/article/{codeArticle}/item/index', App\Http\Livewire\AggregationCorporate\Item\ItemIndex::class)
        ->name('corporate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.codeArticle.item.index');

    Route::get('/corporate/item/index', App\Http\Livewire\AggregationCorporate\Item\ItemIndex::class)->name('corporate.item.index');

    // The old account code page is now the Accounts section (rolled up per account code).
    Route::get('/corporate/account-code/index', fn () => redirect()->route('corporate.account.index', request()->query()))->name('corporate.account-code.index');

    Route::get('/corporate/dashboard', App\Http\Livewire\AggregationCorporate\Dashboard\DashboardIndex::class)->name('corporate.dashboard');
    Route::get('/corporate/account/index', App\Http\Livewire\AggregationCorporate\Account\AccountIndex::class)->name('corporate.account.index');
});

Route::middleware(['auth','needs.budget','project.ready'])->prefix('aggregation')->group(function () {
    Route::get('/corporate/project/index', App\Http\Livewire\AggregationCorporate\Project\ProjectIndex::class)->name('corporate.project.index');
    Route::get('/directorate/project/index', App\Http\Livewire\AggregationDirectorate\Project\ProjectIndex::class)->name('directorate.project.index');
    Route::get('/bu-cc/project/index', App\Http\Livewire\AggregationBUCC\Project\ProjectIndex::class)->name('bu-cc.project.index');
});

Route::middleware(['auth','needs.budget'])->prefix('submission-aggregation')->group(function () {
    Route::get('/corporate/group/index', App\Http\Livewire\SubmissionAggregationCorporate\Group\GroupIndex::class)->name('submission.corporate.group.index');
    Route::get('/corporate/group/{codeGroup}/sub-group/index', App\Http\Livewire\SubmissionAggregationCorporate\SubGroup\SubGroupIndex::class)->name('submission.corporate.group.codeGroup.sub-group.index');
    Route::get('/corporate/group/{codeGroup}/sub-group/{codeSubGroup}/class/index', App\Http\Livewire\SubmissionAggregationCorporate\Class\ClassIndex::class)
        ->name('submission.corporate.group.codeGroup.sub-group.codeSubGroup.class.index');

    Route::get('/corporate/sub-group/index', App\Http\Livewire\SubmissionAggregationCorporate\SubGroup\SubGroupIndex::class)->name('submission.corporate.sub-group.index');

    Route::get('/corporate/class/index', App\Http\Livewire\SubmissionAggregationCorporate\Class\ClassIndex::class)->name('submission.corporate.class.index');
    Route::get('/corporate/group/{codeGroup}/sub-group/{codeSubGroup}/class/{codeClass}/article/index', App\Http\Livewire\SubmissionAggregationCorporate\Article\ArticleIndex::class)
        ->name('submission.corporate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.index');

    Route::get('/corporate/article/index', App\Http\Livewire\SubmissionAggregationCorporate\Article\ArticleIndex::class)->name('submission.corporate.article.index');
//    Route::get('/corporate/group/{codeGroup}/sub-group/{codeSubGroup}/class/{codeClass}/article/{codeArticle}/item/index', App\Http\Livewire\AggregationCorporate\Item\ItemIndex::class)
//        ->name('corporate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.codeArticle.item.index');

//    Route::get('/corporate/item/index', App\Http\Livewire\AggregationCorporate\Item\ItemIndex::class)->name('corporate.item.index');
});

Route::middleware(['auth','needs.budget'])->prefix('aggregation')->group(function () {
    Route::get('/directorate/group/index', App\Http\Livewire\AggregationDirectorate\Group\GroupIndex::class)->name('directorate.group.index');
    Route::get('/directorate/group/{codeGroup}/sub-group/index', App\Http\Livewire\AggregationDirectorate\SubGroup\SubGroupIndex::class)->name('directorate.group.codeGroup.sub-group.index');
    Route::get('/directorate/group/{codeGroup}/sub-group/{codeSubGroup}/class/index', App\Http\Livewire\AggregationDirectorate\Class\ClassIndex::class)
        ->name('directorate.group.codeGroup.sub-group.codeSubGroup.class.index');

    Route::get('/directorate/sub-group/index', App\Http\Livewire\AggregationDirectorate\SubGroup\SubGroupIndex::class)->name('directorate.sub-group.index');

    Route::get('/directorate/class/index', App\Http\Livewire\AggregationDirectorate\Class\ClassIndex::class)->name('directorate.class.index');
    Route::get('/directorate/group/{codeGroup}/sub-group/{codeSubGroup}/class/{codeClass}/article/index', App\Http\Livewire\AggregationDirectorate\Article\ArticleIndex::class)
        ->name('directorate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.index');

    Route::get('/directorate/article/index', App\Http\Livewire\AggregationDirectorate\Article\ArticleIndex::class)->name('directorate.article.index');
    Route::get('/directorate/group/{codeGroup}/sub-group/{codeSubGroup}/class/{codeClass}/article/{codeArticle}/item/index', App\Http\Livewire\AggregationDirectorate\Item\ItemIndex::class)
        ->name('directorate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.codeArticle.item.index');

    Route::get('/directorate/item/index', App\Http\Livewire\AggregationDirectorate\Item\ItemIndex::class)->name('directorate.item.index');

    Route::get('/directorate/dashboard', App\Http\Livewire\AggregationDirectorate\Dashboard\DashboardIndex::class)->name('directorate.dashboard');
    Route::get('/directorate/account/index', App\Http\Livewire\AggregationDirectorate\Account\AccountIndex::class)->name('directorate.account.index');
});

Route::middleware(['auth','needs.budget'])->prefix('aggregation')->group(function () {
    Route::get('/bu-cc/group/index', App\Http\Livewire\AggregationBUCC\Group\GroupIndex::class)->name('bu-cc.group.index');
    Route::get('/bu-cc/group/{codeGroup}/sub-group/index', App\Http\Livewire\AggregationBUCC\SubGroup\SubGroupIndex::class)->name('bu-cc.group.codeGroup.sub-group.index');
    Route::get('/bu-cc/group/{codeGroup}/sub-group/{codeSubGroup}/class/index', App\Http\Livewire\AggregationBUCC\Class\ClassIndex::class)
        ->name('bu-cc.group.codeGroup.sub-group.codeSubGroup.class.index');

    Route::get('/bu-cc/sub-group/index', App\Http\Livewire\AggregationBUCC\SubGroup\SubGroupIndex::class)->name('bu-cc.sub-group.index');

    Route::get('/bu-cc/class/index', App\Http\Livewire\AggregationBUCC\Class\ClassIndex::class)->name('bu-cc.class.index');
    Route::get('/bu-cc/group/{codeGroup}/sub-group/{codeSubGroup}/class/{codeClass}/article/index', App\Http\Livewire\AggregationBUCC\Article\ArticleIndex::class)
        ->name('bu-cc.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.index');

    Route::get('/bu-cc/article/index', App\Http\Livewire\AggregationBUCC\Article\ArticleIndex::class)->name('bu-cc.article.index');
    Route::get('/bu-cc/group/{codeGroup}/sub-group/{codeSubGroup}/class/{codeClass}/article/{codeArticle}/item/index', App\Http\Livewire\AggregationBUCC\Item\ItemIndex::class)
        ->name('bu-cc.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.codeArticle.item.index');

    Route::get('/bu-cc/item/index', App\Http\Livewire\AggregationBUCC\Item\ItemIndex::class)->name('bu-cc.item.index');

    Route::get('/bu-cc/dashboard', App\Http\Livewire\AggregationBUCC\Dashboard\DashboardIndex::class)->name('bu-cc.dashboard');
    Route::get('/bu-cc/account/index', App\Http\Livewire\AggregationBUCC\Account\AccountIndex::class)->name('bu-cc.account.index');
});


//ACCOUNT
Route::middleware(['auth','needs.budget'])->get('/analysis/index', App\Http\Livewire\Analysis\AnalysisIndex::class)->name('analysis.index');

Route::middleware(['auth','needs.budget'])->prefix('schedule')->group(function () {
Route::get('/reporting-line-category/index',\App\Http\Livewire\Accounts\ReportingLineCategory\ReportingLineCategoryIndex::class)->name('reporting-line-category.index');
Route::get('/reporting-line/index', \App\Http\Livewire\Accounts\ReportingLine\ReportingLineIndex::class)->name('reporting-line.index');
Route::get('/reporting-line/{reportingLineCategoryId}/index', \App\Http\Livewire\Accounts\ReportingLine\ReportingLineIndex::class)->name('reporting-line.reportingLineCategoryId.index');
Route::get('/accounts/index',\App\Http\Livewire\Accounts\Account\AccountIndex::class)->name('accounts.index');
Route::get('/accounts/{reportingLineId}/index',\App\Http\Livewire\Accounts\Account\AccountIndex::class)->name('accounts.reportingLineId.index');
});
//END OF ACCOUNT

Route::middleware(['auth','needs.budget'])->prefix('schedule')->group(function () {
    Route::get('/schedule/group/index', App\Http\Livewire\Schedules\Group\GroupIndex::class)->name('schedule.group.index');
    Route::get('/schedule/group/{scheduleGroup}/show', App\Http\Livewire\Schedules\Group\GroupShow::class)->name('schedule.group.show');
    Route::get('/schedule/group/{scheduleGroup}/create', App\Http\Livewire\Schedules\Group\GroupForm::class)->name('schedule.group.create');
    Route::get('/schedule/group/{scheduleGroup}/item/{scheduleGroupItem}/edit', App\Http\Livewire\Schedules\Group\GroupForm::class)->name('schedule.group.edit');

    Route::get('/schedule/group/{codeGroup}/sub-group/index', App\Http\Livewire\Schedules\SubGroup\SubGroupIndex::class)->name('schedule.group.codeGroup.sub-group.index');
    Route::get('/schedule/group/{codeGroup}/sub-group/{codeSubGroup}/class/index', App\Http\Livewire\AggregationCorporate\Class\ClassIndex::class)
        ->name('schedule.group.codeGroup.sub-group.codeSubGroup.class.index');

    Route::get('/schedule/sub-group/index', App\Http\Livewire\Schedules\SubGroup\SubGroupIndex::class)->name('schedule.sub-group.index');
    Route::get('/schedule/sub-group/{scheduleSubGroup}/show', App\Http\Livewire\Schedules\SubGroup\SubGroupShow::class)->name('schedule.sub-group.show');
    Route::get('/schedule/sub-group/{scheduleSubGroup}/create', App\Http\Livewire\Schedules\SubGroup\SubGroupForm::class)->name('schedule.sub-group.create');
    Route::get('/schedule/sub-group/{scheduleSubGroup}/item/{scheduleSubGroupItem}/edit', App\Http\Livewire\Schedules\SubGroup\SubGroupForm::class)->name('schedule.sub-group.edit');

    Route::get('/schedule/class/index', App\Http\Livewire\Schedules\Class\ClassIndex::class)->name('schedule.class.index');
    Route::get('/schedule/class/{scheduleClass}/show', App\Http\Livewire\Schedules\Class\ClassShow::class)->name('schedule.class.show');
    Route::get('/schedule/class/{scheduleClass}/create', App\Http\Livewire\Schedules\Class\ClassForm::class)->name('schedule.class.create');
    Route::get('/schedule/class/{scheduleClass}/item/{scheduleClassItem}/edit', App\Http\Livewire\Schedules\Class\ClassForm::class)->name('schedule.class.edit');

    Route::get('/schedule/group/{codeGroup}/sub-group/{codeSubGroup}/class/{codeClass}/article/index', App\Http\Livewire\Schedules\Article\ArticleIndex::class)
        ->name('schedule.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.index');

    Route::get('/schedule/article/index', App\Http\Livewire\Schedules\Article\ArticleIndex::class)->name('schedule.article.index');
    Route::get('/schedule/article/{scheduleArticle}/show', App\Http\Livewire\Schedules\Article\ArticleShow::class)->name('schedule.article.show');
    Route::get('/schedule/article/{scheduleArticle}/create', App\Http\Livewire\Schedules\Article\ArticleForm::class)->name('schedule.article.create');
    Route::get('/schedule/article/{scheduleArticle}/item/{scheduleArticleItem}/edit', App\Http\Livewire\Schedules\Article\ArticleForm::class)->name('schedule.article.edit');

    Route::get('/schedule/group/{codeGroup}/sub-group/{codeSubGroup}/class/{codeClass}/article/{codeArticle}/item/index', App\Http\Livewire\Schedules\Item\ItemIndex::class)
        ->name('schedule.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.codeArticle.item.index');

    Route::get('/schedule/item/index', App\Http\Livewire\Schedules\Item\ItemIndex::class)->name('schedule.item.index');


    Route::get('/schedule/account/index', App\Http\Livewire\Schedules\Account\AccountIndex::class)->name('schedule.account.index');
    Route::get('/schedule/account/{scheduleAccount}/show', App\Http\Livewire\Schedules\Account\AccountShow::class)->name('schedule.account.show');
    Route::get('/schedule/account/{scheduleAccount}/create', App\Http\Livewire\Schedules\Account\AccountForm::class)->name('schedule.account.create');
    Route::get('/schedule/account/{scheduleAccount}/item/{scheduleAccountItem}/edit', App\Http\Livewire\Schedules\Account\AccountForm::class)->name('schedule.account.edit');
});

Route::middleware(['auth','needs.budget'])->prefix('submission')->group(function () {
    Route::get('/submission/all/index', App\Http\Livewire\Submission\All\AllIndex::class)->name('submission.all.index');

    // Excel file of a list; the list page parks its filters and sends the browser here.
    Route::get('/submission/export/{token}', [\App\Http\Controllers\SubmissionExportController::class, 'download'])
        ->where('token', '[a-f0-9]{32}')->name('submission.export.download');

    Route::get('/submission/article/index', App\Http\Livewire\Submission\Article\ArticleIndex::class)->name('submission.article.index');
    Route::get('/submission/article/create', App\Http\Livewire\Submission\Article\ArticleForm::class)->name('submission.article.create');
    Route::get('/submission/article/{submission}/edit', App\Http\Livewire\Submission\Article\ArticleForm::class)->name('submission.article.edit');

    Route::get('/submission/account/index', App\Http\Livewire\Submission\Account\AccountIndex::class)->name('submission.account.index');
    Route::get('/submission/account/create', App\Http\Livewire\Submission\Account\AccountForm::class)->name('submission.account.create');
    Route::get('/submission/account/{submission}/edit', App\Http\Livewire\Submission\Account\AccountForm::class)->name('submission.account.edit');

    Route::get('/submission/article/upload/show', [\App\Http\Controllers\SubmissionController::class, 'ArticleImportView'])->name('submission.article.upload.show');
    Route::get('/submission/article/upload/template', [\App\Http\Controllers\SubmissionController::class, 'ArticleTemplate'])->name('submission.article.upload.template');

    // Rows that failed the checks of an upload (article, account or project), as a fixable Excel file
    Route::get('/submission/upload/{token}/errors', [\App\Http\Controllers\SubmissionController::class, 'UploadErrors'])
        ->where('token', '[a-f0-9]{32}')->name('submission.upload.errors');

    Route::get('/submission/account/upload/show', [\App\Http\Controllers\SubmissionController::class, 'AccountImportView'])->name('submission.account.upload.show');
    Route::get('/submission/account/upload/template', [\App\Http\Controllers\SubmissionController::class, 'AccountTemplate'])->name('submission.account.upload.template');
});

// Project based submissions. The template and the upload page work without the new column;
// only the pages that read or write submissions.project_code are behind project.ready.
Route::middleware(['auth', 'needs.budget'])->prefix('submission')->group(function () {
    Route::get('/submission/project/upload/show', [\App\Http\Controllers\SubmissionController::class, 'ProjectImportView'])->name('submission.project.upload.show');
    Route::get('/submission/project/upload/template', [\App\Http\Controllers\SubmissionController::class, 'ProjectTemplate'])->name('submission.project.upload.template');
});

Route::middleware(['auth', 'needs.budget', 'project.ready'])->prefix('submission')->group(function () {
    Route::get('/submission/project/index', App\Http\Livewire\Submission\Project\ProjectIndex::class)->name('submission.project.index');
    Route::get('/submission/project/create', App\Http\Livewire\Submission\Project\ProjectForm::class)->name('submission.project.create');
    Route::get('/submission/project/{submission}/edit', App\Http\Livewire\Submission\Project\ProjectForm::class)->name('submission.project.edit');
});


Route::get('/getArticleCodes', [Controller::class, 'getArticleCodes'])->name('getArticleCodes');
Route::get('/getArticleCode', [Controller::class, 'getArticleCode'])->name('getArticleCode');

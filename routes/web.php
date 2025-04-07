<?php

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
    return view('auth.login');
//    return view('welcome');
});

Auth::routes(['reset' => false, 'register' => false]);

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('/budget/index', \App\Http\Livewire\Budget\BudgetIndex::class)->name('budget.index');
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
});

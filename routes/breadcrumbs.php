<?php // routes/breadcrumbs.php

// Note: Laravel will automatically resolve `Breadcrumbs::` without
// this import. This is nice for IDE syntax and refactoring.
use Diglactic\Breadcrumbs\Breadcrumbs;

// This import is also not required, and you could replace `BreadcrumbTrail $trail`
//  with `$trail`. This is nice for IDE type checking and completion.
use Diglactic\Breadcrumbs\Generator as BreadcrumbTrail;

// Home
Breadcrumbs::for('home', function (BreadcrumbTrail $trail) {
    $trail->push('Home', route('home'));
});

// Home > Blog
Breadcrumbs::for('blog', function (BreadcrumbTrail $trail) {
    $trail->parent('home');
    $trail->push('Blog', route('blog'));
});


Breadcrumbs::for('budget.index', function ($trail) {
    $trail->push('Budget Year', route('budget.index'));
});


Breadcrumbs::for('corporate.group.index', function ($trail) {
    $trail->push('Corporate Group', route('corporate.group.index'));
});
Breadcrumbs::for('corporate.group.codeGroup.sub-group.index', function ($trail,$codeGroup) {
    $trail->push('Corporate Sub-Group Drilldown', route('corporate.group.codeGroup.sub-group.index',$codeGroup));
});


Breadcrumbs::for('corporate.sub-group.index', function ($trail) {
    $trail->push('Corporate Sub-Group', route('corporate.sub-group.index'));
});
Breadcrumbs::for('corporate.sub-group.codeSubGroup.class.index', function ($trail,$codeSubGroup) {
    $trail->push('Corporate Class Drilldown', route('corporate.sub-group.codeSubGroup.class.index',$codeSubGroup));
});


Breadcrumbs::for('corporate.class.index', function ($trail) {
    $trail->push('Corporate Class', route('corporate.class.index'));
});
Breadcrumbs::for('corporate.class.codeClass.article.index', function ($trail,$codeClass) {
    $trail->push('Corporate Article Drilldown', route('corporate.class.codeClass.article.index',$codeClass));
});


Breadcrumbs::for('corporate.article.index', function ($trail) {
    $trail->push('Corporate Article', route('corporate.article.index'));
});
Breadcrumbs::for('corporate.article.codeArticle.item.index', function ($trail, $codeArticle) {
    $trail->push('Corporate Item Drilldown', route('corporate.article.codeArticle.item.index', $codeArticle));
});


Breadcrumbs::for('corporate.item.index', function ($trail) {
    $trail->push('Corporate Items', route('corporate.item.index'));
});

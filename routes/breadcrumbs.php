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

Breadcrumbs::for('profile', function (BreadcrumbTrail $trail) {
    $trail->parent('home');
    $trail->push('My profile', route('profile'));
});
Breadcrumbs::for('profile.show', function (BreadcrumbTrail $trail, $manNo) {
    $trail->parent('home');
    $trail->push('Profile ' . $manNo, route('profile.show', $manNo));
});

// Home > Blog
Breadcrumbs::for('blog', function (BreadcrumbTrail $trail) {
    $trail->parent('home');
    $trail->push('Blog', route('blog'));
});


Breadcrumbs::for('budget.index', function ($trail) {
    $trail->push('Budget Year', route('budget.index'));
});
Breadcrumbs::for('budget.create', function ($trail) {
    $trail->push('Budget Year', route('budget.index'));
    $trail->push('create', route('budget.create'));
});
Breadcrumbs::for('budget.edit', function ($trail, \App\Models\Budget $budget) {
    $trail->push('Budget Year', route('budget.index'));
    $trail->push('create', route('budget.edit', $budget));
});

Breadcrumbs::for('admin.users', function (BreadcrumbTrail $trail) {
    $trail->parent('home');
    $trail->push('Users', route('admin.users'));
});
Breadcrumbs::for('admin.roles', function (BreadcrumbTrail $trail) {
    $trail->parent('home');
    $trail->push('Roles', route('admin.roles'));
});


//CORPORATE
Breadcrumbs::for('corporate.group.index', function ($trail) {
    $trail->push('Corporate Group', route('corporate.group.index'));
});
Breadcrumbs::for('corporate.group.codeGroup.sub-group.index', function ($trail,$codeGroup) {
    $trail->push('Corporate Group Drilldown', route('corporate.group.codeGroup.sub-group.index',$codeGroup));
});


Breadcrumbs::for('corporate.sub-group.index', function ($trail) {
    $trail->push('Corporate Sub-Group', route('corporate.sub-group.index'));
});
Breadcrumbs::for('corporate.group.codeGroup.sub-group.codeSubGroup.class.index', function ($trail,$codeGroup, $codeSubGroup) {
    $trail->push('Corporate Sub-Group Drilldown', route('corporate.group.codeGroup.sub-group.codeSubGroup.class.index',[$codeGroup,$codeSubGroup]));
});


Breadcrumbs::for('corporate.class.index', function ($trail) {
    $trail->push('Corporate Class', route('corporate.class.index'));
});
Breadcrumbs::for('corporate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.index', function ($trail,$codeGroup, $codeSubGroup,$codeClass) {
    $trail->push('Corporate Class Drilldown', route('corporate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.index',[$codeGroup, $codeSubGroup,$codeClass]));
});


Breadcrumbs::for('corporate.article.index', function ($trail) {
    $trail->push('Corporate Article', route('corporate.article.index'));
});
Breadcrumbs::for('corporate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.codeArticle.item.index', function ($trail, $codeGroup, $codeSubGroup,$codeClass,$codeArticle) {
    $trail->push('Corporate Article Drilldown', route('corporate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.codeArticle.item.index', [$codeGroup, $codeSubGroup,$codeClass,$codeArticle]));
});


Breadcrumbs::for('corporate.item.index', function ($trail) {
    $trail->push('Corporate Items', route('corporate.item.index'));
});

Breadcrumbs::for('corporate.account-code.index', function ($trail) {
    $trail->push('Corporate Account Codes', route('corporate.account-code.index'));
});

// Overview and the account / project sections of the three aggregations
foreach (['corporate' => 'Corporate', 'directorate' => 'Directorate', 'bu-cc' => 'BU CC'] as $family => $label) {
    Breadcrumbs::for($family . '.dashboard', function ($trail) use ($family, $label) {
        $trail->push($label . ' Overview', route($family . '.dashboard'));
    });

    Breadcrumbs::for($family . '.account.index', function ($trail) use ($family, $label) {
        $trail->push($label . ' Accounts', route($family . '.account.index'));
    });

    Breadcrumbs::for($family . '.project.index', function ($trail) use ($family, $label) {
        $trail->push($label . ' Projects', route($family . '.project.index'));
    });
}
//END OF CORPORATE

Breadcrumbs::for('analysis.index', function ($trail) {
    $trail->push('Submission analysis', route('analysis.index'));
});

//SUBMISSION CORPORATE
Breadcrumbs::for('submission.corporate.group.index', function ($trail) {
    $trail->push('Submissions Corporate Group', route('submission.corporate.group.index'));
});
Breadcrumbs::for('submission.corporate.group.codeGroup.sub-group.index', function ($trail,$codeGroup) {
    $trail->push('Submissions Corporate Group Drilldown', route('submission.corporate.group.codeGroup.sub-group.index',$codeGroup));
});


Breadcrumbs::for('submission.corporate.sub-group.index', function ($trail) {
    $trail->push('Submissions Corporate Sub-Group', route('submission.corporate.sub-group.index'));
});
Breadcrumbs::for('submission.corporate.group.codeGroup.sub-group.codeSubGroup.class.index', function ($trail,$codeGroup, $codeSubGroup) {
    $trail->push('Submissions Corporate Sub-Group Drilldown', route('submission.corporate.group.codeGroup.sub-group.codeSubGroup.class.index',[$codeGroup,$codeSubGroup]));
});


Breadcrumbs::for('submission.corporate.class.index', function ($trail) {
    $trail->push('Submissions Corporate Class', route('submission.corporate.class.index'));
});
Breadcrumbs::for('submission.corporate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.index', function ($trail,$codeGroup, $codeSubGroup,$codeClass) {
    $trail->push('Submissions Corporate Class Drilldown', route('submission.corporate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.index',[$codeGroup, $codeSubGroup,$codeClass]));
});


Breadcrumbs::for('submission.corporate.article.index', function ($trail) {
    $trail->push('Submissions Corporate Article', route('submission.corporate.article.index'));
});
Breadcrumbs::for('submission.corporate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.codeArticle.item.index', function ($trail, $codeGroup, $codeSubGroup,$codeClass,$codeArticle) {
    $trail->push('Submissions Corporate Article Drilldown', route('submission.corporate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.codeArticle.item.index', [$codeGroup, $codeSubGroup,$codeClass,$codeArticle]));
});


Breadcrumbs::for('submission.corporate.item.index', function ($trail) {
    $trail->push('Corporate Items', route('submission.corporate.item.index'));
});
//END OF SUBMISSION CORPORATE

//DIRECTORATE
Breadcrumbs::for('directorate.group.index', function ($trail) {
    $trail->push('Directorate Group', route('directorate.group.index'));
});
Breadcrumbs::for('directorate.group.codeGroup.sub-group.index', function ($trail,$codeGroup) {
    $trail->push('Directorate Group Drilldown', route('directorate.group.codeGroup.sub-group.index',$codeGroup));
});


Breadcrumbs::for('directorate.sub-group.index', function ($trail) {
    $trail->push('Directorate Sub-Group', route('directorate.sub-group.index'));
});
Breadcrumbs::for('directorate.group.codeGroup.sub-group.codeSubGroup.class.index', function ($trail,$codeGroup, $codeSubGroup) {
    $trail->push('Directorate Sub-Group Drilldown', route('directorate.group.codeGroup.sub-group.codeSubGroup.class.index',[$codeGroup,$codeSubGroup]));
});


Breadcrumbs::for('directorate.class.index', function ($trail) {
    $trail->push('Directorate Class', route('directorate.class.index'));
});
Breadcrumbs::for('directorate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.index', function ($trail,$codeGroup, $codeSubGroup,$codeClass) {
    $trail->push('Directorate Class Drilldown', route('directorate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.index',[$codeGroup, $codeSubGroup,$codeClass]));
});


Breadcrumbs::for('directorate.article.index', function ($trail) {
    $trail->push('Directorate Article', route('directorate.article.index'));
});
Breadcrumbs::for('directorate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.codeArticle.item.index', function ($trail, $codeGroup, $codeSubGroup,$codeClass,$codeArticle) {
    $trail->push('Directorate Article Drilldown', route('directorate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.codeArticle.item.index', [$codeGroup, $codeSubGroup,$codeClass,$codeArticle]));
});


Breadcrumbs::for('directorate.item.index', function ($trail) {
    $trail->push('Directorate Items', route('directorate.item.index'));
});
//END OF DIRECTORATE

//BU-CC
Breadcrumbs::for('bu-cc.group.index', function ($trail) {
    $trail->push('BU CC Group', route('bu-cc.group.index'));
});
Breadcrumbs::for('bu-cc.group.codeGroup.sub-group.index', function ($trail,$codeGroup) {
    $trail->push('BU CC Group Drilldown', route('bu-cc.group.codeGroup.sub-group.index',$codeGroup));
});


Breadcrumbs::for('bu-cc.sub-group.index', function ($trail) {
    $trail->push('BU CC Sub-Group', route('bu-cc.sub-group.index'));
});
Breadcrumbs::for('bu-cc.group.codeGroup.sub-group.codeSubGroup.class.index', function ($trail,$codeGroup, $codeSubGroup) {
    $trail->push('BU CC Sub-Group Drilldown', route('bu-cc.group.codeGroup.sub-group.codeSubGroup.class.index',[$codeGroup,$codeSubGroup]));
});


Breadcrumbs::for('bu-cc.class.index', function ($trail) {
    $trail->push('BU CC Class', route('bu-cc.class.index'));
});
Breadcrumbs::for('bu-cc.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.index', function ($trail,$codeGroup, $codeSubGroup,$codeClass) {
    $trail->push('BU CC Class Drilldown', route('bu-cc.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.index',[$codeGroup, $codeSubGroup,$codeClass]));
});


Breadcrumbs::for('bu-cc.article.index', function ($trail) {
    $trail->push('BU CC Article', route('bu-cc.article.index'));
});
Breadcrumbs::for('bu-cc.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.codeArticle.item.index', function ($trail, $codeGroup, $codeSubGroup,$codeClass,$codeArticle) {
    $trail->push('BU CC Article Drilldown', route('bu-cc.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.codeArticle.item.index', [$codeGroup, $codeSubGroup,$codeClass,$codeArticle]));
});


Breadcrumbs::for('bu-cc.item.index', function ($trail) {
    $trail->push('BU CC Items', route('bu-cc.item.index'));
});
//END OF BU-CC

//ACCOUNTS
Breadcrumbs::for('reporting-line-category.index', function ($trail) {
    $trail->push('Reporting Line Category', route('reporting-line-category.index'));
});
Breadcrumbs::for('reporting-line.reportingLineCategoryId.index', function ($trail,$reportingLineCategoryId ) {
    $trail->push('Reporting Line Category', route('reporting-line-category.index'));
    $trail->push($reportingLineCategoryId, route('reporting-line.reportingLineCategoryId.index',$reportingLineCategoryId));
});


Breadcrumbs::for('reporting-line.index', function ($trail) {
    $trail->push('Reporting Line', route('reporting-line.index'));
});


Breadcrumbs::for('accounts.index', function ($trail) {
    $trail->push('Accounts', route('accounts.index'));
});
Breadcrumbs::for('accounts.reportingLineId.index', function ($trail,$reportingLineId) {
    $trail->push('Reporting Line', route('reporting-line.index'));
    $trail->push($reportingLineId, route('accounts.reportingLineId.index',$reportingLineId));
});
//END OF ACCOUNTS

//SCHEDULE
Breadcrumbs::for('schedule.group.index', function ($trail) {
    $trail->push('Schedule Group', route('schedule.group.index'));
});
Breadcrumbs::for('schedule.group.show', function ($trail, \App\Models\ScheduleGroup $scheduleGroup) {
    $trail->push('Schedule Group', route('schedule.group.index'));
    $trail->push('Details', route('schedule.group.show',$scheduleGroup));
});
Breadcrumbs::for('schedule.group.create', function ($trail, \App\Models\ScheduleGroup $scheduleGroup) {
    $trail->push('Schedule Group', route('schedule.group.index'));
    $trail->push('Create', route('schedule.group.create',$scheduleGroup));
});
Breadcrumbs::for('schedule.group.edit', function ($trail, \App\Models\ScheduleGroup $scheduleGroup, \App\Models\ScheduleGroupItem $scheduleGroupItem) {
    $trail->push('Schedule Group', route('schedule.group.index'));
    $trail->push('Edit', route('schedule.group.edit',[$scheduleGroup,$scheduleGroupItem]));
});


Breadcrumbs::for('schedule.sub-group.index', function ($trail) {
    $trail->push('Schedule Sub Group', route('schedule.sub-group.index'));
});
Breadcrumbs::for('schedule.sub-group.show', function ($trail, \App\Models\ScheduleSubGroup $scheduleSubGroup) {
    $trail->push('Schedule Sub Group', route('schedule.sub-group.index'));
    $trail->push('Details', route('schedule.sub-group.show',$scheduleSubGroup));
});
Breadcrumbs::for('schedule.sub-group.create', function ($trail, \App\Models\ScheduleSubGroup $scheduleSubGroup) {
    $trail->push('Schedule Sub Group', route('schedule.sub-group.index'));
    $trail->push('Create', route('schedule.sub-group.create',$scheduleSubGroup));
});
Breadcrumbs::for('schedule.sub-group.edit', function ($trail, \App\Models\ScheduleSubGroup $scheduleSubGroup, \App\Models\ScheduleSubGroupItem $scheduleSubGroupItem) {
    $trail->push('Schedule Sub Group', route('schedule.sub-group.index'));
    $trail->push('Edit', route('schedule.sub-group.edit',[$scheduleSubGroup,$scheduleSubGroupItem]));
});

Breadcrumbs::for('schedule.class.index', function ($trail) {
    $trail->push('Schedule Class', route('schedule.class.index'));
});
Breadcrumbs::for('schedule.class.show', function ($trail, \App\Models\ScheduleClass $scheduleClass) {
    $trail->push('Schedule Class', route('schedule.class.index'));
    $trail->push('Details', route('schedule.class.show', $scheduleClass));
});
Breadcrumbs::for('schedule.class.create', function ($trail, \App\Models\ScheduleClass $scheduleClass) {
    $trail->push('Schedule Class', route('schedule.class.index'));
    $trail->push('Create', route('schedule.class.create', $scheduleClass));
});
Breadcrumbs::for('schedule.class.edit', function ($trail, \App\Models\ScheduleClass $scheduleClass, \App\Models\ScheduleClassItem $scheduleClassItem) {
    $trail->push('Schedule Class', route('schedule.class.index'));
    $trail->push('Edit', route('schedule.class.edit',[$scheduleClass,$scheduleClassItem]));
});


Breadcrumbs::for('schedule.article.index', function ($trail) {
    $trail->push('Schedule Article', route('schedule.article.index'));
});
Breadcrumbs::for('schedule.article.show', function ($trail, \App\Models\ScheduleArticle $scheduleArticle) {
    $trail->push('Schedule Article', route('schedule.article.index'));
    $trail->push('Details', route('schedule.article.show', $scheduleArticle));
});
Breadcrumbs::for('schedule.article.create', function ($trail, \App\Models\ScheduleArticle $scheduleArticle) {
    $trail->push('Schedule Article', route('schedule.article.index'));
    $trail->push('Create', route('schedule.article.create', $scheduleArticle));
});
Breadcrumbs::for('schedule.article.edit', function ($trail, \App\Models\ScheduleArticle $scheduleArticle, \App\Models\ScheduleArticleItem $scheduleArticleItem) {
    $trail->push('Schedule Article', route('schedule.article.index'));
    $trail->push('Edit', route('schedule.article.edit', [$scheduleArticle,$scheduleArticleItem]));
});



Breadcrumbs::for('schedule.account.index', function ($trail) {
    $trail->push('Schedule Account', route('schedule.account.index'));
});
Breadcrumbs::for('schedule.account.show', function ($trail, \App\Models\ScheduleAccount $scheduleAccount) {
    $trail->push('Schedule Account', route('schedule.account.index'));
    $trail->push('Details', route('schedule.account.show',$scheduleAccount));
});
Breadcrumbs::for('schedule.account.create', function ($trail, \App\Models\ScheduleAccount $scheduleAccount) {
    $trail->push('Schedule Account', route('schedule.account.index'));
    $trail->push('Create', route('schedule.account.create',$scheduleAccount));
});
Breadcrumbs::for('schedule.account.edit', function ($trail, \App\Models\ScheduleAccount $scheduleAccount, \App\Models\ScheduleAccountItem $scheduleAccountItem) {
    $trail->push('Schedule Account', route('schedule.group.index'));
    $trail->push('Edit', route('schedule.account.edit',[$scheduleAccount,$scheduleAccountItem]));
});
//END OF SCHEDULE







Breadcrumbs::for('submission.all.index', function ($trail) {
    $trail->push('All Submissions', route('submission.all.index'));
});

Breadcrumbs::for('submission.article.index', function ($trail) {
    $trail->push('Submission Article', route('submission.article.index'));
});
Breadcrumbs::for('submission.article.create', function ($trail) {
    $trail->push('Submission Article', route('submission.article.index'));
    $trail->push('Create', route('submission.article.create'));
});
Breadcrumbs::for('submission.article.edit', function ($trail, \App\Models\Submission $submission) {
    $trail->push('Submission Article', route('submission.article.index'));
    $trail->push('Edit', route('submission.article.edit',$submission));
});

Breadcrumbs::for('submission.account.index', function ($trail) {
    $trail->push('Submission Account', route('submission.account.index'));
});
Breadcrumbs::for('submission.account.create', function ($trail) {
    $trail->push('Submission Account', route('submission.account.index'));
    $trail->push('Create', route('submission.account.create'));
});
Breadcrumbs::for('submission.account.edit', function ($trail, \App\Models\Submission $submission) {
    $trail->push('Submission Account', route('submission.account.index'));
    $trail->push('Edit', route('submission.account.edit',$submission));
});




Breadcrumbs::for('submission.article.upload.show', function ($trail) {
    $trail->push('Submission Article', route('submission.article.index'));
    $trail->push('Upload', route('submission.article.upload.show'));
});
Breadcrumbs::for('submission.account.upload.show', function ($trail) {
    $trail->push('Submission Account', route('submission.account.index'));
    $trail->push('Upload', route('submission.account.upload.show'));
});

Breadcrumbs::for('submission.project.index', function ($trail) {
    $trail->push('Submission Project', route('submission.project.index'));
});
Breadcrumbs::for('submission.project.create', function ($trail) {
    $trail->push('Submission Project', route('submission.project.index'));
    $trail->push('Create', route('submission.project.create'));
});
Breadcrumbs::for('submission.project.edit', function ($trail, \App\Models\Submission $submission) {
    $trail->push('Submission Project', route('submission.project.index'));
    $trail->push('Edit', route('submission.project.edit', $submission));
});
Breadcrumbs::for('submission.project.upload.show', function ($trail) {
    $trail->push('Submission Project', route('submission.project.index'));
    $trail->push('Upload', route('submission.project.upload.show'));
});

<!-- Main Sidebar Container -->
<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <a href="{{route('corporate.group.index')}}" class="brand-link">
        <img src="{{asset('assets-dashboard/dist/img/logo/zesco_logo.png')}}" alt="AdminLTE Logo"
             class="brand-image img-circle elevation-3" style="opacity: .8">
        <span class="brand-text font-weight-light">{{\Illuminate\Support\Str::upper(config('app.name'))}}</span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
        <!-- Sidebar user panel (optional) -->
        <div class="user-panel mt-3 pb-3 mb-3 d-flex">
            <div class="image">
                <img src="{{asset('assets-dashboard/dist/img/face/face-0.jpg')}}" class="img-circle elevation-2"
                     alt="User Image">
            </div>
            <div class="info">
                <a href="#" class="d-block">{{Auth::user()->getFullnameAttribute() ?? "Developer"}}</a>
            </div>
        </div>


        <!-- Sidebar Menu -->
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar nav-child-indent flex-column" data-widget="treeview" role="menu"
                data-accordion="false">
                <!-- Add icons to the links using the .nav-icon class
                     with font-awesome or any other icon font library -->
                <li class="nav-item">
                    <a href="{{route('budget.index')}}"
                       class="{{ Route::is('budget.index') ? 'active' : '' }} nav-link">
                        <i class="far fa-circle nav-icon text-green"></i>
                        <p>Budget year</p>
                    </a>
                </li>



                    <li class="nav-header text-bold">Aggregation</li>
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-folder-open"></i>
                            <p>
                                Corporate
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>

                        <ul class="nav nav-treeview">

                            <li class="nav-item">
                                <a href="{{route('corporate.group.index')}}"
                                   class="{{ Route::is('corporate.group.index') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon text-green"></i>
                                    <p>Group</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{route('corporate.sub-group.index')}}"
                                   class="{{ Route::is('corporate.sub-group.index') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon text-green"></i>
                                    <p>Sub Group</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{route('corporate.class.index')}}"
                                   class="{{ Route::is('corporate.class.index') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon text-green"></i>
                                    <p>Class</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{route('corporate.article.index')}}"
                                   class="{{ Route::is('corporate.article.index') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon text-green"></i>
                                    <p>Article</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{route('corporate.item.index')}}"
                                   class="{{ Route::is('corporate.item.*') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon text-green"></i>
                                    <p>Items</p>
                                </a>
                            </li>


                            <li class="nav-item">
                                <a href="{{route('corporate.account-code.index')}}"
                                   class="{{ Route::is('corporate.account-code.*') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon text-green"></i>
                                    <p>Account Code</p>
                                </a>
                            </li>

                        </ul>
                    </li>
                @if(Auth::user()->man_no == '76285')
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-folder-open"></i>
                            <p>
                                Directorate
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>

                        <ul class="nav nav-treeview">

                            <li class="nav-item">
                                <a href="{{route('directorate.group.index')}}"
                                   class="{{ Route::is('directorate.group.index') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon text-green"></i>
                                    <p>Group</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{route('directorate.sub-group.index')}}"
                                   class="{{ Route::is('directorate.sub-group.index') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon text-green"></i>
                                    <p>Sub Group</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{route('directorate.class.index')}}"
                                   class="{{ Route::is('directorate.class.index') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon text-green"></i>
                                    <p>Class</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{route('directorate.article.index')}}"
                                   class="{{ Route::is('directorate.article.index') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon text-green"></i>
                                    <p>Article</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{route('directorate.item.index')}}"
                                   class="{{ Route::is('directorate.item.*') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon text-green"></i>
                                    <p>Items</p>
                                </a>
                            </li>

                        </ul>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-folder-open"></i>
                            <p>
                                BU/CC
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>

                        <ul class="nav nav-treeview">

                            <li class="nav-item">
                                <a href="{{route('bu-cc.group.index')}}"
                                   class="{{ Route::is('bu-cc.group.index') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon text-green"></i>
                                    <p>Group</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{route('bu-cc.sub-group.index')}}"
                                   class="{{ Route::is('bu-cc.sub-group.index') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon text-green"></i>
                                    <p>Sub Group</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{route('bu-cc.class.index')}}"
                                   class="{{ Route::is('bu-cc.class.index') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon text-green"></i>
                                    <p>Class</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{route('bu-cc.article.index')}}"
                                   class="{{ Route::is('bu-cc.article.index') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon text-green"></i>
                                    <p>Article</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{route('bu-cc.item.index')}}"
                                   class="{{ Route::is('bu-cc.item.*') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon text-green"></i>
                                    <p>Items</p>
                                </a>
                            </li>

                        </ul>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-folder"></i>
                            <p>
                                Accounts
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>

                        <ul class="nav nav-treeview">

                            <li class="nav-item">
                                <a href="{{route('reporting-line-category.index')}}"
                                   class="{{ Route::is('reporting-line-category.*') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Report line Category</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{route('reporting-line.index')}}"
                                   class="{{ Route::is('reporting-line.*') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Reporting Line</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{route('accounts.index')}}"
                                   class="{{ Route::is('accounts.*') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Accounts</p>
                                </a>
                            </li>

                        </ul>
                    </li>

                    <li class="nav-header text-bold">Aggregation by Submission</li>
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-folder-open"></i>
                            <p>
                                Corporate
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>

                        <ul class="nav nav-treeview">

                            <li class="nav-item">
                                <a href="{{route('submission.corporate.group.index')}}"
                                   class="{{ Route::is('submission.corporate.group.index') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon text-green"></i>
                                    <p>Group</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{route('submission.corporate.sub-group.index')}}"
                                   class="{{ Route::is('submission.corporate.sub-group.index') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon text-green"></i>
                                    <p>Sub Group</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{route('submission.corporate.class.index')}}"
                                   class="{{ Route::is('submission.corporate.class.index') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon text-green"></i>
                                    <p>Class</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{route('submission.corporate.article.index')}}"
                                   class="{{ Route::is('submission.corporate.article.index') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon text-green"></i>
                                    <p>Article</p>
                                </a>
                            </li>


                        </ul>
                    </li>
                @endif

{{--                @if(Auth::user()->man_no == 76285)--}}
                <li class="nav-header text-bold">Submissions</li>

                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-folder-open"></i>
                            <p>
                                Corporate
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>

                        <ul class="nav nav-treeview">

                            <li class="nav-item">
                                <a href="{{route('submission.article.index')}}"
                                   class="{{ Route::is('submission.article.*') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon text-green"></i>
                                    <p>Article</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{route('submission.account.index')}}"
                                   class="{{ Route::is('submission.account.*') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon text-green"></i>
                                    <p>Account</p>
                                </a>
                            </li>

                            {{--                        <li class="nav-item">--}}
                            {{--                            <a href="{{route('schedule.item.index')}}"--}}
                            {{--                               class="{{ Route::is('schedule.item.*') ? 'active' : '' }} nav-link">--}}
                            {{--                                <i class="far fa-circle nav-icon text-green"></i>--}}
                            {{--                                <p>Items</p>--}}
                            {{--                            </a>--}}
                            {{--                        </li>--}}

                        </ul>
                    </li>
{{--                @endif--}}


                <li class="nav-header text-bold">Schedule</li>
                <li class="nav-item">
                    <a href="#" class="nav-link">
                        <i class="nav-icon fas fa-folder-open"></i>
                        <p>
                            Article
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>

                    <ul class="nav nav-treeview">

                        <li class="nav-item">
                            <a href="{{route('schedule.group.index')}}"
                               class="{{ Route::is('schedule.group.*') ? 'active' : '' }} nav-link">
                                <i class="far fa-circle nav-icon text-green"></i>
                                <p>Group</p>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{route('schedule.sub-group.index')}}"
                               class="{{ Route::is('schedule.sub-group.*') ? 'active' : '' }} nav-link">
                                <i class="far fa-circle nav-icon text-green"></i>
                                <p>Sub Group</p>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{route('schedule.class.index')}}"
                               class="{{ Route::is('schedule.class.*') ? 'active' : '' }} nav-link">
                                <i class="far fa-circle nav-icon text-green"></i>
                                <p>Class</p>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{route('schedule.article.index')}}"
                               class="{{ Route::is('schedule.article.*') ? 'active' : '' }} nav-link">
                                <i class="far fa-circle nav-icon text-green"></i>
                                <p>Article</p>
                            </a>
                        </li>

{{--                        <li class="nav-item">--}}
{{--                            <a href="{{route('schedule.item.index')}}"--}}
{{--                               class="{{ Route::is('schedule.item.*') ? 'active' : '' }} nav-link">--}}
{{--                                <i class="far fa-circle nav-icon text-green"></i>--}}
{{--                                <p>Items</p>--}}
{{--                            </a>--}}
{{--                        </li>--}}

                    </ul>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link">
                        <i class="nav-icon fas fa-folder-open"></i>
                        <p>
                            Account
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>

                    <ul class="nav nav-treeview">

                        <li class="nav-item">
                            <a href="{{route('schedule.account.index')}}"
                               class="{{ Route::is('schedule.account.*') ? 'active' : '' }} nav-link">
                                <i class="far fa-circle nav-icon text-green"></i>
                                <p>Account Code</p>
                            </a>
                        </li>



                    </ul>
                </li>

            </ul>
        </nav>
        <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
</aside>

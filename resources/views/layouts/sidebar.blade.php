<!-- Main Sidebar Container -->
<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <a href="{{route('landing-page.index')}}" class="brand-link">
        <img src="{{asset('assets-dashboard/dist/img/logo/zesco_logo.png')}}" alt="AdminLTE Logo" class="brand-image img-circle elevation-3" style="opacity: .8">
        <span class="brand-text font-weight-light">{{\Illuminate\Support\Str::upper(config('app.name'))}}</span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
        <!-- Sidebar user panel (optional) -->
        <div class="user-panel mt-3 pb-3 mb-3 d-flex">
            <div class="image">
                <img src="{{asset('assets-dashboard/dist/img/face/face-0.jpg')}}" class="img-circle elevation-2" alt="User Image">
            </div>
            <div class="info">
                <a href="#" class="d-block">{{Auth::user()->getFullnameAttribute() ?? "Developer"}}</a>
            </div>
        </div>


        <!-- Sidebar Menu -->
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar nav-child-indent flex-column" data-widget="treeview" role="menu" data-accordion="false">
                <!-- Add icons to the links using the .nav-icon class
                     with font-awesome or any other icon font library -->

                <li class="nav-header">Document Management</li>
                <li class="nav-item">
                    <a href="#" class="nav-link">
                        <i class="nav-icon fas fa-eye"></i>
                        <p>
                            View
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>

                    <ul class="nav nav-treeview">

                        <li class="nav-item">
                            <a href="{{route('landing-page.index')}}"
                               class="{{ Route::is('landing-page.index') ? 'active' : '' }} nav-link">
                                <i class="far fa-circle nav-icon"></i>
                                <p>Home</p>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{route('controlled-document.dashboard')}}"
                               class="{{ Route::is('controlled-document.dashboard') ? 'active' : '' }} nav-link">
                                <i class="far fa-circle nav-icon"></i>
                                <p>Controlled Docs Dashboard</p>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{route('uncontrolled-document.dashboard')}}"
                               class="{{ Route::is('uncontrolled-document.dashboard') ? 'active' : '' }} nav-link">
                                <i class="far fa-circle nav-icon"></i>
                                <p>Uncontrolled Docs Dashboard</p>
                            </a>
                        </li>

                        @can(config("perm.controlled-document-management-report-doc-status:menu"))
                            <li class="nav-item">
                                <a href="{{route('controlled-document.report.status.index')}}"
                                   class="{{ Route::is('controlled-document.report.status.index') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Controlled Docs Status</p>
                                </a>
                            </li>
                        @endcan

                        @can(config("perm.controlled-document-management-report:menu"))
                            <li class="nav-item">
                                <a href="{{route('controlled-document.report.index')}}"
                                   class="{{ Route::is('controlled-document.report.index') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Controlled Report</p>
                                </a>
                            </li>
                        @endcan

                        @can(config("perm.uncontrolled-document-management-report:menu"))
                            <li class="nav-item">
                                <a href="{{route('uncontrolled-document.report.index')}}"
                                   class="{{ Route::is('uncontrolled-document.report.index') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Uncontrolled Report</p>
                                </a>
                            </li>
                        @endcan


                        <li class="nav-item">
                            <a href="{{route('controlled-document.public.list')}}"
                               class="{{ Route::is(['controlled-document.public.list']) ? 'active' : '' }} nav-link">
                                <i class="far fa-circle nav-icon"></i>
                                <p>Controlled Docs</p>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{route('uncontrolled-document.public.list')}}"
                               class="{{ Route::is('uncontrolled-document.public.*') ? 'active' : '' }} nav-link">
                                <i class="far fa-circle nav-icon"></i>
                                <p>Un-controlled Docs</p>
                            </a>
                        </li>

                    </ul>
                </li>

                @canany([config("perm.controlled-document-management-form:menu"),config("perm.uncontrolled-document-management-form:menu")])
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-folder-open"></i>
                            <p>
                                Create Doc
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>

                        <ul class="nav nav-treeview">

                            @can(config("perm.controlled-document-management-form:menu"))
                                <li class="nav-item">
                                    <a href="{{route('controlled-document.index')}}"
                                       class="{{ Route::is(['controlled-document.index','controlled-document.create','controlled-document.edit']) ? 'active' : '' }} nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Controlled Docs</p>
                                    </a>
                                </li>
                            @endcan

                            @can(config("perm.uncontrolled-document-management-form:menu"))
                                <li class="nav-item">
                                    <a href="{{route('uncontrolled-document.index')}}"
                                       class="{{ Route::is('uncontrolled-document.*') ? 'active' : '' }} nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Un-controlled Docs</p>
                                    </a>
                                </li>
                            @endcan

                        </ul>
                    </li>
                @endcanany

                @canany([config("perm.controlled-document-management-approval:menu")])
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-check-circle"></i>
                            <p>
                                Approval
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>

                        <ul class="nav nav-treeview">

                            @can(config("perm.controlled-document-management-approval:menu"))
                                <li class="nav-item">
                                    <a href="{{route('approval.controlled-document.index')}}"
                                       class="{{ Route::is('approval.controlled-document.*') ? 'active' : '' }} nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Controlled Doc</p>
                                    </a>
                                </li>
                            @endcan

                        </ul>
                    </li>
                @endcanany

                <li class="nav-header">Non-Conformance Management</li>
                <li class="nav-item">
                    <a href="#" class="nav-link">
                        <i class="nav-icon fas fa-eye"></i>
                        <p>
                            View
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>

                    <ul class="nav nav-treeview">

                        <li class="nav-item">
                            <a href="{{route('non-conformance-management.dashboard')}}"
                               class="{{ Route::is('non-conformance-management.dashboard') ? 'active' : '' }} nav-link">
                                <i class="far fa-circle nav-icon"></i>
                                <p>Non Conformance Dashboard</p>
                            </a>
                        </li>

                        @can(config("perm.non-conformance-management-report:menu"))
                            <li class="nav-item">
                                <a href="{{route('non-conformance-management.report.index')}}"
                                   class="{{ Route::is('non-conformance-management.report.index') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Non Conformance Report</p>
                                </a>
                            </li>
                        @endcan

                    </ul>
                </li>


                <li class="nav-item">
                    <a href="#" class="nav-link">
                        <i class="nav-icon fas fa-folder-open"></i>
                        <p>
                            Create Non Conformance
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>

                    <ul class="nav nav-treeview">

                        @can(config("perm.non-conformance-management-form:menu"))
                            <li class="nav-item">
                                <a href="{{route('non-conformance-management.index')}}"
                                   class="{{ Route::is('non-conformance-management.*') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Non Conformance</p>
                                </a>
                            </li>
                        @endcan


                    </ul>
                </li>


                <li class="nav-item">
                    <a href="#" class="nav-link">
                        <i class="nav-icon fas fa-check-circle"></i>
                        <p>
                            View Assigned
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>

                    <ul class="nav nav-treeview">

                        @can(config("perm.non-conformance-management-approval:menu-mine"))
                            <li class="nav-item">
                                <a href="{{route('approval.non-conformance.mine.index')}}"
                                   class="{{ Route::is('approval.non-conformance.mine.*') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Assigned to Me</p>
                                </a>
                            </li>
                        @endcan

                        @can(config("perm.non-conformance-management-approval:menu-other"))
                            <li class="nav-item">
                                <a href="{{route('approval.non-conformance.other.index')}}"
                                   class="{{ Route::is('approval.non-conformance.other.*') ? 'active' : '' }} nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Assigned to Others</p>
                                </a>
                            </li>
                        @endcan

                    </ul>
                </li>

                @canany([config("perm.task-management-form:menu-mine"), config("perm.task-management-form:menu-other")])
                    <li class="nav-header">Task Management</li>
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-folder-open"></i>
                            <p>
                                View Tasks
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>

                        <ul class="nav nav-treeview">

                            @can(config("perm.task-management-form:menu-mine"))
                                <li class="nav-item">
                                    <a href="{{route('task.mine.index')}}"
                                       class="{{ Route::is('task.mine.*') ? 'active' : '' }} nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Assigned to Me</p>
                                    </a>
                                </li>
                            @endcan

                            @can(config("perm.task-management-form:menu-other"))
                                <li class="nav-item">
                                    <a href="{{route('task.other.index')}}"
                                       class="{{ Route::is('task.other.*') ? 'active' : '' }} nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Assigned To Others</p>
                                    </a>
                                </li>
                            @endcan


                        </ul>
                    </li>
                @endcanany

                <li class="nav-header">Improvement Opportunity</li>
                <li class="nav-item">
                    <a href="#" class="nav-link">
                        <i class="nav-icon fas fa-folder-open"></i>
                        <p>
                            Forms (Coming Soon)
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>

                    <ul class="nav nav-treeview">

                        <li class="nav-item">
                            <a href="{{route('landing-page.index')}}"
                               class="{{ Route::is('#') ? 'active' : '' }} nav-link">
                                <i class="far fa-circle nav-icon"></i>
                                <p>Coming soon</p>
                            </a>
                        </li>


                    </ul>
                </li>

                <li class="nav-header">Incident Management</li>
                <li class="nav-item">
                    <a href="#" class="nav-link">
                        <i class="nav-icon fas fa-folder-open"></i>
                        <p>
                            Forms (Coming Soon)
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>

                    <ul class="nav nav-treeview">

                        <li class="nav-item">
                            <a href="{{route('landing-page.index')}}"
                               class="{{ Route::is('#') ? 'active' : '' }} nav-link">
                                <i class="far fa-circle nav-icon"></i>
                                <p>Coming soon</p>
                            </a>
                        </li>


                    </ul>
                </li>

                @canany([config("perm.configuration-directorate:menu"),config("perm.configuration-document-type:menu"),config("perm.configuration-non-conformance-type:menu")])
                    <li class="nav-header">Configuration</li>
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-folder-open"></i>
                            <p>
                                Forms
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>

                        <ul class="nav nav-treeview">

{{--                            @can(config("perm.configuration-directorate:menu"))--}}
                                <li class="nav-item">
                                    <a href="{{route('support.look-up.form')}}"
                                       class="{{ Route::is('support.look-up.form') ? 'active' : '' }} nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Look Up User</p>
                                    </a>
                                </li>
{{--                            @endcan--}}

                            @can(config("perm.configuration-directorate:menu"))
                                <li class="nav-item">
                                    <a href="{{route('configuration.directorate.index')}}"
                                       class="{{ Route::is('configuration.directorate.*') ? 'active' : '' }} nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Directorate</p>
                                    </a>
                                </li>
                            @endcan

                            @can(config("perm.configuration-document-type:menu"))
                                <li class="nav-item">
                                    <a href="{{route('configuration.document-type.index')}}"
                                       class="{{ Route::is('configuration.document-type.*') ? 'active' : '' }} nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Document Type</p>
                                    </a>
                                </li>
                            @endcan

                            @can(config("perm.configuration-non-conformance-source:menu"))
                                <li class="nav-item">
                                    <a href="{{route('configuration.non-conformance-source.index')}}"
                                       class="{{ Route::is('configuration.non-conformance-source.*') ? 'active' : '' }} nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Non Conformance Source</p>
                                    </a>
                                </li>
                            @endcan

                            @can(config("perm.configuration-non-conformance-type:menu"))
                                <li class="nav-item">
                                    <a href="{{route('configuration.non-conformance-type.index')}}"
                                       class="{{ Route::is('configuration.non-conformance-type.*') ? 'active' : '' }} nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Non Conformance Type</p>
                                    </a>
                                </li>
                            @endcan

                            @can(config("perm.users:menu"))
                                <li class="nav-item">
                                    <a href="{{route('users.index')}}"
                                       class="{{ Route::is('users.*') ? 'active' : '' }} nav-link">
                                        <i class="nav-icon far fa-user"></i>
                                        <p>Users</p>
                                    </a>
                                </li>
                            @endcan

                            @can(config("perm.roles:menu"))
                                <li class="nav-item">
                                    <a href="{{route('roles.index')}}"
                                       class="{{ Route::is('roles.*') ? 'active' : '' }} nav-link">
                                        <i class="nav-icon far fa-user"></i>
                                        <p>Roles</p>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                @endcanany






                {{--                <li class="nav-header">LABELS</li>--}}

                {{--                <li class="nav-item">--}}

                {{--                    <a href="{{route('human-resource.employee.index')}}"--}}
                {{--                       class="{{ Route::is('transactions.index') ? 'active' : '' }} nav-link">--}}
                {{--                        <i class="nav-icon far fa-circle text-info"></i>--}}
                {{--                        <p>Transactions</p>--}}
                {{--                    </a>--}}
                {{--                </li>--}}

            </ul>
        </nav>
        <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
</aside>

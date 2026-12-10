<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{config("app.name")}}</title>

    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{asset('assets-dashboard/plugins/fontawesome-free/css/all.min.css')}}">
    <!-- Ionicons -->
    <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css')}}">

    <link rel="stylesheet" href="{{asset('assets-dashboard/plugins/fonts/@fortawesome/fa-regular-400.ttf')}}">
    <link rel="stylesheet" href="{{asset('assets-dashboard/plugins/fonts/@fortawesome/fa-regular-400.woff2')}}">
    <link rel="stylesheet" href="{{asset('assets-dashboard/plugins/fonts/@fortawesome/fa-solid-900.ttf')}}">
    <link rel="stylesheet" href="{{asset('assets-dashboard/plugins/fonts/@fortawesome/fa-solid-900.woff2')}}">
    <!-- Tempusdominus Bootstrap 4 -->
    <link rel="stylesheet" href="{{asset('assets-dashboard/plugins/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css')}}">
    <!-- iCheck -->
    <link rel="stylesheet" href="{{asset('assets-dashboard/plugins/icheck-bootstrap/icheck-bootstrap.min.css')}}">
    <!-- JQVMap -->
    <link rel="stylesheet" href="{{asset('assets-dashboard/plugins/jqvmap/jqvmap.min.css')}}">
    <!-- Theme style -->
    <link rel="stylesheet" href="{{asset('assets-dashboard/dist/css/adminlte.min.css')}}">
    <!-- overlayScrollbars -->
    <link rel="stylesheet" href="{{asset('assets-dashboard/plugins/overlayScrollbars/css/OverlayScrollbars.min.css')}}">
    <!-- Daterange picker -->
    <link rel="stylesheet" href="{{asset('assets-dashboard/plugins/daterangepicker/daterangepicker.css')}}">
    <!-- summernote -->
    <link rel="stylesheet" href="{{asset('assets-dashboard/plugins/summernote/summernote-bs4.min.css')}}">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@19.2.16/build/css/intlTelInput.css">

    <link href="{{ asset('assets-dashboard/css/select2/select2.min.css')}}" rel="stylesheet"/>
    <link href="{{ asset('assets-dashboard/css/select2/select2-bootstrap4.min.css')}}" rel="stylesheet"/>


    <style>
        .chart-outer {

            margin: 2em auto;
        }

        #container {
            min-height: 600px;
            margin-top: 2em;
            min-width: 380px;
        }

        .graph-container {
            min-height: 600px;
            margin-top: 2em;
            min-width: 380px;
        }

        .highcharts-data-table table {
            border-collapse: collapse;
            border-spacing: 0;
            background: white;
            min-width: 100%;
            margin-top: 10px;
            font-family: sans-serif;
            font-size: 0.9em;
        }

        .highcharts-data-table td,
        .highcharts-data-table th,
        .highcharts-data-table caption {
            border: 1px solid silver;
            padding: 0.5em;
        }

        .highcharts-data-table tr:nth-child(even),
        .highcharts-data-table thead tr {
            background: #f8f8f8;
        }

        .highcharts-data-table tr {
            cursor: pointer;
        }

        .highcharts-data-table tr:hover {
            background: #eff;
        }

        .highcharts-data-table caption {
            border-bottom: none;
            font-size: 1.1em;
            font-weight: bold;
        }

        .highcharts-sort-ascending::after {
            content: " ↓";
        }

        .highcharts-sort-descending::after {
            content: " ↑";
        }

        .watermark-image {
            background-image: url({{ asset('assets-dashboard/dist/Screenshot_6.png')}});

            /* Add the blur effect */
            /*filter: blur(8px);*/
            /*-webkit-filter: blur(8px);*/


            /* Full height */
            height: 100%;

            /* Center and scale the image nicely */
            background-position: center;
            background-repeat: no-repeat;
            background-size: cover;
            /*background-size: 50%;*/
        }

    </style>

    @stack('custom-styles')
    @livewireStyles
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <!-- Preloader -->
    <div class="preloader flex-column justify-content-center align-items-center">
        <img class="animation__shake" src="{{asset('assets-dashboard/dist/img/logo/zesco_logo.png')}}" alt="Logo" height="60" width="60">
    </div>

    {{-- NAV BAR --}}
    @include('layouts.navbar')
    {{-- NAV BAR --}}

    {{-- SIDE BAR --}}
    @include('layouts.sidebar')
    {{-- SIDE BAR --}}

    <!-- Content Wrapper. Contains page content -->
{{--    <div class="content-wrapper {{Route::is('landing-page.index') || Route::is('launch.two.index')? 'watermark-image' : '' }}">--}}
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
{{--                        <h1 class="m-0">Dashboard</h1>--}}
                        <h1>{{ Breadcrumbs::exists() ? Breadcrumbs::render() : '' }}</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
{{--                            <li class="breadcrumb-item"><a href="#">Home</a></li>--}}
{{--                            <li class="breadcrumb-item active">Dashboard v1</li>--}}
                        </ol>
                    </div><!-- /.col -->
                </div><!-- /.row -->
            </div><!-- /.container-fluid -->
        </div>
        <!-- /.content-header -->

        {{-- MAIN CONTENT --}}
        <section class="content">
            <div class="container-fluid">
{{--                {{ $slot }}--}}
                @isset($slot)
                    {{$slot}}
                @else
                    @yield('content')
                @endisset
            </div><!-- /.container-fluid -->
        </section>
        {{-- END MAIN CONTENT --}}

    </div>
    <!-- /.content-wrapper -->

    {{--FOOTER --}}
    @include('layouts.footer')
    {{--END OF FOOTER --}}

    <!-- Control Sidebar -->
    <aside class="control-sidebar control-sidebar-dark">
        <!-- Control sidebar content goes here -->
    </aside>
    <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->

<!-- jQuery -->
<script src="{{asset('assets-dashboard/plugins/jquery/jquery.min.js')}}"></script>
<!-- jQuery UI 1.11.4 -->
<script src="{{asset('assets-dashboard/plugins/jquery-ui/jquery-ui.min.js')}}"></script>
<!-- Resolve conflict in jQuery UI tooltip with Bootstrap tooltip -->
<script>
    $.widget.bridge('uibutton', $.ui.button)
</script>
<!-- Bootstrap 4 -->
<script src="{{asset('assets-dashboard/plugins/bootstrap/js/bootstrap.bundle.min.js')}}"></script>
<script src="{{ asset('assets-dashboard/js/select2/select2.full.min.js')}}" type="text/javascript"></script>
<!-- ChartJS -->
<script src="{{asset('assets-dashboard/plugins/chart.js/Chart.min.js')}}"></script>
<!-- Sparkline -->
<script src="{{asset('assets-dashboard/plugins/sparklines/sparkline.js')}}"></script>
<!-- JQVMap -->
<script src="{{asset('assets-dashboard/plugins/jqvmap/jquery.vmap.min.js')}}"></script>
<script src="{{asset('assets-dashboard/plugins/jqvmap/maps/jquery.vmap.usa.js')}}"></script>
<!-- jQuery Knob Chart -->
<script src="{{asset('assets-dashboard/plugins/jquery-knob/jquery.knob.min.js')}}"></script>
<!-- daterangepicker -->
<script src="{{asset('assets-dashboard/plugins/moment/moment.min.js')}}"></script>
<script src="{{asset('assets-dashboard/plugins/daterangepicker/daterangepicker.js')}}"></script>
<!-- Tempusdominus Bootstrap 4 -->
<script src={{asset('assets-dashboard/"plugins/tempusdominus-bootstrap-4/js/tempusdominus-bootstrap-4.min.js')}}"></script>
<!-- Summernote -->
<script src="{{asset('assets-dashboard/plugins/summernote/summernote-bs4.min.js')}}"></script>
<!-- overlayScrollbars -->
<script src="{{asset('assets-dashboard/plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js')}}"></script>
<!-- AdminLTE App -->
<script src="{{asset('assets-dashboard/dist/js/adminlte.js')}}"></script>
<!-- AdminLTE for demo purposes -->
{{--<script src="{{asset('assets-dashboard/dist/js/demo.js')}}"></script>--}}
<!-- AdminLTE dashboard demo (This is only for demo purposes) -->
{{--<script src="{{asset('assets-dashboard/dist/js/pages/dashboard.js')}}"></script>--}}

<script src="https://cdn.jsdelivr.net/npm/intl-tel-input@19.2.16/build/js/utils.js"></script>
<script src="https://cdn.jsdelivr.net/npm/intl-tel-input@19.2.16/build/js/intlTelInput.min.js"></script>


<script src="{{asset('assets-dashboard/js/highcharts/highcharts.js')}}"></script>
<script src="{{asset('assets-dashboard/js/highcharts/drilldown.js')}}"></script>
<script src="{{asset('assets-dashboard/js/highcharts/boost.js')}}"></script>
<script src="{{asset('assets-dashboard/js/highcharts/exporting.js')}}"></script>
<script src="{{asset('assets-dashboard/js/highcharts/export-data.js')}}"></script>
<script src="{{asset('assets-dashboard/js/highcharts/accessibility.js')}}"></script>

<script type="text/javascript">

    $(function () {
        $('[data-toggle="popover"]').popover()
    })

    document.addEventListener('livewire:init', () => {

        Livewire.on('closeModal', (event) => {

            $('#staticBackdrop').modal('hide');

                $(document).Toasts('create', {
                    icon: 'fas fa-envelope fa-lg',
                    class: 'bg-success',
                    title: event.title,
                    subtitle: "",
                    body: event.body,
                })


        });
    });

</script>
@stack('custom-scripts')
@livewireScripts
</body>
</html>

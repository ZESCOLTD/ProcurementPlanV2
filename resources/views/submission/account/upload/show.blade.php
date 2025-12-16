@extends('layouts.master')

@section('content')
    <div class="row">
        <div class="col-md-6">

            @if ($message = Session::get('message'))
                <div class="alert alert-success alert-block">
                    <button type="button" class="close" data-dismiss="alert">×</button>
                    <p>{{ $message }}</p>
                </div>
            @endif


            <div class="card">
                <div class="card-header">

                    <a class="btn btn-outline-success float-right" href="{{ route('submission.article.index') }}">
                        <i class="fa fa-backward"></i> Back
                    </a>
                    <h4 class="title">Upload Account Based Procurement Plan</h4>

                </div>
                <!-- /.card-header -->
                <div class="card-body p-0">

                    {{-- validation error  --}}
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <strong>Whoops!</strong> There were some problems with your input.<br><br>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (session()->has('failures'))

                        <table class="table table-danger">
                            <tr>
                                <th>Row</th>
                                <th>Attribute</th>
                                <th>Errors</th>
                                <th>Value</th>
                            </tr>

                            @foreach (session()->get('failures') as $validation)
                                <tr>
                                    <td>{{ $validation->row() }}</td>
                                    <td>{{ $validation->attribute() }}</td>
                                    <td>
                                        <ul>
                                            @foreach ($validation->errors() as $e)
                                                <li>{{ $e }}</li>
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td>
                                        {{ $validation->values()[$validation->attribute()] }}
                                    </td>
                                </tr>
                            @endforeach
                        </table>

                    @endif

                    <form id="form" action="{{ route('submission.account.upload.import') }}"
                          method="POST"
                          enctype="multipart/form-data"
                          data-parsley-validate="">
                        @csrf

                        <div class="card-body">

                            {{--                                        <div class="row">--}}

                            {{--                                            <div class="col-md-6">--}}

                            {{--                                                <div class="form-group">--}}
                            {{--                                                    <label>Asset Category(If CAPEX)</label>--}}
                            {{--                                                    <input type="text" class="form-control"--}}
                            {{--                                                           name="assert_category"--}}
                            {{--                                                           placeholder="If CAPEX, please enter assert category"--}}

                            {{--                                                           data-parsley-required-message="You must enter assert category"--}}
                            {{--                                                           data-parsley-pattern="/^[a-zA-Z0-9.,:;/()-\s]*$/"--}}
                            {{--                                                           data-parsley-pattern-message="No special characters please"--}}
                            {{--                                                           data-parsley-minlength="3"--}}
                            {{--                                                           data-parsley-minlength-message="assert category is too short"--}}
                            {{--                                                           data-parsley-maxlength="150"--}}
                            {{--                                                           data-parsley-maxlength-message="assert category is too long"--}}
                            {{--                                                    >--}}
                            {{--                                                </div>--}}

                            {{--                                            </div>--}}

                            {{--                                            <div class="col-md-6">--}}

                            {{--                                                <div class="form-group">--}}
                            {{--                                                    <label>CAPEX Budget ID</label>--}}
                            {{--                                                    <input type="text" class="form-control"--}}
                            {{--                                                           name="capex_budget_id"--}}
                            {{--                                                           placeholder="Please enter Budget ID for CAPEX"--}}

                            {{--                                                           data-parsley-required-message="You must enter CAPEX Budget ID"--}}
                            {{--                                                           data-parsley-pattern="/^[a-zA-Z0-9.,:;/()-\s]*$/"--}}
                            {{--                                                           data-parsley-pattern-message="No special characters please"--}}
                            {{--                                                           data-parsley-minlength="3"--}}
                            {{--                                                           data-parsley-minlength-message="CAPEX Budget ID is too short"--}}
                            {{--                                                           data-parsley-maxlength="50"--}}
                            {{--                                                           data-parsley-maxlength-message="CAPEX Budget ID is too long"--}}
                            {{--                                                    >--}}
                            {{--                                                </div>--}}

                            {{--                                            </div>--}}

                            {{--                                        </div>--}}

                            <p class="text-bold">To ensure a successfully upload;</p>
                            <ul>
                                <li>Please download the template</li>
                                <li>Fill in the template</li>
                                <li>Upload the filled template</li>
                            </ul>

                            <div class="row">

                                <div class="col-md-6">
                                    <a href="{{asset('files/ProcurementPlan-Account-Template.xlsx')}}"  class="btn btn-outline-success  float-left">Download Template</a>
                                </div>

                            </div>

                            <br/>
                            <br/>

                            <div class="row">

                                <div class="col-md-12">

                                    <div class="form-group">
                                        <label>File</label>
                                        <input type="file" class="form-control"
                                               id="file"
                                               name="file"
                                               placeholder="Please select file"

                                               data-parsley-required="true"
                                               data-parsley-required-message="You must upload file"
                                        >
                                    </div>

                                </div>

                            </div>



                        </div>

                        <div class="modal-footer">

                            <p id="message" style="display: none">Depending on the number of entries, this might take a while,please wait....</p>

                            <a href="{{ route('submission.article.index') }}" class="btn btn-outline-secondary">Cancel</a>

                            <button type="submit" class="btn btn-outline-success">Submit</button>

                        </div>
                    </form>

                </div>
                <!-- /.card-body -->
            </div>
            <!-- /.card -->
        </div>
    </div>
@endsection
@push('custom-scripts')
    <script type="text/javascript">


        var CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
        $(document).ready(function(){

            $('form').submit(function (event) {

                if ($("#file")[0].files.length !== 0) {

                    if ($(this).hasClass('submitted')) {
                        event.preventDefault();
                    } else {
                        $(this).find(':submit').html('<i class="fa fa-spinner fa-spin"></i>');
                        $(this).addClass('submitted');

                        $('#message').show();
                    }
                }

            });


            $("#article_code").select2({
                theme: 'bootstrap4',
                placeholder: 'If OPEX, please enter article code',

                ajax: {
                    url: "{{route('getArticleCodes')}}",
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return {
                            _token: CSRF_TOKEN,
                            search: params.term || "",// search term
                            page: params.page || 1
                        };
                    },
                    complete:function (response) {

                        $('#article_code').on('change', function(e) {

                            if (e.handled !== true) {

                                e.handled = true;

                                if (this.value != null || this.value != "") {
                                    $.ajax({
                                            url: "{{route('getArticleCode')}}",
                                            data: {
                                                article_code: this.value,
                                            },
                                            success: function (response) {
                                                $('#article_description').val(response.description);
                                            }
                                        }
                                    );
                                }

                            }

                        });
                    }
                },
                cache: true,
            });

        });

    </script>
@endpush

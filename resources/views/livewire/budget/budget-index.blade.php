<div class="row">
    <div class="col-md-12">

        @if ($message = Session::get('message'))
            <div class="alert alert-success alert-block">
                <button type="button" class="close" data-dismiss="alert">×</button>
                <p>{{ $message }}</p>
            </div>
        @endif


        @if(Auth::user()->man_no == 76285)
                <div class="card">
                    <div class="card-body">

                        <a class="btn btn-outline-success float-right"
                           href="{{ route('budget.create') }}">
                            <span class="btn-label"> <i class="fa fa-plus"></i> </span>Add
                        </a>

                    </div>
                </div>
        @endif


        <div class="card">
            <div class="card-header">
                <div class="row">
                    <div class="col-md-3">
                        <label>Year</label>
                        <div class="input-group">
                            <input wire:model.debounce.500ms="searchTerm"
                                   type="search"
                                   class="form-control"
                            >
                            <div class="input-group-append">
                                <span wire:loading
                                      wire:target="searchTerm"
                                      class="input-group-text">
                                    <i class="fas fa-1x fa-sync-alt fa-spin"></i>
                                </span>
                            </div>
                        </div>

                    </div>

                </div>


            </div>

            <div class="card-body table-responsive">
                <table class="table table-head-fixed table-hover table-striped table-bordered">
                    <thead>
                    <tr class="text-nowrap text-uppercase">
                        <th>Name</th>
                        <th>Year</th>
                        <th>version</th>
                        <th class="text-center">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($dataset as $item)
                        <tr>
                            <td class="text-left">{{$item->name ?? "----" }}</td>
                            <td class="text-left">{{$item->year ?? "----" }}</td>
                            <td class="text-left">{{$item->version ?? "----" }}</td>



                            <td class="text-center">
                                <div class="input-group-prepend">
                                    <button type="button"
                                            class="btn btn-outline-success dropdown-toggle"
                                            data-toggle="dropdown">Action <span class="caret"></span>
                                    </button>
                                    <div class="dropdown-menu">

                                        <a class="dropdown-item"  wire:click="assign({{$item}})"
                                           href="#">Select
                                        </a>

{{--                                        <a class="dropdown-item"--}}
{{--                                           href="{{ route('budget.edit',$item) }}">Edit--}}
{{--                                        </a>--}}

                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="100%" class="text-center text-red"><strong>No data found</strong></td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <!-- /.card-body -->

            @if($dataset instanceof \Illuminate\Pagination\LengthAwarePaginator )
                <div class="card-footer">
                    {{ $dataset->links() }}
                </div>
            @endif
        </div>
        <!-- /.card -->
    </div>
</div>

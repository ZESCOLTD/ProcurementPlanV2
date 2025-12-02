<div>

    <div class="row">
        <div class="col-md-12">

            @if ($message = Session::get('message'))
                <div class="alert alert-success alert-block">
                    <button type="button" class="close" data-dismiss="alert">×</button>
                    <p>{{ $message }}</p>
                </div>
            @endif

            <div class="card">
                <div class="card-header">

                    <a class="btn btn-outline-success float-right"
                       href="{{ route('budget.index') }}"
                    >
                        <i class="fa fa-backward"></i> Back
                    </a>


                </div>

            </div>
            <!-- /.card -->
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="col-md-6">
                <div class="card">

                    <div class="card-body p-0">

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

                        <form wire:submit.prevent="submit" enctype="multipart/form-data">
                            @csrf

                            <div class="card-body">

                                <div class="row">

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="text-capitalize">name</label>
                                            <textarea
                                                wire:model="budget.name"
                                                class="form-control"
                                                style="color: black;resize: none;"
                                                rows="2"
                                            ></textarea>

                                            @error('budget.name')
                                            <span class="error text-red">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>


                                </div>
                                <div class="row">

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="text-capitalize">year</label>
                                            <textarea
                                                wire:model="budget.year"
                                                class="form-control"
                                                style="color: black;resize: none;"
                                                rows="2"
                                            ></textarea>

                                            @error('budget.year')
                                            <span class="error text-red">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="text-capitalize">version</label>
                                            <textarea
                                                wire:model="budget.version"
                                                class="form-control"
                                                style="color: black;resize: none;"
                                                rows="2"
                                            ></textarea>

                                            @error('budget.version')
                                            <span class="error text-red">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>


                                </div>




                            </div>

                            <div class="modal-footer">

                                <a class="btn btn-outline-secondary"
                                   href="{{ route('budget.index') }}"
                                >
                                    Back
                                </a>

                                @if($budget->exists)
                                    <button wire:loading.remove wire:click="deactivate" class="btn btn-outline-success">Deactivate</button>
                                @endif


                                <div wire:loading>
                                    Loading, please wait...
                                </div>
                                <button wire:loading.remove type="submit" class="btn btn-outline-success">
                                    Submit
                                </button>

                            </div>
                        </form>


                        <!-- /.tab-content -->
                    </div><!-- /.card-body -->
                </div>
                <!-- /.nav-tabs-custom -->
            </div>
        </div>
        <!-- /.col -->
    </div>

</div><!-- /.container-fluid -->
@push('custom-scripts')
    <script type="text/javascript">
        var CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');

    </script>
@endpush

<div class="row">
    <div class="col-md-12">

        @if ($message = Session::get('message'))
            <div class="alert alert-success alert-block">
                <button type="button" class="close" data-dismiss="alert">×</button>
                <p>{{ $message }}</p>
            </div>
        @endif


        <div class="card">
            <!-- /.card-header -->
            <div class="card-body">

                <div class="float-left">
                    <a class="btn btn-outline-success"
                       wire:click="download"
                    >
                    <span class="btn-label">
                        <i class="fa fa-file-export"></i>
                    </span> Excel Download

                        <span
                            wire:loading
                            wire:target="download"
                        >
                        <i class="fas fa-1x fa-sync-alt fa-spin"></i>
                    </span>
                    </a>
                </div>

                <div class="float-right">
                    @if($codeGroup & $codeSubGroup)
                        <a class="btn btn-outline-success"
                           href="{{ route('bu-cc.group.codeGroup.sub-group.codeSubGroup.class.index',[$codeGroup,$codeSubGroup]) }}">
                            <i class="fa fa-backward"></i> Back
                        </a>
                    @endif
                </div>

            </div>
            <!-- /.card-body -->

        </div>
        <!-- /.card -->


        <div class="card">

        </div>
        <!-- /.card -->
    </div>
</div>

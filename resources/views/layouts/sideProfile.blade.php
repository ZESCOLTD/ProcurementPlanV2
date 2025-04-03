<!-- Profile Image -->
<div class="card card-success card-outline">
    <div class="card-body box-profile">
        <div class="text-center">

            @if($user->getMedia(config('media-collection.AVATAR'))->last())

                <img class="profile-user-img img-fluid img-circle"
                     src="{{ $user->getMedia(config('media-collection.AVATAR'))->last()->getUrl('thumb-800') }}"
                     alt="User profile picture"/>

            @else

                <img class="profile-user-img img-fluid img-circle"
                     src="{{asset('assets-dashboard/dist/img/face/face-0.jpg')}}"
                     alt="User profile picture"/>

            @endif


        </div>

        <h3 class="profile-username text-center">{{strtoupper($user->firstname) }} {{strtoupper($user->middlename ?? null)}} {{strtoupper($user->lastname)}}</h3>

        <p class="text-muted text-center">{{strtoupper($user->position->name ?? null)}}</p>

        <ul class="list-group list-group-unbordered mb-3">
            <li class="list-group-item">
                <b>Employee Status</b> <a class="float-right">Active</a>
            </li>
            <li class="list-group-item">
                <b>Staff No</b> <a class="float-right">{{$user->man_no ?? null}}</a>
            </li>
            <li class="list-group-item">
                <b>Actual Joining Date</b> <a class="float-right">{{date(config('date-format.long-friendly'), strtotime($user->actual_joining_date)) }}</a>
            </li>
            <li class="list-group-item">
                <b>Last Working Date</b> <a class="float-right">{{date(config('date-format.long-friendly'), strtotime($user->last_working_date)) }}</a>
            </li>
        </ul>

        <div class="text-center">
            <img class="" src="data:image/png;base64,
                             {!!
                                  base64_encode(QrCode::format('png')
//                                  ->gradient(255, 0, 0,0,0,0,'vertical')
                                  ->size(200)
                                   ->errorCorrection('H')
                                  ->generate($user->vCard()))
                             !!} " alt="QR code">
        </div>

        <br/>

        <div class="text-center">


        </div>
    </div>
    <!-- /.card-body -->
</div>

<!-- About Me Box -->
<div class="card card-success">
    <div class="card-header">
        <h3 class="card-title">About Me</h3>
    </div>
    <!-- /.card-header -->
    <div class="card-body">
        <strong><i class="fas fa-book mr-1"></i> Education</strong>

        <p class="text-muted">
            B.S. in Computer Science from the University of Tennessee at Knoxville
        </p>

        <hr>

        <strong><i class="fas fa-map-marker-alt mr-1"></i> Location</strong>

        <p class="text-muted">Malibu, California</p>

        <hr>

        <strong><i class="fas fa-pencil-alt mr-1"></i> Skills</strong>

        <p class="text-muted">
            <span class="tag tag-danger">UI Design</span>
            <span class="tag tag-success">Coding</span>
            <span class="tag tag-info">Javascript</span>
            <span class="tag tag-warning">PHP</span>
            <span class="tag tag-primary">Node.js</span>
        </p>

        <hr>

        <strong><i class="far fa-file-alt mr-1"></i> Notes</strong>

        <p class="text-muted">Lorem ipsum dolor sit amet, consectetur adipiscing elit. Etiam fermentum enim neque.</p>
    </div>
    <!-- /.card-body -->
</div>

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
                           href="{{ route('directorate.group.codeGroup.sub-group.codeSubGroup.class.index',[$codeGroup,$codeSubGroup]) }}">
                            <i class="fa fa-backward"></i> Back
                        </a>
                    @endif
                </div>

            </div>
            <!-- /.card-body -->

        </div>
        <!-- /.card -->


        <div class="card">
            <div class="card-header">
                <div class="row">
                    <div class="col-md-3">
                        <label>Article</label>
                        <div class="input-group">
                            <input wire:model.live.debounce.500ms="searchTerm"
                                   type="search"
                                   class="form-control"
                                   placeholder="Search by Article"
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

                    <div class="col-md-3">

                        <label>Directorate</label>
                        <div class="input-group">
                            <select wire:model.live="searchTermDirectorate"
                                    class="form-control"
                            >
                                <option value="" selected></option>
                                @foreach($directorates as $item)
                                    <option value="{{$item->name}}">{{$item->name}}</option>
                                @endforeach
                            </select>
                            <div class="input-group-append">
                            <span wire:loading
                                  wire:target="searchTermDirectorate"
                                  class="input-group-text">
                                <i class="fas fa-1x fa-sync-alt fa-spin"></i>
                            </span>
                            </div>
                        </div>

                    </div>
                </div>


            </div>

            <div class="card-body table-responsive p-0" style="height: 80vh;">
                <table class="table table-head-fixed table-hover table-striped table-bordered">
                    <thead>
                    <tr class="text-nowrap text-uppercase">
                        <th>annual tag</th>
                        <th>directorate</th>

                        <th>group code</th>
                        <th>group description</th>

                        <th>subgroup code</th>
                        <th>subgroup description</th>

                        <th>class code</th>
                        <th>class description</th>

                        <th>article code</th>
                        <th>article description</th>

                        <th>quantity</th>
                        <th>currency</th>
                        <th>budget amount</th>

                        <th class="text-center">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($dataset as $item)
                        <tr class="text-left">
                            <td>
                                {{$item->annual_tag ?? "----" }}
                                ({{$item->version ?? "----" }})
                            </td>
                            <td>{{$item->directorate ?? "----" }}</td>

                            <td>{{$item->code_group ?? "----" }}</td>
                            <td>{{$item->code_group_description ?? "----" }}</td>

                            <td>{{$item->code_subgroup ?? "----" }}</td>
                            <td>{{$item->code_sub_group_description ?? "----" }}</td>

                            <td>{{$item->code_class ?? "----" }}</td>
                            <td>{{$item->code_class_description ?? "----" }}</td>

                            <td>{{$item->article_code ?? "----" }}</td>
                            <td>
                                <a href="{{route('directorate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.codeArticle.item.index',[$item->code_group,$item->code_subgroup,$item->code_class,$item->article_code])}}">
                                    {{--                                <a href="{{route('corporate.article.codeArticle.item.index',[$item->article_code])}}">--}}
                                    {{$item->article_description ?? "----" }}
                                </a>
                            </td>

                            <td>{{$item->quantity ?? "----" }}</td>
                            <td>{{$item->currency ?? "ZMW" }}</td>
                            <td>{{number_format($item->budget_amount,2) ?? "----" }}</td>


                            <td class="text-center">
                                <div class="input-group-prepend">
                                    <button type="button"
                                            class="btn btn-outline-success dropdown-toggle"
                                            data-toggle="dropdown">Action <span class="caret"></span>
                                    </button>
                                    <div class="dropdown-menu">

                                        <a class="dropdown-item"
                                           href="{{route('directorate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.codeArticle.item.index',[$item->code_group,$item->code_subgroup,$item->code_class,$item->article_code])}}">
                                            {{--                                           href="{{route('corporate.article.codeArticle.item.index',[$item->article_code])}}">--}}
                                            View Items
                                        </a>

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

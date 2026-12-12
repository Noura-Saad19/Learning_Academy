@extends('admin.layout')


@section('content')

    <div class="d-flex justify-content-between mb-3">
        <h6>{{ __('admin.cats.title') }}</h6>
        <a class="btn btn-sm btn-primary" href="{{route('admin.cats.create')}}">{{ __('admin.cats.add') }}</a>

    </div>
    <table class="table">
        <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">{{ __('admin.cats.name') }}</th>
            <th scope="col">{{ __('admin.cats.actions') }}</th>
        </tr>
        </thead>
        <tbody>
        @foreach($cats as $cat)
            <tr>
                <th scope="row">{{$loop->iteration}}</th>
                <td>{{$cat->name}}</td>
                <td>
                    <a class="btn btn-sm btn-info" href="{{route('admin.cats.edit',$cat->id)}}">{{ __('admin.cats.edit') }}</a>
                    <form method="POST" action="{{route('admin.cats.delete',$cat->id)}}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-danger">{{ __('admin.cats.delete') }}</button>
                    </form>

                </td>

            </tr>
        @endforeach


        </tbody>
    </table>

@endsection

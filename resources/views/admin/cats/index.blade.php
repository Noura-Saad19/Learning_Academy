@extends('admin.layout')


@section('content')

    <div class="d-flex justify-content-between mb-3">
        <h6 > Categories</h6>
        <a class="btn btn-sm btn-primary" href="{{route('admin.cats.create')}}">Add New</a>

    </div>
    @if($cats->isEmpty())
        <div class="panel">
            <div class="empty-state">
                <strong>No categories yet</strong>
                Courses are grouped by category, so a category comes first.
                <a href="{{route('admin.cats.create')}}">Add the first one</a>.
            </div>
        </div>
    @else
    <table class="table">
        <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">Name</th>
            <th scope="col">Actions</th>
        </tr>
        </thead>
        <tbody>
        @foreach($cats as $cat)
            <tr>
                <th scope="row">{{$loop->iteration}}</th>
                <td>{{$cat->name}}</td>
                <td>
                    <a class="btn btn-sm btn-info" href="{{route('admin.cats.edit',$cat->id)}}">Edit</a>
                    <form method="POST" action="{{route('admin.cats.delete',$cat->id)}}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                    </form>

                </td>

            </tr>
        @endforeach


        </tbody>
    </table>
    @endif

@endsection

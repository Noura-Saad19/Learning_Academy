@extends('admin.layout')


@section('content')

    <div class="d-flex justify-content-between mb-3">
        <h6 > Categories</h6>
        <a class="btn btn-sm btn-primary" href="{{route('admin.cats.create')}}">Add New</a>

    </div>
    <div class="table-responsive">
    <table class="table table-stack">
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
                <td data-label="Name">{{$cat->name}}</td>
                <td data-label="Actions" class="actions-cell">
                    <div class="action-group">
                    <a class="btn btn-sm btn-info" href="{{route('admin.cats.edit',$cat->id)}}">Edit</a>
                    <form method="POST" action="{{route('admin.cats.delete',$cat->id)}}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                    </form>
                    </div>
                </td>

            </tr>
        @endforeach


        </tbody>
    </table>
    </div>

@endsection

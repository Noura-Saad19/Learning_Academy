@extends('admin.layout')


@section('content')

    <div class="d-flex justify-content-between mb-3">
        <h6> Trainers</h6>
        <a class="btn btn-sm btn-primary" href="{{route('admin.trainers.create')}}">Add New</a>

    </div>
    @if($trainers->isEmpty())
        <div class="panel">
            <div class="empty-state">
                <strong>No trainers yet</strong>
                Every course names the trainer who teaches it, so a trainer comes first.
                <a href="{{route('admin.trainers.create')}}">Add the first one</a>.
            </div>
        </div>
    @else
    <table class="table">
        <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">Image</th>
            <th scope="col">Name</th>
            <th scope="col">Phone</th>
            <th scope="col">Speciality</th>
            <th scope="col">Actions</th>
        </tr>
        </thead>
        <tbody>
        @foreach($trainers as $trainer)
            <tr>
                <th scope="row">{{$loop->iteration}}</th>
                <td>
                    <img src="{{asset('uploads/trainers/'.$trainer->img)}}" height="50px">
                </td>
                <td>{{$trainer->name}}</td>
                <td>
                    @if($trainer->phone !== null)
                        {{$trainer->phone}}
                    @else
                        not exist
                    @endif
                </td>
                <td>{{$trainer->speciality}}</td>
                <td>
                    <a class="btn btn-sm btn-info" href="{{route('admin.trainers.edit',$trainer->id)}}">Edit</a>
                    <form method="POST" action="{{route('admin.trainers.delete',$trainer->id)}}" class="d-inline">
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

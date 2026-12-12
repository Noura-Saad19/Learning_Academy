@extends('admin.layout')


@section('content')

    <div class="d-flex justify-content-between mb-3">
        <h6> Courses</h6>
        <a class="btn btn-sm btn-primary" href="{{route('admin.courses.create')}}">Add New</a>

    </div>
    @if($courses->isEmpty())
        <div class="panel">
            <div class="empty-state">
                <strong>No courses yet</strong>
                Visitors only see the courses listed here.
                <a href="{{route('admin.courses.create')}}">Add the first one</a>.
            </div>
        </div>
    @else
    <table class="table">
        <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">Image</th>
            <th scope="col">Name</th>
            <th scope="col">Price</th>

            <th scope="col">Actions</th>
        </tr>
        </thead>
        <tbody>
        @foreach($courses as $course)
            <tr>
                <th scope="row">{{$loop->iteration}}</th>
                <td>
                    <img src="{{asset('uploads/Courses/'.$course->img)}}" height="50px">
                </td>
                <td>
                    {{-- the course page as a visitor sees it, in its own tab so the
                         list stays where it was --}}
                    <a href="{{route('front.show', [$course->category_id, $course->id])}}"
                       target="_blank" rel="noopener">{{$course->name}}</a>
                </td>

                <td>{{$course->price}}</td>
                <td>
                    {{-- the same page as the name above --}}
                    <a class="btn btn-sm btn-info" href="{{route('front.show', [$course->category_id, $course->id])}}"
                       target="_blank" rel="noopener">View</a>
                    <a class="btn btn-sm btn-info" href="{{route('admin.courses.edit',$course->id)}}">Edit</a>
                    <form method="POST" action="{{route('admin.courses.delete',$course->id)}}" class="d-inline">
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

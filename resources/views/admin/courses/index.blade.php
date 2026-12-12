@extends('admin.layout')


@section('content')

    <div class="d-flex justify-content-between mb-3">
        <h6> Courses</h6>
        <a class="btn btn-sm btn-primary" href="{{route('admin.courses.create')}}">Add New</a>

    </div>
    <table class="table">
        <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">Image</th>
            <th scope="col">Name</th>
            <th scope="col">Price</th>
            <th scope="col">Status</th>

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
                         list stays where it was. An archived course has no public
                         page, so its name is plain text here. --}}
                    @if($course->archived_at)
                        {{$course->name}}
                    @else
                        <a href="{{route('front.show', [$course->category_id, $course->id])}}"
                           target="_blank" rel="noopener">{{$course->name}}</a>
                    @endif
                </td>

                <td>{{$course->price}}</td>
                <td>
                    @if($course->archived_at)
                        {{-- archived is not deleted: the course is still here, off the site --}}
                        <span class="badge bg-secondary">Archived</span>
                    @else
                        <span class="badge bg-success">On the site</span>
                    @endif
                </td>
                <td>
                    @if($course->archived_at)
                        <form method="POST" action="{{route('admin.courses.unarchive',$course->id)}}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-success">Unarchive</button>
                        </form>
                    @else
                        {{-- the same page as the name above --}}
                        <a class="btn btn-sm btn-info" href="{{route('front.show', [$course->category_id, $course->id])}}"
                           target="_blank" rel="noopener">View</a>
                        <form method="POST" action="{{route('admin.courses.archive',$course->id)}}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-warning">Archive</button>
                        </form>
                    @endif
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
@endsection

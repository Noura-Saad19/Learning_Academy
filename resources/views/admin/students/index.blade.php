@extends('admin.layout')


@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h6> Students @if($pending_only) with pending requests @endif</h6>
            <p class="page-sub">
                {{ $students->count() }} {{ \Illuminate\Support\Str::plural('student', $students->count()) }}@if($pending_only) waiting for an answer on a course request @endif
            </p>
        </div>

        <div class="d-flex gap-2">
            @if($pending_only)
                <a class="btn btn-sm btn-info" href="{{route('admin.students.index')}}">Show all students</a>
            @endif
            <a class="btn btn-sm btn-primary" href="{{route('admin.students.create')}}">Add New</a>
        </div>
    </div>

    @if($students->isEmpty())
        <div class="panel">
            <div class="empty-state">
                <strong>Nothing to show</strong>
                @if($pending_only)
                    Every request has an answer. <a href="{{route('admin.students.index')}}">Show every student</a>.
                @else
                    Students appear here once they enroll. <a href="{{route('admin.students.create')}}">Add the first one</a>.
                @endif
            </div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Name</th>
                    <th scope="col">Email</th>
                    <th scope="col">Speciality</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                @foreach($students as $student)
                    <tr>
                        <th scope="row">{{$loop->iteration}}</th>
                        <td>{{$student->name}}</td>
                        <td>{{$student->email}}</td>
                        <td>{{$student->speciality}}</td>
                        <td>
                            @if($student->archived_at)
                                {{-- archived is not deleted: the student is still here, out of the working lists --}}
                                <span class="badge bg-secondary">Archived</span>
                            @else
                                <span class="badge bg-success">Active</span>
                            @endif
                        </td>
                        <td class="actions-cell text-end">
                            <div class="action-group">
                                <a class="btn btn-sm btn-info" href="{{route('admin.students.edit',$student->id)}}">Edit</a>
                                @if($student->archived_at)
                                    <form method="POST" action="{{route('admin.students.unarchive',$student->id)}}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success">Unarchive</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{route('admin.students.archive',$student->id)}}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-warning">Archive</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{route('admin.students.delete',$student->id)}}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                                <a class="btn btn-sm btn-outline-primary" href="{{route('admin.students.showCourses',$student->id)}}">Show Courses</a>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection

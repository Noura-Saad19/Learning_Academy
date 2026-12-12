@extends('admin.layout')
@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h6>Students / Show Courses</h6>
        <div>
            <a class="btn btn-info" href="{{route('admin.students.addCourse',$student_id)}}">Assign New Course</a>

            <a class="btn btn-primary" href="{{route('admin.students.index')}}">Back</a>

        </div>
          </div>
    <div class="table-responsive">
    @if($courses->isEmpty())
        <div class="panel">
            <div class="empty-state">
                <strong>No courses yet</strong>
                This student has not asked for a course.
                <a href="{{route('admin.students.addCourse',$student_id)}}">Assign one</a>.
            </div>
        </div>
    @else
    <table class="table table-stack">
        <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">Name</th>
            <th scope="col">Status</th>
            <th scope="col" class="text-end">Actions</th>
        </tr>
        </thead>
        <tbody>
        @foreach($courses as $course)
            <tr>
                <td>{{$loop->iteration}}</td>
                <td data-label="Course">{{$course->name}}</td>
                <td data-label="Status">
                    <span class="status status-{{ $course->pivot->status }}">{{ ['pending' => 'Pending', 'approve' => 'Approved', 'reject' => 'Rejected'][$course->pivot->status] ?? ucfirst($course->pivot->status) }}</span>
                </td>
                <td data-label="Actions" class="actions-cell text-end">
                    <div class="action-group">
                        @if($course->pivot->status !== 'approve')
                            <form method="POST" action="{{route('admin.students.approveCourses',[$student_id,$course->id])}}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-info">Approve</button>
                            </form>
                        @endif
                        @if($course->pivot->status !== 'reject')
                            <form method="POST" action="{{route('admin.students.rejectCourses',[$student_id,$course->id])}}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-danger">Reject</button>
                            </form>
                        @endif
                    </div>
                </td>


            </tr>
        @endforeach
        </tbody>
    </table>
    @endif
    </div>

@endsection

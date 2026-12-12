@extends('admin.layout')
@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h6>{{ __('admin.students.show_courses_title') }}</h6>
        <div>
            <a class="btn btn-info" href="{{route('admin.students.addCourse',$student_id)}}">{{ __('admin.students.assign_course') }}</a>

            <a class="btn btn-primary" href="{{route('admin.students.index')}}">{{ __('admin.students.back') }}</a>

        </div>
          </div>
    <table class="table">
        <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">{{ __('admin.students.name') }}</th>
            <th scope="col">{{ __('common.status.pending') }}</th>
            <th scope="col" class="text-end">{{ __('admin.students.actions') }}</th>
        </tr>
        </thead>
        <tbody>
        @foreach($courses as $course)
            <tr>
                <td>{{$loop->iteration}}</td>
                <td>{{$course->name}}</td>
                <td>
                    <span class="status status-{{ $course->pivot->status }}">{{ __('common.status')[$course->pivot->status] ?? ucfirst($course->pivot->status) }}</span>
                </td>
                <td class="actions-cell text-end">
                    <div class="action-group">
                        @if($course->pivot->status !== 'approve')
                            <form method="POST" action="{{route('admin.students.approveCourses',[$student_id,$course->id])}}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-info">{{ __('admin.requests.approve') }}</button>
                            </form>
                        @endif
                        @if($course->pivot->status !== 'reject')
                            <form method="POST" action="{{route('admin.students.rejectCourses',[$student_id,$course->id])}}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-danger">{{ __('admin.requests.reject') }}</button>
                            </form>
                        @endif
                    </div>
                </td>


            </tr>
        @endforeach
        </tbody>
    </table>

@endsection

@extends('admin.layout')
@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h6>{{ __('admin.students.show_courses_title') }}</h6>
        <div>
            <a class="btn btn-info" href="{{route('admin.students.addCourse',$student_id)}}">{{ __('admin.students.assign_course') }}</a>

            <a class="btn btn-primary" href="{{route('admin.students.index')}}">{{ __('admin.students.back') }}</a>

        </div>
          </div>

    {{-- One student's own courses, narrowed by the state of each request. --}}
    <form class="filter-bar mb-3" method="get" action="{{ route('admin.students.showCourses', $student_id) }}">
        @include('shared.filter-selects', ['filters' => $filters])
        <button class="btn btn-sm btn-primary" type="submit">{{ __('common.search') }}</button>
        @if(\App\Support\ListFilters::any($filters))
            <a class="btn btn-sm btn-outline-secondary"
               href="{{ route('admin.students.showCourses', $student_id) }}">{{ __('common.filter.clear') }}</a>
        @endif
    </form>

    <div class="table-responsive">
    @if($courses->isEmpty())
        <div class="panel">
            <div class="empty-state">
                @if(\App\Support\ListFilters::any($filters))
                    <strong>{{ __('common.filter.no_match') }}</strong>
                    <a href="{{ route('admin.students.showCourses', $student_id) }}">{{ __('common.filter.clear') }}</a>.
                @else
                    <strong>{{ __('admin.empty.no_courses') }}</strong>
                    This student has not asked for a course.
                    <a href="{{route('admin.students.addCourse',$student_id)}}">{{ __('admin.empty.assign_one') }}</a>.
                @endif
            </div>
        </div>
    @else
    <table class="table table-stack">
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
                <td data-label="{{ __('admin.students.course') }}">
                    {{$course->name}}
                    @if($course->archived_at)
                        {{-- the enrolment stays: an archived course is off the site, not deleted --}}
                        <span class="badge bg-secondary">{{ __('admin.courses.archived_badge') }}</span>
                    @endif
                </td>
                <td data-label="{{ __('common.status_label') }}">
                    <span class="status status-{{ $course->pivot->status }}">{{ ['pending' => 'Pending', 'approve' => 'Approved', 'reject' => 'Rejected'][$course->pivot->status] ?? ucfirst($course->pivot->status) }}</span>
                </td>
                <td data-label="Actions" class="actions-cell text-end">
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
                        {{-- the row goes and the removal is recorded below --}}
                        <form method="POST" action="{{route('admin.students.removeCourse',[$student_id,$course->id])}}"
                              onsubmit="return confirm('Remove this student from the course? The enrolment is deleted and the removal is recorded.');">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('common.remove') }}</button>
                        </form>
                    </div>
                </td>


            </tr>
        @endforeach
        </tbody>
    </table>
    @endif
    </div>

    @if($removals->isNotEmpty())
        <h6 class="mt-4">{{ __('admin.empty.removed_heading') }}</h6>
        <p class="page-sub">
            These enrolments were deleted. Each line says which course, what the request said at the time, who removed
            it and when.
        </p>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                <tr>
                    <th scope="col">{{ __('admin.empty.th_course') }}</th>
                    <th scope="col">{{ __('admin.empty.th_status_removed') }}</th>
                    <th scope="col">Removed by</th>
                    <th scope="col">Removed on</th>
                </tr>
                </thead>
                <tbody>
                @foreach($removals as $removal)
                    <tr>
                        <td>{{ $removal->course_name }}</td>
                        <td>
                            <span class="status status-{{ $removal->status_at_removal }}">{{ ['pending' => 'Pending', 'approve' => 'Approved', 'reject' => 'Rejected'][$removal->status_at_removal] ?? ucfirst($removal->status_at_removal) }}</span>
                        </td>
                        <td>{{ $removal->admin_username ?? 'Not recorded' }}</td>
                        <td>{{ $removal->removed_at ? $removal->removed_at->format('d M Y, H:i') : 'Not recorded' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

@endsection

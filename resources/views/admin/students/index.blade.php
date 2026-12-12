@extends('admin.layout')


@section('content')
    <div id="students-listing" data-ajax-list>

    <div data-list-part="heading" class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h6> Students @if($pending_only) with pending requests @endif</h6>
            <p class="page-sub">
                {{ $scopeCount }} {{ \Illuminate\Support\Str::plural('student', $scopeCount) }}@if($pending_only) waiting for an answer on a course request @endif
            </p>
        </div>

        <div class="d-flex gap-2">
            <a class="btn btn-sm btn-info" data-list-link data-list-filter="pending"
               href="{{ route('admin.students.index', array_filter(['pending' => $pending_only ? null : 1, 'q' => $search], fn ($value) => $value !== null && $value !== '')) }}">
                {{ $pending_only ? 'Show all students' : 'Pending only' }}
            </a>
            <a class="btn btn-sm btn-primary" href="{{route('admin.students.create')}}">Add New</a>
        </div>
    </div>

    @include('admin.inc.list-search', ['route' => 'admin.students.index', 'label' => 'Search students by name, email or speciality', 'scope' => $pending_only ? ['pending' => 1] : []])
    <p data-list-notice class="small mb-0" role="status" aria-live="polite"></p>

    <div data-list-part="results" tabindex="-1">
        @if($search !== '')
            <p class="small">{{ $students->count() }} matching {{ \Illuminate\Support\Str::plural('student', $students->count()) }}</p>
        @endif
    @if($students->isEmpty())
        <div class="panel">
            <div class="empty-state">
                <strong>Nothing to show</strong>
                @if($search !== '')
                    No students match this search.
                @elseif($pending_only)
                    Every request has an answer. <a data-list-link href="{{route('admin.students.index')}}">Show every student</a>.
                @else
                    Students appear here once they enroll. <a href="{{route('admin.students.create')}}">Add the first one</a>.
                @endif
            </div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table align-middle table-stack">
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
                        <td data-label="Name">{{$student->name}}</td>
                        <td data-label="Email">{{$student->email}}</td>
                        <td data-label="Speciality">{{$student->speciality}}</td>
                        <td data-label="Status">
                            @if($student->archived_at)
                                {{-- archived is not deleted: the student is still here, out of the working lists --}}
                                <span class="badge bg-secondary">Archived</span>
                            @else
                                <span class="badge bg-success">Active</span>
                            @endif
                        </td>
                        <td data-label="Actions" class="actions-cell text-end">
                            <div class="action-group">
                                <a class="btn btn-sm btn-info" href="{{route('admin.students.edit',$student->id)}}">Edit</a>
                                @if($student->archived_at)
                                    <form method="POST" action="{{route('admin.students.unarchive',$student->id)}}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success">Unarchive</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{route('admin.students.archive',$student->id)}}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-warning">Archive</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{route('admin.students.delete',$student->id)}}"
                                      data-confirm="Delete the student &quot;{{ $student->name }}&quot;? This cannot be undone.">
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
    </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/list-search.js') }}" defer></script>
@endpush

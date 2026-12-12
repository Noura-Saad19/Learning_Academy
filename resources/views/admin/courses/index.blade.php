@extends('admin.layout')


@section('content')
    <div id="courses-listing" data-ajax-list>

    <div class="d-flex justify-content-between mb-3">
        <h6> Courses</h6>
        <a class="btn btn-sm btn-primary" href="{{route('admin.courses.create')}}">Add New</a>

    </div>
    @include('admin.inc.list-search', ['route' => 'admin.courses.index', 'label' => 'Search courses by name'])
    <p data-list-notice class="small mb-0" role="status" aria-live="polite"></p>

    <div data-list-part="results" tabindex="-1">
    @if($courses->isEmpty())
        <div class="panel">
            <div class="empty-state">
                <strong>No courses yet</strong>
                Visitors only see the courses listed here.
                <a href="{{route('admin.courses.create')}}">Add the first one</a>.
            </div>
        </div>
    @else
    <div class="table-responsive">
    <table class="table table-stack">
        <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">Image</th>
            <th scope="col">Name</th>
            <th scope="col">Language</th>
            <th scope="col">Price</th>
            <th scope="col">Status</th>
            <th scope="col">Actions</th>
        </tr>
        </thead>
        <tbody>
        @forelse($courses as $course)
            <tr>
                <th scope="row">{{$loop->iteration}}</th>
                <td data-label="Image">
                    <img src="{{asset('uploads/Courses/'.$course->img)}}" height="50px" alt="{{$course->name}}">
                </td>
                <td data-label="Name">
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

                <td data-label="Language">{{$course->languageLabel()}}</td>
                <td data-label="Price">{{$course->formatted_price}}</td>
                <td data-label="Status">
                    @if($course->archived_at)
                        {{-- archived is not deleted: the course is still here, off the site --}}
                        <span class="badge bg-secondary">Archived</span>
                    @else
                        <span class="badge bg-success">On the site</span>
                    @endif
                </td>
                <td data-label="Actions" class="actions-cell">
                    <div class="action-group">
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
                    <form method="POST" action="{{route('admin.courses.delete',$course->id)}}" class="d-inline"
                          data-confirm="Delete the course &quot;{{ $course->name }}&quot;? This cannot be undone.">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                    </form>
                    </div>
                </td>

            </tr>
        @empty
            <tr><td colspan="7">No courses found.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    </div>
    </div>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('js/list-search.js') }}" defer></script>
@endpush

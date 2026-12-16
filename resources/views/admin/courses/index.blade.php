@extends('admin.layout')


@section('content')
    <div id="courses-listing" data-ajax-list>

    <div class="d-flex justify-content-between mb-3">
        <h1 class="admin-list-title">{{ __('admin.courses.title') }}</h1>
        <div class="d-flex gap-2">
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.courses.pending') }}">{{ __('admin.courses.pending_title') }}</a>
            <a class="btn btn-sm btn-primary" href="{{route('admin.courses.create')}}">{{ __('admin.courses.add') }}</a>
        </div>

    </div>
    @include('admin.inc.list-search', ['sort' => $sort, 'dir' => $dir, 'route' => 'admin.courses.index', 'label' => __('admin.courses.search_label'), 'filters' => $filters])
    <p data-list-notice class="small mb-0" role="status" aria-live="polite"></p>

    <div data-list-part="results" tabindex="-1">
    @include('shared.inc.sort-chips', ['columns' => $sortColumns, 'sort' => $sort, 'dir' => $dir])

    <div class="table-responsive">
    @if($courses->isEmpty())
        <div class="panel">
            <div class="empty-state">
                @if($search !== '' || \App\Support\ListFilters::any($filters))
                    <strong>{{ __('common.filter.no_match') }}</strong>
                    <a data-list-link href="{{ route('admin.courses.index') }}">{{ __('common.filter.clear') }}</a>.
                @else
                    <strong>{{ __('admin.empty.no_courses') }}</strong>
                    {{ __('admin.empty.no_courses_hint') }}
                    <a href="{{route('admin.courses.create')}}">{{ __('admin.empty.add_first') }}</a>.
                @endif
            </div>
        </div>
    @else
    <table class="table table-stack">
        <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">{{ __('admin.courses.image') }}</th>
            @include('shared.inc.sort-th', ['key' => 'name', 'label' => $sortColumns['name'], 'sort' => $sort, 'dir' => $dir])
            @include('shared.inc.sort-th', ['key' => 'language', 'label' => $sortColumns['language'], 'sort' => $sort, 'dir' => $dir])
            @include('shared.inc.sort-th', ['key' => 'price', 'label' => $sortColumns['price'], 'sort' => $sort, 'dir' => $dir])
            @include('shared.inc.sort-th', ['key' => 'seats', 'label' => $sortColumns['seats'], 'sort' => $sort, 'dir' => $dir])
            @include('shared.inc.sort-th', ['key' => 'status', 'label' => $sortColumns['status'], 'sort' => $sort, 'dir' => $dir])

            <th scope="col">{{ __('admin.courses.actions') }}</th>
        </tr>
        </thead>
        <tbody>
        @forelse($courses as $course)
            <tr>
                <th scope="row">{{ $courses->firstItem() + $loop->index }}</th>
                <td data-label="{{ __('admin.courses.image') }}">
                    <img src="{{ $course->imageUrl() }}" height="50px" alt="{{$course->name}}">
                </td>
                <td data-label="{{ __('admin.courses.name') }}">
                    {{-- the course page as a visitor sees it, in its own tab so the
                         list stays where it was. An archived course has no public
                         page, and neither has a course waiting for approval, so
                         in those two states the name is plain text here. --}}
                    @if($course->archived_at || $course->approved_at === null)
                        {{$course->name}}
                    @else
                        <a href="{{route('front.show', [$course->category_id, $course->id])}}"
                           target="_blank" rel="noopener">{{$course->name}}</a>
                    @endif
                    {{-- the Arabic name only when it says something the name
                         above does not: a course named in Arabic alone would
                         otherwise print the same words twice --}}
                    @if (trim((string) $course->name_ar) !== '' && trim((string) $course->name_ar) !== trim((string) $course->name))
                        <span class="cell-muted" dir="rtl">· {{ $course->name_ar }}</span>
                    @endif
                </td>

                <td data-label="{{ __('common.language') }}">{{$course->languageLabel()}}</td>
                <td data-label="{{ __('admin.courses.price') }}">{{$course->formatted_price}}</td>
                <td data-label="{{ __('admin.courses.places_left') }}">
                    @if($course->capacity !== null)
                        @php($counts = $places[$course->id] ?? ['approved' => 0, 'held' => 0, 'offered' => 0])
                        @php($placesLeft = max(0, $course->capacity - $counts['approved'] - $counts['held'] - $counts['offered']))
                        {{ $placesLeft === 0 ? __('common.course_full') : trans_choice('common.places_left', $placesLeft, ['count' => $placesLeft]) }}
                    @else
                        {{-- no capacity set: the course takes everyone, so there is no number to show --}}
                        <span class="text-muted">&mdash;</span>
                    @endif
                </td>
                <td data-label="{{ __('common.status_label') }}">
                    @if($course->archived_at)
                        {{-- archived is not deleted: the course is still here, off the site --}}
                        <span class="badge bg-secondary">{{ __('common.archived') }}</span>
                    @elseif($course->approved_at === null)
                        {{-- A trainer's course that no admin has read yet. It is not on
                             the site, and it has no public page to open. --}}
                        <span class="badge bg-warning text-dark">{{ __('common.waiting_for_approval') }}</span>
                    @else
                        <span class="badge bg-success">{{ __('common.active') }}</span>
                    @endif
                </td>
                <td data-label="{{ __('common.actions') }}" class="actions-cell">
                    <div class="action-group">
                    @if($course->archived_at)
                        <form method="POST" action="{{route('admin.courses.unarchive',$course->id)}}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-success">{{ __('common.unarchive') }}</button>
                        </form>
                    @else
                    @if($course->approved_at !== null)
                    {{-- the same page as the name above, once there is one: a course
                         waiting for approval has no public page yet --}}
                    <a class="btn btn-sm btn-info" href="{{route('front.show', [$course->category_id, $course->id])}}"
                       target="_blank" rel="noopener">{{ __('admin.courses.view') }}</a>
                    @endif
                    <form method="POST" action="{{route('admin.courses.archive',$course->id)}}" class="d-inline"
                          data-confirm="{{ $course->approved_count > 0
                              ? __('admin.courses.archive_confirm', ['name' => $course->name, 'count' => $course->approved_count])
                              : __('admin.courses.archive_confirm_empty', ['name' => $course->name]) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-warning">{{ __('common.archive') }}</button>
                    </form>
                    @endif
                    {{-- The lessons of this course. Without this the page existed and
                         nothing led to it: the content was reachable by typing the
                         address and by nothing else. --}}
                    <a class="btn btn-sm btn-secondary" href="{{route('admin.lessons.index',$course->id)}}">{{ __('admin.courses.lessons') }}</a>
                    <a class="btn btn-sm btn-info" href="{{route('admin.courses.edit',$course->id)}}">{{ __('common.edit') }}</a>
                    <form method="POST" action="{{route('admin.courses.delete',$course->id)}}" class="d-inline"
                          data-confirm="{{ __('admin.courses.delete_confirm', ['name' => $course->name]) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-danger">{{ __('admin.courses.delete') }}</button>
                    </form>
                    </div>
                </td>

            </tr>
        @empty
            <tr><td colspan="5">{{ __('admin.empty.no_courses_found') }}</td></tr>
        @endforelse
        </tbody>
    </table>
    @endif
    </div>

    @include('admin.inc.pager', ['rows' => $courses])

    </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ \App\Support\Asset::url('js/list-search.js') }}" defer></script>
@endpush

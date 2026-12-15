@extends('admin.layout')


@section('content')
    <div id="students-listing" data-ajax-list>

    <div data-list-part="heading" class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="admin-list-title">{{ __('admin.students.title') }} @if($pending_only) {{ __('admin.students.with_pending') }} @endif</h1>
            <p class="page-sub">
                @if($pending_only)
                    {{ __('admin.students.count_pending', ['count' => $scopeCount]) }}
                @else
                    {{ __('admin.students.count', ['count' => $scopeCount]) }}
                @endif
            </p>
        </div>

        <div class="d-flex gap-2">
            <a class="btn btn-sm btn-info" data-list-link data-list-filter="pending"
               href="{{ $pending_url }}">
                {{ $pending_only ? __('admin.students.show_all') : __('admin.students.with_pending') }}
            </a>
            <a class="btn btn-sm btn-primary" href="{{route('admin.students.create')}}">{{ __('admin.students.add') }}</a>
        </div>
    </div>

    @include('admin.inc.list-search', ['sort' => $sort, 'dir' => $dir, 'route' => 'admin.students.index', 'label' => __('admin.students.search_label'), 'filters' => $filters, 'scope' => $pending_only ? ['pending' => 1] : [], 'export' => route('admin.exports.students', array_filter(array_merge(request()->query(), ['pending' => $pending_only ? 1 : null])))])
    <p data-list-notice class="small mb-0" role="status" aria-live="polite"></p>

    <div data-list-part="results" tabindex="-1">
        @if($search !== '')
            <p class="small">{{ trans_choice('admin.students.matching', $students->total(), ['count' => $students->total()]) }}</p>
        @endif
    @if($students->isEmpty())
        <div class="panel">
            <div class="empty-state">
                <strong>{{ __('admin.students.empty_title') }}</strong>
                @if($search !== '')
                    {{ __('admin.students.empty_search', ['search' => $search]) }}
                @elseif(\App\Support\ListFilters::any($filters))
                    {{ __('common.filter.no_match') }}
                    <a data-list-link href="{{ route('admin.students.index', $pending_only ? ['pending' => 1] : []) }}">{{ __('common.filter.clear') }}</a>.
                @elseif($pending_only)
                    {{ __('admin.students.empty_pending', ['link' => '']) }}<a data-list-link href="{{route('admin.students.index')}}">{{ __('admin.students.show_every') }}</a>.
                @else
                    {{ __('admin.students.empty_all', ['link' => '']) }}<a href="{{route('admin.students.create')}}">{{ __('admin.students.add_first') }}</a>.
                @endif
            </div>
        </div>
    @else
        @include('shared.inc.sort-chips', ['columns' => $sortColumns, 'sort' => $sort, 'dir' => $dir])

        <div class="table-responsive">
            <table class="table align-middle table-stack">
                <thead>
                <tr>
                    <th scope="col">#</th>
                    {{-- the same column the trainers list carries, so a face reads
                         the same way wherever a person is listed --}}
                    <th scope="col">{{ __('admin.students.image') }}</th>
                    @include('shared.inc.sort-th', ['key' => 'name', 'label' => $sortColumns['name'], 'sort' => $sort, 'dir' => $dir])
                    @include('shared.inc.sort-th', ['key' => 'email', 'label' => $sortColumns['email'], 'sort' => $sort, 'dir' => $dir])
                    @include('shared.inc.sort-th', ['key' => 'speciality', 'label' => $sortColumns['speciality'], 'sort' => $sort, 'dir' => $dir])
                    @include('shared.inc.sort-th', ['key' => 'status', 'label' => $sortColumns['status'], 'sort' => $sort, 'dir' => $dir])
                    <th scope="col" class="text-end">{{ __('common.actions') }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach($students as $student)
                    <tr>
                        <th scope="row">{{ $students->firstItem() + $loop->index }}</th>
                        <td data-label="{{ __('admin.students.image') }}">
                            @include('shared.photo', [
                                'photo' => $student->img,
                                'name' => $student->name,
                                'directory' => 'students',
                                'class' => 'avatar avatar--photo',
                                'decorative' => true,
                            ])
                        </td>
                        <td data-label="{{ __('admin.students.name') }}">{{$student->name}}</td>
                        <td data-label="{{ __('admin.students.email') }}">{{$student->email}}</td>
                        <td data-label="{{ __('admin.students.speciality') }}">{{$student->speciality}}</td>
                        <td data-label="{{ __('common.status_label') }}">
                            @if($student->archived_at)
                                {{-- archived is not deleted: the student is still here, out of the working lists --}}
                                <span class="badge bg-secondary">{{ __('common.archived') }}</span>
                            @else
                                <span class="badge bg-success">{{ __('common.active') }}</span>
                            @endif
                        </td>
                        <td data-label="{{ __('common.actions') }}" class="actions-cell text-end">
                            <div class="action-group">
                                <a class="btn btn-sm btn-info" href="{{route('admin.students.edit',$student->id)}}">{{ __('common.edit') }}</a>
                                @if($student->archived_at)
                                    <form method="POST" action="{{route('admin.students.unarchive',$student->id)}}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success">{{ __('common.unarchive') }}</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{route('admin.students.archive',$student->id)}}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-warning">{{ __('common.archive') }}</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{route('admin.students.delete',$student->id)}}"
                                      data-confirm="{{ __('admin.students.delete_confirm', ['name' => $student->name]) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-danger">{{ __('admin.students.delete') }}</button>
                                </form>
                                <a class="btn btn-sm btn-outline-primary" href="{{route('admin.students.showCourses',$student->id)}}">{{ __('admin.students.show_courses') }}</a>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

        @include('admin.inc.pager', ['rows' => $students])

    </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ \App\Support\Asset::url('js/list-search.js') }}" defer></script>
@endpush

@extends('admin.layout')


@section('content')
    <div id="students-listing" data-ajax-list>

    <div data-list-part="heading" class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h6>{{ __('admin.students.title') }} @if($pending_only) {{ __('admin.students.with_pending') }} @endif</h6>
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
               href="{{ route('admin.students.index', array_filter(['pending' => $pending_only ? null : 1, 'q' => $search], fn ($value) => $value !== null && $value !== '')) }}">
                {{ $pending_only ? __('admin.students.show_all') : __('admin.students.pending_only') }}
            </a>
            <a class="btn btn-sm btn-primary" href="{{route('admin.students.create')}}">{{ __('admin.students.add') }}</a>
        </div>
    </div>

    @include('admin.inc.list-search', ['route' => 'admin.students.index', 'label' => __('admin.students.search_label'), 'scope' => $pending_only ? ['pending' => 1] : []])
    <p data-list-notice class="small mb-0" role="status" aria-live="polite"></p>

    <div data-list-part="results" tabindex="-1">
        @if($search !== '')
            <p class="small">{{ __('admin.students.matching', ['count' => $students->count()]) }}</p>
        @endif
    @if($students->isEmpty())
        <div class="panel">
            <div class="empty-state">
                <strong>{{ __('admin.students.empty_title') }}</strong>
                @if($search !== '')
                    {{ __('admin.students.empty_search') }}
                @elseif($pending_only)
                    {{ __('admin.students.empty_pending', ['link' => '']) }}<a data-list-link href="{{route('admin.students.index')}}">{{ __('admin.students.show_every') }}</a>.
                @else
                    {{ __('admin.students.empty_all', ['link' => '']) }}<a href="{{route('admin.students.create')}}">{{ __('admin.students.add_first') }}</a>.
                @endif
            </div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">{{ __('admin.students.name') }}</th>
                    <th scope="col">{{ __('admin.students.email') }}</th>
                    <th scope="col">{{ __('admin.students.speciality') }}</th>
                    <th scope="col" class="text-end">{{ __('admin.students.actions') }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach($students as $student)
                    <tr>
                        <th scope="row">{{$loop->iteration}}</th>
                        <td>{{$student->name}}</td>
                        <td>{{$student->email}}</td>
                        <td>{{$student->speciality}}</td>
                        <td class="actions-cell text-end">
                            <div class="action-group">
                                <a class="btn btn-sm btn-info" href="{{route('admin.students.edit',$student->id)}}">{{ __('admin.students.edit') }}</a>
                                <form method="POST" action="{{route('admin.students.delete',$student->id)}}">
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
    </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/list-search.js') }}" defer></script>
@endpush

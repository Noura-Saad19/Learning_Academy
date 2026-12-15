@extends('admin.layout')


@section('content')
    <div id="trainers-listing" data-ajax-list>

    <div class="d-flex justify-content-between mb-3">
        <h1 class="admin-list-title">{{ __('admin.trainers.title') }}</h1>
        <a class="btn btn-sm btn-primary" href="{{route('admin.trainers.create')}}">{{ __('admin.trainers.add') }}</a>

    </div>
    @include('admin.inc.list-search', ['sort' => $sort, 'dir' => $dir, 'route' => 'admin.trainers.index', 'label' => __('admin.trainers.search_label'), 'filters' => $filters])
    <p data-list-notice class="small mb-0" role="status" aria-live="polite"></p>

    <div data-list-part="results" tabindex="-1">
    @include('shared.inc.sort-chips', ['columns' => $sortColumns, 'sort' => $sort, 'dir' => $dir])

    <div class="table-responsive">
    @if($trainers->isEmpty())
        <div class="panel">
            <div class="empty-state">
                @if($search !== '' || \App\Support\ListFilters::any($filters))
                    <strong>{{ __('common.filter.no_match') }}</strong>
                    <a data-list-link href="{{ route('admin.trainers.index') }}">{{ __('common.filter.clear') }}</a>.
                @else
                    <strong>{{ __('admin.empty.no_trainers') }}</strong>
                    {{ __('admin.empty.no_trainers_hint') }}
                    <a href="{{route('admin.trainers.create')}}">{{ __('admin.empty.add_first') }}</a>.
                @endif
            </div>
        </div>
    @else
    <table class="table table-stack">
        <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">{{ __('admin.trainers.image') }}</th>
            @include('shared.inc.sort-th', ['key' => 'name', 'label' => $sortColumns['name'], 'sort' => $sort, 'dir' => $dir])
            @include('shared.inc.sort-th', ['key' => 'phone', 'label' => $sortColumns['phone'], 'sort' => $sort, 'dir' => $dir])
            @include('shared.inc.sort-th', ['key' => 'speciality', 'label' => $sortColumns['speciality'], 'sort' => $sort, 'dir' => $dir])
            <th scope="col">{{ __('admin.trainers.actions') }}</th>
        </tr>
        </thead>
        <tbody>
        @forelse($trainers as $trainer)
            <tr>
                <th scope="row">{{ $trainers->firstItem() + $loop->index }}</th>
                <td data-label="{{ __('admin.trainers.image') }}">
                    @include('shared.photo', [
                        'photo' => $trainer->img,
                        'name' => $trainer->name,
                        'class' => 'avatar avatar--photo',
                        'decorative' => true,
                    ])
                </td>
                <td data-label="{{ __('admin.trainers.name') }}">{{$trainer->name}}</td>
                <td data-label="{{ __('admin.trainers.phone') }}">{{ \App\Support\EmptyValue::of($trainer->phone) }}</td>
                <td data-label="{{ __('admin.trainers.speciality') }}">{{$trainer->speciality}}</td>
                <td data-label="{{ __('admin.trainers.actions') }}" class="actions-cell">
                    <div class="action-group">
                    <a class="btn btn-sm btn-info" href="{{route('admin.trainers.edit',$trainer->id)}}">{{ __('admin.trainers.edit') }}</a>
                    <form method="POST" action="{{route('admin.trainers.delete',$trainer->id)}}" class="d-inline"
                          data-confirm="{{ __('admin.trainers.delete_confirm', ['name' => $trainer->name]) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-danger">{{ __('admin.trainers.delete') }}</button>
                    </form>
                    </div>
                </td>

            </tr>
        @empty
            <tr><td colspan="6">{{ __('admin.empty.no_trainers_found') }}</td></tr>
        @endforelse
        </tbody>
    </table>
    @endif
    </div>

    @include('admin.inc.pager', ['rows' => $trainers])

    </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ \App\Support\Asset::url('js/list-search.js') }}" defer></script>
@endpush

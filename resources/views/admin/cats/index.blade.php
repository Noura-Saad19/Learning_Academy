@extends('admin.layout')


@section('content')
    <div id="cats-listing" data-ajax-list>

    <div class="d-flex justify-content-between mb-3">
        <h6>{{ __('admin.cats.title') }}</h6>
        <a class="btn btn-sm btn-primary" href="{{route('admin.cats.create')}}">{{ __('admin.cats.add') }}</a>

    </div>
    @include('admin.inc.list-search', ['route' => 'admin.cats.index', 'label' => __('admin.cats.search_label'), 'filters' => $filters])
    <p data-list-notice class="small mb-0" role="status" aria-live="polite"></p>

    <div data-list-part="results" tabindex="-1">
    <div class="table-responsive">
    @if($cats->isEmpty())
        <div class="panel">
            <div class="empty-state">
                @if($search !== '' || \App\Support\ListFilters::any($filters))
                    <strong>{{ __('common.filter.no_match') }}</strong>
                    <a data-list-link href="{{ route('admin.cats.index') }}">{{ __('common.filter.clear') }}</a>.
                @else
                    <strong>{{ __('admin.empty.no_categories') }}</strong>
                    Courses are grouped by category, so a category comes first.
                    <a href="{{route('admin.cats.create')}}">{{ __('admin.empty.add_first') }}</a>.
                @endif
            </div>
        </div>
    @else
    <table class="table table-stack">
        <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">{{ __('admin.cats.name') }}</th>
            <th scope="col">{{ __('admin.cats.actions') }}</th>
        </tr>
        </thead>
        <tbody>
        @forelse($cats as $cat)
            <tr>
                <th scope="row">{{ $cats->firstItem() + $loop->index }}</th>
                <td data-label="{{ __('admin.cats.name') }}">{{$cat->name}}</td>
                <td data-label="{{ __('admin.cats.actions') }}" class="actions-cell">
                    <div class="action-group">
                    <a class="btn btn-sm btn-info" href="{{route('admin.cats.edit',$cat->id)}}">{{ __('admin.cats.edit') }}</a>
                    <form method="POST" action="{{route('admin.cats.delete',$cat->id)}}" class="d-inline"
                          data-confirm="{{ __('admin.cats.delete_confirm', ['name' => $cat->name]) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-danger">{{ __('admin.cats.delete') }}</button>
                    </form>
                    </div>
                </td>

            </tr>
        @empty
            <tr><td colspan="3">{{ __('admin.empty.no_categories_found') }}</td></tr>
        @endforelse


        </tbody>
    </table>
    @endif
    </div>

    @include('admin.inc.pager', ['rows' => $cats])

    </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/list-search.js') }}" defer></script>
@endpush

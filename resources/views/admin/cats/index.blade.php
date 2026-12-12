@extends('admin.layout')


@section('content')
    <div id="cats-listing" data-ajax-list>

    <div class="d-flex justify-content-between mb-3">
        <h6>{{ __('admin.cats.title') }}</h6>
        <a class="btn btn-sm btn-primary" href="{{route('admin.cats.create')}}">{{ __('admin.cats.add') }}</a>

    </div>
    @include('admin.inc.list-search', ['route' => 'admin.cats.index', 'label' => __('admin.cats.search_label')])
    <p data-list-notice class="small mb-0" role="status" aria-live="polite"></p>

    <div data-list-part="results" tabindex="-1">
    <table class="table">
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
                <th scope="row">{{$loop->iteration}}</th>
                <td>{{$cat->name}}</td>
                <td>
                    <a class="btn btn-sm btn-info" href="{{route('admin.cats.edit',$cat->id)}}">{{ __('admin.cats.edit') }}</a>
                    <form method="POST" action="{{route('admin.cats.delete',$cat->id)}}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-danger">{{ __('admin.cats.delete') }}</button>
                    </form>

                </td>

            </tr>
        @empty
            <tr><td colspan="3">No categories found.</td></tr>
        @endforelse


        </tbody>
    </table>

    </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/list-search.js') }}" defer></script>
@endpush

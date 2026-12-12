@extends('admin.layout')


@section('content')
    <div id="trainers-listing" data-ajax-list>

    <div class="d-flex justify-content-between mb-3">
        <h6>{{ __('admin.trainers.title') }}</h6>
        <a class="btn btn-sm btn-primary" href="{{route('admin.trainers.create')}}">{{ __('admin.trainers.add') }}</a>

    </div>
    @include('admin.inc.list-search', ['route' => 'admin.trainers.index', 'label' => __('admin.trainers.search_label')])
    <p data-list-notice class="small mb-0" role="status" aria-live="polite"></p>

    <div data-list-part="results" tabindex="-1">
    <table class="table">
        <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">{{ __('admin.trainers.image') }}</th>
            <th scope="col">{{ __('admin.trainers.name') }}</th>
            <th scope="col">{{ __('admin.trainers.phone') }}</th>
            <th scope="col">{{ __('admin.trainers.speciality') }}</th>
            <th scope="col">{{ __('admin.trainers.actions') }}</th>
        </tr>
        </thead>
        <tbody>
        @forelse($trainers as $trainer)
            <tr>
                <th scope="row">{{$loop->iteration}}</th>
                <td>
                    <img src="{{asset('uploads/trainers/'.$trainer->img)}}" height="50px">
                </td>
                <td>{{$trainer->name}}</td>
                <td>
                    @if($trainer->phone !== null)
                        {{$trainer->phone}}
                    @else
                        {{ __('admin.trainers.missing_phone') }}
                    @endif
                </td>
                <td>{{$trainer->speciality}}</td>
                <td>
                    <a class="btn btn-sm btn-info" href="{{route('admin.trainers.edit',$trainer->id)}}">{{ __('admin.trainers.edit') }}</a>
                    <form method="POST" action="{{route('admin.trainers.delete',$trainer->id)}}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-danger">{{ __('admin.trainers.delete') }}</button>
                    </form>
                </td>

            </tr>
        @empty
            <tr><td colspan="6">No trainers found.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/list-search.js') }}" defer></script>
@endpush

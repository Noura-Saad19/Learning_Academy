@extends('admin.layout')


@section('content')
    <div id="trainers-listing" data-ajax-list>

    <div class="d-flex justify-content-between mb-3">
        <h6> Trainers</h6>
        <a class="btn btn-sm btn-primary" href="{{route('admin.trainers.create')}}">Add New</a>

    </div>
    @include('admin.inc.list-search', ['route' => 'admin.trainers.index', 'label' => 'Search trainers by name, phone or speciality'])
    <p data-list-notice class="small mb-0" role="status" aria-live="polite"></p>

    <div data-list-part="results" tabindex="-1">
    <div class="table-responsive">
    @if($trainers->isEmpty())
        <div class="panel">
            <div class="empty-state">
                <strong>No trainers yet</strong>
                Every course names the trainer who teaches it, so a trainer comes first.
                <a href="{{route('admin.trainers.create')}}">Add the first one</a>.
            </div>
        </div>
    @else
    <table class="table table-stack">
        <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">Image</th>
            <th scope="col">Name</th>
            <th scope="col">Phone</th>
            <th scope="col">Speciality</th>
            <th scope="col">Actions</th>
        </tr>
        </thead>
        <tbody>
        @forelse($trainers as $trainer)
            <tr>
                <th scope="row">{{$loop->iteration}}</th>
                <td data-label="Image">
                    <img src="{{asset('uploads/trainers/'.$trainer->img)}}" height="50px" alt="{{$trainer->name}}">
                </td>
                <td data-label="Name">{{$trainer->name}}</td>
                <td data-label="Phone">
                    @if($trainer->phone !== null)
                        {{$trainer->phone}}
                    @else
                        not exist
                    @endif
                </td>
                <td data-label="Speciality">{{$trainer->speciality}}</td>
                <td data-label="Actions" class="actions-cell">
                    <div class="action-group">
                    <a class="btn btn-sm btn-info" href="{{route('admin.trainers.edit',$trainer->id)}}">Edit</a>
                    <form method="POST" action="{{route('admin.trainers.delete',$trainer->id)}}" class="d-inline"
                          data-confirm="Delete the trainer &quot;{{ $trainer->name }}&quot;? This cannot be undone.">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                    </form>
                    </div>
                </td>

            </tr>
        @empty
            <tr><td colspan="6">No trainers found.</td></tr>
        @endforelse
        </tbody>
    </table>
    @endif
    </div>
    </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/list-search.js') }}" defer></script>
@endpush

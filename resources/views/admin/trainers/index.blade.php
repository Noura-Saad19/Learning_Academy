@extends('admin.layout')


@section('content')

    <div class="d-flex justify-content-between mb-3">
        <h6>{{ __('admin.trainers.title') }}</h6>
        <a class="btn btn-sm btn-primary" href="{{route('admin.trainers.create')}}">{{ __('admin.trainers.add') }}</a>

    </div>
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
        @foreach($trainers as $trainer)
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
        @endforeach
        </tbody>
    </table>
@endsection

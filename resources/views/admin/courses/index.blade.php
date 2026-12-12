@extends('admin.layout')


@section('content')

    <div class="d-flex justify-content-between mb-3">
        <h6>{{ __('admin.courses.title') }}</h6>
        <a class="btn btn-sm btn-primary" href="{{route('admin.courses.create')}}">{{ __('admin.courses.add') }}</a>

    </div>
    <table class="table">
        <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">{{ __('admin.courses.image') }}</th>
            <th scope="col">{{ __('admin.courses.name') }}</th>
            <th scope="col">{{ __('admin.courses.price') }}</th>

            <th scope="col">{{ __('admin.courses.actions') }}</th>
        </tr>
        </thead>
        <tbody>
        @foreach($courses as $course)
            <tr>
                <th scope="row">{{$loop->iteration}}</th>
                <td>
                    <img src="{{asset('uploads/Courses/'.$course->img)}}" height="50px">
                </td>
                <td>
                    {{-- the course page as a visitor sees it, in its own tab so the
                         list stays where it was --}}
                    <a href="{{route('front.show', [$course->category_id, $course->id])}}"
                       target="_blank" rel="noopener">{{$course->name}}</a>
                </td>

                <td>{{$course->price}}</td>
                <td>
                    {{-- the same page as the name above --}}
                    <a class="btn btn-sm btn-info" href="{{route('front.show', [$course->category_id, $course->id])}}"
                       target="_blank" rel="noopener">{{ __('admin.courses.view') }}</a>
                    <a class="btn btn-sm btn-info" href="{{route('admin.courses.edit',$course->id)}}">{{ __('admin.courses.edit') }}</a>
                    <form method="POST" action="{{route('admin.courses.delete',$course->id)}}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-danger">{{ __('admin.courses.delete') }}</button>
                    </form>
                </td>

            </tr>
        @endforeach
        </tbody>
    </table>
@endsection

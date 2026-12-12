@extends('admin.layout')


@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h6>{{ __('admin.students.title') }} @if($pending_only) {{ __('admin.students.with_pending') }} @endif</h6>
            <p class="page-sub">
                @if($pending_only)
                    {{ __('admin.students.count_pending', ['count' => $students->count()]) }}
                @else
                    {{ __('admin.students.count', ['count' => $students->count()]) }}
                @endif
            </p>
        </div>

        <div class="d-flex gap-2">
            @if($pending_only)
                <a class="btn btn-sm btn-info" href="{{route('admin.students.index')}}">{{ __('admin.students.show_all') }}</a>
            @endif
            <a class="btn btn-sm btn-primary" href="{{route('admin.students.create')}}">{{ __('admin.students.add') }}</a>
        </div>
    </div>

    @if($students->isEmpty())
        <div class="panel">
            <div class="empty-state">
                <strong>{{ __('admin.students.empty_title') }}</strong>
                @if($pending_only)
                    {{ __('admin.students.empty_pending', ['link' => '']) }}<a href="{{route('admin.students.index')}}">{{ __('admin.students.show_every') }}</a>.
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
@endsection

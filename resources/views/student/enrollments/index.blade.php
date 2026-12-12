@extends('front.layout')
@section('content')

    @php
        $statusLabels = ['pending' => 'Pending', 'approve' => 'Approved', 'reject' => 'Rejected'];
        $statusClasses = ['pending' => 'badge-warning', 'approve' => 'badge-success', 'reject' => 'badge-danger'];
    @endphp

    <section class="breadcrumb breadcrumb_bg">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="breadcrumb_iner text-center">
                        <div class="breadcrumb_iner_item">
                            <h2>My Enrollments</h2>
                            <p>Homepage<span>/</span>Student<span>/</span>My Enrollments</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section_padding">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3>{{$student->name}}</h3>
                    <p class="mb-0">{{$student->email}}</p>
                </div>
                <a class="btn btn-sm btn-outline-secondary" href="{{route('student.logout')}}">Log out</a>
            </div>

            @if($courses->isEmpty())
                <p>You have not asked to enroll in any course yet. <a href="{{route('front.homepage')}}">Have a look at our courses</a>.</p>
            @else
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Course</th>
                            <th scope="col">Category</th>
                            <th scope="col">Trainer</th>
                            <th scope="col">Status</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($courses as $course)
                            <tr>
                                <td>{{$loop->iteration}}</td>
                                <td>
                                    <a href="{{route('front.show', [$course->category_id, $course->id])}}">{{$course->name}}</a>
                                </td>
                                <td>{{$course->Category->name}}</td>
                                <td>{{$course->Trainer->name}}</td>
                                <td>
                                    <span class="badge {{$statusClasses[$course->pivot->status] ?? 'badge-secondary'}}">
                                        {{$statusLabels[$course->pivot->status] ?? $course->pivot->status}}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

@endsection

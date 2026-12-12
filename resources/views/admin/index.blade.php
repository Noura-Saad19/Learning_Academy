@extends('admin.layout')


@section('content')

    <h5 class="mb-4">Dashboard</h5>

    <div class="row g-3">
        <div class="col-sm-6 col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <h6 class="card-subtitle mb-2 text-muted">Students</h6>
                    <p class="display-6 mb-2">{{$students_count}}</p>
                    <a class="card-link" href="{{route('admin.students.index')}}">All students</a>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <h6 class="card-subtitle mb-2 text-muted">Courses</h6>
                    <p class="display-6 mb-2">{{$courses_count}}</p>
                    <a class="card-link" href="{{route('admin.courses.index')}}">All courses</a>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <h6 class="card-subtitle mb-2 text-muted">Trainers</h6>
                    <p class="display-6 mb-2">{{$trainers_count}}</p>
                    <a class="card-link" href="{{route('admin.trainers.index')}}">All trainers</a>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <h6 class="card-subtitle mb-2 text-muted">Categories</h6>
                    <p class="display-6 mb-2">{{$categories_count}}</p>
                    <a class="card-link" href="{{route('admin.cats.index')}}">All categories</a>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-4">
            <div class="card h-100 border-warning">
                <div class="card-body">
                    <h6 class="card-subtitle mb-2 text-muted">Pending enrollment requests</h6>
                    <p class="display-6 mb-2">{{$pending_requests_count}}</p>
                    <a class="card-link" href="{{route('admin.students.index', ['pending' => 1])}}">Review requests</a>
                </div>
            </div>
        </div>
    </div>

@endsection

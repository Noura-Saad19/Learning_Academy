@extends('front.layout')

@section('title', 'My enrollments')

@section('meta_description', 'The courses you have asked Learning Academy for, with the status of each request.')

@section('content')

    @php
        $statusLabels = ['pending' => 'Pending', 'approve' => 'Approved', 'reject' => 'Rejected'];
        $statusClasses = ['pending' => 'badge-warning', 'approve' => 'badge-success', 'reject' => 'badge-danger'];
        $reviewLabels = [
            \App\Models\Review::PENDING => __('reviews.status_pending_short'),
            \App\Models\Review::PUBLISHED => __('reviews.status_published_short'),
            \App\Models\Review::REJECTED => __('reviews.status_rejected_short'),
        ];
        $reviewClasses = [
            \App\Models\Review::PENDING => 'badge-warning',
            \App\Models\Review::PUBLISHED => 'badge-success',
            \App\Models\Review::REJECTED => 'badge-danger',
        ];
    @endphp

    @include('front.inc.breadcrumb', [
        'heading' => 'My Enrollments',
        'crumbs' => [
            ['label' => 'Homepage', 'url' => route('front.homepage')],
            ['label' => 'Student'],
            ['label' => 'My Enrollments'],
        ],
    ])

    <section class="section_padding">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3>{{$student->name}}</h3>
                    <p class="mb-0">{{$student->email}}</p>
                </div>
                <form method="post" action="{{route('student.logout')}}" class="mb-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Log out</button>
                </form>
            </div>

            @if(session('status'))
                <div class="alert alert-success">{{session('status')}}</div>
            @endif

            @include('front.inc.errors')

            @if($courses->isEmpty())
                <div class="text-center py-5 px-4" style="border: 1px dashed #e5e5e5; background: #f9f9ff;">
                    <h4>No requests yet</h4>
                    <p class="mb-4">When you ask to enroll in a course it shows up here, with the date you asked and
                        whether it is still pending, approved or rejected.</p>
                    <a class="btn_1" href="{{route('front.homepage')}}">Browse the courses</a>
                </div>
            @else
                <p id="enrollment-notice" class="mb-3" role="status" aria-live="polite"></p>

                <div class="table-responsive">
                    <table class="table table-stack">
                        <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Course</th>
                            <th scope="col">Category</th>
                            <th scope="col">Trainer</th>
                            <th scope="col">Requested</th>
                            <th scope="col">Status</th>
                            <th scope="col">{{ __('reviews.column_heading') }}</th>
                            <th scope="col"></th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($courses as $course)
                            <tr>
                                <td>{{$loop->iteration}}</td>
                                <td data-label="Course">
                                    @if($course->archived_at)
                                        {{-- the course is off the public site, so there is no page to link to.
                                             The enrolment itself is history and stays. --}}
                                        {{$course->name}}
                                        <span class="badge badge-secondary">No longer offered</span>
                                    @else
                                        <a href="{{route('front.show', [$course->category_id, $course->id])}}">{{$course->name}}</a>
                                    @endif
                                </td>
                                <td data-label="Category">{{$course->Category->name}}</td>
                                <td data-label="Trainer">{{$course->Trainer->name}}</td>
                                <td data-label="Requested">{{$course->requested_at ? $course->requested_at->format('d M Y') : 'Not recorded'}}</td>
                                <td data-label="Status">
                                    <span class="badge {{$statusClasses[$course->pivot->status] ?? 'badge-secondary'}}">
                                        {{$statusLabels[$course->pivot->status] ?? $course->pivot->status}}
                                    </span>
                                </td>
                                <td data-label="{{ __('reviews.column_heading') }}">
                                    @php($ownReview = $reviews[$course->id] ?? null)
                                    @if($course->pivot->status !== 'approve')
                                        <span class="text-muted">&mdash;</span>
                                    @elseif($ownReview)
                                        <span class="badge {{ $reviewClasses[$ownReview->status] ?? 'badge-secondary' }}">
                                            {{ $reviewLabels[$ownReview->status] ?? $ownReview->status }}
                                        </span>
                                        <a class="d-block small mt-1" href="{{ route('student.reviews.edit', $course->id) }}">
                                            {{ __('reviews.edit_review') }}
                                        </a>
                                    @else
                                        <a class="btn btn-sm btn-outline-primary" href="{{ route('student.reviews.edit', $course->id) }}">
                                            {{ __('reviews.write_review') }}
                                        </a>
                                    @endif
                                </td>
                                <td data-label="" class="actions-cell">
                                    @if($course->pivot->status === 'pending')
                                        {{-- posted without leaving the page
                                             (public/front/js/form-ajax.js); the confirm stays
                                             for a browser without JavaScript --}}
                                        <form method="post"
                                              action="{{route('student.enrollments.cancel', $course->id)}}"
                                              onsubmit="return confirm('Cancel this request?');"
                                              data-ajax-form data-ajax-notice="enrollment-notice"
                                              data-ajax-remove="tr"
                                              data-msg-failed="The request wasn&#39;t cancelled. Try again.">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Cancel request</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <p id="enrollments-empty" hidden>No requests left. When you ask to enroll in a course it
                    shows up here.</p>
            @endif
        </div>
    </section>

@endsection

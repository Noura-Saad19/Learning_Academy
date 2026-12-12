@extends('trainer.layout')
@section('title', 'Course roster')
@section('content')
    <a class="back-link" href="{{ route('trainer.dashboard') }}#courses">← Back to courses</a>
    <section class="hero">
        <div><p class="eyebrow">COURSE ROSTER</p><h1><bdi>{{ $course->name }}</bdi></h1><p><bdi>{{ $course->small_desc }}</bdi></p></div>
        <span class="pill pill-light">{{ $students->total() }} enrolled</span>
    </section>
    <div class="section-heading"><div><p class="eyebrow">APPROVED ENROLLMENTS</p><h2>Students</h2></div></div>
    <div class="card roster" aria-label="Enrolled students">
        @forelse($students as $student)
            <article class="request-row"><h3><bdi>{{ $student->name }}</bdi></h3></article>
        @empty
            <div class="empty"><h3>{{ $students->total() ? 'No students on this page' : 'No enrolled students yet' }}</h3><p>Students appear here once their enrollment is approved.</p></div>
        @endforelse
    </div>
    @include('trainer.partials.pagination', ['paginator' => $students, 'label' => 'Students'])
@endsection

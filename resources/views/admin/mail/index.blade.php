@extends('admin.layout')

@section('title', __('admin.mail.title'))

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('admin.mail.title') }}</h1>
            <p class="page-sub">{{ __('admin.mail.subtitle') }}</p>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="panel mb-3">
        <div class="panel-head">
            <h2>{{ __('admin.mail.compose') }}</h2>
        </div>

        <form method="POST" action="{{ route('admin.mail.send') }}" class="p-3">
            @csrf

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="audience">{{ __('admin.mail.audience') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <select class="form-select @error('audience') is-invalid @enderror" id="audience" name="audience" required>
                        @foreach (['student', 'course', 'trainer'] as $option)
                            <option value="{{ $option }}" @if (old('audience', $audience) === $option) selected @endif>{{ __('admin.mail.audiences.'.$option) }}</option>
                        @endforeach
                    </select>
                    @error('audience')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="student_id">{{ __('admin.mail.one_student') }}</label>
                    <select data-searchable class="form-select @error('student_id') is-invalid @enderror" id="student_id" name="student_id">
                        <option value="">{{ __('admin.mail.choose') }}</option>
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}" @if ((string) old('student_id') === (string) $student->id) selected @endif>{{ $student->name }} — {{ $student->email }}</option>
                        @endforeach
                    </select>
                    @error('student_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="course_id">{{ __('admin.mail.a_course') }}</label>
                    <select data-searchable class="form-select @error('course_id') is-invalid @enderror" id="course_id" name="course_id">
                        <option value="">{{ __('admin.mail.choose') }}</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @if ((string) old('course_id') === (string) $course->id) selected @endif>{{ $course->displayName() }}</option>
                        @endforeach
                    </select>
                    <p class="form-hint">{{ __('admin.mail.course_hint') }}</p>
                    @error('course_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="trainer_id">{{ __('admin.mail.a_trainer') }}</label>
                    <select data-searchable class="form-select @error('trainer_id') is-invalid @enderror" id="trainer_id" name="trainer_id">
                        <option value="">{{ __('admin.mail.choose') }}</option>
                        @foreach ($trainers as $trainer)
                            <option value="{{ $trainer->id }}" @if ((string) old('trainer_id') === (string) $trainer->id) selected @endif>{{ $trainer->name }} — {{ $trainer->email }}</option>
                        @endforeach
                    </select>
                    @error('trainer_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-8">
                    <label class="form-label" for="subject">{{ __('admin.mail.subject') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="form-control @error('subject') is-invalid @enderror" id="subject" name="subject"
                           value="{{ old('subject') }}" maxlength="150" required>
                    @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-12">
                    <label class="form-label" for="message">{{ __('admin.mail.message') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <textarea class="form-control @error('message') is-invalid @enderror" id="message" name="message"
                              rows="6" maxlength="2000" required>{{ old('message') }}</textarea>
                    <p class="form-hint">{{ __('admin.mail.message_hint') }}</p>
                    @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-12">
                    <button class="btn btn-primary" type="submit">{{ __('admin.mail.send') }}</button>
                </div>
            </div>
        </form>
    </section>
@endsection

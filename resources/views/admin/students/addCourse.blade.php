@extends('admin.layout')
@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h6>{{ __('admin.students.add_course_title') }}</h6>
        <a class="btn btn-primary" href="{{route('admin.students.index')}}">{{ __('admin.students.back') }}</a>
    </div>

    <form method="post" action="{{route('admin.students.storeCourse',$student_id)}}">
        @csrf
        <p class="form-note">{{ __('common.all_fields_required') }}</p>

        <div class="mb-3">
            <label class="form-label" for="course_id">{{ __('admin.students.course') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <select name="course_id" id="course_id" class="form-select @error('course_id') is-invalid @enderror"
                    aria-required="true" required aria-describedby="course_id-error">
                @foreach($courses as $course)
                    <option value="{{$course->id}}" @if((string) old('course_id') === (string) $course->id) selected @endif>{{$course->name}}</option>
                @endforeach
            </select>
            <div class="invalid-feedback" id="course_id-error">@error('course_id'){{$message}}@enderror</div>
        </div>

        <button type="submit" class="btn btn-primary">{{ __('admin.students.submit') }}</button>
    </form>
@endsection

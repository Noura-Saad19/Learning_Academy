@extends('admin.layout')
@section('content')
@php view()->share('inlineErrors', ['course_id']); @endphp
    <div class="d-flex justify-content-between mb-3">
        <h6>Student / Add Course</h6>
    </div>

    <form class="form-split" method="post" action="{{route('admin.students.storeCourse',$student_id)}}">
        @csrf

        <div class="form-main">
            <p class="form-note">All fields are required.</p>

            <div class="mb-3">
                <label class="form-label" for="course_id">Course <span class="text-danger" aria-hidden="true">*</span></label>
                <select name="course_id" id="course_id" class="form-select @error('course_id') is-invalid @enderror"
                        aria-required="true" required aria-describedby="course_id-error">
                    @foreach($courses as $course)
                        <option value="{{$course->id}}" @if((string) old('course_id') === (string) $course->id) selected @endif>{{$course->name}}</option>
                    @endforeach
                </select>
                <div class="invalid-feedback" id="course_id-error">@error('course_id'){{ implode(' ', $errors->get('course_id')) }}@enderror</div>
            </div>
        </div>

        <aside class="form-side">
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Submit</button>
                <a class="btn btn-outline-primary" href="{{route('admin.students.showCourses',$student_id)}}">Cancel</a>
            </div>
        </aside>
    </form>
@endsection

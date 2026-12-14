@extends('admin.layout')
@section('title', __('admin.lessons.meta', ['course' => $course->name]))
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h6 class="mb-1">{{ __('admin.lessons.meta', ['course' => $course->name]) }}</h6>
            <p class="text-muted mb-0 small">{{ __('admin.lessons.intro') }}</p>
        </div>
        <a class="btn btn-primary btn-sm" href="{{ route('admin.lessons.create', $course) }}">{{ __('admin.lessons.add') }}</a>
    </div>

    <a class="btn btn-link btn-sm px-0 mb-2" href="{{ route('admin.courses.index') }}">{{ __('admin.lessons.back') }}</a>

    @include('admin.inc.flash')
    @include('admin.inc.errors')

    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
            <tr>
                <th scope="col">{{ __('admin.lessons.column_position') }}</th>
                <th scope="col">{{ __('admin.lessons.column_title') }}</th>
                <th scope="col">{{ __('admin.lessons.column_kind') }}</th>
                <th scope="col">{{ __('admin.lessons.column_visibility') }}</th>
                <th scope="col"><span class="sr-only">{{ __('admin.lessons.column_actions') }}</span></th>
            </tr>
            </thead>
            <tbody>
            @forelse($lessons as $lesson)
                <tr>
                    <td>{{ $lesson->position }}</td>
                    <td>
                        <bdi>{{ $lesson->title }}</bdi>
                        @if($lesson->description)
                            <div class="text-muted small"><bdi>{{ \Illuminate\Support\Str::limit($lesson->description, 90) }}</bdi></div>
                        @endif
                    </td>
                    <td>{{ $lesson->kindLabel() }}</td>
                    <td><span class="badge bg-{{ $lesson->isDraft() ? 'secondary' : 'success' }}">{{ $lesson->visibilityLabel() }}</span></td>
                    <td class="text-nowrap">
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.lessons.edit', [$course, $lesson]) }}">{{ __('admin.lessons.edit') }}</a>
                        @unless($loop->first)
                            <form class="d-inline" method="post" action="{{ route('admin.lessons.move', [$course, $lesson]) }}">
                                @csrf
                                <input type="hidden" name="direction" value="up">
                                <button class="btn btn-sm btn-outline-secondary" type="submit" aria-label="{{ __('admin.lessons.move_up') }}: {{ $lesson->title }}">↑</button>
                            </form>
                        @endunless
                        @unless($loop->last)
                            <form class="d-inline" method="post" action="{{ route('admin.lessons.move', [$course, $lesson]) }}">
                                @csrf
                                <input type="hidden" name="direction" value="down">
                                <button class="btn btn-sm btn-outline-secondary" type="submit" aria-label="{{ __('admin.lessons.move_down') }}: {{ $lesson->title }}">↓</button>
                            </form>
                        @endunless
                        <form class="d-inline" method="post" action="{{ route('admin.lessons.'.($lesson->isDraft() ? 'publish' : 'unpublish'), [$course, $lesson]) }}">
                            @csrf
                            <button class="btn btn-sm btn-outline-secondary" type="submit">{{ $lesson->isDraft() ? __('admin.lessons.publish') : __('admin.lessons.unpublish') }}</button>
                        </form>
                        <form class="d-inline" method="post" action="{{ route('admin.lessons.delete', [$course, $lesson]) }}"
                              onsubmit="return confirm('{{ __('admin.lessons.delete_confirm') }}');">
                            @csrf
                            <button class="btn btn-sm btn-outline-danger" type="submit">{{ __('admin.lessons.delete') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">{{ __('admin.lessons.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection

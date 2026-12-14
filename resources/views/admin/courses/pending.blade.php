@extends('admin.layout')
@section('title', __('admin.courses.pending_title'))

@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h6>{{ __('admin.courses.pending_title') }}</h6>
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.courses.index') }}">{{ __('admin.courses.back_to_list') }}</a>
    </div>

    @include('admin.inc.flash')

    <div class="panel">
        @if ($courses->isEmpty())
            <div class="empty-state">
                <strong>{{ __('admin.courses.pending_empty') }}</strong>
                {{ __('admin.courses.pending_empty_hint') }}
            </div>
        @else
            <p class="form-hint">{{ __('admin.courses.pending_intro') }}</p>
            <div class="table-responsive">
                <table class="table align-middle table-stack">
                    <thead>
                    <tr>
                        <th scope="col">{{ __('admin.courses.name') }}</th>
                        <th scope="col">{{ __('admin.courses.trainer') }}</th>
                        <th scope="col">{{ __('admin.courses.category') }}</th>
                        <th scope="col">{{ __('admin.courses.state') }}</th>
                        <th scope="col" class="text-end">{{ __('admin.courses.approve') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($courses as $course)
                        <tr>
                            <td data-label="{{ __('admin.courses.name') }}">
                                <bdi>{{ $course->name }}</bdi>
                                @if (trim((string) $course->name_ar) !== '')
                                    <span class="cell-muted" dir="rtl">· {{ $course->name_ar }}</span>
                                @endif
                            </td>
                            <td data-label="{{ __('admin.courses.trainer') }}"><bdi>{{ optional($course->trainer)->name }}</bdi></td>
                            <td data-label="{{ __('admin.courses.category') }}"><bdi>{{ optional($course->Category)->displayName() }}</bdi></td>
                            <td data-label="{{ __('admin.courses.state') }}">
                                @if ($course->isArchived())
                                    <span class="academy-status academy-status--reject">{{ __('admin.courses.state_pending_archived') }}</span>
                                @else
                                    <span class="academy-status academy-status--pending">{{ __('admin.courses.state_pending') }}</span>
                                @endif
                            </td>
                            <td class="text-end actions-cell" data-label="{{ __('admin.courses.approve') }}">
                                @if ($course->isArchived())
                                    {{-- Approving would put back something already taken
                                         off, so the way forward is the unarchive action. --}}
                                    <form method="POST" action="{{ route('admin.courses.unarchive', $course->id) }}">
                                        @csrf
                                        <button type="submit" class="academy-table-action">{{ __('admin.courses.unarchive') }}</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.courses.approvePending', $course->id) }}" class="d-flex justify-content-end gap-2">
                                        @csrf
                                        <label class="visually-hidden" for="price-{{ $course->id }}">{{ __('admin.courses.price') }}</label>
                                        <input class="form-control form-control-sm" id="price-{{ $course->id }}" name="price"
                                               type="number" min="0" max="{{ \App\Models\Course::PRICE_MAX }}" step="1"
                                               value="{{ old('price') }}" required style="max-width: 9rem">
                                        <button type="submit" class="academy-table-action">{{ __('admin.courses.approve') }}</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @include('admin.inc.pager', ['rows' => $courses])
        @endif
    </div>
@endsection

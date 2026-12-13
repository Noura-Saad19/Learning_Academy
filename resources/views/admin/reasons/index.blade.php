@extends('admin.layout')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('admin.reasons.title') }}</h1>
            <p class="page-sub">{{ __('admin.reasons.subtitle') }}</p>
        </div>
    </div>

    <section class="panel mb-3">
        <div class="panel-head">
            <h2>{{ __('admin.reasons.add_title') }}</h2>
        </div>
        <form method="POST" action="{{ route('admin.reasons.store') }}" class="p-3">
            @csrf
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label" for="text_en">{{ __('admin.reasons.text_en') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="form-control @error('text_en') is-invalid @enderror" id="text_en" name="text_en"
                           value="{{ old('text_en') }}" maxlength="255" required>
                    @error('text_en')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="text_ar">{{ __('admin.reasons.text_ar') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="form-control @error('text_ar') is-invalid @enderror" id="text_ar" name="text_ar" dir="rtl"
                           value="{{ old('text_ar') }}" maxlength="255" required>
                    @error('text_ar')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary w-100" type="submit">{{ __('admin.reasons.add') }}</button>
                </div>
            </div>
        </form>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2>{{ __('admin.reasons.list_title') }}</h2>
            <span class="panel-count">{{ $reasons->count() }}</span>
        </div>

        @if ($reasons->isEmpty())
            <div class="empty-state">
                <strong>{{ __('admin.reasons.empty_title') }}</strong>
                {{ __('admin.reasons.empty_body') }}
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-stack align-middle">
                    <thead>
                    <tr>
                        <th scope="col">{{ __('admin.reasons.order') }}</th>
                        <th scope="col">{{ __('admin.reasons.text_ar') }}</th>
                        <th scope="col">{{ __('admin.reasons.text_en') }}</th>
                        <th scope="col" class="text-end">{{ __('admin.reasons.actions') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($reasons as $reason)
                        <tr>
                            <td data-label="{{ __('admin.reasons.order') }}">{{ $loop->iteration }}</td>
                            <td data-label="{{ __('admin.reasons.text_ar') }}"><bdi dir="rtl">{{ $reason->text_ar }}</bdi></td>
                            <td data-label="{{ __('admin.reasons.text_en') }}"><bdi dir="ltr">{{ $reason->text_en }}</bdi></td>
                            <td class="text-end actions-cell" data-label="{{ __('admin.reasons.actions') }}">
                                <div class="action-group">
                                    <form method="POST" action="{{ route('admin.reasons.move', $reason->id) }}">
                                        @csrf
                                        <input type="hidden" name="direction" value="up">
                                        <button class="academy-table-action" type="submit" @if($loop->first) disabled @endif>{{ __('admin.reasons.move_up') }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.reasons.move', $reason->id) }}">
                                        @csrf
                                        <input type="hidden" name="direction" value="down">
                                        <button class="academy-table-action" type="submit" @if($loop->last) disabled @endif>{{ __('admin.reasons.move_down') }}</button>
                                    </form>
                                    <a class="academy-table-action" href="{{ route('admin.reasons.edit', $reason->id) }}">{{ __('common.edit') }}</a>
                                    <form method="POST" action="{{ route('admin.reasons.delete', $reason->id) }}"
                                          data-confirm="{{ __('admin.reasons.delete_confirm') }}">
                                        @csrf
                                        <button class="academy-table-action academy-table-action--danger" type="submit">{{ __('common.delete') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($deleted->isNotEmpty())
            <p class="small text-muted px-3 pb-3 mb-0">
                {{ __('admin.reasons.deleted_note', ['list' => $deleted->map->textFor()->implode('، ')]) }}
            </p>
        @endif
    </section>
@endsection

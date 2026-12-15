@extends('admin.layout')

@php
    // Which form is open over the list: the one a link asked for, or the one a
    // refused post came back from, with what was typed still in it.
    $form = old('form');
    $openCreate = $form === 'create' || ($openModal ?? null) === 'create';
    $openEdit = $form === 'edit' || ($openModal ?? null) === 'edit';
    $editId = old('id', isset($editing) ? $editing->id : '');
    $editName = old('name', isset($editing) ? $editing->name : '');
    $editNameAr = old('name_ar', isset($editing) ? $editing->name_ar : '');

    view()->share('inlineErrors', ['name']);
@endphp

@section('content')
    <div id="cats-listing" data-ajax-list>

    <div class="d-flex justify-content-between mb-3">
        <h1 class="admin-list-title">{{ __('admin.cats.title') }}</h1>
        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#category-create">
            {{ __('admin.cats.add') }}
        </button>
    </div>
    @include('admin.inc.list-search', ['route' => 'admin.cats.index', 'label' => __('admin.cats.search_label'), 'filters' => $filters])
    <p data-list-notice class="small mb-0" role="status" aria-live="polite"></p>

    <div data-list-part="results" tabindex="-1">
    <div class="table-responsive">
    @if($cats->isEmpty())
        <div class="panel">
            <div class="empty-state">
                @if($search !== '' || \App\Support\ListFilters::any($filters))
                    <strong>{{ __('common.filter.no_match') }}</strong>
                    <a data-list-link href="{{ route('admin.cats.index') }}">{{ __('common.filter.clear') }}</a>.
                @else
                    <strong>{{ __('admin.empty.no_categories') }}</strong>
                    {{ __('admin.empty.no_categories_hint') }}
                    <a href="{{route('admin.cats.create')}}">{{ __('admin.empty.add_first') }}</a>.
                @endif
            </div>
        </div>
    @else
    <table class="table table-stack">
        <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">{{ __('admin.cats.name') }}</th>
            <th scope="col">{{ __('admin.cats.actions') }}</th>
        </tr>
        </thead>
        <tbody>
        @forelse($cats as $cat)
            <tr>
                <th scope="row">{{ $cats->firstItem() + $loop->index }}</th>
                <td data-label="{{ __('admin.cats.name') }}">{{ $cat->name }}@if (trim((string) $cat->name_ar) !== '' && trim((string) $cat->name_ar) !== trim((string) $cat->name)) <span class="cell-muted" dir="rtl">· {{ $cat->name_ar }}</span>@endif</td>
                <td data-label="{{ __('admin.cats.actions') }}" class="actions-cell">
                    <div class="action-group">
                    {{-- One modal for the whole page: the button carries the row it
                         is for, so fifty categories do not mean fifty copies of the
                         same form. The link is still a link, so it works without
                         the script and can be bookmarked. --}}
                    <a class="btn btn-sm btn-info" href="{{ route('admin.cats.edit', $cat->id) }}"
                       data-bs-toggle="modal" data-bs-target="#category-edit"
                       data-category-id="{{ $cat->id }}" data-category-name="{{ $cat->name }}">{{ __('admin.cats.edit') }}</a>
                    <form method="POST" action="{{route('admin.cats.delete',$cat->id)}}" class="d-inline"
                          data-confirm="{{ __('admin.cats.delete_confirm', ['name' => $cat->name]) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-danger">{{ __('admin.cats.delete') }}</button>
                    </form>
                    </div>
                </td>

            </tr>
        @empty
            <tr><td colspan="3">{{ __('admin.empty.no_categories_found') }}</td></tr>
        @endforelse


        </tbody>
    </table>
    @endif
    </div>

    @include('admin.inc.pager', ['rows' => $cats])

    </div>
    </div>
    {{-- Add a category: one field, so it is a box over the list rather than a
         page of its own. --}}
    <div class="modal fade" id="category-create" tabindex="-1" aria-labelledby="category-create-title" aria-hidden="true"
         @if($openCreate) data-open-now @endif>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="post" action="{{ route('admin.cats.store') }}">
                    @csrf
                    <input type="hidden" name="form" value="create">
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="category-create-title">{{ __('admin.cats.create_title') }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('admin.cats.close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <p class="form-note">{{ __('common.all_fields_required') }}</p>
                        <div class="mb-3">
                            <label class="form-label" for="create-name">{{ __('admin.cats.name') }}</label>
                            <input type="text" name="name" id="create-name"
                                   class="form-control @if($openCreate && $errors->has('name')) is-invalid @endif"
                                   value="{{ $openCreate ? old('name') : '' }}" maxlength="20"
                                   placeholder="{{ __('placeholders.category_name') }}"
                                   aria-describedby="create-name-hint create-name-error" data-autofocus>
                            <p class="form-hint" id="create-name-hint">{{ __('admin.cats.name_hint') }}</p>
                            <div class="invalid-feedback d-block" id="create-name-error">@if($openCreate){{ implode(' ', $errors->get('name')) }}@endif</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="create-name-ar">{{ __('admin.cats.name_ar') }}</label>
                            <input type="text" name="name_ar" id="create-name-ar" dir="rtl"
                                   class="form-control @if($openCreate && $errors->has('name_ar')) is-invalid @endif"
                                   value="{{ $openCreate ? old('name_ar') : '' }}" maxlength="20"
                                   placeholder="{{ __('placeholders.category_name_ar') }}"
                                   aria-describedby="create-name-ar-hint create-name-ar-error">
                            <p class="form-hint" id="create-name-ar-hint">{{ __('admin.cats.name_ar_hint') }}</p>
                            <div class="invalid-feedback d-block" id="create-name-ar-error">@if($openCreate){{ implode(' ', $errors->get('name_ar')) }}@endif</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('admin.cats.submit') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Rename a category. One box for the page: the Edit button fills it. --}}
    <div class="modal fade" id="category-edit" tabindex="-1" aria-labelledby="category-edit-title" aria-hidden="true"
         @if($openEdit) data-open-now @endif
         data-edit-id="{{ $openEdit ? $editId : '' }}" data-edit-name="{{ $openEdit ? $editName : '' }}">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="post" action="{{ route('admin.cats.update') }}">
                    @csrf
                    <input type="hidden" name="form" value="edit">
                    <input type="hidden" name="id" value="{{ $openEdit ? $editId : '' }}" data-edit-field="id">
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="category-edit-title">{{ __('admin.cats.edit_title') }}<bdi data-edit-title></bdi></h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('admin.cats.close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <p class="form-note">{{ __('common.all_fields_required') }}</p>
                        <div class="mb-3">
                            <label class="form-label" for="edit-name">{{ __('admin.cats.name') }}</label>
                            <input type="text" name="name" id="edit-name"
                                   class="form-control @if($openEdit && $errors->has('name')) is-invalid @endif"
                                   value="{{ $openEdit ? $editName : '' }}" maxlength="20"
                                   placeholder="{{ __('placeholders.category_name') }}"
                                   aria-describedby="edit-name-hint edit-name-error" data-edit-field="name" data-autofocus>
                            <p class="form-hint" id="edit-name-hint">{{ __('admin.cats.name_hint') }}</p>
                            <div class="invalid-feedback d-block" id="edit-name-error">@if($openEdit){{ implode(' ', $errors->get('name')) }}@endif</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="edit-name-ar">{{ __('admin.cats.name_ar') }}</label>
                            <input type="text" name="name_ar" id="edit-name-ar" dir="rtl"
                                   class="form-control @if($openEdit && $errors->has('name_ar')) is-invalid @endif"
                                   value="{{ $openEdit ? $editNameAr : '' }}" maxlength="20"
                                   placeholder="{{ __('placeholders.category_name_ar') }}"
                                   aria-describedby="edit-name-ar-hint edit-name-ar-error" data-edit-field="name_ar">
                            <p class="form-hint" id="edit-name-ar-hint">{{ __('admin.cats.name_ar_hint') }}</p>
                            <div class="invalid-feedback d-block" id="edit-name-ar-error">@if($openEdit){{ implode(' ', $errors->get('name_ar')) }}@endif</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('admin.cats.submit') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ \App\Support\Asset::url('js/list-search.js') }}" defer></script>
    <script src="{{ \App\Support\Asset::url('js/category-modal.js') }}" defer></script>
@endpush

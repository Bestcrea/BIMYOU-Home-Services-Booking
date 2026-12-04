@php
    $ic = fn (string $d) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$d.'"/></svg>';
@endphp
<div class="ap">
    <div class="ap-head">
        <div>
            <h2 class="ap-h">{{ __('Categories') }}</h2>
            <p class="ap-sub">{{ __('Trades and real-estate types shown on the site and in the apps.') }}</p>
        </div>
        <div class="ap-tools">
            <button type="button" wire:click="exportCsv" class="ap-btn ap-ghost">{!! $ic('M12 4v11m0 0 4-4m-4 4-4-4M5 19h14') !!}{{ __('Export CSV') }}</button>
            <button type="button" wire:click="openImport" class="ap-btn ap-ghost">{!! $ic('M12 15V4m0 0L8 8m4-4 4 4M5 19h14') !!}{{ __('Import CSV') }}</button>
            <button type="button" wire:click="create" class="ap-btn ap-primary">{!! $ic('M12 5v14M5 12h14') !!}{{ __('Add category') }}</button>
        </div>
    </div>

    @if (session('status'))
        <div class="ap-note" role="status">{{ session('status') }}</div>
    @endif

    <div class="ap-filters">
        <input wire:model.live.debounce.300ms="search" type="search" class="ap-input ap-search" placeholder="{{ __('Search name or slug…') }}" aria-label="{{ __('Search') }}">
        <select wire:model.live="parentFilter" class="ap-select" aria-label="{{ __('Parent') }}">
            <option value="">{{ __('All categories') }}</option>
            <option value="top">{{ __('Top-level only') }}</option>
            @foreach ($parents as $parent)
                <option value="{{ $parent->id }}">{{ __($parent->name) }}</option>
            @endforeach
        </select>
    </div>

    <div class="ap-tablewrap">
        <table class="ap-table">
            <thead>
                <tr>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Slug') }}</th>
                    <th>{{ __('Parent') }}</th>
                    <th>{{ __('Services') }}</th>
                    <th class="ap-actions">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr wire:key="cat-{{ $category->id }}">
                        <td><strong>{{ __($category->name) }}</strong>@if ($category->children_count > 0)<span class="ap-muted"> · {{ __(':count sub-categories', ['count' => $category->children_count]) }}</span>@endif</td>
                        <td class="ap-muted" dir="ltr">{{ $category->slug }}</td>
                        <td class="ap-muted">{{ $category->parent ? __($category->parent->name) : '—' }}</td>
                        <td class="ap-muted">{{ $category->tradesperson_services_count }}</td>
                        <td class="ap-actions">
                            <div class="ap-icons">
                                <button type="button" wire:click="edit({{ $category->id }})" class="ap-ic" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg></button>
                                <button type="button" wire:click="delete({{ $category->id }})" wire:confirm="{{ __('Delete this category? This cannot be undone.') }}" class="ap-ic ap-ic-danger" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/></svg></button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="ap-empty">{{ __('No categories match these filters.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="ap-count-line">{{ __(':count categories', ['count' => $categories->total()]) }}</p>
    <div class="ap-pager">{{ $categories->links() }}</div>

    {{-- Add / edit --}}
    @if ($showForm)
        <div class="ap-overlay" wire:key="cat-form" wire:keydown.escape.window="closeForm">
            <form class="ap-modal" wire:submit="save" role="dialog" aria-modal="true" aria-labelledby="cat-form-title">
                <h3 id="cat-form-title">{{ $editingId ? __('Edit category') : __('New category') }}</h3>
                <div class="ap-form">
                    <div class="ap-field ap-wide">
                        <label for="c-name">{{ __('Name') }}</label>
                        <input id="c-name" type="text" wire:model="name" class="ap-input" autocomplete="off">
                        @error('name')<span class="ap-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="ap-field">
                        <label for="c-slug">{{ __('Slug') }}</label>
                        <input id="c-slug" type="text" wire:model="slug" class="ap-input" autocomplete="off" dir="ltr" placeholder="plumbing">
                        <span class="ap-hint">{{ __('Used in the address of the page. Leave empty to create it from the name.') }}</span>
                        @error('slug')<span class="ap-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="ap-field">
                        <label for="c-parent">{{ __('Parent') }}</label>
                        <select id="c-parent" wire:model="parent_id" class="ap-select">
                            <option value="">{{ __('None (top-level)') }}</option>
                            @foreach ($parents as $parent)
                                @continue ($parent->id === $editingId)
                                <option value="{{ $parent->id }}">{{ __($parent->name) }}</option>
                            @endforeach
                        </select>
                        @error('parent_id')<span class="ap-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="ap-field ap-wide">
                        <label for="c-icon">{{ __('Icon') }}</label>
                        <input id="c-icon" type="text" wire:model="icon" class="ap-input" autocomplete="off" dir="ltr" placeholder="icons/plumbing.svg">
                        <span class="ap-hint">{{ __('Path of the icon file, for example icons/plumbing.svg. Optional.') }}</span>
                        @error('icon')<span class="ap-err">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="ap-modal-foot">
                    <button type="button" wire:click="closeForm" class="ap-btn ap-ghost">{{ __('Cancel') }}</button>
                    <button type="submit" class="ap-btn ap-primary" wire:loading.attr="disabled" wire:target="save">{{ __('Save') }}</button>
                </div>
            </form>
        </div>
    @endif

    {{-- CSV import --}}
    @if ($showImport)
        <div class="ap-overlay" wire:key="cat-import" wire:keydown.escape.window="closeImport">
            <form class="ap-modal" wire:submit="import" role="dialog" aria-modal="true" aria-labelledby="cat-import-title">
                <h3 id="cat-import-title">{{ __('Import categories from CSV') }}</h3>
                <p class="ap-hint" style="margin: -.4rem 0 1rem">{{ __('Columns: name, slug, icon, parent_slug. A slug that already exists is updated; nothing is deleted.') }}</p>
                <button type="button" wire:click="templateCsv" class="ap-btn ap-ghost ap-sm" style="margin-bottom: 1rem">{{ __('Download the template') }}</button>
                <div class="ap-field">
                    <label for="c-imp">{{ __('CSV file') }}</label>
                    <input id="c-imp" type="file" wire:model="importFile" accept=".csv,text/csv,text/plain" class="ap-input">
                    @error('importFile')<span class="ap-err">{{ $message }}</span>@enderror
                </div>
                @if ($importReport)
                    <div class="ap-note {{ $importReport['errors'] ? 'ap-note-bad' : '' }}" style="margin-top: 1rem">
                        <strong>{{ __(':created created, :updated updated', ['created' => $importReport['created'], 'updated' => $importReport['updated']]) }}</strong>
                        @if ($importReport['errors'])
                            <ul>@foreach ($importReport['errors'] as $error)<li>{{ $error }}</li>@endforeach</ul>
                        @endif
                    </div>
                @endif
                <div class="ap-modal-foot">
                    <button type="button" wire:click="closeImport" class="ap-btn ap-ghost">{{ __('Close') }}</button>
                    <button type="submit" class="ap-btn ap-primary" wire:loading.attr="disabled" wire:target="import,importFile">{{ __('Import') }}</button>
                </div>
            </form>
        </div>
    @endif
</div>

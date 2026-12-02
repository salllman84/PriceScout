@extends('layouts.admin')

@php
    $canManage = auth()->user()->hasPermission('guides.manage');
    $isEditing = $editingGuide !== null;
@endphp

@section('title', 'Editorial Buying Guides CMS')
@section('heading', 'Editorial Buying Guides & Live Price Cards CMS')

@section('content')

@if ($canManage)
    <section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">
                    {{ $isEditing ? 'Edit Guide: ' . $editingGuide->title : 'Publish New Buying Guide' }}
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Use <code class="px-1 bg-slate-100 rounded text-indigo-700">[product:product-slug-here]</code> in the Markdown body to embed live auto-updating store price cards.
                </p>
            </div>
            @if ($isEditing)
                <a href="{{ route('admin.guides.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">Cancel Edit</a>
            @endif
        </div>

        <form
            method="POST"
            action="{{ $isEditing ? route('admin.guides.update', $editingGuide) : route('admin.guides.store') }}"
            class="grid grid-cols-1 sm:grid-cols-2 gap-4"
        >
            @csrf

            <div>
                <label for="guide-title" class="block text-xs font-semibold text-slate-700 mb-1">Guide Title *</label>
                <input
                    id="guide-title"
                    type="text"
                    name="title"
                    required
                    value="{{ old('title', $editingGuide?->title) }}"
                    placeholder="e.g. Best Budget Mechanical Keyboards in Pakistan (2026)"
                    class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
            </div>

            <div>
                <label for="guide-slug" class="block text-xs font-semibold text-slate-700 mb-1">URL Slug (Optional auto-generated)</label>
                <input
                    id="guide-slug"
                    type="text"
                    name="slug"
                    value="{{ old('slug', $editingGuide?->slug) }}"
                    placeholder="best-budget-keyboards-pakistan"
                    class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
            </div>

            <div>
                <label for="guide-dept" class="block text-xs font-semibold text-slate-700 mb-1">Department</label>
                <select id="guide-dept" name="department_slug" class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">
                    <option value="">Cross-Department</option>
                    @foreach ($departments as $slug => $meta)
                        <option value="{{ $slug }}" @selected(old('department_slug', $editingGuide?->department_slug) === $slug)>{{ $meta['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="guide-status" class="block text-xs font-semibold text-slate-700 mb-1">Publish Status</label>
                <select id="guide-status" name="status" class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">
                    <option value="draft" @selected(old('status', $editingGuide?->status) === 'draft')>Draft (Hidden)</option>
                    <option value="published" @selected(old('status', $editingGuide?->status) === 'published')>Published (Live + Sitemap)</option>
                </select>
            </div>

            <div class="sm:col-span-2">
                <label for="guide-excerpt" class="block text-xs font-semibold text-slate-700 mb-1">Short Excerpt *</label>
                <textarea id="guide-excerpt" name="excerpt" rows="2" required class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">{{ old('excerpt', $editingGuide?->excerpt) }}</textarea>
            </div>

            <div class="sm:col-span-2">
                <label for="guide-body" class="block text-xs font-semibold text-slate-700 mb-1">Article Body (Safe Markdown + [product:slug] Shortcodes) *</label>
                <textarea id="guide-body" name="body_markdown" rows="8" required placeholder="## Top Pick&#10;[product:asus-dual-rtx-4060]" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm font-mono focus:bg-white focus:border-indigo-500 focus:outline-none">{{ old('body_markdown', $editingGuide?->body_markdown) }}</textarea>
            </div>

            <div>
                <label for="guide-meta-title" class="block text-xs font-semibold text-slate-700 mb-1">SEO Meta Title (Optional)</label>
                <input id="guide-meta-title" type="text" name="meta_title" value="{{ old('meta_title', $editingGuide?->meta_title) }}" class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">
            </div>

            <div>
                <label for="guide-meta-desc" class="block text-xs font-semibold text-slate-700 mb-1">SEO Meta Description (Optional)</label>
                <input id="guide-meta-desc" type="text" name="meta_description" value="{{ old('meta_description', $editingGuide?->meta_description) }}" class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">
            </div>

            <div class="sm:col-span-2 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold cursor-pointer">
                    {{ $isEditing ? 'Update Guide' : 'Save Buying Guide' }}
                </button>
            </div>
        </form>
    </section>
@endif

<section class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100">
        <h2 class="text-base font-bold text-slate-900">All Editorial Guides ({{ $guides->total() }})</h2>
    </div>

    @if ($guides->isEmpty())
        <div class="p-8 text-center text-sm text-slate-500">No guides created yet.</div>
    @else
        <div class="divide-y divide-slate-100">
            @foreach ($guides as $guide)
                <div class="p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $guide->isPublished() ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">
                                {{ ucfirst($guide->status) }}
                            </span>
                            @if ($guide->departmentLabel())
                                <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-indigo-50 text-indigo-700">
                                    {{ $guide->departmentLabel() }}
                                </span>
                            @endif
                            <span class="text-sm font-bold text-slate-900">{{ $guide->title }}</span>
                        </div>
                        <div class="text-xs text-slate-500">
                            <code>/guides/{{ $guide->slug }}</code>
                            @if ($guide->author)
                                · Author: {{ $guide->author->name }}
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0 text-xs">
                        @if ($guide->isPublished())
                            <a href="{{ route('guides.show', $guide->slug) }}" target="_blank" class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-50 font-semibold">
                                View Live ↗
                            </a>
                        @endif

                        @if ($canManage)
                            <a href="{{ route('admin.guides.edit', $guide) }}" class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-semibold">
                                Edit
                            </a>
                            <form method="POST" action="{{ route('admin.guides.toggle', $guide) }}">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg border font-semibold cursor-pointer {{ $guide->isPublished() ? 'border-amber-200 text-amber-800 hover:bg-amber-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50' }}">
                                    {{ $guide->isPublished() ? 'Unpublish' : 'Publish' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.guides.destroy', $guide) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 font-semibold cursor-pointer">
                                    Delete
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</section>
@endsection

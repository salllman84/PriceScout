<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BuyingGuide;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Editorial Buying Guides CMS (/admin/guides) supporting Markdown shortcodes
 * [product:slug], SEO metadata, publish workflow, and immutable AuditLog tracking.
 */
class AdminGuideController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(): View
    {
        return view('admin.guides', [
            'guides' => BuyingGuide::query()->with('author:id,name')->latest()->paginate(15),
            'departments' => config('categories.departments', []),
            'editingGuide' => null,
        ]);
    }

    public function edit(BuyingGuide $guide): View
    {
        return view('admin.guides', [
            'guides' => BuyingGuide::query()->with('author:id,name')->latest()->paginate(15),
            'departments' => config('categories.departments', []),
            'editingGuide' => $guide,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $departments = array_keys(config('categories.departments', []));
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'department_slug' => ['nullable', 'string', Rule::in($departments)],
            'excerpt' => ['required', 'string', 'max:600'],
            'body_markdown' => ['required', 'string', 'max:50000'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'string', Rule::in([BuyingGuide::STATUS_DRAFT, BuyingGuide::STATUS_PUBLISHED])],
        ]);

        $slug = $this->uniqueSlug($validated['slug'] ?? null, $validated['title']);
        $status = $validated['status'];

        $guide = BuyingGuide::query()->create([
            'title' => trim($validated['title']),
            'slug' => $slug,
            'department_slug' => $validated['department_slug'] ?: null,
            'excerpt' => trim($validated['excerpt']),
            'body_markdown' => $validated['body_markdown'],
            'meta_title' => trim((string) ($validated['meta_title'] ?? '')) ?: null,
            'meta_description' => trim((string) ($validated['meta_description'] ?? '')) ?: null,
            'status' => $status,
            'published_at' => $status === BuyingGuide::STATUS_PUBLISHED ? now() : null,
            'author_id' => $request->user()?->id,
        ]);

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'buying_guide.created',
            target: $guide,
            before: null,
            after: [
                'title' => $guide->title,
                'slug' => $guide->slug,
                'status' => $guide->status,
            ],
            request: $request,
        );

        return redirect()
            ->route('admin.guides.index')
            ->with('admin_status', "Buying guide \"{$guide->title}\" created ({$guide->status}).");
    }

    public function update(Request $request, BuyingGuide $guide): RedirectResponse
    {
        $departments = array_keys(config('categories.departments', []));
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'department_slug' => ['nullable', 'string', Rule::in($departments)],
            'excerpt' => ['required', 'string', 'max:600'],
            'body_markdown' => ['required', 'string', 'max:50000'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'string', Rule::in([BuyingGuide::STATUS_DRAFT, BuyingGuide::STATUS_PUBLISHED])],
        ]);

        $before = [
            'title' => $guide->title,
            'slug' => $guide->slug,
            'status' => $guide->status,
        ];

        $slug = $this->uniqueSlug($validated['slug'] ?? null, $validated['title'], $guide->id);
        $status = $validated['status'];

        $guide->update([
            'title' => trim($validated['title']),
            'slug' => $slug,
            'department_slug' => $validated['department_slug'] ?: null,
            'excerpt' => trim($validated['excerpt']),
            'body_markdown' => $validated['body_markdown'],
            'meta_title' => trim((string) ($validated['meta_title'] ?? '')) ?: null,
            'meta_description' => trim((string) ($validated['meta_description'] ?? '')) ?: null,
            'status' => $status,
            'published_at' => $status === BuyingGuide::STATUS_PUBLISHED
                ? ($guide->published_at ?? now())
                : $guide->published_at,
        ]);

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'buying_guide.updated',
            target: $guide,
            before: $before,
            after: [
                'title' => $guide->title,
                'slug' => $guide->slug,
                'status' => $guide->status,
            ],
            request: $request,
        );

        return redirect()
            ->route('admin.guides.index')
            ->with('admin_status', "Updated buying guide \"{$guide->title}\".");
    }

    public function toggleStatus(Request $request, BuyingGuide $guide): RedirectResponse
    {
        $before = ['status' => $guide->status];
        $newStatus = $guide->isPublished() ? BuyingGuide::STATUS_DRAFT : BuyingGuide::STATUS_PUBLISHED;

        $guide->update([
            'status' => $newStatus,
            'published_at' => $newStatus === BuyingGuide::STATUS_PUBLISHED
                ? ($guide->published_at ?? now())
                : $guide->published_at,
        ]);

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'buying_guide.toggled',
            target: $guide,
            before: $before,
            after: ['status' => $guide->status],
            request: $request,
        );

        return redirect()
            ->route('admin.guides.index')
            ->with('admin_status', "Guide \"{$guide->title}\" marked {$newStatus}.");
    }

    public function destroy(Request $request, BuyingGuide $guide): RedirectResponse
    {
        $before = ['title' => $guide->title, 'slug' => $guide->slug];
        $this->auditLogger->log(
            actor: $request->user(),
            action: 'buying_guide.deleted',
            target: $guide,
            before: $before,
            after: null,
            request: $request,
        );

        $title = $guide->title;
        $guide->delete();

        return redirect()
            ->route('admin.guides.index')
            ->with('admin_status', "Deleted guide \"{$title}\".");
    }

    private function uniqueSlug(?string $requestedSlug, string $title, ?int $ignoreId = null): string
    {
        $seed = Str::slug(trim((string) ($requestedSlug ?: $title)));
        $seed = $seed !== '' ? Str::limit($seed, 200, '') : 'buying-guide';
        $candidate = $seed;
        $suffix = 2;

        while (
            BuyingGuide::query()
                ->where('slug', $candidate)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = $seed.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }
}

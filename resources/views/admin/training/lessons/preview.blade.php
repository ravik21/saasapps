<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827; letter-spacing: -0.025em; line-height: 1.2;">
            Lesson Preview: {{ $lesson->title }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        <div class="mb-4 p-3 rounded-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background-color: #F8FAFC; border: 1px solid #E2E8F0; font-size: 13px; color: #334155;">
            <span>
                <strong>Admin Lesson Preview</strong> &mdash; {{ $course->title }} &rsaquo; {{ $module->title }} ({{ ucfirst($lesson->status) }})
            </span>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.training.courses.modules.lessons.edit', [$course, $module, $lesson]) }}" class="btn-action-edit">Edit Lesson</a>
                <a href="{{ route('admin.training.courses.show', ['course' => $course, 'tab' => 'curriculum']) }}" class="btn-action-edit">&larr; Back to Curriculum</a>
            </div>
        </div>

        <div class="admin-card p-4 p-lg-5">
            <div class="d-flex flex-wrap gap-2 mb-3">
                <span class="badge-count-pill">{{ $lesson->typeLabel() }}</span>
                @if ($lesson->duration_minutes > 0)
                    <span class="badge-count-pill">{{ $lesson->duration_minutes }} mins</span>
                @endif
                <span class="badge-count-pill">{{ ucfirst($lesson->status) }}</span>
            </div>

            <h2 class="editorial-title mb-2" style="font-size: 1.85rem; color: #0F172A;">{{ $lesson->title }}</h2>
            @if ($lesson->short_description)
                <p class="mb-4" style="font-size: 15px; color: #475569;">{{ $lesson->short_description }}</p>
            @endif

            @if ($lesson->video_url)
                <div class="mb-4 p-3 rounded-3" style="background-color: #F8FAFC; border: 1px solid #E2E8F0;">
                    <div class="fw-semibold small text-uppercase mb-1" style="color: #475569;">Video Resource</div>
                    <a href="{{ $lesson->video_url }}" target="_blank" rel="noopener noreferrer" class="text-dark fw-medium text-decoration-underline">
                        {{ $lesson->video_url }}
                    </a>
                </div>
            @endif

            <!-- Safe Escaped Content Blocks -->
            <div class="space-y-4">
                @forelse ($lesson->content ?? [] as $block)
                    @php $type = $block['type'] ?? ''; @endphp
                    @if ($type === 'heading')
                        <h3 class="editorial-title mt-4 mb-2" style="font-size: 1.35rem; color: #0F172A;">{{ $block['text'] ?? '' }}</h3>
                    @elseif ($type === 'paragraph')
                        <p style="font-size: 14.5px; color: #334155; line-height: 1.7; white-space: pre-line;">{{ $block['text'] ?? '' }}</p>
                    @elseif ($type === 'quote')
                        <blockquote class="ps-3 border-start border-3 text-muted fst-italic my-3" style="font-size: 14.5px;">{{ $block['text'] ?? '' }}</blockquote>
                    @elseif ($type === 'bullet_list')
                        <ul class="ps-4 my-3" style="font-size: 14.5px; color: #334155; line-height: 1.7;">
                            @foreach ($block['items'] ?? [] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    @elseif ($type === 'numbered_list')
                        <ol class="ps-4 my-3" style="font-size: 14.5px; color: #334155; line-height: 1.7;">
                            @foreach ($block['items'] ?? [] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ol>
                    @elseif ($type === 'code')
                        <div class="rounded-3 overflow-hidden border my-3" style="border-color: #1E293B !important;">
                            <div class="px-3 py-1.5 text-uppercase fw-semibold" style="background-color: #0F172A; color: #94A3B8; font-size: 11px;">
                                {{ $block['language'] ?? 'code' }}
                            </div>
                            <pre class="m-0 p-3 text-white font-monospace" style="background-color: #1E293B; font-size: 13px; overflow-x: auto;"><code>{{ $block['code'] ?? '' }}</code></pre>
                        </div>
                    @elseif ($type === 'image' && !empty($block['url']))
                        <figure class="my-3">
                            <img src="{{ $block['url'] }}" alt="{{ $block['caption'] ?? 'Lesson image' }}" class="img-fluid rounded-3 border">
                            @if (!empty($block['caption']))
                                <figcaption class="small text-muted mt-1">{{ $block['caption'] }}</figcaption>
                            @endif
                        </figure>
                    @elseif ($type === 'external_link' && !empty($block['url']))
                        <p class="my-2">
                            <a href="{{ $block['url'] }}" target="_blank" rel="noopener noreferrer" class="fw-medium text-dark text-decoration-underline">
                                {{ $block['label'] ?: $block['url'] }}
                            </a>
                        </p>
                    @endif
                @empty
                    <p class="text-muted mb-0" style="font-size: 13.5px;">No content blocks added to this lesson yet.</p>
                @endforelse
            </div>

            @if ($lesson->resource_path)
                <div class="mt-4 pt-4 border-top" style="border-color: #F1F5F9 !important;">
                    <div class="fw-semibold small text-uppercase mb-2" style="color: #475569;">Downloadable Resource</div>
                    <a href="{{ asset('storage/' . $lesson->resource_path) }}" target="_blank" rel="noopener noreferrer" class="btn-action-edit">
                        Download Resource
                    </a>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>

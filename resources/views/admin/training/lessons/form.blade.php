@php
    $initialBlocks = old('content_blocks')
        ? json_decode(old('content_blocks'), true)
        : ($lesson->content ?? []);
    if (!is_array($initialBlocks)) {
        $initialBlocks = [];
    }
@endphp

<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827; letter-spacing: -0.025em; line-height: 1.2;">
            {{ $lesson->exists ? __('Edit Lesson') : __('Create Lesson') }}
        </h1>
    </x-slot>

    <div class="py-3 w-100"
         x-data="{
            blocks: @js($initialBlocks),
            showPreview: false,
            addBlock(type) {
                if (type === 'code') {
                    this.blocks.push({ type: 'code', language: 'php', code: '' });
                } else if (type === 'bullet_list' || type === 'numbered_list') {
                    this.blocks.push({ type, itemsText: '' });
                } else if (type === 'image') {
                    this.blocks.push({ type: 'image', url: '', caption: '' });
                } else if (type === 'external_link') {
                    this.blocks.push({ type: 'external_link', label: '', url: '' });
                } else {
                    this.blocks.push({ type, text: '' });
                }
            },
            removeBlock(index) {
                this.blocks.splice(index, 1);
            },
            moveUp(index) {
                if (index <= 0) return;
                const item = this.blocks.splice(index, 1)[0];
                this.blocks.splice(index - 1, 0, item);
            },
            moveDown(index) {
                if (index >= this.blocks.length - 1) return;
                const item = this.blocks.splice(index, 1)[0];
                this.blocks.splice(index + 1, 0, item);
            },
            serializedBlocks() {
                return JSON.stringify(this.blocks.map(b => {
                    if (b.type === 'bullet_list' || b.type === 'numbered_list') {
                        const raw = b.itemsText !== undefined ? b.itemsText : (Array.isArray(b.items) ? b.items.join('\n') : '');
                        return { type: b.type, items: raw.split(/\r?\n/).map(s => s.trim()).filter(Boolean) };
                    }
                    return b;
                }));
            },
            init() {
                this.blocks = this.blocks.map(b => {
                    if ((b.type === 'bullet_list' || b.type === 'numbered_list') && b.itemsText === undefined) {
                        return { ...b, itemsText: Array.isArray(b.items) ? b.items.join('\n') : '' };
                    }
                    return b;
                });
            }
         }">

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.courses') }}">Courses</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.courses.show', $course) }}">{{ $course->title }}</a></li>
                    <li class="breadcrumb-item">{{ $module->title }}</li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $lesson->exists ? $lesson->title : 'New Lesson' }}</li>
                </ol>
            </nav>
            <a href="{{ route('admin.training.courses.show', ['course' => $course, 'tab' => 'curriculum']) }}" class="btn-action-edit">
                &larr; Back to Curriculum
            </a>
        </div>

        <form method="POST"
              action="{{ $lesson->exists ? route('admin.training.courses.modules.lessons.update', [$course, $module, $lesson]) : route('admin.training.courses.modules.lessons.store', [$course, $module]) }}"
              enctype="multipart/form-data">
            @csrf
            @if ($lesson->exists)
                @method('PUT')
            @endif

            <input type="hidden" name="content_blocks" :value="serializedBlocks()">

            <!-- Lesson Metadata -->
            <div class="admin-card p-4 mb-4">
                <h2 class="editorial-title mb-3" style="font-size: 1.3rem;">Lesson Details</h2>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="title" class="form-label fw-semibold small text-uppercase">Lesson Title *</label>
                        <input type="text" id="title" name="title" value="{{ old('title', $lesson->title) }}" required class="form-control rounded-3" placeholder="e.g. What is PHP?">
                        <x-input-error class="mt-1" :messages="$errors->get('title')" />
                    </div>

                    <div class="col-md-6">
                        <label for="slug" class="form-label fw-semibold small text-uppercase">Slug</label>
                        <input type="text" id="slug" name="slug" value="{{ old('slug', $lesson->slug) }}" class="form-control rounded-3" placeholder="Auto-generated if empty">
                        <x-input-error class="mt-1" :messages="$errors->get('slug')" />
                    </div>

                    <div class="col-md-4">
                        <label for="lesson_type" class="form-label fw-semibold small text-uppercase">Lesson Type *</label>
                        <select id="lesson_type" name="lesson_type" class="form-select rounded-3" required>
                            @foreach (\App\Models\TrainingLesson::TYPES as $key => $label)
                                <option value="{{ $key }}" @selected(old('lesson_type', $lesson->lesson_type ?: 'article') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-1" :messages="$errors->get('lesson_type')" />
                    </div>

                    <div class="col-md-3">
                        <label for="duration_minutes" class="form-label fw-semibold small text-uppercase">Duration (mins)</label>
                        <input type="number" id="duration_minutes" name="duration_minutes" min="0" value="{{ old('duration_minutes', $lesson->duration_minutes ?? 0) }}" class="form-control rounded-3">
                    </div>

                    <div class="col-md-2">
                        <label for="sort_order" class="form-label fw-semibold small text-uppercase">Order</label>
                        <input type="number" id="sort_order" name="sort_order" min="0" value="{{ old('sort_order', $lesson->sort_order ?? 0) }}" class="form-control rounded-3">
                    </div>

                    <div class="col-md-3">
                        <label for="status" class="form-label fw-semibold small text-uppercase">Status *</label>
                        <select id="status" name="status" class="form-select rounded-3" required>
                            <option value="draft" @selected(old('status', $lesson->status ?: 'draft') === 'draft')>Draft</option>
                            <option value="published" @selected(old('status', $lesson->status) === 'published')>Published</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label for="short_description" class="form-label fw-semibold small text-uppercase">Short Description</label>
                        <textarea id="short_description" name="short_description" rows="2" class="form-control rounded-3">{{ old('short_description', $lesson->short_description) }}</textarea>
                    </div>

                    <div class="col-md-6">
                        <label for="video_url" class="form-label fw-semibold small text-uppercase">Video URL (HTTPS YouTube, Vimeo, etc.)</label>
                        <input type="url" id="video_url" name="video_url" value="{{ old('video_url', $lesson->video_url) }}" class="form-control rounded-3" placeholder="https://www.youtube.com/watch?v=...">
                        <x-input-error class="mt-1" :messages="$errors->get('video_url')" />
                    </div>

                    <div class="col-md-6">
                        <label for="resource_file" class="form-label fw-semibold small text-uppercase">Downloadable Resource (PDF, ZIP, TXT, Code)</label>
                        <input type="file" id="resource_file" name="resource_file" class="form-control rounded-3">
                        <x-input-error class="mt-1" :messages="$errors->get('resource_file')" />
                        @if ($lesson->resource_path)
                            <div class="mt-2 d-flex align-items-center gap-3 small">
                                <a href="{{ asset('storage/' . $lesson->resource_path) }}" target="_blank" rel="noopener noreferrer" class="text-dark fw-medium">
                                    Current Resource
                                </a>
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" name="remove_resource" value="1" id="remove_resource">
                                    <label class="form-check-label text-danger" for="remove_resource">Remove resource</label>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Lesson Content Builder -->
            <div class="admin-card p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                    <div>
                        <h2 class="editorial-title mb-1" style="font-size: 1.3rem;">Lesson Content Builder</h2>
                        <p class="mb-0 text-muted" style="font-size: 13px;">Build structured learning blocks. All text and code blocks are escaped safely.</p>
                    </div>
                    <button type="button" @click="showPreview = !showPreview" class="btn-action-edit">
                        <span x-text="showPreview ? 'Back to Editor' : 'Preview Blocks'"></span>
                    </button>
                </div>

                <x-input-error class="mb-3" :messages="$errors->get('content_blocks')" />

                <!-- Add Block Toolbar -->
                <div x-show="!showPreview" class="d-flex flex-wrap gap-2 p-3 rounded-3 mb-4" style="background-color: #F8FAFC; border: 1px solid #E2E8F0;">
                    <button type="button" @click="addBlock('heading')" class="btn btn-sm btn-light border">+ Heading</button>
                    <button type="button" @click="addBlock('paragraph')" class="btn btn-sm btn-light border">+ Paragraph</button>
                    <button type="button" @click="addBlock('bullet_list')" class="btn btn-sm btn-light border">+ Bullet List</button>
                    <button type="button" @click="addBlock('numbered_list')" class="btn btn-sm btn-light border">+ Numbered List</button>
                    <button type="button" @click="addBlock('code')" class="btn btn-sm btn-light border">+ Code Block</button>
                    <button type="button" @click="addBlock('image')" class="btn btn-sm btn-light border">+ Image</button>
                    <button type="button" @click="addBlock('quote')" class="btn btn-sm btn-light border">+ Quote</button>
                    <button type="button" @click="addBlock('external_link')" class="btn btn-sm btn-light border">+ External Link</button>
                </div>

                <!-- Block Editor List -->
                <div x-show="!showPreview">
                    <template x-if="blocks.length === 0">
                        <div class="text-center py-4 border rounded-3" style="border-color: #E2E8F0 !important; border-style: dashed !important;">
                            <p class="text-muted mb-0" style="font-size: 13px;">No content blocks yet. Use the toolbar above to add headings, paragraphs, lists, or code blocks.</p>
                        </div>
                    </template>

                    <template x-for="(block, index) in blocks" :key="index">
                        <div class="border rounded-3 p-3 mb-3 bg-white" style="border-color: #E2E8F0 !important;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge-count-pill text-uppercase" style="font-size: 11px;" x-text="block.type.replace('_', ' ')"></span>
                                <div class="d-flex gap-1">
                                    <button type="button" @click="moveUp(index)" class="btn btn-sm btn-light border px-2 py-0.5" title="Move Up">&uarr;</button>
                                    <button type="button" @click="moveDown(index)" class="btn btn-sm btn-light border px-2 py-0.5" title="Move Down">&darr;</button>
                                    <button type="button" @click="removeBlock(index)" class="btn btn-sm btn-outline-danger px-2 py-0.5">Remove</button>
                                </div>
                            </div>

                            <!-- Heading / Paragraph / Quote -->
                            <template x-if="block.type === 'heading' || block.type === 'paragraph' || block.type === 'quote'">
                                <textarea x-model="block.text" :rows="block.type === 'heading' ? 1 : 3" class="form-control rounded-3" :placeholder="'Enter ' + block.type + ' text...'"></textarea>
                            </template>

                            <!-- Lists -->
                            <template x-if="block.type === 'bullet_list' || block.type === 'numbered_list'">
                                <textarea x-model="block.itemsText" rows="3" class="form-control rounded-3" placeholder="Enter one list item per line..."></textarea>
                            </template>

                            <!-- Code Block -->
                            <template x-if="block.type === 'code'">
                                <div>
                                    <div class="mb-2" style="max-width: 220px;">
                                        <select x-model="block.language" class="form-select form-select-sm rounded-3">
                                            <option value="php">PHP</option>
                                            <option value="javascript">JavaScript</option>
                                            <option value="typescript">TypeScript</option>
                                            <option value="html">HTML</option>
                                            <option value="css">CSS</option>
                                            <option value="sql">SQL</option>
                                            <option value="json">JSON</option>
                                            <option value="bash">Bash</option>
                                        </select>
                                    </div>
                                    <textarea x-model="block.code" rows="5" class="form-control rounded-3 font-monospace" style="font-size: 13px;" placeholder="Paste or write code here..."></textarea>
                                </div>
                            </template>

                            <!-- Image -->
                            <template x-if="block.type === 'image'">
                                <div class="row g-2">
                                    <div class="col-md-7">
                                        <input type="url" x-model="block.url" class="form-control rounded-3" placeholder="https://example.com/image.png">
                                    </div>
                                    <div class="col-md-5">
                                        <input type="text" x-model="block.caption" class="form-control rounded-3" placeholder="Image caption (optional)">
                                    </div>
                                </div>
                            </template>

                            <!-- External Link -->
                            <template x-if="block.type === 'external_link'">
                                <div class="row g-2">
                                    <div class="col-md-5">
                                        <input type="text" x-model="block.label" class="form-control rounded-3" placeholder="Link label">
                                    </div>
                                    <div class="col-md-7">
                                        <input type="url" x-model="block.url" class="form-control rounded-3" placeholder="https://...">
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>

                <!-- Safe Live Preview -->
                <div x-show="showPreview" x-cloak class="p-4 rounded-3 border" style="border-color: #E2E8F0 !important; background-color: #FFFFFF;">
                    <template x-if="blocks.length === 0">
                        <p class="text-muted mb-0">Nothing to preview yet.</p>
                    </template>
                    <template x-for="(block, index) in blocks" :key="'prev-' + index">
                        <div class="mb-3">
                            <template x-if="block.type === 'heading'">
                                <h3 class="editorial-title" style="font-size: 1.35rem;" x-text="block.text"></h3>
                            </template>
                            <template x-if="block.type === 'paragraph'">
                                <p style="font-size: 14px; color: #334155; line-height: 1.65;" x-text="block.text"></p>
                            </template>
                            <template x-if="block.type === 'quote'">
                                <blockquote class="ps-3 border-start border-3 text-muted fst-italic" x-text="block.text"></blockquote>
                            </template>
                            <template x-if="block.type === 'bullet_list'">
                                <ul class="ps-4">
                                    <template x-for="(item, i) in (block.itemsText || '').split(/\r?\n/).filter(Boolean)" :key="i">
                                        <li x-text="item"></li>
                                    </template>
                                </ul>
                            </template>
                            <template x-if="block.type === 'numbered_list'">
                                <ol class="ps-4">
                                    <template x-for="(item, i) in (block.itemsText || '').split(/\r?\n/).filter(Boolean)" :key="i">
                                        <li x-text="item"></li>
                                    </template>
                                </ol>
                            </template>
                            <template x-if="block.type === 'code'">
                                <div class="rounded-3 overflow-hidden border" style="border-color: #1E293B !important;">
                                    <div class="px-3 py-1.5 text-uppercase fw-semibold" style="background-color: #0F172A; color: #94A3B8; font-size: 11px;" x-text="block.language || 'code'"></div>
                                    <pre class="m-0 p-3 text-white font-monospace" style="background-color: #1E293B; font-size: 13px; overflow-x: auto;"><code x-text="block.code"></code></pre>
                                </div>
                            </template>
                            <template x-if="block.type === 'image'">
                                <figure class="mb-0">
                                    <img :src="block.url" :alt="block.caption || 'Lesson image'" class="img-fluid rounded-3 border">
                                    <figcaption class="small text-muted mt-1" x-text="block.caption"></figcaption>
                                </figure>
                            </template>
                            <template x-if="block.type === 'external_link'">
                                <a :href="block.url" target="_blank" rel="noopener noreferrer" class="fw-medium text-decoration-underline" x-text="block.label || block.url"></a>
                            </template>
                        </div>
                    </template>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('admin.training.courses.show', ['course' => $course, 'tab' => 'curriculum']) }}" class="btn-action-edit">Cancel</a>
                <button type="submit" class="btn-primary-pill border-0">
                    {{ $lesson->exists ? 'Save Lesson' : 'Create Lesson' }}
                </button>
            </div>
        </form>
    </div>
</x-app-layout>

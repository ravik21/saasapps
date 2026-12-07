@php
    $deriveTitle = function ($review) {
        if (!empty($review->title)) {
            return $review->title;
        }

        $text = trim((string) $review->review);
        if ($text === '') {
            return 'Client Experience';
        }

        $firstSentence = preg_split('/(?<=[.!?])\s+/', $text, 2)[0] ?? $text;
        $words = preg_split('/\s+/', trim($firstSentence));

        if (count($words) <= 6) {
            return rtrim(implode(' ', $words), '.!?,;:');
        }

        return rtrim(implode(' ', array_slice($words, 0, 6)), '.!?,;:') . '…';
    };

    $getInitials = function (?string $name): string {
        $name = trim((string) $name);
        if ($name === '') {
            return 'VC';
        }

        $parts = preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY);
        if (count($parts) === 1) {
            return mb_strtoupper(mb_substr($parts[0], 0, 2, 'UTF-8'), 'UTF-8');
        }

        $first = mb_substr($parts[0], 0, 1, 'UTF-8');
        $last = mb_substr($parts[count($parts) - 1], 0, 1, 'UTF-8');

        return mb_strtoupper($first . $last, 'UTF-8');
    };

    // Varied vertical lifts (px) matching Scribe's staggered rhythm (low ~10px to high ~118px)
    $liftOffsets = [48, 118, 68, 10, 96, 28];
    $marqueeDuration = max(32, $reviews->count() * 7) . 's';
@endphp

{{-- 8. Scribe-Style Staggered Zig-Zag Testimonial Marquee --}}
<section class="ref-testimonials" aria-labelledby="testimonials-heading">
    <div class="ref-wrap">
        <div class="ref-section-heading">
            <div>
                <p class="ref-kicker">Client perspectives</p>
                <h2 id="testimonials-heading">Good work is built together.</h2>
            </div>
            <a href="{{ route('cases') }}" class="ref-inline-link">Explore client stories ↗</a>
        </div>
    </div>

    @if($reviews->isNotEmpty())
        <div class="ref-wall-scroller"
             role="region"
             aria-label="Client testimonials"
             style="--marquee-duration: {{ $marqueeDuration }};">
            <div class="ref-wall-track">
                {{-- Sequence 1 --}}
                <div class="ref-wall-group">
                    @foreach($reviews as $index => $review)
                        @php
                            $lift = $liftOffsets[$index % count($liftOffsets)];
                            $cardTitle = $deriveTitle($review);
                            $displayText = trim((string) $review->review);
                            $reviewerName = trim((string) $review->client_name) ?: 'Verified Client';
                            $initials = $getInitials($reviewerName);
                            $rawAvatar = trim((string) $review->getRawOriginal('client_avatar'));
                            $hasAvatar = $rawAvatar !== '' && $rawAvatar !== '/images/avatar.png';
                        @endphp
                        <article class="ref-wall-item" style="--lift: {{ $lift }}px;">
                            <div class="ref-wall-card">
                                <h3 class="ref-wall-title">{{ $cardTitle }}</h3>
                                <p class="ref-wall-text">{{ $displayText }}</p>
                            </div>
                            <div class="ref-wall-connector" aria-hidden="true"></div>
                            <div class="ref-wall-meta">
                                <span class="ref-wall-avatar">
                                    @if($hasAvatar)
                                        <img src="{{ $rawAvatar }}"
                                             alt="{{ $reviewerName }}"
                                             class="ref-wall-avatar-img"
                                             loading="lazy"
                                             onerror="this.hidden=true; this.nextElementSibling.hidden=false;">
                                        <span class="ref-wall-avatar-initials" aria-hidden="true" hidden>{{ $initials }}</span>
                                    @else
                                        <span class="ref-wall-avatar-initials" aria-hidden="true">{{ $initials }}</span>
                                    @endif
                                </span>
                                <span class="ref-wall-label">{{ $reviewerName }}</span>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Sequence 2 (duplicated rendered sequence for seamless infinite scrolling) --}}
                <div class="ref-wall-group" aria-hidden="true">
                    @foreach($reviews as $index => $review)
                        @php
                            $lift = $liftOffsets[$index % count($liftOffsets)];
                            $cardTitle = $deriveTitle($review);
                            $displayText = trim((string) $review->review);
                            $reviewerName = trim((string) $review->client_name) ?: 'Verified Client';
                            $initials = $getInitials($reviewerName);
                            $rawAvatar = trim((string) $review->getRawOriginal('client_avatar'));
                            $hasAvatar = $rawAvatar !== '' && $rawAvatar !== '/images/avatar.png';
                        @endphp
                        <article class="ref-wall-item" style="--lift: {{ $lift }}px;">
                            <div class="ref-wall-card">
                                <h3 class="ref-wall-title">{{ $cardTitle }}</h3>
                                <p class="ref-wall-text">{{ $displayText }}</p>
                            </div>
                            <div class="ref-wall-connector" aria-hidden="true"></div>
                            <div class="ref-wall-meta">
                                <span class="ref-wall-avatar">
                                    @if($hasAvatar)
                                        <img src="{{ $rawAvatar }}"
                                             alt=""
                                             class="ref-wall-avatar-img"
                                             loading="lazy"
                                             onerror="this.hidden=true; this.nextElementSibling.hidden=false;">
                                        <span class="ref-wall-avatar-initials" hidden>{{ $initials }}</span>
                                    @else
                                        <span class="ref-wall-avatar-initials">{{ $initials }}</span>
                                    @endif
                                </span>
                                <span class="ref-wall-label">{{ $reviewerName }}</span>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    @else
        <div class="ref-wrap">
            <div class="ref-reviews-empty">
                <span>✳</span>
                <p>Every strong partnership begins with a conversation.</p>
                <a href="{{ route('contact-us') }}">Start yours ↗</a>
            </div>
        </div>
    @endif
</section>

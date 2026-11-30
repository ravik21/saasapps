@foreach (config('landing.services') as $key => $service)
    <section id="service-{{ $key }}"
        class="relative py-14 md:py-20 border-t border-gray-300 feature-nav"
        data-total-items="{{ count($service['deliverables']) }}">
        <span id="{{ $service['slug'] }}" class="absolute -top-24 pointer-events-none"></span>
        <div class="mx-auto grid w-full max-w-[1306px] grid-cols-12 gap-x-6 gap-y-8 px-6 sm:px-10 lg:px-[78px] md:gap-y-18">
            <h2 class="col-span-12 flex items-center text-heading-mobile-sm md:text-heading-md font-sans-heading">
                {!! str_replace(['class="size-6 flex-shrink-0 text-gray-900"', '#000000'], ['class="mr-4 size-12 flex-shrink-0 rounded-12 p-2 bg-gray-900 text-gray-100"', 'currentColor'], $service['icon']) !!}
                {{ $service['name'] }}
            </h2>
            <nav class="hidden lg:block lg:col-span-3 self-start sticky top-28 z-20" style="position: sticky; top: 112px; align-self: flex-start; z-index: 20;">
                <ul class="w-full">
                    @foreach ($service['deliverables'] as $deliverableKey => $deliverable)
                    <li>
                        <a href="{{ route('services') }}#{{ $deliverable['slug'] }}"
                            class="nav-link block transition ease-out duration-150 relative w-full text-left py-3 text-heading-2xs font-sans-heading border-b text-gray-700 border-gray-100 hover:text-gray-800"
                            data-target="{{ $deliverable['slug'] }}">
                            {{ $deliverable['name'] }}
                        </a>
                    </li>
                    @endforeach
                </ul>
            </nav>
            <div class="col-span-12 space-y-12 lg:col-span-8 lg:col-start-5 md:space-y-16">
                @foreach ($service['deliverables'] as $deliverableKey => $deliverable)
                    <div id="{{ $deliverable['slug'] }}" class="content-section mb-16 scroll-mt-28" data-index="{{ $deliverableKey }}">
                        <h3 class="mb-4 text-heading-xs md:text-heading-sm font-sans-heading">
                            {{ $deliverable['name'] }}
                        </h3>
                        <div class="text-body-md md:text-body-lg mb-6">
                            {!! $deliverable['description'] !!}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endforeach
@push('styles')
<style>
    /* Ensure sticky positioning works without horizontal overflow interference */
    html, body {
        overflow-x: clip !important;
    }
</style>
@endpush

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Scroll-spy navigation for services sections
        const sections = document.querySelectorAll('.feature-nav');
        if (sections.length === 0) return;

        // Active indicator styling matching design (dark text + dark bottom border + chevron tick)
        const activeClasses = [
            'text-gray-900',
            'border-gray-900',
            'before:transition-colors',
            'before:ease-out',
            'before:duration-150',
            'before:absolute',
            'before:h-4',
            'before:w-px',
            'before:-bottom-[3px]',
            'before:right-[64px]',
            'before:bg-gray-900',
            'before:rotate-[45deg]',
            'after:transition-colors',
            'after:ease-out',
            'after:duration-150',
            'after:absolute',
            'after:h-4',
            'after:w-px',
            'after:-bottom-[14px]',
            'after:right-[32px]',
            'after:bg-gray-900',
            'after:-rotate-[45deg]'
        ];
        const inactiveClasses = [
            'text-gray-700',
            'border-gray-100',
            'hover:text-gray-800'
        ];

        let isClickScrolling = false;
        let clickScrollTimer = null;

        // User manual interaction cancels click-scroll lock immediately
        window.addEventListener('wheel', function() { isClickScrolling = false; }, { passive: true });
        window.addEventListener('touchmove', function() { isClickScrolling = false; }, { passive: true });

        const sectionControllers = [];

        sections.forEach(section => {
            const navLinks = Array.from(section.querySelectorAll('.nav-link'));
            const contentSections = Array.from(section.querySelectorAll('.content-section'));

            if (navLinks.length === 0 || contentSections.length === 0) return;

            function setActive(targetId) {
                navLinks.forEach(link => {
                    const id = link.dataset.target || (link.getAttribute('href') || '').split('#')[1];
                    if (id === targetId) {
                        if (!link.classList.contains('border-gray-900')) {
                            link.classList.remove(...inactiveClasses);
                            link.classList.add(...activeClasses);
                        }
                    } else {
                        if (link.classList.contains('border-gray-900')) {
                            link.classList.remove(...activeClasses);
                            link.classList.add(...inactiveClasses);
                        }
                    }
                });
            }

            function updateSpy() {
                if (isClickScrolling) return;

                const sectionRect = section.getBoundingClientRect();
                // Consistent activation line below the fixed 80px header (80px + 40px buffer = 120px)
                const activationLine = 120;

                // Only update when this category section is within the active viewport region
                if (sectionRect.bottom < activationLine || sectionRect.top > window.innerHeight) {
                    return;
                }

                let activeId = null;

                // Heading-based detection:
                // Find the furthest heading that has reached or passed the activation line (heading.top <= activationLine).
                // Any heading below the activation line does NOT activate.
                for (let i = 0; i < contentSections.length; i++) {
                    const sec = contentSections[i];
                    const heading = sec.querySelector('h3') || sec;
                    const rect = heading.getBoundingClientRect();

                    if (rect.top <= activationLine) {
                        activeId = sec.id;
                    }
                }

                // If the category is on screen but no heading has reached the activation line yet,
                // the first heading remains active
                if (!activeId && contentSections.length > 0) {
                    activeId = contentSections[0].id;
                }

                if (activeId) {
                    setActive(activeId);
                }
            }

            // Initialize first item as active
            if (contentSections.length > 0) {
                setActive(contentSections[0].id);
            }

            // Click handler: smooth scroll to heading with proper header offset, no sidebar scrolling
            navLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    const targetId = this.dataset.target || (this.getAttribute('href') || '').split('#')[1];
                    const targetSection = targetId ? document.getElementById(targetId) : null;

                    if (targetSection) {
                        e.preventDefault();
                        isClickScrolling = true;
                        clearTimeout(clickScrollTimer);

                        setActive(targetId);

                        const heading = targetSection.querySelector('h3') || targetSection;
                        const headerOffset = 112; // 80px fixed header + 32px breathing room (scroll-mt-28)
                        const targetTop = heading.getBoundingClientRect().top + window.pageYOffset - headerOffset;

                        window.scrollTo({
                            top: targetTop,
                            behavior: 'smooth'
                        });

                        if (history.pushState) {
                            history.pushState(null, null, '#' + targetId);
                        }

                        clickScrollTimer = setTimeout(function() {
                            isClickScrolling = false;
                            updateSpy();
                        }, 800);
                    }
                });
            });

            sectionControllers.push(updateSpy);
        });

        function updateAll() {
            sectionControllers.forEach(ctrl => ctrl());
        }

        // High performance rAF scroll listener
        let ticking = false;
        window.addEventListener('scroll', function() {
            if (!ticking) {
                window.requestAnimationFrame(function() {
                    updateAll();
                    ticking = false;
                });
                ticking = true;
            }
        }, { passive: true });

        // Window resize & orientation change
        window.addEventListener('resize', updateAll, { passive: true });
        window.addEventListener('orientationchange', updateAll, { passive: true });

        // Initial check
        updateAll();
    });
</script>
@endpush

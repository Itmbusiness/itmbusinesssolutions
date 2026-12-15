// Use at most 17 distinct source frames across the whole journey, including both endpoints.
export function frameAtProgress(progress, frameCount) {
    const steps = Math.min(frameCount - 1, 16);
    const bounded = Math.min(1, Math.max(0, progress));

    return 1 + Math.round(Math.round(bounded * steps) * (frameCount - 1) / steps);
}

function initScrollFrames() {
    const sequence = document.querySelector('[data-scroll-frames]');
    const canvas = sequence?.querySelector('canvas');

    if (!canvas || !('IntersectionObserver' in window)) {
        return;
    }

    const frameCount = Number(sequence.dataset.frameCount);
    const frameTemplate = sequence.dataset.frameTemplate;
    if (!Number.isInteger(frameCount) || frameCount < 2 || !frameTemplate?.endsWith('001.jpg')) {
        return;
    }

    const still = window.matchMedia('(prefers-reduced-motion: reduce), (max-width: 767px)');
    const connection = navigator.connection;
    const lifecycle = new AbortController();
    const options = { signal: lifecycle.signal };
    const frames = new Map();
    const pending = new Set();
    const failed = new Set();
    let context;
    let visible = false;
    let animationFrame = 0;
    let drawnFrame = 0;

    const enabled = () => !lifecycle.signal.aborted && !still.matches && !connection?.saveData;
    const frameUrl = (index) => frameTemplate.replace(/001\.jpg$/, `${String(index).padStart(3, '0')}.jpg`);

    const loadFrame = (index) => {
        if (pending.has(index) || failed.has(index) || pending.size >= 2) {
            return;
        }

        pending.add(index);
        const image = new Image();
        image.decoding = 'async';
        image.onload = () => {
            pending.delete(index);
            if (enabled() && visible) {
                frames.set(index, image);
                if (frames.size > 4) {
                    frames.delete(frames.keys().next().value);
                }
                schedule();
            }
        };
        image.onerror = () => {
            pending.delete(index);
            failed.add(index);
            schedule();
        };
        image.src = frameUrl(index);
    };

    function update() {
        animationFrame = 0;
        if (!enabled() || !visible) {
            return;
        }

        context ??= canvas.getContext('2d');
        const bounds = sequence.getBoundingClientRect();
        if (!context || !bounds.width || !bounds.height) {
            return;
        }

        const progress = (window.innerHeight - bounds.top) / (window.innerHeight + bounds.height);
        const index = frameAtProgress(progress, frameCount);
        if (failed.has(index)) {
            canvas.classList.remove('is-ready');
            drawnFrame = 0;

            return;
        }
        if (!frames.has(index)) {
            loadFrame(index);

            return;
        }
        if (drawnFrame === index) {
            return;
        }

        const image = frames.get(index);
        frames.delete(index);
        frames.set(index, image);

        const ratio = Math.min(window.devicePixelRatio || 1, 1.5, 1920 / bounds.width, 1080 / bounds.height);
        const width = Math.max(1, Math.round(bounds.width * ratio));
        const height = Math.max(1, Math.round(bounds.height * ratio));
        if (canvas.width !== width || canvas.height !== height) {
            canvas.width = width;
            canvas.height = height;
        }

        // Match the still image's cover crop and right-biased focal point.
        const sourceWidth = Math.min(image.naturalWidth, image.naturalHeight * width / height);
        const sourceHeight = Math.min(image.naturalHeight, image.naturalWidth * height / width);
        context.drawImage(image, (image.naturalWidth - sourceWidth) * 0.75, (image.naturalHeight - sourceHeight) * 0.5,
            sourceWidth, sourceHeight, 0, 0, width, height);
        drawnFrame = index;
        canvas.classList.add('is-ready');
    }

    function schedule() {
        if (!animationFrame && enabled() && visible) {
            animationFrame = requestAnimationFrame(update);
        }
    }

    function releaseFrames() {
        cancelAnimationFrame(animationFrame);
        animationFrame = 0;
        frames.clear();
        drawnFrame = 0;
        canvas.classList.remove('is-ready');
        canvas.width = 0;
        canvas.height = 0;
    }

    const observer = new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        if (visible) {
            schedule();
        } else if (drawnFrame || frames.size) {
            releaseFrames();
        }
    }, { rootMargin: '150px 0px' });
    observer.observe(sequence);

    window.addEventListener('scroll', schedule, { ...options, passive: true });
    window.addEventListener('resize', () => {
        drawnFrame = 0;
        schedule();
    }, { ...options, passive: true });
    const preferenceChanged = () => enabled() ? schedule() : releaseFrames();
    still.addEventListener('change', preferenceChanged, options);
    connection?.addEventListener?.('change', preferenceChanged, options);
    window.addEventListener('pagehide', () => {
        lifecycle.abort();
        observer.disconnect();
        releaseFrames();
    }, options);
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initScrollFrames, { once: true });
    } else {
        initScrollFrames();
    }

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            initScrollFrames();
        }
    });
}

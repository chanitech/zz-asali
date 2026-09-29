// Home hero carousel. Progress is driven by requestAnimationFrame so the
// indicator bar and the slide change stay in step through pauses.
export default (count, duration = 6500) => ({
    count,
    duration,
    current: 0,
    progress: 0,
    paused: false,
    reducedMotion: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
    touchX: null,
    lastFrame: null,
    frame: null,

    init() {
        if (this.count < 2) {
            return;
        }

        const tick = (time) => {
            const elapsed = this.lastFrame === null ? 0 : time - this.lastFrame;
            this.lastFrame = time;

            if (! this.paused && ! this.reducedMotion && ! document.hidden) {
                this.progress = Math.min(100, this.progress + (elapsed / this.duration) * 100);

                if (this.progress >= 100) {
                    this.next();
                }
            }

            this.frame = requestAnimationFrame(tick);
        };

        this.frame = requestAnimationFrame(tick);
    },

    destroy() {
        cancelAnimationFrame(this.frame);
    },

    go(index) {
        this.current = (index + this.count) % this.count;
        this.progress = 0;
    },

    next() {
        this.go(this.current + 1);
    },

    prev() {
        this.go(this.current - 1);
    },

    pause() {
        this.paused = true;
    },

    resume() {
        this.paused = false;
    },

    touchStart(event) {
        this.touchX = event.changedTouches[0].clientX;
    },

    touchEnd(event) {
        if (this.touchX === null) {
            return;
        }

        const distance = event.changedTouches[0].clientX - this.touchX;
        this.touchX = null;

        if (Math.abs(distance) > 50) {
            distance < 0 ? this.next() : this.prev();
        }
    },
});

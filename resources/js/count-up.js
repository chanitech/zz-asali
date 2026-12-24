// Counts from zero to a number once it scrolls into view. The page already holds
// the final figure, so it reads correctly without JavaScript or with reduced motion.
export default (target, duration = 1600) => ({
    start() {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        const from = performance.now();
        const format = new Intl.NumberFormat('en-US');

        const tick = (now) => {
            const done = Math.min(1, (now - from) / duration);
            const eased = 1 - (1 - done) ** 3;
            this.$el.textContent = format.format(Math.round(target * eased));

            if (done < 1) {
                requestAnimationFrame(tick);
            }
        };

        requestAnimationFrame(tick);
    },
});

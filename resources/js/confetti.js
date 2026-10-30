/**
 * Requires https://github.com/loonywizard/js-confetti
 * Which is injected via PHP: <code>wp_enqueue_script( CNB_SLUG . '-confetti' );</code>
 *
 * Skipped for anyone who has asked their system for reduced motion.
 */
function cnb_confetti() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return
    }
    const jsConfetti = new JSConfetti()
    jsConfetti.addConfetti()
}

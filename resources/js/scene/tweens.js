// scene-foundation spec: tween scheduler (SCENE-REQ-005, SCENE-REQ-007).
// Pure: no DOM, no three.js, no randomness. Animations are told the server's result first
// and use tweens to play towards it.

/** Longest frame step in seconds; a stalled tab must not make animations jump (SCENE-REQ-005). */
export const MAX_DELTA = 0.05;

/** Progress this close to 1 counts as finished. */
const SNAP = 1e-9;

/** @param {number} dt seconds since the last frame */
export function clampDelta(dt) {
    if (!Number.isFinite(dt) || dt <= 0) {
        return 0;
    }

    return Math.min(dt, MAX_DELTA);
}

export const easeInOut = (u) => (u < 0.5 ? 2 * u * u : 1 - (-2 * u + 2) ** 2 / 2);
export const easeOut = (u) => 1 - (1 - u) ** 3;

/**
 * @param {{ reduced?: boolean }} options reduced: finish every tween on the next frame (prefers-reduced-motion)
 */
export function createTweens({ reduced = false } = {}) {
    const active = new Set();

    return {
        /**
         * Call fn(u) with progress u from 0 to 1 over `duration` seconds, after `delay` seconds.
         * Resolves once, right after fn(1).
         *
         * @param {number} duration
         * @param {(u: number) => void} fn
         * @param {number} delay
         * @returns {Promise<void>}
         */
        tween(duration, fn, delay = 0) {
            return new Promise((resolve) => {
                active.add({
                    elapsed: -Math.max(0, Number(delay) || 0),
                    duration: Math.max(0, Number(duration) || 0),
                    fn,
                    resolve,
                });
            });
        },

        /** @param {number} seconds */
        sleep(seconds) {
            return this.tween(seconds, () => {});
        },

        /** Advance every tween by one frame. @param {number} dt seconds */
        step(dt) {
            const d = clampDelta(dt);
            for (const t of [...active]) {
                let u = 1;
                if (!reduced) {
                    t.elapsed += d;
                    if (t.elapsed < 0) {
                        continue;
                    }
                    u = t.duration === 0 ? 1 : Math.min(1, t.elapsed / t.duration);
                    // Summing frame steps loses a little precision (0.03 × 4 gives 0.1199…); without this
                    // snap a tween that is due would finish one frame late.
                    if (u > 1 - SNAP) {
                        u = 1;
                    }
                }
                t.fn(u);
                if (u >= 1) {
                    active.delete(t);
                    t.resolve();
                }
            }
        },

        get size() {
            return active.size;
        },
    };
}

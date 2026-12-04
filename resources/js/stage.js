// scene-foundation spec: Vite entry that mounts the 3D stage on the home page.
// stick-shake-animation spec: adds the stick cylinder to the stage.
import Alpine from 'alpinejs';
import { createStage } from './scene/stage.js';
import { createStickDraw } from './scene/stickCylinder.js';

/** True when the browser can give us a WebGL context (SCENE-REQ-004). */
export function supportsWebGL() {
    try {
        const canvas = document.createElement('canvas');

        return Boolean(canvas.getContext('webgl2') || canvas.getContext('webgl'));
    } catch {
        return false;
    }
}

// Kept outside Alpine's reactive data: Alpine wraps data in Proxies, which breaks three.js objects (SCENE-REQ-010).
let stage = null;
let draw = null;

/** The mounted stage, or null when WebGL is unavailable. Used by the animation specs. */
export const currentStage = () => stage;
/** The draw animation, or null without WebGL. play() takes the stick from POST /ritual/draw. */
export const currentDraw = () => draw;

Alpine.data('stage', () => ({
    failed: false,

    init() {
        if (!supportsWebGL()) {
            this.failed = true;

            return;
        }
        try {
            stage = createStage(this.$refs.canvas, {
                reducedMotion: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
            });
            draw = createStickDraw(stage);
        } catch (error) {
            console.error('3D stage could not start', error);
            this.failed = true;

            return;
        }
        // SHAKE-REQ-009: only debug builds expose a handle for screenshots and manual checks.
        if (document.body.hasAttribute('data-scene-debug')) {
            window.__oracle = { stage, draw };
        }
    },

    destroy() {
        stage?.dispose();
        stage = null;
        draw = null;
    },
}));

Alpine.start();

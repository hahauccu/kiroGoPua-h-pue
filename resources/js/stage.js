// scene-foundation spec: Vite entry that mounts the 3D stage on the home page.
import Alpine from 'alpinejs';
import { createStage } from './scene/stage.js';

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

/** The mounted stage, or null when WebGL is unavailable. Used by the animation specs. */
export const currentStage = () => stage;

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
        } catch (error) {
            console.error('3D stage could not start', error);
            this.failed = true;
        }
    },

    destroy() {
        stage?.dispose();
        stage = null;
    },
}));

Alpine.start();

// scene-foundation spec: Vite entry that mounts the 3D stage on the home page.
// stick-shake-animation spec: adds the stick cylinder to the stage.
// block-toss-animation and slip-cabinet-animation specs: add the moon blocks and the poem-slip cabinet.
import Alpine from 'alpinejs';
import { createStage } from './scene/stage.js';
import { createMoonBlocks } from './scene/moonBlocks.js';
import { createSlipCabinet } from './scene/slipCabinet.js';
import { createStickDraw } from './scene/stickCylinder.js';
import { registerRitual } from './ritual.js';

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
let toss = null;
let cabinet = null;

/** The mounted stage, or null when WebGL is unavailable. Used by the animation specs. */
export const currentStage = () => stage;
/** The draw animation, or null without WebGL. play() takes the stick from POST /ritual/draw. */
export const currentDraw = () => draw;
/** The moon-block toss, or null without WebGL. play() takes the `throw` from POST /ritual/throw. */
export const currentToss = () => toss;
/** The poem-slip cabinet, or null without WebGL. play() takes the JSON from GET /ritual/fortune. */
export const currentCabinet = () => cabinet;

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
            toss = createMoonBlocks(stage);
            cabinet = createSlipCabinet(stage);
        } catch (error) {
            console.error('3D stage could not start', error);
            this.failed = true;

            return;
        }
        // SHAKE-REQ-009: only debug builds expose a handle for screenshots and manual checks.
        if (document.body.hasAttribute('data-scene-debug')) {
            window.__oracle = { stage, draw, toss, cabinet };
        }
    },

    destroy() {
        stage?.dispose();
        stage = null;
        draw = null;
        toss = null;
        cabinet = null;
    },
}));

// ritual-ui-flow spec: the screens on top of the stage.
registerRitual(Alpine, { draw: currentDraw, toss: currentToss, cabinet: currentCabinet });

Alpine.start();

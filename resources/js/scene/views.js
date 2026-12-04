// scene-foundation spec: camera views and viewport sizing (SCENE-REQ-006, SCENE-REQ-008).
// Pure: plain [x, y, z] arrays, so these run in Node for the property-based tests.
import { CABINET_VIEWS } from './cabinetPlan.js';


/** Below this aspect ratio (portrait phones) the camera pulls back so the scene still fits. */
export const PORTRAIT_ASPECT = 1.3;

/** Highest device pixel ratio we render at; 3x phones would cost more than they show. */
export const MAX_PIXEL_RATIO = 2;

/** Camera position and the point it looks at, tuned in the prototype for a 16:9 screen. */
export const VIEWS = Object.freeze({
    home: { pos: [0, 2.2, 4.2], look: [0, 1.5, -0.9] },
    draw: { pos: [2.1, 2.1, 2.3], look: [0, 1.45, -0.6] },
    throw: { pos: [0, 3.9, 6.4], look: [0, 0.45, 0.5] },
    // stick-shake-animation: close-up of the drawn stick held up to the camera.
    stick: { pos: [0.5, 1.5, 2.3], look: [0.45, 1.45, 1.25] },
    // slip-cabinet-animation: the whole cabinet, then close to its front where the slip stops (CAB-REQ-011).
    cabinet: CABINET_VIEWS.cabinet,
    slip: CABINET_VIEWS.slip,
});

/**
 * Keep the look-at point and direction; on narrow screens move the camera further away.
 *
 * @param {{ pos: number[], look: number[] }} view
 * @param {number} aspect width / height
 */
export function fitView(view, aspect) {
    const safeAspect = Number.isFinite(aspect) && aspect > 0 ? aspect : 1;
    const k = Math.max(1, PORTRAIT_ASPECT / safeAspect);

    return {
        pos: view.look.map((l, i) => l + (view.pos[i] - l) * k),
        look: [...view.look],
    };
}

/**
 * Renderer size for a canvas: never zero, pixel ratio capped (SCENE-REQ-008).
 *
 * @param {number} width CSS pixels
 * @param {number} height CSS pixels
 * @param {number} devicePixelRatio
 */
export function viewport(width, height, devicePixelRatio) {
    const w = Math.max(1, Math.floor(Number(width) || 0));
    const h = Math.max(1, Math.floor(Number(height) || 0));
    const dpr = Number.isFinite(devicePixelRatio) && devicePixelRatio > 0 ? devicePixelRatio : 1;

    return { width: w, height: h, aspect: w / h, pixelRatio: Math.min(dpr, MAX_PIXEL_RATIO) };
}

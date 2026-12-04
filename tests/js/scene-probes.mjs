// Test-only helpers for tests/Feature/Scene/SceneModulesTest.php. They run the real scene
// modules and report what happened; Pest generates the inputs and checks the properties.
import { buildSet, candleIntensity, CANDLE_INTENSITY } from '../../resources/js/scene/set.js';
import { clampDelta, createTweens } from '../../resources/js/scene/tweens.js';
import { fitView, viewport, VIEWS } from '../../resources/js/scene/views.js';

/**
 * @param {{ tweens: { duration: number, delay: number }[], steps: number[], reduced: boolean }[]} cases
 */
export async function simulateTweens(cases) {
    const results = [];
    for (const { tweens: specs, steps, reduced } of cases) {
        const scheduler = createTweens({ reduced });
        const calls = specs.map(() => []);
        const doneAtStep = specs.map(() => null);
        const resolved = specs.map(() => 0);
        let current = -1;

        specs.forEach(({ duration, delay }, i) => {
            scheduler
                .tween(duration, (u) => {
                    calls[i].push(u);
                    if (u === 1) {
                        doneAtStep[i] = current;
                    }
                }, delay)
                .then(() => {
                    resolved[i] += 1;
                });
        });

        const cumulative = [];
        let total = 0;
        steps.forEach((dt, k) => {
            current = k;
            scheduler.step(dt);
            total += clampDelta(dt);
            cumulative.push(total);
        });
        await new Promise((r) => setTimeout(r, 0));

        results.push({ calls, doneAtStep, resolved, cumulative, clamped: steps.map(clampDelta), left: scheduler.size });
    }

    return results;
}

/** @param {number[]} aspects */
export function fitAll(aspects) {
    return aspects.map((aspect) => Object.fromEntries(Object.entries(VIEWS).map(([name, view]) => [name, fitView(view, aspect)])));
}

/** @param {[number, number, number][]} sizes */
export function viewports(sizes) {
    return sizes.map(([w, h, dpr]) => viewport(w, h, dpr));
}

export function describeSet() {
    const set = buildSet();
    const lights = Object.values(set.lights).map((light) => ({ name: light.name, type: light.type, castShadow: light.castShadow }));

    return {
        background: set.scene.background.getHex(),
        fog: { isFog: set.scene.fog.isFog === true, near: set.scene.fog.near, far: set.scene.fog.far },
        children: set.scene.children.map((child) => ({ name: child.name, type: child.type, receiveShadow: child.receiveShadow })),
        lights,
        materials: Object.keys(set.materials),
        candle: { base: CANDLE_INTENSITY, reduced: [0, 0.37, 5].map((t) => candleIntensity(t, true)), moving: [0, 0.37, 5].map((t) => candleIntensity(t, false)) },
    };
}

export const views = VIEWS;

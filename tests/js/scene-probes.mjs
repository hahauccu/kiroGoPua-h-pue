// Test-only helpers for tests/Feature/Scene/SceneModulesTest.php. They run the real scene
// modules and report what happened; Pest generates the inputs and checks the properties.
import { buildSet, candleIntensity, CANDLE_INTENSITY } from '../../resources/js/scene/set.js';
import { clampDelta, createTweens } from '../../resources/js/scene/tweens.js';
import { fitView, viewport, VIEWS } from '../../resources/js/scene/views.js';
import { createShake, isValidStick, OTHER_MAX, planDraw, stickLabel, TIMELINE } from '../../resources/js/scene/stickPlan.js';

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

/** stick-shake-animation: plans for the given numbers, built twice to show they are deterministic. */
export function plans(numbers) {
    return numbers.map((n) => {
        const a = planDraw(n);

        return { plan: { number: a.number, chosenIndex: a.chosenIndex, numbers: a.sticks.map((s) => s.number) }, same: JSON.stringify(a) === JSON.stringify(planDraw(n)) };
    });
}

/** Run the shake over each progress sequence and summarise what every frame looked like. */
export function shakeRuns(cases) {
    return cases.map(({ number, progress }) => {
        const run = () => {
            const plan = planDraw(number);
            const shake = createShake(plan);

            return progress.map((u) => shake.advance(u));
        };
        const frames = run();
        const plan = planDraw(number);
        const others = (f) => f.sticks.filter((_, i) => i !== plan.chosenIndex).map((s) => s.ext);
        const finite = frames.every((f) => [f.rig.axial, f.rig.rx, f.rig.rz, ...f.sticks.flatMap((s) => [s.ext, s.x, s.y, s.z, s.rx, s.ry, s.rz])].every(Number.isFinite));
        const last = frames[frames.length - 1];

        return {
            chosen: frames.map((f) => f.sticks[plan.chosenIndex].ext),
            othersMin: frames.map((f) => Math.min(...others(f))),
            othersMax: frames.map((f) => Math.max(...others(f))),
            finalOverLimit: last.sticks.map((s, i) => (s.ext > OTHER_MAX ? i : null)).filter((i) => i !== null),
            chosenIndex: plan.chosenIndex,
            finite,
            deterministic: JSON.stringify(frames) === JSON.stringify(run()),
        };
    });
}

export function labels() {
    return Array.from({ length: 60 }, (_, i) => stickLabel(i + 1));
}

/** isValidStick() for each candidate, and whether planDraw() accepts its number. */
export function validity(candidates) {
    return candidates.map((stick) => {
        let planned = true;
        try {
            planDraw(stick?.number);
        } catch {
            planned = false;
        }

        return { valid: isValidStick(stick), planned };
    });
}

export const timeline = TIMELINE;

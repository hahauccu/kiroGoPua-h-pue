// Test-only helpers for tests/Feature/Scene/BlockTossTest.php (block-toss-animation spec).
// They run the real modules and report what happened; Pest generates the inputs and checks the properties.
import { buildSet, createMaterials } from '../../resources/js/scene/set.js';
import { createTweens } from '../../resources/js/scene/tweens.js';
import { fitView, VIEWS } from '../../resources/js/scene/views.js';
import { createMoonBlocks } from '../../resources/js/scene/moonBlocks.js';
import {
    classifyThrow,
    domeY,
    faceOf,
    FACES,
    hoverPose,
    isValidThrow,
    lowestPoint,
    MAT,
    OUTCOMES,
    planToss,
    TIMELINE,
    tossPose,
} from '../../resources/js/scene/tossPlan.js';

const FOV = 42;

/** isValidThrow() and whether planToss() accepts each { throw, seq }. */
export function validity(cases) {
    return cases.map(({ throw: t, seq }) => {
        let planned = true;
        try {
            planToss(t, seq);
        } catch {
            planned = false;
        }
        return { valid: isValidThrow(t), planned };
    });
}

/** The 3 × 3 table of classifyThrow(), and the names the front end uses. */
export function classify() {
    return {
        faces: [...FACES],
        outcomes: [...OUTCOMES],
        table: FACES.flatMap((left) => FACES.map((right) => ({ left, right, outcome: classifyThrow(left, right) }))),
    };
}

/** Last frame (progress 1) of each toss. */
export function finals(cases) {
    return cases.map(({ throw: t, seq }) => {
        const plan = planToss(t, seq);
        return plan.blocks.map((b, i) => {
            const { pos, q } = tossPose(plan, i, 1);
            return {
                face: b.face,
                domeY: domeY(q),
                shown: faceOf(q),
                pos,
                clearance: lowestPoint(q, pos) - MAT.y,
                matDistance: Math.hypot(pos[0] - MAT.center[0], pos[2] - MAT.center[2]),
            };
        });
    });
}

/** Poses at arbitrary progress values: finite, unit quaternions, above the mat, repeatable. */
export function flights(cases) {
    return cases.map(({ throw: t, seq, progress }) => {
        const run = () => {
            const plan = planToss(t, seq);
            return progress.map((u) => [0, 1].map((i) => tossPose(plan, i, u)));
        };
        const frames = run();
        const poses = frames.flat();
        return {
            finite: poses.every((p) => [...p.pos, ...p.q].every(Number.isFinite)),
            maxNormError: Math.max(...poses.map((p) => Math.abs(Math.hypot(...p.q) - 1))),
            minClearance: Math.min(...poses.map((p) => lowestPoint(p.q, p.pos) - MAT.y)),
            deterministic: JSON.stringify(frames) === JSON.stringify(run()),
        };
    });
}

function cameraBasis(aspect) {
    const { pos, look } = fitView(VIEWS.throw, aspect);
    const sub = (a, b) => a.map((c, k) => c - b[k]);
    const dot = (a, b) => a[0] * b[0] + a[1] * b[1] + a[2] * b[2];
    const cross = (a, b) => [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]];
    const unit = (a) => a.map((c) => c / Math.hypot(...a));
    const forward = unit(sub(look, pos));
    const right = unit(cross(forward, [0, 1, 0]));
    const up = cross(right, forward);
    const tan = Math.tan(((FOV / 2) * Math.PI) / 180);
    return (p) => {
        const rel = sub(p, pos);
        const depth = dot(rel, forward);
        return [dot(rel, right) / (depth * tan * aspect), dot(rel, up) / (depth * tan)];
    };
}

/** Sampled every 1/200 of progress: apex, turns, highest centre, and the furthest screen coordinate. */
export function projections(cases) {
    const aspects = [16 / 9, 9 / 16];
    const projectors = aspects.map(cameraBasis);
    return cases.map(({ throw: t, seq }) => {
        const plan = planToss(t, seq);
        return plan.blocks.map((b, i) => {
            let maxY = -Infinity;
            const maxNdc = aspects.map(() => 0);
            for (let k = 0; k <= 200; k++) {
                const { pos } = tossPose(plan, i, k / 200);
                maxY = Math.max(maxY, pos[1]);
                projectors.forEach((project, a) => {
                    maxNdc[a] = Math.max(maxNdc[a], ...project(pos).map(Math.abs));
                });
            }
            return { apex: b.apex, turns: b.turns, maxY, maxNdc };
        });
    });
}

/** For each of the 3 × 3 combinations, the closest two landing points among toss numbers 0–19. */
export function variety() {
    return FACES.flatMap((left) =>
        FACES.map((right) => {
            const t = { left, right, outcome: classifyThrow(left, right) };
            const plans = Array.from({ length: 20 }, (_, seq) => planToss(t, seq));
            let closest = Infinity;
            for (let a = 0; a < plans.length; a++) {
                for (let b = a + 1; b < plans.length; b++) {
                    for (const i of [0, 1]) {
                        const p = plans[a].blocks[i].target;
                        const q = plans[b].blocks[i].target;
                        closest = Math.min(closest, Math.hypot(p[0] - q[0], p[2] - q[2]));
                    }
                }
            }
            return { left, right, closest };
        }),
    );
}

export function timeline() {
    const bob = (reduced) => [0, 1].map((i) => [0, 0.4, 1.3, 2.9].map((t) => hoverPose(i, t, reduced).pos[1]));
    return { timeline: TIMELINE, hover: { moving: bob(false), reduced: bob(true) } };
}

/** MAT in tossPlan.js next to the throw-mat that set.js builds. */
export function mat() {
    const set = buildSet();
    return { mat: MAT, set: { position: set.mat.position.toArray(), radius: set.mat.geometry.parameters.radius } };
}

/** A stage without a renderer: real tweens, stepped by hand. */
function fakeStage(reduced) {
    const tweens = createTweens({ reduced });
    const frames = new Set();
    const cameras = [];
    const added = [];
    let elapsed = 0;
    return {
        stage: {
            reducedMotion: reduced,
            materials: createMaterials(),
            add: (...objects) => added.push(...objects),
            tween: (duration, fn, delay = 0) => tweens.tween(duration, fn, delay),
            sleep: (seconds) => tweens.sleep(seconds),
            moveCamera(name, duration = 0.9) {
                cameras.push(name);
                return tweens.tween(duration, () => {});
            },
            onFrame(fn) {
                frames.add(fn);
                return () => frames.delete(fn);
            },
        },
        cameras,
        added,
        async frame(dt) {
            tweens.step(dt);
            elapsed += dt;
            for (const fn of frames) {
                fn(dt, elapsed);
            }
            await new Promise((resolve) => setImmediate(resolve));
        },
    };
}

async function attempt(fn) {
    try {
        await fn();
        return true;
    } catch {
        return false;
    }
}

/**
 * Drive createMoonBlocks() through show → play → reset → play → hide on a fake stage and record what happened.
 *
 * @param {{ throws: object[], reduced: boolean, dt: number }} options
 */
export async function lifecycle({ throws, reduced, dt }) {
    const fake = fakeStage(reduced);
    const toss = createMoonBlocks(fake.stage);
    const report = { added: fake.added.map((o) => o.name), phases: [toss.phase], rejected: {}, plays: [], hoverY: [] };
    const pose = (b) => ({ pos: b.position.toArray(), q: b.quaternion.toArray() });
    const until = async (promise) => {
        let done = false;
        let value;
        promise.then((v) => {
            done = true;
            value = v;
        });
        let n = 0;
        while (!done && n < 2000) {
            await fake.frame(dt);
            n++;
        }
        return { value, frames: n };
    };

    report.rejected.playWhileHidden = !(await attempt(() => toss.play(throws[0])));
    report.rejected.resetWhileHidden = !(await attempt(() => toss.reset()));
    await until(toss.show());
    report.phases.push(toss.phase);
    report.visible = toss.blocks.map((b) => b.visible);
    for (let k = 0; k < 6; k++) {
        await fake.frame(dt);
        report.hoverY.push(toss.blocks[0].position.y);
    }
    const before = toss.blocks.map(pose);
    report.rejected.invalid = !(await attempt(() => toss.play({ left: 'flat', right: 'flat', outcome: 'sheng' })));
    report.unchangedAfterInvalid = JSON.stringify(toss.blocks.map(pose)) === JSON.stringify(before) && toss.phase === 'hover';

    for (const [seq, t] of throws.entries()) {
        const playing = toss.play(t);
        const phaseDuring = toss.phase;
        const rejectedDuring = !(await attempt(() => toss.play(t)));
        const resetDuring = !(await attempt(() => toss.reset()));
        const { value, frames } = await until(playing);
        const plan = planToss(t, seq);
        const expected = [0, 1].map((i) => tossPose(plan, i, 1));
        const actual = toss.blocks.map(pose);
        const matches = actual.every((p, i) => p.pos.every((c, k) => Math.abs(c - expected[i].pos[k]) < 1e-6) && p.q.every((c, k) => Math.abs(c - expected[i].q[k]) < 1e-6));
        const phaseAfter = toss.phase;
        const rejectedAtRest = !(await attempt(() => toss.play(t)));
        const reset = await until(toss.reset());
        report.plays.push({ result: value, frames, seconds: frames * dt, phaseDuring, rejectedDuring, resetDuring, matchesPlan: matches, phaseAfter, rejectedAtRest, resetFrames: reset.frames, phaseAfterReset: toss.phase });
    }
    toss.hide();
    report.phases.push(toss.phase);
    report.hidden = toss.blocks.map((b) => !b.visible);
    report.cameras = fake.cameras;
    return report;
}

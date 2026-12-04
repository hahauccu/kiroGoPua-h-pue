// Test-only helpers for tests/Feature/Scene/SlipCabinetTest.php. They run the real cabinet modules and
// report what happened; Pest generates the inputs and checks the properties.
// simulate() runs slipCabinet.js itself with a stand-in canvas and stage, so play()/reset() are tested for real.
import { createMaterials } from '../../resources/js/scene/set.js';
import { createTweens } from '../../resources/js/scene/tweens.js';
import { VIEWS, fitView } from '../../resources/js/scene/views.js';
import {
    CAB_D,
    CAB_H,
    CAB_W,
    CAB_Y,
    CELL,
    cabinetPose,
    DRAWER_BOX,
    DRAWER_FACE,
    DRAWER_FRONT_DEPTH,
    drawerCell,
    drawerLabel,
    footprint as cabinetFootprint,
    isValidFortune,
    PULL,
    SEGMENTS,
    SLIP_PAPER,
    SLIP_REST,
    SLIP_SIZE,
    slipLayout,
    slipStart,
    START,
    TIMELINE,
    toLocal,
    toWorld,
    TOTAL,
} from '../../resources/js/scene/cabinetPlan.js';

const FOV = 42;

const throws = (fn) => {
    try {
        fn();
        return false;
    } catch {
        return true;
    }
};

/** CAB-REQ-001: which candidates the animation accepts. */
export function validity(candidates) {
    return candidates.map((c) => ({
        valid: isValidFortune(c),
        layoutThrows: throws(() => slipLayout(c)),
        poseThrows: throws(() => cabinetPose(c?.number, 0)),
    }));
}

/** CAB-REQ-003: the drawer cell of every poem number, plus the cabinet's front. */
export function cells() {
    return {
        cabinet: { width: CAB_W, height: CAB_H, depth: CAB_D, y: CAB_Y, face: DRAWER_FACE, cell: CELL, box: DRAWER_BOX, pull: PULL, slip: SLIP_SIZE },
        cells: Array.from({ length: 60 }, (_, i) => {
            const c = drawerCell(i + 1);
            return { ...c, roundTrip: toLocal(c.world) };
        }),
        rejects: [0, 61, 2.5, '3', null].map((n) => throws(() => drawerCell(n))),
    };
}

/** CAB-REQ-004 */
export function labels() {
    return Array.from({ length: 60 }, (_, i) => drawerLabel(i + 1));
}

const dot = (a, b) => a.reduce((s, v, i) => s + v * b[i], 0);
const len = (a) => Math.hypot(...a);
const allFinite = (values) => values.every((v) => Number.isFinite(v));

/** CAB-REQ-005, CAB-REQ-006, CAB-REQ-007: poses along any progress sequence, run twice. */
export function runs(cases) {
    return cases.map(({ number, progress }) => {
        const frames = progress.map((u) => cabinetPose(number, u * TOTAL));
        const again = progress.map((u) => cabinetPose(number, u * TOTAL));
        const expanded = frames.map((f) => {
            const pulls = Array(60).fill(0);
            const glows = Array(60).fill(0);
            pulls[f.drawer.index] = f.drawer.pull;
            glows[f.drawer.index] = f.drawer.glow;
            return { pulls, glows };
        });
        const index = frames[0].drawer.index;
        const last = frames[frames.length - 1].slip;

        return {
            index,
            indices: [...new Set(frames.map((f) => f.drawer.index))],
            pulls: frames.map((f) => f.drawer.pull),
            glows: frames.map((f) => f.drawer.glow),
            othersMax: Math.max(
                ...expanded.map(({ pulls, glows }) => Math.max(...pulls.filter((_, i) => i !== index).map(Math.abs), ...glows.filter((_, i) => i !== index).map(Math.abs))),
            ),
            finite: frames.every((f) => allFinite([f.drawer.pull, f.drawer.glow, ...f.slip.pos, ...f.slip.normal, ...f.slip.top, f.slip.scale])),
            normalLen: frames.map((f) => len(f.slip.normal)),
            topLen: frames.map((f) => len(f.slip.top)),
            dots: frames.map((f) => dot(f.slip.normal, f.slip.top)),
            localZ: frames.map((f) => toLocal(f.slip.pos)[2]),
            localCheck: Math.max(...frames.map((f) => Math.max(...toLocal(f.slip.pos).map((v, i) => Math.abs(v - f.slip.local[i]))))),
            start: slipStart(number),
            cell: drawerCell(number).local,
            last,
            deterministic: JSON.stringify(frames) === JSON.stringify(again),
        };
    });
}

/** CAB-REQ-008, CAB-REQ-002 */
export function layouts(fortunes) {
    return fortunes.map((f) => slipLayout(f));
}

/** CAB-REQ-009 */
export function timeline() {
    return { timeline: TIMELINE, segments: SEGMENTS, start: START, total: TOTAL, rest: SLIP_REST, pull: PULL, views: { cabinet: VIEWS.cabinet, slip: VIEWS.slip } };
}

/** CAB-REQ-010 */
export function footprint() {
    return cabinetFootprint();
}

/** Project world points through a camera at view (pos, look) with a 42° vertical field of view. */
function projector(view, aspect) {
    const f = view.look.map((l, i) => l - view.pos[i]);
    const fl = len(f);
    const fw = f.map((v) => v / fl);
    let r = [fw[1] * 0 - fw[2] * 1, fw[2] * 0 - fw[0] * 0, fw[0] * 1 - fw[1] * 0];
    r = r.map((v) => v / len(r));
    const u = [r[1] * fw[2] - r[2] * fw[1], r[2] * fw[0] - r[0] * fw[2], r[0] * fw[1] - r[1] * fw[0]];
    const t = Math.tan(((FOV / 2) * Math.PI) / 180);

    return (p) => {
        const v = p.map((x, i) => x - view.pos[i]);
        const depth = dot(v, fw);
        return { x: dot(v, r) / (depth * t * aspect), y: dot(v, u) / (depth * t), depth };
    };
}

/** CAB-REQ-011: all drawer faces in the cabinet view, the resting slip in the slip view. */
export function framing(aspects) {
    return aspects.map((aspect) => {
        const cabinetView = fitView(VIEWS.cabinet, aspect);
        const slipView = fitView(VIEWS.slip, aspect);
        const toCabinet = projector(cabinetView, aspect);
        const toSlip = projector(slipView, aspect);
        const h = DRAWER_FACE / 2;
        const drawerCorners = [];
        for (let n = 1; n <= 60; n++) {
            const [x, y, z] = drawerCell(n).local;
            for (const pulled of [0, PULL]) {
                for (const [dx, dy] of [[-h, -h], [h, -h], [h, h], [-h, h]]) {
                    drawerCorners.push(toCabinet(toWorld([x + dx, y + dy, z + DRAWER_FRONT_DEPTH + pulled])));
                }
            }
        }
        const { pos, normal, top, scale } = SLIP_REST;
        const side = [top[1] * normal[2] - top[2] * normal[1], top[2] * normal[0] - top[0] * normal[2], top[0] * normal[1] - top[1] * normal[0]];
        const hw = (SLIP_SIZE.width * scale) / 2;
        const hh = (SLIP_SIZE.height * scale) / 2;
        const slipCorners = [[-1, -1], [1, -1], [1, 1], [-1, 1]].map(([a, b]) =>
            toSlip(pos.map((p, i) => p + a * hw * side[i] + b * hh * top[i])),
        );
        const centre = toSlip(pos);
        const toCamera = slipView.pos.map((p, i) => p - pos[i]);

        return {
            aspect,
            drawers: drawerCorners,
            slip: slipCorners,
            slipCentre: centre,
            facing: dot(normal, toCamera) / len(toCamera),
        };
    });
}

// ---- simulate(): slipCabinet.js with a stand-in DOM and stage ----

function installCanvas() {
    const canvases = [];
    const inert = new Proxy(function () {}, { get: () => inert, apply: () => inert });
    globalThis.document = {
        createElement() {
            const canvas = { width: 0, height: 0, texts: [] };
            const state = {};
            const context = new Proxy(state, {
                get(target, prop) {
                    if (prop === 'fillText') {
                        return (text) => canvas.texts.push(String(text));
                    }
                    return prop in target ? target[prop] : () => inert;
                },
                set(target, prop, value) {
                    target[prop] = value;
                    return true;
                },
            });
            canvas.getContext = () => context;
            canvases.push(canvas);
            return canvas;
        },
    };
    return canvases;
}

function fakeStage(reducedMotion) {
    const tweens = createTweens({ reduced: reducedMotion });
    const cameraMoves = [];
    const added = [];
    const stage = {
        reducedMotion,
        materials: createMaterials(),
        add: (...objects) => added.push(...objects),
        tween: (duration, fn, delay = 0) => tweens.tween(duration, fn, delay),
        sleep: (seconds) => tweens.sleep(seconds),
        moveCamera(name, duration) {
            if (!(name in VIEWS)) {
                throw new Error(`Unknown camera view: ${name}`);
            }
            cameraMoves.push(name);
            return tweens.tween(duration, () => {});
        },
        onFrame: () => () => {},
    };
    return { stage, tweens, cameraMoves, added };
}

/** The mesh's +z axis (the slip's printed side) in world coordinates. */
const frontOf = ({ x, y, z, w }) => [2 * (x * z + w * y), 2 * (y * z - w * x), 1 - 2 * (x * x + y * y)];

/** The mesh's +y axis (the slip's top edge). */
const topOf = ({ x, y, z, w }) => [2 * (x * y - w * z), 1 - 2 * (x * x + z * z), 2 * (y * z + w * x)];

const flush = () => new Promise((resolve) => setImmediate(resolve));

async function settle(promise) {
    let state = 'pending';
    promise.then(
        () => (state = 'resolved'),
        () => (state = 'rejected'),
    );
    await flush();
    return state;
}

/**
 * CAB-REQ-001, CAB-REQ-002, CAB-REQ-004, CAB-REQ-005, CAB-REQ-009, CAB-REQ-012: play two poems with reset in
 * between, try play()/reset() while playing, and feed invalid responses before and after.
 */
export async function simulate({ fortunes, invalid, reduced = false, dt = 1 / 60 }) {
    const canvases = installCanvas();
    const { createSlipCabinet } = await import('../../resources/js/scene/slipCabinet.js');
    const { stage, tweens, cameraMoves, added } = fakeStage(reduced);
    const cabinet = createSlipCabinet(stage);
    const [group, slip] = added;
    const drawers = group.children.filter((c) => c.name.startsWith('drawer-'));
    const drawerTexts = canvases.filter((c) => c.width === 160).map((c) => c.texts.join(''));
    const drawerPositions = drawers.map((d) => ({ name: d.name, pos: d.position.toArray() }));

    const snapshot = () => ({
        phase: cabinet.phase,
        pulls: drawers.map((d) => d.position.z - d.userData.z0),
        glows: drawers.map((d) => d.userData.front.material.emissive.r),
        slip: { visible: slip.visible, pos: slip.position.toArray(), scale: slip.scale.x, normal: frontOf(slip.quaternion), top: topOf(slip.quaternion) },
        opened: cabinet.openedNumber,
        slipNumber: cabinet.slipNumber,
        canvases: canvases.length,
    });

    async function tryInvalid() {
        return Promise.all(
            invalid.map(async (bad) => {
                const before = snapshot();
                const state = await settle(cabinet.play(bad));
                return { state, same: JSON.stringify(before) === JSON.stringify(snapshot()) };
            }),
        );
    }

    async function playOne(fortune) {
        const promise = cabinet.play(fortune);
        let done = false;
        let result = null;
        promise.then((r) => {
            done = true;
            result = r;
        });
        const phases = [];
        let othersMax = 0;
        let steps = 0;
        let busyPlay = null;
        let busyReset = null;
        while (!done && steps < 10_000) {
            tweens.step(dt);
            steps += 1;
            await flush();
            const snap = snapshot();
            if (phases[phases.length - 1] !== snap.phase) {
                phases.push(snap.phase);
            }
            const index = fortune.number - 1;
            othersMax = Math.max(othersMax, ...snap.pulls.filter((_, i) => i !== index).map(Math.abs), ...snap.glows.filter((_, i) => i !== index).map(Math.abs));
            if (steps === 3) {
                busyPlay = await settle(cabinet.play(fortune));
                busyReset = await settle(cabinet.reset());
            }
        }
        const slipCanvas = canvases.filter((c) => c.width === SLIP_PAPER.width && c.height === SLIP_PAPER.height).at(-1);
        const end = cabinetPose(fortune.number, TOTAL);
        const final = snapshot();
        return {
            phases,
            steps,
            result,
            busyPlay,
            busyReset,
            othersMax,
            final,
            expectedEnd: { pos: end.slip.pos, normal: end.slip.normal, top: end.slip.top, scale: end.slip.scale, pull: end.drawer.pull },
            slipTexts: slipCanvas.texts,
            layoutTexts: slipLayout(fortune).glyphs.map((g) => g.ch),
        };
    }

    async function resetNow() {
        const promise = cabinet.reset();
        let done = false;
        promise.then(() => (done = true));
        let steps = 0;
        while (!done && steps < 10_000) {
            tweens.step(dt);
            steps += 1;
            await flush();
        }
        return { steps, after: snapshot() };
    }

    const initial = snapshot();
    const invalidBefore = await tryInvalid();
    const first = await playOne(fortunes[0]);
    const invalidAfter = await tryInvalid();
    const reset = await resetNow();
    const second = await playOne(fortunes[1]);

    return { drawerTexts, drawerPositions, initial, invalidBefore, first, invalidAfter, reset, second, cameraMoves };
}

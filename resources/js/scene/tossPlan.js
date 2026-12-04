// block-toss-animation spec: what the moon-block toss shows, as pure functions.
// No three.js, no DOM, no randomness: every pose follows from the server's throw, the toss
// number on this page and the progress. Quaternions are plain [x, y, z, w] arrays (three.js order).
import { hash01 } from './hash.js';

/** Same values as App\Domain\Ritual\BlockFace (TOSS-REQ-002). */
export const FACES = Object.freeze(['flat', 'round', 'standing']);
/** Same values as App\Domain\Ritual\ThrowOutcome. */
export const OUTCOMES = Object.freeze(['sheng', 'xiao', 'yin', 'li']);

/**
 * Same rule as ThrowOutcome::classify(): any standing block is 立筊, one flat and one round is 聖筊,
 * two flat is 笑筊, two round is 陰筊. Returns null for unknown faces.
 *
 * @param {string} left
 * @param {string} right
 */
export function classifyThrow(left, right) {
    if (!FACES.includes(left) || !FACES.includes(right)) {
        return null;
    }
    if (left === 'standing' || right === 'standing') {
        return 'li';
    }
    if (left !== right) {
        return 'sheng';
    }
    return left === 'flat' ? 'xiao' : 'yin';
}

/** True only for the `throw` object of POST /ritual/throw whose outcome matches its faces (TOSS-REQ-001). */
export function isValidThrow(serverThrow) {
    return (
        serverThrow !== null &&
        typeof serverThrow === 'object' &&
        FACES.includes(serverThrow.left) &&
        FACES.includes(serverThrow.right) &&
        OUTCOMES.includes(serverThrow.outcome) &&
        serverThrow.outcome === classifyThrow(serverThrow.left, serverThrow.right)
    );
}

/**
 * Moon block shape from the prototype: a half ellipsoid (dome = local +Y, flat face = local -Y side at y = 0)
 * bent into a crescent. moonBlocks.js builds the mesh from these same numbers.
 */
export const BLOCK = Object.freeze({ length: 0.62, height: 0.22, width: 0.26, bend: 0.22, segments: 72, rings: 24 });

/** The crescent bend applied to every vertex: z -= BEND·(x/BL)² − BEND/2. */
export function bendZ(x, z) {
    return z - BLOCK.bend * (x / BLOCK.length) ** 2 + BLOCK.bend / 2;
}

/** The red throw mat in set.js (`throw-mat`). */
export const MAT = Object.freeze({ center: Object.freeze([0, 0.002, 0.6]), radius: 1.9, y: 0.002 });

/** Seconds; the same for every outcome (TOSS-REQ-008). */
export const TIMELINE = Object.freeze({
    toss: 2.5, // one block's flight and landing
    rightDelay: 0.07, // the right block leaves the hand a little later
    land: 0.62, // share of the toss spent in the air
    hoverReturn: 0.6, // reset(): back to the hand
    camera: 0.9, // show(): camera to the throw view
});

const AXIS_X = [1, 0, 0];
const AXIS_Y = [0, 1, 0];

// ---- Small quaternion toolkit ([x, y, z, w]) ----

/** @param {number[]} axis unit vector */
export function qAxis(axis, angle) {
    const s = Math.sin(angle / 2);
    return [axis[0] * s, axis[1] * s, axis[2] * s, Math.cos(angle / 2)];
}

/** a · b (b is applied first), like three.js a.multiply(b). */
export function qMul(a, b) {
    const [ax, ay, az, aw] = a;
    const [bx, by, bz, bw] = b;
    return [
        ax * bw + aw * bx + ay * bz - az * by,
        ay * bw + aw * by + az * bx - ax * bz,
        az * bw + aw * bz + ax * by - ay * bx,
        aw * bw - ax * bx - ay * by - az * bz,
    ];
}

export function qNormalize(q) {
    const n = Math.hypot(q[0], q[1], q[2], q[3]);
    return n === 0 ? [0, 0, 0, 1] : q.map((c) => c / n);
}

/** Shortest-path spherical interpolation. */
export function qSlerp(a, b, t) {
    let cos = a[0] * b[0] + a[1] * b[1] + a[2] * b[2] + a[3] * b[3];
    let bb = b;
    if (cos < 0) {
        cos = -cos;
        bb = b.map((c) => -c);
    }
    if (cos > 0.9995) {
        return qNormalize(a.map((c, k) => c + (bb[k] - c) * t));
    }
    const theta = Math.acos(cos);
    const sin = Math.sin(theta);
    const wa = Math.sin((1 - t) * theta) / sin;
    const wb = Math.sin(t * theta) / sin;
    return qNormalize(a.map((c, k) => c * wa + bb[k] * wb));
}

/** Rotate vector v by unit quaternion q. */
export function qRotate(q, v) {
    const [x, y, z, w] = q;
    const tx = 2 * (y * v[2] - z * v[1]);
    const ty = 2 * (z * v[0] - x * v[2]);
    const tz = 2 * (x * v[1] - y * v[0]);
    return [v[0] + w * tx + (y * tz - z * ty), v[1] + w * ty + (z * tx - x * tz), v[2] + w * tz + (x * ty - y * tx)];
}

// ---- Shape samples and contact with the mat ----

/**
 * The vertices of the dome mesh (SphereGeometry(1, 72, 24, 0, 2π, 0, π/2) scaled and bent). The flat face's
 * outline is the dome's rim, so the lowest vertex here is the lowest point of the whole block mesh.
 */
export function blockHull() {
    const points = [[0, BLOCK.height, bendZ(0, 0)]];
    for (let iy = 1; iy <= BLOCK.rings; iy++) {
        const theta = ((iy / BLOCK.rings) * Math.PI) / 2;
        for (let ix = 0; ix < BLOCK.segments; ix++) {
            const phi = (ix / BLOCK.segments) * Math.PI * 2;
            const x = -Math.cos(phi) * Math.sin(theta) * BLOCK.length;
            const y = Math.cos(theta) * BLOCK.height;
            const z = Math.sin(phi) * Math.sin(theta) * BLOCK.width;
            points.push([x, y, bendZ(x, z)]);
        }
    }
    return points;
}

const HULL = Float64Array.from(blockHull().flat());

/** World y of the block's lowest point when it is turned by q and centred at pos (TOSS-REQ-004, TOSS-REQ-005). */
export function lowestPoint(q, pos = [0, 0, 0]) {
    const [x, y, z, w] = q;
    // Second row of the rotation matrix: only the world y of each sample is needed.
    const m10 = 2 * (x * y + w * z);
    const m11 = 1 - 2 * (x * x + z * z);
    const m12 = 2 * (y * z - w * x);
    let min = Infinity;
    for (let k = 0; k < HULL.length; k += 3) {
        const wy = m10 * HULL[k] + m11 * HULL[k + 1] + m12 * HULL[k + 2];
        if (wy < min) {
            min = wy;
        }
    }
    return pos[1] + min;
}

/** Centre height at which a block turned by q rests on the mat. */
export function restHeight(q) {
    return MAT.y - lowestPoint(q);
}

/** World y of the dome direction (local +Y). */
export function domeY(q) {
    return qRotate(q, AXIS_Y)[1];
}

/** Which face a pose shows: round (dome up), flat (flat face up), standing, or null in between. */
export function faceOf(q) {
    const y = domeY(q);
    if (y > 0.9) {
        return 'round';
    }
    if (y < -0.9) {
        return 'flat';
    }
    return Math.abs(y) < 0.2 ? 'standing' : null;
}

// ---- Plan and per-frame pose ----

/** Where the blocks are held before the toss, and how (long side pointing at the camera). */
export const HOVER = Object.freeze([Object.freeze([-0.3, 1.2, 1.7]), Object.freeze([0.3, 1.2, 1.7])]);
export const HOVER_Q = Object.freeze(qAxis(AXIS_Y, Math.PI / 2));
const BOB = 0.04;

/** Orientation for each face before the yaw: round = dome up, flat = turned over, standing = on its edge. */
const BASE_Q = Object.freeze({
    round: [0, 0, 0, 1],
    flat: qAxis(AXIS_X, Math.PI),
    standing: qAxis(AXIS_X, -Math.PI / 2),
});
const ROCK = Object.freeze({ flat: 0.34, standing: 0.05, round: 0.03 });
/** Landing areas: left block on the left, right block on the right (TOSS-REQ-004). */
const LANDING = Object.freeze([
    { x: [-1.05, -0.65], z: [0.35, 0.8] },
    { x: [0.65, 1.05], z: [0.45, 0.9] },
]);
const YAW_MAX = 0.6;
const TILT_MAX = 0.3;
const SLIDE = 0.18;
const APEX = Object.freeze([2.3, 2.7]);

function planBlock(face, i, seq) {
    const a = seq * 16 + i;
    const code = FACES.indexOf(face);
    const h = (k) => hash01(a, code * 16 + k);
    const area = LANDING[i];
    const qT = qMul(qAxis(AXIS_Y, (2 * h(2) - 1) * YAW_MAX), BASE_Q[face]);
    const target = [area.x[0] + (area.x[1] - area.x[0]) * h(0), restHeight(qT), area.z[0] + (area.z[1] - area.z[0]) * h(1)];
    const start = [...HOVER[i]];
    const dx = target[0] - start[0];
    const dz = target[2] - start[2];
    const d = Math.hypot(dx, dz);
    // Lands a little short and slides the rest of the way.
    const land = [target[0] - (SLIDE * dx) / d, target[1], target[2] - (SLIDE * dz) / d];
    const alpha = 2 * Math.PI * h(3);
    const beta = (2 * h(4) - 1) * TILT_MAX;
    return {
        face,
        start,
        startQ: [...HOVER_Q],
        target,
        land,
        qT,
        spinAxis: [Math.cos(beta) * Math.cos(alpha), Math.sin(beta), Math.cos(beta) * Math.sin(alpha)],
        turns: 3 + Math.floor(2 * h(5)),
        apex: APEX[0] + (APEX[1] - APEX[0]) * h(6),
        rock: ROCK[face],
    };
}

/**
 * Everything one toss shows, from the server's throw and this page's toss number (TOSS-REQ-003, TOSS-REQ-007).
 *
 * @param {{ left: string, right: string, outcome: string }} serverThrow the `throw` of POST /ritual/throw
 * @param {number} seq how many tosses this page played before (0 for the first)
 */
export function planToss(serverThrow, seq) {
    if (!isValidThrow(serverThrow)) {
        throw new TypeError('planToss() needs the throw object returned by POST /ritual/throw');
    }
    if (!Number.isSafeInteger(seq) || seq < 0) {
        throw new RangeError('The toss number must be a non-negative integer');
    }
    const { left, right, outcome } = serverThrow;
    return { left, right, outcome, seq, blocks: [planBlock(left, 0, seq), planBlock(right, 1, seq)] };
}

const easeOut = (u) => 1 - (1 - u) ** 3;

/**
 * Pose of block i (0 = left, 1 = right) at progress u of its toss; stateless (TOSS-REQ-005, TOSS-REQ-006).
 *
 * @param {ReturnType<typeof planToss>} plan
 * @param {number} i
 * @param {number} u
 * @returns {{ pos: number[], q: number[] }}
 */
export function tossPose(plan, i, u) {
    const b = plan.blocks[i];
    const t = Number.isFinite(u) ? Math.min(1, Math.max(0, u)) : 0;
    if (t >= 1) {
        return { pos: [...b.target], q: [...b.qT] };
    }
    let pos;
    let q;
    if (t < TIMELINE.land) {
        // In the air: a parabola from the hand whose highest point is exactly the apex, tumbling end over end.
        const s = t / TIMELINE.land;
        const e = 1 - (1 - s) ** 2;
        const r0 = Math.sqrt(b.apex - b.start[1]);
        const r1 = Math.sqrt(b.apex - b.land[1]);
        const top = r0 / (r0 + r1);
        pos = [
            b.start[0] + (b.land[0] - b.start[0]) * s,
            b.apex - (r0 + r1) ** 2 * (s - top) ** 2,
            b.start[2] + (b.land[2] - b.start[2]) * s,
        ];
        q = qNormalize(qMul(qAxis(b.spinAxis, b.turns * Math.PI * 2 * (1 - e)), qSlerp(b.startQ, b.qT, e)));
    } else {
        // On the mat: slide to the target, bounce and rock to a stop.
        const s = (t - TIMELINE.land) / (1 - TIMELINE.land);
        const k = easeOut(Math.min(1, s * 1.6));
        pos = [
            b.land[0] + (b.target[0] - b.land[0]) * k,
            b.target[1] + 0.18 * Math.abs(Math.sin(Math.PI * s * 2.6)) * (1 - s) ** 2.2,
            b.land[2] + (b.target[2] - b.land[2]) * k,
        ];
        q = qNormalize(qMul(b.qT, qAxis(AXIS_X, b.rock * Math.exp(-4 * s) * Math.sin(17 * s) * (1 - s))));
    }
    // Never sink into the mat.
    pos[1] = Math.max(pos[1], restHeight(q));
    return { pos, q };
}

/**
 * Pose of block i held in front of the camera; bobs gently unless motion is reduced (TOSS-REQ-008, TOSS-REQ-009).
 *
 * @param {number} i
 * @param {number} elapsed seconds
 * @param {boolean} reduced
 */
export function hoverPose(i, elapsed, reduced = false) {
    const bob = reduced || !Number.isFinite(elapsed) ? 0 : BOB * Math.sin(2.2 * elapsed + i);
    return { pos: [HOVER[i][0], HOVER[i][1] + bob, HOVER[i][2]], q: [...HOVER_Q] };
}

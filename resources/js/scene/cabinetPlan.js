// slip-cabinet-animation spec: what the cabinet animation shows, as pure functions.
// No three.js, no DOM, no randomness: every pose follows from the server's poem number and the
// progress through the animation, and every character on the slip comes from the server's JSON.
import { stickLabel } from './stickPlan.js';
import { easeInOut, easeOut } from './tweens.js';

export const SLIP_COUNT = 60;

/** Cabinet placement on the floor: left of the altar, turned towards the room (prototype v3). */
export const CABINET = Object.freeze({ x: -2.9, z: -1.4, rotY: 0.62 });
export const COLS = 10;
export const ROWS = 6;
export const CELL = 0.22;
export const CAB_W = COLS * CELL + 0.18;
export const CAB_H = ROWS * CELL + 0.2;
export const CAB_D = 0.46;
export const STAND_H = 0.62;
/** Height of the cabinet body's centre. */
export const CAB_Y = STAND_H + CAB_H / 2;
/** Drawer front panel (square) and its thickness. */
export const DRAWER_FACE = CELL - 0.02;
export const DRAWER_FRONT_DEPTH = 0.03;
/** The open box behind each drawer front. */
export const DRAWER_BOX = Object.freeze({ width: CELL - 0.04, height: CELL - 0.05, depth: 0.36 });
/** How far the chosen drawer is pulled out (CAB-REQ-005). */
export const PULL = 0.3;
/** Outer size of the stand and the crown, which stick out beyond the body. */
export const STAND = Object.freeze({ width: CAB_W + 0.1, depth: CAB_D + 0.08 });
export const CROWN = Object.freeze({ width: CAB_W + 0.16, depth: CAB_D + 0.1, height: 0.12 });
/** The 3D slip: same 600:1180 ratio as the slip canvas. */
export const SLIP_SIZE = Object.freeze({ width: 0.3, height: 0.59 });
export const SLIP_PAPER = Object.freeze({ width: 600, height: 1180 });
/** Fixed text on every slip: the set's name and the temple seal (CAB-REQ-002). */
export const SLIP_TITLE = '六十甲子籤';
export const SLIP_SEAL = '靈籤';

/** Seconds per stage; the same for every poem number (CAB-REQ-009). */
export const TIMELINE = Object.freeze({
    approach: 1.3, // camera to the cabinet
    seek: 0.7, // the drawer glows
    open: 0.7, // the drawer slides out
    lift: 0.6, // the slip rises out of the drawer and turns up
    present: 0.9, // the slip comes to the camera
});

/** Stages in order, the phase name shown while each plays, and the camera view it moves to. */
export const SEGMENTS = Object.freeze([
    Object.freeze({ key: 'approach', phase: 'approaching', view: 'cabinet' }),
    Object.freeze({ key: 'seek', phase: 'seeking', view: null }),
    Object.freeze({ key: 'open', phase: 'opening', view: null }),
    Object.freeze({ key: 'lift', phase: 'lifting', view: null }),
    Object.freeze({ key: 'present', phase: 'presenting', view: 'slip' }),
]);

/** Start time of each stage. */
export const START = Object.freeze(
    SEGMENTS.reduce((acc, { key }, i) => {
        acc[key] = i === 0 ? 0 : acc[SEGMENTS[i - 1].key] + TIMELINE[SEGMENTS[i - 1].key];
        return acc;
    }, {}),
);
export const TOTAL = START.present + TIMELINE.present;

const COS = Math.cos(CABINET.rotY);
const SIN = Math.sin(CABINET.rotY);

/** Cabinet coordinates (+z out of the front) to world coordinates; same as three's rotation.y then position. */
export function toWorld([x, y, z]) {
    return [CABINET.x + x * COS + z * SIN, y, CABINET.z - x * SIN + z * COS];
}

/** World coordinates to cabinet coordinates. */
export function toLocal([x, y, z]) {
    const dx = x - CABINET.x;
    const dz = z - CABINET.z;

    return [dx * COS - dz * SIN, y, dx * SIN + dz * COS];
}

/** Rotate a direction from cabinet to world coordinates (no translation). */
export function dirToWorld([x, y, z]) {
    return [x * COS + z * SIN, y, -x * SIN + z * COS];
}

/** The cabinet front's outward normal in world coordinates. */
export const FRONT_NORMAL = Object.freeze(dirToWorld([0, 0, 1]));

const sub = (a, b) => a.map((v, i) => v - b[i]);
const add = (a, b) => a.map((v, i) => v + b[i]);
const scale = (a, k) => a.map((v) => v * k);
const unit = (a) => scale(a, 1 / Math.hypot(...a));
/** a + (b − a)·e written so that e = 1 gives exactly b. */
const mix = (a, b, e) => a * (1 - e) + b * e;
const mixVec = (a, b, e) => a.map((v, i) => mix(v, b[i], e));

function isPoemNumber(n) {
    return Number.isInteger(n) && n >= 1 && n <= SLIP_COUNT;
}

/**
 * Drawer for poem n: No. 1 top right, counting right to left, then top to bottom (CAB-REQ-003).
 *
 * @param {number} n
 */
export function drawerCell(n) {
    if (!isPoemNumber(n)) {
        throw new RangeError(`Poem number must be an integer from 1 to ${SLIP_COUNT}`);
    }
    const col = (n - 1) % COLS;
    const row = Math.floor((n - 1) / COLS);
    const local = [CAB_W / 2 - 0.09 - (col + 0.5) * CELL, CAB_Y + CAB_H / 2 - 0.1 - (row + 0.5) * CELL, CAB_D / 2 + 0.004];

    return { number: n, col, row, local, world: toWorld(local) };
}

/** Numeral painted on the drawer, e.g. 二十七; same as App\Domain\Ritual\Stick::numeral() (CAB-REQ-004). */
export function drawerLabel(n) {
    if (!isPoemNumber(n)) {
        throw new RangeError(`Poem number must be an integer from 1 to ${SLIP_COUNT}`);
    }
    const label = [...stickLabel(n)];

    return label.slice(1, -1).join('');
}

const chars = (s) => [...s].length;
const isText = (s, min, max) => typeof s === 'string' && chars(s) >= min && chars(s) <= max;

/**
 * Whether a GET /ritual/fortune response has what the slip needs (CAB-REQ-001).
 * Lengths count Unicode characters, not UTF-16 code units.
 */
export function isValidFortune(f) {
    if (f === null || typeof f !== 'object' || Array.isArray(f)) {
        return false;
    }
    const gradeOk = f.grade === null || (typeof f.grade === 'object' && !Array.isArray(f.grade) && isText(f.grade.zh, 1, 2));

    return (
        isPoemNumber(f.number) &&
        isText(f.label, 1, 5) &&
        isText(f.ganzhi, 1, 2) &&
        Array.isArray(f.lines) &&
        f.lines.length === 4 &&
        f.lines.every((line) => isText(line, 1, 7)) &&
        gradeOk
    );
}

/** Camera views in front of the cabinet, on its centre line (merged into VIEWS in views.js). */
const CABINET_EYE = [0, CAB_Y + 0.25, 3.1];
const CABINET_LOOK = [0, CAB_Y, 0];
const SLIP_EYE = [0, CAB_Y + 0.1, CAB_D / 2 + 1.9];
const SLIP_LOOK = [0, CAB_Y, CAB_D / 2];
export const CABINET_VIEWS = Object.freeze({
    cabinet: Object.freeze({ pos: toWorld(CABINET_EYE), look: toWorld(CABINET_LOOK) }),
    slip: Object.freeze({ pos: toWorld(SLIP_EYE), look: toWorld(SLIP_LOOK) }),
});

/** Distance from the slip camera at which the slip stops. */
export const SLIP_DISTANCE = 0.8;
const SLIP_DIR_LOCAL = unit(sub(SLIP_LOOK, SLIP_EYE));
const REST_LOCAL = add(SLIP_EYE, scale(SLIP_DIR_LOCAL, SLIP_DISTANCE));
/** Tilt about the cabinet's x axis at which the slip faces the slip camera. */
const REST_ANGLE = Math.atan2(-SLIP_DIR_LOCAL[2], -SLIP_DIR_LOCAL[1]);
const LIFT_HEIGHT = 0.3;
const SCALE_IN_DRAWER = 0.35;
const SCALE_LIFTED = 0.7;
const SCALE_REST = 0.85;
/** The slip starts this far behind the pulled drawer's front edge, so it lies inside the drawer box. */
const START_INSET = 0.13;

/** The slip lying flat (front up, top into the cabinet) turned by angle about the cabinet's x axis. */
function orientation(angle) {
    const c = Math.cos(angle);
    const s = Math.sin(angle);

    return { normal: dirToWorld([0, c, s]), top: dirToWorld([0, s, -c]) };
}

/** Final pose of the slip, the same for every poem number (CAB-REQ-006). */
export const SLIP_REST = Object.freeze({
    pos: toWorld(REST_LOCAL),
    ...orientation(REST_ANGLE),
    scale: SCALE_REST,
});

const SNAP = 1e-9;
function progress(time, key) {
    const u = (time - START[key]) / TIMELINE[key];
    if (u <= 0) {
        return 0;
    }

    return u > 1 - SNAP ? 1 : u;
}

/**
 * Pose of the chosen drawer and the slip at time t seconds (0 to TOTAL, clamped).
 * Stateless: the same number and time always give the same pose (CAB-REQ-007).
 * Drawers other than the chosen one are always closed and dark (CAB-REQ-005).
 *
 * @param {number} number the server's poem number
 * @param {number} t seconds since the animation started
 */
export function cabinetPose(number, t) {
    const cell = drawerCell(number);
    const time = Math.min(TOTAL, Math.max(0, Number.isFinite(t) ? t : 0));

    // Two soft pulses while seeking, dark again once the drawer opens.
    const uSeek = progress(time, 'seek');
    const glow = uSeek >= 1 ? 0 : 0.5 * Math.sin(2 * Math.PI * uSeek) ** 2;
    const pull = Math.min(PULL, Math.max(0, PULL * easeOut(progress(time, 'open'))));

    const uLift = progress(time, 'lift');
    const uPresent = progress(time, 'present');
    const [x, y, z] = cell.local;
    const start = [x, y + 0.02, z + PULL - START_INSET];
    const up = [x, y + 0.02 + LIFT_HEIGHT, z + PULL - START_INSET];
    // Out of the cabinet first (z eases out quickly), then across and down, so the slip clears the drawer front.
    const lifted = mixVec(start, up, easeOut(uLift));
    const across = easeInOut(uPresent);
    const local = [mix(lifted[0], REST_LOCAL[0], across), mix(lifted[1], REST_LOCAL[1], across), mix(lifted[2], REST_LOCAL[2], easeOut(uPresent))];
    const angle = REST_ANGLE * easeInOut(uLift);
    const size = uPresent > 0 ? mix(SCALE_LIFTED, SCALE_REST, easeInOut(uPresent)) : mix(SCALE_IN_DRAWER, SCALE_LIFTED, uLift * uLift);

    return {
        drawer: { index: number - 1, pull, glow },
        slip: {
            visible: time >= START.lift,
            pos: toWorld(local),
            local,
            ...orientation(angle),
            scale: size,
        },
    };
}

/** Where the slip lies at the start of the lift, in cabinet coordinates (for tests). */
export function slipStart(number) {
    return cabinetPose(number, START.lift).slip.local;
}

/**
 * Ground area of the cabinet with its stand, crown and a pulled drawer, as world (x, z) corners (CAB-REQ-010).
 */
export function footprint() {
    const halfW = Math.max(STAND.width, CROWN.width) / 2;
    const back = -Math.max(STAND.depth, CROWN.depth) / 2;
    const front = Math.max(Math.max(STAND.depth, CROWN.depth) / 2, CAB_D / 2 + 0.004 + DRAWER_FRONT_DEPTH + PULL);
    const local = [
        [-halfW, back],
        [halfW, back],
        [halfW, front],
        [-halfW, front],
    ];

    return {
        local,
        world: local.map(([x, z]) => {
            const [wx, , wz] = toWorld([x, 0, z]);
            return [wx, wz];
        }),
    };
}

/** Grade box and seal on the slip canvas (drawn by slipCabinet.js). */
export const GRADE_BOX = Object.freeze({ x: SLIP_PAPER.width - 98 - 46, y: SLIP_PAPER.height - 330, width: 92, height: 220 });
export const SEAL = Object.freeze({ x: 112, y: SLIP_PAPER.height - 150, size: 104, angle: -0.06 });

/** Vertical text: one glyph per character, centres size × gap apart. */
function column(text, role, x, y, size, gap) {
    return [...text].map((ch, i) => ({ ch, x, y: y + i * size * gap, size, role }));
}

/**
 * Where every character goes on the 600 × 1180 slip canvas, following the prototype's drawSlip (CAB-REQ-008).
 * x and y are the centre of a glyph; a glyph is modelled as a size × size square (CJK glyphs are one em wide).
 * Order: label, ganzhi, the four lines, grade, title, seal.
 *
 * @param {object} fortune GET /ritual/fortune response
 */
export function slipLayout(fortune) {
    if (!isValidFortune(fortune)) {
        throw new TypeError('slipLayout() needs the poem returned by GET /ritual/fortune');
    }
    const { width: W, height: H } = SLIP_PAPER;
    const colR = W - 98;
    const head = 62;
    const headGap = 1.12;
    const glyphs = [
        ...column(fortune.label, 'label', colR, 230, head, headGap),
        ...column(fortune.ganzhi, 'ganzhi', colR, 230 + head * headGap * chars(fortune.label) + 40, head, headGap),
    ];
    fortune.lines.forEach((line, i) => {
        glyphs.push(...column(line, 'line', W - 156 - 58 - i * 96, 250, 84, 1.13));
    });
    if (fortune.grade !== null) {
        const size = 66;
        const n = chars(fortune.grade.zh);
        // Centred in the grade box (y 850 to 1070).
        glyphs.push(...column(fortune.grade.zh, 'grade', colR, GRADE_BOX.y + GRADE_BOX.height / 2 - ((n - 1) * size * 1.12) / 2, size, 1.12));
    }
    [...SLIP_TITLE].forEach((ch, i) => {
        glyphs.push({ ch, x: W / 2 + (i - 2) * 87, y: 101, size: 58, role: 'title' });
    });
    const sealCos = Math.cos(SEAL.angle);
    const sealSin = Math.sin(SEAL.angle);
    [...SLIP_SEAL].forEach((ch, i) => {
        const [ox, oy] = [-1, i === 0 ? -20 : 24];
        glyphs.push({
            ch,
            x: SEAL.x + ox * sealCos - oy * sealSin,
            y: SEAL.y + ox * sealSin + oy * sealCos,
            size: 40,
            role: 'seal',
            angle: SEAL.angle,
        });
    });

    return { width: W, height: H, glyphs };
}

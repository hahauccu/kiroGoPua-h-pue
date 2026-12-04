// stick-shake-animation spec: what the draw animation shows, as pure functions.
// No three.js, no DOM, no randomness: everything follows from the server's stick number.
import { hash01 } from './hash.js';

export const STICK_COUNT = 60;
export const VISIBLE_STICKS = 36;
/** How far the chosen stick has slid out when it slips free (SHAKE-REQ-003). */
export const EXIT_EXTENSION = 1.05;
/** The other sticks rattle out at most this far. */
export const OTHER_MAX = 0.2;

/** Seconds per stage; the same for every stick number (SHAKE-REQ-005). */
export const TIMELINE = Object.freeze({
    gather: 0.8, // turn the cylinder front-on, camera to the draw view
    lift: 0.7, // lift and tilt
    shake: 3.8, // shake along the cylinder's axis
    drop: 1.28, // slip free, fall and clatter (0.28 + 0.55 + 0.45); the cylinder is put down meanwhile
    present: 1.35, // pick it up and show the number (0.25 delay + 1.1)
});

export const SHAKE_HZ = 3.1;
export const TILT = 1.02;
export const LIFT = 0.55;

const DIGITS = ['〇', '一', '二', '三', '四', '五', '六', '七', '八', '九'];

/** Same as App\Domain\Ritual\Stick::label(), e.g. 第二十七首 (SHAKE-REQ-006). */
export function stickLabel(n) {
    const tens = Math.floor(n / 10);
    const ones = n % 10;
    let numeral;
    if (n < 10) {
        numeral = DIGITS[n];
    } else if (n < 20) {
        numeral = '十' + (ones === 0 ? '' : DIGITS[ones]);
    } else {
        numeral = DIGITS[tens] + '十' + (ones === 0 ? '' : DIGITS[ones]);
    }

    return '第' + numeral + '首';
}

export function isValidStick(stick) {
    return (
        stick !== null &&
        typeof stick === 'object' &&
        Number.isInteger(stick.number) &&
        stick.number >= 1 &&
        stick.number <= STICK_COUNT &&
        typeof stick.label === 'string' &&
        stick.label !== ''
    );
}

/** Golden-angle spiral of stick tops inside the cylinder; index CHOSEN_INDEX faces the camera. */
export const LAYOUT = Object.freeze(
    Array.from({ length: VISIBLE_STICKS }, (_, i) => {
        const a = i * Math.PI * (3 - Math.sqrt(5));
        const r = 0.33 * Math.sqrt((i + 0.5) / VISIBLE_STICKS);

        return Object.freeze({ x: r * Math.cos(a), z: r * Math.sin(a), angle: a });
    }),
);

export const CHOSEN_INDEX = LAYOUT.reduce((best, p, i) => (p.z > LAYOUT[best].z ? i : best), 0);

/**
 * Which number each visible stick carries, and how it rattles (SHAKE-REQ-002).
 *
 * @param {number} number the server's stick number
 */
export function planDraw(number) {
    if (!Number.isInteger(number) || number < 1 || number > STICK_COUNT) {
        throw new RangeError(`Stick number must be an integer from 1 to ${STICK_COUNT}`);
    }
    const others = [];
    for (let n = 1; n <= STICK_COUNT; n++) {
        if (n !== number) {
            others.push(n);
        }
    }
    const start = Math.floor(hash01(number, 0) * others.length);
    const decorative = [...others.slice(start), ...others.slice(0, start)];

    let next = 0;
    const sticks = LAYOUT.map((p, i) => ({
        number: i === CHOSEN_INDEX ? number : decorative[next++],
        base: { x: p.x, y: 0.99 + 0.12 * hash01(number, 100 + i), z: p.z },
        rot: { x: p.z * 0.16, y: p.angle, z: -p.x * 0.16 },
        f1: 17 + 12 * hash01(number, 200 + i),
        f2: 23 + 14 * hash01(number, 300 + i),
        p1: 6.3 * hash01(number, 400 + i),
        p2: 6.3 * hash01(number, 500 + i),
    }));

    return { number, chosenIndex: CHOSEN_INDEX, sticks };
}

/**
 * Pose of the cylinder and every stick while shaking, from progress u in [0, 1] (SHAKE-REQ-003, SHAKE-REQ-004).
 * Stateful only in what the previous frame was; feeding the same u sequence gives the same poses.
 *
 * @param {ReturnType<typeof planDraw>} plan
 */
export function createShake(plan) {
    const ext = plan.sticks.map(() => 0);
    let lastU = 0;
    let lastCycle = -1;

    return {
        /** @param {number} u progress of the shake stage */
        advance(u) {
            const progress = Math.min(1, Math.max(lastU, Number.isFinite(u) ? u : 0));
            const t = progress * TIMELINE.shake;
            const dt = (progress - lastU) * TIMELINE.shake;
            lastU = progress;

            const env = Math.min(1, t / 0.4);
            const w = Math.PI * 2 * SHAKE_HZ;
            // Short forward jerk, slower return: shaking along the cylinder's axis.
            const ph = (t * SHAKE_HZ) % 1;
            const jerk = ph < 0.28 ? Math.sin(((ph / 0.28) * Math.PI) / 2) : Math.cos((((ph - 0.28) / 0.72) * Math.PI) / 2);
            const cycle = Math.floor(t * SHAKE_HZ);
            const kick = cycle !== lastCycle;
            lastCycle = cycle;

            const sticks = plan.sticks.map((s, i) => {
                if (i === plan.chosenIndex) {
                    const bump = kick ? 0.02 * hash01(plan.number, 1000 + cycle) : 0;
                    ext[i] = Math.max(ext[i], EXIT_EXTENSION * progress ** 1.7 + bump);
                } else {
                    if (kick) {
                        ext[i] = Math.min(OTHER_MAX, ext[i] + 0.045 * hash01(plan.number * 97 + i, cycle));
                    }
                    ext[i] = Math.max(0, ext[i] - 0.25 * dt);
                }
                const r = 0.006 * env;
                const a = 0.03 * env;

                return {
                    ext: ext[i],
                    x: s.base.x + r * Math.sin(s.f1 * t + s.p1),
                    y: s.base.y + ext[i] + 0.012 * env * Math.max(0, Math.sin(w * t + s.p2)),
                    z: s.base.z + r * Math.sin(s.f2 * t + s.p2),
                    rx: s.rot.x + a * Math.sin(s.f2 * t + s.p1),
                    ry: s.rot.y,
                    rz: s.rot.z + a * Math.sin(s.f1 * t + s.p2),
                };
            });

            return {
                rig: {
                    axial: 0.075 * env * (jerk - 0.5),
                    rx: TILT + 0.035 * env * Math.sin(w * t + 1.2),
                    rz: 0.025 * env * Math.sin(w * 0.5 * t),
                },
                sticks,
            };
        },
    };
}

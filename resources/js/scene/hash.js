// Deterministic "noise" for cosmetic detail (wood grain, how each stick rattles).
// Same inputs, same output: the browser never produces random numbers (SCENE-REQ-009),
// and nothing here decides a result; the server already did.

/**
 * Hash two integers to a number in [0, 1). Based on the lowbias32 integer mix.
 *
 * @param {number} a
 * @param {number} b
 */
export function hash01(a, b = 0) {
    let h = (Math.imul(a | 0, 0x9e3779b1) ^ Math.imul(b | 0, 0x85ebca77)) >>> 0;
    h ^= h >>> 16;
    h = Math.imul(h, 0x7feb352d) >>> 0;
    h ^= h >>> 15;
    h = Math.imul(h, 0x846ca68b) >>> 0;
    h ^= h >>> 16;

    return (h >>> 0) / 4294967296;
}

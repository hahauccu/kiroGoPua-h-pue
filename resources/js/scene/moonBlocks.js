// block-toss-animation spec: the two moon blocks (筊杯) on the stage.
// play(throw) takes the server's throw and plays towards it; it never decides a face itself.
import * as THREE from 'three';
import { BLOCK, bendZ, faceOf, HOVER, hoverPose, isValidThrow, planToss, TIMELINE, tossPose } from './tossPlan.js';
import { easeInOut } from './tweens.js';

function bend(geometry) {
    const p = geometry.attributes.position;
    for (let k = 0; k < p.count; k++) {
        p.setZ(k, bendZ(p.getX(k), p.getZ(k)));
    }
    p.needsUpdate = true;
    geometry.computeVertexNormals();
    return geometry;
}

/** Half ellipsoid bent into a crescent: lacquered dome up (+Y), lighter flat face down. */
function blockGeometries() {
    const { length, height, width, segments, rings } = BLOCK;
    return {
        dome: bend(new THREE.SphereGeometry(1, segments, rings, 0, Math.PI * 2, 0, Math.PI / 2).scale(length, height, width)),
        flat: bend(new THREE.CircleGeometry(1, segments).rotateX(Math.PI / 2).scale(length, 1, width)),
    };
}

/** @param {{ pos: number[], q: number[] }} pose */
function applyPose(block, pose) {
    block.position.set(pose.pos[0], pose.pos[1], pose.pos[2]);
    block.quaternion.set(pose.q[0], pose.q[1], pose.q[2], pose.q[3]);
}

/**
 * @param {ReturnType<import('./stage.js').createStage>} stage
 */
export function createMoonBlocks(stage) {
    const geometries = blockGeometries();
    const blocks = [0, 1].map((i) => {
        const group = new THREE.Group();
        group.name = i === 0 ? 'moon-block-left' : 'moon-block-right';
        for (const [geometry, material] of [[geometries.dome, stage.materials.lacquer], [geometries.flat, stage.materials.lacquerFlat]]) {
            const mesh = new THREE.Mesh(geometry, material);
            mesh.castShadow = true;
            mesh.receiveShadow = true;
            group.add(mesh);
        }
        group.visible = false;
        applyPose(group, hoverPose(i, 0, true));
        return group;
    });
    stage.add(...blocks);

    let phase = 'hidden';
    let busy = false;
    let seq = 0;

    // Held in front of the camera, the blocks bob gently; not under reduced motion (TOSS-REQ-008).
    stage.onFrame((dt, elapsed) => {
        if (phase === 'hover' && !busy) {
            blocks.forEach((b, i) => applyPose(b, hoverPose(i, elapsed, stage.reducedMotion)));
        }
    });

    /** Camera to the throw view, blocks held up in front of it (TOSS-REQ-009). */
    async function show() {
        if (busy) {
            throw new Error('The moon blocks are moving');
        }
        blocks.forEach((b, i) => {
            b.visible = true;
            if (phase !== 'hover') {
                applyPose(b, hoverPose(i, 0, true));
            }
        });
        phase = 'hover';
        await stage.moveCamera('throw', TIMELINE.camera);
    }

    /**
     * Toss both blocks and land them on the server's faces (TOSS-REQ-001, TOSS-REQ-003).
     *
     * @param {{ left: string, right: string, outcome: string }} serverThrow the `throw` of POST /ritual/throw
     */
    async function play(serverThrow) {
        if (!isValidThrow(serverThrow)) {
            throw new TypeError('play() needs the throw object returned by POST /ritual/throw');
        }
        if (phase !== 'hover' || busy) {
            throw new Error('play() needs the moon blocks held up: call show() or reset() first');
        }
        const plan = planToss(serverThrow, seq);
        seq += 1;
        busy = true;
        phase = 'tossing';
        try {
            const tosses = blocks.map((b, i) => {
                // Blend away the hover bob during the first moments so the toss starts where the block is.
                const dy = b.position.y - HOVER[i][1];
                return stage.tween(
                    TIMELINE.toss,
                    (u) => {
                        const pose = tossPose(plan, i, u);
                        pose.pos[1] += dy * Math.max(0, 1 - u / 0.15);
                        applyPose(b, pose);
                    },
                    i === 0 ? 0 : TIMELINE.rightDelay,
                );
            });
            await Promise.all(tosses);
            phase = 'rest';
            return {
                left: plan.left,
                right: plan.right,
                shown: { left: faceOf(blocks[0].quaternion.toArray()), right: faceOf(blocks[1].quaternion.toArray()) },
            };
        } finally {
            busy = false;
        }
    }

    /** Pick the blocks up again so they can be thrown once more, e.g. after 立筊 (TOSS-REQ-009). */
    async function reset() {
        if (busy) {
            throw new Error('The moon blocks are moving');
        }
        if (phase === 'hidden') {
            throw new Error('Call show() first');
        }
        if (phase === 'hover') {
            return;
        }
        busy = true;
        try {
            await Promise.all(
                blocks.map((b, i) => {
                    const p0 = b.position.clone();
                    const q0 = b.quaternion.clone();
                    const to = hoverPose(i, 0, true);
                    const p1 = new THREE.Vector3(...to.pos);
                    const q1 = new THREE.Quaternion(...to.q);
                    return stage.tween(TIMELINE.hoverReturn, (u) => {
                        const e = easeInOut(u);
                        b.position.lerpVectors(p0, p1, e);
                        b.quaternion.slerpQuaternions(q0, q1, e);
                    });
                }),
            );
            phase = 'hover';
        } finally {
            busy = false;
        }
    }

    function hide() {
        if (busy) {
            throw new Error('The moon blocks are moving');
        }
        blocks.forEach((b) => {
            b.visible = false;
        });
        phase = 'hidden';
    }

    return {
        show,
        play,
        reset,
        hide,
        /** hidden, hover, tossing or rest. */
        get phase() {
            return phase;
        },
        /** The two block groups (left, right), for screenshots and the ritual UI. */
        blocks,
    };
}

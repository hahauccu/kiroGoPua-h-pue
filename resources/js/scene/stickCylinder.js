// stick-shake-animation spec: the stick cylinder (籤筒) and its numbered sticks on the stage.
// play(stick) takes the server's stick and plays towards it; it never picks a number itself.
import * as THREE from 'three';
import { hash01 } from './hash.js';
import { createShake, isValidStick, LIFT, planDraw, stickLabel, TILT, TIMELINE } from './stickPlan.js';
import { easeInOut, easeOut } from './tweens.js';

const SERIF = '"Songti TC","Noto Serif TC","PMingLiU",serif';
const STICK_W = 0.05;
const STICK_L = 1.9;
const STICK_T = 0.014;
const RIG_REST = new THREE.Vector3(0, 0.75, -0.9);
const AXIS_X = new THREE.Vector3(1, 0, 0);
const AXIS_Y = new THREE.Vector3(0, 1, 0);
const AXIS_Z = new THREE.Vector3(0, 0, 1);
const qAxis = (axis, angle) => new THREE.Quaternion().setFromAxisAngle(axis, angle);
/** Where the stick lands on the floor, and where it is held up to the camera. */
const FLOOR_REST = { pos: new THREE.Vector3(0.55, STICK_T / 2 + 0.003, 0.35), q: qAxis(AXIS_Y, 0.5).multiply(qAxis(AXIS_X, -Math.PI / 2)) };
const PRESENT = { pos: new THREE.Vector3(0.45, 0.73, 1.25), q: qAxis(AXIS_Z, 0.06) };

function verticalText(g, text, x, y, size, gap) {
    g.font = `bold ${size}px ${SERIF}`;
    g.textAlign = 'center';
    g.textBaseline = 'top';
    [...text].forEach((ch, i) => g.fillText(ch, x, y + i * size * gap));
}

const textureCache = new Map();

/** Bamboo stick with its number painted near the top in red and a red-dipped end. */
function stickTexture(n, label) {
    if (textureCache.has(label)) {
        return textureCache.get(label);
    }
    const c = document.createElement('canvas');
    c.width = 48;
    c.height = 1824;
    const g = c.getContext('2d');
    const grad = g.createLinearGradient(0, 0, 48, 0);
    grad.addColorStop(0, '#c9a463');
    grad.addColorStop(0.5, '#e6c88c');
    grad.addColorStop(1, '#c29a58');
    g.fillStyle = grad;
    g.fillRect(0, 0, 48, 1824);
    for (let i = 0; i < 40; i++) {
        g.fillStyle = `rgba(120,80,30,${0.03 + 0.06 * hash01(n, 600 + i)})`;
        g.fillRect(48 * hash01(n, 700 + i), 0, 1, 1824);
    }
    g.fillStyle = '#9e1712';
    verticalText(g, label, 24, 70, 38, 1.08);
    g.fillStyle = 'rgba(158,23,18,.85)';
    g.fillRect(4, 1824 - 60, 40, 60);
    const texture = new THREE.CanvasTexture(c);
    texture.colorSpace = THREE.SRGBColorSpace;
    texture.anisotropy = 8;
    textureCache.set(label, texture);

    return texture;
}

function buildCylinder(materials) {
    const rig = new THREE.Group();
    rig.name = 'stick-cylinder';
    rig.position.copy(RIG_REST);
    const tube = new THREE.Group();
    tube.position.y = -0.75;
    rig.add(tube);

    const bodyMaterial = materials.lacquer.clone();
    bodyMaterial.side = THREE.DoubleSide;
    const body = new THREE.Mesh(new THREE.CylinderGeometry(0.5, 0.45, 1.5, 56, 1, true), bodyMaterial);
    body.position.y = 0.75;
    body.castShadow = true;
    body.receiveShadow = true;
    tube.add(body);
    const base = new THREE.Mesh(new THREE.CircleGeometry(0.45, 48).rotateX(-Math.PI / 2), materials.lacquer);
    base.position.y = 0.03;
    tube.add(base);
    for (const [r, y, t] of [[0.505, 1.5, 0.035], [0.457, 0.05, 0.03], [0.49, 1.2, 0.015], [0.468, 0.32, 0.015]]) {
        const ring = new THREE.Mesh(new THREE.TorusGeometry(r, t, 12, 72).rotateX(Math.PI / 2), materials.gold);
        ring.position.y = y;
        ring.castShadow = true;
        tube.add(ring);
    }

    const c = document.createElement('canvas');
    c.width = c.height = 256;
    const g = c.getContext('2d');
    g.fillStyle = '#e0b252';
    g.font = `bold 190px ${SERIF}`;
    g.textAlign = 'center';
    g.textBaseline = 'middle';
    g.fillText('籤', 128, 138);
    const labelTexture = new THREE.CanvasTexture(c);
    labelTexture.colorSpace = THREE.SRGBColorSpace;
    const label = new THREE.Mesh(
        new THREE.CylinderGeometry(0.494, 0.494, 0.5, 24, 1, true, -0.5, 1.0),
        new THREE.MeshStandardMaterial({ map: labelTexture, transparent: true, metalness: 0.6, roughness: 0.35 }),
    );
    label.position.y = 0.76;
    tube.add(label);

    return { rig, tube };
}

/**
 * @param {ReturnType<import('./stage.js').createStage>} stage
 */
export function createStickDraw(stage) {
    const { rig, tube } = buildCylinder(stage.materials);
    stage.add(rig);
    const geometry = new THREE.BoxGeometry(STICK_W, STICK_L, STICK_T);
    const meshes = [];
    let plan = null;
    let phase = 'idle';
    let playing = false;

    /** Paint and place the sticks for a plan (the idle cylinder uses the plan for No. 1). */
    function arrange(nextPlan, chosenLabel) {
        plan = nextPlan;
        plan.sticks.forEach((s, i) => {
            let mesh = meshes[i];
            if (!mesh) {
                mesh = new THREE.Mesh(geometry, new THREE.MeshStandardMaterial({ roughness: 0.65 }));
                mesh.castShadow = true;
                meshes.push(mesh);
            }
            if (mesh.parent !== tube) {
                tube.attach(mesh);
            }
            const label = i === plan.chosenIndex ? chosenLabel : stickLabel(s.number);
            mesh.material.map = stickTexture(s.number, label);
            mesh.material.needsUpdate = true;
            mesh.userData.number = s.number;
            mesh.position.set(s.base.x, s.base.y, s.base.z);
            mesh.rotation.set(s.rot.x, s.rot.y, s.rot.z);
        });
        rig.position.copy(RIG_REST);
        rig.rotation.set(0, 0, 0);
    }

    arrange(planDraw(1), stickLabel(1));

    // Idle: the cylinder turns slowly on the home view (SHAKE-REQ-007).
    stage.onFrame((dt) => {
        if (!playing && phase === 'idle' && !stage.reducedMotion) {
            tube.rotation.y += dt * 0.25;
        }
    });

    async function play(stick) {
        if (!isValidStick(stick)) {
            throw new TypeError('play() needs the stick object returned by POST /ritual/draw');
        }
        if (playing) {
            throw new Error('The draw animation is already playing');
        }
        playing = true;
        try {
            arrange(planDraw(stick.number), stick.label);
            const chosen = meshes[plan.chosenIndex];
            const shake = createShake(plan);

            phase = 'gathering';
            const y0 = tube.rotation.y;
            const y1 = Math.ceil(y0 / (Math.PI * 2)) * Math.PI * 2;
            await Promise.all([
                stage.moveCamera('draw', TIMELINE.gather),
                stage.tween(TIMELINE.gather, (u) => {
                    tube.rotation.y = y0 + (y1 - y0) * easeInOut(u);
                }),
            ]);

            phase = 'lifting';
            await stage.tween(TIMELINE.lift, (u) => {
                const e = easeInOut(u);
                rig.position.y = RIG_REST.y + LIFT * e;
                rig.rotation.x = TILT * e;
            });

            phase = 'shaking';
            const axis = new THREE.Vector3(0, Math.cos(TILT), Math.sin(TILT));
            await stage.tween(TIMELINE.shake, (u) => {
                const pose = shake.advance(u);
                rig.position.set(RIG_REST.x, RIG_REST.y + LIFT, RIG_REST.z).addScaledVector(axis, pose.rig.axial);
                rig.rotation.x = pose.rig.rx;
                rig.rotation.z = pose.rig.rz;
                pose.sticks.forEach((p, i) => {
                    meshes[i].position.set(p.x, p.y, p.z);
                    meshes[i].rotation.set(p.rx, p.ry, p.rz);
                });
            });

            // The chosen stick slips free and drops; the cylinder is put down meanwhile.
            phase = 'dropping';
            rig.parent.attach(chosen);
            const p0 = chosen.position.clone();
            const q0 = chosen.quaternion.clone();
            const out = new THREE.Vector3(0, 1, 0).applyQuaternion(rig.getWorldQuaternion(new THREE.Quaternion()));
            const pOut = p0.clone().addScaledVector(out, 0.75);
            const rigPos0 = rig.position.clone();
            const rigRot0 = rig.rotation.x;
            const others = plan.sticks
                .map((s, i) => ({ m: meshes[i], s, y0: meshes[i].position.y }))
                .filter(({ m }) => m !== chosen);
            await Promise.all([
                stage.tween(0.9, (u) => {
                    const e = easeInOut(u);
                    rig.position.lerpVectors(rigPos0, RIG_REST, e);
                    rig.rotation.x = rigRot0 * (1 - e);
                    rig.rotation.z = 0;
                    for (const { m, s, y0 } of others) {
                        m.position.set(s.base.x, s.base.y + (y0 - s.base.y) * (1 - e), s.base.z);
                        m.rotation.set(s.rot.x, s.rot.y, s.rot.z);
                    }
                }),
                (async () => {
                    await stage.tween(0.28, (u) => chosen.position.lerpVectors(p0, pOut, u * u));
                    const pA = chosen.position.clone();
                    await stage.tween(0.55, (u) => {
                        chosen.position.lerpVectors(pA, FLOOR_REST.pos, u);
                        chosen.position.y = pA.y + (FLOOR_REST.pos.y - pA.y) * u * u + 0.25 * u * (1 - u);
                        chosen.quaternion.slerpQuaternions(q0, FLOOR_REST.q, easeOut(u));
                    });
                    await stage.tween(0.45, (u) => {
                        // Clatter: two small bounces.
                        chosen.position.copy(FLOOR_REST.pos);
                        chosen.position.y += 0.06 * Math.abs(Math.sin(u * Math.PI * 2)) * (1 - u);
                        chosen.quaternion.copy(FLOOR_REST.q).multiply(qAxis(AXIS_Y, 0.08 * Math.sin(u * Math.PI * 3) * (1 - u)));
                    });
                })(),
            ]);

            // Pick it up and show the number to the camera.
            phase = 'presenting';
            const s0 = chosen.position.clone();
            const sq0 = chosen.quaternion.clone();
            await Promise.all([
                stage.moveCamera('stick', 1.1),
                stage.tween(
                    1.1,
                    (u) => {
                        const e = easeInOut(u);
                        chosen.position.lerpVectors(s0, PRESENT.pos, e);
                        chosen.position.y += 0.2 * Math.sin(Math.PI * e);
                        chosen.quaternion.slerpQuaternions(sq0, PRESENT.q, e);
                    },
                    0.25,
                ),
            ]);
            phase = 'presented';

            return { number: stick.number, shown: chosen.userData.number };
        } finally {
            playing = false;
        }
    }

    /** Put the stick back and return to the idle cylinder (SHAKE-REQ-008). */
    async function reset() {
        if (playing) {
            throw new Error('Cannot reset while the draw animation is playing');
        }
        arrange(planDraw(1), stickLabel(1));
        phase = 'idle';
        await stage.moveCamera('home', 0.6);
    }

    return {
        play,
        reset,
        get phase() {
            return phase;
        },
        /** The number painted on the stick that is (or will be) drawn. */
        get shownNumber() {
            return plan ? meshes[plan.chosenIndex].userData.number : null;
        },
    };
}

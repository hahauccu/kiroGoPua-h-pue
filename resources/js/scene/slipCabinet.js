// slip-cabinet-animation spec: the poem-slip cabinet (籤詩櫃) with 60 drawers, and the slip that comes out.
// play(fortune) takes the server's GET /ritual/fortune response; the drawer, the timing and every
// character on the slip follow from it. Nothing here picks a number or carries poem text.
import * as THREE from 'three';
import {
    CAB_D,
    CAB_H,
    CAB_W,
    CAB_Y,
    CABINET,
    CROWN,
    cabinetPose,
    DRAWER_BOX,
    DRAWER_FACE,
    DRAWER_FRONT_DEPTH,
    drawerCell,
    drawerLabel,
    GRADE_BOX,
    isValidFortune,
    SEAL,
    SEGMENTS,
    SLIP_COUNT,
    SLIP_SIZE,
    slipLayout,
    STAND,
    STAND_H,
    START,
    TIMELINE,
} from './cabinetPlan.js';
import { hash01 } from './hash.js';

const SERIF = '"Songti TC","Noto Serif TC","PMingLiU",serif';
const INK = '#b01c17';
const PAPER = '#f3d9b0';
/** Text colour per glyph role on the slip. */
const GLYPH_COLOR = { label: INK, ganzhi: INK, grade: INK, line: '#2a1410', title: PAPER, seal: PAPER };

function canvasTexture(canvas) {
    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    texture.anisotropy = 8;

    return texture;
}

/** Dark lacquered drawer front with a paper label and the numeral in red, read top to bottom (CAB-REQ-004). */
function drawerTexture(n) {
    const c = document.createElement('canvas');
    c.width = c.height = 160;
    const g = c.getContext('2d');
    g.fillStyle = '#5a1f12';
    g.fillRect(0, 0, 160, 160);
    g.strokeStyle = 'rgba(0,0,0,.45)';
    g.lineWidth = 6;
    g.strokeRect(6, 6, 148, 148);
    g.fillStyle = '#f1e0b5';
    g.fillRect(44, 18, 72, 100);
    g.fillStyle = '#9e1712';
    const numeral = [...drawerLabel(n)];
    const size = numeral.length === 1 ? 52 : numeral.length === 2 ? 40 : 30;
    g.font = `bold ${size}px ${SERIF}`;
    g.textAlign = 'center';
    g.textBaseline = 'middle';
    numeral.forEach((ch, i) => g.fillText(ch, 80, 68 - (numeral.length - 1) * size * 0.55 + i * size * 1.08));

    return canvasTexture(c);
}

/** Signboard above the cabinet. */
function signTexture() {
    const c = document.createElement('canvas');
    c.width = 1024;
    c.height = 160;
    const g = c.getContext('2d');
    g.fillStyle = '#7a1712';
    g.fillRect(0, 0, 1024, 160);
    g.strokeStyle = '#e0b252';
    g.lineWidth = 8;
    g.strokeRect(8, 8, 1008, 144);
    g.fillStyle = '#e0b252';
    g.font = `bold 96px ${SERIF}`;
    g.textAlign = 'center';
    g.textBaseline = 'middle';
    g.fillText('籤 詩 櫃', 512, 84);

    return canvasTexture(c);
}

/**
 * The printed slip: paper, red double border, title band, header column, grade box and seal.
 * Every character comes from slipLayout(fortune), i.e. from the server's JSON (CAB-REQ-002).
 */
function slipCanvas(fortune) {
    const layout = slipLayout(fortune);
    const { width: W, height: H } = layout;
    const c = document.createElement('canvas');
    c.width = W;
    c.height = H;
    const g = c.getContext('2d');

    // Paper with fibres; the speckle pattern follows from the poem number.
    g.fillStyle = PAPER;
    g.fillRect(0, 0, W, H);
    for (let i = 0; i < 6000; i++) {
        const v = (hash01(fortune.number, 4 * i) - 0.5) * 14;
        g.fillStyle = `rgba(${v > 0 ? 255 : 60},${v > 0 ? 240 : 30},${v > 0 ? 220 : 10},${Math.abs(v) / 255})`;
        g.fillRect(W * hash01(fortune.number, 4 * i + 1), H * hash01(fortune.number, 4 * i + 2), 1 + 2 * hash01(fortune.number, 4 * i + 3), 2);
    }

    g.strokeStyle = INK;
    g.lineWidth = 10;
    g.strokeRect(22, 22, W - 44, H - 44);
    g.lineWidth = 3;
    g.strokeRect(40, 40, W - 80, H - 80);
    g.fillStyle = INK;
    g.fillRect(40, 40, W - 80, 120);
    g.beginPath();
    g.moveTo(W - 156, 160);
    g.lineTo(W - 156, H - 40);
    g.stroke();
    // The grade box stays empty when the poem has no grade.
    g.lineWidth = 4;
    g.strokeRect(GRADE_BOX.x, GRADE_BOX.y, GRADE_BOX.width, GRADE_BOX.height);
    g.save();
    g.translate(SEAL.x, SEAL.y);
    g.rotate(SEAL.angle);
    g.fillStyle = 'rgba(176,28,23,.88)';
    g.fillRect(-SEAL.size / 2, -SEAL.size / 2, SEAL.size, SEAL.size);
    g.restore();

    g.textAlign = 'center';
    g.textBaseline = 'middle';
    for (const glyph of layout.glyphs) {
        g.save();
        g.translate(glyph.x, glyph.y);
        g.rotate(glyph.angle ?? 0);
        g.fillStyle = GLYPH_COLOR[glyph.role];
        g.font = `bold ${glyph.size}px ${SERIF}`;
        g.fillText(glyph.ch, 0, 0);
        g.restore();
    }

    return c;
}

function buildCabinet(materials) {
    const cabinet = new THREE.Group();
    cabinet.name = 'slip-cabinet';
    cabinet.position.set(CABINET.x, 0, CABINET.z);
    cabinet.rotation.y = CABINET.rotY;

    const stand = new THREE.Mesh(new THREE.BoxGeometry(STAND.width, STAND_H, STAND.depth), materials.woodDark);
    stand.position.y = STAND_H / 2;
    const body = new THREE.Mesh(new THREE.BoxGeometry(CAB_W, CAB_H, CAB_D), materials.wood);
    body.position.y = CAB_Y;
    const crown = new THREE.Mesh(new THREE.BoxGeometry(CROWN.width, CROWN.height, CROWN.depth), materials.woodDark);
    crown.position.y = CAB_Y + CAB_H / 2 + CROWN.height / 2;
    for (const mesh of [stand, body, crown]) {
        mesh.castShadow = true;
        mesh.receiveShadow = true;
        cabinet.add(mesh);
    }
    const sign = new THREE.Mesh(new THREE.PlaneGeometry(1.3, 0.2), new THREE.MeshStandardMaterial({ map: signTexture(), roughness: 0.5 }));
    sign.position.set(0, CAB_Y + CAB_H / 2 + 0.24, CAB_D / 2 - 0.02);
    cabinet.add(sign);

    const frontGeometry = new THREE.BoxGeometry(DRAWER_FACE, DRAWER_FACE, DRAWER_FRONT_DEPTH);
    const boxGeometry = new THREE.BoxGeometry(DRAWER_BOX.width, DRAWER_BOX.height, DRAWER_BOX.depth);
    const knobGeometry = new THREE.SphereGeometry(0.016, 12, 8);
    const drawers = [];
    for (let n = 1; n <= SLIP_COUNT; n++) {
        const cell = drawerCell(n);
        const drawer = new THREE.Group();
        drawer.name = `drawer-${n}`;
        drawer.position.set(...cell.local);
        const front = new THREE.Mesh(frontGeometry, new THREE.MeshStandardMaterial({ map: drawerTexture(n), roughness: 0.6, emissive: 0x000000 }));
        front.position.z = DRAWER_FRONT_DEPTH / 2;
        front.castShadow = true;
        const inner = new THREE.Mesh(boxGeometry, materials.wood);
        inner.position.z = -DRAWER_BOX.depth / 2;
        const knob = new THREE.Mesh(knobGeometry, materials.gold);
        knob.position.set(0, -0.07, 0.04);
        drawer.add(front, inner, knob);
        drawer.userData = { number: n, front, z0: cell.local[2] };
        cabinet.add(drawer);
        drawers.push(drawer);
    }

    const slip = new THREE.Mesh(
        new THREE.PlaneGeometry(SLIP_SIZE.width, SLIP_SIZE.height),
        new THREE.MeshStandardMaterial({ roughness: 0.85, side: THREE.DoubleSide }),
    );
    slip.name = 'poem-slip';
    slip.visible = false;
    slip.castShadow = true;

    return { cabinet, drawers, slip };
}

/**
 * @param {ReturnType<import('./stage.js').createStage>} stage
 */
export function createSlipCabinet(stage) {
    const { cabinet, drawers, slip } = buildCabinet(stage.materials);
    stage.add(cabinet, slip);
    const basis = new THREE.Matrix4();
    const xAxis = new THREE.Vector3();
    const top = new THREE.Vector3();
    const normal = new THREE.Vector3();
    let phase = 'idle';
    let playing = false;
    let slipNumber = null;

    /** Show one frame of cabinetPose(); every drawer but the chosen one stays shut and dark (CAB-REQ-005). */
    function apply(pose) {
        drawers.forEach((drawer, i) => {
            const chosen = pose !== null && i === pose.drawer.index;
            const glow = chosen ? pose.drawer.glow : 0;
            drawer.position.z = drawer.userData.z0 + (chosen ? pose.drawer.pull : 0);
            drawer.userData.front.material.emissive.setRGB(glow, glow * 0.5, 0);
        });
        if (pose === null) {
            slip.visible = false;
            return;
        }
        const s = pose.slip;
        slip.visible = s.visible;
        slip.position.set(...s.pos);
        // PlaneGeometry faces +z with +y up: +z is the slip's front, +y its top edge.
        normal.set(...s.normal);
        top.set(...s.top);
        xAxis.crossVectors(top, normal);
        slip.quaternion.setFromRotationMatrix(basis.makeBasis(xAxis, top, normal));
        slip.scale.setScalar(s.scale);
    }

    function paintSlip(fortune) {
        const material = slip.material;
        material.map?.dispose();
        material.map = canvasTexture(slipCanvas(fortune));
        material.needsUpdate = true;
        slipNumber = fortune.number;
    }

    /** Number of the drawer that is pulled out, or null when all are shut. */
    function openedNumber() {
        const open = drawers.find((d) => d.position.z > d.userData.z0 + 1e-9);
        return open ? open.userData.number : null;
    }

    async function play(fortune) {
        if (playing) {
            throw new Error('The cabinet animation is already playing');
        }
        // Check before touching anything, so a bad response leaves the cabinet as it was (CAB-REQ-001).
        if (!isValidFortune(fortune)) {
            throw new TypeError('play() needs the poem returned by GET /ritual/fortune');
        }
        playing = true;
        try {
            const number = fortune.number;
            paintSlip(fortune);
            apply(cabinetPose(number, 0));
            for (const { key, phase: name, view } of SEGMENTS) {
                phase = name;
                const t0 = START[key];
                const length = TIMELINE[key];
                await Promise.all([
                    view === null ? null : stage.moveCamera(view, length),
                    stage.tween(length, (u) => apply(cabinetPose(number, t0 + u * length))),
                ]);
            }
            phase = 'presented';

            return { number, opened: openedNumber() };
        } finally {
            playing = false;
        }
    }

    /** Shut the drawers, put the slip away and return to the home view (CAB-REQ-012). */
    async function reset() {
        if (playing) {
            throw new Error('Cannot reset while the cabinet animation is playing');
        }
        apply(null);
        phase = 'idle';
        await stage.moveCamera('home', 0.6);
    }

    return {
        play,
        reset,
        get phase() {
            return phase;
        },
        /** Drawer that is pulled out, for screenshots and manual checks. */
        get openedNumber() {
            return openedNumber();
        },
        /** Poem number whose slip was painted last. */
        get slipNumber() {
            return slipNumber;
        },
    };
}

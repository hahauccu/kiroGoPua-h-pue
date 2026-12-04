// scene-foundation spec: the temple floor every later animation shares (SCENE-REQ-003).
// No renderer here, so the scene can be built and inspected in Node.
import * as THREE from 'three';

export const BACKGROUND = 0x1c0f0b;
export const CANDLE_INTENSITY = 14;

/** Shared materials for the stick cylinder, moon blocks and cabinet (specs 14–16). */
export function createMaterials() {
    return {
        lacquer: new THREE.MeshStandardMaterial({ color: 0xb3261e, roughness: 0.3, metalness: 0.05 }),
        lacquerFlat: new THREE.MeshStandardMaterial({ color: 0xcf4b3f, roughness: 0.6 }),
        gold: new THREE.MeshStandardMaterial({ color: 0xe0b252, roughness: 0.3, metalness: 0.9 }),
        wood: new THREE.MeshStandardMaterial({ color: 0x4a1a10, roughness: 0.55 }),
        woodDark: new THREE.MeshStandardMaterial({ color: 0x2c0f09, roughness: 0.7 }),
    };
}

export function buildSet() {
    const scene = new THREE.Scene();
    scene.background = new THREE.Color(BACKGROUND);
    scene.fog = new THREE.Fog(BACKGROUND, 8, 18);

    const hemisphere = new THREE.HemisphereLight(0xffd9a8, 0x2a1008, 0.8);
    hemisphere.name = 'hemisphere';
    scene.add(hemisphere);

    const key = new THREE.DirectionalLight(0xfff1dd, 2.6);
    key.name = 'key';
    key.position.set(2.5, 7, 4);
    key.castShadow = true;
    key.shadow.mapSize.set(2048, 2048);
    Object.assign(key.shadow.camera, { left: -5, right: 5, top: 5, bottom: -5, near: 0.5, far: 25 });
    key.shadow.bias = -0.0005;
    scene.add(key);

    const candle = new THREE.PointLight(0xff8a3d, CANDLE_INTENSITY, 9, 2);
    candle.name = 'candle';
    candle.position.set(-2, 1.8, 1.4);
    scene.add(candle);

    const floor = new THREE.Mesh(
        new THREE.PlaneGeometry(40, 40).rotateX(-Math.PI / 2),
        new THREE.MeshStandardMaterial({ color: 0x3a2418, roughness: 0.9 }),
    );
    floor.name = 'floor';
    floor.receiveShadow = true;
    scene.add(floor);

    // Red mat where the moon blocks land (block-toss-animation spec).
    const mat = new THREE.Mesh(
        new THREE.CircleGeometry(1.9, 64).rotateX(-Math.PI / 2),
        new THREE.MeshStandardMaterial({ color: 0x5a1410, roughness: 0.8 }),
    );
    mat.name = 'throw-mat';
    mat.position.set(0, 0.002, 0.6);
    mat.receiveShadow = true;
    scene.add(mat);

    return { scene, lights: { hemisphere, key, candle }, floor, mat, materials: createMaterials() };
}

/** Candle flicker from elapsed seconds; steady when motion is reduced (SCENE-REQ-007). */
export function candleIntensity(elapsed, reduced) {
    if (reduced) {
        return CANDLE_INTENSITY;
    }

    return CANDLE_INTENSITY + Math.sin(elapsed * 9) * 0.8 + Math.sin(elapsed * 23) * 0.5;
}

// scene-foundation spec: the WebGL stage (SCENE-REQ-003, SCENE-REQ-007, SCENE-REQ-008, SCENE-REQ-010).
// Specs 14–16 add the stick cylinder, moon blocks and cabinet through this interface.
import * as THREE from 'three';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { buildSet, candleIntensity } from './set.js';
import { clampDelta, createTweens, easeInOut } from './tweens.js';
import { VIEWS, fitView, viewport } from './views.js';

/**
 * @param {HTMLCanvasElement} canvas
 * @param {{ reducedMotion?: boolean }} options
 */
export function createStage(canvas, { reducedMotion = false } = {}) {
    const renderer = new THREE.WebGLRenderer({ canvas, antialias: true });
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFShadowMap;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;

    const { scene, lights, materials } = buildSet();
    const pmrem = new THREE.PMREMGenerator(renderer);
    const environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
    scene.environment = environment;
    scene.environmentIntensity = 0.35;

    const camera = new THREE.PerspectiveCamera(42, 1, 0.05, 60);
    const look = new THREE.Vector3();
    const tweens = createTweens({ reduced: reducedMotion });
    const frameCallbacks = new Set();
    let viewName = 'home';

    function applyView(fitted) {
        camera.position.set(...fitted.pos);
        look.set(...fitted.look);
        camera.lookAt(look);
    }

    function resize() {
        const size = viewport(canvas.clientWidth, canvas.clientHeight, window.devicePixelRatio);
        renderer.setPixelRatio(size.pixelRatio);
        renderer.setSize(size.width, size.height, false);
        camera.aspect = size.aspect;
        camera.updateProjectionMatrix();
        applyView(fitView(VIEWS[viewName], camera.aspect));
    }

    /**
     * Move the camera to a named view; resolves when it arrives.
     *
     * @param {keyof VIEWS} name
     * @param {number} duration seconds
     */
    function moveCamera(name, duration = 0.9) {
        if (!(name in VIEWS)) {
            throw new Error(`Unknown camera view: ${name}`);
        }
        viewName = name;
        const target = fitView(VIEWS[name], camera.aspect);
        const fromPos = camera.position.clone();
        const fromLook = look.clone();
        const toPos = new THREE.Vector3(...target.pos);
        const toLook = new THREE.Vector3(...target.look);

        return tweens.tween(duration, (u) => {
            const e = easeInOut(u);
            camera.position.lerpVectors(fromPos, toPos, e);
            look.lerpVectors(fromLook, toLook, e);
            camera.lookAt(look);
        });
    }

    let last = null;
    let elapsed = 0;
    renderer.setAnimationLoop((time) => {
        const dt = last === null ? 0 : clampDelta((time - last) / 1000);
        last = time;
        elapsed += dt;
        tweens.step(dt);
        for (const fn of frameCallbacks) {
            fn(dt, elapsed);
        }
        lights.candle.intensity = candleIntensity(elapsed, reducedMotion);
        renderer.render(scene, camera);
        if (canvas.dataset.stageReady !== 'true') {
            canvas.dataset.stageReady = 'true';
        }
    });

    window.addEventListener('resize', resize);
    resize();

    return {
        reducedMotion,
        camera,
        materials,
        /** @param {...THREE.Object3D} objects */
        add: (...objects) => scene.add(...objects),
        tween: (duration, fn, delay = 0) => tweens.tween(duration, fn, delay),
        sleep: (seconds) => tweens.sleep(seconds),
        moveCamera,
        /** Run fn(dt, elapsed) every frame; returns a function that stops it. */
        onFrame(fn) {
            frameCallbacks.add(fn);

            return () => frameCallbacks.delete(fn);
        },
        dispose() {
            renderer.setAnimationLoop(null);
            window.removeEventListener('resize', resize);
            frameCallbacks.clear();
            environment.dispose();
            pmrem.dispose();
            renderer.dispose();
        },
    };
}

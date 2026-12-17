import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

/* ---------------------------------------------------------------------------
 * Ukuran dan warna (warna mengikuti logo SmartKos)
 * ------------------------------------------------------------------------- */
const ROOM_W = 4.4;
const ROOM_D = 5;
const ROOM_H = 3;
const GAP = 0.16;
const WALL = 0.14;
const FLOOR_STEP = 3.5;
const CORRIDOR = 1.7;
const DOOR_W = 1.0;
const DOOR_H = 2.15;
const DOOR_X = ROOM_W / 2 - 1.15;
const DOOR_OPEN = 1.45;
const EYE = 1.6;
const GROUND_Y = -0.42;

const C = {
    navy: 0x0b3a82,
    blue: 0x1553b8,
    cyan: 0x0a9fdc,
    green: 0x1fa971,
    orange: 0xf59e0b,
    wood: 0xc79a6b,
    woodDark: 0x8b5e3c,
    white: 0xf7fafc,
    sky: 0xe6f1fc,
};

const floorY = (floor) => (floor - 1) * FLOOR_STEP;
const slotX = (slot) => (slot - 1) * (ROOM_W + GAP);
const lerp = (a, b, t) => a + (b - a) * t;
const clamp = (v, min, max) => Math.min(max, Math.max(min, v));
const easeInOut = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);

function toHex(value, fallback) {
    return typeof value === 'string' && /^#?[0-9a-f]{6}$/i.test(value) ? parseInt(value.replace('#', ''), 16) : fallback;
}

/* ---------------------------------------------------------------------------
 * Helper pembuat objek
 * ------------------------------------------------------------------------- */
function box(w, h, d, color, opts = {}) {
    return new THREE.Mesh(
        new THREE.BoxGeometry(w, h, d),
        new THREE.MeshStandardMaterial({
            color,
            roughness: opts.roughness ?? 0.85,
            metalness: opts.metalness ?? 0,
            emissive: opts.emissive ?? 0x000000,
            emissiveIntensity: opts.emissiveIntensity ?? 1,
            transparent: opts.opacity !== undefined,
            opacity: opts.opacity ?? 1,
        }),
    );
}

function cylinder(rTop, rBottom, h, color, segments = 24, opts = {}) {
    return new THREE.Mesh(
        new THREE.CylinderGeometry(rTop, rBottom, h, segments),
        new THREE.MeshStandardMaterial({ color, roughness: opts.roughness ?? 0.85, emissive: opts.emissive ?? 0x000000 }),
    );
}

function put(parent, mesh, x, y, z) {
    mesh.position.set(x, y, z);
    parent.add(mesh);

    return mesh;
}

function canvasTexture(width, height, draw) {
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    draw(canvas.getContext('2d'), width, height);

    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    texture.anisotropy = 4;

    return texture;
}

function textTexture(lines, { bg = '#0b3a82', width = 512, height = 192 } = {}) {
    return canvasTexture(width, height, (ctx, w, h) => {
        ctx.fillStyle = bg;
        ctx.fillRect(0, 0, w, h);
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';

        const total = lines.length;
        lines.forEach((line, index) => {
            ctx.fillStyle = line.color || '#ffffff';
            ctx.font = `${line.weight || 700} ${line.size || 64}px sans-serif`;
            ctx.fillText(line.text, w / 2, (h / (total + 1)) * (index + 1));
        });
    });
}

function gradientTexture(stops, text) {
    return canvasTexture(256, 256, (ctx, w, h) => {
        const gradient = ctx.createLinearGradient(0, 0, w, h);
        stops.forEach(([offset, color]) => gradient.addColorStop(offset, color));
        ctx.fillStyle = gradient;
        ctx.fillRect(0, 0, w, h);

        if (text) {
            ctx.fillStyle = 'rgba(255,255,255,0.92)';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.font = '700 64px sans-serif';
            ctx.fillText(text, w / 2, h / 2);
        }
    });
}

function plane(w, h, texture) {
    return new THREE.Mesh(
        new THREE.PlaneGeometry(w, h),
        new THREE.MeshBasicMaterial({ map: texture, toneMapped: false }),
    );
}

/* ---------------------------------------------------------------------------
 * Satu kamar: cangkang, isi ruangan, pintu, lampu, dan kotak klik
 * ------------------------------------------------------------------------- */
function buildRoom(room, index) {
    const accents = [0x2674c5, 0x459dba, 0x245eac, 0x238b9a];
    const accent = accents[index % accents.length];
    const wallColor = toHex(room.color, 0xe8f1fb);
    const has = (key) => Array.isArray(room.facilities) && room.facilities.includes(key);
    const occupied = room.status === 'terisi';

    const group = new THREE.Group();
    group.position.set(slotX(room.slot ?? 0), floorY(room.floor ?? 1), 0);

    const innerX = ROOM_W / 2 - WALL;
    const innerZ = ROOM_D / 2 - WALL;

    // Cangkang ruangan
    const floorMesh = put(group, box(ROOM_W, 0.12, ROOM_D, 0xc9b393, { roughness: 0.7 }), 0, -0.06, 0);
    for (let x = -ROOM_W / 2 + .55; x < ROOM_W / 2; x += .55) {
        put(group, box(.012, .004, ROOM_D - .28, 0xa9977c), x, .002, 0);
    }
    put(group, box(ROOM_W, ROOM_H, WALL, wallColor), 0, ROOM_H / 2, -ROOM_D / 2 + WALL / 2);
    const leftWall = put(group, box(WALL, ROOM_H, ROOM_D, wallColor), -ROOM_W / 2 + WALL / 2, ROOM_H / 2, 0);
    const rightWall = put(group, box(WALL, ROOM_H, ROOM_D, wallColor), ROOM_W / 2 - WALL / 2, ROOM_H / 2, 0);
    const cutWalls = [leftWall,rightWall];
    put(group, box(ROOM_W - WALL * 2, 0.08, 0.05, 0xffffff), 0, 0.04, -innerZ + 0.03);

    const ceiling = put(group, box(ROOM_W, 0.12, ROOM_D, 0xfdfdfd), 0, ROOM_H + 0.06, 0);
    ceiling.visible = false;

    // Papan nama di bagian depan (terlihat dari tampak gedung)
    const beam = new THREE.Group();
    put(beam, box(ROOM_W, 0.5, 0.12, C.navy), 0, ROOM_H - 0.25, ROOM_D / 2);
    const dimmed = room.match === false;
    const signTexture = textTexture(
        [
            { text: room.name, size: 70 },
            dimmed
                ? { text: 'Tidak sesuai filter', size: 36, color: '#e2e8f0' }
                : { text: occupied ? 'Terisi' : 'Tersedia', size: 46, color: occupied ? '#fecaca' : '#bbf7d0' },
        ],
        { bg: dimmed ? '#64748b' : occupied ? '#0b2a5e' : '#0b3a82', width: 512, height: 192 },
    );
    put(beam, plane(1.9, 0.46, signTexture), 0, ROOM_H - 0.25, ROOM_D / 2 + 0.07);
    group.add(beam);

    // Dinding depan dengan pintu (muncul saat masuk kamar)
    const front = new THREE.Group();
    front.visible = false;
    const frontZ = ROOM_D / 2 - WALL / 2;
    const openLeft = DOOR_X - (DOOR_W + 0.1) / 2;
    const openRight = DOOR_X + (DOOR_W + 0.1) / 2;
    put(front, box(openLeft + ROOM_W / 2, ROOM_H, WALL, wallColor), (openLeft - ROOM_W / 2) / 2, ROOM_H / 2, frontZ);
    put(front, box(ROOM_W / 2 - openRight, ROOM_H, WALL, wallColor), (openRight + ROOM_W / 2) / 2, ROOM_H / 2, frontZ);
    put(front, box(openRight - openLeft, ROOM_H - 2.2, WALL, wallColor), DOOR_X, 2.2 + (ROOM_H - 2.2) / 2, frontZ);
    group.add(front);

    const door = new THREE.Group();
    door.position.set(DOOR_X - DOOR_W / 2, 0, frontZ);
    put(door, box(DOOR_W, DOOR_H, 0.05, accent, { roughness: 0.6 }), DOOR_W / 2, DOOR_H / 2, 0);
    put(door, new THREE.Mesh(new THREE.SphereGeometry(0.045, 12, 12), new THREE.MeshStandardMaterial({ color: 0xf5d68a, metalness: 0.6, roughness: 0.3 })), DOOR_W - 0.12, 1.0, 0.05);
    front.add(door);

    // Tempat tidur (kepala di dinding belakang, sisi kiri)
    const bedX = -innerX + 0.82;
    const bedZ = -innerZ + 1.03;
    if (has('kasur')) {
    put(group, box(1.6, 0.3, 2.1, C.woodDark), bedX, 0.15, bedZ);
    put(group, box(1.5, 0.22, 2.0, 0xeaf2fb), bedX, 0.41, bedZ);
    put(group, box(1.52, 0.06, 1.2, accent), bedX, 0.55, bedZ + 0.4);
    put(group, box(0.55, 0.12, 0.32, 0xffffff), bedX - 0.38, 0.58, bedZ - 0.75);
    put(group, box(0.55, 0.12, 0.32, 0xffffff), bedX + 0.38, 0.58, bedZ - 0.75);
    put(group, box(1.7, 0.9, 0.08, C.woodDark), bedX, 0.75, -innerZ + 0.04);

    }
    // Meja samping dan lampu tidur
    put(group, box(0.42, 0.5, 0.4, C.wood), -0.15, 0.25, -innerZ + 0.22);
    put(group, cylinder(0.06, 0.07, 0.06, 0x334155), -0.15, 0.53, -innerZ + 0.22);
    put(group, new THREE.Mesh(new THREE.SphereGeometry(0.11, 16, 16), new THREE.MeshStandardMaterial({ color: 0xffe3b0, emissive: 0xffc97a, emissiveIntensity: 1.2 })), -0.15, 0.68, -innerZ + 0.22);

    // Jendela di atas tempat tidur
    if (has('jendela')) {
    put(group, box(1.3, 1.0, 0.05, 0xffffff), bedX, 1.9, -ROOM_D / 2 + WALL + 0.025);
    const sky = gradientTexture([[0, '#8fd3f4'], [1, '#e6f6ff']]);
    put(group, plane(1.15, 0.85, sky), bedX, 1.9, -ROOM_D / 2 + WALL + 0.06);
    put(group, box(0.04, 0.9, 0.02, 0xffffff), bedX, 1.9, -ROOM_D / 2 + WALL + 0.07);
    put(group, box(1.2, 0.04, 0.02, 0xffffff), bedX, 1.9, -ROOM_D / 2 + WALL + 0.07);

    }
    // Lemari
    if (has('lemari')) {
        put(group, box(1.1, 2.2, 0.55, 0xe9d9c2), innerX - 0.55, 1.1, -innerZ + 0.275);
        put(group, box(0.02, 2.0, 0.02, C.woodDark), innerX - 0.55, 1.1, -innerZ + 0.56);
        put(group, box(0.04, 0.3, 0.03, 0x64748b), innerX - 0.62, 1.1, -innerZ + 0.58);
        put(group, box(0.04, 0.3, 0.03, 0x64748b), innerX - 0.48, 1.1, -innerZ + 0.58);
    }

    // Meja kerja, kursi, dan laptop
    if (has('meja')) {
        const deskX = innerX - 0.325;
        put(group, box(0.65, 0.05, 1.4, C.wood), deskX, 0.74, 0.45);
        [[-0.28, -0.62], [0.28, -0.62], [-0.28, 0.62], [0.28, 0.62]].forEach(([dx, dz]) => {
            put(group, box(0.05, 0.72, 0.05, C.woodDark), deskX + dx, 0.36, 0.45 + dz);
        });
        put(group, box(0.42, 0.05, 0.42, C.navy), 1.0, 0.46, 0.45);
        put(group, box(0.05, 0.45, 0.42, C.navy), 0.8, 0.72, 0.45);
        put(group, cylinder(0.025, 0.025, 0.44, 0x334155, 8), 1.0, 0.23, 0.45);
        put(group, box(0.3, 0.02, 0.22, 0x94a3b8), deskX - 0.05, 0.775, 0.45);
        const screen = put(group, box(0.02, 0.2, 0.3, 0x1e293b, {
            emissive: occupied ? C.cyan : 0x000000,
            emissiveIntensity: occupied ? 0.9 : 1,
        }), deskX + 0.1, 0.89, 0.45);
        screen.rotation.z = -0.15;
        if (occupied) {
            put(group, box(0.18, 0.12, 0.24, C.orange), deskX - 0.1, 0.83, 1.0);
            put(group, box(0.2, 0.04, 0.26, C.blue), deskX - 0.1, 0.78, 1.0);
        }
    }

    // Wi-Fi
    if (has('wifi')) {
        put(group, box(0.3, 0.04, 0.6, C.woodDark), innerX - 0.15, 1.5, 0.45);
        put(group, box(0.12, 0.05, 0.22, 0xf8fafc), innerX - 0.15, 1.545, 0.45);
        put(group, box(0.02, 0.02, 0.02, 0x22c55e, { emissive: 0x22c55e, emissiveIntensity: 2 }), innerX - 0.22, 1.575, 0.38);
    }

    // AC
    if (has('ac')) {
        put(group, box(0.22, 0.26, 0.95, 0xf8fafc), -innerX + 0.11, 2.5, -1.0);
        put(group, box(0.02, 0.05, 0.8, 0x94a3b8), -innerX + 0.21, 2.42, -1.0);
        put(group, box(0.02, 0.03, 0.03, 0x22c55e, { emissive: 0x22c55e, emissiveIntensity: 2 }), -innerX + 0.23, 2.55, -0.62);
    }

    // Pintu kamar mandi dalam
    if (has('kamar_mandi_dalam')) {
        put(group, box(0.06, 2.05, 0.85, 0x2aa59a), -innerX + 0.03, 1.025, 1.1);
        const kmSign = textTexture([{ text: 'KM', size: 96 }], { bg: '#0f766e', width: 256, height: 128 });
        const kmPlane = put(group, plane(0.3, 0.15, kmSign), -innerX + 0.07, 1.55, 1.1);
        kmPlane.rotation.y = Math.PI / 2;
    }

    // Karpet, poster, tanaman
    put(group, cylinder(0.95, 0.95, 0.02, accent, 40), 0.1, 0.011, 0.55);
    const poster = put(group, plane(0.7, 0.9, gradientTexture([[0, '#0b3a82'], [0.6, '#0a9fdc'], [1, '#1fa971']], 'KOS')), innerX - 0.03, 1.75, 1.85);
    poster.rotation.y = -Math.PI / 2;
    put(group, cylinder(0.18, 0.14, 0.3, 0x92400e, 16), -1.75, 0.15, 1.95);
    [[0, 0.5, 0], [0.1, 0.72, 0.05], [-0.1, 0.66, -0.05]].forEach(([dx, dy, dz]) => {
        put(group, new THREE.Mesh(new THREE.SphereGeometry(0.17, 12, 12), new THREE.MeshStandardMaterial({ color: 0x22a06b, roughness: 0.9 })), -1.75 + dx, dy, 1.95 + dz);
    });

    // Lampu ruangan (menyala saat masuk)
    const lamp = new THREE.PointLight(0xffc98a, 0, 7, 2);
    lamp.position.set(-0.15, 0.95, -innerZ + 0.5);
    lamp.visible = false;
    group.add(lamp);
    const windowLight = new THREE.PointLight(0xcfe8ff, 0, 8, 2);
    windowLight.position.set(bedX, 1.9, -innerZ + 0.6);
    windowLight.visible = false;
    group.add(windowLight);
    const ceilingLight = new THREE.PointLight(0xffffff, 0, 8, 2);
    ceilingLight.position.set(0, ROOM_H - 0.4, 0.2);
    ceilingLight.visible = false;
    group.add(ceilingLight);

    // Kotak klik (tidak terlihat)
    const hit = new THREE.Mesh(new THREE.BoxGeometry(ROOM_W, ROOM_H, ROOM_D), new THREE.MeshBasicMaterial({ visible: false }));
    hit.position.set(0, ROOM_H / 2, 0);
    hit.userData.roomId = room.id;
    group.add(hit);

    // Penghalang (koordinat lokal: x1, x2, z1, z2) agar tidak menembus perabot
    const obstacles = [
        ...(has('kasur') ? [[-innerX, bedX + 0.8, -innerZ - 0.05, bedZ + 1.05]] : []),
        [-0.36, 0.06, -innerZ, -innerZ + 0.42],
        [0.5, 0.62, 1.35, innerZ],
    ];
    if (has('lemari')) obstacles.push([innerX - 1.1, innerX, -innerZ, -innerZ + 0.55]);
    if (has('meja')) {
        obstacles.push([innerX - 0.65, innerX, -0.25, 1.15]);
        obstacles.push([0.75, 1.25, 0.2, 0.7]);
    }

    return { id: room.id, data: room, group, floorMesh, ceiling, beam, front, door, hit, obstacles, cutWalls, lights: [lamp, windowLight, ceilingLight] };
}

/* ---------------------------------------------------------------------------
 * Dunia: gedung, tangga, pagar, pohon, lampu global
 * ------------------------------------------------------------------------- */
export function buildWorld(rooms) {
    const scene = new THREE.Scene();
    scene.background = new THREE.Color(C.sky);
    scene.fog = new THREE.Fog(C.sky, 45, 120);

    const hemi = new THREE.HemisphereLight(0xffffff, 0xb6d7ee, 1.1);
    scene.add(hemi);
    const sun = new THREE.DirectionalLight(0xffffff, 1.6);
    sun.position.set(8, 14, 12);
    scene.add(sun);
    const fill = new THREE.DirectionalLight(0xc2e5ff, .7); fill.position.set(-8,6,-6); scene.add(fill);

    const floors = Math.max(1, ...rooms.map((room) => room.floor ?? 1));
    const totalW = 3 * ROOM_W + 2 * GAP;

    // Tanah dan jalan setapak
    put(scene, box(160, 0.1, 160, 0xe6eff7, { roughness: 1 }), 0, GROUND_Y - 0.05, 0);
    put(scene, box(totalW+3.2,.22,ROOM_D+CORRIDOR+1.6,0x9bbbd8),0.45,GROUND_Y+.11,CORRIDOR/2);
    const grid = new THREE.GridHelper(80, 80, 0xc1d6e7, 0xd7e5f0);
    grid.position.y = GROUND_Y + .012; scene.add(grid);
    put(scene, box(totalW + 6, 0.04, 7, 0xe5e7eb), 0.5, GROUND_Y + 0.02, ROOM_D / 2 + CORRIDOR + 4);

    const slabW = totalW + 0.9;
    const slabX = 0.45;
    for (let floor = 1; floor <= floors; floor += 1) {
        const y = floorY(floor);
        put(scene, box(slabW, 0.3, ROOM_D + CORRIDOR, 0xeaf2fa), slabX, y - 0.27, CORRIDOR / 2);
        put(scene, box(slabW,.10,.08,0x3986c7),slabX,y-.12,ROOM_D/2+CORRIDOR+.04);
        put(scene, box(slabW, 0.12, CORRIDOR, 0xf1f5f9), slabX, y - 0.06, ROOM_D / 2 + CORRIDOR / 2);

        // Pagar koridor
        const railZ = ROOM_D / 2 + CORRIDOR - 0.06;
        put(scene, box(slabW, 0.06, 0.06, C.navy), slabX, y + 1.0, railZ);
        put(scene, box(slabW, 0.7, 0.02, C.cyan, { opacity: 0.22 }), slabX, y + 0.62, railZ);
        for (let x = -slabW / 2; x <= slabW / 2 + 0.01; x += 1.35) {
            put(scene, box(0.05, 1.0, 0.05, C.navy), slabX + x, y + 0.5, railZ);
        }
    }

    // Tangga di sisi kanan
    const steps = Math.round((floors > 1 ? FLOOR_STEP * (floors - 1) : 0) / 0.25);
    for (let i = 0; i < steps; i += 1) {
        const top = (i + 1) * 0.25 - 0.12;
        const height = top - GROUND_Y;
        put(scene, box(0.32, height, 1.2, 0xe2e8f0), slabX + slabW / 2 + 0.2 + (steps - 1 - i) * 0.32, GROUND_Y + height / 2, ROOM_D / 2 + CORRIDOR / 2);
    }

    // Papan nama gedung
    const topY = floorY(floors) + ROOM_H;
    put(scene, box(0.14, 1.5, 0.14, C.navy), -2.7, topY + 0.75, ROOM_D / 2 + 0.3);
    put(scene, box(0.14, 1.5, 0.14, C.navy), 2.7, topY + 0.75, ROOM_D / 2 + 0.3);
    put(scene, box(6, 0.9, 0.16, C.navy), 0, topY + 1.2, ROOM_D / 2 + 0.3);
    put(scene, plane(5.8, 0.7, textTexture([{ text: 'SmartKos', size: 120 }], { bg: '#0f4494', width: 1024, height: 160 })), 0, topY + 1.2, ROOM_D / 2 + 0.4);

    // Pohon
    [[-11, 4], [-9.5, -4], [12, -5], [15, 7], [-13, 9], [10, 13]].forEach(([x, z]) => {
        put(scene, cylinder(0.15, 0.2, 1.2, 0x8b5e3c, 8), x, GROUND_Y + 0.6, z);
        put(scene, new THREE.Mesh(new THREE.ConeGeometry(1.1, 2.4, 8), new THREE.MeshStandardMaterial({ color: 0x1fa971, roughness: 1 })), x, GROUND_Y + 2.2, z);
        put(scene, new THREE.Mesh(new THREE.ConeGeometry(0.8, 1.8, 8), new THREE.MeshStandardMaterial({ color: 0x2cc18a, roughness: 1 })), x, GROUND_Y + 3.2, z);
    });

    const roomMap = new Map();
    const hitBoxes = [];
    rooms.forEach((room, index) => {
        const built = buildRoom(room, index);
        scene.add(built.group);
        roomMap.set(room.id, built);
        hitBoxes.push(built.hit);
    });

    return { scene, roomMap, hitBoxes, hemi, sun, floors };
}

function disposeScene(scene) {
    scene.traverse((object) => {
        object.geometry?.dispose?.();
        const materials = Array.isArray(object.material) ? object.material : object.material ? [object.material] : [];
        materials.forEach((material) => {
            material.map?.dispose?.();
            material.dispose?.();
        });
    });
}

/* ---------------------------------------------------------------------------
 * Pemasangan viewer: kamera, kontrol, alur masuk/keluar kamar
 * ------------------------------------------------------------------------- */
export function mountKosViewer(el, rooms, options = {}) {
    const reduceMotion = Boolean(window.matchMedia?.('(prefers-reduced-motion: reduce)').matches);
    const speedScale = reduceMotion ? 0.12 : 1;

    let renderer;
    try {
        renderer = options.renderer || new THREE.WebGLRenderer({ antialias: true, powerPreference: 'default' });
    } catch (error) {
        console.error('SmartKos: WebGL tidak dapat dibuat', error);
        if (el.dataset) el.dataset.mode = 'error';
        return { dispose() {}, step() {} };
    }

    const canvas = renderer.domElement;
    canvas.style.touchAction = 'none';
    canvas.tabIndex = 0;
    canvas.style.display = 'block';
    canvas.setAttribute?.('role', 'img');
    canvas.setAttribute?.('aria-label', 'Model kos 3D. Pilih kamar untuk melihat interior. Gunakan tombol untuk masuk.');
    renderer.setPixelRatio?.(Math.min(window.devicePixelRatio || 1, 1.5));
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.15;
    el.appendChild(canvas);

    const { scene, roomMap, hitBoxes, hemi, sun, floors } = buildWorld(rooms);
    const buildingObjects = scene.children.filter(object => object.isMesh || object.isGridHelper);
    const clearKeys = () => { keys.clear(); Object.keys(virtual).forEach(key => virtual[key] = false); };
    const camera = new THREE.PerspectiveCamera(48, 1, 0.1, 220);
    camera.rotation.order = 'YXZ';

    const controls = new OrbitControls(camera, canvas);
    controls.enablePan = false;
    controls.enableDamping = true;
    controls.dampingFactor = 0.08;
    controls.minDistance = 6;
    controls.maxDistance = 100;
    controls.minPolarAngle = 0.55;
    controls.maxPolarAngle = 1.5;
    controls.minAzimuthAngle = -1.05;
    controls.maxAzimuthAngle = 1.05;

    const overviewTarget = new THREE.Vector3(1.6, (floors * FLOOR_STEP) / 2 - 0.2, 1.0);

    let mode = 'overview';
    let activeId = null;
    let hoverId = null;
    let seq = 0;
    let yaw = 0;
    let pitch = 0;
    let bob = 0;
    let ambient = 0;
    let savedPose = null;
    let disposed = false;

    const tweens = new Set();
    const keys = new Set();
    const virtual = { forward: false, back: false, left: false, right: false };
    const raycaster = new THREE.Raycaster();
    const clock = new THREE.Clock();

    const emit = () => {
        if (el.dataset) {
            el.dataset.mode = mode;
            el.dataset.roomId = activeId || '';
            el.dataset.hoverId = hoverId || '';
        }
        window.dispatchEvent(new CustomEvent('kos-state', { detail: { mode, roomId: activeId, hoverId } }));
    };

    const setMode = (next) => {
        mode = next;
        canvas.style.cursor = next === 'inside' ? 'grab' : 'default';
        emit();
    };

    function resize() {
        const width = el.clientWidth;
        const height = el.clientHeight;
        if (!width || !height) return;
        renderer.setSize(width, height);
        camera.aspect = width / height;
        camera.updateProjectionMatrix();
    }

    function placeOverviewCamera() {
        const fov = THREE.MathUtils.degToRad(camera.fov);
        const distance = Math.max(16, Math.max(10 / Math.max(.25, camera.aspect), (floors * FLOOR_STEP + 2) / 2) / Math.tan(fov / 2) + 5);
        const direction = new THREE.Vector3(0.42, 0.48, 1).normalize();
        camera.position.copy(overviewTarget).addScaledVector(direction, distance);
        controls.target.copy(overviewTarget);
        controls.update();
    }

    /* Animasi sederhana berbasis waktu */
    function tween(duration, onUpdate, ease = easeInOut) {
        return new Promise((resolve) => {
            tweens.add({ elapsed: 0, duration: Math.max(duration * speedScale, 0.001), onUpdate, ease, resolve });
        });
    }

    function flyTo(position, lookPoint, duration) {
        const startPosition = camera.position.clone();
        const startQuaternion = camera.quaternion.clone();
        const probe = new THREE.PerspectiveCamera();
        probe.position.copy(position);
        probe.lookAt(lookPoint);
        const endQuaternion = probe.quaternion.clone();

        return tween(duration, (t) => {
            camera.position.lerpVectors(startPosition, position, t);
            camera.quaternion.slerpQuaternions(startQuaternion, endQuaternion, t);
        });
    }

    function setAmbientValue(value) {
        ambient = value;
        hemi.intensity = lerp(1.1, 0.5, value);
        sun.intensity = lerp(1.6, 0.45, value);
        const room = activeId ? roomMap.get(activeId) : null;
        roomMap.forEach((item) => {
            const on = room && item.id === room.id ? value : 0;
            item.lights.forEach(light => { light.visible = on > 0; });
            item.lights[0].intensity = on * 7;
            item.lights[1].intensity = on * 9;
            item.lights[2].intensity = on * 6;
        });
    }

    function fadeAmbient(toInside) {
        const from = ambient;
        const to = toInside ? 1 : 0;

        return tween(0.9, (t) => setAmbientValue(lerp(from, to, t)));
    }

    function applyHover(id) {
        if (hoverId === id) return;
        if (hoverId) {
            const previous = roomMap.get(hoverId);
            previous.floorMesh.material.emissive.setHex(0x000000);
        }
        hoverId = id;
        if (id) {
            const room = roomMap.get(id);
            room.floorMesh.material.emissive.setHex(C.cyan);
            room.floorMesh.material.emissiveIntensity = 0.45;
        }
        canvas.style.cursor = id ? 'pointer' : 'default';
        emit();
    }

    function applyLook() {
        camera.rotation.set(pitch, yaw, 0, 'YXZ');
    }

    function resetToOverview() {
        seq += 1;
        tweens.forEach(t => t.resolve());
        tweens.clear();
        clearKeys();
        buildingObjects.forEach(object => object.visible = true);
        roomMap.forEach(item => {item.group.visible = true; item.cutWalls.forEach(wall => {wall.scale.y=1;wall.position.y=ROOM_H/2;});});
        controls.minDistance = 6; controls.maxDistance = 100; controls.minPolarAngle = .55; controls.maxPolarAngle = 1.5;
        if (activeId) {
            const room = roomMap.get(activeId);
            room.front.visible = false;
            room.ceiling.visible = false;
            room.beam.visible = true;
            room.door.rotation.y = 0;
        }
        activeId = null;
        setAmbientValue(0);
        if (savedPose) {
            camera.position.copy(savedPose.position);
            controls.target.copy(savedPose.target);
        }
        controls.enabled = true;
        controls.update();
        setMode('overview');
    }

    function showDollhouse(id) {
        const room = roomMap.get(id);
        if (!room || disposed || mode === 'error') return;
        if (mode !== 'overview') resetToOverview();
        savedPose = { position: camera.position.clone(), target: controls.target.clone() };
        activeId = id;
        applyHover(null);
        roomMap.forEach(item => item.group.visible = item.id === id);
        buildingObjects.forEach(object => object.visible = false);
        room.front.visible = false; room.ceiling.visible = false; room.beam.visible = false;
        room.cutWalls.forEach(wall => {wall.scale.y=.27;wall.position.y=ROOM_H*.27/2;});
        const base = room.group.position;
        controls.target.copy(base).add(new THREE.Vector3(0, .9, 0));
        camera.position.copy(base).add(new THREE.Vector3(3.7, 7.4, 8.5));
        controls.minDistance = 5; controls.maxDistance = 22;
        controls.minPolarAngle = .25; controls.maxPolarAngle = 1.25;
        controls.enabled = true; controls.update();
        setMode('dollhouse');
    }

    async function enter(id) {
        const room = roomMap.get(id);
        if (!room || disposed || mode === 'error') return;

        if (mode !== 'overview') resetToOverview();
        const token = (seq += 1);

        applyHover(null);
        controls.enabled = false;
        savedPose = { position: camera.position.clone(), target: controls.target.clone() };
        activeId = id;
        room.front.visible = true;
        room.ceiling.visible = true;
        room.beam.visible = false;
        setMode('entering');

        const base = room.group.position;
        const outside = new THREE.Vector3(base.x + DOOR_X, base.y + EYE, base.z + ROOM_D / 2 + 1.25);
        const inside = new THREE.Vector3(base.x + DOOR_X, base.y + EYE, base.z + ROOM_D / 2 - 1.0);
        const ahead = (v) => new THREE.Vector3(v.x, v.y, v.z - 5);

        await flyTo(outside, ahead(outside), .65);
        if (token !== seq) return;
        await tween(.35, (t) => {
            room.door.rotation.y = t * DOOR_OPEN;
        });
        if (token !== seq) return;
        fadeAmbient(true);
        await flyTo(inside, ahead(inside), .65);
        if (token !== seq) return;

        yaw = 0;
        pitch = 0;
        applyLook();
        setMode('inside');
        canvas.focus({ preventScroll: true });
    }

    async function exit() {
        if (mode === 'entering') {
            resetToOverview();

            return;
        }
        if (mode !== 'inside' || !activeId) return;
        const room = roomMap.get(activeId);
        const token = (seq += 1);
        const base = room.group.position;
        const outside = new THREE.Vector3(base.x + DOOR_X, base.y + EYE, base.z + ROOM_D / 2 + 1.25);

        keys.clear();
        setMode('leaving');
        fadeAmbient(false);
        await flyTo(outside, new THREE.Vector3(outside.x, outside.y, outside.z + 5), 1.1);
        if (token !== seq) return;
        await Promise.all([
            tween(0.6, (t) => {
                room.door.rotation.y = (1 - t) * DOOR_OPEN;
            }),
            flyTo(savedPose.position, savedPose.target, 1.5),
        ]);
        if (token !== seq) return;

        resetToOverview();
    }

    /* Gerak di dalam kamar */
    function blocked(room, x, z) {
        const r = 0.22;

        return room.obstacles.some(([x1, x2, z1, z2]) => x > x1 - r && x < x2 + r && z > z1 - r && z < z2 + r);
    }

    function tryMove(room, dx, dz) {
        const base = room.group.position;
        const limitX = ROOM_W / 2 - WALL - 0.28;
        const limitZ = ROOM_D / 2 - WALL - 0.28;
        let lx = camera.position.x - base.x;
        let lz = camera.position.z - base.z;

        const nextX = clamp(lx + dx, -limitX, limitX);
        if (!blocked(room, nextX, lz)) lx = nextX;
        const nextZ = clamp(lz + dz, -limitZ, limitZ);
        if (!blocked(room, lx, nextZ)) lz = nextZ;

        camera.position.x = base.x + lx;
        camera.position.z = base.z + lz;
    }

    function updateInside(dt) {
        const room = roomMap.get(activeId);
        if (!room) return;

        const forward = (keys.has('forward') || virtual.forward ? 1 : 0) - (keys.has('back') || virtual.back ? 1 : 0);
        const strafe = (keys.has('right') || virtual.right ? 1 : 0) - (keys.has('left') || virtual.left ? 1 : 0);
        const turn = (keys.has('turnLeft') ? 1 : 0) - (keys.has('turnRight') ? 1 : 0);

        yaw += turn * 1.8 * dt;

        const moving = forward !== 0 || strafe !== 0;
        if (moving) {
            const mx = -Math.sin(yaw) * forward + Math.cos(yaw) * strafe;
            const mz = -Math.cos(yaw) * forward - Math.sin(yaw) * strafe;
            const length = Math.hypot(mx, mz) || 1;
            tryMove(room, (mx / length) * 2.0 * dt, (mz / length) * 2.0 * dt);
            bob += dt * 8;
        }

        camera.position.y = room.group.position.y + EYE + (moving && !reduceMotion ? Math.sin(bob) * 0.018 : 0);
        applyLook();
    }

    function step(dt) {
        const delta = Math.min(dt, 0.1);

        tweens.forEach((item) => {
            item.elapsed += delta;
            const progress = Math.min(1, item.elapsed / item.duration);
            item.onUpdate(item.ease(progress));
            if (progress >= 1) {
                tweens.delete(item);
                item.resolve();
            }
        });

        if (mode === 'inside') {
            updateInside(delta);
        } else if (mode === 'overview' || mode === 'dollhouse') {
            controls.update();
        }
    }

    let inViewport = true;
    const visibilityObserver = typeof IntersectionObserver === 'undefined' ? null : new IntersectionObserver(([entry]) => {
        inViewport = entry.isIntersecting;
    });
    visibilityObserver?.observe(el);
    function frame() {
        const delta = clock.getDelta();
        if (document.hidden || !inViewport || !el.clientWidth || !el.clientHeight) return;
        step(delta);
        renderer.render(scene, camera);
    }

    /* Input */
    const pointer = { down: false, x: 0, y: 0, startX: 0, startY: 0, startTime: 0 };

    function pickRoom(clientX, clientY) {
        const rect = canvas.getBoundingClientRect();
        const ndc = new THREE.Vector2(((clientX - rect.left) / rect.width) * 2 - 1, -((clientY - rect.top) / rect.height) * 2 + 1);
        raycaster.setFromCamera(ndc, camera);
        const hit = raycaster.intersectObjects(hitBoxes, false)[0];

        return hit ? hit.object.userData.roomId : null;
    }

    function onPointerDown(event) {
        canvas.focus({ preventScroll: true });
        pointer.down = true;
        pointer.x = pointer.startX = event.clientX;
        pointer.y = pointer.startY = event.clientY;
        pointer.startTime = performance.now();
        canvas.setPointerCapture?.(event.pointerId);
        if (mode === 'inside') canvas.style.cursor = 'grabbing';
    }

    function onPointerMove(event) {
        if (pointer.down && mode === 'inside') {
            yaw += (event.clientX - pointer.x) * 0.0045;
            pitch = clamp(pitch + (event.clientY - pointer.y) * 0.0045, -1.2, 1.2);
            pointer.x = event.clientX;
            pointer.y = event.clientY;

            return;
        }

        pointer.x = event.clientX;
        pointer.y = event.clientY;

        if (mode === 'overview' && event.pointerType !== 'touch') {
            applyHover(pickRoom(event.clientX, event.clientY));
        }
    }

    function onPointerUp(event) {
        const wasDown = pointer.down;
        pointer.down = false;
        canvas.releasePointerCapture?.(event.pointerId);
        if (mode === 'inside') canvas.style.cursor = 'grab';

        if (!wasDown || mode !== 'overview') return;

        const moved = Math.hypot(event.clientX - pointer.startX, event.clientY - pointer.startY);
        if (moved < 6 && performance.now() - pointer.startTime < 600) {
            const id = pickRoom(event.clientX, event.clientY);
            if (id) showDollhouse(id);
        }
    }

    function onPointerCancel() { pointer.down=false;canvas.style.cursor='grab';clearKeys(); }

    function onPointerLeave() {
        if (mode === 'overview') applyHover(null);
    }

    const keyMap = {
        w: 'forward', arrowup: 'forward', s: 'back', arrowdown: 'back',
        a: 'left', d: 'right', arrowleft: 'turnLeft', arrowright: 'turnRight',
    };

    function isTyping(target) {
        return target instanceof Element && (target.closest('input, textarea, select') !== null || target.isContentEditable);
    }

    function onKeyDown(event) {
        if (mode !== 'inside' || (document.activeElement !== canvas && !el.closest('.sk-tour')?.contains(document.activeElement)) || isTyping(event.target) || event.ctrlKey || event.metaKey || event.altKey) return;
        const action = keyMap[event.key.toLowerCase()];
        if (action) {
            keys.add(action);
            event.preventDefault();
        }
    }

    function onKeyUp(event) {
        const action = keyMap[event.key.toLowerCase()];
        if (action) keys.delete(action);
    }

    const onGoto = (event) => {
        const id = event.detail?.id;
        if (id) event.detail?.view === 'inside' ? enter(id) : showDollhouse(id);
    };
    const onReset = () => { if(mode !== 'error') { resetToOverview(); placeOverviewCamera(); } };
    const onZoom = event => { if(!['overview','dollhouse'].includes(mode)) return; const factor = Number(event.detail?.factor); if(!Number.isFinite(factor) || factor <= 0) return; const offset = camera.position.clone().sub(controls.target); offset.setLength(clamp(offset.length() * factor, controls.minDistance, controls.maxDistance)); camera.position.copy(controls.target).add(offset); controls.update(); };
    const onExit = () => {
        exit();
    };
    const onMove = (event) => {
        const { dir, on } = event.detail || {};
        if (dir in virtual) virtual[dir] = Boolean(on);
    };

    canvas.addEventListener('pointerdown', onPointerDown);
    canvas.addEventListener('pointermove', onPointerMove);
    canvas.addEventListener('pointerup', onPointerUp);
    canvas.addEventListener('pointercancel', onPointerCancel);
    canvas.addEventListener('pointerleave', onPointerLeave);
    window.addEventListener('keydown', onKeyDown);
    window.addEventListener('keyup', onKeyUp);
    window.addEventListener('kos-goto', onGoto);
    window.addEventListener('kos-exit', onExit);
    window.addEventListener('kos-move', onMove);
    window.addEventListener('kos-reset', onReset);
    window.addEventListener('kos-zoom', onZoom);
    window.addEventListener('blur', clearKeys);

    let observer = null;
    if (typeof ResizeObserver !== 'undefined') {
        observer = new ResizeObserver(resize);
        observer.observe(el);
    }
    resize();
    placeOverviewCamera();

    const onContextLost = (event) => {
        event.preventDefault();
        seq += 1;
        tweens.forEach(t => t.resolve());
        tweens.clear();
        clearKeys();
        renderer.setAnimationLoop?.(null);
        setMode('error');
    };
    canvas.addEventListener('webglcontextlost', onContextLost);
    renderer.setAnimationLoop?.(frame);
    emit();

    return {
        step,
        enter,
        exit,
        get mode() {
            return mode;
        },
        get camera() {
            return camera;
        },
        dispose() {
            if (disposed) return;
            disposed = true;
            seq += 1;
            tweens.forEach(t => t.resolve());
            tweens.clear();
            renderer.setAnimationLoop?.(null);
            canvas.removeEventListener('pointerdown', onPointerDown);
            canvas.removeEventListener('pointermove', onPointerMove);
            canvas.removeEventListener('pointerup', onPointerUp);
            canvas.removeEventListener('pointercancel', onPointerCancel);
            canvas.removeEventListener('pointerleave', onPointerLeave);
            window.removeEventListener('keydown', onKeyDown);
            window.removeEventListener('keyup', onKeyUp);
            window.removeEventListener('kos-goto', onGoto);
            window.removeEventListener('kos-exit', onExit);
            window.removeEventListener('kos-move', onMove);
            window.removeEventListener('kos-reset', onReset);
            window.removeEventListener('kos-zoom', onZoom);
            window.removeEventListener('blur', clearKeys);
            observer?.disconnect();
            visibilityObserver?.disconnect();
            controls.dispose();
            disposeScene(scene);
            renderer.dispose?.();
            canvas.removeEventListener('webglcontextlost', onContextLost);
            renderer.forceContextLoss?.();
            canvas.remove?.();
        },
    };
}

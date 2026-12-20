import * as THREE from 'three';
import { gsap } from 'gsap';

function seededRandom(seed) {
    return () => {
        seed = (Math.imul(1664525, seed) + 1013904223) >>> 0;
        return seed / 4294967296;
    };
}

const riverAt = (z) => Math.sin(z * .17 + .9) * 2.8;

function makeBanks(random) {
    const geometry = new THREE.PlaneGeometry(44, 40, 52, 44);
    geometry.rotateX(-Math.PI / 2);
    const vertices = geometry.attributes.position;
    for (let i = 0; i < vertices.count; i++) {
        const x = vertices.getX(i);
        const z = vertices.getZ(i);
        const bank = Math.max(0, Math.abs(x - riverAt(z)) - 1.15);
        const ridge = .6 + Math.sin(x * .26 + z * .13) * .35 + random() * .24;
        vertices.setY(i, Math.min(bank * .22, 2.1) * ridge - .24);
    }
    geometry.computeVertexNormals();
    return new THREE.Mesh(geometry, new THREE.MeshStandardMaterial({ color: '#294739', roughness: 1 }));
}

function makeRiver() {
    const vertices = [];
    const indices = [];
    for (let i = 0; i <= 64; i++) {
        const z = -20 + i * 40 / 64;
        const x = riverAt(z);
        vertices.push(x - 1.23, -.09, z, x + 1.23, -.09, z);
        if (i < 64) {
            const left = i * 2;
            indices.push(left, left + 2, left + 1, left + 2, left + 3, left + 1);
        }
    }
    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.Float32BufferAttribute(vertices, 3));
    geometry.setIndex(indices);
    geometry.computeVertexNormals();
    const material = new THREE.MeshStandardMaterial({
        color: '#90b3a0', roughness: .4, metalness: .13, side: THREE.DoubleSide,
    });
    return new THREE.Mesh(geometry, material);
}

function makeCanopy(random, count) {
    const geometry = new THREE.IcosahedronGeometry(1, 1);
    const material = new THREE.MeshStandardMaterial({ color: '#ffffff', roughness: 1 });
    const grove = new THREE.InstancedMesh(geometry, material, count);
    const marker = new THREE.Object3D();
    const palette = ['#234438', '#315845', '#41694e', '#517553', '#65815d'];
    for (let i = 0; i < count; i++) {
        const z = random() * 39 - 19.5;
        const side = random() < .5 ? -1 : 1;
        const x = riverAt(z) + side * (1.9 + random() * 17);
        const size = .35 + random() * .54;
        marker.position.set(x, size + .13 + Math.min(Math.abs(x - riverAt(z)) * .045, .55), z);
        marker.scale.set(size * 1.18, size * 1.54, size);
        marker.rotation.set(random() * .6, random() * 6.28, random() * .7);
        marker.updateMatrix();
        grove.setMatrixAt(i, marker.matrix);
        grove.setColorAt(i, new THREE.Color(palette[Math.floor(random() * palette.length)]));
    }
    return grove;
}

function mistTexture() {
    const layer = document.createElement('canvas');
    layer.width = 128;
    layer.height = 128;
    const ctx = layer.getContext('2d');
    const gradient = ctx.createRadialGradient(64, 64, 1, 64, 64, 63);
    gradient.addColorStop(0, 'rgba(238,233,200,.56)');
    gradient.addColorStop(1, 'rgba(238,233,200,0)');
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, 128, 128);
    return new THREE.CanvasTexture(layer);
}

export function mountForest(container, control) {
    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({ alpha: true, antialias: false, powerPreference: 'low-power' });
    } catch {
        return;
    }

    const random = seededRandom(614);
    const scene = new THREE.Scene();
    scene.fog = new THREE.FogExp2('#b4bc9c', .035);
    const camera = new THREE.PerspectiveCamera(41, 1, .1, 85);
    camera.position.set(1.9, 9.1, 17.5);
    camera.lookAt(0, .3, -6);

    const landscape = new THREE.Group();
    const mist = new THREE.Group();
    const grove = makeCanopy(random, 280);
    landscape.add(makeBanks(random), makeRiver(), grove, mist);
    scene.add(landscape, new THREE.HemisphereLight('#e7ecd3', '#334335', 1.55));

    const sun = new THREE.DirectionalLight('#f7ddac', 2);
    sun.position.set(-8, 13, -10);
    scene.add(sun);

    const map = mistTexture();
    for (let i = 0; i < 6; i++) {
        const cloud = new THREE.Sprite(new THREE.SpriteMaterial({
            map, opacity: .5, transparent: true, depthWrite: false,
        }));
        cloud.position.set(random() * 18 - 9, 1.25 + random() * 2, -14 + i * 4);
        cloud.scale.set(9 + random() * 7, 1.6 + random(), 1);
        mist.add(cloud);
    }
    const particlePositions = new Float32Array(45);
    for (let i = 0; i < particlePositions.length; i += 3) {
        particlePositions.set([random() * 13 - 6.5, 1 + random() * 5, random() * 16 - 8], i);
    }
    const particles = new THREE.BufferGeometry();
    particles.setAttribute('position', new THREE.BufferAttribute(particlePositions, 3));
    const lightPoints = new THREE.Points(particles, new THREE.PointsMaterial({
        color: '#eacb91', size: .065, transparent: true, opacity: .5, depthWrite: false,
    }));
    landscape.add(lightPoints);

    renderer.setClearColor(0x000000, 0);
    container.append(renderer.domElement);

    const cover = container.closest('.login-cover');
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let paused = false;
    let visible = true;
    let ticking = false;
    let lastFrame = 0;
    let elapsed = 0;
    const panX = gsap.quickTo(landscape.rotation, 'y', { duration: .65, ease: 'power2.out' });
    const panY = gsap.quickTo(landscape.rotation, 'x', { duration: .65, ease: 'power2.out' });

    function draw(time = lastFrame) {
        if (time - lastFrame < 1 / 26 && time !== lastFrame) return;
        elapsed += Math.min(time - lastFrame, .06);
        lastFrame = time;
        mist.position.x = Math.sin(elapsed * .19) * 1.6;
        lightPoints.position.y = Math.sin(elapsed * .28) * .4;
        grove.rotation.y = Math.sin(elapsed * .39) * .003;
        renderer.render(scene, camera);
    }

    function resize() {
        const { width, height } = container.getBoundingClientRect();
        if (!width || !height) return;
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.35));
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        camera.updateProjectionMatrix();
        draw();
    }

    function sync() {
        const active = !paused && !motion.matches && !document.hidden && visible;
        container.toggleAttribute('data-playing', active);
        if (active && !ticking) {
            gsap.ticker.add(draw);
            ticking = true;
        } else if (!active && ticking) {
            gsap.ticker.remove(draw);
            ticking = false;
        }
        control.textContent = paused ? 'Hidupkan lanskap' : 'Jeda lanskap';
        control.hidden = motion.matches;
    }

    const sizeObserver = new ResizeObserver(resize);
    sizeObserver.observe(container);
    const visibility = new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; sync(); });
    visibility.observe(cover);
    cover.addEventListener('pointermove', (event) => {
        if (!ticking || event.pointerType !== 'mouse') return;
        const rect = cover.getBoundingClientRect();
        panX(((event.clientX - rect.left) / rect.width - .5) * .10);
        panY(((event.clientY - rect.top) / rect.height - .5) * .04);
    });
    cover.addEventListener('pointerleave', () => { panX(0); panY(0); });
    control.addEventListener('click', () => { paused = !paused; sync(); });
    document.addEventListener('visibilitychange', sync);
    motion.addEventListener('change', sync);
    renderer.domElement.addEventListener('webglcontextlost', (event) => {
        event.preventDefault();
        paused = true;
        sync();
        control.hidden = true;
    });

    resize();
    container.setAttribute('data-forest-ready', '');
    sync();
}

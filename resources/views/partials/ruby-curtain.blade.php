{{--
    The ruby theme's opening: a WebGL velvet curtain (Three.js) over a looping
    video of the couple. Both panels are subdivided planes shaped in the vertex
    shader (folds that deepen as the fabric gathers, top leading the bottom,
    a damped swing when it settles). The glitter lives in the fabric's own
    coordinates, so it travels with the panels and glints as the folds turn
    towards the light: fine flakes in the fragment shader plus a few hundred
    four-point stars drawn as points. No WebGL, a failed import or reduced
    motion all fall back to the open stage with the text shown.
--}}
<script>
    // Lets the page's classic script reset the stage before the module loads.
    window.__rubyStage = window.__rubyStage || null;
</script>
<script nomodule>
    document.getElementById('curtainSection').classList.add('no-curtain');
    document.body.classList.remove('locked');
</script>
<script type="module">
const section = document.getElementById('curtainSection');
const canvas = document.getElementById('curtainCanvas');
const bgVideo = document.getElementById('coupleVideo');
const tap = document.getElementById('curtainTap');
const hint = document.getElementById('scrollHint');
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// ── Text ──────────────────────────────────────────────────────────────
function splitChars(el) {
    if (!el) return [];
    const text = el.textContent.trim();
    el.textContent = '';
    const spans = [];
    Array.from(text).forEach((ch) => {
        if (/\s/.test(ch)) {
            el.appendChild(document.createTextNode(' '));
            return;
        }
        const span = document.createElement('span');
        span.className = 'char';
        span.textContent = ch;
        el.appendChild(span);
        spans.push(span);
    });
    return spans;
}

const header = document.getElementById('curtainHeader');
const request = document.getElementById('curtainRequest');
const dateEl = document.getElementById('curtainDate');
const venue = document.getElementById('curtainVenue');
const amp = document.getElementById('curtainAmp');
const nameChars = [
    ...splitChars(document.getElementById('namePartA')),
    amp,
    ...splitChars(document.getElementById('namePartB')),
];
// [seconds after the tap, element]
const cues = [
    [0.35, header],
    ...nameChars.map((el, i) => [0.75 + i * 0.05, el]),
    [3.0, request],
    [3.4, dateEl],
    [3.8, venue],
    [4.8, hint],
].filter(([, el]) => el);

function showText(t) {
    for (const [at, el] of cues) {
        el.classList.toggle('visible', t >= at);
    }
}

function playBackground() {
    if (!bgVideo || reduceMotion) return;
    const p = bgVideo.play();
    if (p && p.catch) p.catch(() => {});
}

function openWithoutCurtain() {
    section.classList.add('no-curtain');
    document.body.classList.remove('locked');
    showText(99);
    playBackground();
}

// ── Shaders ───────────────────────────────────────────────────────────
const COMMON = /* glsl */`
    uniform float uOpen;
    uniform float uTime;
    uniform float uHalfW;
    uniform float uSwing;
    uniform float uSide;
    const float PI = 3.14159265;

    float easeInOut(float x) {
        x = clamp(x, 0.0, 1.0);
        return x < 0.5 ? 4.0 * x * x * x : 1.0 - pow(-2.0 * x + 2.0, 3.0) / 2.0;
    }

    // How open this row is: the top leads, the hem follows.
    float rowOpen(float v) {
        return easeInOut(uOpen * 1.25 - (1.0 - v) * 0.25);
    }

    // s: 0 at the outer edge (screen side) .. 1 at the inner edge (centre).
    // v: 0 hem .. 1 top. fold: 0 in a valley .. 1 on a ridge.
    vec3 curtainPos(float s, float v, out float fold) {
        float o = rowOpen(v);
        // Closed, each panel crosses the centre a little so no light leaks;
        // opened, the hem flares a little towards the centre.
        float w = mix(uHalfW + 0.08, uHalfW * 0.42, o)
                + o * uHalfW * 0.10 * (1.0 - v) * (1.0 - v);

        // Folds hang from evenly spaced hooks, then wander and fan out lower down.
        float n = 6.5;
        float wander = (0.35 + 0.65 * (1.0 - v)) * (0.045 * sin(s * 9.0 + uSide * 2.0 + v * 1.7)
                                  + 0.022 * sin(s * 23.0 + 1.3 - v * 2.3)
                                  + 0.012 * sin(s * 51.0 + uSide * 4.0));
        float fan = 1.0 + 0.07 * (1.0 - v);
        float ph = (s + wander) * fan * n * 2.0 * PI;
        float ridge = 0.5 + 0.5 * sin(ph);
        // Rounded ridges, tighter valleys.
        float profile = pow(ridge, 1.5);
        // Tight pleats under the header.
        float header = smoothstep(0.9, 1.0, v);
        float pleat = 0.5 + 0.5 * sin(s * n * 2.0 * 2.0 * PI);
        profile = mix(profile, 0.35 * pleat, header);

        float depth = 0.85 + 0.45 * sin(s * 5.0 + uSide * 3.0 + v * 0.8) * (0.6 + 0.4 * sin(s * 13.0 + 2.0));
        float amp = (0.03 + 0.075 * o) * depth;
        float z = amp * profile;

        // A ripple runs through the fabric while it travels.
        float moving = clamp(o * (1.0 - o) * 4.0, 0.0, 1.0);
        z += 0.014 * moving * sin(s * 19.0 - uTime * 5.5 + v * 3.0);
        // Faint air movement keeps the glitter alive at rest.
        z += 0.0022 * sin(uTime * 1.3 + s * 37.0 + v * 6.0);
        // The leading edge turns towards the audience.
        z += 0.035 * smoothstep(0.92, 1.0, s);
        // Where the panels overlap at the centre, the right one hangs in front.
        z += step(0.0, uSide) * 0.03 * smoothstep(0.75, 1.0, s);

        float sway = sin(uTime * 0.8 + v * 2.6 + uSide) * 0.004 * s
                   + uSwing * (1.0 - v) * s * s;
        float xo = s * w + sway;
        fold = mix(ridge, pleat, header);
        return vec3(uSide * (uHalfW + 0.03 - xo), (v - 0.5) * 2.06, z);
    }

    // Position plus a normal from finite differences of the surface.
    vec3 curtain(float s, float v, out vec3 nrm, out float fold) {
        float f1, f2;
        vec3 p = curtainPos(s, v, fold);
        vec3 ps = curtainPos(s + 0.0015, v, f1);
        vec3 pv = curtainPos(s, v + 0.003, f2);
        nrm = normalize(cross(ps - p, pv - p)) * -uSide;
        return p;
    }
`;

const PANEL_VERT = COMMON + /* glsl */`
    varying vec3 vN;
    varying vec2 vUv;
    varying float vFold;
    varying vec3 vPos;
    void main() {
        vec3 n; float f;
        vec3 p = curtain(uv.x, uv.y, n, f);
        vN = n; vFold = f; vUv = uv; vPos = p;
        gl_Position = projectionMatrix * modelViewMatrix * vec4(p, 1.0);
    }
`;

const LIGHTING = /* glsl */`
    // A followspot on the curtain: fixed on screen, the fabric moves through it.
    float spot(vec3 p) {
        vec2 d = (p.xy - vec2(0.0, -0.08)) / vec2(uHalfW * 1.35, 1.1);
        return 0.1 + 1.55 * smoothstep(1.0, 0.15, length(d));
    }
    vec3 spotDir(vec3 p) {
        return normalize(vec3(-p.x * 0.35, 0.55 - p.y * 0.2, 1.0));
    }
`;

const PANEL_FRAG = /* glsl */`
    uniform float uHalfW;
` + LIGHTING + /* glsl */`
    uniform float uTime;
    uniform float uSide;
    varying vec3 vN;
    varying vec2 vUv;
    varying float vFold;
    varying vec3 vPos;

    float hash(vec2 p) { return fract(sin(dot(p, vec2(127.1, 311.7))) * 43758.5453); }
    vec2 hash2(vec2 p) {
        return fract(sin(vec2(dot(p, vec2(127.1, 311.7)), dot(p, vec2(269.5, 183.3)))) * 43758.5453);
    }
    float noise(vec2 p) {
        vec2 i = floor(p), f = fract(p);
        vec2 u = f * f * (3.0 - 2.0 * f);
        return mix(mix(hash(i), hash(i + vec2(1, 0)), u.x),
                   mix(hash(i + vec2(0, 1)), hash(i + vec2(1, 1)), u.x), u.y);
    }
    vec3 aces(vec3 x) {
        return clamp((x * (2.51 * x + 0.03)) / (x * (2.43 * x + 0.59) + 0.14), 0.0, 1.0);
    }

    void main() {
        // Normals already face the camera (the right panel is mirrored, so
        // gl_FrontFacing would wrongly flip it).
        vec3 N = normalize(vN);
        vec3 V = vec3(0.0, 0.0, 1.0);
        vec3 L = spotDir(vPos);
        float NdL = max(dot(N, L), 0.0);
        float NdV = max(dot(N, V), 0.0);

        // Velvet (linear light): a soft, dark body and a bright sheen where the
        // pile turns away from you; the valleys stay deep wine, never black.
        vec3 albedo = vec3(0.34, 0.006, 0.02);
        float nap = noise(vec2(vUv.x * 320.0, vUv.y * 12.0)) * 0.55
                  + noise(vec2(vUv.x * 90.0, vUv.y * 4.0)) * 0.45;
        albedo *= 0.8 + 0.4 * nap;
        float ao = mix(0.12, 1.0, smoothstep(0.0, 0.95, vFold));
        vec3 body = albedo * (0.18 + 0.82 * NdL) * ao;
        float sheen = pow(1.0 - NdV, 2.4) * (0.35 + 0.65 * NdL);
        vec3 col = body + vec3(0.5, 0.012, 0.03) * sheen * (0.55 + 0.45 * ao);
        col += albedo * 0.05;

        // The inner edge rolls into its own shadow.
        col *= mix(1.0, 0.45, smoothstep(0.95, 1.0, vUv.x) * (1.0 - smoothstep(0.98, 1.0, vUv.x) * 0.5));

        float light = spot(vPos);
        col *= light;

        // Glitter flakes sewn into the pile: each has its own tilt and only
        // flashes when it catches the spot, so they spark as the folds move.
        vec2 g = vec2(vUv.x * 72.0, vUv.y * 200.0);
        vec2 cell = floor(g);
        vec2 f = fract(g);
        vec2 rp = hash2(cell + uSide * 17.0);
        float on = step(0.45, hash(cell * 1.7 + 3.1));
        float flake = smoothstep(0.28, 0.0, length(f - (0.2 + 0.6 * rp)));
        vec3 tilt = (vec3(hash2(cell + 5.3), hash(cell + 9.1)) - 0.5) * 1.6;
        vec3 fn = normalize(N + tilt);
        vec3 H = normalize(L + V);
        float glint = pow(max(dot(fn, H), 0.0), 70.0);
        float tw = pow(0.5 + 0.5 * sin(uTime * (1.0 + 3.0 * rp.x) + rp.y * 40.0), 12.0);
        col += vec3(1.0, 0.82, 0.62) * flake * on * (0.07 + 0.3 * tw + 5.0 * glint) * light;

        col = aces(col * 0.82);
        col = pow(col, vec3(1.0 / 2.2));
        // Film grain.
        col += (hash(gl_FragCoord.xy + fract(uTime) * 91.0) - 0.5) * 0.03;
        gl_FragColor = vec4(col, 1.0);
    }
`;

const STAR_VERT = COMMON + LIGHTING + /* glsl */`
    attribute vec2 aUv;
    attribute vec3 aRnd;
    uniform float uPx;
    varying float vA;
    void main() {
        vec3 n; float f;
        vec3 p = curtain(aUv.x, aUv.y, n, f);
        p.z += 0.01;
        vec3 L = spotDir(p);
        vec3 H = normalize(L + vec3(0.0, 0.0, 1.0));
        vec3 fn = normalize(n + (aRnd - 0.5) * 1.4);
        float glint = pow(max(dot(fn, H), 0.0), 40.0);
        float tw = pow(0.5 + 0.5 * sin(uTime * (0.6 + 1.8 * aRnd.x) + aRnd.y * 50.0), 16.0);
        float light = min(spot(p), 1.2);
        vA = clamp(0.1 + 1.8 * glint + 0.6 * tw, 0.0, 1.4) * mix(0.5, 1.0, f) * light;
        gl_Position = projectionMatrix * modelViewMatrix * vec4(p, 1.0);
        gl_PointSize = uPx * (4.0 + 12.0 * aRnd.z) * (0.4 + 0.6 * min(vA, 1.0));
    }
`;

const STAR_FRAG = /* glsl */`
    varying float vA;
    void main() {
        vec2 c = gl_PointCoord - 0.5;
        float core = exp(-dot(c, c) * 160.0);
        float rays = exp(-abs(c.x) * 44.0) * exp(-c.y * c.y * 14.0)
                   + exp(-abs(c.y) * 44.0) * exp(-c.x * c.x * 14.0);
        float a = (core + rays * 0.5) * vA;
        gl_FragColor = vec4(vec3(1.0, 0.9, 0.76) * a, a);
    }
`;

// ── Scene ─────────────────────────────────────────────────────────────
async function start() {
    const THREE = await import(@json(asset('invite/ruby/three.module.min.js')));

    const renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: true, powerPreference: 'high-performance' });
    renderer.setClearColor(0x000000, 0);
    const scene = new THREE.Scene();
    const FOV = 30;
    const camera = new THREE.PerspectiveCamera(FOV, 1, 0.1, 20);
    camera.position.set(0, 0, 1 / Math.tan(THREE.MathUtils.degToRad(FOV / 2)));

    const shared = {
        uOpen: { value: 0 },
        uTime: { value: 0 },
        uHalfW: { value: 0.5 },
        uSwing: { value: 0 },
        uPx: { value: 1 },
    };
    const panelGeo = new THREE.PlaneGeometry(1, 1, 260, 64);
    const STARS = 650;

    [-1, 1].forEach((side) => {
        const uniforms = { ...shared, uSide: { value: side } };
        const panel = new THREE.Mesh(panelGeo, new THREE.ShaderMaterial({
            uniforms,
            vertexShader: PANEL_VERT,
            fragmentShader: PANEL_FRAG,
            side: THREE.DoubleSide,
        }));
        panel.frustumCulled = false;
        scene.add(panel);

        const starGeo = new THREE.BufferGeometry();
        const uvs = new Float32Array(STARS * 2);
        const rnd = new Float32Array(STARS * 3);
        for (let i = 0; i < STARS; i++) {
            uvs[i * 2] = Math.random() * 0.97;
            uvs[i * 2 + 1] = 0.04 + Math.random() * 0.94;
            rnd[i * 3] = Math.random();
            rnd[i * 3 + 1] = Math.random();
            rnd[i * 3 + 2] = Math.pow(Math.random(), 2.2);
        }
        starGeo.setAttribute('position', new THREE.BufferAttribute(new Float32Array(STARS * 3), 3));
        starGeo.setAttribute('aUv', new THREE.BufferAttribute(uvs, 2));
        starGeo.setAttribute('aRnd', new THREE.BufferAttribute(rnd, 3));
        const stars = new THREE.Points(starGeo, new THREE.ShaderMaterial({
            uniforms,
            vertexShader: STAR_VERT,
            fragmentShader: STAR_FRAG,
            transparent: true,
            depthTest: false,
            depthWrite: false,
            blending: THREE.AdditiveBlending,
        }));
        stars.frustumCulled = false;
        stars.renderOrder = 1;
        scene.add(stars);
    });

    function resize() {
        const w = section.clientWidth;
        const h = section.clientHeight;
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        renderer.setPixelRatio(dpr);
        renderer.setSize(w, h, false);
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
        shared.uHalfW.value = w / h;
        shared.uPx.value = dpr;
    }
    resize();
    window.addEventListener('resize', resize);

    const OPEN_S = 4.6;
    let openedAt = null;
    const clock = new THREE.Clock();
    // ?capture renders exact frames on demand (used to record the app's clip).
    const capture = new URLSearchParams(location.search).has('capture');
    let manualTime = null;

    function frame() {
        const t = manualTime ?? clock.getElapsedTime();
        shared.uTime.value = t;
        if (openedAt !== null) {
            const since = t - openedAt;
            shared.uOpen.value = Math.min(since / OPEN_S, 1);
            const after = since - OPEN_S * 0.85;
            shared.uSwing.value = after > 0
                ? 0.03 * Math.exp(-after * 1.5) * Math.sin(after * 4.0)
                : -0.02 * Math.sin(Math.PI * Math.min(since / OPEN_S, 1));
            showText(since);
        }
        renderer.render(scene, camera);
    }

    let running = false;
    function loop() {
        if (!running) return;
        frame();
        requestAnimationFrame(loop);
    }
    function setRunning(on) {
        if (capture) return;
        if (on === running) return;
        running = on;
        if (on) requestAnimationFrame(loop);
    }
    new IntersectionObserver((entries) => {
        setRunning(entries[0].isIntersecting);
    }, { threshold: 0 }).observe(section);

    frame();
    section.classList.add('gl-ready');
    playBackground();

    function open() {
        if (openedAt !== null) return;
        openedAt = clock.getElapsedTime();
        tap.classList.add('fade-out');
        document.body.classList.remove('locked');
        playBackground();
        if (navigator.vibrate) navigator.vibrate(12);
    }
    section.addEventListener('click', open);
    tap.addEventListener('click', (e) => { e.stopPropagation(); open(); });

    if (capture) {
        section.classList.add('capture');
        if (bgVideo) bgVideo.pause();
        window.__rubyCapture = {
            async at(t, openAt) {
                manualTime = t;
                openedAt = t >= openAt ? openAt : null;
                if (bgVideo && bgVideo.duration) {
                    const target = Math.max(0, t - openAt) % bgVideo.duration;
                    if (Math.abs(bgVideo.currentTime - target) > 0.001) {
                        await new Promise((resolve) => {
                            bgVideo.addEventListener('seeked', resolve, { once: true });
                            bgVideo.currentTime = target;
                            setTimeout(resolve, 1500);
                        });
                    }
                }
                frame();
                await new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)));
            },
        };
    }

    window.__rubyStage = {
        reset() {
            openedAt = null;
            shared.uOpen.value = 0;
            shared.uSwing.value = 0;
            showText(-1);
            tap.classList.remove('fade-out');
            document.body.classList.add('locked');
        },
    };
}

if (reduceMotion) {
    openWithoutCurtain();
} else {
    start().catch(() => openWithoutCurtain());
}
</script>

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

    // s: 0 at the outer edge (screen side) .. 1 at the inner edge (centre).
    // v: 0 bottom .. 1 top. Returns the point; nrm/fold describe the folds.
    vec3 curtain(float s, float v, out vec3 nrm, out float fold) {
        // The top leads and the hem follows, like a drawn stage curtain.
        float o = easeInOut(uOpen * 1.25 - (1.0 - v) * 0.25);
        // Closed, each panel crosses the centre a little so no light leaks.
        float w = mix(uHalfW + 0.08, uHalfW * 0.42, o);
        // Opened, the hem flares out a little towards the centre.
        w += o * uHalfW * 0.10 * (1.0 - v) * (1.0 - v);

        // Idle breathing, plus the swing of the hem after it stops.
        float sway = sin(uTime * 0.8 + v * 2.6 + uSide) * 0.004 * s
                   + uSwing * (1.0 - v) * s * s;

        // Irregular folds: the spacing wanders across the panel and the folds
        // fan out a little towards the hem, like heavy fabric on hooks.
        float n = 6.5;
        float amp = 0.03 + 0.06 * o;
        float warp = 0.035 * sin(s * 11.0 + uSide * 2.0) + 0.018 * sin(s * 27.0 + 1.3);
        float dwarp = 0.035 * 11.0 * cos(s * 11.0 + uSide * 2.0) + 0.018 * 27.0 * cos(s * 27.0 + 1.3);
        float fan = 1.0 + 0.06 * (1.0 - v);
        float ph = (s + warp) * fan * n * 2.0 * PI;
        float ph2 = s * n * 2.31 * 2.0 * PI + v * 1.4 + uSide * 1.3;
        float base = 0.5 + 0.5 * sin(ph);
        float depth = 0.8 + 0.35 * sin(s * 5.0 + uSide * 3.0);
        float z = amp * depth * (pow(base, 1.6) + 0.18 * sin(ph2));
        float dzds = amp * depth * (1.6 * pow(max(base, 0.001), 0.6) * 0.5 * cos(ph) * (1.0 + dwarp) * fan * n * 2.0 * PI
                   + 0.18 * cos(ph2) * n * 2.31 * 2.0 * PI);

        // Where the panels overlap at the centre, the right one hangs in front.
        z += step(0.0, uSide) * 0.03 * smoothstep(0.75, 1.0, s);
        float xo = s * w + sway;
        nrm = normalize(vec3(dzds * uSide / w, 0.0, 1.0));
        fold = base;
        return vec3(uSide * (uHalfW + 0.03 - xo), (v - 0.5) * 2.06, z);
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

const PANEL_FRAG = /* glsl */`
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

    void main() {
        vec3 N = normalize(vN);
        vec3 V = vec3(0.0, 0.0, 1.0);
        vec3 L = normalize(vec3(-0.2, 0.5, 1.0));

        // Velvet: dark where it faces you, glowing where the folds turn away.
        float diff = max(dot(N, L), 0.0);
        float rim = pow(1.0 - max(dot(N, V), 0.0), 2.0);
        vec3 base = vec3(0.52, 0.02, 0.05);
        vec3 col = base * (0.22 + 0.9 * diff);
        col += vec3(0.9, 0.08, 0.1) * rim * 0.8;
        col *= mix(0.22, 1.12, pow(vFold, 0.8));

        // Pile: fine vertical streaks.
        float nap = noise(vec2(vUv.x * 300.0, vUv.y * 14.0)) * 0.6 + noise(vec2(vUv.x * 80.0, vUv.y * 5.0)) * 0.4;
        col *= 0.84 + 0.3 * nap;

        // Stage light: strongest in the middle, falling off at the top and the hem.
        float light = 0.32 + 0.78 * smoothstep(1.2, 0.0, abs(vPos.y + 0.08));
        col *= light;

        // The inner edge rolls into shadow.
        col *= mix(1.0, 0.5, smoothstep(0.94, 1.0, vUv.x));

        // Fine glitter, fixed to the fabric.
        vec2 g = vec2(vUv.x * 64.0, vUv.y * 170.0);
        vec2 cell = floor(g);
        vec2 f = fract(g);
        vec2 rp = hash2(cell + uSide * 17.0);
        float on = step(0.68, hash(cell * 1.7 + 3.1));
        float flake = smoothstep(0.3, 0.0, length(f - (0.2 + 0.6 * rp)));
        vec3 fn = normalize(N + (vec3(hash2(cell + 5.3), hash(cell + 9.1)) - 0.5) * 1.5);
        float glint = pow(max(dot(reflect(-L, fn), V), 0.0), 28.0);
        float tw = pow(0.5 + 0.5 * sin(uTime * (1.2 + 3.5 * rp.x) + rp.y * 40.0), 6.0);
        col += vec3(1.0, 0.86, 0.72) * flake * on * (0.12 + 0.35 * tw + 2.6 * glint) * light;

        gl_FragColor = vec4(col, 1.0);
    }
`;

const STAR_VERT = COMMON + /* glsl */`
    attribute vec2 aUv;
    attribute vec3 aRnd;
    uniform float uPx;
    varying float vA;
    void main() {
        vec3 n; float f;
        vec3 p = curtain(aUv.x, aUv.y, n, f);
        p.z += 0.01;
        vec3 L = normalize(vec3(-0.2, 0.5, 1.0));
        vec3 fn = normalize(n + (aRnd - 0.5) * 1.3);
        float glint = pow(max(dot(reflect(-L, fn), vec3(0.0, 0.0, 1.0)), 0.0), 16.0);
        float tw = pow(0.5 + 0.5 * sin(uTime * (0.7 + 2.2 * aRnd.x) + aRnd.y * 50.0), 10.0);
        float light = 0.35 + 0.65 * smoothstep(1.2, 0.0, abs(p.y + 0.08));
        vA = clamp(0.12 + 1.5 * glint + 0.9 * tw, 0.0, 1.5) * mix(0.55, 1.0, f) * light;
        gl_Position = projectionMatrix * modelViewMatrix * vec4(p, 1.0);
        gl_PointSize = uPx * (5.0 + 11.0 * aRnd.z) * (0.45 + 0.55 * min(vA, 1.0));
    }
`;

const STAR_FRAG = /* glsl */`
    varying float vA;
    void main() {
        vec2 c = gl_PointCoord - 0.5;
        float core = exp(-dot(c, c) * 140.0);
        float rays = exp(-abs(c.x) * 40.0) * exp(-c.y * c.y * 16.0)
                   + exp(-abs(c.y) * 40.0) * exp(-c.x * c.x * 16.0);
        float a = (core + rays * 0.55) * vA;
        gl_FragColor = vec4(vec3(1.0, 0.9, 0.78) * a, a);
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
    const panelGeo = new THREE.PlaneGeometry(1, 1, 200, 48);
    const STARS = 230;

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

    function frame() {
        const t = clock.getElapsedTime();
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

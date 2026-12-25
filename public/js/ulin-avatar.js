(() => {
  'use strict';

  // Exact face landmarks on the 480x820 rest texture (locked 100% rigid to Blender Head bone!)
  const RIG = {
    w: 480,
    h: 820,
    leftEye:  { cx: 209.5, cy: 111.0, rx: 10.6, ry: 6.4 },
    rightEye: { cx: 249.5, cy: 110.0, rx: 12.2, ry: 7.0 },
    leftBrow: { x1: 198, y1: 95.5, cx: 208.5, cy: 92.8, x2: 218.5, y2: 95.0 },
    rightBrow:{ x1: 236.5, y1: 94.5, cx: 248.0, cy: 91.8, x2: 259.0, y2: 94.5 },
    mouth:    { cx: 230.5, cy: 144.0, w: 22.0 },
    leftCheek:  { cx: 196.5, cy: 127.0 },
    rightCheek: { cx: 260.5, cy: 126.0 },
    colors: {
      lash: '#24140b',
      irisDark: '#3f200f',
      irisMid: '#8a522a',
      irisLight: '#cc8944',
      pupil: '#1d0e06',
      sclera: '#fffdf7',
      scleraShadow: '#e0d3c2',
      mouthIn: '#7e332d',
      tongue: '#cc7a72',
      blush: 'rgba(218, 114, 96, ',
    },
  };

  const ASSETS = {
    rigJson:   '/images/mascot/rig/sari-mesh-rig.json?v=8',
    texLight:  '/images/mascot/rig/sari-atlas-light.png?v=8',
    texDark:   '/images/mascot/rig/sari-atlas-dark.png?v=8',
    hairBangs: '/images/mascot/rig/hair-bangs.png?v=8',
    handLRel:  '/images/mascot/rig/hand-L-relaxed.png?v=8',
    handRRel:  '/images/mascot/rig/hand-R-relaxed.png?v=8',
    handFist:  '/images/mascot/rig/hand-fist.png?v=10',
    handSpeak: '/images/mascot/rig/hand-speaking.png?v=9',
    handThink: '/images/mascot/rig/hand-think.png?v=9',
    handShy:   '/images/mascot/rig/hand-shy.png?v=10',
    handHt:    '/images/mascot/rig/hand-ht.png?v=10',
    miniLight: '/images/mascot/sari-mini-light.png?v=8',
    miniDark:  '/images/mascot/sari-mini-dark.png?v=8',
  };

  const STATE_LABELS = {
    idle: 'Siaga',
    wave: 'Senang',
    happy: 'Senang',
    shy: 'Malu',
    angry: 'Marah',
    sad: 'Sedih',
    listening: 'Menyimak',
    thinking: 'Berpikir',
    speaking: 'Menjawab',
    alert: 'Waspada',
  };

  const DEFAULT_CAPTIONS = {
    idle: 'Posko Samarinda siap. Tulis kode tiket atau tanyakan layanan di bawah.',
    wave: 'Halo! Senang bisa membantu di Meja Bantu ULIN hari ini.',
    happy: 'Siap! Semuanya berjalan lancar dan tercatat rapi.',
    shy: 'E-eh, terima kasih banyak... saya hanya menjalankan tugas posko.',
    angry: 'Awas ya, laporan darurat tidak boleh ditunda tanpa alasan jelas!',
    sad: 'Ikut prihatin... semoga kondisi warga Samarinda lekas membaik.',
    listening: 'Saya menyimak catatan atau pertanyaan Anda.',
    thinking: 'Sebentar, saya periksa berkas dan stok posko dulu...',
    speaking: 'Berikut rangkuman terbaru dari catatan posko ULIN.',
    alert: 'Perhatian! Ada tiket prioritas tinggi atau stok posko menipis.',
  };

  // Anatomically researched human arm poses (ua=UpperArm, fa=Forearm, hd=Hand; rad 2D screen, +=CW, -=CCW)
  // faScaleL/R simulate subtle perspective foreshortening when forearms bend forward/inward!
  const EXPR_PARAMS = {
    idle:      { browLY: 0,    browLAng: 0,     browRY: 0,    browRAng: 0,     browCurve: 0,    eyeOpen: 1.0,  happyArc: 0, pupilScale: 1.0,  gazeX: 0,    gazeY: 0,    headTilt: 0,     neckTilt: 0,     headY: 0,    mouthSmile: 0.45, mouthOpen: 0,    mouthW: 1.0,  blush: 0.14, blushLines: 0, tears: 0, angerVein: 0, sparkles: 0, uaL:  0.02, faL: -0.04, hdL:  0.00, faScaleL: 1.00, uaR: -0.02, faR:  0.04, hdR:  0.00, faScaleR: 1.00 },
    happy:     { browLY: -3,   browLAng: -0.1,  browRY: -3,   browRAng: 0.1,   browCurve: 2.2,  eyeOpen: 0.1,  happyArc: 1, pupilScale: 1.0,  gazeX: 0,    gazeY: 0,    headTilt: -0.05, neckTilt: -0.03, headY: -2.5, mouthSmile: 1.0,  mouthOpen: 0.56, mouthW: 1.15, blush: 0.48, blushLines: 0, tears: 0, angerVein: 0, sparkles: 1, uaL:  0.36, faL: -1.96, hdL:  0.14, faScaleL: 0.89, uaR: -0.36, faR:  2.00, hdR: -0.14, faScaleR: 0.89 },
    wave:      { browLY: -3,   browLAng: -0.1,  browRY: -3,   browRAng: 0.1,   browCurve: 2.2,  eyeOpen: 0.1,  happyArc: 1, pupilScale: 1.0,  gazeX: 0,    gazeY: 0,    headTilt: -0.06, neckTilt: -0.03, headY: -2.5, mouthSmile: 1.0,  mouthOpen: 0.52, mouthW: 1.12, blush: 0.46, blushLines: 0, tears: 0, angerVein: 0, sparkles: 1, uaL:  0.38, faL: -2.00, hdL:  0.16, faScaleL: 0.89, uaR: -0.38, faR:  2.04, hdR: -0.16, faScaleR: 0.89 },
    shy:       { browLY: -1.5, browLAng: -0.22, browRY: -1.5, browRAng: 0.22,  browCurve: 1.0,  eyeOpen: 0.88, happyArc: 0, pupilScale: 1.04, gazeX: -3.2, gazeY: 1.2,  headTilt: 0.08,  neckTilt: 0.05,  headY: 2.2,  mouthSmile: 0.35, mouthOpen: 0.08, mouthW: 0.72, blush: 0.82, blushLines: 1, tears: 0, angerVein: 0, sparkles: 0, uaL:  0.12, faL: -0.82, hdL: -0.10, faScaleL: 0.93, uaR: -0.12, faR:  0.82, hdR:  0.10, faScaleR: 0.93 },
    angry:     { browLY: 4.0,  browLAng: 0.40,  browRY: 4.0,  browRAng: -0.40, browCurve: -1.2, eyeOpen: 0.76, happyArc: 0, pupilScale: 0.82, gazeX: 0,    gazeY: 0.4,  headTilt: -0.03, neckTilt: -0.02, headY: 2.0,  mouthSmile: -0.9, mouthOpen: 0.42, mouthW: 0.92, blush: 0.28, blushLines: 0, tears: 0, angerVein: 1, sparkles: 0, uaL:  0.38, faL: -1.04, hdL:  0.12, faScaleL: 0.92, uaR: -0.38, faR:  1.04, hdR: -0.12, faScaleR: 0.92 },
    sad:       { browLY: -0.5, browLAng: -0.34, browRY: -0.5, browRAng: 0.34,  browCurve: -0.5, eyeOpen: 0.74, happyArc: 0, pupilScale: 1.08, gazeX: 0.2,  gazeY: 2.2,  headTilt: 0.05,  neckTilt: 0.04,  headY: 4.8,  mouthSmile: -0.78,mouthOpen: 0.05, mouthW: 0.78, blush: 0.20, blushLines: 0, tears: 1, angerVein: 0, sparkles: 0, uaL: -0.02, faL: -0.06, hdL:  0.06, faScaleL: 1.00, uaR:  0.02, faR:  0.06, hdR: -0.06, faScaleR: 1.00 },
    thinking:  { browLY: -2.2, browLAng: -0.14, browRY: 1.0,  browRAng: 0.08,  browCurve: 1.0,  eyeOpen: 0.94, happyArc: 0, pupilScale: 0.95, gazeX: 3.1,  gazeY: -2.0, headTilt: -0.07, neckTilt: -0.04, headY: -1.0, mouthSmile: 0.05, mouthOpen: 0.02, mouthW: 0.68, blush: 0.12, blushLines: 0, tears: 0, angerVein: 0, sparkles: 0, uaL:  0.08, faL: -0.68, hdL:  0.06, faScaleL: 0.94, uaR: -0.22, faR:  1.88, hdR: -0.16, faScaleR: 0.90 },
    listening: { browLY: -1.2, browLAng: -0.06, browRY: -1.2, browRAng: 0.06,  browCurve: 1.2,  eyeOpen: 1.04, happyArc: 0, pupilScale: 1.04, gazeX: 0,    gazeY: 0.6,  headTilt: 0.04,  neckTilt: 0.02,  headY: 1.0,  mouthSmile: 0.30, mouthOpen: 0.0,  mouthW: 0.88, blush: 0.18, blushLines: 0, tears: 0, angerVein: 0, sparkles: 0, uaL:  0.07, faL: -0.22, hdL:  0.02, faScaleL: 0.98, uaR: -0.07, faR:  0.22, hdR: -0.02, faScaleR: 0.98 },
    alert:     { browLY: -3.5, browLAng: 0.18,  browRY: -3.5, browRAng: -0.18, browCurve: 0.5,  eyeOpen: 1.18, happyArc: 0, pupilScale: 0.78, gazeX: 0,    gazeY: 0,    headTilt: 0,     neckTilt: 0,     headY: -1.5, mouthSmile: -0.35,mouthOpen: 0.22, mouthW: 0.76, blush: 0.10, blushLines: 0, tears: 0, angerVein: 0, sparkles: 0, uaL:  0.14, faL: -0.32, hdL: -0.06, faScaleL: 0.96, uaR: -0.44, faR:  2.12, hdR: -0.20, faScaleR: 0.88 },
  };

  // Pose-specific hand shapes locked rigidly to Blender Hand_L / Hand_R world matrices
  const HAND_POSES = {
    idle:      { L: 'relaxed',  R: 'relaxed' },
    happy:     { L: 'fist',     R: 'fist' },
    wave:      { L: 'fist',     R: 'fist' },
    shy:       { L: 'shy_curl', R: 'shy_curl' },
    angry:     { L: 'fist',     R: 'fist' },
    sad:       { L: 'relaxed',  R: 'relaxed' },
    thinking:  { L: 'relaxed',  R: 'chin_think' },
    listening: { L: 'relaxed',  R: 'relaxed' },
    alert:     { L: 'fist',     R: 'ht_grip' },
  };

  function getTheme() {
    const root = document.documentElement;
    return (root.classList.contains('dark') || root.getAttribute('data-theme') === 'dark') ? 'dark' : 'light';
  }

  function lerp(a, b, t) {
    return a + (b - a) * t;
  }

  function loadImage(src) {
    return new Promise((resolve) => {
      const im = new Image();
      im.onload = () => resolve(im);
      im.onerror = () => resolve(null);
      im.src = src;
    });
  }

  // 2D affine matrix helper: [a, c, tx, b, d, ty] -> x' = a*x + c*y + tx, y' = b*x + d*y + ty
  function matMul(m1, m2) {
    return [
      m1[0]*m2[0] + m1[1]*m2[3],
      m1[0]*m2[1] + m1[1]*m2[4],
      m1[0]*m2[2] + m1[1]*m2[5] + m1[2],
      m1[3]*m2[0] + m1[4]*m2[3],
      m1[3]*m2[1] + m1[4]*m2[4],
      m1[3]*m2[2] + m1[4]*m2[5] + m1[5],
    ];
  }

  function matPivot(px, py, tx, ty, rot, sx = 1, sy = 1) {
    const cs = Math.cos(rot);
    const sn = Math.sin(rot);
    const a = cs * sx;
    const b = sn * sx;
    const c = -sn * sy;
    const d = cs * sy;
    return [a, c, px + tx - (a * px + c * py), b, d, py + ty - (b * px + d * py)];
  }

  const osReducedMotion = Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

  const VALID_TTS_PRESETS = ['ono_anna', 'teto_vibe', 'remaja_ceria', 'tegas', 'aksesibilitas'];
  function readSavedVoicePreset() {
    try {
      const saved = window.localStorage?.getItem('ulin_sari_voice_preset') || 'ono_anna';
      return VALID_TTS_PRESETS.includes(saved) ? saved : 'ono_anna';
    } catch {
      return 'ono_anna';
    }
  }

  const rig = {
    mounted: false,
    loaded: false,
    open: false,
    compact: false,
    voiceEnabled: false,
    ttsPreset: readSavedVoicePreset(),
    audioEl: null,
    audioCtx: null,
    analyser: null,
    audioSource: null,
    timeData: null,
    freqData: null,
    audioUrl: null,
    ttsAbort: null,
    speechToken: 0,
    keepAliveTimer: null,
    activeUtterances: [],
    audioLipActive: false,
    userReducedMotion: false,
    theme: getTheme(),
    state: 'idle',
    baseExpr: 'idle',
    speaking: false,
    speakUntil: 0,
    rafId: null,
    startTime: performance.now(),
    lastFrame: performance.now(),
    pointerX: 0,
    pointerY: 0,
    curPtrX: 0,
    curPtrY: 0,
    // 2-stage damped spring physics for Blender chained hair bones
    hair1Angle: 0, hair1Vel: 0,
    hair2Angle: 0, hair2Vel: 0,
    // Auto-blink state (organic single + double blink!)
    blinkAmount: 0,
    blinkPhase: 0,
    blinkTimer: 0,
    doubleBlinkPending: false,
    nextBlinkAt: performance.now() + 2100,
    cur: { ...EXPR_PARAMS.idle },
    lastArmAngles: { uaL: 0, faL: 0, hdL: 0, uaR: 0, faR: 0, hdR: 0 },
    mouthOpenLive: 0,
    mouthWidthLive: 1,
    revertTimer: null,
    // Blender exported mesh data + WebGL state
    mesh: null,
    boneIdxByName: {},
    deformedPos: null,
    gl: null,
    glProg: null,
    glPosBuf: null,
    glUvBuf: null,
    glIdxBuf: null,
    glTexLight: null,
    glTexDark: null,
    glCanvas: null,
    faceCanvas: null,
    imgs: {},
    els: {},
    themeObserver: null,
  };

  function isMotionReduced() {
    return osReducedMotion
      || rig.userReducedMotion
      || document.documentElement.getAttribute('data-a11y-motion') === 'reduce';
  }

  function isDeafVisual() {
    return document.documentElement.getAttribute('data-a11y-deaf') === 'true';
  }

  function renderMiniPortrait() {
    const src = getTheme() === 'dark' ? ASSETS.miniDark : ASSETS.miniLight;
    return `<img src="${src}" alt="" class="av-mini-img" draggable="false" width="42" height="42">`;
  }

  function refreshMiniPortraits() {
    const src = getTheme() === 'dark' ? ASSETS.miniDark : ASSETS.miniLight;
    document.querySelectorAll('.av-mini-img').forEach((img) => {
      if (img.getAttribute('src') !== src) img.setAttribute('src', src);
    });
  }

  function syncTheme() {
    const next = getTheme();
    const changed = next !== rig.theme;
    rig.theme = next;
    refreshMiniPortraits();
    if (changed && rig.mounted) drawFrame((performance.now() - rig.startTime) / 1000);
  }

  function syncExprButtons() {
    const active = rig.baseExpr === 'happy' ? 'wave' : rig.baseExpr;
    document.querySelectorAll('[data-sari-expr]').forEach((btn) => {
      const on = btn.getAttribute('data-sari-expr') === active;
      btn.classList.toggle('active', on);
      btn.setAttribute('aria-pressed', String(on));
    });
  }

  function applyStateVisuals() {
    const displayKey = rig.speaking ? 'speaking' : rig.baseExpr;
    if (rig.els.stage) {
      rig.els.stage.className = `avatar-stage state-${displayKey}${rig.compact ? ' is-compact' : ''}`;
    }
    if (rig.els.statusText) {
      rig.els.statusText.textContent = rig.speaking ? STATE_LABELS.speaking : (STATE_LABELS[rig.baseExpr] || 'Siaga');
    }
    syncExprButtons();
  }

  function setExpression(expr, opts = {}) {
    if (!EXPR_PARAMS[expr]) expr = 'idle';
    clearTimeout(rig.revertTimer);
    rig.baseExpr = expr;
    rig.state = rig.speaking ? 'speaking' : expr;
    applyStateVisuals();
    if (rig.els.caption) {
      rig.els.caption.textContent = opts.caption || DEFAULT_CAPTIONS[expr] || DEFAULT_CAPTIONS.idle;
    }
    if (opts.autoRevertMs && opts.autoRevertMs > 0) {
      rig.revertTimer = setTimeout(() => {
        if (!rig.speaking && rig.baseExpr === expr) setExpression('idle');
      }, opts.autoRevertMs);
    }
    if (isMotionReduced()) {
      rig.cur = { ...EXPR_PARAMS[rig.baseExpr] };
      rig.blinkAmount = 0;
      rig.mouthOpenLive = rig.cur.mouthOpen;
      drawFrame((performance.now() - rig.startTime) / 1000);
    }
  }

  function setState(next, opts = {}) {
    if (!STATE_LABELS[next]) next = 'idle';
    clearTimeout(rig.revertTimer);
    if (next === 'speaking') {
      rig.speaking = true;
      rig.state = 'speaking';
      if (opts.baseExpr && EXPR_PARAMS[opts.baseExpr]) rig.baseExpr = opts.baseExpr;
      applyStateVisuals();
      if (rig.els.caption) rig.els.caption.textContent = opts.caption || DEFAULT_CAPTIONS.speaking;
      if (!opts.keepSpeaking) {
        const dur = opts.durationMs || 2800;
        rig.speakUntil = performance.now() + dur;
        rig.revertTimer = setTimeout(() => {
          rig.speaking = false;
          rig.state = rig.baseExpr;
          applyStateVisuals();
          if (rig.els.caption) rig.els.caption.textContent = DEFAULT_CAPTIONS[rig.baseExpr] || DEFAULT_CAPTIONS.idle;
          if (isMotionReduced()) drawFrame((performance.now() - rig.startTime) / 1000);
        }, dur);
      }
      return;
    }
    rig.speaking = false;
    rig.state = next;
    rig.baseExpr = EXPR_PARAMS[next] ? next : 'idle';
    applyStateVisuals();
    if (rig.els.caption) rig.els.caption.textContent = opts.caption || DEFAULT_CAPTIONS[next] || DEFAULT_CAPTIONS.idle;
    if (opts.autoRevertMs && opts.autoRevertMs > 0) {
      rig.revertTimer = setTimeout(() => {
        if (!rig.speaking && rig.baseExpr === next) setState('idle');
      }, opts.autoRevertMs);
    } else if (next === 'wave') {
      rig.revertTimer = setTimeout(() => {
        if (!rig.speaking && rig.baseExpr === 'wave') setState('idle');
      }, 2400);
    }
    if (isMotionReduced()) {
      rig.cur = { ...EXPR_PARAMS[rig.baseExpr] };
      rig.mouthOpenLive = rig.cur.mouthOpen;
      drawFrame((performance.now() - rig.startTime) / 1000);
    }
  }

  // =========================================================================
  // NATIVE WEBGL1 LINEAR BLEND SKINNING SETUP (Zero external libraries!)
  // =========================================================================
  function createGlTexture(gl, img) {
    const tex = gl.createTexture();
    gl.bindTexture(gl.TEXTURE_2D, tex);
    gl.pixelStorei(gl.UNPACK_PREMULTIPLY_ALPHA_WEBGL, true);
    gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, img);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
    return tex;
  }

  function initWebGL() {
    const canvas = rig.glCanvas;
    if (!canvas || !rig.mesh || !rig.imgs.texLight) return;
    const gl = canvas.getContext('webgl', { alpha: true, antialias: true, premultipliedAlpha: true });
    if (!gl) return;

    const vsSrc = `
      attribute vec2 aPos;
      attribute vec2 aUv;
      uniform vec2 uScale;
      uniform vec2 uOffset;
      uniform vec2 uViewport;
      varying vec2 vUv;
      varying float vRigY;
      void main() {
        vec2 screen = aPos * uScale + uOffset;
        vec2 clip = (screen / uViewport) * 2.0 - 1.0;
        gl_Position = vec4(clip.x, -clip.y, 0.0, 1.0);
        vUv = aUv;
        vRigY = aPos.y;
      }
    `;
    const fsSrc = `
      precision mediump float;
      uniform sampler2D uTex;
      uniform float uMaxRigY;
      varying vec2 vUv;
      varying float vRigY;
      void main() {
        if (vRigY > uMaxRigY) discard;
        gl_FragColor = texture2D(uTex, vUv);
      }
    `;

    const compile = (type, src) => {
      const sh = gl.createShader(type);
      gl.shaderSource(sh, src);
      gl.compileShader(sh);
      if (!gl.getShaderParameter(sh, gl.COMPILE_STATUS)) return null;
      return sh;
    };
    const vs = compile(gl.VERTEX_SHADER, vsSrc);
    const fs = compile(gl.FRAGMENT_SHADER, fsSrc);
    if (!vs || !fs) return;
    const prog = gl.createProgram();
    gl.attachShader(prog, vs);
    gl.attachShader(prog, fs);
    gl.linkProgram(prog);
    if (!gl.getProgramParameter(prog, gl.LINK_STATUS)) return;

    rig.gl = gl;
    rig.glProg = prog;
    rig.glPosBuf = gl.createBuffer();
    rig.glUvBuf = gl.createBuffer();
    rig.glIdxBuf = gl.createBuffer();

    const uvArr = new Float32Array(rig.mesh.uvs);
    gl.bindBuffer(gl.ARRAY_BUFFER, rig.glUvBuf);
    gl.bufferData(gl.ARRAY_BUFFER, uvArr, gl.STATIC_DRAW);

    const idxArr = new Uint16Array(rig.mesh.indices);
    gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, rig.glIdxBuf);
    gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, idxArr, gl.STATIC_DRAW);

    rig.deformedPos = new Float32Array(rig.mesh.positions.length);
    gl.bindBuffer(gl.ARRAY_BUFFER, rig.glPosBuf);
    gl.bufferData(gl.ARRAY_BUFFER, rig.deformedPos, gl.DYNAMIC_DRAW);

    rig.glTexLight = createGlTexture(gl, rig.imgs.texLight);
    rig.glTexDark = rig.imgs.texDark ? createGlTexture(gl, rig.imgs.texDark) : rig.glTexLight;

    gl.enable(gl.BLEND);
    gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
  }

  // Compute hierarchical 2D world matrices matching Blender RIG_Sari bone hierarchy!
  function solveBones(t) {
    const p = rig.cur;
    const reduced = isMotionReduced();
    const bones = rig.mesh.bones;
    const idx = rig.boneIdxByName;

    const breathY = reduced ? 0 : Math.sin(t * 1.65) * 1.9;
    const joyY = (p.happyArc > 0.5 && !reduced) ? -Math.abs(Math.sin(t * 5.2)) * 3.8 : 0;
    const swayRot = reduced ? 0 : Math.sin(t * 0.85) * 0.010 + rig.curPtrX * 0.014;
    const angryShake = (p.angerVein > 0.5 && !reduced) ? Math.sin(t * 30) * 1.3 : 0;

    // Distribute head tilt smoothly across Neck (~38%) -> Head (~62%) => ZERO neck crease!
    const totalTilt = p.headTilt + p.neckTilt + (reduced ? 0 : rig.curPtrX * 0.085);
    const neckRot = totalTilt * 0.38;
    const headRot = totalTilt * 0.62 + (rig.speaking && !reduced ? Math.sin(t * 7.5) * 0.014 : 0);
    const headTy = p.headY * 0.55 + (rig.speaking && !reduced ? Math.sin(t * 8.4) * 0.85 : 0);

    // Damped spring angles for Blender chained 2-bone bob hair!
    const breeze = reduced ? 0 : Math.sin(t * 1.55) * 0.032;
    const h1 = reduced ? 0 : (rig.hair1Angle + breeze);
    const h2 = reduced ? 0 : (rig.hair2Angle + Math.sin(t * 1.55 - 0.8) * 0.052);

    // Articulated 3-bone arms & hands (anatomical greeting wave + inward conversational speaking gestures!)
    const isWaving = rig.baseExpr === 'wave' || rig.baseExpr === 'happy';
    const isShy = rig.baseExpr === 'shy';
    const isAlert = rig.baseExpr === 'alert';
    const isSpeaking = rig.speaking || performance.now() < rig.speakUntil;

    const breathUa = reduced ? 0 : Math.sin(t * 1.65) * 0.018;
    const breathFa = reduced ? 0 : Math.sin(t * 1.65 - 0.65) * 0.025;
    const breathHd = reduced ? 0 : Math.sin(t * 1.65 - 1.15) * 0.030;

    // Cheerful anime "Semangat / Siap!" dual fist-pump bounce (clean compact silhouettes!)
    const joyPumpL = (isWaving && !reduced) ? -Math.sin(t * 7.2) * 0.09 : 0;
    const joyPumpR = (isWaving && !reduced) ? Math.sin(t * 7.2 + 0.25) * 0.09 : 0;
    const joyUaL = (isWaving && !reduced) ? Math.sin(t * 7.2) * 0.04 : 0;
    const joyUaR = (isWaving && !reduced) ? -Math.sin(t * 7.2 + 0.25) * 0.04 : 0;
    const shyFidget = (isShy && !reduced) ? Math.sin(t * 3.8) * 0.045 : 0;

    // Natural chest/waist INWARD conversational gestures (never sideways wings!)
    const spActive = isSpeaking && !reduced && !isWaving && !isAlert;
    const speakUaL = spActive ? (0.14 + Math.sin(t * 2.8) * 0.04) : 0;
    const speakFaL = spActive ? (-0.54 - Math.max(0, Math.sin(t * 3.4 + 0.3)) * 0.22) : 0;
    const speakHdL = spActive ? Math.sin(t * 4.8) * 0.12 : 0;
    const speakUaR = spActive ? (-0.16 - Math.sin(t * 2.6 + 1.0) * 0.04) : 0;
    const speakFaR = spActive ? (0.58 + Math.max(0, Math.sin(t * 3.2 + 1.2)) * 0.22) : 0;
    const speakHdR = spActive ? -Math.sin(t * 4.6 + 0.7) * 0.14 : 0;

    const uaL = p.uaL + breathUa + joyUaL + speakUaL;
    const faL = p.faL + breathFa + shyFidget + joyPumpL + speakFaL;
    const hdL = p.hdL + breathHd + joyPumpL * 0.6 + speakHdL;
    const uaR = p.uaR - breathUa + joyUaR + speakUaR;
    const faR = p.faR - breathFa - shyFidget + joyPumpR + speakFaR;
    const hdR = p.hdR - breathHd + joyPumpR * 0.6 + speakHdR;
    const faScaleL = spActive ? Math.min(p.faScaleL, 0.92) : p.faScaleL;
    const faScaleR = spActive ? Math.min(p.faScaleR, 0.92) : p.faScaleR;
    rig.lastArmAngles = { uaL, faL, hdL, uaR, faR, hdR };

    const localMats = bones.map((b) => matPivot(b.x, b.y, 0, 0, 0, 1, 1));
    localMats[idx.Root]  = matPivot(bones[idx.Root].x, bones[idx.Root].y, angryShake, 0, swayRot * 0.35, 1, 1);
    localMats[idx.Spine] = matPivot(bones[idx.Spine].x, bones[idx.Spine].y, 0, breathY * 0.35 + joyY * 0.4, swayRot * 0.55, 1, 1);
    localMats[idx.Chest] = matPivot(bones[idx.Chest].x, bones[idx.Chest].y, 0, breathY * 0.75 + joyY * 0.65, swayRot * 0.35, 1 + (reduced ? 0 : Math.sin(t * 1.65) * 0.008), 1);
    localMats[idx.Neck]  = matPivot(bones[idx.Neck].x, bones[idx.Neck].y, 0, headTy * 0.35, neckRot, 1, 1);
    localMats[idx.Head]  = matPivot(bones[idx.Head].x, bones[idx.Head].y, 0, headTy * 0.65, headRot, 1, 1);
    localMats[idx.Hair_L_1] = matPivot(bones[idx.Hair_L_1].x, bones[idx.Hair_L_1].y, 0, 0, h1 * 0.85, 1, 1);
    localMats[idx.Hair_L_2] = matPivot(bones[idx.Hair_L_2].x, bones[idx.Hair_L_2].y, 0, 0, h2 * 1.15, 1, 1);
    localMats[idx.Hair_R_1] = matPivot(bones[idx.Hair_R_1].x, bones[idx.Hair_R_1].y, 0, 0, h1 * 0.85, 1, 1);
    localMats[idx.Hair_R_2] = matPivot(bones[idx.Hair_R_2].x, bones[idx.Hair_R_2].y, 0, 0, h2 * 1.15, 1, 1);
    localMats[idx.Hair_Bangs] = matPivot(bones[idx.Hair_Bangs].x, bones[idx.Hair_Bangs].y, 0, 0, h1 * 0.35, 1, 1);
    if (idx.UpperArm_L !== undefined) localMats[idx.UpperArm_L] = matPivot(bones[idx.UpperArm_L].x, bones[idx.UpperArm_L].y, 0, 0, uaL, 1, 1);
    if (idx.Forearm_L  !== undefined) localMats[idx.Forearm_L]  = matPivot(bones[idx.Forearm_L].x,  bones[idx.Forearm_L].y,  0, 0, faL, 1, faScaleL);
    if (idx.Hand_L     !== undefined) localMats[idx.Hand_L]     = matPivot(bones[idx.Hand_L].x,     bones[idx.Hand_L].y,     0, 0, hdL, 1, 1);
    if (idx.UpperArm_R !== undefined) localMats[idx.UpperArm_R] = matPivot(bones[idx.UpperArm_R].x, bones[idx.UpperArm_R].y, 0, 0, uaR, 1, 1);
    if (idx.Forearm_R  !== undefined) localMats[idx.Forearm_R]  = matPivot(bones[idx.Forearm_R].x,  bones[idx.Forearm_R].y,  0, 0, faR, 1, faScaleR);
    if (idx.Hand_R     !== undefined) localMats[idx.Hand_R]     = matPivot(bones[idx.Hand_R].x,     bones[idx.Hand_R].y,     0, 0, hdR, 1, 1);

    const worldMats = new Array(bones.length);
    for (let i = 0; i < bones.length; i++) {
      const pid = bones[i].parent;
      worldMats[i] = pid >= 0 ? matMul(worldMats[pid], localMats[i]) : localMats[i];
    }
    return worldMats;
  }

  function applySkinning(worldMats) {
    const pos = rig.mesh.positions;
    const bIdx = rig.mesh.boneIndices;
    const bWgt = rig.mesh.boneWeights;
    const out = rig.deformedPos;
    const count = pos.length / 2;

    for (let i = 0; i < count; i++) {
      const x = pos[i * 2];
      const y = pos[i * 2 + 1];
      let dx = 0;
      let dy = 0;
      const base = i * 4;
      for (let k = 0; k < 4; k++) {
        const w = bWgt[base + k];
        if (w <= 0) continue;
        const m = worldMats[bIdx[base + k]];
        dx += (m[0] * x + m[1] * y + m[2]) * w;
        dy += (m[3] * x + m[4] * y + m[5]) * w;
      }
      out[i * 2] = dx;
      out[i * 2 + 1] = dy;
    }
  }

  // =========================================================================
  // 2D FACIAL EXPRESSION OVERLAY (Locked to Exact Blender Head Bone Matrix!)
  // =========================================================================
  function drawAnimeEye(ctx, eye, isRight, p, blink, gazeX, gazeY) {
    const open = Math.max(0, Math.min(1.22, p.eyeOpen * (1 - blink)));
    ctx.save();
    ctx.translate(eye.cx, eye.cy);

    if (p.happyArc > 0.55) {
      ctx.strokeStyle = RIG.colors.lash;
      ctx.lineWidth = 2.6;
      ctx.lineCap = 'round';
      ctx.beginPath();
      ctx.moveTo(-eye.rx * 0.92, eye.ry * 0.25);
      ctx.quadraticCurveTo(0, -eye.ry * 1.15, eye.rx * 0.92, eye.ry * 0.25);
      ctx.stroke();
      ctx.restore();
      return;
    }

    if (open < 0.14) {
      ctx.strokeStyle = RIG.colors.lash;
      ctx.lineWidth = 2.4;
      ctx.lineCap = 'round';
      ctx.beginPath();
      ctx.moveTo(-eye.rx * 0.92, eye.ry * 0.12);
      ctx.quadraticCurveTo(0, eye.ry * 0.62, eye.rx * 0.92, eye.ry * 0.08);
      ctx.stroke();
      ctx.restore();
      return;
    }

    const ryOpen = eye.ry * Math.min(1.15, open);
    ctx.save();
    ctx.beginPath();
    ctx.moveTo(-eye.rx, 0);
    ctx.bezierCurveTo(-eye.rx * 0.85, -ryOpen * 1.15, eye.rx * 0.85, -ryOpen * 1.15, eye.rx, 0);
    ctx.bezierCurveTo(eye.rx * 0.85, ryOpen * 1.18, -eye.rx * 0.85, ryOpen * 1.18, -eye.rx, 0);
    ctx.closePath();
    ctx.fillStyle = RIG.colors.sclera;
    ctx.fill();
    ctx.clip();

    ctx.fillStyle = RIG.colors.scleraShadow;
    ctx.fillRect(-eye.rx - 2, -ryOpen - 2, eye.rx * 2 + 4, ryOpen * 0.56);

    const ix = gazeX;
    const iy = gazeY * 0.65;
    const irx = eye.rx * 0.54 * p.pupilScale;
    const iry = eye.ry * 0.88 * p.pupilScale;

    ctx.beginPath();
    ctx.ellipse(ix, iy, irx, iry, 0, 0, Math.PI * 2);
    ctx.fillStyle = RIG.colors.irisDark;
    ctx.fill();
    ctx.beginPath();
    ctx.ellipse(ix, iy + iry * 0.12, irx * 0.86, iry * 0.78, 0, 0, Math.PI * 2);
    ctx.fillStyle = RIG.colors.irisMid;
    ctx.fill();
    ctx.beginPath();
    ctx.ellipse(ix, iy + iry * 0.36, irx * 0.72, iry * 0.42, 0, 0, Math.PI);
    ctx.fillStyle = RIG.colors.irisLight;
    ctx.fill();
    ctx.beginPath();
    ctx.ellipse(ix, iy + 0.2, irx * 0.46, iry * 0.48, 0, 0, Math.PI * 2);
    ctx.fillStyle = RIG.colors.pupil;
    ctx.fill();

    ctx.fillStyle = '#fffdf8';
    ctx.beginPath();
    ctx.arc(ix + irx * 0.42, iy - iry * 0.36, Math.max(1.1, irx * 0.24), 0, Math.PI * 2);
    ctx.fill();
    ctx.beginPath();
    ctx.arc(ix - irx * 0.36, iy + iry * 0.38, Math.max(0.7, irx * 0.12), 0, Math.PI * 2);
    ctx.fill();

    if (p.tears > 0.25) {
      ctx.globalAlpha = Math.min(1, p.tears);
      ctx.fillStyle = 'rgba(235, 246, 255, 0.85)';
      ctx.beginPath();
      ctx.ellipse(0, eye.ry * 0.62, eye.rx * 0.62, eye.ry * 0.26, 0, 0, Math.PI * 2);
      ctx.fill();
      ctx.globalAlpha = 1;
    }
    ctx.restore();

    ctx.strokeStyle = RIG.colors.lash;
    ctx.lineWidth = isRight ? 2.8 : 2.5;
    ctx.lineCap = 'round';
    ctx.beginPath();
    ctx.moveTo(isRight ? -eye.rx * 1.02 : -eye.rx * 1.12, 0.3);
    ctx.bezierCurveTo(-eye.rx * 0.72, -ryOpen * 1.24, eye.rx * 0.72, -ryOpen * 1.24, isRight ? eye.rx * 1.14 : eye.rx * 0.98, -0.4);
    ctx.stroke();

    ctx.strokeStyle = 'rgba(43, 24, 14, 0.42)';
    ctx.lineWidth = 1.0;
    ctx.beginPath();
    ctx.moveTo(-eye.rx * 0.62, ryOpen * 0.88);
    ctx.quadraticCurveTo(0, ryOpen * 1.08, eye.rx * 0.62, ryOpen * 0.86);
    ctx.stroke();

    ctx.strokeStyle = 'rgba(130, 82, 54, 0.45)';
    ctx.lineWidth = 0.9;
    ctx.beginPath();
    ctx.moveTo(-eye.rx * 0.66, -ryOpen * 1.35);
    ctx.quadraticCurveTo(0, -ryOpen * 1.65, eye.rx * 0.66, -ryOpen * 1.32);
    ctx.stroke();

    if (p.tears > 0.45 && isRight) {
      const dropY = ryOpen * 0.9 + ((performance.now() * 0.015) % 8);
      ctx.fillStyle = 'rgba(186, 224, 248, 0.82)';
      ctx.beginPath();
      ctx.arc(eye.rx * 0.72, dropY, 1.8, 0, Math.PI * 2);
      ctx.fill();
    }
    ctx.restore();
  }

  function drawBrow(ctx, b, dy, angle, curve) {
    const midX = (b.x1 + b.x2) / 2;
    const midY = (b.y1 + b.y2) / 2;
    ctx.save();
    ctx.translate(midX, midY + dy);
    ctx.rotate(angle);
    ctx.strokeStyle = '#382115';
    ctx.lineWidth = 2.4;
    ctx.lineCap = 'round';
    ctx.beginPath();
    ctx.moveTo(b.x1 - midX, b.y1 - midY);
    ctx.quadraticCurveTo(b.cx - midX, b.cy - midY - curve, b.x2 - midX, b.y2 - midY);
    ctx.stroke();
    ctx.restore();
  }

  function drawMouth(ctx, p, openAmt, widthScale) {
    const m = RIG.mouth;
    const hw = (m.w * 0.5) * widthScale;
    const smile = p.mouthSmile * 5.2;
    const open = Math.max(0, Math.min(1, openAmt));
    ctx.save();
    ctx.translate(m.cx, m.cy);

    if (open > 0.1) {
      const oh = 2.2 + open * 8.2;
      ctx.beginPath();
      if (p.mouthSmile >= -0.25) {
        ctx.moveTo(-hw, -smile * 0.25);
        ctx.quadraticCurveTo(0, -smile * 0.12 + 0.6, hw, -smile * 0.25);
        ctx.quadraticCurveTo(hw * 0.82, oh + smile * 0.16, 0, oh + smile * 0.26);
        ctx.quadraticCurveTo(-hw * 0.82, oh + smile * 0.16, -hw, -smile * 0.25);
      } else {
        ctx.moveTo(-hw, 2.2);
        ctx.quadraticCurveTo(0, -2.5, hw, 2.2);
        ctx.quadraticCurveTo(hw * 0.7, oh * 0.9, 0, oh * 0.75);
        ctx.quadraticCurveTo(-hw * 0.7, oh * 0.9, -hw, 2.2);
      }
      ctx.closePath();
      ctx.fillStyle = RIG.colors.mouthIn;
      ctx.fill();
      ctx.save();
      ctx.clip();
      ctx.fillStyle = RIG.colors.tongue;
      ctx.beginPath();
      ctx.ellipse(0, oh + 0.5, hw * 0.7, oh * 0.55, 0, 0, Math.PI * 2);
      ctx.fill();
      if (open > 0.26 && p.mouthSmile > 0.1) {
        ctx.fillStyle = '#fffaf2';
        ctx.fillRect(-hw * 0.78, -4, hw * 1.56, 5.2);
      }
      ctx.restore();
      ctx.strokeStyle = '#6c3224';
      ctx.lineWidth = 1.6;
      ctx.lineJoin = 'round';
      ctx.stroke();
    } else {
      ctx.strokeStyle = '#6c3224';
      ctx.lineWidth = 1.85;
      ctx.lineCap = 'round';
      ctx.beginPath();
      ctx.moveTo(-hw * 0.85, -smile * 0.18);
      ctx.quadraticCurveTo(0, smile, hw * 0.85, -smile * 0.18);
      ctx.stroke();
    }
    ctx.strokeStyle = 'rgba(182, 108, 88, 0.35)';
    ctx.lineWidth = 1.0;
    ctx.beginPath();
    ctx.moveTo(-hw * 0.35, 3.6 + open * 6.5);
    ctx.quadraticCurveTo(0, 4.9 + open * 6.5, hw * 0.35, 3.6 + open * 6.5);
    ctx.stroke();
    ctx.restore();
  }

  function drawAnimeFx(ctx, p, t) {
    if (p.blush > 0.12) {
      for (const ch of [RIG.leftCheek, RIG.rightCheek]) {
        const g = ctx.createRadialGradient(ch.cx, ch.cy, 1, ch.cx, ch.cy, 16);
        g.addColorStop(0, `${RIG.colors.blush}${Math.min(0.62, p.blush * 0.58).toFixed(2)})`);
        g.addColorStop(1, `${RIG.colors.blush}0)`);
        ctx.fillStyle = g;
        ctx.beginPath();
        ctx.ellipse(ch.cx, ch.cy, 16, 8.5, 0, 0, Math.PI * 2);
        ctx.fill();
      }
    }
    if (p.blushLines > 0.2) {
      ctx.save();
      ctx.globalAlpha = Math.min(0.85, p.blushLines);
      ctx.strokeStyle = '#c85e50';
      ctx.lineWidth = 1.3;
      ctx.lineCap = 'round';
      for (const ch of [RIG.leftCheek, RIG.rightCheek]) {
        for (let i = -1; i <= 1; i++) {
          const ox = i * 5.2;
          ctx.beginPath();
          ctx.moveTo(ch.cx + ox - 2, ch.cy + 3.5);
          ctx.lineTo(ch.cx + ox + 2, ch.cy - 3.5);
          ctx.stroke();
        }
      }
      ctx.restore();
    }
    if (p.angerVein > 0.2) {
      ctx.save();
      ctx.globalAlpha = Math.min(1, p.angerVein);
      ctx.translate(278, 72);
      const pulse = 1 + Math.sin(t * 9) * 0.12;
      ctx.scale(pulse, pulse);
      ctx.strokeStyle = '#a82a23';
      ctx.lineWidth = 2.1;
      ctx.lineCap = 'round';
      for (const [sx, sy] of [[-1, -1], [1, -1], [1, 1], [-1, 1]]) {
        ctx.beginPath();
        ctx.moveTo(sx * 2.5, sy * 7.5);
        ctx.quadraticCurveTo(sx * 2.2, sy * 2.2, sx * 7.5, sy * 2.5);
        ctx.stroke();
      }
      ctx.restore();
    }
    if (p.sparkles > 0.2) {
      ctx.save();
      ctx.globalAlpha = Math.min(0.95, p.sparkles);
      ctx.fillStyle = '#e0a13a';
      const drawStar = (x, y, s) => {
        ctx.beginPath();
        ctx.moveTo(x, y - s);
        ctx.quadraticCurveTo(x, y, x + s, y);
        ctx.quadraticCurveTo(x, y, x, y + s);
        ctx.quadraticCurveTo(x, y, x - s, y);
        ctx.quadraticCurveTo(x, y, x, y - s);
        ctx.fill();
      };
      drawStar(166, 66, 6 + Math.sin(t * 5) * 1.4);
      drawStar(316, 78, 4.8 + Math.cos(t * 6) * 1.2);
      ctx.restore();
    }
  }

  // =========================================================================
  // UNIFIED-CONTOUR ANIME HANDS (Zero internal capsule seams!)
  // Local origin (0,0) = wrist pivot, +Y = outward along fingers away from cuff
  // Inner thumb sign (palm facing viewer): side==='L' => +1, side==='R' => -1
  // =========================================================================
  function drawAnatomicalHand(ctx, side, pose, handMat, bonePivot) {
    if (!handMat || !bonePivot) return;
    ctx.save();
    ctx.transform(handMat[0], handMat[3], handMat[1], handMat[4], handMat[2], handMat[5]);
    ctx.translate(bonePivot.x, bonePivot.y);

    if (pose === 'relaxed') {
      const spr = side === 'L' ? rig.imgs.handLRel : rig.imgs.handRRel;
      if (spr) {
        ctx.drawImage(spr, -40, -12, 80, 90);
        ctx.restore();
        return;
      }
    }

    // Prefer Nano Banana hand sprites (drawn as viewer's-right hand, thumb on LEFT -> mirror for side==='L'!)
    const nanoMap = {
      fist:          rig.imgs.handFist,
      speaking_open: rig.imgs.handSpeak,
      chin_think:    rig.imgs.handThink,
      shy_curl:      rig.imgs.handShy,
      ht_grip:       rig.imgs.handHt,
    };
    const nanoSpr = nanoMap[pose];
    if (nanoSpr) {
      ctx.scale(side === 'L' ? -1 : 1, 1);
      ctx.drawImage(nanoSpr, -40, -12, 80, 90);
      // Paint subtle sleeve cuff lip over the wrist seam so bare wrist edge never pokes out over the cuff!
      const cuffFill = rig.theme === 'dark' ? '#35302c' : '#f4ecdc';
      ctx.beginPath();
      ctx.moveTo(-14.5, -5.0);
      ctx.quadraticCurveTo(0, -2.5, 14.5, -5.0);
      ctx.lineTo(14.5, 0.2);
      ctx.quadraticCurveTo(0, 2.7, -14.5, 0.2);
      ctx.closePath();
      ctx.fillStyle = cuffFill;
      ctx.fill();
      ctx.beginPath();
      ctx.moveTo(-14.5, 0.2);
      ctx.quadraticCurveTo(0, 2.7, 14.5, 0.2);
      ctx.strokeStyle = '#2d1a0f';
      ctx.lineWidth = 1.35;
      ctx.lineCap = 'round';
      ctx.stroke();
      ctx.restore();
      return;
    }

    const skin = '#e9ba93';
    const shade = '#cf9468';
    const ink = '#2b180e';
    const crease = 'rgba(92, 46, 26, 0.58)';
    // Flip horizontally so palm-facing thumb always sits on the INNER side (toward Sari's face/body)
    ctx.scale(side === 'L' ? 1 : -1, 1);
    ctx.lineJoin = 'round';
    ctx.lineCap = 'round';

    // Note: ctx.save()/restore() does NOT save the active Canvas path, so we pass buildPathFn
    // and re-trace the silhouette before ctx.stroke() to ensure the outer ink outline is never overwritten!
    const finishSilhouette = (buildPathFn, drawShadeFn, drawLinesFn) => {
      buildPathFn();
      ctx.fillStyle = skin;
      ctx.fill();
      if (drawShadeFn) {
        ctx.save();
        ctx.clip();
        drawShadeFn();
        ctx.restore();
      }
      buildPathFn();
      ctx.strokeStyle = ink;
      ctx.lineWidth = 1.6;
      ctx.stroke();
      if (drawLinesFn) {
        ctx.strokeStyle = crease;
        ctx.lineWidth = 1.15;
        drawLinesFn();
      }
    };

    if (pose === 'open_palm') {
      finishSilhouette(
        () => {
          ctx.beginPath();
          ctx.moveTo(-8.5, -4);
          ctx.quadraticCurveTo(-11.5, 10, -11.5, 22);
          ctx.quadraticCurveTo(-14.0, 34, -15.5, 42.5);
          ctx.bezierCurveTo(-15.8, 45.2, -12.0, 45.6, -11.0, 42.5);
          ctx.quadraticCurveTo(-9.5, 34, -8.2, 27);
          ctx.quadraticCurveTo(-7.5, 40, -7.2, 52.0);
          ctx.bezierCurveTo(-7.0, 55.0, -3.0, 55.2, -2.5, 52.0);
          ctx.quadraticCurveTo(-2.0, 39, -1.6, 28);
          ctx.quadraticCurveTo(-0.5, 42, 0.4, 55.5);
          ctx.bezierCurveTo(0.8, 58.5, 4.8, 58.5, 5.2, 55.2);
          ctx.quadraticCurveTo(5.6, 41, 5.6, 27.5);
          ctx.quadraticCurveTo(8.0, 39, 10.2, 50.5);
          ctx.bezierCurveTo(10.8, 53.5, 14.4, 52.8, 14.2, 49.6);
          ctx.quadraticCurveTo(13.2, 36, 11.8, 23);
          ctx.quadraticCurveTo(15.5, 24.5, 22.8, 25.2);
          ctx.bezierCurveTo(25.6, 25.2, 26.0, 21.5, 23.0, 19.6);
          ctx.quadraticCurveTo(16.2, 15.2, 12.2, 9.5);
          ctx.quadraticCurveTo(10.8, 3, 8.5, -4);
          ctx.closePath();
        },
        () => {
          ctx.fillStyle = shade;
          ctx.globalAlpha = 0.50;
          ctx.fillRect(-16, -5, 32, 7.5);
          ctx.beginPath();
          ctx.ellipse(9.5, 16.5, 5.5, 9.0, -0.35, 0, Math.PI * 2);
          ctx.fill();
          ctx.globalAlpha = 1;
        },
        () => {
          ctx.beginPath();
          ctx.moveTo(8.5, 20.5);
          ctx.quadraticCurveTo(1.5, 24.0, -7.5, 22.5);
          ctx.stroke();
          ctx.beginPath();
          ctx.moveTo(11.8, 23.0);
          ctx.quadraticCurveTo(7.0, 17.5, 8.2, 10.5);
          ctx.stroke();
        }
      );
    } else if (pose === 'speaking_open') {
      finishSilhouette(
        () => {
          ctx.beginPath();
          ctx.moveTo(-8.5, -4);
          ctx.quadraticCurveTo(-11.0, 12, -10.5, 25);
          ctx.quadraticCurveTo(-11.5, 37, -10.2, 43.0);
          ctx.bezierCurveTo(-9.5, 45.8, -6.2, 46.0, -5.5, 43.5);
          ctx.quadraticCurveTo(-4.8, 49.0, -3.5, 50.5);
          ctx.bezierCurveTo(-2.5, 52.8, 0.8, 52.8, 1.5, 50.2);
          ctx.quadraticCurveTo(2.4, 52.2, 4.2, 52.2);
          ctx.bezierCurveTo(6.2, 52.2, 7.2, 49.5, 7.6, 45.0);
          ctx.quadraticCurveTo(9.2, 47.0, 11.2, 45.5);
          ctx.bezierCurveTo(12.8, 44.0, 12.6, 36.0, 11.4, 24.0);
          ctx.quadraticCurveTo(15.2, 23.0, 18.8, 21.5);
          ctx.bezierCurveTo(20.6, 20.6, 20.4, 17.6, 18.0, 15.8);
          ctx.quadraticCurveTo(13.8, 12.2, 11.0, 7.0);
          ctx.lineTo(8.5, -4);
          ctx.closePath();
        },
        () => {
          ctx.fillStyle = shade;
          ctx.globalAlpha = 0.45;
          ctx.fillRect(-14, -5, 28, 7);
          ctx.beginPath();
          ctx.ellipse(5, 24, 5.5, 11, 0.1, 0, Math.PI * 2);
          ctx.fill();
          ctx.globalAlpha = 1;
        },
        () => {
          for (const [x0, y0, x1, y1] of [[-5.5, 43.5, -5.2, 28], [1.5, 50.2, 1.4, 29], [7.6, 45.0, 7.0, 28]]) {
            ctx.beginPath();
            ctx.moveTo(x0, y0);
            ctx.lineTo(x1, y1);
            ctx.stroke();
          }
          ctx.beginPath();
          ctx.moveTo(11.4, 24.0);
          ctx.quadraticCurveTo(7.5, 18.0, 8.2, 11.0);
          ctx.stroke();
        }
      );
    } else if (pose === 'fist') {
      finishSilhouette(
        () => {
          ctx.beginPath();
          ctx.moveTo(-8.5, -4);
          ctx.quadraticCurveTo(-11.8, 9, -11.2, 21);
          ctx.quadraticCurveTo(-10.0, 29.5, 0.5, 30.0);
          ctx.quadraticCurveTo(11.5, 29.0, 12.0, 16.5);
          ctx.quadraticCurveTo(12.2, 6, 8.5, -4);
          ctx.closePath();
        },
        () => {
          ctx.fillStyle = shade;
          ctx.globalAlpha = 0.55;
          ctx.fillRect(-14, -5, 28, 7);
          ctx.beginPath();
          ctx.roundRect(-10, 17.5, 20, 11, 4);
          ctx.fill();
          ctx.globalAlpha = 1;
        },
        () => {
          for (const kx of [-5.2, 0.0, 5.2]) {
            ctx.beginPath();
            ctx.moveTo(kx, 18.5);
            ctx.lineTo(kx, 28.5);
            ctx.stroke();
          }
          ctx.beginPath();
          ctx.moveTo(10.5, 10.5);
          ctx.quadraticCurveTo(5.5, 17.5, -1.5, 16.5);
          ctx.quadraticCurveTo(-4.0, 16.0, -3.0, 13.0);
          ctx.stroke();
        }
      );
    } else if (pose === 'chin_think') {
      finishSilhouette(
        () => {
          ctx.beginPath();
          ctx.moveTo(-8.5, -4);
          ctx.quadraticCurveTo(-11.0, 12, -10.5, 24.5);
          ctx.quadraticCurveTo(-8.5, 30.5, 5.5, 29.0);
          ctx.quadraticCurveTo(8.5, 39.5, 10.2, 48.5);
          ctx.bezierCurveTo(10.8, 51.2, 14.2, 50.8, 14.0, 47.5);
          ctx.quadraticCurveTo(13.2, 35.0, 12.0, 22.0);
          ctx.quadraticCurveTo(16.0, 22.5, 19.5, 21.0);
          ctx.bezierCurveTo(21.2, 20.0, 21.0, 17.2, 18.5, 15.6);
          ctx.quadraticCurveTo(13.5, 12.0, 11.0, 6.5);
          ctx.lineTo(8.5, -4);
          ctx.closePath();
        },
        () => {
          ctx.fillStyle = shade;
          ctx.globalAlpha = 0.52;
          ctx.fillRect(-14, -5, 28, 7);
          ctx.beginPath();
          ctx.roundRect(-10, 19.5, 16.5, 9.5, 4);
          ctx.fill();
          ctx.globalAlpha = 1;
        },
        () => {
          for (const kx of [-5.2, 0.2]) {
            ctx.beginPath();
            ctx.moveTo(kx, 20.5);
            ctx.lineTo(kx, 28.5);
            ctx.stroke();
          }
          ctx.beginPath();
          ctx.moveTo(11.8, 22.0);
          ctx.quadraticCurveTo(7.0, 17.5, 8.2, 11.0);
          ctx.stroke();
        }
      );
    } else if (pose === 'shy_curl') {
      finishSilhouette(
        () => {
          ctx.beginPath();
          ctx.moveTo(-8.5, -4);
          ctx.quadraticCurveTo(-10.8, 12, -9.8, 25);
          ctx.quadraticCurveTo(-7.5, 38, -4.5, 41.0);
          ctx.bezierCurveTo(-2.5, 43.2, 2.5, 43.5, 5.5, 40.5);
          ctx.quadraticCurveTo(8.8, 37.0, 10.5, 24.5);
          ctx.quadraticCurveTo(14.5, 23.0, 15.8, 19.5);
          ctx.bezierCurveTo(16.2, 17.2, 13.5, 13.5, 10.8, 8.0);
          ctx.lineTo(8.5, -4);
          ctx.closePath();
        },
        () => {
          ctx.fillStyle = shade;
          ctx.globalAlpha = 0.45;
          ctx.fillRect(-14, -5, 28, 7);
          ctx.beginPath();
          ctx.ellipse(0, 31, 7, 8, 0, 0, Math.PI * 2);
          ctx.fill();
          ctx.globalAlpha = 1;
        },
        () => {
          for (const [x0, y0, x1, y1] of [[-4.2, 39.5, -4.5, 26], [0.5, 41.5, 0.2, 26], [5.2, 39.0, 5.0, 26]]) {
            ctx.beginPath();
            ctx.moveTo(x0, y0);
            ctx.lineTo(x1, y1);
            ctx.stroke();
          }
        }
      );
    } else {
      finishSilhouette(
        () => {
          ctx.beginPath();
          ctx.moveTo(-8.5, -4);
          ctx.quadraticCurveTo(-11.2, 10, -10.2, 23.5);
          ctx.quadraticCurveTo(-7.5, 34, 0.5, 34.5);
          ctx.quadraticCurveTo(9.0, 33.5, 10.8, 22.0);
          ctx.quadraticCurveTo(14.5, 20.5, 16.2, 17.5);
          ctx.bezierCurveTo(16.8, 15.0, 14.0, 11.5, 10.5, 7.0);
          ctx.lineTo(8.5, -4);
          ctx.closePath();
        },
        () => {
          ctx.fillStyle = shade;
          ctx.globalAlpha = 0.50;
          ctx.fillRect(-14, -5, 28, 7);
          ctx.beginPath();
          ctx.roundRect(-9, 21, 18, 12, 4);
          ctx.fill();
          ctx.globalAlpha = 1;
        },
        () => {
          for (const kx of [-4.2, 1.0, 5.8]) {
            ctx.beginPath();
            ctx.moveTo(kx, 22.5);
            ctx.lineTo(kx, 33.0);
            ctx.stroke();
          }
        }
      );
    }
    ctx.restore();
  }

  function drawFrame(t) {
    if (!rig.loaded || !rig.glCanvas || !rig.faceCanvas) return;
    const rect = rig.glCanvas.getBoundingClientRect();
    if (rect.width < 10 || rect.height < 10) return;

    const dpr = Math.min(2, window.devicePixelRatio || 1);
    const pw = Math.round(rect.width * dpr);
    const ph = Math.round(rect.height * dpr);
    if (rig.glCanvas.width !== pw || rig.glCanvas.height !== ph) {
      rig.glCanvas.width = pw;
      rig.glCanvas.height = ph;
    }
    if (rig.faceCanvas.width !== pw || rig.faceCanvas.height !== ph) {
      rig.faceCanvas.width = pw;
      rig.faceCanvas.height = ph;
    }

    // Stomach-up ("hanya sampai perut saja") framing: head top (~y=21) down to lower stomach (~y=342), strictly above belt (y=352+).
    const TOP_Y = 14;
    const STOMACH_Y = 342;
    const visibleH = STOMACH_Y - TOP_Y;
    const fitScale = Math.min(rect.width / 320, rect.height / visibleH);
    const drawX = (rect.width - RIG.w * fitScale) / 2;
    const drawY = Math.round(rect.height - STOMACH_Y * fitScale);

    const worldMats = solveBones(t);
    const headMat = worldMats[rig.boneIdxByName.Head];

    // 1. Draw Blender-weighted continuous mesh via native WebGL (ZERO cut seams, ZERO white flash!)
    if (rig.gl && rig.glProg) {
      applySkinning(worldMats);
      const gl = rig.gl;
      gl.viewport(0, 0, pw, ph);
      gl.clearColor(0, 0, 0, 0);
      gl.clear(gl.COLOR_BUFFER_BIT);
      gl.useProgram(rig.glProg);

      gl.bindBuffer(gl.ARRAY_BUFFER, rig.glPosBuf);
      gl.bufferSubData(gl.ARRAY_BUFFER, 0, rig.deformedPos);
      const aPos = gl.getAttribLocation(rig.glProg, 'aPos');
      gl.enableVertexAttribArray(aPos);
      gl.vertexAttribPointer(aPos, 2, gl.FLOAT, false, 0, 0);

      gl.bindBuffer(gl.ARRAY_BUFFER, rig.glUvBuf);
      const aUv = gl.getAttribLocation(rig.glProg, 'aUv');
      gl.enableVertexAttribArray(aUv);
      gl.vertexAttribPointer(aUv, 2, gl.FLOAT, false, 0, 0);

      gl.uniform2f(gl.getUniformLocation(rig.glProg, 'uScale'), fitScale, fitScale);
      gl.uniform2f(gl.getUniformLocation(rig.glProg, 'uOffset'), drawX, drawY);
      gl.uniform2f(gl.getUniformLocation(rig.glProg, 'uViewport'), rect.width, rect.height);
      gl.uniform1f(gl.getUniformLocation(rig.glProg, 'uMaxRigY'), STOMACH_Y);

      gl.activeTexture(gl.TEXTURE0);
      gl.bindTexture(gl.TEXTURE_2D, rig.theme === 'dark' ? rig.glTexDark : rig.glTexLight);
      gl.uniform1i(gl.getUniformLocation(rig.glProg, 'uTex'), 0);

      gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, rig.glIdxBuf);
      gl.drawElements(gl.TRIANGLES, rig.mesh.indices.length, gl.UNSIGNED_SHORT, 0);
    }

    // 2. Draw dynamic 2D face expressions transformed EXACTLY by Blender's live Head bone matrix!
    const ctx = rig.faceCanvas.getContext('2d');
    if (!ctx) return;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, rect.width, rect.height);

    // Fallback body & expression/hand clip strictly above stomach cutoff
    const fallbackTex = rig.theme === 'dark' ? rig.imgs.texDark : rig.imgs.texLight;
    const clipBottomY = Math.min(rect.height, Math.round(drawY + STOMACH_Y * fitScale));
    ctx.save();
    ctx.beginPath();
    ctx.rect(0, 0, rect.width, Math.max(0, clipBottomY));
    ctx.clip();
    ctx.translate(drawX, drawY);
    ctx.scale(fitScale, fitScale);
    if (!rig.gl && fallbackTex) ctx.drawImage(fallbackTex, 0, 0, 480, STOMACH_Y, 0, 0, 480, STOMACH_Y);

    // Lock face overlay to exact Head bone world matrix => 0.0px drift!
    ctx.save();
    ctx.transform(headMat[0], headMat[3], headMat[1], headMat[4], headMat[2], headMat[5]);
    const p = rig.cur;
    const reduced = isMotionReduced();
    drawAnimeFx(ctx, p, t);
    const gazeX = p.gazeX + (reduced ? 0 : rig.curPtrX * 2.8);
    const gazeY = p.gazeY + (reduced ? 0 : rig.curPtrY * 1.8);
    drawAnimeEye(ctx, RIG.leftEye, false, p, rig.blinkAmount, gazeX, gazeY);
    drawAnimeEye(ctx, RIG.rightEye, true, p, rig.blinkAmount, gazeX, gazeY);
    drawBrow(ctx, RIG.leftBrow, p.browLY, p.browLAng, p.browCurve);
    drawBrow(ctx, RIG.rightBrow, p.browRY, p.browRAng, p.browCurve);
    if (rig.imgs.hairBangs) {
      ctx.save();
      ctx.translate(reduced ? 0 : rig.hair1Angle * 4.5, 0);
      ctx.drawImage(rig.imgs.hairBangs, 0, 0);
      ctx.restore();
    }
    drawMouth(ctx, p, rig.mouthOpenLive, rig.mouthWidthLive);
    ctx.restore();

    // 3. Draw anatomically accurate pose-specific hands locked rigidly to Blender Hand_L / Hand_R!
    const hpBase = HAND_POSES[rig.baseExpr] || HAND_POSES.idle;
    const isSpeakingNow = rig.speaking || performance.now() < rig.speakUntil;
    const isWaveOrAlert = rig.baseExpr === 'wave' || rig.baseExpr === 'happy' || rig.baseExpr === 'alert';
    const handPoseL = (isSpeakingNow && !isWaveOrAlert) ? 'speaking_open' : hpBase.L;
    const handPoseR = (isSpeakingNow && !isWaveOrAlert) ? 'speaking_open' : hpBase.R;
    const idxHL = rig.boneIdxByName.Hand_L;
    const idxHR = rig.boneIdxByName.Hand_R;
    if (idxHL !== undefined) drawAnatomicalHand(ctx, 'L', handPoseL, worldMats[idxHL], rig.mesh.bones[idxHL]);
    if (idxHR !== undefined) drawAnatomicalHand(ctx, 'R', handPoseR, worldMats[idxHR], rig.mesh.bones[idxHR]);
    ctx.restore();
  }

  function updateBlink(now, dt) {
    if (rig.cur.happyArc > 0.5 || isMotionReduced()) {
      rig.blinkAmount = 0;
      rig.blinkPhase = 0;
      return;
    }
    if (rig.blinkPhase === 0) {
      if (now >= rig.nextBlinkAt) {
        rig.blinkPhase = 1;
        rig.blinkTimer = 0;
      }
    } else if (rig.blinkPhase === 1) {
      rig.blinkTimer += dt;
      rig.blinkAmount = Math.min(1, rig.blinkTimer / 0.068);
      if (rig.blinkAmount >= 1) {
        rig.blinkPhase = 2;
        rig.blinkTimer = 0;
      }
    } else if (rig.blinkPhase === 2) {
      rig.blinkTimer += dt;
      rig.blinkAmount = Math.max(0, 1 - rig.blinkTimer / 0.088);
      if (rig.blinkAmount <= 0) {
        rig.blinkPhase = 0;
        if (rig.doubleBlinkPending) {
          rig.doubleBlinkPending = false;
          rig.nextBlinkAt = now + 115;
        } else {
          rig.doubleBlinkPending = Math.random() < 0.24;
          rig.nextBlinkAt = now + 2400 + Math.random() * 2700;
        }
      }
    }
  }

  function tick(now) {
    if (!rig.open || isMotionReduced()) {
      rig.rafId = null;
      return;
    }
    const dt = Math.min(0.05, Math.max(0.001, (now - rig.lastFrame) / 1000));
    rig.lastFrame = now;
    const t = (now - rig.startTime) / 1000;

    // Smooth pointer tracking
    const ptrSmooth = 1 - Math.exp(-8.5 * dt);
    rig.curPtrX = lerp(rig.curPtrX, rig.pointerX, ptrSmooth);
    rig.curPtrY = lerp(rig.curPtrY, rig.pointerY, ptrSmooth);

    // Chained 2-bone damped spring physics for Blender bob hair!
    const targetH1 = -(rig.cur.headTilt + rig.curPtrX * 0.085) * 0.85;
    rig.hair1Vel += ((targetH1 - rig.hair1Angle) * 58 - rig.hair1Vel * 7.2) * dt;
    rig.hair1Angle += rig.hair1Vel * dt;
    const targetH2 = -rig.hair1Angle * 0.65 + targetH1 * 0.7;
    rig.hair2Vel += ((targetH2 - rig.hair2Angle) * 42 - rig.hair2Vel * 5.8) * dt;
    rig.hair2Angle += rig.hair2Vel * dt;

    // Smooth expression interpolation (numeric channels only)
    const target = EXPR_PARAMS[rig.baseExpr] || EXPR_PARAMS.idle;
    const exprSmooth = 1 - Math.exp(-10.0 * dt);
    for (const k of Object.keys(target)) {
      if (typeof target[k] === 'number') {
        rig.cur[k] = lerp(rig.cur[k], target[k], exprSmooth);
      }
    }

    // Zero-flash 60fps lip-sync (real-time Web Audio API RMS + vowel formant band ratio, with syllable fallback)
    if (rig.audioLipActive && rig.analyser && rig.audioEl && !rig.audioEl.paused && rig.timeData && rig.freqData) {
      rig.analyser.getByteTimeDomainData(rig.timeData);
      let sumSq = 0;
      for (let i = 0; i < rig.timeData.length; i += 1) {
        const v = (rig.timeData[i] - 128) / 128;
        sumSq += v * v;
      }
      const rms = Math.sqrt(sumSq / rig.timeData.length);
      const targetOpen = rms < 0.022 ? 0 : Math.min(1, Math.pow(Math.max(0, rms - 0.018) * 5.0, 0.85));

      rig.analyser.getByteFrequencyData(rig.freqData);
      let lowE = 0;
      let highE = 0;
      const nLow = Math.min(10, rig.freqData.length);
      const nMidEnd = Math.min(48, rig.freqData.length);
      for (let i = 2; i < nLow; i += 1) lowE += rig.freqData[i];
      for (let i = nLow; i < nMidEnd; i += 1) highE += rig.freqData[i];
      const ratio = (highE + 1) / (lowE + highE + 2);
      const targetWidth = targetOpen < 0.05 ? rig.cur.mouthW : Math.max(0.70, Math.min(1.18, 0.72 + ratio * 0.62));

      rig.mouthOpenLive = lerp(rig.mouthOpenLive, targetOpen, 1 - Math.exp(-26 * dt));
      rig.mouthWidthLive = lerp(rig.mouthWidthLive, targetWidth, 1 - Math.exp(-16 * dt));
    } else if (rig.speaking || now < rig.speakUntil) {
      const syllable = Math.max(0, Math.sin(t * 14.5) * 0.58 + Math.sin(t * 8.2) * 0.36 + 0.16);
      rig.mouthOpenLive = lerp(rig.mouthOpenLive, Math.min(1, syllable), 1 - Math.exp(-18 * dt));
      rig.mouthWidthLive = lerp(rig.mouthWidthLive, 0.85 + Math.sin(t * 6.5) * 0.22, 1 - Math.exp(-14 * dt));
    } else {
      rig.mouthOpenLive = lerp(rig.mouthOpenLive, rig.cur.mouthOpen, exprSmooth);
      rig.mouthWidthLive = lerp(rig.mouthWidthLive, rig.cur.mouthW, exprSmooth);
    }

    updateBlink(now, dt);
    drawFrame(t);
    rig.rafId = requestAnimationFrame(tick);
  }

  function startLoop() {
    if (isMotionReduced() || rig.rafId !== null || !rig.open) return;
    rig.lastFrame = performance.now();
    rig.rafId = requestAnimationFrame(tick);
  }

  function stopLoop() {
    if (rig.rafId !== null) {
      cancelAnimationFrame(rig.rafId);
      rig.rafId = null;
    }
  }

  function setReducedMotion(flag) {
    rig.userReducedMotion = Boolean(flag);
    if (isMotionReduced()) {
      stopLoop();
      rig.blinkAmount = 0;
      rig.cur = { ...EXPR_PARAMS[rig.baseExpr] };
      rig.mouthOpenLive = rig.cur.mouthOpen;
      drawFrame((performance.now() - rig.startTime) / 1000);
    } else if (rig.open) {
      startLoop();
    }
  }

  function syncVoiceButton() {
    if (!rig.els.voiceBtn) return;
    const blocked = isDeafVisual();
    rig.els.voiceBtn.classList.toggle('active', rig.voiceEnabled && !blocked);
    rig.els.voiceBtn.setAttribute('aria-pressed', String(rig.voiceEnabled && !blocked));
    rig.els.voiceBtn.textContent = blocked ? 'Suara Nonaktif' : (rig.voiceEnabled ? 'Suara Aktif' : 'Suara');
  }

  function setVoiceEnabled(flag, opts = {}) {
    rig.voiceEnabled = Boolean(flag);
    if (!rig.voiceEnabled) stopSpeech();
    syncVoiceButton();
    try {
      window.dispatchEvent(new CustomEvent('ulin:avatar-voice-change', { detail: { enabled: rig.voiceEnabled } }));
    } catch { /* ignore */ }
    if (!opts.silent) {
      setState('wave', {
        caption: rig.voiceEnabled ? 'Suara diaktifkan untuk balasan berikutnya.' : 'Mode senyap aktif. Teks balasan tetap tampil lengkap.',
        autoRevertMs: 1800,
      });
    }
    return rig.voiceEnabled;
  }

  function setVoicePreset(preset) {
    const next = VALID_TTS_PRESETS.includes(preset) ? preset : 'ono_anna';
    rig.ttsPreset = next;
    try { window.localStorage?.setItem('ulin_sari_voice_preset', next); } catch { /* ignore */ }
    return rig.ttsPreset;
  }

  function getVoicePreset() {
    return rig.ttsPreset;
  }

  const SILENT_WAV_URI = 'data:audio/wav;base64,UklGRigAAABXQVZFZm10IBIAAAABAAEARKwAAIhYAQACABAAAABkYXRhAgAAAAEA';
  let primerAudioEl = null;

  function ensureAudioEl() {
    if (!rig.audioEl) {
      rig.audioEl = new Audio();
      rig.audioEl.preload = 'auto';
    }
    return rig.audioEl;
  }

  function unlockAvatarAudio() {
    ensureAudioEl();
    try {
      if (!primerAudioEl) {
        primerAudioEl = new Audio(SILENT_WAV_URI);
        primerAudioEl.muted = true;
      }
      primerAudioEl.play().catch(() => {});
    } catch { /* ignore */ }

    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    if (AudioCtx && rig.audioCtx && rig.audioCtx.state === 'suspended') {
      try { rig.audioCtx.resume().catch(() => {}); } catch { /* ignore */ }
    }
  }

  async function ensureAudioAnalyser() {
    const audioEl = ensureAudioEl();
    if (rig.audioSource && rig.audioCtx) {
      if (rig.audioCtx.state === 'suspended') {
        try {
          await Promise.race([
            rig.audioCtx.resume(),
            new Promise((r) => setTimeout(r, 150)),
          ]);
        } catch { /* ignore */ }
      }
      return rig.audioCtx.state === 'running' ? rig.analyser : null;
    }

    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    if (!AudioCtx) return null;
    if (!rig.audioCtx) {
      rig.audioCtx = new AudioCtx();
    }
    if (rig.audioCtx.state === 'suspended') {
      try {
        await Promise.race([
          rig.audioCtx.resume(),
          new Promise((r) => setTimeout(r, 120)),
        ]);
      } catch { /* ignore */ }
    }
    // IMPORTANT: Never attach createMediaElementSource unless AudioContext is actively running,
    // otherwise browsers route audio into a suspended graph and silence output completely.
    if (rig.audioCtx.state !== 'running') {
      return null;
    }
    if (!rig.analyser) {
      rig.analyser = rig.audioCtx.createAnalyser();
      rig.analyser.fftSize = 256;
      rig.analyser.smoothingTimeConstant = 0.42;
      rig.timeData = new Uint8Array(rig.analyser.fftSize);
      rig.freqData = new Uint8Array(rig.analyser.frequencyBinCount);
    }
    if (!rig.audioSource) {
      try {
        rig.audioSource = rig.audioCtx.createMediaElementSource(audioEl);
        rig.audioSource.connect(rig.analyser);
        rig.analyser.connect(rig.audioCtx.destination);
      } catch {
        return null;
      }
    }
    return rig.analyser;
  }

  function stopKeepAlive() {
    if (rig.keepAliveTimer) {
      clearInterval(rig.keepAliveTimer);
      rig.keepAliveTimer = null;
    }
  }

  function startKeepAlive() {
    stopKeepAlive();
    if (!window.speechSynthesis) return;
    rig.keepAliveTimer = setInterval(() => {
      try {
        if (window.speechSynthesis.speaking && !window.speechSynthesis.paused) {
          window.speechSynthesis.pause();
          window.speechSynthesis.resume();
        } else if (!window.speechSynthesis.speaking) {
          stopKeepAlive();
        }
      } catch { /* ignore */ }
    }, 9000);
  }

  function stopSpeech(opts = {}) {
    rig.speechToken += 1;
    stopKeepAlive();
    if (!opts?.skipGlobalStop) {
      window.ulinSetPriorityTts?.(false);
    }
    if (rig.ttsAbort) {
      try { rig.ttsAbort.abort(); } catch { /* ignore */ }
      rig.ttsAbort = null;
    }
    if (rig.activeChunkSettle) {
      const settleNow = rig.activeChunkSettle;
      rig.activeChunkSettle = null;
      settleNow(false);
    }
    rig.audioLipActive = false;
    if (rig.audioEl) {
      try {
        rig.audioEl.onplaying = null;
        rig.audioEl.ontimeupdate = null;
        rig.audioEl.onended = null;
        rig.audioEl.onerror = null;
        rig.audioEl.pause();
        rig.audioEl.currentTime = 0;
        rig.audioEl.removeAttribute('src');
      } catch { /* ignore */ }
    }
    if (rig.audioUrl) {
      try { URL.revokeObjectURL(rig.audioUrl); } catch { /* ignore */ }
      rig.audioUrl = null;
    }
    rig.activeUtterances = [];
    try {
      if (window.speechSynthesis && (window.speechSynthesis.speaking || window.speechSynthesis.pending || window.speechSynthesis.paused)) {
        window.speechSynthesis.cancel();
        rig.synthCancelledAt = Date.now();
      }
    } catch { /* ignore */ }
  }

  function finishSpeakingState() {
    rig.audioLipActive = false;
    rig.speaking = false;
    rig.state = rig.baseExpr;
    window.ulinSetPriorityTts?.(false);
    applyStateVisuals();
    if (isMotionReduced()) drawFrame((performance.now() - rig.startTime) / 1000);
  }

  function splitAvatarText(text, maxLen, firstMaxLen = 0) {
    if (typeof window.ulinSplitTtsChunks === 'function') {
      return window.ulinSplitTtsChunks(text, maxLen, firstMaxLen);
    }
    const clean = String(text || '').replace(/\s+/g, ' ').trim();
    if (!clean) return [];
    const firstLimit = firstMaxLen > 0 ? firstMaxLen : maxLen;
    if (clean.length <= firstLimit) return [clean];
    const parts = clean.split(/(?<=[.!?;\n,])\s+/);
    const out = [];
    let cur = '';
    const limitFor = () => (out.length === 0 ? firstLimit : maxLen);
    for (const p of parts) {
      const s = p.trim();
      if (!s) continue;
      const limit = limitFor();
      if (s.length > limit) {
        if (cur) { out.push(cur); cur = ''; }
        for (let idx = 0; idx < s.length; idx += limitFor()) {
          out.push(s.slice(idx, idx + limitFor()));
        }
        continue;
      }
      const next = cur ? `${cur} ${s}` : s;
      if (next.length <= limit) {
        cur = next;
      } else {
        if (cur) out.push(cur);
        cur = s;
      }
    }
    if (cur) out.push(cur);
    return out;
  }

  function fallbackBrowserSpeak(clean, estMs, opts = {}, expectedToken = rig.speechToken) {
    if (rig.voiceEnabled && !isDeafVisual() && window.speechSynthesis && clean) {
      const chunks = splitAvatarText(clean, 180);
      if (!chunks.length) {
        finishSpeakingState();
        return;
      }
      let idx = 0;
      const playNext = () => {
        if (expectedToken !== rig.speechToken || !rig.voiceEnabled || isDeafVisual()) return;
        if (idx >= chunks.length) {
          stopKeepAlive();
          rig.activeUtterances = [];
          finishSpeakingState();
          return;
        }
        const sinceCancel = Date.now() - (rig.synthCancelledAt || 0);
        if (sinceCancel < 75) {
          setTimeout(() => {
            if (expectedToken === rig.speechToken) playNext();
          }, 75 - sinceCancel);
          return;
        }
        const chunkText = chunks[idx++];
        try {
          const u = new SpeechSynthesisUtterance(chunkText);
          u.lang = (window.ULIN_TTS_CONFIG && window.ULIN_TTS_CONFIG.lang) || 'id-ID';
          u.rate = rig.ttsPreset === 'aksesibilitas' ? 0.9 : Number((window.ULIN_TTS_CONFIG && window.ULIN_TTS_CONFIG.rate) || 1.02);
          rig.activeUtterances.push(u);

          let settled = false;
          let hasStarted = false;
          const queuedAt = Date.now();
          const settle = () => {
            if (settled) return;
            settled = true;
            rig.activeUtterances = rig.activeUtterances.filter((x) => x !== u);
            if (expectedToken === rig.speechToken) playNext();
          };

          const maxWait = Math.max(12000, chunkText.length * 165);
          const stallCheck = setInterval(() => {
            if (expectedToken !== rig.speechToken) {
              clearInterval(stallCheck);
              return;
            }
            if ((hasStarted || Date.now() - queuedAt > 3000) && !window.speechSynthesis.speaking && !window.speechSynthesis.pending) {
              clearInterval(stallCheck);
              clearTimeout(hardTimer);
              settle();
            }
          }, 900);
          const hardTimer = setTimeout(() => {
            clearInterval(stallCheck);
            settle();
          }, maxWait);

          u.onstart = () => {
            hasStarted = true;
            if (expectedToken !== rig.speechToken) return;
            window.ulinSetPriorityTts?.(true);
            setState('speaking', { keepSpeaking: true, baseExpr: opts.baseExpr });
          };
          u.onend = () => {
            clearInterval(stallCheck);
            clearTimeout(hardTimer);
            settle();
          };
          u.onerror = () => {
            clearInterval(stallCheck);
            clearTimeout(hardTimer);
            settle();
          };

          startKeepAlive();
          if (window.speechSynthesis.paused) {
            window.speechSynthesis.resume();
          }
          window.speechSynthesis.speak(u);
        } catch {
          finishSpeakingState();
        }
      };
      playNext();
      return;
    }
    setState('speaking', { durationMs: estMs, baseExpr: opts.baseExpr });
  }

  async function fetchAvatarTtsChunk(chunkText, opts, parentSignal) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const tCfg = window.ULIN_TTS_CONFIG || {};
    const timeoutCtrl = new AbortController();
    const abortFromParent = () => timeoutCtrl.abort();
    parentSignal?.addEventListener('abort', abortFromParent, { once: true });
    const timer = setTimeout(() => timeoutCtrl.abort(), 16000);
    try {
      const resp = await fetch('/panel/api/tts', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'audio/mpeg, application/json',
          ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
        },
        body: JSON.stringify({
          text: chunkText,
          profile: tCfg.profile || (opts.preset === 'aksesibilitas' ? 'artikulasi_pelan' : 'ramah_jelas'),
          speaker: tCfg.speaker || 'sari_wanita_id',
          rate: Number(tCfg.userRate || tCfg.rate || (rig.ttsPreset === 'aksesibilitas' ? 0.9 : 1.0)),
          preset: opts.preset || rig.ttsPreset,
        }),
        signal: timeoutCtrl.signal,
      });
      if (!resp.ok) return null;
      const ctype = (resp.headers.get('content-type') || '').toLowerCase();
      if (!ctype.startsWith('audio/')) return null;
      const blob = await resp.blob();
      return blob && blob.size > 256 ? blob : null;
    } finally {
      clearTimeout(timer);
      parentSignal?.removeEventListener('abort', abortFromParent);
    }
  }

  async function playBlobChunk(blob, chunkText, opts, myToken) {
    if (myToken !== rig.speechToken) return false;
    const url = URL.createObjectURL(blob);
    rig.audioUrl = url;
    await ensureAudioAnalyser();

    return new Promise((resolve) => {
      if (myToken !== rig.speechToken) {
        try { URL.revokeObjectURL(url); } catch { /* ignore */ }
        if (rig.audioUrl === url) rig.audioUrl = null;
        resolve(false);
        return;
      }

      const audioEl = ensureAudioEl();
      let settled = false;
      let startedPlaying = false;
      let maxTimer = null;
      let startupTimer = null;

      const cleanupChunk = (ok) => {
        if (settled) return;
        settled = true;
        if (maxTimer) clearTimeout(maxTimer);
        if (startupTimer) clearTimeout(startupTimer);
        if (rig.activeChunkSettle === cleanupChunk) rig.activeChunkSettle = null;
        audioEl.onloadedmetadata = null;
        audioEl.onplaying = null;
        audioEl.onended = null;
        audioEl.onerror = null;
        if (rig.audioUrl === url) {
          try { URL.revokeObjectURL(url); } catch { /* ignore */ }
          rig.audioUrl = null;
        }
        resolve(ok);
      };

      const scheduleMaxTimeout = (ms) => {
        if (maxTimer) clearTimeout(maxTimer);
        maxTimer = setTimeout(() => cleanupChunk(true), ms);
      };

      rig.activeChunkSettle = cleanupChunk;
      audioEl.muted = false;
      audioEl.onloadedmetadata = () => {
        if (Number.isFinite(audioEl.duration) && audioEl.duration > 0) {
          scheduleMaxTimeout(Math.ceil(audioEl.duration * 1000) + 4500);
        }
      };
      audioEl.onplaying = () => {
        startedPlaying = true;
        if (startupTimer) {
          clearTimeout(startupTimer);
          startupTimer = null;
        }
        if (myToken !== rig.speechToken || rig.audioUrl !== url) return;
        rig.audioLipActive = Boolean(rig.analyser && rig.audioCtx?.state === 'running');
        setState('speaking', { keepSpeaking: true, baseExpr: opts.baseExpr });
      };
      audioEl.onended = () => cleanupChunk(true);
      audioEl.onerror = () => cleanupChunk(false);

      scheduleMaxTimeout(Math.max(22000, chunkText.length * 240));
      startupTimer = setTimeout(() => {
        if (!startedPlaying && myToken === rig.speechToken) {
          cleanupChunk(false);
        }
      }, 4500);

      audioEl.src = url;
      const playPromise = audioEl.play();
      if (playPromise && typeof playPromise.catch === 'function') {
        playPromise.catch(() => cleanupChunk(false));
      }
    });
  }

  let activeStreamQueue = null;

  function beginStreamSpeech(opts = {}) {
    if (!rig.voiceEnabled || isDeafVisual()) {
      activeStreamQueue = null;
      return null;
    }
    window.ulinStopTts?.({ keepAvatar: true });
    stopSpeech();
    unlockAvatarAudio();

    const myToken = rig.speechToken;
    const ctrl = new AbortController();
    rig.ttsAbort = ctrl;
    window.ulinSetPriorityTts?.(true);

    const queue = {
      token: myToken,
      ctrl,
      opts,
      chunks: [],
      fetches: [],
      ended: false,
      wake: null,
    };
    activeStreamQueue = queue;

    (async () => {
      try {
        let cursor = 0;
        while (true) {
          if (myToken !== rig.speechToken) return;
          if (cursor < queue.chunks.length) {
            const chunkText = queue.chunks[cursor];
            const blob = await queue.fetches[cursor].catch(() => null);
            if (myToken !== rig.speechToken) return;
            if (!blob) {
              const remainingNow = queue.chunks.slice(cursor).join(' ');
              if (remainingNow) {
                fallbackBrowserSpeak(remainingNow, 3500, opts, myToken);
              } else {
                finishSpeakingState();
              }
              return;
            }
            const ok = await playBlobChunk(blob, chunkText, opts, myToken);
            if (myToken !== rig.speechToken) return;
            if (!ok) {
              fallbackBrowserSpeak(queue.chunks.slice(cursor).join(' '), 3500, opts, myToken);
              return;
            }
            cursor += 1;
            continue;
          }
          if (queue.ended) break;
          await new Promise((res) => { queue.wake = res; });
        }
        if (rig.ttsAbort === ctrl) rig.ttsAbort = null;
        if (activeStreamQueue === queue) activeStreamQueue = null;
        finishSpeakingState();
      } catch {
        if (activeStreamQueue === queue) activeStreamQueue = null;
        if (myToken === rig.speechToken) finishSpeakingState();
      }
    })();

    return myToken;
  }

  function pushStreamSentence(sentenceText, streamToken = null) {
    const clean = String(sentenceText || '').replace(/\*\*/g, '').replace(/\*/g, '').replace(/`/g, '').replace(/•/g, '').replace(/\s+/g, ' ').trim();
    if (!clean || !activeStreamQueue) return false;
    if (streamToken !== null && activeStreamQueue.token !== streamToken) return false;
    if (activeStreamQueue.token !== rig.speechToken || activeStreamQueue.ended) return false;

    const subChunks = splitAvatarText(clean, 260, activeStreamQueue.chunks.length === 0 ? 110 : 260);
    for (const part of subChunks) {
      activeStreamQueue.chunks.push(part);
      activeStreamQueue.fetches.push(fetchAvatarTtsChunk(part, activeStreamQueue.opts, activeStreamQueue.ctrl.signal));
    }
    if (typeof activeStreamQueue.wake === 'function') {
      const w = activeStreamQueue.wake;
      activeStreamQueue.wake = null;
      w();
    }
    return true;
  }

  function finishStreamSpeech(remainingText = '', streamToken = null, opts = {}) {
    const cleanRemaining = String(remainingText || '').replace(/\*\*/g, '').replace(/\*/g, '').replace(/`/g, '').replace(/•/g, '').replace(/\s+/g, ' ').trim();
    if (!activeStreamQueue || (streamToken !== null && activeStreamQueue.token !== streamToken)) {
      if (cleanRemaining) speak(cleanRemaining, opts);
      return;
    }
    if (cleanRemaining) {
      const parts = splitAvatarText(cleanRemaining, 280, activeStreamQueue.chunks.length === 0 ? 90 : 280);
      for (const part of parts) {
        activeStreamQueue.chunks.push(part);
        activeStreamQueue.fetches.push(fetchAvatarTtsChunk(part, activeStreamQueue.opts, activeStreamQueue.ctrl.signal));
      }
    }
    activeStreamQueue.ended = true;
    if (typeof activeStreamQueue.wake === 'function') {
      const w = activeStreamQueue.wake;
      activeStreamQueue.wake = null;
      w();
    }
  }

  async function speak(rawText, opts = {}) {
    const clean = String(rawText || '').replace(/\*\*/g, '').replace(/\*/g, '').replace(/`/g, '').replace(/•/g, '').replace(/\s+/g, ' ').trim().slice(0, 2200);
    const estMs = Math.min(7000, Math.max(1900, clean.length * 42));
    if (!rig.voiceEnabled || isDeafVisual() || !clean) {
      setState('speaking', { durationMs: estMs, baseExpr: opts.baseExpr });
      return;
    }

    window.ulinStopTts?.({ keepAvatar: true });
    stopSpeech();
    unlockAvatarAudio();
    const myToken = rig.speechToken;
    const ctrl = new AbortController();
    rig.ttsAbort = ctrl;
    window.ulinSetPriorityTts?.(true);

    const chunks = splitAvatarText(clean, 280, 90);
    try {
      const prefetchMap = new Map();
      const schedulePrefetch = (index) => {
        if (index < chunks.length && !prefetchMap.has(index)) {
          prefetchMap.set(index, fetchAvatarTtsChunk(chunks[index], opts, ctrl.signal).catch(() => null));
        }
      };

      schedulePrefetch(0);
      schedulePrefetch(1);

      for (let i = 0; i < chunks.length; i++) {
        if (myToken !== rig.speechToken) return;
        schedulePrefetch(i + 1);
        schedulePrefetch(i + 2);

        const blob = await prefetchMap.get(i);
        prefetchMap.delete(i);
        if (myToken !== rig.speechToken) return;

        if (!blob) {
          fallbackBrowserSpeak(chunks.slice(i).join(' '), estMs, opts, myToken);
          return;
        }

        const chunkOk = await playBlobChunk(blob, chunks[i], opts, myToken);
        if (myToken !== rig.speechToken) return;
        if (!chunkOk) {
          fallbackBrowserSpeak(chunks.slice(i).join(' '), estMs, opts, myToken);
          return;
        }
      }

      if (rig.ttsAbort === ctrl) rig.ttsAbort = null;
      finishSpeakingState();
    } catch {
      if (rig.ttsAbort === ctrl) rig.ttsAbort = null;
      if (myToken !== rig.speechToken) return;
      if (ctrl.signal.aborted && !rig.open) return;
      fallbackBrowserSpeak(clean, estMs, opts, myToken);
    }
  }

  function toggleVoice() {
    if (isDeafVisual() && !rig.voiceEnabled) {
      setState('idle', { caption: 'Mode Visual Tunarungu aktif. Nonaktifkan mode tersebut jika ingin suara otomatis.', autoRevertMs: 2600 });
      return false;
    }
    return setVoiceEnabled(!rig.voiceEnabled);
  }

  function toggleCompact() {
    rig.compact = !rig.compact;
    applyStateVisuals();
    if (rig.els.collapseBtn) rig.els.collapseBtn.textContent = rig.compact ? 'Luaskan' : 'Ringkas';
    if (!rig.compact && rig.open) drawFrame((performance.now() - rig.startTime) / 1000);
  }

  function setOpen(isOpen) {
    rig.open = Boolean(isOpen);
    if (rig.open) {
      syncTheme();
      drawFrame((performance.now() - rig.startTime) / 1000);
      startLoop();
    } else {
      stopLoop();
      stopSpeech();
    }
  }

  async function preloadAssets() {
    const [meshData, texLight, texDark, hairBangs, handLRel, handRRel, handFist, handSpeak, handThink, handShy, handHt] = await Promise.all([
      fetch(ASSETS.rigJson).then((r) => (r.ok ? r.json() : null)).catch(() => null),
      loadImage(ASSETS.texLight),
      loadImage(ASSETS.texDark),
      loadImage(ASSETS.hairBangs),
      loadImage(ASSETS.handLRel),
      loadImage(ASSETS.handRRel),
      loadImage(ASSETS.handFist),
      loadImage(ASSETS.handSpeak),
      loadImage(ASSETS.handThink),
      loadImage(ASSETS.handShy),
      loadImage(ASSETS.handHt),
    ]);
    rig.mesh = meshData;
    rig.imgs = { texLight, texDark, hairBangs, handLRel, handRRel, handFist, handSpeak, handThink, handShy, handHt };
    if (meshData && Array.isArray(meshData.bones)) {
      rig.boneIdxByName = {};
      meshData.bones.forEach((b, i) => { rig.boneIdxByName[b.name] = i; });
      initWebGL();
    }
    rig.loaded = Boolean(meshData && texLight);
    if (rig.open) drawFrame((performance.now() - rig.startTime) / 1000);
  }

  function buildStageBackdropSvg() {
    return `
      <div class="av-sprite-backdrop" aria-hidden="true">
        <svg viewBox="0 0 320 214" preserveAspectRatio="xMidYMid slice" class="av-sprite-bg-svg">
          <rect class="av-bg-paper" width="320" height="214"/>
          <g class="av-bg-plank">
            <rect x="0" y="0" width="44" height="214" opacity="0.45"/>
            <rect x="276" y="0" width="44" height="214" opacity="0.45"/>
            <line x1="44" y1="0" x2="44" y2="214" stroke-width="1"/>
            <line x1="276" y1="0" x2="276" y2="214" stroke-width="1"/>
          </g>
          <g class="av-bg-window">
            <rect class="av-window-mat" x="56" y="10" width="208" height="176" rx="8" stroke-width="1.2"/>
            <path class="av-bg-bridge" d="M56 146 L90 146 Q116 106 142 146 Q164 96 186 146 Q210 106 234 146 L264 146 L264 186 L56 186 Z" opacity="0.22"/>
            <path class="av-bg-bridge" d="M56 146 L264 146" fill="none" stroke-width="1.2" opacity="0.28"/>
          </g>
          <g class="av-bg-motif" fill="none" stroke-width="1.3" stroke-linecap="round" opacity="0.38">
            <path d="M12 22 C24 22 28 32 22 38 C18 42 12 38 14 33"/>
            <path d="M308 22 C296 22 292 32 298 38 C302 42 308 38 306 33"/>
            <path d="M12 166 L24 154 L36 166 L24 178 Z"/>
            <path d="M284 166 L296 154 L308 166 L296 178 Z"/>
          </g>
          <rect class="av-desk-sill" x="0" y="186" width="320" height="28" opacity="0.55"/>
          <line class="av-desk-line" x1="0" y1="186" x2="320" y2="186" stroke-width="1.2" opacity="0.45"/>
        </svg>
      </div>`;
  }

  function mountCanvases() {
    const stageSlot = document.getElementById('avatar-stage-canvas');
    if (stageSlot) {
      stageSlot.innerHTML = `${buildStageBackdropSvg()}<canvas id="sari-gl-canvas" class="sari-rig-canvas" aria-label="Ilustrasi Sari berbasis rig Blender 5.3"></canvas><canvas id="sari-face-canvas" class="sari-face-canvas" aria-hidden="true"></canvas>`;
      rig.glCanvas = document.getElementById('sari-gl-canvas');
      rig.faceCanvas = document.getElementById('sari-face-canvas');
    }
    const fabSlot = document.getElementById('chat-fab-avatar');
    if (fabSlot) fabSlot.innerHTML = renderMiniPortrait();
  }

  function mount() {
    if (rig.mounted) return;
    mountCanvases();
    rig.els = {
      stage: document.getElementById('avatar-stage'),
      canvasSlot: document.getElementById('avatar-stage-canvas'),
      statusText: document.getElementById('avatar-status-text'),
      caption: document.getElementById('avatar-caption'),
      voiceBtn: document.getElementById('btn-avatar-voice'),
      collapseBtn: document.getElementById('btn-avatar-collapse'),
    };

    window.addEventListener('pointermove', (e) => {
      if (!rig.open || isMotionReduced()) return;
      const vw = Math.max(1, window.innerWidth);
      const vh = Math.max(1, window.innerHeight);
      const rect = rig.els.stage?.getBoundingClientRect();
      const cx = rect ? rect.left + rect.width / 2 : vw - 220;
      const cy = rect ? rect.top + rect.height * 0.42 : vh - 460;
      rig.pointerX = Math.max(-1, Math.min(1, (e.clientX - cx) / Math.max(180, vw * 0.32)));
      rig.pointerY = Math.max(-1, Math.min(1, (e.clientY - cy) / Math.max(160, vh * 0.35)));
    }, { passive: true });

    rig.themeObserver = new MutationObserver(() => syncTheme());
    rig.themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class', 'data-theme'] });
    syncTheme();

    const greetCycle = ['wave', 'happy', 'listening'];
    let greetIdx = 0;
    const onInteract = () => {
      const expr = greetCycle[greetIdx % greetCycle.length];
      greetIdx += 1;
      setState(expr, { autoRevertMs: 2600 });
    };
    if (rig.els.canvasSlot) {
      rig.els.canvasSlot.addEventListener('click', onInteract);
      rig.els.canvasSlot.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); onInteract(); }
      });
    }

    if (rig.els.voiceBtn) rig.els.voiceBtn.addEventListener('click', toggleVoice);
    if (rig.els.collapseBtn) rig.els.collapseBtn.addEventListener('click', toggleCompact);
    window.addEventListener('resize', () => { if (rig.open) drawFrame((performance.now() - rig.startTime) / 1000); }, { passive: true });

    syncVoiceButton();
    applyStateVisuals();
    preloadAssets();
    rig.mounted = true;
  }

  window.UlinAvatar = {
    mount,
    setOpen,
    setState,
    setExpression,
    syncExprButtons,
    syncTheme,
    speak,
    beginStreamSpeech,
    pushStreamSentence,
    finishStreamSpeech,
    unlockAudio: unlockAvatarAudio,
    stopSpeech,
    toggleVoice,
    setVoiceEnabled,
    setVoicePreset,
    getVoicePreset,
    syncVoiceButton,
    setReducedMotion,
    isMotionReduced,
    isVoiceEnabled: () => rig.voiceEnabled,
    toggleCompact,
    renderMiniPortrait,
    getState: () => rig.state,
    getExpression: () => rig.baseExpr,
    getBlinkAmount: () => rig.blinkAmount,
    getArmAngles: () => ({ ...rig.lastArmAngles }),
    isWebGLActive: () => Boolean(rig.gl),
  };
})();

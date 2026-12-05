/* Minecraft: a 2D cross-section of the world, generated from a fresh seed on every load, in the
   pack's own block textures, following the game's own order of work:
   climate (continentalness, erosion, temperature, humidity, weirdness) → biome → height from the
   terrain splines (peaks and valleys, flat plains, ocean floor) → stone, deepslate and bedrock →
   a connected cave system (chambers joined by winding tunnels) and its aquifers → surface rules
   (grass, sand, snow, mud) → ores by depth → vegetation (trees in groves, grass, flowers, ferns,
   mushrooms, lily pads). No structures: terrain only.
   The world spans the whole document: sky at the page's top, bedrock on its last row. Sky, clouds,
   ridges, hills and ground scroll at their own rates so the page and the world lag against each
   other; the ground is 1:1, so the page's foot and the bedrock land together. The pointer adds a
   little extra depth. Caves are openings in the near layer, so the layer behind shows through. */
(() => {
  'use strict';
  const root = document.documentElement;
  const cv = document.querySelector('.world');
  if (!cv) return;
  const ctx = cv.getContext('2d');
  const L = [];
  const on = (t, ev, fn, op) => { t['addEventListener'](ev, fn, op); L.push([t, ev, fn, op]); };
  const reduce = matchMedia('(prefers-reduced-motion: reduce)');

  const param = new URLSearchParams(location.search).get('seed');
  const seed = param && /^\d+$/.test(param) ? (Number(param) >>> 0) : (Math.random() * 4294967296) >>> 0;
  root.dataset.seed = String(seed);

  const PX = 12;            /* one block, in css pixels */
  const M = 200;            /* margin each side, for the parallax travel */
  const TEXPATH = '/minecraft/textures/block/';

  const NEED = [
    'grass_block_side', 'dirt', 'coarse_dirt', 'mud', 'sand', 'red_sand', 'sandstone', 'snow', 'ice',
    'stone', 'andesite', 'diorite', 'granite', 'calcite', 'deepslate', 'bedrock', 'gravel', 'cobblestone',
    'tuff', 'terracotta', 'obsidian',
    'oak_log', 'oak_leaves', 'spruce_log', 'spruce_leaves', 'birch_log', 'birch_leaves',
    'cherry_log', 'cherry_leaves', 'pale_oak_log', 'pale_oak_leaves', 'jungle_log', 'jungle_leaves',
    'acacia_log', 'acacia_leaves', 'short_grass', 'fern', 'poppy', 'dandelion', 'cornflower',
    'oxeye_daisy', 'azure_bluet', 'pink_petals', 'dead_bush', 'brown_mushroom', 'red_mushroom',
    'lily_pad', 'vine', 'torch',
    'coal_ore', 'iron_ore', 'copper_ore', 'gold_ore', 'redstone_ore', 'lapis_ore', 'diamond_ore',
    'emerald_ore', 'deepslate_coal_ore', 'deepslate_iron_ore', 'deepslate_gold_ore',
    'deepslate_redstone_ore', 'deepslate_lapis_ore', 'deepslate_diamond_ore', 'deepslate_copper_ore',
    'lava_still', 'water_still',
  ];
  const TEX = {};
  const FALLBACK = {
    grass_block_side: '#6aa84f', dirt: '#8b5a2b', coarse_dirt: '#7a5a3a', mud: '#3f3a3a', sand: '#e2d9b0',
    red_sand: '#c46a2a', sandstone: '#dbd3a5', snow: '#f4f8fb', ice: '#a9c8e8', stone: '#7d7d7d',
    deepslate: '#4a4d52', bedrock: '#2b2b2b', gravel: '#8a8580', water_still: '#3358c9',
    lava_still: '#e2701d', oak_leaves: '#3f7f2c', cherry_leaves: '#e8a0c0', pale_oak_leaves: '#9aa38f',
    jungle_leaves: '#2f7a24', acacia_leaves: '#7f9b30', short_grass: '#5da130', fern: '#4d8a36',
    poppy: '#d13b3b', dandelion: '#f2cf4a', cornflower: '#4a6ad1', oxeye_daisy: '#f2f2e8',
    azure_bluet: '#dfe8f5', pink_petals: '#e8a0c0', dead_bush: '#8a6a3a', brown_mushroom: '#9a7a5a',
    red_mushroom: '#c0392b', lily_pad: '#2f7a24', vine: '#2f6a24',
  };

  /* ——— seeded noise ——— */
  const rand = (a0) => { let a = a0 | 0; return () => { a = (a + 0x6d2b79f5) | 0; let t = Math.imul(a ^ (a >>> 15), 1 | a); t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t; return ((t ^ (t >>> 14)) >>> 0) / 4294967296; }; };
  const rnd = rand(seed || 1);
  const mix = (n) => { let t = Math.imul((n | 0) ^ seed, 2654435761); t ^= t >>> 15; t = Math.imul(t, 2246822507); t ^= t >>> 13; return (t >>> 0) / 4294967296; };
  const smooth = (f) => f * f * (3 - 2 * f);
  function noise1(x) { const i = Math.floor(x), f = x - i, a = mix(i), b = mix(i + 1); return a + (b - a) * smooth(f); }
  function fbm1(x, oct) { let s = 0, amp = 1, tot = 0, fr = 1; for (let o = 0; o < (oct || 4); o++) { s += noise1(x * fr) * amp; tot += amp; amp *= 0.5; fr *= 2.07; } return s / tot; }
  function noise2(x, y) {
    const xi = Math.floor(x), yi = Math.floor(y), xf = smooth(x - xi), yf = smooth(y - yi);
    const h = (a, b) => mix(a * 374761 + b * 668265);
    const a = h(xi, yi), b = h(xi + 1, yi), c = h(xi, yi + 1), d = h(xi + 1, yi + 1);
    return (a + (b - a) * xf) * (1 - yf) + (c + (d - c) * xf) * yf;
  }

  let W = 0, H = 0, dpr = 1, hor = 0, LW = 0, docH = 0, rows = 0;
  let far, mid, ground, clouds;
  const cloudH = 520;

  const C = { skyTop: '#5f9cf0', skyMid: '#93c2f7', skyLow: '#d8eafa', sun: '#fff4bd', cloud: '#fbfdff' };

  /* ——— the sun and the moon follow the reader's own clock ———
     06:00 the sun clears the horizon, 12:00 it is at its height, 18:00 it sets;
     the moon takes the same arc for the other twelve hours. */
  const DAY = [[95, 156, 240], [147, 194, 247], [216, 234, 250]];
  const NIGHT = [[7, 11, 30], [12, 18, 44], [20, 28, 58]];
  const DUSK = [246, 166, 108];
  let clock = null;
  function readClock(d) {
    const t = d || new Date();
    const h = t.getHours() + t.getMinutes() / 60;
    const sunT = (h - 6) / 12;
    const sunAlt = Math.sin(Math.PI * sunT);
    const moonT = ((h - 18 + 24) % 24) / 12;
    const moonAlt = Math.sin(Math.PI * moonT);
    const day = Math.max(0, Math.min(1, (sunAlt + 0.14) / 0.34));
    return { h, sunT, sunAlt, moonT, moonAlt, day, night: 1 - day };
  }
  clock = readClock();
  const applyTheme = () => { document.body.classList.toggle('mc-day', clock.sunAlt > 0); };
  applyTheme();
  const mixC = (a, b, t) => a.map((v, i) => Math.round(v + (b[i] - v) * t));
  const css = (c) => `rgb(${c[0]}, ${c[1]}, ${c[2]})`;

  let SUN = null, MOON = null, torches = [], lavas = [], colSurf = [];
  let lightCv = null, warmCv = null, directCv = null, lightL = null, lightW = null;
  let sunVis = null, moonVis = null, skyAir = null, solidMask = null, canopy = null;
  let lightCW = 0, lightRows = 0;

  /* Bake the light grid into three small canvases: the shadow the world casts, the warm
     bloom of torches and lava, and the light the sun and moon send straight through the
     openings. Every cell was rayed toward the sun and the moon in bakeGround, so hills and
     cave roofs really do block them. */
  function paintLight() {
    if (!lightL) return;
    if (!lightCv) { lightCv = make(1, 1); warmCv = make(1, 1); directCv = make(1, 1); }
    if (lightCv.width !== lightCW || lightCv.height !== lightRows) {
      lightCv.width = lightCW; lightCv.height = lightRows;
      warmCv.width = lightCW; warmCv.height = lightRows;
      directCv.width = lightCW; directCv.height = lightRows;
    }
    const cs = lightCv.getContext('2d'), ws = warmCv.getContext('2d'), ds = directCv.getContext('2d');
    const a = cs.createImageData(lightCW, lightRows), b = ws.createImageData(lightCW, lightRows), d = ds.createImageData(lightCW, lightRows);
    const ad = a.data, bd = b.data, dd = d.data;
    const night = clock.night;
    const sunUp = Math.max(0, clock.sunAlt);
    const dayF = Math.min(1, sunUp / 0.5);
    const daySun = clock.day * sunUp;
    const moonUp = night * Math.max(0, clock.moonAlt);
    const shadowAmt = 0.88 * Math.pow(sunUp, 0.18) * clock.day;
    const moonAmt = 0.28 * Math.pow(Math.max(0, clock.moonAlt), 0.6) * night;
    const k = 0.62 + 0.36 * night;
    const sc = mixC([9, 13, 26], [8, 15, 40], night);
    for (let id = 0; id < lightCW * lightRows; id++) {
      const lit = lightL[id] / 15;
      const warm = Math.min(1, lightW[id] / 12);
      const sv = sunVis ? sunVis[id] / 255 : 1;
      const mv = moonVis ? moonVis[id] / 255 : 1;
      const amb = (0.42 + 0.56 * lit) * (0.52 + 0.48 * dayF) * (1 - night) + (0.26 + 0.44 * lit) * night;
      /* what the ray to the sun (or the moon) met: rock in the way puts this cell in shade */
      const shade = 1 - shadowAmt * (1 - sv) - moonAmt * (1 - mv);
      const lum = Math.min(1.2, amb * Math.max(0.22, shade) + 0.09 * daySun * sv);
      let dark = Math.min(0.94, Math.pow(Math.max(0, 1 - lum), 1.12) * k) * (1 - 0.52 * warm);
      if (solidMask && solidMask[id] === 2) dark = Math.min(0.9, dark + 0.32 * night);   /* the sea goes dark after sundown */
      if (skyAir && skyAir[id]) dark = 0;   /* open sky takes no shadow at all */
      const o = id * 4;
      ad[o] = sc[0]; ad[o + 1] = sc[1]; ad[o + 2] = sc[2]; ad[o + 3] = dark * 255;
      bd[o] = 255; bd[o + 1] = 150; bd[o + 2] = 58; bd[o + 3] = warm * warm * warm * 118;

      /* the straight light itself, added over rock only, warm at midday and cool at night */
      dd[o + 3] = 0;
      if (solidMask && solidMask[id]) {
        const ws_ = daySun * sv, wm_ = moonUp * mv, wt = ws_ + wm_;
        if (wt > 0.004) {
          const t = wm_ / wt;
          dd[o] = Math.round(255 + (150 - 255) * t);
          dd[o + 1] = Math.round(238 + (186 - 238) * t);
          dd[o + 2] = Math.round(188 + (255 - 188) * t);
          dd[o + 3] = Math.min(255, 255 * (0.11 * ws_ + 0.13 * wm_));
        }
      }
    }
    cs.putImageData(a, 0, 0);
    ws.putImageData(b, 0, 0);
    ds.putImageData(d, 0, 0);
  }

  let visEnv = null;
  /* Cast the sun's and the moon's rays over the band of the world that can see the sky.
     From every cell the ray walks toward the body; rock stops it, and how far it got sets
     how soft the shadow edge is. Three slightly different rays per cell feather it.
     A cliff face is a vertical wall, so its upward ray never reaches the sun; it borrows
     the visibility of the open air in front of it instead — that is what makes one side
     of a hill glow at dawn and the other at dusk. */
  function bakeVis() {
    if (!visEnv) return;
    const { blocks, n, cw, rows, band, canopy } = visEnv;
    const ray = (t, alt) => {
      const arr = new Uint8Array(n);
      if (alt <= 0.02 || t < -0.05 || t > 1.05) return arr;
      const slope = Math.sign(t - 0.5) * (1 - Math.min(1, alt)) * 1.32;
      for (let r = 0; r < band; r++) {
        for (let ci = 0; ci < cw; ci++) {
          const id = r * cw + ci;
          let v = 0;
          for (let k = -1; k <= 1; k++) {
            let fx = ci + 0.5 + k * 0.48, fy = r + 0.5, hit = 0;
            for (let s = 1; s <= 90; s++) {
              fx += slope; fy -= 1;
              if (fy < 0 || fx < 0 || fx >= cw) break;
              const cell = (fy | 0) * cw + (fx | 0);
              if (blocks[cell] === 1 || (canopy && canopy[cell])) { hit = s; break; }
            }
            v += hit ? Math.min(1, hit / 20) : 1;
          }
          arr[id] = Math.round((v / 3) * 255);
        }
      }
      return arr;
    };
    sunVis = ray(clock.sunT, clock.sunAlt);
    moonVis = ray(clock.moonT, clock.moonAlt);
    const faces = (arr, side, capAt) => {
      const src = arr.slice();
      for (let r = 0; r < rows; r++) {
        for (let ci = 0; ci < cw; ci++) {
          const id = r * cw + ci;
          if (blocks[id] !== 1) continue;
          const f = ci + side;
          if (f >= 0 && f < cw && blocks[r * cw + f] !== 1) {
            const fv = src[r * cw + f];
            if (fv > arr[id]) arr[id] = fv;
          }
          const b = ci - side;
          if (b >= 0 && b < cw && blocks[r * cw + b] !== 1) {
            const bv = src[r * cw + b] * capAt;
            if (arr[id] > bv) arr[id] = bv;
          }
        }
      }
    };
    faces(sunVis, clock.sunT < 0.5 ? -1 : 1, 0.8);
    faces(moonVis, clock.moonT < 0.5 ? -1 : 1, 0.8);
  }

  function make(w, h) { const c = document.createElement('canvas'); c.width = w; c.height = h; return c; }

  /* one soft glow, drawn once and blitted: a radial gradient per lamp per frame is what
     made the pointer feel heavy down in the lava */
  let GLOWS = null;
  function glowSprite(warm) {
    GLOWS = GLOWS || {};
    const key = warm ? 'warm' : 'lava';
    if (GLOWS[key]) return GLOWS[key];
    const c = make(128, 128), s = c.getContext('2d');
    const g = s.createRadialGradient(64, 64, 0, 64, 64, 64);
    if (warm) {
      g.addColorStop(0, 'rgba(255, 226, 154, 0.92)');
      g.addColorStop(0.4, 'rgba(255, 176, 78, 0.34)');
      g.addColorStop(1, 'rgba(255, 148, 36, 0)');
    } else {
      g.addColorStop(0, 'rgba(255, 206, 110, 0.82)');
      g.addColorStop(0.34, 'rgba(255, 124, 38, 0.34)');
      g.addColorStop(1, 'rgba(214, 54, 10, 0)');
    }
    s.fillStyle = g;
    s.fillRect(0, 0, 128, 128);
    GLOWS[key] = c;
    return c;
  }

  /* one 16 x 16 frame of the texture. Water and lava sheets are 16 x 512 strips of
     animation; taking the whole strip would squash 32 frames into one tile, and the
     water tile itself is grey (the game tints it per biome), so water gets its blue here. */
  /* the pack ships leaves and water in grey; the game tints both per biome.
     These are the tints, multiplied over the texture so its own shading survives. */
  const TINT = {
    water_still: [58, 112, 214],
    oak_leaves: [150, 236, 112],
    birch_leaves: [172, 240, 138],
    jungle_leaves: [126, 220, 92],
    acacia_leaves: [176, 226, 108],
    spruce_leaves: [116, 176, 112],
    pale_oak_leaves: [206, 214, 196],
  };

  function tile(im, name) {
    const c = make(PX, PX), s = c.getContext('2d');
    s.imageSmoothingEnabled = false;
    const f = Math.min(im.width, im.height) || 16;
    s.drawImage(im, 0, 0, f, f, 0, 0, PX, PX);
    const t = TINT[name];
    if (t) {
      s.globalCompositeOperation = 'multiply';
      s.fillStyle = `rgb(${t[0]}, ${t[1]}, ${t[2]})`;
      s.fillRect(0, 0, PX, PX);
      s.globalCompositeOperation = 'source-over';
    }
    return c;
  }

  function loadTextures() {
    return Promise.all(NEED.map((n) => new Promise((res) => {
      const im = new Image();
      im.onload = () => { TEX[n] = tile(im, n); res(); };
      im.onerror = () => res();
      im.src = TEXPATH + n + '.png';
    })));
  }

  function helpers(s) {
    const cache = new Map();
    const paint = (name) => {
      if (!TEX[name]) return FALLBACK[name] || '#7d7d7d';
      if (!cache.has(name)) cache.set(name, s.createPattern(TEX[name], 'repeat'));
      return cache.get(name);
    };
    return {
      blk: (x, y, name) => { if (TEX[name]) s.drawImage(TEX[name], x, y); else { s.fillStyle = FALLBACK[name] || '#7d7d7d'; s.fillRect(x, y, PX, PX); } },
      fill: (name, x, y, w, h) => { s.fillStyle = paint(name); s.fillRect(x, y, w, h); },
      solid: (color, x, y, w, h) => { s.fillStyle = color; s.fillRect(x, y, w, h); },
      air: (x, y) => { s.fillStyle = 'rgba(16,13,11,0.55)'; s.fillRect(x, y, PX, PX); },
    };
  }

  /* ——— climate → biome → height, as the game builds a column ——— */
  function climate(bx) {
    const c = fbm1(bx / 760 + 3.1, 3) * 2 - 1;   /* continentalness: ocean → far inland */
    const e = fbm1(bx / 430 + 31.7, 3) * 2 - 1;   /* erosion: rough → flat */
    const t = fbm1(bx / 620 + 61.3, 3) * 2 - 1;   /* temperature */
    const h = fbm1(bx / 540 + 91.1, 3) * 2 - 1;   /* humidity */
    const w = fbm1(bx / 260 + 17.9, 3) * 2 - 1;   /* weirdness */
    const pv = 1 - Math.abs(3 * Math.abs(w) - 2); /* peaks and valleys, folded from weirdness */
    const rough = 1 - (e + 1) / 2;

    let land;
    if (c < -0.19) land = (c + 0.19) * 22 - 4;                    /* ocean: floor below the sea */
    else if (c < -0.11) land = -1.2;                              /* coast */
    else if (c < 0.03) land = 1.5 + (c + 0.11) * 14;              /* near inland */
    else land = 4.5 + (c - 0.03) * 16;                            /* inland rises with continentalness */

    const peak = pv > 0.7 ? Math.pow((pv - 0.7) / 0.3, 1.6) * 18 * (0.25 + 0.75 * rough) : 0;
    const valley = pv < -0.9 ? -3.5 : 0;                          /* rivers cut just under the sea */
    const detail = (fbm1(bx / 55 + 5, 2) - 0.5) * (1 + 3.4 * rough);
    let height = land + peak + valley + detail;
    if (c > -0.11) height = Math.max(0.8, height);                /* land keeps its head above the sea */

    return { c, e, t, h, w, pv, height, biome: biomeOf(c, e, t, h, pv, height) };
  }

  function biomeOf(c, e, t, h, pv, height) {
    if (c < -0.19) return 'ocean';
    if (c < 0.02 || height < 1.6) return t < -0.45 ? 'snowy_beach' : 'beach';
    if (height > 24 && e < -0.5) return 'mountains';
    if (t < -0.5) return h > 0.05 ? 'snowy_taiga' : 'snowy_plains';
    if (t > 0.52 && h < 0.0) return 'desert';
    if (t > 0.32 && h < 0.18) return 'savanna';
    if (h > 0.45) return 'jungle';
    if (h > 0.25) return 'swamp';
    if (pv > 0.45) return 'cherry';
    if (pv < -0.55) return 'pale';
    if (t < -0.15) return 'taiga';
    return h < -0.12 ? 'plains' : 'forest';
  }

  const SURFACE = {
    plains: ['grass_block_side', 'dirt', null], forest: ['grass_block_side', 'dirt', null],
    cherry: ['grass_block_side', 'dirt', null], pale: ['grass_block_side', 'dirt', null],
    savanna: ['grass_block_side', 'dirt', null], jungle: ['grass_block_side', 'dirt', null],
    taiga: ['grass_block_side', 'coarse_dirt', null], swamp: ['grass_block_side', 'mud', null],
    snowy_plains: ['snow', 'dirt', null], snowy_taiga: ['snow', 'dirt', null],
    snowy_beach: ['snow', 'sand', 'sandstone'],
    beach: ['sand', 'sand', 'sandstone'], desert: ['sand', 'sand', 'sandstone'],
    mountains: ['stone', 'stone', null], ocean: ['gravel', 'stone', null],
  };
  /* species, chance, and the ground cover it keeps */
  const TREES = {
    plains: ['oak', 0.14], forest: ['oak', 0.5], cherry: ['cherry', 0.4], pale: ['pale', 0.3],
    taiga: ['spruce', 0.45], snowy_taiga: ['spruce', 0.3], jungle: ['jungle', 0.6],
    savanna: ['acacia', 0.2], swamp: ['oak', 0.22],
  };
  const COVER = {
    plains: 'meadow', forest: 'meadow', cherry: 'petals', pale: 'mushroom', taiga: 'fern',
    snowy_taiga: null, jungle: 'jungle', savanna: 'meadow', swamp: 'lily', desert: 'bush',
    beach: null, snowy_beach: null, snowy_plains: null, mountains: null, ocean: null,
  };

  const leafOf = (kind) => (kind === 'pale' ? 'pale_oak_leaves' : kind + '_leaves');
  const logOf = (kind) => (kind === 'pale' ? 'pale_oak_log' : kind + '_log');

  /* one tree, its shape the species' own, its height its own */
  function plant(h, x, top, kind, size) {
    const P = size, log = logOf(kind), leaf = leafOf(kind);
    const th = 4 + Math.round(mix(x * 13 + 7) * 3);
    if (kind === 'spruce') {
      const th = 6;
      for (let i = 1; i <= th; i++) h.blk(x, top - i * P, log);
      for (let i = 1; i < th; i++) {
        const w = Math.max(1, Math.round((th - i) * 0.55));
        h.fill(leaf, x - w * P, top - (i + 1) * P, (w * 2 + 1) * P, P);
      }
      h.blk(x, top - (th + 1) * P, leaf);
      return;
    }
    if (kind === 'acacia') {
      for (let i = 1; i <= 4; i++) h.blk(x, top - i * P, log);
      h.fill(leaf, x - 2 * P, top - 5.2 * P, 5 * P, P);
      h.fill(leaf, x + P, top - 6.2 * P, 4 * P, P);
      return;
    }
    if (kind === 'cherry') {
      for (let i = 1; i <= 4; i++) h.blk(x, top - i * P, log);
      h.fill(leaf, x - 3 * P, top - 5 * P, 7 * P, P);
      h.fill(leaf, x - 2 * P, top - 6 * P, 5 * P, P);
      h.fill(leaf, x - P, top - 7 * P, 3 * P, P);
      return;
    }
    if (kind === 'jungle') {
      const th = 7;
      for (let i = 1; i <= th; i++) h.blk(x, top - i * P, log);
      h.fill(leaf, x - 3 * P, top - 7 * P, 7 * P, P);
      h.fill(leaf, x - 2 * P, top - 8.5 * P, 5 * P, P * 1.6);
      h.blk(x - P, top - 9.6 * P, leaf);
      if (mix(x + 3) > 0.4) h.blk(x - P, top - 6 * P, 'vine');
      return;
    }
    for (let i = 1; i <= th; i++) h.blk(x, top - i * P, log);
    const w = kind === 'birch' ? 1 : 3;
    h.fill(leaf, x - w * P, top - (th + 1) * P, (w * 2 + 1) * P, P * 2);
    h.fill(leaf, x - (w + 1) * P, top - (th + 2) * P, (w * 2 + 3) * P, P);
    h.fill(leaf, x - P, top - (th + 3) * P, 3 * P, P);
  }

  /* ——— sky, clouds, the far ridge and the hills ——— */
  function bakeClouds() {
    clouds = make(LW, cloudH);
    const s = clouds.getContext('2d');
    s.fillStyle = C.cloud;
    for (let i = 0, n = 6 + Math.floor(rnd() * 5); i < n; i++) {
      const y = Math.round((cloudH * rnd()) / PX) * PX;
      const x = Math.round((rnd() * LW) / PX) * PX;
      const w = (3 + Math.floor(rnd() * 7)) * PX, h = (1 + Math.floor(rnd() * 2)) * PX;
      s.globalAlpha = 0.55 + rnd() * 0.3;
      s.fillRect(x, y, w, h);
      s.fillRect(x + PX * 2, y - PX, w - PX * 3, PX);
      s.fillRect(x + PX * 4, y + h, w - PX * 6, PX);
    }
    s.globalAlpha = 1;
  }

  function bakeRidge() {
    far = make(Math.ceil(LW / 2), Math.ceil(docH / 2));
    const s = far.getContext('2d');
    s.imageSmoothingEnabled = false;
    const h = helpers(s);
    const P = PX / 2;
    for (let x = 0; x < far.width; x += P) {
      const cl = climate(x * 2);
      const top = Math.round((hor - (cl.height * 0.55 + 4) * PX) / 2 / P) * P;
      const y = Math.min(top, hor);
      h.fill('stone', x, y, P, docH);
      if (cl.biome === 'desert' || cl.biome === 'beach') h.blk(x, y, 'sandstone');
      else if (cl.biome === 'snowy_plains' || cl.biome === 'snowy_taiga' || cl.biome === 'snowy_beach') h.blk(x, y, 'snow');
      else h.blk(x, y, 'grass_block_side');
      if (cl.height > 16) h.blk(x, y - P, 'snow');
    }
    s.globalAlpha = 0.55; s.fillStyle = '#a8c0d8'; s.fillRect(0, 0, far.width, far.height); s.globalAlpha = 1;
  }

  function bakeHills() {
    mid = make(Math.ceil(LW / 2), Math.ceil(docH / 2));
    const s = mid.getContext('2d');
    s.imageSmoothingEnabled = false;
    const h = helpers(s);
    const P = PX / 2;
    for (let x = 0; x < mid.width; x += P) {
      const cl = climate(x * 2 + 400);
      const top = Math.round((hor - (cl.height * 0.72 + 2) * PX) / 2 / P) * P;
      const surf = SURFACE[cl.biome] || SURFACE.plains;
      h.fill('dirt', x, top + P, P, P * 3);
      h.fill('stone', x, top + P * 4, P, docH);
      h.blk(x, top, cl.height < 0 ? 'gravel' : surf[0]);
      if (cl.height < 0) h.fill('water_still', x, top, P, Math.max(0, hor / 2 - top));
      const tr = TREES[cl.biome];
      if (tr && mix(Math.floor(x / P) * 37) < tr[1] * 0.5) plant(h, x + P, top, tr[0], P);
    }
    s.fillStyle = 'rgba(18,22,30,0.18)'; s.fillRect(0, 0, mid.width, mid.height);
  }

  /* ——— the ground: strata, a cave system, ores, vegetation, bedrock ——— */
  function bakeGround() {
    ground = make(LW, docH);
    const s = ground.getContext('2d');
    const h = helpers(s);

    const cols = [];
    for (let x = 0; x < LW; x += PX) cols.push({ x, cl: climate(x + M) });
    /* the height noise is a little jagged at the waterline; a median over five columns
       knocks out the one-column spires and notches without rounding off real peaks, so
       the sea meets the shore on a slope instead of in a slot */
    for (let i = 0; i < cols.length; i++) {
      const w = [];
      for (let k = -2; k <= 2; k++) {
        const j = i + k;
        if (j >= 0 && j < cols.length) w.push(cols[j].cl.height);
      }
      w.sort((a, b) => a - b);
      const col = cols[i];
      col.cl.height = w[w.length >> 1];
      if (col.cl.height < -0.5) col.cl.biome = 'ocean';
      else if (col.cl.biome === 'ocean') col.cl.biome = 'beach';
      col.surfY = Math.max(24, Math.round((hor - col.cl.height * PX) / PX) * PX);
      col.r0 = Math.round(col.surfY / PX);
    }
    const cw = cols.length;
    colSurf = cols.map((c) => c.surfY);
    const avgR0 = Math.round(cols.reduce((a, c) => a + c.r0, 0) / cw);
    const deepRow = Math.round(avgR0 + (rows - avgR0) * 0.62);

    /* 1. the strata: dirt, stone, then deepslate blended in over a band rather than cut */
    const band = 8;
    for (let ci = 0; ci < cw; ci++) {
      const col = cols[ci], x = col.x, cl = col.cl, surfY = col.surfY;
      let surf = SURFACE[cl.biome] || SURFACE.plains;
      if (cl.biome === 'mountains' && cl.height < 20) surf = ['grass_block_side', 'dirt', null];
      h.blk(x, surfY, surf[0]);
      h.blk(x, surfY + PX, surf[1]);
      h.fill(surf[2] || surf[1], x, surfY + PX * 2, PX, PX * 2);
      h.fill('stone', x, surfY + PX * 4, PX, Math.max(0, (deepRow - band) * PX - (surfY + PX * 4)));
      h.fill('deepslate', x, (deepRow + band) * PX, PX, Math.max(0, (rows - 3) * PX - (deepRow + band) * PX));
      for (let r = Math.max(surfY / PX + 4, deepRow - band); r < deepRow + band; r++) {
        const p = (r - (deepRow - band)) / (band * 2);
        h.blk(x, r * PX, mix(ci * 977 + r * 31) < p ? 'deepslate' : 'stone');
      }
      if (cl.height < 0) h.fill('water_still', x, hor, PX, Math.max(0, surfY - hor));
      if (cl.height > 20) h.blk(x, surfY, 'snow');
    }

    /* 2. the stone's own pockets: rock variants, in loose patches */
    for (let ci = 0; ci < cw; ci++) {
      const col = cols[ci], x = col.x;
      for (let r = col.r0 + 4; r < rows - 3; r++) {
        const o = mix(ci * 131 + r * 17);
        if (o < 0.004) h.blk(x, r * PX, 'gravel');
        else if (o < 0.007) h.blk(x, r * PX, 'andesite');
        else if (o < 0.01) h.blk(x, r * PX, 'diorite');
        else if (o < 0.013) h.blk(x, r * PX, 'granite');
        else if (o < 0.016) h.blk(x, r * PX, 'tuff');
        else if (o < 0.019) h.blk(x, r * PX, 'coarse_dirt');
      }
    }

    /* 2b. ores, in veins. Each ore has its own abundance, depth band and vein size;
       a vein is a short random walk, so four to sixteen blocks of the same ore sit
       together instead of a single block here and there. */
    const or = rand(seed ^ 0x2f6a1b3d);
    const area = cw * rows;
    const ORES = [
      ['coal', 0.0022, [8, 18], 0.03, 0.62, false],
      ['copper', 0.0017, [6, 14], 0.08, 0.58, false],
      ['iron', 0.0016, [6, 13], 0.12, 0.72, false],
      ['redstone', 0.0006, [5, 10], 0.52, 0.94, false],
      ['gold', 0.00042, [4, 9], 0.44, 0.86, false],
      ['lapis', 0.0002, [4, 8], 0.36, 0.82, false],
      ['diamond', 0.00016, [3, 8], 0.68, 0.98, false],
      ['emerald', 0.00003, [2, 4], 0.3, 0.7, true],
    ];
    for (const [name, rate, size, lo, hi, onlyPeaks] of ORES) {
      const n = Math.max(1, Math.round(area * rate));
      for (let k = 0; k < n; k++) {
        const ci = 2 + Math.floor(or() * (cw - 4));
        if (onlyPeaks && cols[ci].cl.biome !== 'mountains') continue;
        const base = cols[ci].r0;
        const d = lo + or() * (hi - lo);
        let r = Math.round(base + d * (rows - base));
        let c = ci;
        const len = size[0] + Math.floor(or() * (size[1] - size[0] + 1));
        for (let b = 0; b < len; b++) {
          if (c > 1 && c < cw - 2 && r > base + 4 && r < rows - 3) {
            const deep = r > deepRow + 3;
            const block = deep && name !== 'emerald' ? 'deepslate_' + name + '_ore' : name + '_ore';
            h.blk(cols[c].x, r * PX, block);
            /* now and then the vein thickens, so it reads as a cluster and not a wire */
            if (or() < 0.45) {
              const nc = c + (or() < 0.5 ? 1 : -1);
              if (nc > 1 && nc < cw - 2) h.blk(cols[nc].x, r * PX, block);
            }
          }
          if (or() < 0.58) c += or() < 0.5 ? -1 : 1;
          else r += or() < 0.5 ? -1 : 1;
        }
      }
    }

    /* 3. one connected cave system: a few chambers, joined by winding tunnels that branch */
    const cave = new Uint8Array(cw * rows);
    const surfAt = (ci) => cols[Math.max(0, Math.min(cw - 1, Math.round(ci)))].r0;
    const carve = (ci, ri) => {
      ci = Math.round(ci); ri = Math.round(ri);
      if (ci < 1 || ci > cw - 2 || ri < surfAt(ci) + 5 || ri > rows - 4) return;
      cave[ri * cw + ci] = 1;
    };

    /* the chambers: large, smooth, and few, so the network has rooms to meet in */
    for (let ci = 0; ci < cw; ci++) {
      const r0 = surfAt(ci);
      for (let ri = r0 + 7; ri < rows - 4; ri++) {
        if (noise2(ci / 22 + 3.2, ri / 8) > 0.665) carve(ci, ri);
      }
    }

    /* the tunnels: worms walking through the rock, each one long and connected to the last */
    const wr = rand(seed ^ 0x51ed270b);
    const pending = [];
    for (let i = 0; i < 12; i++) {
      const ci = 4 + wr() * (cw - 8);
      pending.push({ ci, ri: surfAt(ci) + 7 + wr() * 34, ang: wr() * 6.283, life: 150 + wr() * 220, rad: 1.5 + wr() * 0.9, off: wr() * 50 });
    }
    let guard = 0;
    while (pending.length && guard++ < 48) {
      const w = pending.pop();
      let ci = w.ci, ri = w.ri, ang = w.ang;
      for (let step = 0; step < w.life; step++) {
        const rad = w.rad + Math.sin(step * 0.13 + w.off) * 0.4;
        const rr = Math.ceil(rad);
        for (let dx = -rr; dx <= rr; dx++) {
          for (let dy = -rr; dy <= rr; dy++) {
            if (dx * dx + dy * dy > rad * rad) continue;
            carve(ci + dx, ri + dy);
          }
        }
        ang += (noise1(step * 0.075 + w.off) - 0.5) * 0.5;
        ci += Math.cos(ang) * 0.9;
        ri += Math.sin(ang) * 0.5;
        if (ci < 3 || ci > cw - 4) { ang = Math.PI - ang; ci = Math.max(3, Math.min(cw - 4, ci)); }
        if (ri < surfAt(ci) + 6) { ang = -ang; ri = surfAt(ci) + 6; }
        if (ri > rows - 5) { ang = -ang; ri = rows - 5; }
        if (wr() < 0.014 && pending.length < 16) pending.push({ ci, ri, ang: ang + (wr() - 0.5) * 1.7, life: 50 + wr() * 110, rad: 1 + wr() * 0.55, off: wr() * 50 });
      }
    }

    /* 3b. aquifers: one pocket, one fluid. Every cave system is flooded up to its own
       table, so water and lava always sit on rock and never float inside the cave.
       A pocket that reaches the lava table holds lava; one that only reaches the water
       table holds water; anything higher stays dry. The two never share a pocket. */
    const waterTable = Math.round(deepRow - 2 + (noise2(0.5, 3) - 0.5) * 8);
    const lavaTable = rows - 42;
    const seen = new Uint8Array(cw * rows);
    const wet = new Uint8Array(cw * rows);
    const ftype = new Uint8Array(cw * rows);   /* 2 water, 3 lava, for the light pass */
    const stack = [];
    for (let start = 0; start < cave.length; start++) {
      if (!cave[start] || seen[start]) continue;
      stack.length = 0; stack.push(start); seen[start] = 1;
      const cells = [];
      let deepest = 0;
      while (stack.length) {
        const cur = stack.pop();
        cells.push(cur);
        const r = (cur / cw) | 0, c = cur - r * cw;
        if (r > deepest) deepest = r;
        if (c > 0 && cave[cur - 1] && !seen[cur - 1]) { seen[cur - 1] = 1; stack.push(cur - 1); }
        if (c < cw - 1 && cave[cur + 1] && !seen[cur + 1]) { seen[cur + 1] = 1; stack.push(cur + 1); }
        if (r > 0 && cave[cur - cw] && !seen[cur - cw]) { seen[cur - cw] = 1; stack.push(cur - cw); }
        if (r < rows - 1 && cave[cur + cw] && !seen[cur + cw]) { seen[cur + cw] = 1; stack.push(cur + cw); }
      }
      const pick = mix(cells[0] * 37 + 11);
      const big = cells.length > 26;                       /* puddles this small read as noise */
      const fluid = !big ? null
        : deepest >= lavaTable ? (pick > 0.45 ? 'lava_still' : null)
          : deepest >= waterTable ? (pick > 0.22 ? 'water_still' : null)
            : null;
      /* every pocket keeps its own level, so the water table isn't one flat line across the map */
      const level = fluid === 'lava_still' ? lavaTable + Math.round((pick - 0.5) * 6)
        : waterTable + Math.round((pick - 0.5) * 26);
      for (const cur of cells) {
        const r = (cur / cw) | 0, c = cur - r * cw;
        if (fluid && r >= level) { h.blk(cols[c].x, r * PX, fluid); wet[cur] = 1; ftype[cur] = fluid === 'lava_still' ? 3 : 2; }
        else h.air(cols[c].x, r * PX);
      }
    }

    /* 4. bedrock: the floor is solid, the rows above it thin out, so the seam is ragged */
    for (let ci = 0; ci < cw; ci++) {
      const x = cols[ci].x;
      for (let r = rows - 4; r < rows; r++) {
        const p = r === rows - 1 ? 1 : r === rows - 2 ? 0.8 : r === rows - 3 ? 0.38 : 0.1;
        if (mix(ci * 7 + r * 53) < p) h.blk(x, r * PX, 'bedrock');
      }
    }

    /* 5. ground cover: grass in patches, flowers where they gather, ferns, mushrooms, lily pads */
    for (let ci = 0; ci < cw; ci++) {
      const col = cols[ci], x = col.x, y = col.surfY - PX;
      const kind = COVER[col.cl.biome];
      if (col.cl.height < 0) {
        if (col.cl.biome === 'swamp' && mix(ci * 17) > 0.72) h.blk(x, hor - PX, 'lily_pad');
        continue;
      }
      if (!kind) continue;
      const patch = noise2(ci / 7 + 21, 0.5);
      const k = mix(ci * 53);
      if (kind === 'bush') { if (patch > 0.66) h.blk(x, y, 'dead_bush'); continue; }
      if (patch > 0.42 && k > 0.25) h.blk(x, y, 'short_grass');
      if (patch < 0.72) continue;
      let flora = 'short_grass';
      if (kind === 'fern') flora = k > 0.45 ? 'fern' : 'short_grass';
      else if (kind === 'petals') flora = k > 0.55 ? 'pink_petals' : 'short_grass';
      else if (kind === 'mushroom') flora = k > 0.6 ? 'brown_mushroom' : 'red_mushroom';
      else if (kind === 'jungle') flora = k > 0.7 ? 'fern' : k > 0.4 ? 'short_grass' : 'vine';
      else if (kind === 'meadow') flora = k > 0.82 ? 'poppy' : k > 0.66 ? 'dandelion' : k > 0.52 ? 'cornflower' : k > 0.4 ? 'oxeye_daisy' : k > 0.28 ? 'azure_bluet' : 'short_grass';
      h.blk(x, y, flora);
    }

    /* 6. trees, in groves rather than an even scatter */
    canopy = new Uint8Array(cw * rows);
    const mark = (x, y, w, hgt) => {
      const c0 = Math.max(0, Math.floor(x / PX)), c1 = Math.min(cw - 1, Math.floor((x + w - 1) / PX));
      const r0 = Math.max(0, Math.floor(y / PX)), r1 = Math.min(rows - 1, Math.floor((y + hgt - 1) / PX));
      for (let r = r0; r <= r1; r++) for (let c = c0; c <= c1; c++) canopy[r * cw + c] = 1;
    };
    const hv = Object.assign({}, h, {
      blk: (x, y, name) => { h.blk(x, y, name); mark(x, y, PX, PX); },
      fill: (name, x, y, w, hgt) => { h.fill(name, x, y, w, hgt); mark(x, y, w, hgt); },
    });
    let lastTree = -99;
    for (let ci = 0; ci < cw; ci++) {
      const col = cols[ci], tr = TREES[col.cl.biome];
      if (!tr || col.cl.height < 1.2) continue;
      const gap = tr[0] === 'jungle' ? 3 : tr[0] === 'spruce' ? 3 : 4;
      if (ci - lastTree < gap) continue;
      const grove = fbm1(ci / 22 + 500, 2);
      if (mix(ci * 29) > tr[1] * (0.2 + 1.8 * grove * grove)) continue;
      lastTree = ci;
      plant(hv, col.x, col.surfY, tr[0], PX);
    }

    /* 7. after dark, three or four torches: some on the surface, some down in the caves */
    torches = [];
    if (clock.night > 0.35) {
      const tr = rand(seed ^ 0x51f3a7);
      const want = 3 + (tr() < 0.5 ? 0 : 1);
      let onTop = 0;
      for (let tries = 0; tries < 800 && torches.length < want; tries++) {
        const ci = 3 + Math.floor(tr() * (cw - 6));
        const col = cols[ci];
        const toCave = onTop >= 1 && (torches.length >= 2 || tr() < 0.45);
        if (!toCave) {
          if (col.cl.height < 0.6) continue;            /* not in the sea */
          h.blk(col.x, col.surfY - PX, 'torch');
          torches.push({ x: col.x, y: col.surfY - PX });
          onTop++;
        } else {
          const r = Math.floor(col.r0 + 8 + tr() * Math.max(6, rows - col.r0 - 16));
          const id = r * cw + ci;
          if (!cave[id] || wet[id]) continue;            /* dry cave air only */
          if (!cave[id - cw] || !cave[id - 2 * cw]) continue;  /* room to stand */
          if (cave[id + cw]) continue;                   /* and a floor under it */
          h.blk(col.x, r * PX, 'torch');
          torches.push({ x: col.x, y: r * PX });
        }
      }
    }

    /* 8. light: the same flood fill the game runs — sky light down every open column,
       torches at 13, lava at 9, one level lost per block (two through water). What the
       fill cannot reach stays dark, so hills cast shadows and caves go black. */
    const blocks = new Uint8Array(cw * rows);
    for (let r = 0; r < rows; r++) {
      for (let ci = 0; ci < cw; ci++) {
        const id = r * cw + ci, y = r * PX;
        if (y < colSurf[ci]) blocks[id] = y >= hor && cols[ci].cl.height < 0 ? 2 : 0;
        else blocks[id] = cave[id] ? (ftype[id] || 0) : 1;
      }
    }
    const n = cw * rows;
    lightL = new Uint8Array(n);
    lightW = new Uint8Array(n);
    lightCW = cw; lightRows = rows;

    /* the sky's own air, so the shadow layer never dims the open sky (leaves still do) */
    skyAir = new Uint8Array(n);
    for (let r = 0; r < rows; r++) {
      for (let ci = 0; ci < cw; ci++) {
        const id = r * cw + ci;
        if (blocks[id] === 0 && r * PX < colSurf[ci] && !(canopy && canopy[id])) skyAir[id] = 1;
      }
    }
    solidMask = blocks;

    const maxR0 = cols.reduce((a, c) => Math.max(a, c.r0), 0);
    visEnv = { blocks, n, cw, rows, band: Math.min(rows, maxR0 + 12), canopy };
    bakeVis();

    const q = [];
    const run = (arr, seeds, level) => {
      q.length = 0;
      for (const id of seeds) { arr[id] = level; q.push(id); }
      let head = 0;
      while (head < q.length) {
        const id = q[head++], v = arr[id];
        if (v <= 1) continue;
        const r = (id / cw) | 0, ci = id - r * cw;
        for (let k = 0; k < 4; k++) {
          const nb = k === 0 ? (ci > 0 ? id - 1 : -1) : k === 1 ? (ci < cw - 1 ? id + 1 : -1) : k === 2 ? (r > 0 ? id - cw : -1) : (r < rows - 1 ? id + cw : -1);
          if (nb < 0) continue;
          const b = blocks[nb];
          if (b === 1) continue;
          const nv = v - (b === 2 ? 2 : 1);
          if (nv > arr[nb]) { arr[nb] = nv; q.push(nb); }
        }
      }
    };
    const sky = Math.round(15 - 10 * clock.night);
    const skySeeds = [];
    for (let ci = 0; ci < cw; ci++) {
      const top = Math.floor(colSurf[ci] / PX);
      for (let r = Math.max(0, top - 1); r >= 0; r--) {
        const id = r * cw + ci;
        if (blocks[id] !== 0) continue;      /* water swallows the light: it gets darker with depth */
        skySeeds.push(id);
      }
    }
    run(lightL, skySeeds, sky);
    const warmSeeds = [];
    for (let id = 0; id < n; id++) if (blocks[id] === 3) warmSeeds.push(id);
    for (const t of torches) warmSeeds.push(Math.round(t.y / PX) * cw + Math.round(t.x / PX));
    run(lightW, warmSeeds, 12);
    for (const t of torches) { const id = Math.round(t.y / PX) * cw + Math.round(t.x / PX); if (lightL[id] < 13) lightL[id] = 13; }
    /* solid blocks borrow the light of the air around them, so soil and cave walls are lit.
       Read from a copy, or the borrow would cascade through the rock for ever. The sun and
       moon rays are cast per cell, so they need no borrowing. */
    const Lb = lightL.slice(), Wb = lightW.slice();
    for (let r = 0; r < rows; r++) {
      for (let ci = 0; ci < cw; ci++) {
        const id = r * cw + ci;
        if (blocks[id] !== 1) continue;
        let best = 0, bestW = 0;
        if (ci > 0) { best = Math.max(best, Lb[id - 1]); bestW = Math.max(bestW, Wb[id - 1]); }
        if (ci < cw - 1) { best = Math.max(best, Lb[id + 1]); bestW = Math.max(bestW, Wb[id + 1]); }
        if (r > 0) { best = Math.max(best, Lb[id - cw]); bestW = Math.max(bestW, Wb[id - cw]); }
        if (r < rows - 1) { best = Math.max(best, Lb[id + cw]); bestW = Math.max(bestW, Wb[id + cw]); }
        lightL[id] = best; lightW[id] = bestW;
      }
    }

    /* exposed lava surfaces, so the pool itself can glow instead of only lighting the rock */
    lavas = [];
    for (let r = 1; r < rows; r++) {
      for (let ci = 0; ci < cw; ci++) {
        const id = r * cw + ci;
        if (blocks[id] !== 3 || blocks[id - cw] === 3 || blocks[id - cw] === 1) continue;
        if (mix(id * 7 + ci) > 0.5) continue;
        if (lavas.length < 40) lavas.push({ x: ci * PX, y: r * PX });
      }
    }
    paintLight();
  }

  function build() {
    W = Math.round(window.innerWidth);
    H = Math.round(window.innerHeight);
    hor = Math.round((H * 0.58) / PX) * PX;   /* sea level sits on a block boundary */
    LW = W + M * 2;
    docH = Math.max(document.documentElement.scrollHeight, H);
    rows = Math.ceil(docH / PX);
    dpr = Math.min(window.innerWidth < 700 ? 1 : 1.35, window.devicePixelRatio || 1);
    cv.width = Math.round(W * dpr); cv.height = Math.round(H * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.imageSmoothingEnabled = false;
    frostCv = null;

    bakeClouds(); bakeRidge(); bakeHills(); bakeGround();
  }

  /* ——— scroll, at a depth per layer ——— */
  const depth = { clouds: 0.78, far: 0.55, mid: 0.82, ground: 1 };
  const p = { x: 0, y: 0, tx: 0, ty: 0 };
  let sy = 0, drift = 0, raf = 0, bodyRO = null, clockTimer = 0;

  /* Only the slice the viewport can see is copied out of each baked layer. Blitting a
     1640 x 4700 image every frame is what made the pointer parallax stutter; a source
     rectangle the size of the screen costs a fraction of it. Offsets are rounded to whole
     device pixels so nothing is resampled on the fly. */
  function slice(img, dx, dy, scale, smooth) {
    if (!img) return;
    const x0 = Math.max(0, Math.round(-dx / scale) - 2);
    const y0 = Math.max(0, Math.round(-dy / scale) - 2);
    const w = Math.min(img.width - x0, Math.ceil(W / scale) + 4);
    const h = Math.min(img.height - y0, Math.ceil(H / scale) + 4);
    if (w <= 0 || h <= 0) return;
    if (smooth) ctx.imageSmoothingEnabled = true;
    ctx.drawImage(img, x0, y0, w, h, dx + x0 * scale, dy + y0 * scale, w * scale, h * scale);
    if (smooth) ctx.imageSmoothingEnabled = false;
  }

  let skyCv = null, skyKey = '';
  /* ---- 随机天气：晴 / 雨 / 雷暴 / 雪 / 风 / 霜 ----
     调度器每 2-5 分钟换一种天气，强度约 4s 渐变；粒子走像素风与方块贴图一致。
     云速、天空压暗、星月遮罩随天气联动；雷暴带闪电与全屏闪光。 */
  let wKind = 'clear', wUntil = performance.now() + 45000 + Math.random() * 60000;
  let wOver = 0, wRain = 0, wSnow = 0, wWind = 0, wFrost = 0;
  let flash = 0, boltPts = null, boltUntil = 0, nextBolt = 0, dbgTimer = 0;
  let frostCv = null;
  const drops = [], flakes = [], gusts = [];
  const W_TABLE = [['clear', 40], ['rain', 16], ['snow', 12], ['wind', 12], ['frost', 10], ['storm', 10]];
  function pickWeather(now) {
    let total = 0; for (const w of W_TABLE) total += w[1];
    let r = Math.random() * total;
    for (const w of W_TABLE) { r -= w[1]; if (r <= 0) { wKind = w[0]; break; } }
    wUntil = now + (120 + Math.random() * 180) * 1000;
    nextBolt = now + 3000 + Math.random() * 9000;
  }
  function wTargets() {
    switch (wKind) {
      case 'rain': return [0.55, 1, 0, 0.25, 0];
      case 'storm': return [0.82, 1.35, 0, 0.6, 0];
      case 'snow': return [0.38, 0, 1, 0.15, 0.12];
      case 'wind': return [0.16, 0, 0, 1, 0];
      case 'frost': return [0.26, 0, 0.12, 0.2, 1];
      default: return [0, 0, 0, 0.08, 0];
    }
  }
  function updateWeather(dt, now) {
    if (now > wUntil) pickWeather(now);
    const t = wTargets(), r = Math.min(1, dt / 4);
    wOver += (t[0] - wOver) * r; wRain += (t[1] - wRain) * r; wSnow += (t[2] - wSnow) * r;
    wWind += (t[3] - wWind) * r; wFrost += (t[4] - wFrost) * r;
    if (reduce.matches) { flash = 0; return; }
    const nD = gyro ? 70 : 130, nF = gyro ? 60 : 110, nG = gyro ? 14 : 26;
    while (drops.length < nD) drops.push({ x: Math.random() * W, y: Math.random() * H, l: 10 + Math.random() * 14, s: 520 + Math.random() * 260 });
    while (flakes.length < nF) flakes.push({ x: Math.random() * W, y: Math.random() * H, r: 1 + Math.random() * 2.2, s: 40 + Math.random() * 50, ph: Math.random() * 6.28, sw: 12 + Math.random() * 18 });
    while (gusts.length < nG) gusts.push({ x: Math.random() * W, y: Math.random() * H, l: 30 + Math.random() * 60, s: 300 + Math.random() * 300, a: 0.10 + Math.random() * 0.12 });
    const wx = 60 + 240 * wWind;
    if (wRain > 0.02) for (const d of drops) { d.y += d.s * dt * (0.7 + 0.5 * wRain); d.x += wx * dt; if (d.y > H + 20) { d.y = -20; d.x = Math.random() * W; } if (d.x > W + 20) d.x -= W + 40; }
    if (wSnow > 0.02) for (const f of flakes) { f.y += f.s * dt; f.x += Math.sin(now * 0.001 + f.ph) * f.sw * dt + (20 + 160 * wWind) * dt; if (f.y > H + 4) { f.y = -4; f.x = Math.random() * W; } if (f.x > W + 4) f.x -= W + 8; }
    if (wWind > 0.02) for (const g of gusts) { g.x += g.s * dt * (0.5 + wWind); g.y += Math.sin(now * 0.0013 + g.l) * 14 * dt; if (g.x > W + g.l) { g.x = -g.l; g.y = Math.random() * H; } }
    if (wRain > 0.9 && now > nextBolt) {
      flash = 1; boltUntil = now + 150; nextBolt = now + 6000 + Math.random() * 14000;
      boltPts = []; let bx = W * (0.15 + Math.random() * 0.7), by = 0; boltPts.push([bx, by]);
      while (by < hor * 0.9) { by += 24 + Math.random() * 40; bx += (Math.random() - 0.5) * 60; boltPts.push([bx, by]); }
    }
    flash *= Math.exp(-dt * 5);
  }
  function drawWeather(gx, gsy) {
    /* 风霜雨雪只落在地表以上：按每列地表高度裁出天空区域，地下洞穴不受影响 */
    let clip = null;
    if (colSurf.length) {
      clip = new Path2D(); clip.moveTo(0, 0);
      const step = PX * 4;
      for (let x = 0; x <= W + step; x += step) {
        const i = Math.max(0, Math.min(colSurf.length - 1, Math.floor((x - gx + M) / PX)));
        clip.lineTo(x, Math.max(-4, colSurf[i] + gsy));
      }
      clip.lineTo(W, 0); clip.closePath();
    }
    ctx.save(); if (clip) ctx.clip(clip);
    if (wOver > 0.01) { ctx.fillStyle = 'rgba(6, 8, 14, ' + (0.16 * wOver).toFixed(3) + ')'; ctx.fillRect(0, 0, W, H); }
    if (wFrost > 0.02) {
      if (!frostCv) {
        frostCv = make(W, H); const f = frostCv.getContext('2d');
        const g = f.createRadialGradient(W / 2, H / 2, Math.min(W, H) * 0.32, W / 2, H / 2, Math.max(W, H) * 0.72);
        g.addColorStop(0, 'rgba(214, 232, 255, 0)'); g.addColorStop(1, 'rgba(214, 232, 255, 0.55)');
        f.fillStyle = g; f.fillRect(0, 0, W, H);
        const fr = rand(0x1ce); f.fillStyle = 'rgba(240, 248, 255, 0.5)';
        for (let i = 0; i < 90; i++) {
          const edge = fr() < 0.5;
          const x = edge ? (fr() < 0.5 ? fr() * W * 0.12 : W - fr() * W * 0.12) : fr() * W;
          const y = edge ? fr() * H : (fr() < 0.5 ? fr() * H * 0.12 : H - fr() * H * 0.12);
          f.fillRect(x | 0, y | 0, 1, 1);
        }
      }
      ctx.globalAlpha = Math.min(1, wFrost) * 0.85; ctx.drawImage(frostCv, 0, 0); ctx.globalAlpha = 1;
      ctx.fillStyle = 'rgba(190, 220, 255, ' + (0.05 * wFrost).toFixed(3) + ')'; ctx.fillRect(0, 0, W, H);
    }
    if (reduce.matches) return;
    if (wWind > 0.02) {
      ctx.strokeStyle = 'rgba(224, 232, 242, 0.5)'; ctx.lineWidth = 1; ctx.beginPath();
      for (const g of gusts) { ctx.moveTo(g.x, g.y); ctx.quadraticCurveTo(g.x + g.l / 2, g.y - 3, g.x + g.l, g.y); }
      ctx.globalAlpha = wWind * 0.5; ctx.stroke(); ctx.globalAlpha = 1;
    }
    if (wRain > 0.02) {
      ctx.strokeStyle = 'rgba(190, 210, 235, 0.4)'; ctx.lineWidth = 1; ctx.beginPath();
      const sk = 4 + 10 * wWind;
      for (const d of drops) { ctx.moveTo(d.x, d.y); ctx.lineTo(d.x - sk, d.y - d.l); }
      ctx.globalAlpha = Math.min(1, wRain); ctx.stroke(); ctx.globalAlpha = 1;
    }
    if (wSnow > 0.02) {
      ctx.fillStyle = 'rgba(245, 250, 255, 0.85)'; ctx.globalAlpha = Math.min(1, wSnow);
      for (const f of flakes) ctx.fillRect(f.x | 0, f.y | 0, f.r, f.r);
      ctx.globalAlpha = 1;
    }
    if (boltPts && performance.now() < boltUntil) {
      ctx.strokeStyle = 'rgba(240, 246, 255, 0.28)'; ctx.lineWidth = 5; ctx.beginPath();
      boltPts.forEach((pt, i) => i ? ctx.lineTo(pt[0], pt[1]) : ctx.moveTo(pt[0], pt[1])); ctx.stroke();
      ctx.strokeStyle = 'rgba(255, 255, 255, 0.9)'; ctx.lineWidth = 2; ctx.stroke();
    }
    if (flash > 0.02) { ctx.fillStyle = 'rgba(240, 246, 255, ' + (flash * 0.5).toFixed(3) + ')'; ctx.fillRect(0, 0, W, H); }
    ctx.restore();
  }
  const wActive = () => (wRain + wSnow + wWind + wFrost + flash) > 0.02;
  /* 仅 ?wdebug 时暴露调试柄，便于验收各天气 */
  if (location.search.indexOf('wdebug') > -1) {
    const dbgEl = document.documentElement;
    const api = {
      get kind() { return wKind; },
      get level() { return [wOver, wRain, wSnow, wWind, wFrost].map((v) => +v.toFixed(2)); },
      set(k) { wKind = k; wUntil = performance.now() + 60000; nextBolt = performance.now() + 1500; },
    };
    window.__mcw = api;
    /* DOM 桥：自动化沙箱与页面主世界隔离，经 dataset 收发调试指令 */
    dbgTimer = setInterval(() => {
      const cmd = dbgEl.dataset.mcwCmd;
      if (cmd) { delete dbgEl.dataset.mcwCmd; api.set(cmd); }
      dbgEl.dataset.mcw = wKind + ':' + [wOver, wRain, wSnow, wWind, wFrost].map((v) => v.toFixed(2)).join(',');
    }, 400);
  }

  function bakeSky() {
    skyCv = skyCv || make(1, 1);
    skyCv.width = W; skyCv.height = H;
    const s = skyCv.getContext('2d');
    const n = clock.night;
    const dusk = Math.max(0, 1 - Math.abs(clock.sunAlt) / 0.42) * (1 - n * 0.5);
    const top = css(mixC(mixC(DAY[0], NIGHT[0], n), [96, 102, 114], wOver * 0.5));
    const mid = css(mixC(mixC(mixC(DAY[1], NIGHT[1], n), DUSK, dusk * 0.62), [88, 94, 106], wOver * 0.5));
    const low = css(mixC(mixC(mixC(DAY[2], NIGHT[2], n), DUSK, dusk * 0.92), [80, 86, 98], wOver * 0.45));
    const g = s.createLinearGradient(0, -hor * 0.12, 0, hor + H * 0.1);
    g.addColorStop(0, top); g.addColorStop(0.55, mid); g.addColorStop(1, low);
    s.fillStyle = low; s.fillRect(0, 0, W, H);
    s.fillStyle = g; s.fillRect(0, 0, W, H);
    if (n > 0.15) {
      const sr = rand(0x5701 + W);
      s.fillStyle = `rgba(235, 242, 255, ${(0.85 * n * (1 - wOver * 0.92)).toFixed(3)})`;
      for (let i = 0; i < 110; i++) {
        const x = Math.round(sr() * W), y = Math.round(sr() * hor * 0.92);
        const d = sr() < 0.15 ? 2 : 1;
        s.fillRect(x, y, d, d);
      }
    }
  }

  function draw(dt) {
    const key = W + '/' + H + '/' + hor + '/' + clock.day.toFixed(2) + '/' + (Math.round(wOver * 20) / 20);
    if (key !== skyKey) { bakeSky(); skyKey = key; }
    ctx.clearRect(0, 0, W, H);
    ctx.drawImage(skyCv, 0, 0);
    if (wOver > 0.01) { ctx.fillStyle = 'rgba(9, 12, 21, ' + (0.30 * wOver).toFixed(3) + ')'; ctx.fillRect(0, 0, W, H); }

    if (!reduce.matches) drift = (drift + (dt || 0.016) * 3.6 * (1 + 2.2 * wWind + 0.5 * wRain)) % LW;
    const cx = Math.round(-M - drift + p.x * 12), cy = Math.round(-sy * depth.clouds);
    if (cy + cloudH > 0 && cy < H) {
      ctx.globalAlpha = 1 - 0.55 * clock.night;   /* the far layers sink into the night sky */
      slice(clouds, cx, cy, 1);
      slice(clouds, cx + LW, cy, 1);
      ctx.globalAlpha = 1;
    }
    if (wOver > 0.02) {
      ctx.globalAlpha = wOver * 0.5;
      slice(clouds, Math.round(-M - drift * 0.62 + p.x * 12), cy - 40, 1);
      slice(clouds, Math.round(-M - drift * 0.62 + p.x * 12) + LW, cy - 40, 1);
      ctx.globalAlpha = 1;
    }
    ctx.globalAlpha = 1 - 0.42 * clock.night;
    slice(far, Math.round(-M + p.x * 16), Math.round(-sy * depth.far + p.y * 2), LW / far.width);
    slice(mid, Math.round(-M + p.x * 30), Math.round(-sy * depth.mid + p.y * 3), LW / mid.width);
    ctx.globalAlpha = 1;
    const gx = Math.round(-M + p.x * 46), gsy = Math.round(-sy * depth.ground + p.y * 4);
    slice(ground, gx, gsy, 1);

    /* the light grid lands with the ground: shade, then the straight sun/moon light,
       then the warm bloom, all additive after the shadow */
    slice(lightCv, gx, gsy, PX, true);
    ctx.globalCompositeOperation = 'lighter';
    if (directCv) slice(directCv, gx, gsy, PX, true);
    if (warmCv) slice(warmCv, gx, gsy, PX, true);
    if (lavas.length) {
      const now = performance.now();
      const spr = glowSprite(false);
      for (let i = 0; i < lavas.length; i++) {
        const L = lavas[i];
        const lx = gx + L.x + PX / 2, ly = gsy + L.y + PX / 2;
        if (lx < -180 || lx > W + 180 || ly < -180 || ly > H + 180) continue;
        const r = PX * 2.3;
        ctx.globalAlpha = 0.62 + 0.14 * Math.sin(now * 0.0011 + i * 1.7);
        ctx.drawImage(spr, lx - r, ly - r, r * 2, r * 2);
      }
      ctx.globalAlpha = 1;
    }
    ctx.globalCompositeOperation = 'source-over';
    if (torches.length) {
      const now = performance.now();
      const spr = glowSprite(true);
      ctx.globalCompositeOperation = 'lighter';
      for (let i = 0; i < torches.length; i++) {
        const t = torches[i];
        const tx = gx + t.x + PX / 2, ty = gsy + t.y + PX / 2;
        if (tx < -200 || tx > W + 200 || ty < -200 || ty > H + 200) continue;
        const r = PX * (5 + 0.35 * Math.sin(now * 0.0012 + i * 2.1));
        ctx.globalAlpha = 0.9;
        ctx.drawImage(spr, tx - r, ty - r, r * 2, r * 2);
      }
      ctx.globalAlpha = 1;
      ctx.globalCompositeOperation = 'source-over';
      for (const t of torches) {
        const sx = gx + t.x, ty = gsy + t.y;
        if (sx < -PX || sx > W || ty < -PX || ty > H) continue;
        if (TEX.torch) ctx.drawImage(TEX.torch, sx, ty, PX, PX);
      }
    }
    celestial(gsy);
    drawWeather(gx, gsy);
  }

  /* the sun and the moon, at the height the clock says; the ground in front hides them */
  function celestial(gsy) {
    const put = (img, x, y, size, sun) => {
      if (!colSurf.length) return;
      const i = Math.max(0, Math.min(colSurf.length - 1, Math.floor((x + M) / PX)));
      if (colSurf[i] + gsy <= y + size * 0.35) return;
      const r = size / 2;
      const reach = r * (sun ? 3.6 : 5.8);
      const gl = ctx.createRadialGradient(x, y, r * 0.2, x, y, reach);
      if (sun) {
        gl.addColorStop(0, 'rgba(255, 242, 190, 0.68)');
        gl.addColorStop(0.3, 'rgba(255, 226, 150, 0.24)');
        gl.addColorStop(1, 'rgba(255, 212, 118, 0)');
      } else {
        gl.addColorStop(0, 'rgba(212, 226, 255, 0.32)');
        gl.addColorStop(0.28, 'rgba(170, 196, 255, 0.15)');
        gl.addColorStop(1, 'rgba(148, 176, 255, 0)');
      }
      ctx.fillStyle = gl;
      ctx.fillRect(x - reach, y - reach, reach * 2, reach * 2);
      if (img) {
        ctx.globalCompositeOperation = 'lighter';   /* the sprite is a black plate with a lit core */
        ctx.drawImage(img, Math.round(x - r), Math.round(y - r), size, size);
        ctx.globalCompositeOperation = 'source-over';
      }
    };
    if (SUN && clock.sunAlt > -0.05 && clock.sunT > -0.02 && clock.sunT < 1.02) {
      put(SUN, W * (0.06 + 0.88 * clock.sunT), hor - clock.sunAlt * hor * 0.72, 64, true);
    }
    if (MOON && clock.moonAlt > -0.05 && clock.moonT > -0.02 && clock.moonT < 1.02) {
      put(MOON, W * (0.06 + 0.88 * clock.moonT), hor - clock.moonAlt * hor * 0.72, 48, false);
    }
  }

  let lastDraw = 0, last = 0;
  function frame(now) {
    raf = 0;
    if (document.hidden) { raf = requestAnimationFrame(frame); return; }
    const dt = Math.min(0.05, last ? (now - last) / 1000 : 0.016);
    last = now;
    const k = reduce.matches ? 1 : Math.min(1, dt * 12);
    p.x += (p.tx - p.x) * k;
    p.y += (p.ty - p.y) * k;
    const target = window.scrollY || 0;
    sy += (target - sy) * (reduce.matches ? 1 : Math.min(1, dt * 14));
    if (Math.abs(target - sy) < 0.4) sy = target;

    updateWeather(dt, now);
    const moving = Math.abs(p.tx - p.x) > 0.002 || Math.abs(p.ty - p.y) > 0.002 || Math.abs(target - sy) > 0.4;
    if (moving || now - lastDraw > 90 || wActive()) { draw(dt); lastDraw = now; }
    raf = requestAnimationFrame(frame);
  }

  function kick() { if (!raf) raf = requestAnimationFrame(frame); }

  /* 手机用陀螺仪驱动景深，桌面仍用鼠标指针。
     两者只改变各层的视差目标值，真正的位移在 frame 里平滑过渡。 */
  const gyro = matchMedia('(pointer: coarse)').matches
    || (navigator.maxTouchPoints > 0 && window.innerWidth < 900);
  if (gyro) {
    let base = null;            /* 首次姿态作为零点，避免拿起手机就偏移 */
    let lastAngle = null;
    let ox = 0, oy = 0;         /* 低通后的倾斜量 */
    const clamp1 = (v) => Math.max(-1, Math.min(1, v));
    const onOrient = (e) => {
      if (reduce.matches || e.gamma == null || e.beta == null) return;
      const angle = (screen.orientation && screen.orientation.angle) || window.orientation || 0;
      if (angle !== lastAngle) { lastAngle = angle; base = null; return; }
      if (!base) { base = { g: e.gamma, b: e.beta }; return; }
      let g = e.gamma - base.g;
      let b = e.beta - base.b;
      /* 横屏时交换前后/左右轴，保证倾斜方向与画面一致 */
      if (Math.abs(angle) % 180 === 90) { const t = g; g = -b; b = t; }
      ox += (clamp1(g / 28) - ox) * 0.18;
      oy += (clamp1(b / 28) - oy) * 0.18;
      p.tx = -ox;
      p.ty = -oy;
      kick();
    };
    let bound = false;
    const bind = () => {
      if (bound) return;
      bound = true;
      on(window, 'deviceorientation', onOrient, { passive: true });
    };
    const needsPerm = typeof DeviceOrientationEvent !== 'undefined'
      && typeof DeviceOrientationEvent.requestPermission === 'function';
    const ask = () => {
      if (bound) return;
      if (!needsPerm) { bind(); return; }
      try {
        DeviceOrientationEvent.requestPermission()
          .then((state) => { if (state === 'granted') bind(); })
          .catch(() => {});
      } catch (e) {}
    };
    if (needsPerm) {
      /* iOS 13+ 等浏览器必须在用户手势内申请陀螺仪权限 */
      on(window, 'touchstart', ask, { once: true, passive: true });
      on(window, 'click', ask, { once: true });
    } else {
      bind();
    }
  } else {
    on(window, 'pointermove', (e) => {
      p.tx = (e.clientX / window.innerWidth - 0.5) * -2;
      p.ty = (e.clientY / window.innerHeight - 0.5) * -2;
      kick();
    }, { passive: true });
  }
  on(window, 'scroll', () => { kick(); }, { passive: true });
  on(window, 'focus', () => { clock = readClock(); applyTheme(); kick(); });
  on(window, 'pageshow', () => { clock = readClock(); applyTheme(); kick(); });

  let rz = 0, bz = 0;
  on(window, 'resize', () => { clearTimeout(rz); rz = setTimeout(() => { build(); draw(); }, 200); });
  if ('ResizeObserver' in window) {
    bodyRO = new ResizeObserver(() => { clearTimeout(bz); bz = setTimeout(() => { const h = document.documentElement.scrollHeight; if (Math.abs(h - docH) > 40) { build(); draw(); } }, 300); });
    bodyRO.observe(document.body);
  }
  on(reduce, 'change', () => { p.tx = p.ty = 0; p.x = p.y = 0; draw(); });

  function loadCelestial() {
    const one = (src) => new Promise((res) => {
      const im = new Image();
      im.onload = () => res(im);
      im.onerror = () => res(null);
      im.src = src;
    });
    return Promise.all([
      one('/minecraft/textures/environment/celestial/sun.png'),
      one('/minecraft/textures/environment/celestial/moon/full_moon.png'),
    ]).then(([s, m]) => { SUN = s; MOON = m; });
  }

  Promise.all([loadTextures(), loadCelestial()]).then(() => {
    build();
    root.classList.add('has-field');
    sy = window.scrollY || 0;
    draw();
    kick();
    /* PJAX 回首页时布局/字体/移动端地址栏尚未稳定，首帧可能量到旧高度：
       下一帧与字体就绪后各重建一次，保证画布不会留黑 */
    requestAnimationFrame(() => { build(); draw(); kick(); });
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(() => { build(); draw(); kick(); });
    setTimeout(() => {
      try {
        const d = ctx.getImageData(0, 0, Math.min(64, cv.width), Math.min(64, cv.height)).data;
        let lit = 0;
        for (let i = 0; i < d.length; i += 40) { if (d[i] + d[i + 1] + d[i + 2] > 24) lit++; }
        if (!lit) { build(); draw(); kick(); }
      } catch (e) {}
    }, 1200);
  });

  /* the clock keeps running: every minute the sun and moon move a little, and the rays
     are cast again so the shadows swing with them */
  clockTimer = setInterval(() => {
    const c = readClock();
    document.body.classList.toggle('mc-day', c.sunAlt > 0);
    if (Math.abs(c.day - clock.day) > 0.008) {
      clock = c; skyKey = ''; bakeVis(); paintLight(); kick();
      applyTheme();
    }
  }, 60000);

  /* PJAX 离页 teardown：停循环、摘监听、清种子，避免背景被带到其它页面 */
  if (window.dfOnLeave) window.dfOnLeave(() => {
    if (raf) cancelAnimationFrame(raf);
    raf = 0;
    clearTimeout(rz); clearTimeout(bz);
    clearInterval(clockTimer); clearInterval(dbgTimer);
    if (bodyRO) bodyRO.disconnect();
    L.forEach(([t, e, f, o]) => t.removeEventListener(e, f, o));
    delete root.dataset.seed;
  });
})();






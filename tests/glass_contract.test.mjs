import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const read = (file) => readFile(resolve(root, file), 'utf8');

const glass = await read('public/assets/css/glass.css');
const glassJs = await read('public/assets/js/glass.js');
const base = await read('public/assets/css/style.css');
const layouts = {
  panel: await read('app/Views/layouts/panel.php'),
  public: await read('app/Views/layouts/public.php'),
  blank: await read('app/Views/layouts/blank.php'),
};

// Setiap layout memuat lapisan glass, class `glass`, dan latar cair.
for (const [name, src] of Object.entries(layouts)) {
  assert.match(src, /css\/glass\.css/, `${name} layout must load glass.css`);
  assert.match(src, /js\/glass\.js/, `${name} layout must load glass.js`);
  assert.match(src, /\bglass\b/, `${name} layout must mark body with .glass`);
  assert.match(src, /glass-bg/, `${name} layout needs the fluid backdrop element`);
  assert.ok(src.indexOf('css/style.css') < src.indexOf('css/glass.css'), `${name}: glass.css must load after style.css`);
}

// Layering: tidak menyentuh UI lama, semua aturan ter-scope.
assert.match(glass, /backdrop-filter/, 'glass layer needs backdrop-filter');
assert.match(glass, /@media screen/, 'glass layer must be screen-only so print stays clean');
assert.match(glass, /prefers-reduced-motion/, 'fluid motion must respect reduced-motion');
assert.match(glass, /prefers-reduced-transparency/, 'glass must respect reduced-transparency');
assert.match(glass, /@supports not/, 'glass needs a fallback without backdrop-filter');
assert.doesNotMatch(glass, /:root\s*\{/, 'glass must not redefine the :root palette');

// Setiap selector di glass.css harus di-scope ke body.glass / .glass-bg (kecuali at-rule & keyframes).
const stripped = glass.replace(/\/\*[\s\S]*?\*\//g, '');
const selectors = [...stripped.matchAll(/(^|[}{;])\s*([^{}@;]+)\{/g)].map((m) => m[2].trim());
const splitTopLevel = (sel) => {
  const out = [];
  let depth = 0;
  let cur = '';
  for (const ch of sel) {
    if (ch === '(' || ch === '[') depth++;
    if (ch === ')' || ch === ']') depth--;
    if (ch === ',' && depth === 0) { out.push(cur.trim()); cur = ''; } else cur += ch;
  }
  if (cur.trim()) out.push(cur.trim());
  return out;
};
const keyframeSteps = /^(from|to|\d+(\.\d+)?%(\s*,\s*\d+(\.\d+)?%)*)$/;
for (const sel of selectors) {
  if (keyframeSteps.test(sel)) continue;
  for (const part of splitTopLevel(sel)) {
    assert.ok(/^(body\.glass|\.glass-bg)/.test(part), `unscoped selector in glass.css: "${part}"`);
  }
}

// Kontrak lama tetap utuh (ditambah, bukan diganti).
assert.match(base, /prefers-reduced-motion/);
assert.match(layouts.panel, /toast-stack/);
assert.match(layouts.panel, /aria-current/);

// JS dekoratif: tidak boleh jalan di layar sentuh / reduced-motion.
assert.match(glassJs, /prefers-reduced-motion/);
assert.match(glassJs, /pointer: coarse/);

console.log('Glass contract checks passed');

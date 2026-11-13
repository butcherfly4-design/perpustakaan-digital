import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const read = (file) => readFile(resolve(root, file), 'utf8');

const panel = await read('app/Views/layouts/panel.php');
const dashboard = await read('app/Views/dashboard/staf.php');
const css = await read('public/assets/css/style.css');
const js = await read('public/assets/js/app.js');

assert.match(panel, /toast-stack/, 'panel needs a live toast stack');
assert.match(panel, /aria-current/, 'active navigation needs an aria-current state');
assert.match(dashboard, /page-intro/, 'dashboard needs a clear page introduction');
assert.match(dashboard, /priority-card/, 'dashboard needs an actionable priority callout');
assert.match(css, /prefers-reduced-motion/, 'visual motion must respect reduced-motion');
assert.match(css, /\.skip-link/, 'keyboard users need a skip link');
assert.match(js, /trapFocus/, 'modal needs keyboard focus containment');
assert.match(js, /lastFocused/, 'modal needs focus restoration');
assert.match(js, /filter-empty/, 'table filtering needs an empty state');
assert.match(js, /aria-expanded/, 'mobile navigation needs expanded state');

console.log('UI contract checks passed');

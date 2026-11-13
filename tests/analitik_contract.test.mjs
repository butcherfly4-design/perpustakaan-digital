import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const read = (f) => readFile(resolve(root, f), 'utf8');

const routes = await read('app/Config/routes.php');
const model = await read('app/Models/Analitik.php');
const view = await read('app/Views/analitik/index.php');
const js = await read('public/assets/js/analytics.js');

assert.match(routes, /'\/analitik',\s*'AnalitikController@index',\s*\$staff/);
assert.match(routes, /'\/api\/analitik',\s*'AnalitikController@api',\s*\$staff/);
assert.match(model, /const PERIODE = \['bulanan' => '%Y-%m', 'mingguan' => '%x-W%v', 'tahunan' => '%Y'\]/);
assert.match(model, /BETWEEN \? AND \?/, 'filter rentang pakai prepared statement');
assert.doesNotMatch(model, /\$_GET/, 'input tidak boleh masuk SQL langsung');
assert.match(model, /DATE_FORMAT/);
assert.match(view, /id="md-kpi"/);
assert.match(view, /id="md-chart-seri"/);
assert.match(view, /id="md-chart-kategori"/);
assert.match(view, /id="md-top-buku"/);
assert.match(view, /id="md-top-anggota"/);
assert.match(view, /name="periode"/);
assert.match(view, /value="mingguan"/);
assert.match(view, /value="tahunan"/);
assert.match(js, /function drawSeri\(/);
assert.match(js, /function drawDonut\(/);
assert.match(js, /api\/analitik/);
assert.match(js, /createElementNS\(NS,/, 'chart SVG buatan sendiri');
assert.match(js, /'http:\/\/www\.w3\.org\/2000\/svg'/, 'namespace SVG didefinisikan');

console.log('Analitik contract checks passed');
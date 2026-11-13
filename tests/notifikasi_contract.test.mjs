import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const read = (f) => readFile(resolve(root, f), 'utf8');

const routes = await read('app/Config/routes.php');
const svc = await read('app/Models/NotifikasiService.php');
const mailer = await read('app/Models/Mailer.php');
const ctrl = await read('app/Controllers/NotifikasiBaruController.php');
const view = await read('app/Views/notifikasi/index.php');
const pref = await read('app/Views/notifikasi/pengaturan.php');
const badge = await read('public/assets/js/notifikasi-badge.js');

assert.match(routes, /'\/notifikasi',\s*'NotifikasiBaruController@index',\s*\$auth/);
assert.match(routes, /'\/notifikasi\/hapus',\s*'NotifikasiBaruController@hapus',\s*\$auth/);
assert.match(routes, /'\/notifikasi\/pengaturan',\s*'NotifikasiBaruController@pengaturan',\s*\$auth/);
assert.match(routes, /'\/api\/notifikasi\/badge',\s*'NotifikasiBaruController@badge',\s*\$auth/);
assert.match(routes, /'\/pengumuman',\s*'PengumumanController@index',\s*\$staff/);
assert.match(routes, /'\/pengumuman\/simpan',\s*'PengumumanController@simpan',\s*\$staff/);
assert.match(routes, /'\/pengumuman\/nonaktifkan',\s*'PengumumanController@nonaktifkan',\s*\$staff/);

assert.match(svc, /function sweep\(/);
assert.match(svc, /INSERT IGNORE INTO notifikasi_log/, 'anti-duplikat');
assert.match(svc, /DATE_ADD\(CURDATE\(\), INTERVAL 1 DAY\)/, 'pengingat H-1');
assert.match(svc, /pengingat_jatuh_tempo/);
assert.match(svc, /keterlambatan/);
assert.match(svc, /denda_diperbarui/);
assert.match(svc, /Reservasi::sweep\(\)/);
assert.match(svc, /pengumuman/);
assert.match(svc, /catch \(\\?Throwable/, 'sweep tidak boleh merusak halaman');
assert.match(svc, /notifikasi_pref/);
assert.match(mailer, /stream_socket_client/);
assert.match(mailer, /STARTTLS/);
assert.match(mailer, /smtp_host/);
assert.match(mailer, /return false/, 'best-effort, tidak melempar');
assert.match(ctrl, /user\(\)\['id'\]/);
assert.doesNotMatch(ctrl, /\$_POST\['user_id'\]/);
assert.match(view, /belum=1/, 'filter belum dibaca');
assert.match(pref, /email_alamat/);
assert.match(pref, /smtp_host/);
assert.match(badge, /api\/notifikasi\/badge/);
assert.match(badge, /data-badge-notif/);

console.log('Notifikasi contract checks passed');
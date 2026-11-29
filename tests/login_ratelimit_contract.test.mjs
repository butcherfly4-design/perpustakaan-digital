import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const read = (f) => readFile(resolve(root, f), 'utf8');

const sql = await read('database/database.sql');
const model = await read('app/Models/LoginRateLimiter.php');
const ctrl = await read('app/Controllers/AuthController.php');

/* --- Tahap 2a: skema login_attempt (CREATE TABLE IF NOT EXISTS, portabel) --- */
assert.match(sql, /CREATE TABLE IF NOT EXISTS login_attempt/, 'tabel login_attempt idempotent');
assert.match(sql, /ip\s+VARCHAR\(45\)/, 'kolom ip muat IPv6');
assert.match(sql, /username\s+VARCHAR\(50\)/);
assert.match(sql, /jenis\s+ENUM\('login','register'\)/, 'pisahkan login & register');
assert.match(sql, /sukses\s+TINYINT\(1\)/);
assert.match(sql, /created_at\s+TIMESTAMP/, 'jendela geser berbasis waktu');
assert.match(sql, /INDEX idx_la_ip/, 'indeks per IP');
assert.match(sql, /INDEX idx_la_user/, 'indeks per username');
assert.match(sql, /INDEX idx_la_waktu/);

/* --- Tahap 2d: batas 5 gagal -> kunci 15 menit; register 5/jam --- */
assert.match(model, /MAKS_LOGIN\s*=\s*5/, 'login: maks 5');
assert.match(model, /KUNCI_LOGIN\s*=\s*900/, 'login: kunci 900 detik = 15 menit');
assert.match(model, /MAKS_REGISTER\s*=\s*5/, 'register: maks 5');
assert.match(model, /KUNCI_REGISTER\s*=\s*3600/, 'register: 3600 detik = 1 jam');

/* Per IP DAN per username (bukan hanya salah satu). */
assert.match(model, /function sisaKunciLogin\(string \$ip, string \$username\)/);
assert.match(model, /\(ip = \? OR username = \?\)/, 'login dikunci per IP ATAU username');
assert.match(model, /function sisaKunciRegister\(string \$ip\)/);
assert.match(model, /jenis='register' AND ip = \?/, 'register dibatasi per IP');

/* Jendela geser dihitung dari waktu DB, bukan session. */
assert.match(model, /INTERVAL \$window SECOND/, 'jendela geser');
assert.match(model, /UNIX_TIMESTAMP\(MAX\(created_at\)\)/);
assert.doesNotMatch(model, /\$_SESSION/, 'tidak lagi menghitung lewat session');

/* Semua query prepared statement; ip dari REMOTE_ADDR, bukan input SQL langsung. */
assert.match(model, /INSERT INTO login_attempt \(ip, username, jenis, sukses\) VALUES \(\?,\?,'login',0\)/);
assert.match(model, /INSERT INTO login_attempt \(ip, username, jenis, sukses\) VALUES \(\?,\?,'register',1\)/);
assert.match(model, /\$_SERVER\['REMOTE_ADDR'\]/, 'ip dari server, bukan klien');
assert.match(model, /function bersihkanLogin\(string \$username\)/, 'login sukses hapus riwayat gagal');
assert.match(model, /DELETE FROM login_attempt WHERE jenis='login' AND username = \?/);
assert.match(model, /function prune\(\)/, 'pangkas catatan lama');

/* --- Wiring di AuthController --- */
assert.match(ctrl, /LoginRateLimiter::sisaKunciLogin\(\$ip, \$username\)/, 'login cek kunci');
assert.match(ctrl, /LoginRateLimiter::catatLoginGagal\(\$ip, \$username\)/, 'login catat gagal');
assert.match(ctrl, /LoginRateLimiter::bersihkanLogin\(\$username\)/, 'login sukses bersihkan');
assert.match(ctrl, /Terlalu banyak percobaan login/, 'pesan kunci login');
assert.match(ctrl, /LoginRateLimiter::sisaKunciRegister\(\$ip\)/, 'register cek kunci');
assert.match(ctrl, /LoginRateLimiter::catatRegister\(\$ip\)/, 'register catat sukses');
assert.match(ctrl, /Terlalu banyak pendaftaran dari jaringan ini/, 'pesan kunci register');

console.log('Login rate-limit contract checks passed');
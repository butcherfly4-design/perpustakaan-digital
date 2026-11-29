import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const read = (f) => readFile(resolve(root, f), 'utf8');

const sql = await read('database/database.sql');
const model = await read('app/Models/PasswordReset.php');
const ctrl = await read('app/Controllers/AuthController.php');
const routes = await read('app/Config/routes.php');
const lupa = await read('app/Views/auth/lupa_password.php');
const reset = await read('app/Views/auth/reset_password.php');
const login = await read('app/Views/auth/login.php');

/* --- Tahap 2a: skema password_reset --- */
assert.match(sql, /CREATE TABLE IF NOT EXISTS password_reset/, 'tabel idempotent');
assert.match(sql, /token_hash\s+CHAR\(64\)/, 'hanya hash SHA-256 (64 hex) yang disimpan');
assert.match(sql, /expires_at\s+DATETIME/);
assert.match(sql, /used_at\s+DATETIME\s+NULL/, 'penanda sekali pakai');
assert.match(sql, /UNIQUE KEY uq_pwreset_token/, 'token unik');
assert.match(sql, /FOREIGN KEY \(user_id\) REFERENCES users\(id\)/, 'FK ke users');
assert.match(sql, /ON DELETE CASCADE/, 'token ikut terhapus bila user dihapus');

/* --- Tahap 2e: token sekali pakai, hash saja, kedaluwarsa 1 jam --- */
assert.match(model, /function buatToken\(int \$userId\)/);
assert.match(model, /bin2hex\(random_bytes\(32\)\)/, 'token acak 256-bit');
assert.match(model, /hash\('sha256', \$token\)/, 'simpan hash, bukan token mentah');
assert.match(model, /INSERT INTO password_reset \(user_id, token_hash, expires_at\)/);
assert.match(model, /NOW\(\) \+ INTERVAL 3600 SECOND/, 'kedaluwarsa 1 jam');
assert.doesNotMatch(model, /INSERT INTO password_reset \([^)]*\btoken\b[^)]*\)\s*VALUES/, 'kolom token mentah tidak disimpan');
assert.match(model, /DELETE FROM password_reset WHERE user_id = \?/, 'token lama dihapus saat buat baru');

assert.match(model, /function verifikasi\(string \$token\)/);
assert.match(model, /preg_match\('\/\^\[a-f0-9\]\{64\}\$\/', \$token\)/, 'format token divalidasi');
assert.match(model, /used_at IS NULL AND expires_at > NOW\(\)/, 'hanya token belum dipakai & belum kedaluwarsa');
assert.match(model, /function pakai\(int \$id\)/);
assert.match(model, /UPDATE password_reset SET used_at = NOW\(\) WHERE id = \? AND used_at IS NULL/, 'klaim atomik sekali pakai');
assert.match(model, /->rowCount\(\) > 0/, 'pakai() gagal bila sudah diklaim');
assert.match(model, /function prune\(\)/);

/* --- Wiring AuthController: SMTP-off jelas, anti-enumerasi, transaksi --- */
assert.match(ctrl, /function kirimReset\(\)/);
assert.match(ctrl, /setting\('smtp_host', ''\)/, 'cek SMTP aktif');
assert.match(ctrl, /Layanan email belum dikonfigurasi/, 'SMTP off -> pesan reset oleh petugas');
assert.match(ctrl, /PasswordReset::buatToken\(/);
assert.match(ctrl, /Mailer::kirim\(/, 'kirim lewat Mailer yang sudah ada');
assert.match(ctrl, /Tidak dapat mengirim link reset/, 'pesan netral anti-enumerasi username');
assert.match(ctrl, /function resetPassword\(\)/);
assert.match(ctrl, /PasswordReset::verifikasi\(\$token\)/);
assert.match(ctrl, /PasswordReset::pakai\(/, 'klaim sekali pakai');
assert.match(ctrl, /User::setPassword\(/, 'ganti password');
assert.match(ctrl, /PasswordReset::begin\(\)/);
assert.match(ctrl, /PasswordReset::commit\(\)/);
assert.match(ctrl, /PasswordReset::rollback\(\)/);
assert.match(ctrl, /\$_SERVER\['SERVER_NAME'\]/, 'URL reset dari SERVER_NAME');
assert.doesNotMatch(ctrl, /HTTP_HOST/, 'tidak percaya header Host klien');

/* --- Route --- */
assert.match(routes, /'\/lupa-password',\s*'AuthController@lupaForm',\s*\['guest'\]/);
assert.match(routes, /'\/lupa-password',\s*'AuthController@kirimReset',\s*\['guest'\]/);
assert.match(routes, /'\/reset-password\/\{token\}',\s*'AuthController@resetForm'/);
assert.match(routes, /'\/reset-password',\s*'AuthController@resetPassword'/);

/* --- View --- */
assert.match(lupa, /\$smtpAktif/, 'cabang SMTP aktif/nonaktif');
assert.match(lupa, /reset password dilakukan oleh petugas/, 'SMTP off: instruksi petugas, bukan email palsu');
assert.match(lupa, /url\('\/lupa-password'\)/);
assert.match(reset, /name="token"/, 'token dikirim tersembunyi');
assert.match(reset, /\$valid/, 'cabang token valid/kedaluwarsa');
assert.match(reset, /data-minlen="6"/, 'password minimal 6');
assert.match(login, /url\('\/lupa-password'\)/, 'tautan lupa password di halaman login');

console.log('Password reset contract checks passed');
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const read = (f) => readFile(resolve(root, f), 'utf8');

const routes = await read('app/Config/routes.php');
const svc = await read('app/Models/BackupService.php');
const ctrl = await read('app/Controllers/BackupController.php');
const view = await read('app/Views/backup/index.php');

assert.match(routes, /'\/backup',\s*'BackupController@index',\s*\$super/);
assert.match(routes, /'\/backup\/buat',\s*'BackupController@buat',\s*\$super/);
assert.match(routes, /'\/backup\/download\/\{id\}',\s*'BackupController@download',\s*\$super/);
assert.match(routes, /'\/backup\/hapus',\s*'BackupController@hapus',\s*\$super/);
assert.match(routes, /'\/backup\/restore',\s*'BackupController@restore',\s*\$super/);

assert.match(svc, /-- PERPUSTAKAAN BACKUP v1/, 'tanda tangan dump');
assert.match(svc, /SHOW TABLES/);
assert.match(svc, /SHOW CREATE TABLE/);
assert.match(svc, /storage\/backups/, 'di luar docroot');
assert.match(svc, /DROP DATABASE/, 'blokir DROP DATABASE');
assert.match(svc, /TRUNCATE/);
assert.match(svc, /GRANT/);
assert.match(svc, /INTO OUTFILE/);
assert.match(svc, /LOAD_FILE/);
assert.match(svc, /CREATE USER/);
assert.match(svc, /DROP TABLE IF EXISTS/, 'hanya DROP TABLE IF EXISTS yang diizinkan');
assert.match(svc, /INSERT INTO/, 'whitelist INSERT');
assert.match(svc, /buat\(\$userId\)|self::buat\(/, 'backup otomatis sebelum restore');
assert.match(svc, /function validasi\(/);
assert.match(svc, /function restore\(/);
assert.match(ctrl, /readfile/);
assert.match(ctrl, /UPLOAD_ERR_OK/);
assert.match(view, /id="md-restore-konfirmasi"/, 'konfirmasi checkbox');
assert.match(view, /id="md-restore-kata"/, 'konfirmasi ketik RESTORE');
assert.match(view, /RESTORE/);

console.log('Backup contract checks passed');
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const schema = await readFile(resolve(root, 'database/database.sql'), 'utf8');

assert.match(schema, /CREATE TABLE IF NOT EXISTS ulasan/);
assert.match(schema, /UNIQUE KEY uq_ulasan \(anggota_id, buku_id\)/, 'satu ulasan per anggota per buku');
assert.match(schema, /CREATE TABLE IF NOT EXISTS reservasi/);
assert.match(schema, /'menunggu','tersedia','diambil','batal','kedaluwarsa'/, 'status reservasi lengkap');
assert.match(schema, /CREATE TABLE IF NOT EXISTS ebook/);
assert.match(schema, /file_pdf\s+VARCHAR\(64\)/);
assert.match(schema, /CREATE TABLE IF NOT EXISTS ebook_baca/);
assert.match(schema, /CREATE TABLE IF NOT EXISTS pengumuman/);
assert.match(schema, /CREATE TABLE IF NOT EXISTS notifikasi_pref/);
assert.match(schema, /email_alamat VARCHAR\(120\)/, 'alamat email preferensi per user');
assert.match(schema, /CREATE TABLE IF NOT EXISTS notifikasi_log/);
assert.match(schema, /kunci\s+VARCHAR\(120\) NOT NULL UNIQUE/, 'anti-duplikat sweep');
assert.match(schema, /CREATE TABLE IF NOT EXISTS backup/);
assert.match(schema, /CREATE TABLE IF NOT EXISTS inventori_log/);
assert.match(schema, /'rusak','hilang','perawatan','perbaikan','ditemukan','penyesuaian'/, 'jenis inventori lengkap');
assert.match(schema, /ADD COLUMN IF NOT EXISTS stok_rusak/);
assert.match(schema, /ADD COLUMN IF NOT EXISTS stok_hilang/);
assert.match(schema, /ADD COLUMN IF NOT EXISTS stok_perawatan/);
assert.match(schema, /'denda_diperbarui'/);
assert.match(schema, /'reservasi_tersedia'/);
assert.match(schema, /'reservasi_kedaluwarsa'/);
assert.match(schema, /'pengumuman'/);
assert.match(schema, /INSERT IGNORE INTO pengaturan/);
assert.match(schema, /stok_minimum/);
assert.match(schema, /reservasi_masa_aktif/);
assert.match(schema, /smtp_host/);
assert.match(schema, /ebook_maks_mb/);
assert.ok(schema.indexOf('MIGRASI AMAN: 8 FITUR BARU') > schema.indexOf('CREATE TABLE IF NOT EXISTS wishlist'),
  'bagian migrasi baru di akhir, setelah wishlist');

console.log('Migrasi 8 fitur contract checks passed');
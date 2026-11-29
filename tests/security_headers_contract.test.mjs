import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const read = (f) => readFile(resolve(root, f), 'utf8');

const app = await read('app/Core/App.php');

/* --- Tahap 2b: header keamanan dasar di setiap respons --- */
assert.match(app, /function securityHeaders\(string \$path\)/);
assert.match(app, /\$this->securityHeaders\(\$this->requestPath\(\)\)/, 'dipanggil saat run()');
assert.match(app, /if \(headers_sent\(\)\)/, 'guard bila header sudah terkirim');
assert.match(app, /header\('X-Frame-Options: SAMEORIGIN'\)/, 'anti clickjacking');
assert.match(app, /header\('X-Content-Type-Options: nosniff'\)/, 'anti MIME sniffing');
assert.match(app, /header\('Referrer-Policy: same-origin'\)/);
assert.match(app, /header\('Content-Security-Policy: ' \. \$csp\)/, 'CSP dikirim');

/* --- CSP tidak merusak aset/inline yang sudah ada, tanpa CDN --- */
assert.match(app, /default-src 'self'/);
assert.match(app, /script-src 'self' 'unsafe-inline'/, 'inline handler/window.APP tetap jalan');
assert.match(app, /style-src 'self' 'unsafe-inline'/, 'gaya inline tetap jalan');
assert.match(app, /img-src 'self' data: blob:/, 'cover & pratinjau data/blob');
assert.match(app, /font-src 'self'/, 'font offline, bukan Google Fonts');
assert.match(app, /connect-src 'self'/, 'AJAX ke origin sendiri');
assert.match(app, /frame-src 'self'/, 'reader PDF e-book');
assert.match(app, /frame-ancestors 'self'/);
assert.match(app, /base-uri 'self'/);
assert.match(app, /form-action 'self'/);
assert.match(app, /object-src 'none'/);
assert.doesNotMatch(app, /unsafe-eval/, 'tidak mengizinkan eval');
assert.doesNotMatch(app, /fonts\.googleapis|cdn\.|unpkg|jsdelivr/, 'tanpa CDN eksternal');

/* --- Respons biner dikecualikan dari CSP agar tidak rusak --- */
assert.match(app, /ebook\/stream\|backup\/download/, 'stream PDF & unduhan backup dikecualikan');

console.log('Security headers contract checks passed');
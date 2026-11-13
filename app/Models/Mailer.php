<?php
namespace App\Models;

use App\Core\Model;
use Throwable;

/** SMTP socket murni PHP (tanpa PHPMailer). Aktif hanya bila smtp_host terisi. Best-effort. */
class Mailer extends Model
{
    public static function kirim(string $ke, string $subjek, string $isi): bool
    {
        $host = trim((string) setting('smtp_host', ''));
        if ($host === '' || !filter_var($ke, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $port = (int) setting('smtp_port', 587);
        $user = (string) setting('smtp_user', '');
        $pass = (string) setting('smtp_pass', '');
        $from = trim((string) setting('smtp_from', ''));
        if ($from === '') { $from = $user !== '' ? $user : 'noreply@localhost'; }

        $fp = null;
        try {
            $fp = @stream_socket_client("tcp://$host:$port", $errno, $errstr, 10);
            if (!$fp) { return false; }
            stream_set_timeout($fp, 10);

            $baca = static function () use ($fp): string {
                $out = '';
                while (($line = fgets($fp, 515)) !== false) {
                    $out .= $line;
                    if (isset($line[3]) && $line[3] === ' ') { break; }
                }
                return $out;
            };
            $tulis = static function (string $cmd) use ($fp): void { fwrite($fp, $cmd . "\r\n"); };
            $harap = static function (string $kode, string $label) use ($baca): void {
                $r = $baca();
                if (!str_starts_with($r, $kode)) {
                    throw new \RuntimeException("SMTP $label: $r");
                }
            };
            $ehlo = 'EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'localhost');

            $harap('220', 'sambutan');
            $tulis($ehlo); $harap('250', 'EHLO');
            if ($port !== 25) {
                $tulis('STARTTLS'); $harap('220', 'STARTTLS');
                if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new \RuntimeException('TLS gagal');
                }
                $tulis($ehlo); $harap('250', 'EHLO ulang');
            }
            if ($user !== '') {
                $tulis('AUTH LOGIN'); $harap('334', 'AUTH');
                $tulis(base64_encode($user)); $harap('334', 'user');
                $tulis(base64_encode($pass)); $harap('235', 'pass');
            }
            $tulis('MAIL FROM:<' . $from . '>'); $harap('250', 'MAIL');
            $tulis('RCPT TO:<' . $ke . '>'); $harap('250', 'RCPT');
            $tulis('DATA'); $harap('354', 'DATA');
            $headers = "From: <$from>\r\nTo: <$ke>\r\n"
                . "Subject: =?UTF-8?B?" . base64_encode($subjek) . "?=\r\n"
                . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
            fwrite($fp, $headers . chunk_split(base64_encode($isi), 76, "\r\n") . "\r\n.\r\n");
            $harap('250', 'kirim');
            $tulis('QUIT');
            fclose($fp);
            return true;
        } catch (Throwable $e) {
            error_log('Mailer: ' . $e->getMessage());
            if (is_resource($fp)) { fclose($fp); }
            return false;
        }
    }
}
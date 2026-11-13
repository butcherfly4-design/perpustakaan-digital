<?php
namespace App\Core;

use RuntimeException;

/** Dilempar untuk menghentikan request dengan kode HTTP tertentu (403, 404, 419, ...). */
class HttpException extends RuntimeException
{
    public bool $json = false;

    public function __construct(int $code, string $message = '', bool $json = false)
    {
        parent::__construct($message, $code);
        $this->json = $json;
    }
}

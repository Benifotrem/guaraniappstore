<?php
/** Respuesta capturada en modo de pruebas (Http::$testing). */
final class HttpResponse extends RuntimeException
{
    public function __construct(public readonly int $status, public readonly array $data, public readonly array $headers = [])
    {
        parent::__construct('HTTP ' . $status);
    }
}

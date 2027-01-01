<?php

namespace Tests;

use Firebase\JWT\JWT;

// Firma tokens de prueba con llaves temporales. Nunca usa las reales.
trait ConToken
{
    private static ?string $privada = null;

    private static string $rutaPublica;

    protected function token(string $rol, ?int $contribuyenteId, int $dura = 60, ?string $llave = null): string
    {
        self::$privada ??= $this->crearLlaves();
        config(['jwt.llave_publica' => self::$rutaPublica]);

        return JWT::encode([
            'sub' => '1', 'rol' => $rol, 'contribuyente_id' => $contribuyenteId, 'exp' => time() + $dura,
        ], $llave ?? self::$privada, 'RS256');
    }

    protected function entrarComoContribuyente(int $id): static
    {
        return $this->withToken($this->token('contribuyente', $id));
    }

    protected function entrarComoFuncionario(): static
    {
        return $this->withToken($this->token('funcionario', null));
    }

    protected function crearLlaves(): string
    {
        $par = openssl_pkey_new(['private_key_bits' => 2048]);
        openssl_pkey_export($par, $privada);

        self::$rutaPublica ??= tempnam(sys_get_temp_dir(), 'llave');
        if (self::$privada === null) {
            file_put_contents(self::$rutaPublica, openssl_pkey_get_details($par)['key']);
        }

        return $privada;
    }
}

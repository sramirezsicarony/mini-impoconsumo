<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class GenerarLlaves extends Command
{
    protected $signature = 'llaves:generar';

    protected $description = 'Crea las dos llaves del JWT si todavía no existen';

    public function handle(): int
    {
        $privada = config('jwt.llave_privada');
        $publica = config('jwt.llave_publica');

        // Cambiar las llaves invalida todos los tokens ya entregados.
        if (is_file($privada) || is_file($publica)) {
            $this->info('Las llaves ya existen. No se cambió nada.');

            return self::SUCCESS;
        }

        $par = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($par, $textoPrivada);

        File::ensureDirectoryExists(dirname($privada));
        File::ensureDirectoryExists(dirname($publica));
        File::put($privada, $textoPrivada);
        File::put($publica, openssl_pkey_get_details($par)['key']);

        $this->info('Llaves creadas.');

        return self::SUCCESS;
    }
}

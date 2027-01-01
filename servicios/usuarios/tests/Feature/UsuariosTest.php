<?php

namespace Tests\Feature;

use App\Models\User;
use App\Servicios\Token;
use App\Servicios\VerificadorDeContribuyente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class UsuariosTest extends TestCase
{
    use RefreshDatabase;

    private string $carpeta;

    protected function setUp(): void
    {
        parent::setUp();

        // Llaves temporales: las pruebas nunca usan las reales.
        $this->carpeta = sys_get_temp_dir().'/llaves-'.uniqid();
        config([
            'jwt.llave_privada' => $this->carpeta.'/privada/jwt.pem',
            'jwt.llave_publica' => $this->carpeta.'/publica/jwt.pem',
        ]);
        $this->artisan('llaves:generar')->assertSuccessful();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->carpeta);
        parent::tearDown();
    }

    private function entrarComo(User $usuario): static
    {
        return $this->withToken(app(Token::class)->emitir($usuario));
    }

    private function nuevoUsuario(array $cambios = []): array
    {
        return array_merge([
            'nombre' => 'Pedro Ruiz',
            'correo' => 'pedro@example.com',
            'contrasena' => 'clave-de-prueba',
            'rol' => 'contribuyente',
            'contribuyente_id' => 8,
        ], $cambios);
    }

    public function test_usa_la_base_de_pruebas_y_no_la_real(): void
    {
        $this->assertSame('sqlite', config('database.default'));
    }

    public function test_inicia_sesion_y_el_token_lleva_los_datos_del_contrato(): void
    {
        $ana = User::factory()->create(['email' => 'ana@example.com', 'password' => 'clave-de-prueba']);

        $respuesta = $this->postJson('/api/v1/auth/login', [
            'correo' => 'ana@example.com', 'contrasena' => 'clave-de-prueba',
        ])->assertOk()->assertJsonPath('token_type', 'Bearer')->assertJsonPath('expires_in', 3600);

        $datos = app(Token::class)->validar($respuesta->json('access_token'));
        $this->assertSame((string) $ana->id, $datos->sub);
        $this->assertSame('contribuyente', $datos->rol);
        $this->assertSame(7, $datos->contribuyente_id);
    }

    public function test_rechaza_igual_un_correo_o_una_clave_incorrectos(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        foreach (['ana@example.com', 'nadie@example.com'] as $correo) {
            $this->postJson('/api/v1/auth/login', ['correo' => $correo, 'contrasena' => 'incorrecta'])
                ->assertUnauthorized()
                ->assertExactJson(['message' => 'Credenciales incorrectas.']);
        }
    }

    public function test_muestra_el_usuario_del_token_sin_la_contrasena(): void
    {
        $this->entrarComo(User::factory()->create(['name' => 'Ana Gómez']))
            ->getJson('/api/v1/auth/yo')
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Ana Gómez')
            ->assertJsonMissingPath('data.password');
    }

    public function test_rechaza_sin_token_vencido_o_alterado(): void
    {
        $this->getJson('/api/v1/auth/yo')->assertUnauthorized()->assertExactJson(['message' => 'No autenticado.']);

        $token = app(Token::class)->emitir(User::factory()->create());

        // Cambia el rol dentro del token sin volver a firmarlo.
        [$cabecera, , $firma] = explode('.', $token);
        $datos = rtrim(strtr(base64_encode('{"sub":"1","rol":"funcionario","exp":9999999999}'), '+/', '-_'), '=');
        $this->withToken("{$cabecera}.{$datos}.{$firma}")->getJson('/api/v1/auth/yo')->assertUnauthorized();

        config(['jwt.duracion' => -10]);
        $vencido = app(Token::class)->emitir(User::first());
        $this->withToken($vencido)->getJson('/api/v1/auth/yo')->assertUnauthorized();
    }

    public function test_un_funcionario_crea_usuarios_y_la_clave_queda_con_hash(): void
    {
        $this->entrarComo(User::factory()->funcionario()->create())
            ->postJson('/api/v1/usuarios', $this->nuevoUsuario())
            ->assertCreated()
            ->assertJsonPath('data.contribuyente_id', 8);

        $this->assertStringStartsWith('$2y$', User::where('email', 'pedro@example.com')->value('password'));
    }

    public function test_un_contribuyente_no_puede_crear_usuarios(): void
    {
        $this->entrarComo(User::factory()->create())
            ->postJson('/api/v1/usuarios', $this->nuevoUsuario())
            ->assertForbidden()
            ->assertExactJson(['message' => 'No tiene permiso para esta acción.']);
    }

    public function test_valida_el_contribuyente_segun_el_rol(): void
    {
        $this->entrarComo(User::factory()->funcionario()->create());

        $this->postJson('/api/v1/usuarios', $this->nuevoUsuario(['contribuyente_id' => null]))
            ->assertUnprocessable()->assertJsonValidationErrors('contribuyente_id');

        $this->postJson('/api/v1/usuarios', $this->nuevoUsuario(['rol' => 'funcionario']))
            ->assertUnprocessable()->assertJsonValidationErrors('contribuyente_id');

        $this->postJson('/api/v1/usuarios', $this->nuevoUsuario(['rol' => 'jefe']))
            ->assertUnprocessable()->assertJsonValidationErrors('rol');
    }

    public function test_rechaza_un_contribuyente_que_no_existe(): void
    {
        $this->mock(VerificadorDeContribuyente::class)->shouldReceive('existe')->with(999)->andReturnFalse();

        $this->entrarComo(User::factory()->funcionario()->create())
            ->postJson('/api/v1/usuarios', $this->nuevoUsuario(['contribuyente_id' => 999]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.contribuyente_id.0', 'El contribuyente no existe.');
    }

    public function test_conserva_el_id_de_la_solicitud(): void
    {
        $this->withHeader('X-Request-Id', 'req-789')->getJson('/api/v1/auth/yo')
            ->assertHeader('X-Request-Id', 'req-789');
    }

    public function test_anota_cada_solicitud_con_su_id(): void
    {
        Log::spy();

        $this->withHeader('X-Request-Id', 'req-789')->getJson('/api/v1/auth/yo')->assertUnauthorized();

        Log::shouldHaveReceived('info')
            ->withArgs(fn ($mensaje, $datos) => $datos['codigo'] === 401 && $datos['servicio'] === 'usuarios')
            ->once();
        $this->assertSame('req-789', Context::get('solicitud_id'));
    }
}

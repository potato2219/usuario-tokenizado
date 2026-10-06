<?php

use App\Models\Token;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('obtener lista de los 10 primeros usuarios unificada con success, message y data', function () {
    User::factory()->count(15)->create();

    $response = $this->getJson('/api/users');

    $response->assertOk()
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                '*' => ['id', 'name', 'username', 'email', 'created_at', 'updated_at'],
            ],
        ])
        ->assertJson(['success' => true])
        ->assertJsonCount(10, 'data');
});

test('crear usuario hasheando la contraseña con respuesta unificada', function () {
    $payload = [
        'name' => 'Carlos Perez',
        'username' => 'carlosp',
        'email' => 'carlos@example.com',
        'password' => 'secret123',
    ];

    $response = $this->postJson('/api/users', $payload);

    $response->assertStatus(201)
        ->assertJson([
            'success' => true,
            'message' => 'Usuario creado exitosamente con contraseña hasheada.',
            'data' => [
                'name' => 'Carlos Perez',
                'username' => 'carlosp',
                'email' => 'carlos@example.com',
            ],
        ]);

    $this->assertDatabaseHas('users', [
        'email' => 'carlos@example.com',
        'name' => 'Carlos Perez',
    ]);

    $user = User::where('email', 'carlos@example.com')->first();
    expect(Hash::check('secret123', $user->password))->toBeTrue();
});

test('crear usuario falla con email duplicado y devuelve respuesta unificada', function () {
    User::factory()->create(['email' => 'existing@example.com']);

    $response = $this->postJson('/api/users', [
        'name' => 'Otro Usuario',
        'email' => 'existing@example.com',
        'password' => 'secret123',
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'success' => false,
        ])
        ->assertJsonStructure([
            'success',
            'message',
            'data' => ['email'],
        ]);
});

test('iniciar sesion genera y devuelve un token de sesion en el modelo Token', function () {
    $user = User::factory()->create([
        'name' => 'Ana Gomez',
        'email' => 'ana@example.com',
        'password' => Hash::make('password123'),
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'ana@example.com',
        'password' => 'password123',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Inicio de sesión exitoso.',
        ])
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'token',
                'user' => ['id', 'name', 'email'],
            ],
        ]);

    $tokenValue = $response->json('data.token');
    expect($tokenValue)->toBeString()->not->toBeEmpty();

    $this->assertDatabaseHas('tokens', [
        'user_id' => $user->id,
        'token' => $tokenValue,
    ]);
});

test('iniciar sesion falla con credenciales incorrectas', function () {
    User::factory()->create([
        'email' => 'ana@example.com',
        'password' => Hash::make('password123'),
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'ana@example.com',
        'password' => 'wrongpass',
    ]);

    $response->assertStatus(401)
        ->assertJson([
            'success' => false,
            'message' => 'Credenciales incorrectas.',
            'data' => null,
        ]);
});

test('actualizar el campo name pasandole el token y el nuevo name en el body', function () {
    $user = User::factory()->create([
        'name' => 'Nombre Viejo',
        'email' => 'usuario@example.com',
    ]);

    $token = Token::factory()->create([
        'user_id' => $user->id,
        'token' => 'test-token-12345',
        'expires_at' => now()->addDays(7),
    ]);

    $response = $this->putJson('/api/users/update-name', [
        'token' => 'test-token-12345',
        'name' => 'Nombre Actualizado',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Campo name actualizado exitosamente.',
            'data' => [
                'id' => $user->id,
                'name' => 'Nombre Actualizado',
            ],
        ]);

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => 'Nombre Actualizado',
    ]);
});

test('actualizar el campo name pasandole el token en la cabecera Authorization Bearer', function () {
    $user = User::factory()->create([
        'name' => 'Nombre Original',
    ]);

    $token = Token::factory()->create([
        'user_id' => $user->id,
        'token' => 'bearer-token-abcde',
        'expires_at' => now()->addDays(7),
    ]);

    $response = $this->withHeader('Authorization', 'Bearer bearer-token-abcde')
        ->putJson('/api/users/update-name', [
            'name' => 'Nuevo Nombre Bearer',
        ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'data' => [
                'name' => 'Nuevo Nombre Bearer',
            ],
        ]);

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => 'Nuevo Nombre Bearer',
    ]);
});

test('actualizar el campo name falla con token invalido o faltante', function () {
    $responseNoToken = $this->putJson('/api/users/update-name', [
        'name' => 'Nombre Sin Token',
    ]);

    $responseNoToken->assertStatus(401)
        ->assertJson([
            'success' => false,
            'data' => null,
        ]);

    $responseInvalidToken = $this->putJson('/api/users/update-name', [
        'token' => 'token-inexistente',
        'name' => 'Nombre Invalido',
    ]);

    $responseInvalidToken->assertStatus(401)
        ->assertJson([
            'success' => false,
            'data' => null,
        ]);
});

test('actualizar el campo name falla con token expirado', function () {
    $user = User::factory()->create();

    Token::factory()->create([
        'user_id' => $user->id,
        'token' => 'token-expirado',
        'expires_at' => now()->subDay(),
    ]);

    $response = $this->putJson('/api/users/update-name', [
        'token' => 'token-expirado',
        'name' => 'Nombre Nuevo',
    ]);

    $response->assertStatus(401)
        ->assertJson([
            'success' => false,
            'message' => 'El token ha expirado. Por favor, inicie sesión nuevamente.',
        ]);
});

test('actualizar el campo name falla si falta el campo name', function () {
    $user = User::factory()->create();
    Token::factory()->create([
        'user_id' => $user->id,
        'token' => 'token-valido',
    ]);

    $response = $this->putJson('/api/users/update-name', [
        'token' => 'token-valido',
        'name' => '',
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'success' => false,
        ]);
});

test('actualizar username con credenciales devuelve respuesta unificada', function () {
    User::factory()->create([
        'email' => 'user_user@example.com',
        'password' => Hash::make('secretpass'),
    ]);

    $response = $this->putJson('/api/users/update_username', [
        'email' => 'user_user@example.com',
        'password' => 'secretpass',
        'username' => 'nuevo_usuario',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'data' => [
                'username' => 'nuevo_usuario',
            ],
        ]);
});

test('actualizar email con credenciales devuelve respuesta unificada', function () {
    User::factory()->create([
        'email' => 'email_antiguo@example.com',
        'password' => Hash::make('secretpass'),
    ]);

    $response = $this->putJson('/api/users/update_email', [
        'email' => 'email_antiguo@example.com',
        'password' => 'secretpass',
        'new_email' => 'email_nuevo@example.com',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'data' => [
                'email' => 'email_nuevo@example.com',
            ],
        ]);
});

test('actualizar password con credenciales devuelve respuesta unificada', function () {
    User::factory()->create([
        'email' => 'pass_user@example.com',
        'password' => Hash::make('pass_antigua'),
    ]);

    $response = $this->putJson('/api/users/update_password', [
        'email' => 'pass_user@example.com',
        'password' => 'pass_antigua',
        'new_password' => 'pass_nueva_123',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
        ]);
});

test('eliminar usuario con credenciales devuelve respuesta unificada', function () {
    User::factory()->create([
        'email' => 'del_user@example.com',
        'password' => Hash::make('secretpass'),
    ]);

    $response = $this->deleteJson('/api/users', [
        'email' => 'del_user@example.com',
        'password' => 'secretpass',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Usuario eliminado correctamente.',
        ]);

    $this->assertDatabaseMissing('users', [
        'email' => 'del_user@example.com',
    ]);
});

test('relacion User y Token funciona correctamente', function () {
    $user = User::factory()->create();
    $token = Token::factory()->create(['user_id' => $user->id]);

    expect($user->tokens)->toHaveCount(1)
        ->and($token->user->id)->toBe($user->id);
});

test('user seeder seeds at least two users', function () {
    $this->seed(UserSeeder::class);

    expect(User::count())->toBeGreaterThanOrEqual(2);
});

<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\Token;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class UserController extends Controller
{
    /**
     * Obtener una lista de los 10 primeros usuarios.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $users = User::query()->take(10)->get();

            return response()->json([
                'success' => true,
                'message' => 'Lista de los 10 primeros usuarios obtenida con éxito.',
                'data' => UserResource::collection($users),
            ], 200);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener la lista de usuarios: '.$e->getMessage(),
                'data' => null,
            ], 500);
        }
    }

    /**
     * Crear usuario hasheando la contraseña.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users,email',
                'password' => 'required|string|min:6',
                'username' => 'nullable|string|max:255',
            ]);

            $user = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'] ?? $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Usuario creado exitosamente con contraseña hasheada.',
                'data' => new UserResource($user),
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación al crear el usuario.',
                'data' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al crear el usuario: '.$e->getMessage(),
                'data' => null,
            ], 500);
        }
    }

    /**
     * Iniciar sesión generando y devolviendo un token de sesión.
     */
    public function login(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'email' => 'required|string|email',
                'password' => 'required|string',
            ]);

            $user = User::where('email', $validated['email'])->first();

            if (! $user || ! Hash::check($validated['password'], $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Credenciales incorrectas.',
                    'data' => null,
                ], 401);
            }

            $plainToken = Str::random(60);
            $token = Token::create([
                'user_id' => $user->id,
                'token' => $plainToken,
                'expires_at' => now()->addDays(30),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Inicio de sesión exitoso.',
                'data' => [
                    'token' => $token->token,
                    'user' => new UserResource($user),
                ],
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación al iniciar sesión.',
                'data' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error durante el inicio de sesión: '.$e->getMessage(),
                'data' => null,
            ], 500);
        }
    }

    /**
     * Actualizar el campo name pasándole el token y el nuevo name.
     */
    public function updateName(Request $request): JsonResponse
    {
        try {
            $tokenString = $request->bearerToken()
                ?? $request->input('token')
                ?? $request->header('X-Token');

            if (empty($tokenString)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token no proporcionado. Debe enviarlo en el campo token o cabecera Authorization Bearer.',
                    'data' => null,
                ], 401);
            }

            $validated = $request->validate([
                'name' => 'nullable|string|max:255',
                'new_name' => 'nullable|string|max:255',
            ]);

            $newName = $validated['name'] ?? $validated['new_name'] ?? $request->input('name') ?? $request->input('new_name');

            if (empty($newName)) {
                return response()->json([
                    'success' => false,
                    'message' => 'El campo name es obligatorio.',
                    'data' => [
                        'name' => ['El campo name es obligatorio.'],
                    ],
                ], 422);
            }

            $token = Token::where('token', $tokenString)->first();

            if (! $token) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token inválido o no encontrado.',
                    'data' => null,
                ], 401);
            }

            if ($token->isExpired()) {
                return response()->json([
                    'success' => false,
                    'message' => 'El token ha expirado. Por favor, inicie sesión nuevamente.',
                    'data' => null,
                ], 401);
            }

            $user = $token->user;

            if (! $user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario asociado al token no encontrado.',
                    'data' => null,
                ], 404);
            }

            $user->name = $newName;
            $user->save();

            return response()->json([
                'success' => true,
                'message' => 'Campo name actualizado exitosamente.',
                'data' => new UserResource($user),
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación al actualizar name.',
                'data' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar name: '.$e->getMessage(),
                'data' => null,
            ], 500);
        }
    }

    /**
     * Actualiza el username de un usuario pasándole el email y la contraseña.
     */
    public function updateUsername(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'email' => 'required|string|email',
                'password' => 'required|string',
                'username' => 'nullable|string|max:255',
                'new_username' => 'nullable|string|max:255',
                'name' => 'nullable|string|max:255',
            ]);

            $newUsername = $validated['username'] ?? $validated['new_username'] ?? $validated['name'] ?? null;

            if (empty($newUsername)) {
                return response()->json([
                    'success' => false,
                    'message' => 'El campo username o new_username es obligatorio.',
                    'data' => [
                        'username' => ['El campo username o new_username es obligatorio.'],
                    ],
                ], 422);
            }

            $user = User::where('email', $validated['email'])->first();

            if (! $user || ! Hash::check($validated['password'], $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Credenciales incorrectas.',
                    'data' => null,
                ], 401);
            }

            $user->username = $newUsername;
            $user->name = $newUsername;
            $user->save();

            return response()->json([
                'success' => true,
                'message' => 'Username actualizado correctamente.',
                'data' => new UserResource($user),
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación al actualizar username.',
                'data' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar username: '.$e->getMessage(),
                'data' => null,
            ], 500);
        }
    }

    /**
     * Actualiza el email de un usuario pasándole el email y la contraseña.
     */
    public function updateEmail(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'password' => 'required|string',
                'email' => 'nullable|string|email',
                'current_email' => 'nullable|string|email',
                'new_email' => 'nullable|string|email',
            ]);

            $currentEmail = $request->input('current_email')
                ?? ($request->filled('new_email') ? $request->input('email') : null);

            $newEmail = $request->input('new_email')
                ?? ($request->filled('current_email') ? $request->input('email') : null);

            if (empty($currentEmail) || empty($newEmail)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Debe proporcionar el email actual y el nuevo email (new_email).',
                    'data' => [
                        'new_email' => ['Debe proporcionar el email actual y el nuevo email.'],
                    ],
                ], 422);
            }

            if ($currentEmail === $newEmail) {
                return response()->json([
                    'success' => false,
                    'message' => 'El nuevo email debe ser diferente del actual.',
                    'data' => [
                        'new_email' => ['El nuevo email debe ser diferente del actual.'],
                    ],
                ], 422);
            }

            $user = User::where('email', $currentEmail)->first();

            if (! $user || ! Hash::check($request->input('password'), $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Credenciales incorrectas.',
                    'data' => null,
                ], 401);
            }

            if (User::where('email', $newEmail)->where('id', '!=', $user->id)->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'El nuevo email ya está en uso.',
                    'data' => [
                        'new_email' => ['El nuevo email ya está en uso.'],
                    ],
                ], 422);
            }

            $user->email = $newEmail;
            $user->save();

            return response()->json([
                'success' => true,
                'message' => 'Email actualizado correctamente.',
                'data' => new UserResource($user),
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación al actualizar email.',
                'data' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar email: '.$e->getMessage(),
                'data' => null,
            ], 500);
        }
    }

    /**
     * Actualiza la contraseña de un usuario pasándole el email y la contraseña.
     */
    public function updatePassword(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'email' => 'required|string|email',
                'password' => 'required|string',
                'new_password' => 'required|string|min:6',
            ]);

            $user = User::where('email', $validated['email'])->first();

            if (! $user || ! Hash::check($validated['password'], $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Credenciales incorrectas.',
                    'data' => null,
                ], 401);
            }

            $user->password = Hash::make($validated['new_password']);
            $user->save();

            return response()->json([
                'success' => true,
                'message' => 'Contraseña actualizada correctamente.',
                'data' => new UserResource($user),
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación al actualizar contraseña.',
                'data' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar la contraseña: '.$e->getMessage(),
                'data' => null,
            ], 500);
        }
    }

    /**
     * Elimina el usuario pasándole email y contraseña.
     */
    public function destroy(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'email' => 'required|string|email',
                'password' => 'required|string',
            ]);

            $user = User::where('email', $validated['email'])->first();

            if (! $user || ! Hash::check($validated['password'], $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Credenciales incorrectas.',
                    'data' => null,
                ], 401);
            }

            $user->delete();

            return response()->json([
                'success' => true,
                'message' => 'Usuario eliminado correctamente.',
                'data' => null,
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación al eliminar usuario.',
                'data' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar el usuario: '.$e->getMessage(),
                'data' => null,
            ], 500);
        }
    }
}

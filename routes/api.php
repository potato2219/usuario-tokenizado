<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| User API Routes
|--------------------------------------------------------------------------
|
| Rutas y funcionalidades para el modelo User según las especificaciones:
| - get: Devuelve la paginación de los diez primeros usuarios.
| - create: Crea un usuario en la base de datos.
| - login: Devuelve los datos de un usuario introduciendo solo el email y la contraseña.
| - update_username: Actualiza el username pasándole email y contraseña.
| - update_email: Actualiza el email pasándole email y contraseña.
| - update_password: Actualiza la contraseña pasándole email y contraseña.
| - delete: Elimina el usuario pasándole email y contraseña.
|
*/

// get: Devuelve la paginación de los diez primeros usuarios.
Route::get('/users', [UserController::class, 'index'])->name('users.index');
Route::get('/user', [UserController::class, 'index']);
Route::get('/users/get', [UserController::class, 'index']);

// create: Crea un usuario en la base de datos.
Route::post('/users', [UserController::class, 'store'])->name('users.store');
Route::post('/user', [UserController::class, 'store']);
Route::post('/users/create', [UserController::class, 'store']);
Route::post('/create', [UserController::class, 'store']);

// login: Devuelve los datos de un usuario introduciendo solo el email y la contraseña.
Route::post('/login', [UserController::class, 'login'])->name('users.login');
Route::post('/users/login', [UserController::class, 'login']);

// Actualizar el campo name pasándole el token y el nuevo name.
Route::match(['put', 'patch', 'post'], '/users/update-name', [UserController::class, 'updateName'])->name('users.update_name');
Route::match(['put', 'patch', 'post'], '/users/update_name', [UserController::class, 'updateName']);
Route::match(['put', 'patch', 'post'], '/users/name', [UserController::class, 'updateName']);
Route::match(['put', 'patch', 'post'], '/update-name', [UserController::class, 'updateName']);
Route::match(['put', 'patch', 'post'], '/update_name', [UserController::class, 'updateName']);

// update_username: Actualiza el username de un usuario pasándole el email y la contraseña.
Route::match(['put', 'patch', 'post'], '/users/update-username', [UserController::class, 'updateUsername'])->name('users.update_username');
Route::match(['put', 'patch', 'post'], '/users/update_username', [UserController::class, 'updateUsername']);
Route::match(['put', 'patch', 'post'], '/update_username', [UserController::class, 'updateUsername']);

// update_email: Actualiza el email de un usuario pasándole el email y la contraseña.
Route::match(['put', 'patch', 'post'], '/users/update-email', [UserController::class, 'updateEmail'])->name('users.update_email');
Route::match(['put', 'patch', 'post'], '/users/update_email', [UserController::class, 'updateEmail']);
Route::match(['put', 'patch', 'post'], '/update_email', [UserController::class, 'updateEmail']);

// update_password: Actualiza la contraseña de un usuario pasándole el email y la contraseña.
Route::match(['put', 'patch', 'post'], '/users/update-password', [UserController::class, 'updatePassword'])->name('users.update_password');
Route::match(['put', 'patch', 'post'], '/users/update_password', [UserController::class, 'updatePassword']);
Route::match(['put', 'patch', 'post'], '/update_password', [UserController::class, 'updatePassword']);

// delete: Elimina el usuario pasándole email y contraseña.
Route::delete('/users', [UserController::class, 'destroy'])->name('users.delete');
Route::delete('/user', [UserController::class, 'destroy']);
Route::match(['delete', 'post'], '/users/delete', [UserController::class, 'destroy']);
Route::match(['delete', 'post'], '/delete', [UserController::class, 'destroy']);

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthApiController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:25', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:6'],
            'pin' => ['nullable', 'string', 'min:5', 'max:10'],
            'accountNumber' => ['nullable', 'string', 'max:30'],
            'firebaseUid' => ['nullable', 'string', 'max:128'],
            'fcmToken' => ['nullable', 'string', 'max:1000'],
        ]);

        $accountNumber = $validated['accountNumber'] ?? User::deriveAccountNumber(
            $validated['name'],
            $validated['phone']
        );

        while (User::where('account_number', $accountNumber)->exists()) {
            $accountNumber = (string) random_int(1000000000, 9999999999);
        }

        $user = User::create([
            'name' => trim($validated['name']),
            'nik' => trim((string) ($validated['nik'] ?? '')),
            'email' => strtolower(trim($validated['email'])),
            'phone' => trim($validated['phone']),
            'password' => Hash::make($validated['password']),
            'pin' => $validated['pin'] ?? '12345',
            'account_number' => $accountNumber,
            'balance' => 12500000.00,
            'role' => 'user',
            'is_active' => true,
            'firebase_uid' => $validated['firebaseUid'] ?? null,
            'fcm_token' => $validated['fcmToken'] ?? null,
        ]);

        $token = $user->createToken('flutter-app')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Pendaftaran akun berhasil',
            'token' => $token,
            'user' => $user->toFlutterArray(),
        ], 201);
    }

    public function login(Request $request)
    {
        // Mendukung field 'identifier' (Email / No HP / Nama) atau alias 'email'
        if (!$request->filled('identifier') && $request->filled('email')) {
            $request->merge(['identifier' => $request->input('email')]);
        }

        $validated = $request->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $identifier = trim($validated['identifier']);
        $lowerIdentifier = strtolower($identifier);

        $user = User::whereRaw('LOWER(email) = ?', [$lowerIdentifier])
            ->orWhere('phone', $identifier)
            ->orWhereRaw('LOWER(name) = ?', [$lowerIdentifier])
            ->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Akun tidak ditemukan.',
            ], 401);
        }

        if (!$user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda sedang dinonaktifkan oleh admin.',
            ], 403);
        }

        $passwordValid = Hash::check($validated['password'], $user->password);
        if (!$passwordValid) {
            return response()->json([
                'success' => false,
                'message' => 'Email/No HP atau kata sandi salah.',
            ], 401);
        }

        $token = $user->createToken('flutter-app')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'token' => $token,
            'user' => $user->toFlutterArray(),
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user()->fresh();

        return response()->json([
            'success' => true,
            'user' => $user->toFlutterArray(),
        ]);
    }

    public function balance(Request $request)
    {
        $user = $request->user()->fresh();

        return response()->json([
            'success' => true,
            'data' => [
                'userId' => $user->id,
                'name' => $user->name,
                'accountNumber' => $user->account_number,
                'balance' => (float) $user->balance,
                'updatedAt' => optional($user->updated_at)->toIso8601String(),
            ],
            'balance' => (float) $user->balance,
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'nik' => ['sometimes', 'nullable', 'string', 'max:20'],
            'email' => ['sometimes', 'required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone' => ['sometimes', 'required', 'string', 'max:25', 'unique:users,phone,' . $user->id],
        ]);

        $updates = [];
        if (array_key_exists('name', $validated)) {
            $updates['name'] = trim($validated['name']);
        }
        if (array_key_exists('nik', $validated)) {
            $updates['nik'] = trim((string) ($validated['nik'] ?? ''));
        }
        if (array_key_exists('email', $validated)) {
            $updates['email'] = strtolower(trim($validated['email']));
        }
        if (array_key_exists('phone', $validated)) {
            $updates['phone'] = trim($validated['phone']);
        }

        if (!empty($updates)) {
            $user->update($updates);
        }

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui',
            'user' => $user->fresh()->toFlutterArray(),
        ]);
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['nullable', 'string'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = $request->user();

        if (!empty($validated['current_password']) && !Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kata sandi lama tidak sesuai.',
            ], 422);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diperbarui',
        ]);
    }

    public function lookupAccount(Request $request)
    {
        $validated = $request->validate([
            'accountNumber' => ['required', 'string', 'max:50'],
        ]);

        $accountNumber = trim($validated['accountNumber']);
        $recipient = User::where('account_number', $accountNumber)
            ->orWhere('phone', $accountNumber)
            ->first();

        if (!$recipient) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor rekening tidak ditemukan di LET\'S PAY.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'name' => $recipient->name,
                'accountNumber' => $recipient->account_number,
                'phone' => $recipient->phone,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil',
        ]);
    }

    public function verifyPin(Request $request)
    {
        $validated = $request->validate([
            'pin' => ['required', 'string'],
        ]);

        $user = $request->user();
        $valid = $user->checkPin($validated['pin']);

        return response()->json([
            'success' => $valid,
            'valid' => $valid,
            'message' => $valid ? 'PIN valid' : 'PIN salah',
        ], $valid ? 200 : 422);
    }

    public function updatePin(Request $request)
    {
        $validated = $request->validate([
            'pin' => ['required', 'string', 'min:5', 'max:10'],
        ]);

        $user = $request->user();
        $user->update(['pin' => $validated['pin']]);

        return response()->json([
            'success' => true,
            'message' => 'PIN berhasil diperbarui',
            'user' => $user->fresh()->toFlutterArray(),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'isPinEnabled' => ['sometimes', 'boolean'],
            'isPasswordEnabled' => ['sometimes', 'boolean'],
            'isNotificationsEnabled' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();
        $updates = [];

        if (array_key_exists('isPinEnabled', $validated)) {
            $updates['is_pin_enabled'] = $validated['isPinEnabled'];
        }
        if (array_key_exists('isPasswordEnabled', $validated)) {
            $updates['is_password_enabled'] = $validated['isPasswordEnabled'];
        }
        if (array_key_exists('isNotificationsEnabled', $validated)) {
            $updates['is_notifications_enabled'] = $validated['isNotificationsEnabled'];
        }

        if (!empty($updates)) {
            $user->update($updates);
        }

        return response()->json([
            'success' => true,
            'user' => $user->fresh()->toFlutterArray(),
        ]);
    }

    /**
     * Login / Registrasi otomatis via Firebase Google Sign-In.
     */
    public function googleLogin(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'firebaseUid' => ['required', 'string', 'max:128'],
            'fcmToken' => ['nullable', 'string', 'max:1000'],
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::whereRaw('LOWER(email) = ?', [$email])
            ->orWhere('firebase_uid', $validated['firebaseUid'])
            ->first();

        if ($user) {
            if (!$user->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Anda sedang dinonaktifkan oleh admin.',
                ], 403);
            }

            $updates = ['firebase_uid' => $validated['firebaseUid']];
            if (!empty($validated['fcmToken'])) {
                $updates['fcm_token'] = $validated['fcmToken'];
            }
            $user->update($updates);
        } else {
            $accountNumber = (string) random_int(1000000000, 9999999999);
            while (User::where('account_number', $accountNumber)->exists()) {
                $accountNumber = (string) random_int(1000000000, 9999999999);
            }

            $user = User::create([
                'name' => trim($validated['name']),
                'nik' => '',
                'email' => $email,
                'phone' => null,
                'password' => Hash::make(Str::random(24)),
                'pin' => '12345',
                'account_number' => $accountNumber,
                'balance' => 12500000.00,
                'role' => 'user',
                'is_active' => true,
                'firebase_uid' => $validated['firebaseUid'],
                'fcm_token' => $validated['fcmToken'] ?? null,
            ]);
        }

        $token = $user->createToken('flutter-google')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login Google berhasil',
            'token' => $token,
            'user' => $user->fresh()->toFlutterArray(),
        ]);
    }

    /**
     * Simpan / perbarui FCM Token perangkat user untuk push notification.
     */
    public function updateFcmToken(Request $request)
    {
        $validated = $request->validate([
            'fcmToken' => ['required', 'string', 'max:1000'],
            'firebaseUid' => ['nullable', 'string', 'max:128'],
        ]);

        $user = $request->user();
        $updates = ['fcm_token' => $validated['fcmToken']];
        if (!empty($validated['firebaseUid'])) {
            $updates['firebase_uid'] = $validated['firebaseUid'];
        }
        $user->update($updates);

        return response()->json([
            'success' => true,
            'message' => 'FCM token berhasil disinkronkan',
        ]);
    }
}

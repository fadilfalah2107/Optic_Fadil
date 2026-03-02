<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'employee_number' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('employee_number', $request->employee_number)->first();

        if (!$user) {
            return response()->json(['message' => 'Nomor karyawan atau password salah.'], 401);
        }

        if (!$user->is_active) {
            return response()->json(['message' => 'Akun Anda tidak aktif. Hubungi admin.'], 403);
        }

        if ($user->isLocked()) {
            $minutesLeft = (int) now()->diffInMinutes($user->locked_until, false) * -1;
            return response()->json([
                'message' => "Akun terkunci karena terlalu banyak percobaan login. Coba lagi dalam {$minutesLeft} menit.",
            ], 423);
        }

        if (!Hash::check($request->password, $user->password)) {
            $user->increment('failed_login_count');

            if ($user->failed_login_count >= 5) {
                $user->update(['locked_until' => Carbon::now()->addMinutes(15)]);
                return response()->json([
                    'message' => 'Akun dikunci selama 15 menit karena terlalu banyak percobaan login.',
                ], 423);
            }

            $remaining = 5 - $user->failed_login_count;
            return response()->json([
                'message' => "Password salah. Sisa percobaan: {$remaining}.",
            ], 401);
        }

        // Reset failed login count on success
        $user->update(['failed_login_count' => 0, 'locked_until' => null]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'employee_number' => $user->employee_number,
                'role' => $user->role,
                'must_change_password' => $user->must_change_password,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logout berhasil.']);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'employee_number' => $user->employee_number,
            'role' => $user->role,
            'phone' => $user->phone,
            'is_active' => $user->is_active,
            'must_change_password' => $user->must_change_password,
        ]);
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $request->user()->update([
            'password' => Hash::make($request->password),
            'must_change_password' => false,
        ]);

        return response()->json(['message' => 'Password berhasil diubah.']);
    }
}

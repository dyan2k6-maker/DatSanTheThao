<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\PasswordResetOtp;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    /**
     * Đăng ký tài khoản mới (user hoặc owner).
     * Owner mặc định có status = 'pending' chờ admin duyệt.
     */
    public function register(Request $request): JsonResponse
    {
        $role = $request->input('role', 'user');

        $validated = $request->validate([
            'role' => ['sometimes', 'in:user,owner'],
            'fullName' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'courtClusterName' => [Rule::requiredIf($role === 'owner'), 'nullable', 'string', 'max:255'],
            'courtClusterAddress' => [Rule::requiredIf($role === 'owner'), 'nullable', 'string', 'max:500'],
            'businessLicense' => ['nullable', 'string', 'max:255'],
            'idCard' => ['nullable', 'string', 'max:50'],
            'bankName' => ['nullable', 'string', 'max:100'],
            'bankAccountNumber' => ['nullable', 'string', 'max:50'],
            'bankAccountName' => ['nullable', 'string', 'max:255'],
        ]);

        $isOwner = ($validated['role'] ?? 'user') === 'owner';

        $user = User::create([
            'role' => $isOwner ? 'owner' : 'user',
            'full_name' => $validated['fullName'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'status' => $isOwner ? 'pending' : 'active',
            'points' => 0,
            'court_cluster_name' => $validated['courtClusterName'] ?? null,
            'court_cluster_address' => $validated['courtClusterAddress'] ?? null,
            'business_license' => $validated['businessLicense'] ?? null,
            'id_card' => $validated['idCard'] ?? null,
            'bank_name' => $validated['bankName'] ?? null,
            'bank_account_number' => $validated['bankAccountNumber'] ?? null,
            'bank_account_name' => $validated['bankAccountName'] ?? null,
        ]);

        if ($isOwner) {
            return response()->json([
                'message' => 'Đăng ký chủ sân thành công. Tài khoản đang chờ quản trị viên duyệt.',
                'user' => new UserResource($user),
            ], 201);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'message' => 'Đăng ký thành công.',
            'token' => $token,
            'user' => new UserResource($user),
        ], 201);
    }

    /**
     * Đăng nhập bằng email hoặc số điện thoại + mật khẩu.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'login' => ['required_without:email', 'nullable', 'string'],
            'email' => ['required_without:login', 'nullable', 'string'],
            'password' => ['required', 'string'],
        ]);

        $identifier = $validated['login'] ?? $validated['email'];

        $user = User::where('email', $identifier)
            ->orWhere('phone', $identifier)
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Email/số điện thoại hoặc mật khẩu không chính xác.',
            ], 401);
        }

        if ($user->status === 'locked') {
            return response()->json([
                'message' => 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.',
            ], 403);
        }

        if ($user->status === 'pending') {
            return response()->json([
                'message' => 'Tài khoản chủ sân đang chờ quản trị viên xét duyệt.',
            ], 403);
        }

        if ($user->status === 'rejected') {
            return response()->json([
                'message' => 'Tài khoản chủ sân đã bị từ chối.',
            ], 403);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'message' => 'Đăng nhập thành công.',
            'token' => $token,
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Đăng xuất (thu hồi token hiện tại).
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Đăng xuất thành công.',
        ]);
    }

    /**
     * Lấy thông tin tài khoản hiện tại.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => new UserResource($request->user()),
        ]);
    }

    /**
     * Cập nhật hồ sơ cá nhân.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'fullName' => ['sometimes', 'string', 'max:255'],
            'phone' => ['sometimes', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user->id)],
            'avatar' => ['sometimes', 'nullable', 'string', 'max:500'],
            'bankName' => ['sometimes', 'nullable', 'string', 'max:100'],
            'bankAccountNumber' => ['sometimes', 'nullable', 'string', 'max:50'],
            'bankAccountName' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $user->fill([
            'full_name' => $validated['fullName'] ?? $user->full_name,
            'phone' => $validated['phone'] ?? $user->phone,
            'avatar' => array_key_exists('avatar', $validated) ? $validated['avatar'] : $user->avatar,
            'bank_name' => array_key_exists('bankName', $validated) ? $validated['bankName'] : $user->bank_name,
            'bank_account_number' => array_key_exists('bankAccountNumber', $validated) ? $validated['bankAccountNumber'] : $user->bank_account_number,
            'bank_account_name' => array_key_exists('bankAccountName', $validated) ? $validated['bankAccountName'] : $user->bank_account_name,
        ])->save();

        return response()->json([
            'message' => 'Cập nhật hồ sơ thành công.',
            'user' => new UserResource($user->fresh()),
        ]);
    }

    /**
     * Đổi mật khẩu.
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = $request->user();

        if (! Hash::check($validated['currentPassword'], $user->password)) {
            return response()->json([
                'message' => 'Mật khẩu hiện tại không chính xác.',
                'errors' => ['currentPassword' => ['Mật khẩu hiện tại không chính xác.']],
            ], 422);
        }

        $user->update([
            'password' => Hash::make($validated['newPassword']),
        ]);

        return response()->json([
            'message' => 'Đổi mật khẩu thành công.',
        ]);
    }

    /**
     * Gửi mã OTP 6 số đặt lại mật khẩu (hết hạn sau 10 phút).
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ]);

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Vô hiệu hóa các OTP cũ chưa dùng của email này
        PasswordResetOtp::where('email', $validated['email'])
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        PasswordResetOtp::create([
            'email' => $validated['email'],
            'otp_hash' => Hash::make($otp),
            'expires_at' => now()->addMinutes(10),
            'attempts' => 0,
        ]);

        Log::info("OTP đặt lại mật khẩu cho {$validated['email']}: {$otp}");

        $response = [
            'message' => 'Mã OTP đã được tạo và có hiệu lực trong 10 phút.',
        ];

        if (config('app.env') === 'local' && filter_var(env('OTP_DEBUG_RETURN', false), FILTER_VALIDATE_BOOLEAN)) {
            $response['debugOtp'] = $otp;
        }

        return response()->json($response);
    }

    /**
     * Kiểm tra mã OTP 6 số (tối đa 5 lần thử).
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $record = PasswordResetOtp::where('email', $validated['email'])
            ->whereNull('used_at')
            ->latest('id')
            ->first();

        if (! $record || $record->expires_at->isPast()) {
            return response()->json([
                'message' => 'Mã OTP không tồn tại hoặc đã hết hạn.',
            ], 422);
        }

        if ($record->attempts >= 5) {
            return response()->json([
                'message' => 'Bạn đã nhập sai OTP quá 5 lần. Vui lòng yêu cầu mã mới.',
            ], 429);
        }

        if (! Hash::check($validated['otp'], $record->otp_hash)) {
            $record->increment('attempts');

            return response()->json([
                'message' => 'Mã OTP không chính xác.',
            ], 422);
        }

        return response()->json([
            'message' => 'Mã OTP hợp lệ.',
            'valid' => true,
        ]);
    }

    /**
     * Đặt lại mật khẩu bằng OTP hợp lệ (dùng 1 lần).
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'otp' => ['required', 'string', 'size:6'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $record = PasswordResetOtp::where('email', $validated['email'])
            ->whereNull('used_at')
            ->latest('id')
            ->first();

        if (! $record || $record->expires_at->isPast()) {
            return response()->json([
                'message' => 'Mã OTP không tồn tại hoặc đã hết hạn.',
            ], 422);
        }

        if ($record->attempts >= 5) {
            return response()->json([
                'message' => 'Bạn đã nhập sai OTP quá 5 lần. Vui lòng yêu cầu mã mới.',
            ], 429);
        }

        if (! Hash::check($validated['otp'], $record->otp_hash)) {
            $record->increment('attempts');

            return response()->json([
                'message' => 'Mã OTP không chính xác.',
            ], 422);
        }

        $user = User::where('email', $validated['email'])->firstOrFail();
        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        $record->update(['used_at' => now()]);

        return response()->json([
            'message' => 'Đặt lại mật khẩu thành công.',
        ]);
    }
}


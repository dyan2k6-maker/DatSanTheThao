<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminPanelAuth
{
    /**
     * Chỉ cho phép tài khoản role = 'admin' và status = 'active' truy cập Admin Panel.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->route('admin.login')
                ->with('error', 'Vui lòng đăng nhập để truy cập trang quản trị.');
        }

        $user = Auth::user();

        if ($user->role !== 'admin' || $user->status !== 'active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')
                ->with('error', 'Tài khoản không có quyền quản trị hoặc đã bị khóa.');
        }

        return $next($request);
    }
}


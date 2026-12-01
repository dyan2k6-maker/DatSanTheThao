<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\VoucherResource;
use App\Models\Voucher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    /**
     * Danh sách voucher đang hoạt động và còn hạn.
     */
    public function index(): JsonResponse
    {
        $vouchers = Voucher::where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhereDate('expires_at', '>=', today());
            })
            ->latest('id')
            ->get();

        return response()->json([
            'data' => VoucherResource::collection($vouchers),
        ]);
    }

    /**
     * Kiểm tra tính hợp lệ của mã voucher và tính số tiền được giảm.
     */
    public function validateCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string'],
            'totalAmount' => ['required', 'integer', 'min:0'],
        ]);

        $voucher = Voucher::where('code', strtoupper(trim($validated['code'])))->first();

        if (! $voucher || ! $voucher->is_active) {
            return response()->json([
                'valid' => false,
                'discountAmount' => 0,
                'reason' => 'Mã giảm giá không tồn tại hoặc đã ngừng áp dụng.',
            ]);
        }

        if ($voucher->expires_at && $voucher->expires_at->isBefore(today())) {
            return response()->json([
                'valid' => false,
                'discountAmount' => 0,
                'reason' => 'Mã giảm giá đã hết hạn.',
            ]);
        }

        $total = (int) $validated['totalAmount'];
        if ($voucher->min_order && $total < (int) $voucher->min_order) {
            return response()->json([
                'valid' => false,
                'discountAmount' => 0,
                'reason' => 'Đơn hàng chưa đạt giá trị tối thiểu '.number_format((int) $voucher->min_order).'đ.',
            ]);
        }

        $discount = 0;
        if ($voucher->discount_percent) {
            $discount = (int) floor($total * ((int) $voucher->discount_percent) / 100);
            if ($voucher->max_discount) {
                $discount = min($discount, (int) $voucher->max_discount);
            }
        } elseif ($voucher->discount_amount) {
            $discount = min((int) $voucher->discount_amount, $total);
        }

        return response()->json([
            'valid' => true,
            'discountAmount' => $discount,
            'voucher' => new VoucherResource($voucher),
        ]);
    }
}


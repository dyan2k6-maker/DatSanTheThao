<?php

namespace Tests\Feature;

use App\Models\BlockedSlot;
use App\Models\Booking;
use App\Models\Court;
use App\Models\CourtPriceRule;
use App\Models\SubCourt;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiBookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $owner1;

    private User $owner2;

    private User $player;

    private Court $court;

    private SubCourt $subCourt;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'role' => 'admin',
            'full_name' => 'Admin Test',
            'email' => 'admin@test.local',
            'phone' => '0900000001',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->owner1 = User::create([
            'role' => 'owner',
            'full_name' => 'Owner 1',
            'email' => 'owner1@test.local',
            'phone' => '0900000002',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->owner2 = User::create([
            'role' => 'owner',
            'full_name' => 'Owner 2',
            'email' => 'owner2@test.local',
            'phone' => '0900000003',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->player = User::create([
            'role' => 'user',
            'full_name' => 'Player Test',
            'email' => 'player@test.local',
            'phone' => '0900000004',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->court = Court::create([
            'owner_id' => $this->owner1->id,
            'name' => 'Sân Test',
            'sport' => 'badminton',
            'type' => 'indoor',
            'surface' => 'Thảm PVC',
            'address' => 'TP.HCM',
            'open_time' => '06:00',
            'close_time' => '22:00',
            'slot_duration_minutes' => 60,
            'deposit_percent' => 30,
            'free_cancellation_hours' => 24,
            'status' => 'approved',
            'is_active' => true,
        ]);

        $this->subCourt = SubCourt::create([
            'court_id' => $this->court->id,
            'name' => 'Sân 1',
            'is_active' => true,
        ]);

        CourtPriceRule::create([
            'court_id' => $this->court->id,
            'day_type' => 'weekday',
            'from_time' => '06:00',
            'to_time' => '22:00',
            'price' => 100000,
        ]);

        Voucher::create([
            'code' => 'GIAM20K',
            'title' => 'Giảm 20k',
            'discount_amount' => 20000,
            'min_order' => 50000,
            'expires_at' => now()->addMonth()->format('Y-m-d'),
            'is_active' => true,
        ]);
    }

    public function test_prevent_duplicate_booking_and_blocked_slot(): void
    {
        $date = '2026-12-09'; // Thứ 4 (weekday)

        // Đặt đơn đầu tiên thành công
        $res1 = $this->actingAs($this->player)->postJson('/api/v1/bookings', [
            'courtId' => $this->court->id,
            'subCourtId' => $this->subCourt->id,
            'date' => $date,
            'selectedSlots' => ['18:00'],
            'paymentMethod' => 'cash',
            'voucherCode' => 'GIAM20K',
        ]);
        if ($res1->status() !== 201) {
            $this->fail('Booking 1 failed: '.json_encode($res1->json(), JSON_UNESCAPED_UNICODE));
        }
        $res1->assertStatus(201)
            ->assertJsonPath('data.totalPrice', 100000)
            ->assertJsonPath('data.discountAmount', 20000)
            ->assertJsonPath('data.finalAmount', 80000);

        // Đặt trùng giờ bị chặn 409
        $resDup = $this->actingAs($this->player)->postJson('/api/v1/bookings', [
            'courtId' => $this->court->id,
            'subCourtId' => $this->subCourt->id,
            'date' => $date,
            'selectedSlots' => ['18:00'],
            'paymentMethod' => 'cash',
        ]);
        $resDup->assertStatus(409);

        // Khung giờ bị khóa không đặt được (409)
        BlockedSlot::create([
            'court_id' => $this->court->id,
            'sub_court_id' => $this->subCourt->id,
            'owner_id' => $this->owner1->id,
            'block_date' => $date,
            'from_time' => '19:00',
            'to_time' => '20:00',
            'reason' => 'Bảo trì',
            'type' => 'maintenance',
        ]);

        $resBlocked = $this->actingAs($this->player)->postJson('/api/v1/bookings', [
            'courtId' => $this->court->id,
            'subCourtId' => $this->subCourt->id,
            'date' => $date,
            'selectedSlots' => ['19:00'],
            'paymentMethod' => 'cash',
        ]);
        $resBlocked->assertStatus(409);
    }

    public function test_booking_state_machine_and_payment_recalculation(): void
    {
        $date = now()->addDays(2)->format('Y-m-d');

        $create = $this->actingAs($this->player)->postJson('/api/v1/bookings', [
            'courtId' => $this->court->id,
            'subCourtId' => $this->subCourt->id,
            'date' => $date,
            'selectedSlots' => ['10:00'],
            'paymentMethod' => 'cash',
        ]);
        $bookingId = $create->json('data.id');

        // Duyệt đơn: pending -> confirmed
        $this->actingAs($this->owner1)->postJson("/api/v1/owner/bookings/{$bookingId}/approve")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'confirmed');

        // Không cho confirmed nhảy thẳng sang completed (409)
        $this->actingAs($this->owner1)->postJson("/api/v1/owner/bookings/{$bookingId}/check-out", [
            'markDebt' => true,
        ])->assertStatus(409);

        // Check-in: confirmed -> checked_in
        $this->actingAs($this->owner1)->postJson("/api/v1/owner/bookings/{$bookingId}/check-in")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'checked_in');

        // Ghi nhận thanh toán đủ 100k
        $this->actingAs($this->owner1)->postJson("/api/v1/owner/bookings/{$bookingId}/payments", [
            'type' => 'full',
            'method' => 'cash',
            'amount' => 100000,
        ])->assertStatus(200)
            ->assertJsonPath('data.remaining', 0)
            ->assertJsonPath('data.paymentStatus', 'paid');

        // Check-out: checked_in -> completed
        $this->actingAs($this->owner1)->postJson("/api/v1/owner/bookings/{$bookingId}/check-out")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'completed');

        // Đánh giá đơn hoàn thành (1 đơn 1 đánh giá, cập nhật rating sân)
        $this->actingAs($this->player)->postJson('/api/v1/reviews', [
            'bookingId' => $bookingId,
            'rating' => 5,
            'comment' => 'Sân đẹp',
        ])->assertStatus(201);

        $this->actingAs($this->player)->postJson('/api/v1/reviews', [
            'bookingId' => $bookingId,
            'rating' => 4,
        ])->assertStatus(409);

        $this->assertEquals(5.0, (float) $this->court->fresh()->rating);
        $this->assertEquals(1, (int) $this->court->fresh()->review_count);
    }

    public function test_role_isolation_and_owner_revenue(): void
    {
        // User không vào được owner/admin
        $this->actingAs($this->player)->getJson('/api/v1/owner/dashboard')->assertStatus(403);
        $this->actingAs($this->player)->getJson('/api/v1/admin/stats')->assertStatus(403);

        // Owner2 không xem được sân của Owner1
        $this->actingAs($this->owner2)->getJson("/api/v1/owner/courts/{$this->court->id}")->assertStatus(404);

        // Admin xem được stats
        $this->actingAs($this->admin)->getJson('/api/v1/admin/stats')->assertStatus(200);

        // Owner1 xem doanh thu
        $this->actingAs($this->owner1)->getJson('/api/v1/owner/revenue?period=month')
            ->assertStatus(200)
            ->assertJsonStructure(['actualRevenue', 'previousRevenue', 'methodBreakdown', 'byCourt']);
    }
}

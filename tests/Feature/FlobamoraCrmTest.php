<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Complaint;
use App\Models\LoyaltyVoucher;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FlobamoraCrmTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_pages_render_successfully(): void
    {
        $this->get('/')->assertOk()->assertSee('Sewa Mobil &amp; Tour Jogja', false);
        $this->get('/produk')->assertOk()->assertSee('Honda Brio Satya');
        $this->get('/produk?segmen=wisatawan&layanan=tour')->assertOk();
        $this->get('/booking')->assertOk()->assertSee('Rekomendasi Tambahan');
        $this->get('/testimoni')->assertOk()->assertSee('Ulasan Pelanggan Terbaru');
        $this->get('/pengaduan')->assertOk()->assertSee('Target Respons');
        $this->get('/masuk')->assertOk()->assertSee('Rustam')->assertSee('Markus Yoseph');
        $this->assertEquals('Asia/Jakarta', config('app.timezone'));
    }

    public function test_customer_registration_referral_and_birthday_reward(): void
    {
        $response = $this->post('/daftar', [
            'name' => 'Rina Kusuma',
            'phone' => '081234567890',
            'email' => 'rina.kusuma@email.com',
            'segment' => 'wisatawan',
            'birth_date' => now()->subYears(25)->toDateString(),
            'referral_code' => 'FLB-YOHANES',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertRedirect(route('account.index'));

        $user = User::where('email', 'rina.kusuma@email.com')->firstOrFail();
        $this->assertEquals('bronze', $user->member_level);
        $this->assertNotNull($user->referred_by_user_id);

        $this->assertDatabaseHas('loyalty_vouchers', [
            'user_id' => $user->id,
            'type' => 'birthday_75k',
            'discount_amount' => 75000,
            'status' => 'active',
        ]);
    }

    public function test_booking_cross_selling_encrypted_ktp_and_completion_rewards(): void
    {
        Storage::fake('local');

        $customer = User::where('email', 'budi.santoso@email.com')->firstOrFail();
        $referrer = User::where('email', 'yohanes.ratu@email.com')->firstOrFail();
        $customer->update(['referred_by_user_id' => $referrer->id, 'referral_rewarded' => false]);

        $vehicle = Vehicle::where('slug', 'toyota-avanza-15-g')->firstOrFail();
        $initialUnits = $vehicle->available_units;
        $initialReferrerPoints = $referrer->loyalty_points;

        $calcResp = $this->actingAs($customer)->postJson('/booking/calculate', [
            'vehicle_id' => $vehicle->id,
            'service_type' => 'harian',
            'duration_days' => 3,
            'with_driver' => true,
            'with_tour_package' => true,
            'pickup_location' => 'Garasi Wedomartani, Ngemplak, Sleman',
        ]);
        $calcResp->assertOk()->assertJsonPath('driver_fee', 450000);

        $fakeKtp = UploadedFile::fake()->create('ktp_budi.jpg', 120, 'image/jpeg');
        $storeResp = $this->actingAs($customer)->post('/booking', [
            'vehicle_id' => $vehicle->id,
            'service_type' => 'harian',
            'pickup_location' => 'Garasi Wedomartani, Ngemplak, Sleman',
            'start_date' => now()->addDays(2)->format('Y-m-d'),
            'duration_days' => 3,
            'with_driver' => 1,
            'with_tour_package' => 1,
            'payment_method' => 'qris',
            'ktp_file' => $fakeKtp,
        ]);

        $booking = Booking::latest('id')->firstOrFail();
        $storeResp->assertRedirect(route('booking.show', $booking));
        $this->assertEquals($initialUnits - 1, $vehicle->fresh()->available_units);
        $this->assertGreaterThan(0, $booking->cross_sell_revenue);
        $this->assertNotNull($booking->ktp_path);

        $otherCustomer = User::where('email', 'daniel.rihi@email.com')->firstOrFail();
        $admin = User::where('email', 'admin@flobamora.id')->firstOrFail();

        $this->actingAs($otherCustomer)->get(route('documents.booking', [$booking, 'ktp']))->assertForbidden();
        $this->actingAs($admin)->get(route('documents.booking', [$booking, 'ktp']))->assertOk();

        $this->actingAs($admin)->patch(route('admin.bookings.status', $booking), [
            'status' => 'completed',
            'document_status' => 'verified',
            'payment_status' => 'paid',
        ])->assertRedirect();

        $this->assertEquals($initialUnits, $vehicle->fresh()->available_units);
        $this->assertTrue($booking->fresh()->points_awarded);
        $this->assertEquals($initialReferrerPoints + 50, $referrer->fresh()->loyalty_points);

        $pointsBeforeReview = $customer->fresh()->loyalty_points;
        $this->actingAs($customer)->post('/testimoni', [
            'booking_id' => $booking->id,
            'rating' => 5,
            'comment' => 'Pelayanan luar biasa, mobil Avanza bersih dan sopir sangat ramah di Jogja.',
            'show_on_home' => 1,
        ])->assertRedirect(route('reviews.index'));

        $this->assertEquals($pointsBeforeReview + 25, $customer->fresh()->loyalty_points);
    }

    public function test_loyalty_point_redemption_100_and_400_flow(): void
    {
        $goldUser = User::where('email', 'yohanes.ratu@email.com')->firstOrFail();
        $admin = User::where('email', 'admin@flobamora.id')->firstOrFail();
        $initialPoints = $goldUser->loyalty_points;

        $this->actingAs($goldUser)->post(route('account.redeem'), ['reward_type' => 'discount_10k'])
            ->assertRedirect();

        $this->assertEquals($initialPoints - 100, $goldUser->fresh()->loyalty_points);
        $this->assertDatabaseHas('loyalty_vouchers', [
            'user_id' => $goldUser->id,
            'type' => 'discount_10k',
            'status' => 'active',
        ]);

        $this->actingAs($goldUser)->post(route('account.redeem'), ['reward_type' => 'free_driver_1d'])
            ->assertRedirect();

        $driverVoucher = LoyaltyVoucher::where('user_id', $goldUser->id)
            ->where('type', 'free_driver_1d')
            ->latest('id')
            ->firstOrFail();
        $this->assertEquals('pending_admin', $driverVoucher->status);

        $this->actingAs($admin)->post(route('admin.vouchers.verify', $driverVoucher), [
            'decision' => 'approve',
        ])->assertRedirect();

        $this->assertEquals('active', $driverVoucher->fresh()->status);
    }

    public function test_complaint_ticket_sla_and_owner_escalation_flow(): void
    {
        $customer = User::where('email', 'clarissa.wijaya@email.com')->firstOrFail();
        $admin = User::where('email', 'admin@flobamora.id')->firstOrFail();
        $owner = User::where('email', 'owner@flobamora.id')->firstOrFail();

        $this->actingAs($customer)->post(route('complaints.store'), [
            'category' => 'Kebersihan / Kondisi Teknis Unit',
            'subject' => 'Wiper depan berdecit saat hujan',
            'description' => 'Karet wiper depan sedikit keras dan berdecit ketika hujan di Kaliurang.',
        ])->assertRedirect(route('complaints.index'));

        $ticket = Complaint::latest('id')->firstOrFail();
        $this->assertEquals('baru', $ticket->status);

        $this->actingAs($admin)->post(route('admin.complaints.respond', $ticket), [
            'status' => 'menunggu_konfirmasi',
            'admin_response' => 'Kami sudah mengganti wiper baru di garasi Wedomartani.',
            'compensation_points' => 25,
        ])->assertRedirect();

        $this->assertNotNull($ticket->fresh()->response_minutes);

        $this->actingAs($customer)->post(route('complaints.satisfaction', $ticket), [
            'decision' => 'escalate',
            'escalation_reason' => 'Mohon peninjauan kompensasi tambahan dari Owner.',
        ])->assertRedirect();

        $this->assertEquals('eskalasi_owner', $ticket->fresh()->status);

        $this->actingAs($admin)->post(route('admin.complaints.owner-decision', $ticket), [
            'owner_decision' => 'Keputusan tidak sah',
        ])->assertForbidden();

        $this->actingAs($owner)->post(route('admin.complaints.owner-decision', $ticket), [
            'owner_decision' => 'Disetujui kompensasi 100 poin dan voucher diskon sewa berikutnya.',
            'compensation_points' => 100,
        ])->assertRedirect();

        $this->assertEquals('selesai', $ticket->fresh()->status);
    }

    public function test_rbac_protects_admin_and_owner_panels(): void
    {
        $customer = User::where('email', 'yohanes.ratu@email.com')->firstOrFail();
        $admin = User::where('email', 'admin@flobamora.id')->firstOrFail();
        $owner = User::where('email', 'owner@flobamora.id')->firstOrFail();

        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();

        foreach ([$admin, $owner] as $staff) {
            $this->actingAs($staff)->get(route('admin.dashboard'))->assertOk();
            $this->actingAs($staff)->get(route('admin.vehicles.index'))->assertOk();
            $this->actingAs($staff)->get(route('admin.bookings.index'))->assertOk();
            $this->actingAs($staff)->get(route('admin.customers.index'))->assertOk();
            $this->actingAs($staff)->get(route('admin.complaints.index'))->assertOk();
            $this->actingAs($staff)->get(route('admin.promos.index'))->assertOk();
            $this->actingAs($staff)->get(route('admin.reviews.index'))->assertOk();
            $this->actingAs($staff)->get(route('admin.reports'))->assertOk();
        }
    }
}

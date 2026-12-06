<?php

namespace Tests\Feature;

use App\Filament\Miqans\Pages\AlumniHubPage;
use App\Models\AlumniProfile;
use App\Models\Coupon;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\PaymentChannel;
use App\Models\Product;
use App\Models\User;
use App\Services\CertificateIssuanceService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AlumniHubAndPrivilegeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_graduating_student_via_certificate_service_automatically_creates_alumni_profile_and_sets_is_alumni_true(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $enrollment = Enrollment::with('batch')->where('user_id', $student->id)->firstOrFail();

        $this->assertFalse($student->isAlumni());
        $this->assertNull($student->alumniProfile);

        app(CertificateIssuanceService::class)->issueForEnrollment($enrollment);

        $student->refresh();
        $this->assertTrue($student->isAlumni());

        $profile = AlumniProfile::where('user_id', $student->id)->first();
        $this->assertNotNull($profile);
        $this->assertSame($enrollment->batch?->name, $profile->graduation_batch);
        $this->assertTrue($profile->is_directory_visible);
        $this->assertNotNull($profile->verified_at);
    }

    public function test_alumni_hub_page_in_miqans_and_alumni_profiles_resource_in_admin_respond_200_ok(): void
    {
        $alumni = User::where('email', 'alumni.batch7@miqa.web.id')->firstOrFail();
        $nonAlumni = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();

        // 1. Alumni accessing /miqans/alumni-hub sees Alumni badge & directory
        $this->actingAs($alumni)
            ->get('/miqans/alumni-hub')
            ->assertStatus(200)
            ->assertSee('Alumni MIQANS')
            ->assertSee('Alumni Batch 8 MIQA');

        // 2. Non-Alumni accessing /miqans/alumni-hub sees locked info card (200 OK)
        $this->flushSession();
        $this->actingAs($nonAlumni)
            ->get('/miqans/alumni-hub')
            ->assertStatus(200)
            ->assertSee('Alumni Hub Terbuka Otomatis Setelah Anda Lulus Kelas Batch');

        // 3. Super Admin accessing /admin/alumni-profiles responds 200 OK
        $this->flushSession();
        $this->actingAs($superAdmin)
            ->get($this->adminUrl('alumni-profiles'))
            ->assertStatus(200)
            ->assertSee('Alumni Batch 7 MIQA')
            ->assertSee('Alumni Batch 8 MIQA');
    }

    public function test_alumni_can_update_networking_profile_and_directory_visibility_toggle(): void
    {
        $alumni = User::where('email', 'alumni.batch7@miqa.web.id')->firstOrFail();

        $this->actingAs($alumni);

        Livewire::test(AlumniHubPage::class)
            ->set('activeTab', 'profile')
            ->set('graduation_batch', 'Batch 7')
            ->set('profession', 'Founder Komunitas Dakwah Digital')
            ->set('city', 'Yogyakarta')
            ->set('bio', 'Aktif mengajar retorika dan public speaking dakwah.')
            ->set('instagram_url', 'https://instagram.com/alumni.batch7.yogya')
            ->set('linkedin_url', 'https://linkedin.com/in/alumni-batch7-yogya')
            ->set('is_directory_visible', false)
            ->call('saveProfile')
            ->assertHasNoErrors();

        $profile = AlumniProfile::where('user_id', $alumni->id)->firstOrFail();
        $this->assertSame('Founder Komunitas Dakwah Digital', $profile->profession);
        $this->assertSame('Yogyakarta', $profile->city);
        $this->assertSame('https://instagram.com/alumni.batch7.yogya', $profile->instagram_url);
        $this->assertFalse($profile->is_directory_visible);

        // When is_directory_visible = false, alumni should not appear in the directory tab
        Livewire::test(AlumniHubPage::class)
            ->set('activeTab', 'directory')
            ->assertDontSee('Founder Komunitas Dakwah Digital')
            ->assertSee('Alumni Batch 8 MIQA');
    }

    public function test_alumni_only_coupon_alumnimiqa20_and_alumni_only_product_validation_on_checkout(): void
    {
        $alumni = User::where('email', 'alumni.batch7@miqa.web.id')->firstOrFail();
        $nonAlumni = User::where('email', 'miqans@miqa.web.id')->firstOrFail();

        $coupon = Coupon::where('code', 'ALUMNIMIQA20')->firstOrFail();
        $this->assertTrue($coupon->is_alumni_only);

        $shortClass = Product::where('type', 'short_class')->where('is_active', true)->firstOrFail();
        $channel = PaymentChannel::where('is_active', true)->firstOrFail();

        // 1. Non-Alumni tries to apply ALUMNIMIQA20 -> rejected with friendly message
        $this->actingAs($nonAlumni)
            ->post(route('cart.add'), [
                'product_id' => $shortClass->id,
                'quantity' => 1,
                'redirect_to' => 'checkout',
            ])
            ->assertRedirect(route('checkout.index'));

        $this->actingAs($nonAlumni)
            ->post(route('checkout.coupon'), [
                'coupon_code' => 'ALUMNIMIQA20',
            ])
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHas('error', 'Kupon ini khusus untuk Alumni MIQANS.');

        // Non-Alumni also cannot bypass via direct processCheckout POST with coupon_code
        $this->actingAs($nonAlumni)
            ->post(route('checkout.process'), [
                'payment_channel_id' => $channel->id,
                'coupon_code' => 'ALUMNIMIQA20',
            ])
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHas('error', 'Kupon ini khusus untuk Alumni MIQANS.');

        // 2. Alumni applies ALUMNIMIQA20 and checks out -> succeeds with 20% discount
        $this->flushSession();
        $this->actingAs($alumni)
            ->post(route('cart.add'), [
                'product_id' => $shortClass->id,
                'quantity' => 1,
                'redirect_to' => 'checkout',
            ])
            ->assertRedirect(route('checkout.index'));

        $this->actingAs($alumni)
            ->post(route('checkout.coupon'), [
                'coupon_code' => 'ALUMNIMIQA20',
            ])
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHas('success');

        $this->actingAs($alumni)
            ->post(route('checkout.process'), [
                'payment_channel_id' => $channel->id,
                'coupon_code' => 'ALUMNIMIQA20',
            ])
            ->assertRedirect();

        $order = Order::where('user_id', $alumni->id)->latest('id')->firstOrFail();
        $expectedDiscount = round((float) $shortClass->price * 0.20, 2);
        $this->assertSame($coupon->id, $order->coupon_id);
        $this->assertEquals($expectedDiscount, (float) $order->discount_amount);

        // 3. Alumni-only product validation on addToCart & storefront badge
        $alumniProduct = Product::create([
            'name' => 'Masterclass Retorika Lanjutan Alumni',
            'slug' => 'masterclass-retorika-lanjutan-alumni',
            'type' => 'short_class',
            'description' => '<p>Khusus Alumni MIQANS</p>',
            'price' => 250000,
            'is_active' => true,
            'is_alumni_only' => true,
        ]);

        $this->get(route('storefront.show', $alumniProduct->slug))
            ->assertStatus(200)
            ->assertSee('Eksklusif Alumni');

        // Non-Alumni blocked from adding alumni-only product
        $this->flushSession();
        $this->actingAs($nonAlumni)
            ->post(route('cart.add'), [
                'product_id' => $alumniProduct->id,
                'quantity' => 1,
            ])
            ->assertRedirect(route('storefront.show', $alumniProduct->slug))
            ->assertSessionHas('error');

        // Alumni allowed to add alumni-only product
        $this->flushSession();
        $this->actingAs($alumni)
            ->post(route('cart.add'), [
                'product_id' => $alumniProduct->id,
                'quantity' => 1,
                'redirect_to' => 'checkout',
            ])
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHas('success');
    }
}

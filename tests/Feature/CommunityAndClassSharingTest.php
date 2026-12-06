<?php

namespace Tests\Feature;

use App\Filament\Miqans\Pages\CommunityPage;
use App\Filament\Pages\CommunityChatPage;
use App\Models\Batch;
use App\Models\CommunityGroup;
use App\Models\CommunityGroupMember;
use App\Models\CommunityMessage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentChannel;
use App\Models\Product;
use App\Models\User;
use App\Services\Orders\OrderFulfillmentService;
use App\Services\Payments\PaymentGatewayManager;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CommunityAndClassSharingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_paid_class_order_automatically_enrolls_buyer_into_batch_and_short_class_community_groups(): void
    {
        $buyer = User::factory()->create();
        $buyer->assignRole('miqans');

        $batchProduct = Product::where('slug', 'miqa-intensive-batch-9')->firstOrFail();
        $batch = Batch::where('code', 'MIQA-B9')->firstOrFail();
        $shortClass = Product::where('slug', 'short-class-public-speaking-qurani')->firstOrFail();
        $channel = PaymentChannel::where('is_manual', false)->where('code', 'qris')->firstOrFail();

        $order = Order::create([
            'order_number' => 'ORD-COMM-001',
            'user_id' => $buyer->id,
            'subtotal' => 499000,
            'discount_amount' => 0,
            'shipping_cost' => 0,
            'grand_total' => 499000,
            'payment_status' => 'pending',
            'fulfillment_status' => 'not_required',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $batchProduct->id,
            'batch_id' => $batch->id,
            'quantity' => 1,
            'unit_price' => 350000,
            'subtotal' => 350000,
            'payment_scheme' => 'installment',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $shortClass->id,
            'batch_id' => null,
            'quantity' => 1,
            'unit_price' => 149000,
            'subtotal' => 149000,
            'payment_scheme' => 'full',
        ]);

        $tx = app(PaymentGatewayManager::class)->createTransaction($order, $channel, 499000);
        app(OrderFulfillmentService::class)->markAsPaid($tx);

        // 1. Joined Global Lobby
        $lobby = CommunityGroup::where('slug', 'lobby-umum-miqans')->firstOrFail();
        $this->assertDatabaseHas('community_group_members', [
            'community_group_id' => $lobby->id,
            'user_id' => $buyer->id,
        ]);

        // 2. Joined Batch 9 community group
        $batchGroup = CommunityGroup::where('batch_id', $batch->id)->firstOrFail();
        $this->assertDatabaseHas('community_group_members', [
            'community_group_id' => $batchGroup->id,
            'user_id' => $buyer->id,
        ]);

        // 3. Joined Short Class product community group (auto-created)
        $shortGroup = CommunityGroup::where('product_id', $shortClass->id)->whereNull('batch_id')->firstOrFail();
        $this->assertDatabaseHas('community_group_members', [
            'community_group_id' => $shortGroup->id,
            'user_id' => $buyer->id,
        ]);
    }

    public function test_community_pages_in_miqans_and_admin_respond_200_ok(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $mentor = User::where('email', 'mentor@miqa.web.id')->firstOrFail();

        $this->actingAs($student)
            ->get('/miqans/community')
            ->assertStatus(200)
            ->assertSee('Lobby Umum MIQANS')
            ->assertSee('Lihat & Gabung Kelas');

        $this->flushSession();
        $this->actingAs($superAdmin)
            ->get($this->adminUrl('community-groups'))
            ->assertStatus(200)
            ->assertSee('Lobby Umum MIQANS');

        $this->actingAs($superAdmin)
            ->get($this->adminUrl('community-chat'))
            ->assertStatus(200)
            ->assertSee('Lobby Umum MIQANS');

        $this->flushSession();
        $this->actingAs($mentor)
            ->get($this->adminUrl('community-groups'))
            ->assertStatus(200);
    }

    public function test_student_can_send_text_and_share_class_card_in_community_chat(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $lobby = CommunityGroup::where('slug', 'lobby-umum-miqans')->firstOrFail();
        $product = Product::where('slug', 'e-book-panduan-public-speaking-qurani')->firstOrFail();

        $this->actingAs($student);

        Livewire::test(CommunityPage::class)
            ->call('selectGroup', $lobby->id)
            ->set('messageBody', 'Yuk teman-teman belajar bareng pakai E-Book ini!')
            ->set('sharedProductId', $product->id)
            ->call('sendMessage')
            ->assertSee('Yuk teman-teman belajar bareng pakai E-Book ini!')
            ->assertSee($product->name)
            ->assertSee('/products/' . $product->slug . '?utm_source=community_share&utm_campaign=member_share');

        $this->assertDatabaseHas('community_messages', [
            'community_group_id' => $lobby->id,
            'user_id' => $student->id,
            'body' => 'Yuk teman-teman belajar bareng pakai E-Book ini!',
            'shared_product_id' => $product->id,
        ]);
    }

    public function test_locked_group_blocks_regular_members_while_admin_can_post_pin_and_delete(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();

        $lockedGroup = CommunityGroup::create([
            'name' => 'Pengumuman Resmi MIQA',
            'slug' => 'pengumuman-resmi-miqa',
            'type' => 'custom',
            'is_active' => true,
            'is_locked' => true,
        ]);

        CommunityGroupMember::create([
            'community_group_id' => $lockedGroup->id,
            'user_id' => $student->id,
            'role' => 'member',
            'joined_at' => now(),
        ]);

        // 1. Regular member cannot post in locked group
        $this->actingAs($student);
        Livewire::test(CommunityPage::class)
            ->call('selectGroup', $lockedGroup->id)
            ->assertSee('Grup ini dalam mode pengumuman')
            ->set('messageBody', 'Pesan ilegal dari member')
            ->call('sendMessage');

        $this->assertDatabaseMissing('community_messages', [
            'community_group_id' => $lockedGroup->id,
            'user_id' => $student->id,
        ]);

        // 2. Admin can post, pin, and delete message in locked group
        $this->flushSession();
        $this->actingAs($superAdmin);

        $component = Livewire::test(CommunityChatPage::class)
            ->call('selectGroup', $lockedGroup->id)
            ->set('messageBody', 'Pengumuman penting jadwal ujian akhir!')
            ->call('sendMessage')
            ->assertSee('Pengumuman penting jadwal ujian akhir!');

        $message = CommunityMessage::where('community_group_id', $lockedGroup->id)
            ->where('user_id', $superAdmin->id)
            ->firstOrFail();

        // Pin message
        $component->call('togglePin', $message->id);
        $message->refresh();
        $this->assertTrue($message->is_pinned);

        // Delete message (soft delete)
        $component->call('deleteMessage', $message->id);
        $this->assertSoftDeleted('community_messages', ['id' => $message->id]);
    }

    public function test_miqans_topbar_groups_and_community_chat_left_right_avatar_bubbles(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $student->update(['avatar_path' => 'avatars/miqans-demo-photo.jpg']);

        $lobby = CommunityGroup::where('slug', 'lobby-umum-miqans')->firstOrFail();

        CommunityMessage::create([
            'community_group_id' => $lobby->id,
            'user_id' => $student->id,
            'body' => 'Pesan pribadi dari sisi kanan',
            'is_pinned' => false,
        ]);

        // 1. Verify streamlined MIQANS topbar groups & items
        $this->actingAs($student)
            ->get('/miqans')
            ->assertStatus(200)
            ->assertSee('Akademi')
            ->assertSee('Transaksi')
            ->assertSee('Komunitas')
            ->assertSee('Alumni Hub');

        // 2. Verify left/right chat bubbles & real profile avatar rendering
        $this->actingAs($student)
            ->get('/miqans/community')
            ->assertStatus(200)
            ->assertSee('bg-slate-50')
            ->assertSee('justify-end')
            ->assertSee('justify-start')
            ->assertSee('bg-[#061E3A]')
            ->assertSee('/storage/avatars/miqans-demo-photo.jpg')
            ->assertSee('Pesan pribadi dari sisi kanan');
    }
}

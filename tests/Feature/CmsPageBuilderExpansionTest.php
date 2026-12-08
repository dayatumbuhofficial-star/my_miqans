<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\PageWidget;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsPageBuilderExpansionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_cms_page_renders_all_stage_7_widgets_product_catalog_filters_and_smart_links(): void
    {
        $category = ProductCategory::create([
            'parent_type' => 'digital_product',
            'name' => 'E-Learning Tahsin',
            'slug' => 'e-learning-tahsin-stage7',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $targetProduct = Product::create([
            'name' => 'Kelas Tahsin Profesional Stage 7',
            'slug' => 'kelas-tahsin-profesional-stage-7',
            'type' => 'digital_product',
            'product_category_id' => $category->id,
            'price' => 275000,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $otherProduct = Product::create([
            'name' => 'Merchandise Eksklusif Lainnya',
            'slug' => 'merchandise-eksklusif-lainnya-stage-7',
            'type' => 'merchandise',
            'price' => 120000,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $page = Page::create([
            'title' => 'Landing Page Elementor Stage 7',
            'slug' => 'landing-stage-7',
            'is_published' => true,
            'is_homepage' => false,
        ]);

        $section = PageSection::create([
            'page_id' => $page->id,
            'name' => 'Section Utama Stage 7',
            'background_style' => 'white',
            'padding_size' => 'normal',
            'sort_order' => 1,
            'is_visible' => true,
        ]);

        // 1. Upgraded product_catalog filtered by category
        PageWidget::create([
            'page_section_id' => $section->id,
            'type' => 'product_catalog',
            'sort_order' => 1,
            'is_visible' => true,
            'settings' => [
                'title' => 'Katalog Khusus Tahsin',
                'source_mode' => 'category',
                'category_ids' => [$category->id],
                'columns' => '3',
                'limit' => 6,
                'show_category_tabs' => true,
            ],
        ]);

        // 2. cta_button with 3-way Smart Link pointing to specific product (/products/{slug})
        PageWidget::create([
            'page_section_id' => $section->id,
            'type' => 'cta_button',
            'sort_order' => 2,
            'is_visible' => true,
            'settings' => [
                'alignment' => 'center',
                'buttons' => [
                    [
                        'text' => 'Beli Kelas Tahsin Sekarang',
                        'style' => 'gold_primary',
                        'size' => 'lg',
                        'icon' => 'shopping_bag',
                        'link_type' => 'product',
                        'product_url' => '/products/' . $targetProduct->slug,
                    ],
                ],
            ],
        ]);

        // 3. lead_form
        PageWidget::create([
            'page_section_id' => $section->id,
            'type' => 'lead_form',
            'sort_order' => 3,
            'is_visible' => true,
            'settings' => [
                'form_name' => 'Form Konsultasi Stage 7',
                'title' => 'Konsultasi Program MIQA',
                'submit_text' => 'Kirim Konsultasi',
                'custom_fields' => [
                    ['label' => 'Domisili', 'type' => 'text', 'required' => true, 'placeholder' => 'Jakarta'],
                    ['label' => 'Minat Program', 'type' => 'select', 'options' => 'Batch, Short Class', 'required' => false],
                ],
            ],
        ]);

        // 4. affiliate_registration_form
        PageWidget::create([
            'page_section_id' => $section->id,
            'type' => 'affiliate_registration_form',
            'sort_order' => 4,
            'is_visible' => true,
            'settings' => [
                'title' => 'Gabung Affiliate MIQANS Stage 7',
                'submit_text' => 'Ajukan Affiliate',
            ],
        ]);

        // 5. pricing_table
        PageWidget::create([
            'page_section_id' => $section->id,
            'type' => 'pricing_table',
            'sort_order' => 5,
            'is_visible' => true,
            'settings' => [
                'title' => 'Pilihan Paket Belajar',
                'plans' => [
                    [
                        'name' => 'Paket VIP Tahsin',
                        'is_popular' => true,
                        'price' => 'Rp 499.000',
                        'compare_at_price' => 'Rp 750.000',
                        'period' => '/ sekali bayar',
                        'features' => "Akses seumur hidup\nMentoring mingguan",
                        'cta_text' => 'Pilih Paket VIP',
                        'link_type' => 'product',
                        'product_url' => '/products/' . $targetProduct->slug,
                    ],
                ],
            ],
        ]);

        // 6. countdown_timer
        PageWidget::create([
            'page_section_id' => $section->id,
            'type' => 'countdown_timer',
            'sort_order' => 6,
            'is_visible' => true,
            'settings' => [
                'title' => 'Flash Sale Early Bird Stage 7',
                'target_datetime' => now()->addDays(2)->toDateTimeString(),
                'theme' => 'navy_gold',
                'cta_text' => 'Ambil Diskon',
                'cta_link_type' => 'cms_page',
                'cta_internal_url' => '/miqans/login',
            ],
        ]);

        // 7. mentor_showcase
        PageWidget::create([
            'page_section_id' => $section->id,
            'type' => 'mentor_showcase',
            'sort_order' => 7,
            'is_visible' => true,
            'settings' => [
                'title' => 'Tim Mentor & Kreator',
                'source_mode' => 'manual',
                'mentors' => [
                    ['name' => 'Ustadz Ahmad Fauzi', 'role' => 'Lead Mentor Tahsin', 'bio' => 'Pengajar bersanad 15 tahun.'],
                ],
            ],
        ]);

        // 8. columns_grid
        PageWidget::create([
            'page_section_id' => $section->id,
            'type' => 'columns_grid',
            'sort_order' => 8,
            'is_visible' => true,
            'settings' => [
                'title' => 'Keunggulan Metode Kami',
                'columns' => '2',
                'items' => [
                    ['icon' => '📚', 'title' => 'Kurikulum Terstruktur', 'description' => 'Materi sistematis dari dasar hingga mahir.', 'cta_text' => 'Lihat Katalog', 'link_type' => 'cms_page', 'internal_url' => '/products'],
                    ['icon' => '🎓', 'title' => 'E-Sertifikat Resmi', 'description' => 'Sertifikat digital terverifikasi QR.', 'cta_text' => '', 'link_type' => 'cms_page'],
                ],
            ],
        ]);

        // 9. spacer_divider
        PageWidget::create([
            'page_section_id' => $section->id,
            'type' => 'spacer_divider',
            'sort_order' => 9,
            'is_visible' => true,
            'settings' => [
                'height' => 'md',
                'show_divider' => true,
                'divider_style' => 'gold',
            ],
        ]);

        $response = $this->get('/p/landing-stage-7');

        $response->assertStatus(200)
            ->assertSee('Katalog Khusus Tahsin')
            ->assertSee($targetProduct->name)
            ->assertDontSee($otherProduct->name)
            ->assertSee('Beli Kelas Tahsin Sekarang')
            ->assertSee('/products/' . $targetProduct->slug)
            ->assertSee('Konsultasi Program MIQA')
            ->assertSee('Domisili')
            ->assertSee('Gabung Affiliate MIQANS Stage 7')
            ->assertSee('Paket VIP Tahsin')
            ->assertSee('Terpopuler')
            ->assertSee('Flash Sale Early Bird Stage 7')
            ->assertSee('Ustadz Ahmad Fauzi')
            ->assertSee('Kurikulum Terstruktur');
    }

    public function test_lead_form_widget_submission_stores_lead_with_source_page_slug_and_payload(): void
    {
        $response = $this->post(route('leads.submit'), [
            'name' => 'Rina Kartika',
            'email' => 'rina.stage7@example.com',
            'phone' => '081234567890',
            'form_name' => 'Form Konsultasi Stage 7',
            'source_page_slug' => 'landing-stage-7',
            'source_page_title' => 'Landing Page Elementor Stage 7',
            'payload' => [
                'domisili' => 'Bandung',
                'minat_program' => 'Batch',
            ],
        ]);

        $response->assertRedirect();

        $lead = Lead::where('email', 'rina.stage7@example.com')->first();
        $this->assertNotNull($lead);
        $this->assertSame('landing-stage-7', $lead->source_page_slug);
        $this->assertSame('Landing Page Elementor Stage 7', $lead->source_page_title);
        $this->assertSame('Form Konsultasi Stage 7', $lead->form_name);
        $this->assertSame('Bandung', $lead->payload['domisili'] ?? null);
    }

    public function test_affiliate_registration_widget_creates_pending_affiliate_and_lead_record(): void
    {
        $response = $this->post(route('affiliate.register.cms'), [
            'name' => 'Budi Santoso Affiliate',
            'email' => 'budi.affiliate.stage7@example.com',
            'phone' => '081998877665',
            'social_media' => '@budisantoso_id',
            'promotion_channel' => 'Instagram / TikTok',
            'motivation' => 'Ingin mempromosikan kelas tahsin ke audiens.',
            'source_page_slug' => 'rekrutmen-affiliate',
            'source_page_title' => 'Rekrutmen Affiliate MIQANS',
        ]);

        $response->assertRedirect();

        $user = User::where('email', 'budi.affiliate.stage7@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('pending', $user->affiliate_status);
        $this->assertNotEmpty($user->affiliate_code);

        $lead = Lead::where('email', 'budi.affiliate.stage7@example.com')->first();
        $this->assertNotNull($lead);
        $this->assertSame('Pendaftaran Affiliate', $lead->form_name);
        $this->assertSame('rekrutmen-affiliate', $lead->source_page_slug);
        $this->assertSame($user->affiliate_code, $lead->payload['affiliate_code'] ?? null);

        // Verify appears in Daftar Affiliate admin page
        $admin = User::role('super_admin')->firstOrFail();
        $this->actingAs($admin)
            ->get($this->adminUrl('affiliates'))
            ->assertStatus(200)
            ->assertSee('Budi Santoso Affiliate');
    }

    public function test_live_preview_draft_renders_all_new_widgets_with_uuid_repeater_keys_without_errors(): void
    {
        $admin = User::role('super_admin')->firstOrFail();

        $draftState = [
            'title' => 'Draft Live Preview Stage 7',
            'slug' => 'draft-stage-7',
            'is_homepage' => false,
            'sections' => [
                'sec-uuid-1' => [
                    'name' => 'Section Preview',
                    'background_style' => 'white',
                    'padding_size' => 'normal',
                    'is_visible' => true,
                    'widgets' => [
                        'w-uuid-1' => [
                            'type' => 'cta_button',
                            'is_visible' => true,
                            'settings' => [
                                'alignment' => 'center',
                                'buttons' => [
                                    'btn-uuid-1' => [
                                        'text' => 'Tombol Preview UUID',
                                        'style' => 'gold_primary',
                                        'size' => 'md',
                                        'icon' => 'arrow_right',
                                        'link_type' => 'cms_page',
                                        'internal_url' => '/products',
                                    ],
                                ],
                            ],
                        ],
                        'w-uuid-2' => [
                            'type' => 'pricing_table',
                            'is_visible' => true,
                            'settings' => [
                                'title' => 'Harga Preview UUID',
                                'plans' => [
                                    'plan-uuid-1' => [
                                        'name' => 'Paket Preview',
                                        'is_popular' => true,
                                        'price' => 'Rp 199.000',
                                        'features' => "Fitur 1\nFitur 2",
                                        'cta_text' => 'Daftar',
                                        'link_type' => 'cms_page',
                                        'internal_url' => '/miqans/login',
                                    ],
                                ],
                            ],
                        ],
                        'w-uuid-3' => [
                            'type' => 'countdown_timer',
                            'is_visible' => true,
                            'settings' => [
                                'title' => 'Countdown Preview UUID',
                                'target_datetime' => now()->addDays(1)->toDateTimeString(),
                                'theme' => 'emerald_fresh',
                            ],
                        ],
                        'w-uuid-4' => [
                            'type' => 'mentor_showcase',
                            'is_visible' => true,
                            'settings' => [
                                'title' => 'Mentor Preview UUID',
                                'source_mode' => 'manual',
                                'mentors' => [
                                    'm-uuid-1' => [
                                        'photo' => ['file-uuid-1' => 'cms/mentors/demo.jpg'],
                                        'name' => 'Mentor Preview',
                                        'role' => 'Senior Mentor',
                                        'bio' => 'Bio singkat preview.',
                                    ],
                                ],
                            ],
                        ],
                        'w-uuid-5' => [
                            'type' => 'columns_grid',
                            'is_visible' => true,
                            'settings' => [
                                'columns' => '3',
                                'items' => [
                                    'c-uuid-1' => [
                                        'image' => [],
                                        'icon' => '✨',
                                        'title' => 'Kolom Preview',
                                        'description' => 'Deskripsi kolom preview.',
                                    ],
                                ],
                            ],
                        ],
                        'w-uuid-6' => [
                            'type' => 'lead_form',
                            'is_visible' => true,
                            'settings' => [
                                'form_name' => 'Form Preview',
                                'title' => 'Judul Form Preview',
                                'custom_fields' => [
                                    'f-uuid-1' => ['label' => 'Kota', 'type' => 'text', 'required' => false],
                                ],
                            ],
                        ],
                        'w-uuid-7' => [
                            'type' => 'affiliate_registration_form',
                            'is_visible' => true,
                            'settings' => [
                                'title' => 'Affiliate Preview',
                            ],
                        ],
                        'w-uuid-8' => [
                            'type' => 'spacer_divider',
                            'is_visible' => true,
                            'settings' => [
                                'height' => 'lg',
                                'show_divider' => true,
                                'divider_style' => 'dashed',
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this->actingAs($admin)
            ->withSession(['cms_page_draft_state' => $draftState])
            ->get(route('admin.pages.preview.draft'))
            ->assertStatus(200)
            ->assertSee('Tombol Preview UUID')
            ->assertSee('Harga Preview UUID')
            ->assertSee('Countdown Preview UUID')
            ->assertSee('Mentor Preview UUID')
            ->assertSee('Kolom Preview')
            ->assertSee('Judul Form Preview')
            ->assertSee('Affiliate Preview');
    }
}

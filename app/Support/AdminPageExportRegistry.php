<?php

namespace App\Support;

use App\Models\AffiliatePayout;
use App\Models\AffiliateProfile;
use App\Models\AffiliateVisit;
use App\Models\AlumniProfile;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\Batch;
use App\Models\BillingInvoice;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\Certificate;
use App\Models\CommunityGroup;
use App\Models\ContentPlan;
use App\Models\Coupon;
use App\Models\CreatorPayout;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\FinancialCategory;
use App\Models\Lead;
use App\Models\LearningSession;
use App\Models\MentorProfile;
use App\Models\NotificationCampaign;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\Page;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\StaffProfile;
use App\Models\StockMovement;
use App\Models\TrackingPixel;
use App\Models\User;
use App\Services\FinanceLedgerService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class AdminPageExportRegistry
{
    /**
     * Return definition metadata for a given Admin page_key.
     *
     * @return array{
     *     title: string,
     *     filename: string,
     *     headers: list<string>,
     *     sample: list<string|int|float>,
     *     export: callable(): list<list<string|int|float|null>>,
     *     import: callable(array<string, string>): bool
     * }
     */
    public static function resolve(string $pageKey): array
    {
        $key = AdminDateFilter::resolvePageKey($pageKey);

        return match ($key) {
            'leads' => self::leads($key),
            'coupons' => self::coupons($key),
            'products' => self::products($key),
            'product-categories' => self::productCategories($key),
            'batches' => self::batches($key),
            'orders' => self::orders($key),
            'miqans-crms' => self::miqansCrm($key),
            'team-distribution' => self::teamDistribution($key),
            'customer-segmentation' => self::customerSegmentation($key),
            'users' => self::users($key),
            'affiliates' => self::affiliates($key),
            'creators' => self::creators($key),
            'affiliate-payouts' => self::affiliatePayouts($key),
            'creator-payouts' => self::creatorPayouts($key),
            'billing-invoices' => self::billingInvoices($key),
            'cash-accounts' => self::cashAccounts($key),
            'cash-transactions' => self::cashTransactions($key),
            'financial-report' => self::financialReport($key),
            'content-plans' => self::contentPlans($key),
            'intensive-class' => self::intensiveClass($key),
            'billing-countdown' => self::pushCampaigns($key),
            'mentors' => self::mentors($key),
            'enrollments' => self::enrollments($key),
            'learning-sessions' => self::learningSessions($key),
            'exams' => self::exams($key),
            'announcements' => self::announcements($key),
            'certificates' => self::certificates($key),
            'alumni-profiles' => self::alumniProfiles($key),
            'community-groups' => self::communityGroups($key),
            'attendance-quality' => self::attendanceQuality($key),
            'stock-movements' => self::stockMovements($key),
            'staff-profiles' => self::staffProfiles($key),
            'notification-logs' => self::notificationLogs($key),
            'pages' => self::cmsPages($key),
            'payment-gateways' => self::paymentGateways($key),
            'tracking-pixels' => self::trackingPixels($key),
            default => self::dashboard($key),
        };
    }

    protected static function boolVal(mixed $val, bool $default = true): bool
    {
        if ($val === null || $val === '') {
            return $default;
        }
        $s = strtolower(trim((string) $val));

        return in_array($s, ['1', 'true', 'ya', 'yes', 'aktif', 'on'], true);
    }

    protected static function intensiveClass(string $key): array
    {
        return [
            'title' => 'Intensive Class — Daftar Batch',
            'filename' => 'intensive-class-batches',
            'headers' => ['Kode Batch', 'Nama Batch', 'Status', 'Buka di Beranda', 'Durasi (Bulan)', 'Biaya Daftar (Rp)', 'Biaya Pendidikan/Bln (Rp)', 'Peserta Aktif', 'Sesi Selesai'],
            'sample' => ['MIQA-INT-10', 'Intensive Class Batch 10', 'open', 'Ya', '6', '250000', '150000', '45', '8'],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(
                Batch::query()
                    ->with('product')
                    ->withCount([
                        'enrollments as active_students_count' => fn ($q) => $q->where('status', 'active'),
                        'learningSessions as completed_sessions_count' => fn ($q) => $q->where('is_completed', true),
                    ])
                    ->orderByDesc('id'),
                'created_at',
                false,
                $key
            )->get()->map(fn (Batch $b): array => [
                $b->code,
                $b->name,
                $b->status,
                $b->is_open_registration ? 'Ya' : 'Tidak',
                $b->effectiveDurationMonths(),
                (string) $b->effectiveRegistrationFee(),
                (string) $b->effectiveMonthlyTuitionFee(),
                (int) ($b->active_students_count ?? 0),
                (int) ($b->completed_sessions_count ?? 0),
            ])->all(),
            'import' => function (array $row): bool {
                throw new \InvalidArgumentException('Gunakan tombol + Tambah Batch Intensive Class untuk menambahkan batch baru.');
            },
        ];
    }

    protected static function dashboard(string $key): array
    {
        return [
            'title' => 'Ringkasan Dashboard Eksekutif',
            'filename' => 'dashboard-eksekutif',
            'headers' => ['Metrik', 'Nilai', 'Satuan / Keterangan'],
            'sample' => ['Catatan KPI Manual', '1000000', 'Contoh baris template'],
            'export' => function () use ($key): array {
                [$start, $end] = AdminDateFilter::currentRange(null, $key);
                $paidOrders = Order::where('payment_status', 'paid')
                    ->when($start, fn ($q) => $q->where('paid_at', '>=', $start))
                    ->when($end, fn ($q) => $q->where('paid_at', '<=', $end));
                $orderRev = (float) (clone $paidOrders)->sum('grand_total');
                $orderCnt = (clone $paidOrders)->count();
                $sppRev = (float) BillingInvoice::where('status', 'paid')
                    ->when($start, fn ($q) => $q->where('paid_at', '>=', $start))
                    ->when($end, fn ($q) => $q->where('paid_at', '<=', $end))
                    ->sum('amount');
                $income = (float) CashTransaction::where('type', 'income')
                    ->when($start, fn ($q) => $q->whereDate('transaction_date', '>=', $start->toDateString()))
                    ->when($end, fn ($q) => $q->whereDate('transaction_date', '<=', $end->toDateString()))
                    ->sum('amount');
                $expense = (float) CashTransaction::where('type', 'expense')
                    ->when($start, fn ($q) => $q->whereDate('transaction_date', '>=', $start->toDateString()))
                    ->when($end, fn ($q) => $q->whereDate('transaction_date', '<=', $end->toDateString()))
                    ->sum('amount');
                $leadsCnt = Lead::when($start, fn ($q) => $q->where('created_at', '>=', $start))
                    ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
                    ->count();

                return [
                    ['Omzet Order Lunas', $orderRev, 'IDR'],
                    ['Jumlah Order Lunas', $orderCnt, 'Order'],
                    ['Pemasukan SPP Lunas', $sppRev, 'IDR'],
                    ['Total Pemasukan Kas', $income, 'IDR'],
                    ['Total Pengeluaran Kas', $expense, 'IDR'],
                    ['Arus Kas Bersih', $income - $expense, 'IDR'],
                    ['Leads Umum Masuk', $leadsCnt, 'Leads'],
                ];
            },
            'import' => function (array $row): bool {
                $metric = trim($row['Metrik'] ?? '');
                if ($metric === '') {
                    throw new \InvalidArgumentException('Kolom Metrik wajib diisi.');
                }

                return true;
            },
        ];
    }

    protected static function leads(string $key): array
    {
        return [
            'title' => 'Leads Umum',
            'filename' => 'leads-umum',
            'headers' => ['Nama', 'Email', 'No WhatsApp', 'Nama Form', 'Slug Halaman Asal', 'Status', 'UTM Source', 'Catatan', 'Waktu Masuk'],
            'sample' => ['Ahmad Fauzi', 'ahmad@example.com', '081234567890', 'Form Konsultasi', 'beranda', 'new', 'instagram', 'Tertarik kelas Full Stack', now()->format('Y-m-d H:i:s')],
            'export' => function () use ($key): array {
                return AdminDateFilter::applyCurrentToQuery(Lead::query()->orderByDesc('id'), 'created_at', false, $key)
                    ->get()
                    ->map(fn (Lead $l): array => [
                        $l->name,
                        $l->email,
                        $l->phone,
                        $l->form_name,
                        $l->source_page_slug,
                        $l->status,
                        $l->utm_source,
                        $l->notes,
                        $l->created_at?->format('Y-m-d H:i:s'),
                    ])
                    ->all();
            },
            'import' => function (array $row): bool {
                $name = trim($row['Nama'] ?? '');
                if ($name === '') {
                    throw new \InvalidArgumentException('Nama wajib diisi.');
                }
                $status = strtolower(trim($row['Status'] ?? 'new'));
                if (! in_array($status, ['new', 'contacted', 'qualified', 'converted', 'archived'], true)) {
                    $status = 'new';
                }

                Lead::create([
                    'name' => $name,
                    'email' => filled($row['Email'] ?? null) ? trim($row['Email']) : null,
                    'phone' => filled($row['No WhatsApp'] ?? null) ? trim($row['No WhatsApp']) : null,
                    'form_name' => filled($row['Nama Form'] ?? null) ? trim($row['Nama Form']) : 'Import Admin',
                    'source_page_slug' => filled($row['Slug Halaman Asal'] ?? null) ? trim($row['Slug Halaman Asal']) : 'import',
                    'status' => $status,
                    'utm_source' => filled($row['UTM Source'] ?? null) ? trim($row['UTM Source']) : null,
                    'notes' => filled($row['Catatan'] ?? null) ? trim($row['Catatan']) : null,
                ]);

                return true;
            },
        ];
    }

    protected static function coupons(string $key): array
    {
        return [
            'title' => 'Kupon & Promo',
            'filename' => 'kupon-promo',
            'headers' => ['Kode Kupon', 'Tipe Diskon', 'Nilai Diskon', 'Batas Kuota', 'Terpakai', 'Khusus Alumni', 'Aktif'],
            'sample' => ['PROMOMIQANS10', 'percent', 10, 100, 0, 'Tidak', 'Ya'],
            'export' => function () use ($key): array {
                return AdminDateFilter::applyCurrentToQuery(Coupon::query()->orderByDesc('id'), 'created_at', false, $key)
                    ->get()
                    ->map(fn (Coupon $c): array => [
                        $c->code,
                        $c->discount_type,
                        (float) $c->discount_value,
                        $c->max_uses,
                        (int) $c->used_count,
                        $c->is_alumni_only ? 'Ya' : 'Tidak',
                        $c->is_active ? 'Ya' : 'Tidak',
                    ])
                    ->all();
            },
            'import' => function (array $row): bool {
                $code = strtoupper(trim($row['Kode Kupon'] ?? ''));
                if ($code === '') {
                    throw new \InvalidArgumentException('Kode Kupon wajib diisi.');
                }
                $type = strtolower(trim($row['Tipe Diskon'] ?? 'percent'));
                if (! in_array($type, ['percent', 'fixed'], true)) {
                    $type = 'percent';
                }
                $val = (float) ($row['Nilai Diskon'] ?? 0);
                if ($val <= 0) {
                    throw new \InvalidArgumentException('Nilai Diskon harus lebih dari 0.');
                }

                Coupon::updateOrCreate(
                    ['code' => $code],
                    [
                        'discount_type' => $type,
                        'discount_value' => $val,
                        'max_uses' => filled($row['Batas Kuota'] ?? null) ? (int) $row['Batas Kuota'] : null,
                        'is_alumni_only' => self::boolVal($row['Khusus Alumni'] ?? '0', false),
                        'is_active' => self::boolVal($row['Aktif'] ?? '1', true),
                    ]
                );

                return true;
            },
        ];
    }

    protected static function products(string $key): array
    {
        return [
            'title' => 'Katalog Produk',
            'filename' => 'katalog-produk',
            'headers' => ['Nama Produk', 'Slug', 'Induk Produk', 'Harga', 'Stok', 'Aktif', 'Status Approval'],
            'sample' => ['E-Book Leadership Qurani', 'ebook-leadership-qurani', 'digital_product', 99000, '', 'Ya', 'approved'],
            'export' => function () use ($key): array {
                return AdminDateFilter::applyCurrentToQuery(Product::query()->orderByDesc('id'), 'created_at', false, $key)
                    ->get()
                    ->map(fn (Product $p): array => [
                        $p->name,
                        $p->slug,
                        $p->type,
                        (float) $p->price,
                        $p->stock,
                        $p->is_active ? 'Ya' : 'Tidak',
                        $p->approval_status,
                    ])
                    ->all();
            },
            'import' => function (array $row): bool {
                $name = trim($row['Nama Produk'] ?? '');
                if ($name === '') {
                    throw new \InvalidArgumentException('Nama Produk wajib diisi.');
                }
                $slug = Str::slug(filled($row['Slug'] ?? null) ? $row['Slug'] : $name);
                $type = trim($row['Induk Produk'] ?? 'digital_product');
                if (! in_array($type, ['batch_class', 'short_class', 'digital_product', 'merchandise'], true)) {
                    $type = 'digital_product';
                }

                Product::updateOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $name,
                        'type' => $type,
                        'price' => max(0, (float) ($row['Harga'] ?? 0)),
                        'stock' => filled($row['Stok'] ?? null) ? (int) $row['Stok'] : null,
                        'is_active' => self::boolVal($row['Aktif'] ?? '1', true),
                        'approval_status' => in_array($row['Status Approval'] ?? '', ['draft', 'pending_review', 'approved', 'rejected'], true)
                            ? $row['Status Approval']
                            : 'approved',
                    ]
                );

                return true;
            },
        ];
    }

    protected static function productCategories(string $key): array
    {
        return [
            'title' => 'Sub-Kategori Produk',
            'filename' => 'sub-kategori-produk',
            'headers' => ['Nama Kategori', 'Slug', 'Induk Produk', 'Aktif'],
            'sample' => ['E-Book Islami', 'ebook-islami', 'digital_product', 'Ya'],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(ProductCategory::query()->orderBy('id'), 'created_at', false, $key)
                ->get()
                ->map(fn (ProductCategory $c): array => [$c->name, $c->slug, $c->parent_type, $c->is_active ? 'Ya' : 'Tidak'])
                ->all(),
            'import' => function (array $row): bool {
                $name = trim($row['Nama Kategori'] ?? '');
                if ($name === '') {
                    throw new \InvalidArgumentException('Nama Kategori wajib diisi.');
                }
                $slug = Str::slug(filled($row['Slug'] ?? null) ? $row['Slug'] : $name);
                $parent = trim($row['Induk Produk'] ?? 'digital_product');
                if (! in_array($parent, ['batch_class', 'short_class', 'digital_product', 'merchandise'], true)) {
                    $parent = 'digital_product';
                }

                ProductCategory::updateOrCreate(['slug' => $slug], [
                    'name' => $name,
                    'parent_type' => $parent,
                    'is_active' => self::boolVal($row['Aktif'] ?? '1', true),
                ]);

                return true;
            },
        ];
    }

    protected static function batches(string $key): array
    {
        return [
            'title' => 'Batch Kelas',
            'filename' => 'batch-kelas',
            'headers' => ['Kode Batch', 'Nama Batch', 'Slug Produk', 'Tanggal Mulai', 'Tanggal Selesai', 'Status'],
            'sample' => ['BATCH-12', 'Batch 12 Intensive', 'miqa-intensive-full-stack', now()->toDateString(), now()->addMonths(3)->toDateString(), 'open'],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(Batch::with('product')->orderByDesc('id'), 'start_date', true, $key)
                ->get()
                ->map(fn (Batch $b): array => [
                    $b->code,
                    $b->name,
                    $b->product?->slug,
                    $b->start_date?->format('Y-m-d'),
                    $b->end_date?->format('Y-m-d'),
                    $b->status ?? ($b->is_active ? 'open' : 'closed'),
                ])
                ->all(),
            'import' => function (array $row): bool {
                $code = strtoupper(trim($row['Kode Batch'] ?? ''));
                $name = trim($row['Nama Batch'] ?? '');
                if ($code === '' || $name === '') {
                    throw new \InvalidArgumentException('Kode Batch dan Nama Batch wajib diisi.');
                }
                $product = filled($row['Slug Produk'] ?? null)
                    ? Product::where('slug', trim($row['Slug Produk']))->first()
                    : Product::where('type', 'batch_class')->first();
                if (! $product) {
                    throw new \InvalidArgumentException('Produk Intensive tidak ditemukan.');
                }

                Batch::updateOrCreate(['code' => $code], [
                    'product_id' => $product->id,
                    'name' => $name,
                    'start_date' => filled($row['Tanggal Mulai'] ?? null) ? $row['Tanggal Mulai'] : today()->toDateString(),
                    'end_date' => filled($row['Tanggal Selesai'] ?? null) ? $row['Tanggal Selesai'] : today()->addMonths(3)->toDateString(),
                ]);

                return true;
            },
        ];
    }

    protected static function orders(string $key): array
    {
        return [
            'title' => 'Pesanan & Verifikasi',
            'filename' => 'pesanan-order',
            'headers' => ['Nomor Order', 'Email Pembeli', 'Nama Pembeli', 'Subtotal', 'Diskon', 'Ongkir', 'Grand Total', 'Status Pembayaran', 'UTM Source', 'Waktu Order'],
            'sample' => ['ORD-IMPORT-001', 'peserta@miqa.web.id', 'Peserta MIQA', 250000, 0, 0, 250000, 'pending', 'instagram', now()->format('Y-m-d H:i:s')],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(Order::with('user')->orderByDesc('id'), 'created_at', false, $key)
                ->get()
                ->map(fn (Order $o): array => [
                    $o->order_number,
                    $o->user?->email,
                    $o->user?->name,
                    (float) $o->subtotal,
                    (float) $o->discount_amount,
                    (float) $o->shipping_cost,
                    (float) $o->grand_total,
                    $o->payment_status,
                    $o->utm_source,
                    $o->created_at?->format('Y-m-d H:i:s'),
                ])
                ->all(),
            'import' => function (array $row): bool {
                $num = trim($row['Nomor Order'] ?? '');
                $email = trim($row['Email Pembeli'] ?? '');
                if ($num === '' || $email === '') {
                    throw new \InvalidArgumentException('Nomor Order dan Email Pembeli wajib diisi.');
                }
                $user = User::where('email', $email)->first();
                if (! $user) {
                    Role::firstOrCreate(['name' => 'miqans', 'guard_name' => 'web']);
                    $user = User::create([
                        'name' => filled($row['Nama Pembeli'] ?? null) ? trim($row['Nama Pembeli']) : $email,
                        'email' => $email,
                        'password' => Hash::make(Str::random(12)),
                    ]);
                    $user->assignRole('miqans');
                }
                $status = in_array($row['Status Pembayaran'] ?? '', ['pending', 'waiting_verification', 'paid', 'expired', 'cancelled'], true)
                    ? $row['Status Pembayaran']
                    : 'pending';
                $total = max(0, (float) ($row['Grand Total'] ?? 0));

                Order::updateOrCreate(['order_number' => $num], [
                    'user_id' => $user->id,
                    'subtotal' => max(0, (float) ($row['Subtotal'] ?? $total)),
                    'discount_amount' => max(0, (float) ($row['Diskon'] ?? 0)),
                    'shipping_cost' => max(0, (float) ($row['Ongkir'] ?? 0)),
                    'grand_total' => $total,
                    'payment_status' => $status,
                    'utm_source' => filled($row['UTM Source'] ?? null) ? trim($row['UTM Source']) : null,
                    'paid_at' => $status === 'paid' ? now() : null,
                ]);

                return true;
            },
        ];
    }

    protected static function miqansCrm(string $key): array
    {
        return [
            'title' => 'Customer Master Data',
            'filename' => 'customer-master-data',
            'headers' => ['NIM', 'Nama Lengkap', 'Email', 'No WhatsApp', 'PIC / CS', 'Sumber', 'Kualitas', 'Tanggal Daftar'],
            'sample' => ['MIQA-2026-9001', 'Siti Aminah', 'siti.aminah@example.com', '081298765432', 'Winda', 'Meta Ads', 'Hot', now()->format('Y-m-d H:i:s')],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(
                \App\Filament\Resources\MiqansCrm\MiqansCrmResource::customerBaseQuery()->with('crmPic')->orderByDesc('id'),
                'created_at',
                false,
                $key
            )->get()->map(fn (User $u): array => [
                $u->nim,
                $u->name,
                $u->email,
                $u->phone,
                $u->crmPic?->name ?? 'Belum Ada PIC',
                $u->crm_source ?: '-',
                $u->crm_quality ? ucfirst($u->crm_quality) : '-',
                $u->created_at?->format('Y-m-d H:i:s'),
            ])->all(),
            'import' => function (array $row): bool {
                $name = trim($row['Nama Lengkap'] ?? '');
                $email = trim($row['Email'] ?? '');
                if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new \InvalidArgumentException('Nama Lengkap dan Email valid wajib diisi.');
                }
                Role::firstOrCreate(['name' => 'miqans', 'guard_name' => 'web']);
                $source = trim((string) ($row['Sumber'] ?? ''));
                $quality = strtolower(trim((string) ($row['Kualitas'] ?? '')));

                $payload = [
                    'name' => $name,
                    'phone' => filled($row['No WhatsApp'] ?? null) ? trim($row['No WhatsApp']) : null,
                    'password' => Hash::make('password123'),
                ];
                if ($source !== '' && $source !== '-') {
                    $payload['crm_source'] = $source;
                }
                if (in_array($quality, ['hot', 'warm', 'cold'], true)) {
                    $payload['crm_quality'] = $quality;
                }

                $user = User::updateOrCreate(['email' => $email], $payload);
                if (! $user->hasRole('miqans')) {
                    $user->assignRole('miqans');
                }

                return true;
            },
        ];
    }

    protected static function teamDistribution(string $key): array
    {
        return [
            'title' => 'Tim & Distribusi Data',
            'filename' => 'performa-tim-distribusi-crm',
            'headers' => ['Nama Staf', 'Email', 'Role / Jabatan', 'Total Data Dipegang', 'Hot', 'Warm', 'Cold', 'Transaksi Lunas', 'Total Omset (Rp)'],
            'sample' => ['Winda CS', 'winda@miqa.web.id', 'Marketing', 45, 12, 20, 13, 18, 25000000],
            'export' => function () use ($key): array {
                [$start, $end] = AdminDateFilter::currentRange(null, $key);
                $summary = app(\App\Services\CrmDistributionService::class)->dashboardSummary($start, $end);

                return collect($summary['team_rows'])->map(fn (array $row): array => [
                    $row['name'],
                    $row['email'],
                    $row['roles_label'],
                    $row['total_data'],
                    $row['hot_count'],
                    $row['warm_count'],
                    $row['cold_count'],
                    $row['paid_orders_count'],
                    $row['paid_revenue'],
                ])->all();
            },
            'import' => function (array $row): bool {
                throw new \InvalidArgumentException('Halaman Tim & Distribusi Data hanya mendukung Export laporan performa. Tambah anggota tim melalui menu Manajemen Pengguna.');
            },
        ];
    }

    protected static function customerSegmentation(string $key): array
    {
        return [
            'title' => 'Segmentasi Customer (RFM)',
            'filename' => 'segmentasi-customer-rfm',
            'headers' => [
                'NIM',
                'Nama Customer',
                'No WhatsApp',
                'Email',
                'PIC / CS',
                'Terakhir Belanja (Hari)',
                'Order Terakhir',
                'Jml Order Lunas',
                'Total LTV (Rp)',
                'Segmen Recency',
                'Segmen Frequency',
                'Segmen Monetary',
            ],
            'sample' => [
                'MIQA-2026-0001',
                'Ahmad Fauzi',
                '081234567890',
                'ahmad@example.com',
                'Winda CS',
                12,
                now()->subDays(12)->format('Y-m-d H:i:s'),
                4,
                1500000,
                'Aktif 0–30 Hari',
                'Loyal 4–10x',
                'Diamond > 1Jt',
            ],
            'export' => function () use ($key): array {
                [$start, $end] = AdminDateFilter::currentRange(null, $key);
                $analysis = app(\App\Services\CustomerRfmService::class)->analyze($start, $end);

                return collect($analysis['customers'])->map(fn (array $row): array => [
                    $row['nim'] ?: '-',
                    $row['name'],
                    $row['phone'] ?: '-',
                    $row['email'],
                    $row['pic_name'] ?: 'Belum Ada PIC',
                    $row['recency_days'],
                    $row['last_paid_at'] ? $row['last_paid_at']->format('Y-m-d H:i:s') : '-',
                    $row['order_count'],
                    $row['total_ltv'],
                    $row['recency_meta']['label'] ?? '-',
                    $row['frequency_meta']['label'] ?? '-',
                    $row['monetary_meta']['label'] ?? '-',
                ])->all();
            },
            'import' => function (array $row): bool {
                throw new \InvalidArgumentException('Halaman Segmentasi Customer (RFM) hanya mendukung Export hasil segmentasi. Kelola data customer di menu Customer Master Data.');
            },
        ];
    }

    protected static function users(string $key): array
    {
        return [
            'title' => 'Manajemen Pengguna',
            'filename' => 'pengguna-users',
            'headers' => ['Nama Lengkap', 'Email', 'No WhatsApp', 'Role', 'Tanggal Daftar'],
            'sample' => ['Budi Santoso', 'budi.staff@example.com', '081311223344', 'miqans', now()->format('Y-m-d H:i:s')],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(User::with('roles')->orderByDesc('id'), 'created_at', false, $key)
                ->get()
                ->map(fn (User $u): array => [
                    $u->name,
                    $u->email,
                    $u->phone,
                    $u->roles->pluck('name')->implode(', '),
                    $u->created_at?->format('Y-m-d H:i:s'),
                ])
                ->all(),
            'import' => function (array $row): bool {
                $name = trim($row['Nama Lengkap'] ?? '');
                $email = trim($row['Email'] ?? '');
                if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new \InvalidArgumentException('Nama Lengkap dan Email valid wajib diisi.');
                }
                $roleName = trim($row['Role'] ?? 'miqans');
                if (! in_array($roleName, ['miqans', 'creator', 'mentor', 'marketing', 'finance', 'protokoler', 'ketua_protokoler', 'admin_internal'], true)) {
                    $roleName = 'miqans';
                }
                Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
                $user = User::firstOrNew(['email' => $email]);
                $user->name = $name;
                if (filled($row['No WhatsApp'] ?? null)) {
                    $user->phone = trim($row['No WhatsApp']);
                }
                if (! $user->exists) {
                    $user->password = Hash::make('password123');
                }
                $user->save();
                if (! $user->hasRole($roleName)) {
                    $user->assignRole($roleName);
                }

                return true;
            },
        ];
    }

    protected static function affiliates(string $key): array
    {
        return [
            'title' => 'Affiliate & Channel Tracking',
            'filename' => 'affiliate-channel-tracking',
            'headers' => ['Nama', 'Tipe Channel', 'Kode Referral', 'Status', 'Komisi (%)', 'Email', 'No WhatsApp', 'Total Kunjungan', 'Order Lunas'],
            'sample' => ['Meta Ads Batch 10', 'Meta Ads', 'META-ADS-10', 'active', '0', 'ads@miqa.web.id', '081277889900', '120', '18'],
            'export' => function () use ($key): array {
                [$start, $end] = AdminDateFilter::currentRange(null, $key);

                $visitsMap = AffiliateVisit::query()
                    ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
                    ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
                    ->selectRaw('affiliate_profile_id, COUNT(*) as cnt')
                    ->groupBy('affiliate_profile_id')
                    ->pluck('cnt', 'affiliate_profile_id');

                $ordersMap = Order::query()
                    ->whereNotNull('affiliate_profile_id')
                    ->where('payment_status', 'paid')
                    ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
                    ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
                    ->selectRaw('affiliate_profile_id, COUNT(*) as cnt')
                    ->groupBy('affiliate_profile_id')
                    ->pluck('cnt', 'affiliate_profile_id');

                return AffiliateProfile::query()
                    ->orderByDesc('id')
                    ->get()
                    ->map(fn (AffiliateProfile $p): array => [
                        $p->name,
                        $p->channelLabel(),
                        $p->referral_code,
                        $p->status,
                        $p->commission_rate !== null ? (string) $p->commission_rate : 'Default',
                        $p->email,
                        $p->phone,
                        (int) ($visitsMap[$p->id] ?? 0),
                        (int) ($ordersMap[$p->id] ?? 0),
                    ])->all();
            },
            'import' => function (array $row): bool {
                $name = trim($row['Nama'] ?? '');
                if ($name === '') {
                    throw new \InvalidArgumentException('Nama channel/affiliate wajib diisi.');
                }
                $code = strtoupper(trim($row['Kode Referral'] ?? AffiliateProfile::generateUniqueCode($name)));
                $rawType = trim($row['Tipe Channel'] ?? 'meta_ads');
                $channelType = array_key_exists($rawType, AffiliateProfile::CHANNEL_TYPES)
                    ? $rawType
                    : (array_search($rawType, AffiliateProfile::CHANNEL_TYPES, true) ?: 'kol_manual');
                $status = in_array($row['Status'] ?? '', ['pending', 'active', 'inactive', 'rejected'], true)
                    ? $row['Status']
                    : 'active';
                $rawRate = trim((string) ($row['Komisi (%)'] ?? '0'));
                $rate = is_numeric($rawRate) ? (float) $rawRate : null;

                AffiliateProfile::updateOrCreate(
                    ['referral_code' => $code],
                    [
                        'name' => $name,
                        'channel_type' => $channelType,
                        'is_manual' => $channelType !== 'user_affiliate',
                        'status' => $status,
                        'commission_rate' => $rate,
                        'email' => filled($row['Email'] ?? null) ? trim((string) $row['Email']) : null,
                        'phone' => filled($row['No WhatsApp'] ?? null) ? trim((string) $row['No WhatsApp']) : null,
                        'approved_by' => $status === 'active' ? Auth::id() : null,
                        'approved_at' => $status === 'active' ? now() : null,
                    ]
                );

                return true;
            },
        ];
    }

    protected static function creators(string $key): array
    {
        return [
            'title' => 'Daftar Kreator & Tutor',
            'filename' => 'daftar-kreator',
            'headers' => ['Nama', 'Email', 'No WhatsApp', 'Spesialisasi', 'Status Kreator'],
            'sample' => ['Ustadz Hanif', 'hanif.creator@example.com', '081233445566', 'Public Speaking Islami', 'verified'],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(
                User::query()->where(fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('name', 'creator'))->orWhereNotNull('creator_status'))->orderByDesc('id'),
                'created_at',
                false,
                $key
            )->get()->map(fn (User $u): array => [
                $u->name,
                $u->email,
                $u->phone,
                $u->creator_specialty,
                $u->creator_status ?: 'verified',
            ])->all(),
            'import' => function (array $row): bool {
                $name = trim($row['Nama'] ?? '');
                $email = trim($row['Email'] ?? '');
                if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new \InvalidArgumentException('Nama dan Email valid wajib diisi.');
                }
                Role::firstOrCreate(['name' => 'creator', 'guard_name' => 'web']);
                $status = in_array($row['Status Kreator'] ?? '', ['pending', 'verified', 'suspended'], true) ? $row['Status Kreator'] : 'verified';
                $user = User::firstOrNew(['email' => $email]);
                $user->name = $name;
                $user->phone = filled($row['No WhatsApp'] ?? null) ? trim($row['No WhatsApp']) : $user->phone;
                $user->creator_specialty = filled($row['Spesialisasi'] ?? null) ? trim($row['Spesialisasi']) : $user->creator_specialty;
                $user->creator_status = $status;
                if (! $user->exists) {
                    $user->password = Hash::make('password123');
                }
                $user->save();
                if (! $user->hasRole('creator')) {
                    $user->assignRole('creator');
                }

                return true;
            },
        ];
    }

    protected static function affiliatePayouts(string $key): array
    {
        return [
            'title' => 'Pencairan Affiliate',
            'filename' => 'pencairan-affiliate',
            'headers' => ['Nomor Pencairan', 'Email Affiliate', 'Nominal', 'Bank', 'No Rekening', 'Atas Nama', 'Status', 'Catatan'],
            'sample' => ['WD-AFF-202612-0100', 'miqans@miqa.web.id', 150000, 'BSI', '7001234567', 'Mitra Affiliate', 'pending', ''],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(AffiliatePayout::with('user')->orderByDesc('id'), 'created_at', false, $key)
                ->get()
                ->map(fn (AffiliatePayout $p): array => [
                    $p->payout_number,
                    $p->user?->email,
                    (float) $p->amount,
                    $p->bank_name,
                    $p->bank_account_number,
                    $p->bank_account_name,
                    $p->status,
                    $p->notes,
                ])->all(),
            'import' => function (array $row): bool {
                $email = trim($row['Email Affiliate'] ?? '');
                $user = User::where('email', $email)->first();
                if (! $user) {
                    throw new \InvalidArgumentException("User Affiliate {$email} tidak ditemukan.");
                }
                $num = trim($row['Nomor Pencairan'] ?? '') ?: AffiliatePayout::generatePayoutNumber();
                $status = in_array($row['Status'] ?? '', ['pending', 'paid', 'rejected'], true) ? $row['Status'] : 'pending';

                AffiliatePayout::updateOrCreate(['payout_number' => $num], [
                    'user_id' => $user->id,
                    'amount' => max(0, (float) ($row['Nominal'] ?? 0)),
                    'bank_name' => trim($row['Bank'] ?? 'BSI') ?: 'BSI',
                    'bank_account_number' => trim($row['No Rekening'] ?? '-') ?: '-',
                    'bank_account_name' => trim($row['Atas Nama'] ?? $user->name) ?: $user->name,
                    'status' => $status,
                    'notes' => $row['Catatan'] ?? null,
                ]);

                return true;
            },
        ];
    }

    protected static function creatorPayouts(string $key): array
    {
        return [
            'title' => 'Pencairan Kreator',
            'filename' => 'pencairan-kreator',
            'headers' => ['Nomor Pencairan', 'Email Kreator', 'Nominal', 'Bank', 'No Rekening', 'Atas Nama', 'Status', 'Catatan'],
            'sample' => ['WD-KREATOR-202612-0100', 'creator@miqa.web.id', 350000, 'BSI', '7009876543', 'Kreator MIQA', 'pending', ''],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(CreatorPayout::with('creator')->orderByDesc('id'), 'created_at', false, $key)
                ->get()
                ->map(fn (CreatorPayout $p): array => [
                    $p->payout_number,
                    $p->creator?->email,
                    (float) $p->amount,
                    $p->bank_name,
                    $p->bank_account_number,
                    $p->bank_account_name,
                    $p->status,
                    $p->notes,
                ])->all(),
            'import' => function (array $row): bool {
                $email = trim($row['Email Kreator'] ?? '');
                $user = User::where('email', $email)->first();
                if (! $user) {
                    throw new \InvalidArgumentException("User Kreator {$email} tidak ditemukan.");
                }
                $num = trim($row['Nomor Pencairan'] ?? '') ?: CreatorPayout::generatePayoutNumber();
                $status = in_array($row['Status'] ?? '', ['pending', 'paid', 'rejected'], true) ? $row['Status'] : 'pending';

                CreatorPayout::updateOrCreate(['payout_number' => $num], [
                    'creator_id' => $user->id,
                    'amount' => max(0, (float) ($row['Nominal'] ?? 0)),
                    'bank_name' => trim($row['Bank'] ?? 'BSI') ?: 'BSI',
                    'bank_account_number' => trim($row['No Rekening'] ?? '-') ?: '-',
                    'bank_account_name' => trim($row['Atas Nama'] ?? $user->name) ?: $user->name,
                    'status' => $status,
                    'notes' => $row['Catatan'] ?? null,
                ]);

                return true;
            },
        ];
    }

    protected static function billingInvoices(string $key): array
    {
        return [
            'title' => 'Tagihan Biaya Pendidikan Bulanan',
            'filename' => 'tagihan-biaya-pendidikan',
            'headers' => ['Nomor Invoice', 'Email Peserta', 'Bulan Ke', 'Nominal', 'Jatuh Tempo', 'Status'],
            'sample' => ['INV-SPP-202612-0001', 'miqans@miqa.web.id', 2, 350000, now()->addDays(7)->toDateString(), 'unpaid'],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(BillingInvoice::with('user')->orderByDesc('id'), 'due_date', true, $key)
                ->get()
                ->map(fn (BillingInvoice $i): array => [
                    $i->invoice_number,
                    $i->user?->email,
                    $i->month_number,
                    (float) $i->amount,
                    $i->due_date?->format('Y-m-d'),
                    $i->status,
                ])->all(),
            'import' => function (array $row): bool {
                $invNum = trim($row['Nomor Invoice'] ?? '');
                if ($invNum === '') {
                    throw new \InvalidArgumentException('Nomor Invoice wajib diisi.');
                }
                $existing = BillingInvoice::where('invoice_number', $invNum)->first();
                $status = in_array($row['Status'] ?? '', ['unpaid', 'waiting_verification', 'paid', 'overdue', 'waived'], true)
                    ? $row['Status']
                    : 'unpaid';

                if ($existing) {
                    $existing->update([
                        'amount' => filled($row['Nominal'] ?? null) ? (float) $row['Nominal'] : $existing->amount,
                        'due_date' => filled($row['Jatuh Tempo'] ?? null) ? $row['Jatuh Tempo'] : $existing->due_date,
                        'status' => $status,
                        'paid_at' => $status === 'paid' ? ($existing->paid_at ?? now()) : $existing->paid_at,
                    ]);

                    return true;
                }

                $user = User::where('email', trim($row['Email Peserta'] ?? ''))->first();
                $enrollment = $user ? Enrollment::where('user_id', $user->id)->latest('id')->first() : null;
                if (! $user || ! $enrollment) {
                    throw new \InvalidArgumentException('Peserta atau Enrollment aktif tidak ditemukan untuk invoice baru.');
                }

                BillingInvoice::create([
                    'invoice_number' => $invNum,
                    'enrollment_id' => $enrollment->id,
                    'user_id' => $user->id,
                    'month_number' => max(1, (int) ($row['Bulan Ke'] ?? 1)),
                    'amount' => max(0, (float) ($row['Nominal'] ?? 0)),
                    'due_date' => filled($row['Jatuh Tempo'] ?? null) ? $row['Jatuh Tempo'] : today()->addDays(7)->toDateString(),
                    'status' => $status,
                    'paid_at' => $status === 'paid' ? now() : null,
                ]);

                return true;
            },
        ];
    }

    protected static function cashAccounts(string $key): array
    {
        return [
            'title' => 'Akun Kas & Bank',
            'filename' => 'akun-kas-bank',
            'headers' => ['Kode Akun', 'Nama Akun Kas', 'Nomor Rekening', 'Saldo Awal', 'Aktif'],
            'sample' => ['BSI-OPS', 'Bank BSI Operasional', '7008889990', 5000000, 'Ya'],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(CashAccount::query()->orderBy('id'), 'created_at', false, $key)
                ->get()
                ->map(fn (CashAccount $a): array => [$a->code, $a->name, $a->account_number, (float) $a->opening_balance, $a->is_active ? 'Ya' : 'Tidak'])
                ->all(),
            'import' => function (array $row): bool {
                $code = strtoupper(trim($row['Kode Akun'] ?? ''));
                $name = trim($row['Nama Akun Kas'] ?? '');
                if ($code === '' || $name === '') {
                    throw new \InvalidArgumentException('Kode Akun dan Nama Akun Kas wajib diisi.');
                }
                CashAccount::updateOrCreate(['code' => $code], [
                    'name' => $name,
                    'account_number' => filled($row['Nomor Rekening'] ?? null) ? trim($row['Nomor Rekening']) : null,
                    'opening_balance' => (float) ($row['Saldo Awal'] ?? 0),
                    'is_active' => self::boolVal($row['Aktif'] ?? '1', true),
                ]);

                return true;
            },
        ];
    }

    protected static function cashTransactions(string $key): array
    {
        return [
            'title' => 'Buku Kas & Arus Kas',
            'filename' => 'buku-kas',
            'headers' => ['Tanggal', 'Kode Akun Kas', 'Kategori Keuangan', 'Tipe', 'Nominal', 'Deskripsi'],
            'sample' => [today()->toDateString(), 'KAS-UTAMA', 'Biaya Operasional', 'expense', 150000, 'Pembelian perlengkapan studio'],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(CashTransaction::with(['cashAccount', 'category'])->orderByDesc('transaction_date'), 'transaction_date', true, $key)
                ->get()
                ->map(fn (CashTransaction $t): array => [
                    $t->transaction_date?->format('Y-m-d'),
                    $t->cashAccount?->code,
                    $t->category?->name,
                    $t->type,
                    (float) $t->amount,
                    $t->description,
                ])->all(),
            'import' => function (array $row): bool {
                $amount = (float) ($row['Nominal'] ?? 0);
                $desc = trim($row['Deskripsi'] ?? '');
                if ($amount <= 0 || $desc === '') {
                    throw new \InvalidArgumentException('Nominal (>0) dan Deskripsi wajib diisi.');
                }
                $type = strtolower(trim($row['Tipe'] ?? 'income')) === 'expense' ? 'expense' : 'income';
                $ledger = app(FinanceLedgerService::class);
                $accCode = trim($row['Kode Akun Kas'] ?? '');
                $account = $accCode !== '' ? CashAccount::where('code', $accCode)->first() : null;
                $account ??= $ledger->defaultCashAccount();

                $catName = trim($row['Kategori Keuangan'] ?? ($type === 'expense' ? 'Pengeluaran Umum' : 'Pemasukan Umum'));
                $category = $ledger->resolveCategory(Str::slug($catName), $catName, $type);

                CashTransaction::create([
                    'transaction_date' => filled($row['Tanggal'] ?? null) ? $row['Tanggal'] : today()->toDateString(),
                    'cash_account_id' => $account->id,
                    'financial_category_id' => $category->id,
                    'type' => $type,
                    'amount' => $amount,
                    'description' => $desc,
                    'created_by' => Auth::id(),
                ]);

                return true;
            },
        ];
    }

    protected static function financialReport(string $key): array
    {
        return [
            'title' => 'Laporan Laba Rugi',
            'filename' => 'laporan-laba-rugi',
            'headers' => ['Tanggal', 'Kode Akun Kas', 'Kategori Keuangan', 'Tipe', 'Nominal', 'Deskripsi'],
            'sample' => [today()->toDateString(), 'KAS-UTAMA', 'Pemasukan Kelas', 'income', 500000, 'Pemasukan manual laporan'],
            'export' => self::cashTransactions($key)['export'],
            'import' => self::cashTransactions($key)['import'],
        ];
    }

    protected static function contentPlans(string $key): array
    {
        return [
            'title' => 'Content Planner',
            'filename' => 'content-planner',
            'headers' => ['Judul Konten', 'Platform', 'Tanggal Tayang', 'Status', 'Brief', 'Link Aset'],
            'sample' => ['Reels Tips Public Speaking', 'instagram', today()->addDays(2)->toDateString(), 'draft', 'Hook 3 detik pertama', ''],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(ContentPlan::query()->orderByDesc('scheduled_date'), 'scheduled_date', true, $key)
                ->get()
                ->map(fn (ContentPlan $p): array => [
                    $p->title,
                    $p->platform,
                    $p->scheduled_date?->format('Y-m-d'),
                    $p->status,
                    $p->brief,
                    $p->asset_url,
                ])->all(),
            'import' => function (array $row): bool {
                $title = trim($row['Judul Konten'] ?? '');
                if ($title === '') {
                    throw new \InvalidArgumentException('Judul Konten wajib diisi.');
                }
                $platform = strtolower(trim($row['Platform'] ?? 'instagram'));
                if (! in_array($platform, ['instagram', 'tiktok', 'youtube', 'threads', 'website'], true)) {
                    $platform = 'instagram';
                }
                $status = strtolower(trim($row['Status'] ?? 'draft'));
                if (! in_array($status, ['draft', 'in_production', 'review', 'approved', 'published'], true)) {
                    $status = 'draft';
                }

                ContentPlan::create([
                    'title' => $title,
                    'platform' => $platform,
                    'scheduled_date' => filled($row['Tanggal Tayang'] ?? null) ? $row['Tanggal Tayang'] : today()->toDateString(),
                    'status' => $status,
                    'brief' => $row['Brief'] ?? null,
                    'asset_url' => $row['Link Aset'] ?? null,
                    'pic_id' => Auth::id(),
                ]);

                return true;
            },
        ];
    }

    protected static function pushCampaigns(string $key): array
    {
        return [
            'title' => 'Riwayat Push Notification',
            'filename' => 'push-notification-campaigns',
            'headers' => ['Judul Campaign', 'Kategori', 'Target Audiens', 'Judul Pesan', 'Isi Pesan', 'Terkirim', 'Dibaca', 'Diklik', 'Waktu Kirim'],
            'sample' => ['Promo Kelas Baru', 'promo_marketing', 'all_intensive', 'Diskon Spesial MIQANS', 'Halo {nama}, cek promo hari ini!', 0, 0, 0, now()->format('Y-m-d H:i:s')],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(NotificationCampaign::query()->orderByDesc('sent_at'), 'sent_at', false, $key)
                ->get()
                ->map(fn (NotificationCampaign $c): array => [
                    $c->title,
                    $c->category,
                    $c->audience_type,
                    $c->message_title,
                    $c->message_body,
                    (int) $c->sent_count,
                    (int) $c->read_count,
                    (int) $c->click_count,
                    $c->sent_at?->format('Y-m-d H:i:s'),
                ])->all(),
            'import' => function (array $row): bool {
                $title = trim($row['Judul Campaign'] ?? '');
                $msgTitle = trim($row['Judul Pesan'] ?? $title);
                if ($title === '') {
                    throw new \InvalidArgumentException('Judul Campaign wajib diisi.');
                }

                NotificationCampaign::create([
                    'title' => $title,
                    'category' => $row['Kategori'] ?? 'general',
                    'audience_type' => $row['Target Audiens'] ?? 'all_intensive',
                    'message_title' => $msgTitle,
                    'message_body' => $row['Isi Pesan'] ?? $msgTitle,
                    'channels' => ['in_app'],
                    'created_by' => Auth::id(),
                    'sent_at' => now(),
                ]);

                return true;
            },
        ];
    }

    protected static function mentors(string $key): array
    {
        return [
            'title' => 'Data Mentor & Coach',
            'filename' => 'data-mentor',
            'headers' => ['Nama Mentor', 'Email', 'No WhatsApp', 'Keahlian', 'Bio', 'Aktif'],
            'sample' => ['Coach Syarief', 'coach.syarief@example.com', '081200112233', 'Public Speaking', 'Mentor utama MIQA', 'Ya'],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(MentorProfile::with('user')->orderByDesc('id'), 'created_at', false, $key)
                ->get()
                ->map(fn (MentorProfile $m): array => [
                    $m->user?->name,
                    $m->user?->email,
                    $m->user?->phone,
                    $m->specialty,
                    $m->bio,
                    $m->is_active ? 'Ya' : 'Tidak',
                ])->all(),
            'import' => function (array $row): bool {
                $name = trim($row['Nama Mentor'] ?? '');
                $email = trim($row['Email'] ?? '');
                if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new \InvalidArgumentException('Nama Mentor dan Email valid wajib diisi.');
                }
                Role::firstOrCreate(['name' => 'mentor', 'guard_name' => 'web']);
                $user = User::firstOrNew(['email' => $email]);
                $user->name = $name;
                $user->phone = filled($row['No WhatsApp'] ?? null) ? trim($row['No WhatsApp']) : $user->phone;
                if (! $user->exists) {
                    $user->password = Hash::make('password123');
                }
                $user->save();
                if (! $user->hasRole('mentor')) {
                    $user->assignRole('mentor');
                }
                MentorProfile::updateOrCreate(['user_id' => $user->id], [
                    'specialty' => $row['Keahlian'] ?? null,
                    'bio' => $row['Bio'] ?? null,
                    'is_active' => self::boolVal($row['Aktif'] ?? '1', true),
                ]);

                return true;
            },
        ];
    }

    protected static function enrollments(string $key): array
    {
        return [
            'title' => 'Rekap Kepesertaan MIQANS',
            'filename' => 'kepesertaan-enrollments',
            'headers' => ['Email Peserta', 'Nama Peserta', 'Slug Produk', 'Kode Batch', 'Status', 'Tanggal Daftar'],
            'sample' => ['miqans@miqa.web.id', 'Peserta MIQANS', 'miqa-intensive-full-stack', 'BATCH-9', 'active', today()->toDateString()],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(Enrollment::with(['user', 'product', 'batch'])->orderByDesc('id'), 'created_at', false, $key)
                ->get()
                ->map(fn (Enrollment $e): array => [
                    $e->user?->email,
                    $e->user?->name,
                    $e->product?->slug,
                    $e->batch?->code,
                    $e->status,
                    $e->created_at?->format('Y-m-d'),
                ])->all(),
            'import' => function (array $row): bool {
                $user = User::where('email', trim($row['Email Peserta'] ?? ''))->first();
                $product = Product::where('slug', trim($row['Slug Produk'] ?? ''))->first();
                if (! $user || ! $product) {
                    throw new \InvalidArgumentException('Email Peserta atau Slug Produk tidak ditemukan.');
                }
                $batch = filled($row['Kode Batch'] ?? null) ? Batch::where('code', trim($row['Kode Batch']))->first() : null;
                $status = in_array($row['Status'] ?? '', ['active', 'completed', 'graduated', 'dropped'], true) ? $row['Status'] : 'active';

                Enrollment::updateOrCreate(
                    ['user_id' => $user->id, 'product_id' => $product->id, 'batch_id' => $batch?->id],
                    ['status' => $status]
                );

                return true;
            },
        ];
    }

    protected static function learningSessions(string $key): array
    {
        return [
            'title' => 'Sesi & Materi Belajar',
            'filename' => 'sesi-belajar',
            'headers' => ['Judul Sesi', 'Kode Batch', 'Pertemuan Ke', 'Jadwal Sesi'],
            'sample' => ['Pertemuan 1: Orientasi & Mindset', 'BATCH-9', 1, now()->addDays(1)->format('Y-m-d H:i:s')],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(
                LearningSession::with('batch')->whereHas('product', fn ($q) => $q->where('type', 'batch_class'))->orderByDesc('scheduled_at'),
                'scheduled_at',
                false,
                $key
            )->get()->map(fn (LearningSession $s): array => [
                $s->title,
                $s->batch?->code,
                $s->meeting_number,
                $s->scheduled_at?->format('Y-m-d H:i:s'),
            ])->all(),
            'import' => function (array $row): bool {
                $title = trim($row['Judul Sesi'] ?? '');
                if ($title === '') {
                    throw new \InvalidArgumentException('Judul Sesi wajib diisi.');
                }
                $batch = filled($row['Kode Batch'] ?? null)
                    ? Batch::where('code', trim($row['Kode Batch']))->first()
                    : Batch::latest('id')->first();
                if (! $batch) {
                    throw new \InvalidArgumentException('Batch tidak ditemukan.');
                }

                LearningSession::create([
                    'product_id' => $batch->product_id,
                    'batch_id' => $batch->id,
                    'title' => $title,
                    'meeting_number' => max(1, (int) ($row['Pertemuan Ke'] ?? 1)),
                    'scheduled_at' => filled($row['Jadwal Sesi'] ?? null) ? $row['Jadwal Sesi'] : now()->addDay(),
                ]);

                return true;
            },
        ];
    }

    protected static function exams(string $key): array
    {
        return [
            'title' => 'Ujian & Penilaian',
            'filename' => 'ujian-penilaian',
            'headers' => ['Judul Ujian', 'Kode Batch', 'Tipe', 'Dipublikasikan'],
            'sample' => ['Tugas Evaluasi Modul 1', 'BATCH-9', 'assignment', 'Ya'],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(
                Exam::with('batch')->whereHas('product', fn ($q) => $q->where('type', 'batch_class'))->orderByDesc('id'),
                'created_at',
                false,
                $key
            )->get()->map(fn (Exam $e): array => [
                $e->title,
                $e->batch?->code,
                $e->type,
                $e->is_published ? 'Ya' : 'Tidak',
            ])->all(),
            'import' => function (array $row): bool {
                $title = trim($row['Judul Ujian'] ?? '');
                if ($title === '') {
                    throw new \InvalidArgumentException('Judul Ujian wajib diisi.');
                }
                $batch = filled($row['Kode Batch'] ?? null)
                    ? Batch::where('code', trim($row['Kode Batch']))->first()
                    : Batch::latest('id')->first();
                if (! $batch) {
                    throw new \InvalidArgumentException('Batch tidak ditemukan.');
                }
                $type = in_array($row['Tipe'] ?? '', ['assignment', 'quiz', 'offline'], true) ? $row['Tipe'] : 'assignment';

                Exam::create([
                    'product_id' => $batch->product_id,
                    'batch_id' => $batch->id,
                    'title' => $title,
                    'type' => $type,
                    'is_published' => self::boolVal($row['Dipublikasikan'] ?? '1', true),
                    'created_by' => Auth::id() ?? User::value('id'),
                ]);

                return true;
            },
        ];
    }

    protected static function announcements(string $key): array
    {
        return [
            'title' => 'Pengumuman Akademik',
            'filename' => 'pengumuman',
            'headers' => ['Judul Pengumuman', 'Kategori', 'Isi Pengumuman', 'Sematkan'],
            'sample' => ['Info Libur Nasional', 'akademik', 'Kelas diliburkan sehari dan diganti pekan depan.', 'Tidak'],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(Announcement::query()->orderByDesc('id'), 'created_at', false, $key)
                ->get()
                ->map(fn (Announcement $a): array => [$a->title, $a->category, strip_tags((string) $a->content), $a->is_pinned ? 'Ya' : 'Tidak'])
                ->all(),
            'import' => function (array $row): bool {
                $title = trim($row['Judul Pengumuman'] ?? '');
                if ($title === '') {
                    throw new \InvalidArgumentException('Judul Pengumuman wajib diisi.');
                }
                Announcement::create([
                    'title' => $title,
                    'category' => trim($row['Kategori'] ?? 'umum') ?: 'umum',
                    'content' => trim($row['Isi Pengumuman'] ?? $title) ?: $title,
                    'is_pinned' => self::boolVal($row['Sematkan'] ?? '0', false),
                    'is_published' => true,
                    'published_at' => now(),
                    'created_by' => Auth::id(),
                ]);

                return true;
            },
        ];
    }

    protected static function certificates(string $key): array
    {
        return [
            'title' => 'E-Sertifikat & Kelulusan',
            'filename' => 'e-sertifikat',
            'headers' => ['Nomor Sertifikat', 'Email Peserta', 'Nama Peserta', 'Program', 'Predikat', 'Tanggal Terbit'],
            'sample' => ['CERT-MIQA-B9-2026-0001', 'miqans@miqa.web.id', 'Peserta MIQANS', 'Intensive Full Stack', 'Mumtaz', today()->toDateString()],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(
                Certificate::with(['user', 'product'])->whereHas('product', fn ($q) => $q->where('type', 'batch_class'))->orderByDesc('issued_at'),
                'issued_at',
                false,
                $key
            )->get()->map(fn (Certificate $c): array => [
                $c->certificate_number,
                $c->user?->email,
                $c->user?->name,
                $c->product?->name,
                $c->predicate,
                $c->issued_at?->format('Y-m-d'),
            ])->all(),
            'import' => function (array $row): bool {
                $num = trim($row['Nomor Sertifikat'] ?? '');
                if ($num === '') {
                    throw new \InvalidArgumentException('Nomor Sertifikat wajib diisi.');
                }
                $cert = Certificate::where('certificate_number', $num)->first();
                if ($cert) {
                    $cert->update(['predicate' => trim($row['Predikat'] ?? $cert->predicate)]);

                    return true;
                }
                throw new \InvalidArgumentException("Sertifikat {$num} tidak ditemukan untuk diperbarui.");
            },
        ];
    }

    protected static function alumniProfiles(string $key): array
    {
        return [
            'title' => 'Database Alumni',
            'filename' => 'database-alumni',
            'headers' => ['Email Alumni', 'Nama Alumni', 'Angkatan Lulus', 'Kota', 'Profesi', 'Tampil Direktori'],
            'sample' => ['alumni@miqa.web.id', 'Alumni MIQA', 'Batch 8', 'Bandung', 'Entrepreneur', 'Ya'],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(AlumniProfile::with('user')->orderByDesc('id'), 'created_at', false, $key)
                ->get()
                ->map(fn (AlumniProfile $a): array => [
                    $a->user?->email,
                    $a->user?->name,
                    $a->graduation_batch,
                    $a->city,
                    $a->occupation,
                    $a->is_directory_visible ? 'Ya' : 'Tidak',
                ])->all(),
            'import' => function (array $row): bool {
                $email = trim($row['Email Alumni'] ?? '');
                if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new \InvalidArgumentException('Email Alumni tidak valid.');
                }
                $user = User::firstOrNew(['email' => $email]);
                if (! $user->exists) {
                    Role::firstOrCreate(['name' => 'miqans', 'guard_name' => 'web']);
                    $user->name = trim($row['Nama Alumni'] ?? $email) ?: $email;
                    $user->password = Hash::make('password123');
                    $user->is_alumni = true;
                    $user->save();
                    $user->assignRole('miqans');
                }
                AlumniProfile::updateOrCreate(['user_id' => $user->id], [
                    'graduation_batch' => $row['Angkatan Lulus'] ?? 'Batch Alumni',
                    'city' => $row['Kota'] ?? null,
                    'occupation' => $row['Profesi'] ?? null,
                    'is_directory_visible' => self::boolVal($row['Tampil Direktori'] ?? '1', true),
                ]);

                return true;
            },
        ];
    }

    protected static function communityGroups(string $key): array
    {
        return [
            'title' => 'Grup Komunitas',
            'filename' => 'grup-komunitas',
            'headers' => ['Nama Grup', 'Slug', 'Tipe', 'Deskripsi', 'Aktif'],
            'sample' => ['Diskusi Public Speaking', 'diskusi-public-speaking', 'general', 'Ruang diskusi harian MIQANS', 'Ya'],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(CommunityGroup::query()->orderBy('id'), 'created_at', false, $key)
                ->get()
                ->map(fn (CommunityGroup $g): array => [$g->name, $g->slug, $g->type, $g->description, $g->is_active ? 'Ya' : 'Tidak'])
                ->all(),
            'import' => function (array $row): bool {
                $name = trim($row['Nama Grup'] ?? '');
                if ($name === '') {
                    throw new \InvalidArgumentException('Nama Grup wajib diisi.');
                }
                $slug = Str::slug(filled($row['Slug'] ?? null) ? $row['Slug'] : $name);
                CommunityGroup::updateOrCreate(['slug' => $slug], [
                    'name' => $name,
                    'type' => in_array($row['Tipe'] ?? '', ['general', 'batch', 'alumni'], true) ? $row['Tipe'] : 'general',
                    'description' => $row['Deskripsi'] ?? null,
                    'is_active' => self::boolVal($row['Aktif'] ?? '1', true),
                ]);

                return true;
            },
        ];
    }

    protected static function attendanceQuality(string $key): array
    {
        return [
            'title' => 'Kualitas Absensi MIQANS',
            'filename' => 'kualitas-absensi',
            'headers' => ['Email Peserta', 'Nama Peserta', 'Judul Sesi', 'Status Kehadiran', 'Catatan', 'Waktu Absen'],
            'sample' => ['miqans@miqa.web.id', 'Peserta MIQANS', 'Pertemuan 1', 'hadir', 'Tepat waktu', now()->format('Y-m-d H:i:s')],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(Attendance::with(['user', 'session'])->orderByDesc('id'), 'created_at', false, $key)
                ->get()
                ->map(fn (Attendance $a): array => [
                    $a->user?->email,
                    $a->user?->name,
                    $a->session?->title,
                    $a->status,
                    $a->notes,
                    $a->checked_in_at?->format('Y-m-d H:i:s'),
                ])->all(),
            'import' => function (array $row): bool {
                $user = User::where('email', trim($row['Email Peserta'] ?? ''))->first();
                $session = LearningSession::where('title', trim($row['Judul Sesi'] ?? ''))->first() ?? LearningSession::latest('id')->first();
                if (! $user || ! $session) {
                    throw new \InvalidArgumentException('Peserta atau Sesi Belajar tidak ditemukan.');
                }
                $status = in_array($row['Status Kehadiran'] ?? '', ['hadir', 'izin', 'sakit', 'alpha'], true) ? $row['Status Kehadiran'] : 'hadir';
                Attendance::updateOrCreate(
                    ['learning_session_id' => $session->id, 'learning_material_id' => null, 'user_id' => $user->id],
                    ['status' => $status, 'notes' => $row['Catatan'] ?? null, 'checked_in_at' => now()]
                );

                return true;
            },
        ];
    }

    protected static function stockMovements(string $key): array
    {
        return [
            'title' => 'Inventaris & Mutasi Stok',
            'filename' => 'mutasi-stok',
            'headers' => ['Slug Produk', 'Nama Produk', 'Tipe Mutasi', 'Jumlah', 'Catatan', 'Waktu'],
            'sample' => ['kaos-eksklusif-miqans', 'Kaos Eksklusif MIQANS', 'in', 25, 'Restock gudang', now()->format('Y-m-d H:i:s')],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(StockMovement::with('product')->orderByDesc('id'), 'created_at', false, $key)
                ->get()
                ->map(fn (StockMovement $m): array => [
                    $m->product?->slug,
                    $m->product?->name,
                    $m->type,
                    (int) $m->quantity,
                    $m->notes,
                    $m->created_at?->format('Y-m-d H:i:s'),
                ])->all(),
            'import' => function (array $row): bool {
                $product = Product::where('slug', trim($row['Slug Produk'] ?? ''))->first();
                if (! $product) {
                    throw new \InvalidArgumentException('Slug Produk tidak ditemukan.');
                }
                $qty = (int) ($row['Jumlah'] ?? 0);
                if ($qty <= 0) {
                    throw new \InvalidArgumentException('Jumlah harus > 0.');
                }
                StockMovement::create([
                    'product_id' => $product->id,
                    'type' => strtolower(trim($row['Tipe Mutasi'] ?? 'in')) === 'out' ? 'out' : 'in',
                    'quantity' => $qty,
                    'notes' => $row['Catatan'] ?? 'Import stok admin',
                    'created_by' => Auth::id(),
                ]);

                return true;
            },
        ];
    }

    protected static function staffProfiles(string $key): array
    {
        return [
            'title' => 'Data Staff & HRD',
            'filename' => 'data-staff-hrd',
            'headers' => ['Email Staff', 'Nama Staff', 'Divisi', 'Jabatan', 'Tanggal Bergabung'],
            'sample' => ['staff.ga@example.com', 'Rina Operasional', 'GA & Operasional', 'Staff GA', today()->toDateString()],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(StaffProfile::with('user')->orderByDesc('id'), 'created_at', false, $key)
                ->get()
                ->map(fn (StaffProfile $s): array => [
                    $s->user?->email,
                    $s->user?->name,
                    $s->division,
                    $s->position,
                    $s->joined_at?->format('Y-m-d'),
                ])->all(),
            'import' => function (array $row): bool {
                $email = trim($row['Email Staff'] ?? '');
                $name = trim($row['Nama Staff'] ?? '');
                if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new \InvalidArgumentException('Nama Staff dan Email valid wajib diisi.');
                }
                $user = User::firstOrNew(['email' => $email]);
                $user->name = $name;
                if (! $user->exists) {
                    $user->password = Hash::make('password123');
                }
                $user->save();
                StaffProfile::updateOrCreate(['user_id' => $user->id], [
                    'division' => trim($row['Divisi'] ?? 'Operasional') ?: 'Operasional',
                    'position' => trim($row['Jabatan'] ?? 'Staff') ?: 'Staff',
                    'joined_at' => filled($row['Tanggal Bergabung'] ?? null) ? $row['Tanggal Bergabung'] : today()->toDateString(),
                ]);

                return true;
            },
        ];
    }

    protected static function notificationLogs(string $key): array
    {
        return [
            'title' => 'Log Notifikasi Sistem',
            'filename' => 'log-notifikasi',
            'headers' => ['Email Penerima', 'Channel', 'Subjek', 'Status', 'Waktu'],
            'sample' => ['miqans@miqa.web.id', 'email', 'Pengingat Tagihan Biaya Pendidikan', 'sent', now()->format('Y-m-d H:i:s')],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(NotificationLog::with('user')->orderByDesc('id'), 'created_at', false, $key)
                ->get()
                ->map(fn (NotificationLog $n): array => [
                    $n->recipient ?? $n->user?->email,
                    $n->channel,
                    $n->subject,
                    $n->status,
                    $n->created_at?->format('Y-m-d H:i:s'),
                ])->all(),
            'import' => function (array $row): bool {
                $subj = trim($row['Subjek'] ?? '');
                if ($subj === '') {
                    throw new \InvalidArgumentException('Subjek wajib diisi.');
                }
                NotificationLog::create([
                    'recipient' => trim($row['Email Penerima'] ?? '-'),
                    'channel' => trim($row['Channel'] ?? 'in_app'),
                    'subject' => $subj,
                    'status' => trim($row['Status'] ?? 'sent'),
                ]);

                return true;
            },
        ];
    }

    protected static function cmsPages(string $key): array
    {
        return [
            'title' => 'Halaman CMS',
            'filename' => 'halaman-cms',
            'headers' => ['Judul Halaman', 'Slug', 'Terbit', 'Meta Description'],
            'sample' => ['Promo Spesial Akhir Tahun', 'promo-akhir-tahun', 'Ya', 'Halaman promo resmi My MIQANS'],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(Page::query()->orderByDesc('updated_at'), 'updated_at', false, $key)
                ->get()
                ->map(fn (Page $p): array => [$p->title, $p->slug, $p->is_published ? 'Ya' : 'Tidak', $p->meta_description])
                ->all(),
            'import' => function (array $row): bool {
                $title = trim($row['Judul Halaman'] ?? '');
                if ($title === '') {
                    throw new \InvalidArgumentException('Judul Halaman wajib diisi.');
                }
                $slug = Str::slug(filled($row['Slug'] ?? null) ? $row['Slug'] : $title);
                Page::updateOrCreate(['slug' => $slug], [
                    'title' => $title,
                    'is_published' => self::boolVal($row['Terbit'] ?? '1', true),
                    'meta_description' => $row['Meta Description'] ?? null,
                ]);

                return true;
            },
        ];
    }

    protected static function paymentGateways(string $key): array
    {
        return [
            'title' => 'Payment Gateway',
            'filename' => 'payment-gateways',
            'headers' => ['Kode Gateway', 'Nama Gateway', 'Aktif'],
            'sample' => ['manual', 'Transfer Manual & QRIS Statis', 'Ya'],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(PaymentGateway::query()->orderBy('id'), 'created_at', false, $key)
                ->get()
                ->map(fn (PaymentGateway $g): array => [$g->code, $g->name, $g->is_active ? 'Ya' : 'Tidak'])
                ->all(),
            'import' => function (array $row): bool {
                $code = trim($row['Kode Gateway'] ?? '');
                $gw = PaymentGateway::where('code', $code)->first();
                if (! $gw) {
                    throw new \InvalidArgumentException("Gateway {$code} tidak ditemukan.");
                }
                $gw->update([
                    'name' => filled($row['Nama Gateway'] ?? null) ? trim($row['Nama Gateway']) : $gw->name,
                    'is_active' => self::boolVal($row['Aktif'] ?? '1', true),
                ]);

                return true;
            },
        ];
    }

    protected static function trackingPixels(string $key): array
    {
        return [
            'title' => 'Tracking Pixel',
            'filename' => 'tracking-pixels',
            'headers' => ['Nama Pixel', 'Platform', 'Pixel ID', 'Aktif'],
            'sample' => ['Meta Pixel Utama', 'meta_pixel', '123456789012345', 'Ya'],
            'export' => fn (): array => AdminDateFilter::applyCurrentToQuery(TrackingPixel::query()->orderBy('id'), 'created_at', false, $key)
                ->get()
                ->map(fn (TrackingPixel $p): array => [$p->name, $p->platform, $p->pixel_id, $p->is_active ? 'Ya' : 'Tidak'])
                ->all(),
            'import' => function (array $row): bool {
                $name = trim($row['Nama Pixel'] ?? '');
                if ($name === '') {
                    throw new \InvalidArgumentException('Nama Pixel wajib diisi.');
                }
                TrackingPixel::updateOrCreate(['name' => $name], [
                    'platform' => trim($row['Platform'] ?? 'meta_pixel') ?: 'meta_pixel',
                    'pixel_id' => $row['Pixel ID'] ?? null,
                    'is_active' => self::boolVal($row['Aktif'] ?? '1', true),
                ]);

                return true;
            },
        ];
    }
}

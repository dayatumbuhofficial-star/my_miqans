<?php

namespace App\Filament\Miqans\Pages;

use App\Models\CreatorEarning;
use App\Models\CreatorPayout;
use App\Models\LearningMaterial;
use App\Models\LearningSession;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\CreatorMarketplaceService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\WithFileUploads;
use UnitEnum;

class CreatorStudioPage extends Page
{
    use WithFileUploads;

    protected static ?string $slug = 'creator-studio';

    protected static string|UnitEnum|null $navigationGroup = 'Akademi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $navigationLabel = 'Creator Studio';

    protected static ?string $title = 'Creator Studio — Jual Kelas di MIQANS';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.miqans.pages.creator-studio-page';

    public string $activeTab = 'courses';

    // Course Builder State
    public bool $showBuilder = false;

    public ?int $editingProductId = null;

    public string $course_name = '';

    public string $course_type = 'digital_product';

    public ?int $course_category_id = null;

    public $course_price = 150000;

    public string $course_description = '';

    public $course_thumbnail = null;

    public ?string $existing_thumbnail = null;

    /**
     * @var array<int, array{id: ?int, title: string, description: string, materials: array<int, array{id: ?int, title: string, type: string, content_url: string, body: string}>}>
     */
    public array $modules = [];

    // Payout Bank State
    public string $bank_name = '';

    public string $bank_account_number = '';

    public string $bank_account_name = '';

    public static function canAccess(): bool
    {
        return Auth::check();
    }

    public function mount(): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $this->bank_name = (string) ($user->bank_name ?? '');
        $this->bank_account_number = (string) ($user->bank_account_number ?? '');
        $this->bank_account_name = (string) ($user->bank_account_name ?? '');
    }

    public function startNewCourse(): void
    {
        $this->resetValidation();
        $this->editingProductId = null;
        $this->course_name = '';
        $this->course_type = 'digital_product';
        $this->course_category_id = null;
        $this->course_price = 150000;
        $this->course_description = '';
        $this->course_thumbnail = null;
        $this->existing_thumbnail = null;
        $this->modules = [
            [
                'id' => null,
                'title' => 'Modul 1: Pengenalan & Fondasi',
                'description' => '',
                'materials' => [
                    [
                        'id' => null,
                        'title' => 'Materi 1.1: Pembukaan Kelas',
                        'type' => 'video',
                        'video_source' => 'url',
                        'content_url' => '',
                        'video_embed_code' => '',
                        'body' => '',
                    ],
                ],
            ],
        ];
        $this->activeTab = 'courses';
        $this->showBuilder = true;
    }

    public function editCourse(int $productId): void
    {
        $product = Product::with(['learningSessions.materials'])->findOrFail($productId);

        if ((int) $product->creator_id !== (int) Auth::id()) {
            abort(403, 'Anda hanya dapat mengedit kelas milik Anda sendiri.');
        }

        $this->resetValidation();
        $this->editingProductId = $product->id;
        $this->course_name = (string) $product->name;
        $this->course_type = in_array($product->type, ['digital_product', 'short_class'], true)
            ? $product->type
            : 'digital_product';
        $this->course_category_id = $product->product_category_id ? (int) $product->product_category_id : null;
        $this->course_price = (float) $product->price;
        $this->course_description = (string) ($product->description ?? '');
        $this->course_thumbnail = null;
        $this->existing_thumbnail = $product->thumbnail;

        $this->modules = $product->learningSessions
            ->sortBy('meeting_number')
            ->values()
            ->map(function (LearningSession $session): array {
                return [
                    'id' => $session->id,
                    'title' => (string) $session->title,
                    'description' => (string) ($session->description ?? ''),
                    'materials' => $session->materials
                        ->sortBy('sort_order')
                        ->values()
                        ->map(fn (LearningMaterial $mat): array => [
                            'id' => $mat->id,
                            'title' => (string) $mat->title,
                            'type' => (string) ($mat->type ?? 'video'),
                            'video_source' => (string) ($mat->video_source ?? 'url'),
                            'content_url' => (string) ($mat->content_url ?? ''),
                            'video_embed_code' => (string) ($mat->video_embed_code ?? ''),
                            'body' => (string) ($mat->body ?? ''),
                        ])
                        ->all(),
                ];
            })
            ->all();

        if (empty($this->modules)) {
            $this->addModule();
        }

        $this->activeTab = 'courses';
        $this->showBuilder = true;
    }

    public function cancelBuilder(): void
    {
        $this->showBuilder = false;
        $this->editingProductId = null;
        $this->resetValidation();
    }

    public function addModule(): void
    {
        $next = count($this->modules) + 1;
        $this->modules[] = [
            'id' => null,
            'title' => "Modul {$next}: Topik Baru",
            'description' => '',
            'materials' => [
                [
                    'id' => null,
                    'title' => "Materi {$next}.1",
                    'type' => 'video',
                    'video_source' => 'url',
                    'content_url' => '',
                    'video_embed_code' => '',
                    'body' => '',
                ],
            ],
        ];
    }

    public function removeModule(int $moduleIndex): void
    {
        if (isset($this->modules[$moduleIndex])) {
            unset($this->modules[$moduleIndex]);
            $this->modules = array_values($this->modules);
        }
    }

    public function addMaterial(int $moduleIndex): void
    {
        if (! isset($this->modules[$moduleIndex])) {
            return;
        }

        $mNum = $moduleIndex + 1;
        $nextMat = count($this->modules[$moduleIndex]['materials']) + 1;

        $this->modules[$moduleIndex]['materials'][] = [
            'id' => null,
            'title' => "Materi {$mNum}.{$nextMat}",
            'type' => 'video',
            'video_source' => 'url',
            'content_url' => '',
            'video_embed_code' => '',
            'body' => '',
        ];
    }

    public function removeMaterial(int $moduleIndex, int $materialIndex): void
    {
        if (isset($this->modules[$moduleIndex]['materials'][$materialIndex])) {
            unset($this->modules[$moduleIndex]['materials'][$materialIndex]);
            $this->modules[$moduleIndex]['materials'] = array_values($this->modules[$moduleIndex]['materials']);
        }
    }

    public function saveDraft(): void
    {
        $this->persistCourse('draft');
    }

    public function submitForReview(): void
    {
        $this->persistCourse('pending_review');
    }

    protected function persistCourse(string $targetStatus): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $rules = [
            'course_name' => ['required', 'string', 'min:5', 'max:255'],
            'course_type' => ['required', 'in:digital_product,short_class'],
            'course_category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
            'course_price' => ['required', 'numeric', 'min:0'],
            'course_description' => ['required', 'string', 'min:10'],
            'course_thumbnail' => ['nullable', 'image', 'max:4096'],
            'modules' => [$targetStatus === 'pending_review' ? 'required' : 'nullable', 'array', $targetStatus === 'pending_review' ? 'min:1' : 'min:0'],
            'modules.*.title' => ['required', 'string', 'max:255'],
            'modules.*.description' => ['nullable', 'string', 'max:1000'],
            'modules.*.materials' => ['nullable', 'array'],
            'modules.*.materials.*.title' => ['required', 'string', 'max:255'],
            'modules.*.materials.*.type' => ['required', 'in:video,pdf,link,text'],
            'modules.*.materials.*.video_source' => ['nullable', 'in:url,upload,embed'],
            'modules.*.materials.*.content_url' => ['nullable', 'string', 'max:1000'],
            'modules.*.materials.*.video_embed_code' => ['nullable', 'string', 'max:10000'],
            'modules.*.materials.*.body' => ['nullable', 'string'],
        ];

        $validated = $this->validate($rules);

        if ($this->editingProductId) {
            $existing = Product::findOrFail($this->editingProductId);
            if ((int) $existing->creator_id !== (int) $user->id) {
                abort(403, 'Anda hanya dapat mengedit kelas milik Anda sendiri.');
            }
        }

        $thumbnailPath = $this->existing_thumbnail;
        if ($this->course_thumbnail) {
            $thumbnailPath = $this->course_thumbnail->store('products/thumbnails', 'public');
        }

        $product = DB::transaction(function () use ($user, $validated, $targetStatus, $thumbnailPath): Product {
            if ($this->editingProductId) {
                $product = Product::lockForUpdate()->findOrFail($this->editingProductId);
                $product->update([
                    'name' => trim($validated['course_name']),
                    'type' => $validated['course_type'],
                    'product_category_id' => $validated['course_category_id'] ?: null,
                    'price' => (float) $validated['course_price'],
                    'description' => trim($validated['course_description']),
                    'thumbnail' => $thumbnailPath,
                    'approval_status' => $targetStatus,
                    'is_active' => false,
                    'rejection_reason' => $targetStatus === 'pending_review' ? null : $product->rejection_reason,
                ]);
            } else {
                $baseSlug = Str::slug($validated['course_name']);
                $slug = $baseSlug;
                $counter = 1;
                while (Product::where('slug', $slug)->exists()) {
                    $slug = $baseSlug . '-' . $counter++;
                }

                $product = Product::create([
                    'creator_id' => $user->id,
                    'name' => trim($validated['course_name']),
                    'slug' => $slug,
                    'type' => $validated['course_type'],
                    'product_category_id' => $validated['course_category_id'] ?: null,
                    'price' => (float) $validated['course_price'],
                    'description' => trim($validated['course_description']),
                    'thumbnail' => $thumbnailPath,
                    'allow_full_payment' => true,
                    'allow_installment' => false,
                    'is_active' => false,
                    'approval_status' => $targetStatus,
                    'platform_fee_percent' => 20,
                    'affiliate_commission_type' => 'percent',
                    'affiliate_commission_value' => 10,
                ]);
            }

            // Sync Modules (LearningSessions) & Materials (LearningMaterials)
            $keptSessionIds = [];
            foreach (($validated['modules'] ?? []) as $sIdx => $modData) {
                $sessionId = isset($modData['id']) && is_numeric($modData['id']) ? (int) $modData['id'] : null;

                $session = $sessionId
                    ? LearningSession::where('id', $sessionId)->where('product_id', $product->id)->first()
                    : null;

                if ($session) {
                    $session->update([
                        'title' => trim($modData['title']),
                        'description' => filled($modData['description'] ?? null) ? trim((string) $modData['description']) : null,
                        'meeting_number' => $sIdx + 1,
                        'mentor_id' => $user->id,
                    ]);
                } else {
                    $session = LearningSession::create([
                        'product_id' => $product->id,
                        'batch_id' => null,
                        'mentor_id' => $user->id,
                        'title' => trim($modData['title']),
                        'description' => filled($modData['description'] ?? null) ? trim((string) $modData['description']) : null,
                        'meeting_number' => $sIdx + 1,
                    ]);
                }

                $keptSessionIds[] = $session->id;

                $keptMaterialIds = [];
                foreach (($modData['materials'] ?? []) as $mIdx => $matData) {
                    $matId = isset($matData['id']) && is_numeric($matData['id']) ? (int) $matData['id'] : null;
                    $material = $matId
                        ? LearningMaterial::where('id', $matId)->where('learning_session_id', $session->id)->first()
                        : null;

                    $payload = [
                        'uploaded_by' => $user->id,
                        'mentor_id' => $user->id,
                        'title' => trim($matData['title']),
                        'type' => $matData['type'],
                        'video_source' => $matData['video_source'] ?? 'url',
                        'content_url' => filled($matData['content_url'] ?? null) ? trim((string) $matData['content_url']) : null,
                        'video_embed_code' => filled($matData['video_embed_code'] ?? null) ? trim((string) $matData['video_embed_code']) : null,
                        'body' => filled($matData['body'] ?? null) ? trim((string) $matData['body']) : null,
                        'sort_order' => $mIdx + 1,
                    ];

                    if ($material) {
                        $material->update($payload);
                    } else {
                        $material = LearningMaterial::create(array_merge(
                            ['learning_session_id' => $session->id],
                            $payload
                        ));
                    }

                    $keptMaterialIds[] = $material->id;
                }

                LearningMaterial::where('learning_session_id', $session->id)
                    ->whereNotIn('id', $keptMaterialIds)
                    ->delete();
            }

            LearningSession::where('product_id', $product->id)
                ->whereNotIn('id', $keptSessionIds)
                ->delete();

            return $product;
        });

        $this->showBuilder = false;
        $this->editingProductId = null;

        if ($targetStatus === 'pending_review') {
            Notification::make()
                ->title('Kelas Diajukan untuk Review!')
                ->body("Kelas \"{$product->name}\" telah dikirim ke Tim Admin MIQA untuk ditinjau dan ditayangkan di Storefront.")
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Draft Kelas Tersimpan')
                ->body("Kelas \"{$product->name}\" berhasil disimpan sebagai draft.")
                ->success()
                ->send();
        }
    }

    public function saveBankAccount(): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $validated = $this->validate([
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_account_number' => ['required', 'string', 'max:60'],
            'bank_account_name' => ['required', 'string', 'max:120'],
        ]);

        $user->update([
            'bank_name' => trim($validated['bank_name']),
            'bank_account_number' => trim($validated['bank_account_number']),
            'bank_account_name' => trim($validated['bank_account_name']),
        ]);

        Notification::make()
            ->title('Rekening Bank Disimpan')
            ->success()
            ->send();
    }

    public function requestWithdraw(): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $validated = $this->validate([
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_account_number' => ['required', 'string', 'max:60'],
            'bank_account_name' => ['required', 'string', 'max:120'],
        ]);

        try {
            $payout = app(CreatorMarketplaceService::class)->requestPayout(
                creator: $user,
                bankName: $validated['bank_name'],
                bankAccountNumber: $validated['bank_account_number'],
                bankAccountName: $validated['bank_account_name'],
            );

            Notification::make()
                ->title('Pengajuan Pencairan Bagi Hasil Berhasil!')
                ->body("Pengajuan {$payout->payout_number} sebesar Rp " . number_format((float) $payout->amount, 0, ',', '.') . ' sedang diproses Tim Keuangan.')
                ->success()
                ->send();
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?? 'Saldo belum mencukupi untuk pencairan.';

            Notification::make()
                ->title('Pengajuan Belum Dapat Diproses')
                ->body($message)
                ->warning()
                ->send();
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();
        if (! $user) {
            return [];
        }

        $service = app(CreatorMarketplaceService::class);

        $myCourses = Product::withCount(['learningSessions', 'enrollments'])
            ->with('category')
            ->where('creator_id', $user->id)
            ->orderByDesc('id')
            ->get();

        $earnings = CreatorEarning::with(['product', 'buyerUser', 'payout'])
            ->where('creator_id', $user->id)
            ->orderByDesc('id')
            ->get();

        $payouts = CreatorPayout::where('creator_id', $user->id)
            ->orderByDesc('id')
            ->get();

        $publishedCoursesCount = $myCourses->where('approval_status', 'approved')->where('is_active', true)->count();
        $totalStudents = $earnings->whereIn('status', ['approved', 'paid'])->pluck('buyer_user_id')->filter()->unique()->count();
        if ($totalStudents === 0) {
            $totalStudents = $earnings->whereIn('status', ['approved', 'paid'])->count();
        }
        $availableBalance = $service->getAvailableBalance($user);
        $totalPaidOut = (float) $payouts->where('status', 'paid')->sum('amount');

        $categories = ProductCategory::active()
            ->whereIn('parent_type', ['digital_product', 'short_class'])
            ->orderBy('parent_type')
            ->orderBy('name')
            ->get();

        return [
            'myCourses' => $myCourses,
            'earnings' => $earnings,
            'payouts' => $payouts,
            'publishedCoursesCount' => $publishedCoursesCount,
            'totalStudents' => $totalStudents,
            'availableBalance' => $availableBalance,
            'totalPaidOut' => $totalPaidOut,
            'categories' => $categories,
            'minPayout' => CreatorMarketplaceService::MINIMUM_PAYOUT_AMOUNT,
        ];
    }
}

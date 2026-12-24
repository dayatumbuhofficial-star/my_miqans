<?php

namespace App\Filament\Resources\MiqansCrm\Pages;

use App\Filament\Resources\MiqansCrm\MiqansCrmResource;
use App\Models\User;
use App\Services\AdminPageActivityLogger;
use App\Services\CrmDistributionService;
use App\Support\PhoneNormalizer;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class ViewMiqansCrm extends ViewRecord
{
    protected static string $resource = MiqansCrmResource::class;

    protected string $view = 'filament.pages.view-miqans-crm';

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var User $member */
        $member = $this->getRecord();
        app(AdminPageActivityLogger::class)->log(
            pageKey: 'miqans-crms',
            action: 'view_detail',
            description: "Membuka detail Customer: {$member->name} ({$member->email}).",
            meta: ['customer_id' => $member->id, 'customer_name' => $member->name],
        );
    }

    public function getTitle(): string|Htmlable
    {
        /** @var User $user */
        $user = $this->getRecord();

        return "Detail Customer — {$user->name}";
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('change_pic_classification')
                ->label('Ganti PIC / Klasifikasi')
                ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                ->color('primary')
                ->visible(fn (): bool => (bool) Auth::user()?->isCrmLeader())
                ->modalHeading('Ubah PIC Penanggung Jawab & Klasifikasi')
                ->fillForm(function (): array {
                    /** @var User $member */
                    $member = $this->getRecord();

                    return [
                        'crm_pic_id' => $member->crm_pic_id,
                        'crm_source' => $member->crm_source,
                        'crm_quality' => $member->crm_quality,
                    ];
                })
                ->schema([
                    Select::make('crm_pic_id')
                        ->label('PIC / CS Penanggung Jawab')
                        ->options(fn (): array => app(CrmDistributionService::class)->picOptions())
                        ->placeholder('Belum Ada PIC (Kembalikan ke Pool)')
                        ->searchable()
                        ->nullable(),
                    Select::make('crm_source')
                        ->label('Sumber Masuk Data')
                        ->options(User::CRM_SOURCE_OPTIONS)
                        ->placeholder('Pilih Sumber Data')
                        ->searchable()
                        ->nullable(),
                    Select::make('crm_quality')
                        ->label('Kualitas Lead')
                        ->options(User::CRM_QUALITY_OPTIONS)
                        ->placeholder('Pilih Kualitas')
                        ->nullable(),
                ])
                ->action(function (array $data): void {
                    /** @var User $member */
                    $member = $this->getRecord();
                    $oldPicName = $member->crmPic?->name ?? 'Belum Ada PIC';
                    $newPicId = filled($data['crm_pic_id'] ?? null) ? (int) $data['crm_pic_id'] : null;

                    $updates = [
                        'crm_source' => filled($data['crm_source'] ?? null) ? $data['crm_source'] : null,
                        'crm_quality' => filled($data['crm_quality'] ?? null) ? $data['crm_quality'] : null,
                    ];

                    if ($newPicId !== $member->crm_pic_id) {
                        $updates['crm_pic_id'] = $newPicId;
                        $updates['crm_assigned_at'] = $newPicId ? now() : null;
                    }

                    $member->update($updates);
                    $member->refresh();
                    $newPicName = $member->crmPic?->name ?? 'Belum Ada PIC';

                    app(AdminPageActivityLogger::class)->log(
                        pageKey: 'miqans-crms',
                        action: 'update',
                        description: "Mengubah PIC/Klasifikasi dari Detail Customer {$member->name}: PIC [{$oldPicName} → {$newPicName}], Sumber [" . ($member->crm_source ?: '-') . '], Kualitas [' . ($member->crm_quality ? ucfirst($member->crm_quality) : '-') . '].',
                        meta: ['customer_id' => $member->id, 'new_pic_id' => $newPicId],
                    );

                    Notification::make()
                        ->title('PIC & klasifikasi customer berhasil diperbarui.')
                        ->success()
                        ->send();
                }),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var User $member */
        $member = $this->getRecord();
        $with = [
            'roles',
            'orders.items.product',
            'orders.latestPaymentTransaction.paymentChannel',
            'orders.latestPaymentTransaction.paymentGateway',
            'enrollments.product.category',
            'enrollments.batch',
            'alumniProfile',
        ];
        if (Schema::hasColumn('users', 'crm_pic_id')) {
            $with[] = 'crmPic';
        }
        $member->load($with);

        $paidOrders = $member->orders->where('payment_status', 'paid');
        $paidOrdersTotal = (float) $paidOrders->sum('grand_total');
        $paidOrdersCount = $paidOrders->count();
        $totalOrdersCount = $member->orders->count();
        $aov = $paidOrdersCount > 0 ? ($paidOrdersTotal / $paidOrdersCount) : 0.0;

        $lastOrderDate = $member->orders->sortByDesc('created_at')->first()?->created_at;
        $favoritePayment = MiqansCrmResource::favoritePaymentMethodFor($member);

        $latestAddress = $member->orders
            ->sortByDesc('created_at')
            ->first(fn ($o) => filled($o->shipping_address))
            ?->shipping_address;

        $cityOrAddress = $member->alumniProfile?->city
            ?: ($latestAddress ?: '-');

        $roleLabels = $member->roles->pluck('name')->map(fn (string $r): string => match ($r) {
            'miqans' => 'MIQANS / Peserta',
            'creator' => 'Kreator / Tutor',
            default => ucfirst(str_replace('_', ' ', $r)),
        })->implode(', ');

        if ($roleLabels === '') {
            $roleLabels = 'Customer Umum';
        }

        $whatsappUrl = filled($member->phone)
            ? PhoneNormalizer::whatsappUrl($member->phone, "Assalamu'alaikum {$member->name}, salam dari Tim My MIQANS.")
            : null;

        return [
            'member' => $member,
            'ltvTotal' => $paidOrdersTotal,
            'totalOrdersCount' => $totalOrdersCount,
            'paidOrdersCount' => $paidOrdersCount,
            'aov' => $aov,
            'lastOrderDate' => $lastOrderDate,
            'favoritePayment' => $favoritePayment,
            'cityOrAddress' => $cityOrAddress,
            'roleLabels' => $roleLabels,
            'whatsappUrl' => $whatsappUrl,
        ];
    }
}

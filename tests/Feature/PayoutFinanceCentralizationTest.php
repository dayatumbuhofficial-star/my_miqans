<?php

namespace Tests\Feature;

use App\Filament\Pages\AffiliateDirectoryPage;
use App\Filament\Pages\CreatorDirectoryPage;
use App\Filament\Resources\AffiliatePayouts\AffiliatePayoutResource;
use App\Filament\Resources\CreatorPayouts\CreatorPayoutResource;
use App\Models\AffiliatePayout;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\CreatorPayout;
use App\Models\User;
use App\Services\FinanceLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PayoutFinanceCentralizationTest extends TestCase
{
    use RefreshDatabase;

    private function seedRoles(): void
    {
        foreach (['super_admin', 'finance', 'marketing', 'creator', 'miqans'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }
    }

    public function test_affiliate_and_creator_payout_resources_are_both_in_keuangan_group(): void
    {
        $this->seedRoles();

        $this->assertSame('Keuangan', AffiliatePayoutResource::getNavigationGroup());
        $this->assertSame('Pencairan Affiliate', AffiliatePayoutResource::getNavigationLabel());
        $this->assertSame('Keuangan', CreatorPayoutResource::getNavigationGroup());
        $this->assertSame('Pencairan Kreator', CreatorPayoutResource::getNavigationLabel());

        $finance = User::factory()->create(['email' => 'finance-payout@miqa.web.id']);
        $finance->assignRole('finance');

        $marketing = User::factory()->create(['email' => 'marketing-payout@miqa.web.id']);
        $marketing->assignRole('marketing');

        $this->actingAs($finance)->get($this->adminUrl('affiliate-payouts'))->assertOk();
        $this->actingAs($finance)->get($this->adminUrl('creator-payouts'))->assertOk();

        $this->actingAs($marketing)->get($this->adminUrl('affiliate-payouts'))->assertForbidden();
        $this->actingAs($marketing)->get($this->adminUrl('creator-payouts'))->assertForbidden();
    }

    public function test_paid_affiliate_and_creator_payouts_auto_sync_to_cash_book_idempotently(): void
    {
        $this->seedRoles();

        $finance = User::factory()->create(['email' => 'fin-sync@miqa.web.id']);
        $finance->assignRole('finance');

        $affiliate = User::factory()->create(['email' => 'aff-sync@miqa.web.id', 'affiliate_code' => 'AFFSYNC']);
        $affiliate->assignRole('miqans');

        $creator = User::factory()->create(['email' => 'crt-sync@miqa.web.id']);
        $creator->assignRole('creator');

        $account = CashAccount::create([
            'name' => 'Bank BSI Pencairan',
            'code' => 'BSI-PAYOUT',
            'opening_balance' => 5000000,
            'is_default' => true,
            'is_active' => true,
        ]);

        $this->actingAs($finance);

        // 1. Create pending AffiliatePayout then update status to 'paid'
        $affPayout = AffiliatePayout::create([
            'payout_number' => 'WD-AFF-202612-0001',
            'user_id' => $affiliate->id,
            'amount' => 250000,
            'bank_name' => 'BSI',
            'bank_account_number' => '700112233',
            'bank_account_name' => 'Affiliate Sync',
            'status' => 'pending',
        ]);

        $affPayout->selectedCashAccountId = $account->id;
        $affPayout->update(['status' => 'paid']);

        // Re-save to verify idempotency (must not create duplicate)
        $affPayout->update(['notes' => 'Catatan ulang']);
        app(FinanceLedgerService::class)->recordAffiliatePayoutExpense($affPayout->fresh(), $account->id);

        $this->assertSame(
            1,
            CashTransaction::where('reference_type', AffiliatePayout::class)
                ->where('reference_id', $affPayout->id)
                ->count()
        );

        // 2. Create pending CreatorPayout then update status to 'paid'
        $crtPayout = CreatorPayout::create([
            'payout_number' => 'WD-KREATOR-202612-0001',
            'creator_id' => $creator->id,
            'amount' => 750000,
            'bank_name' => 'BCA',
            'bank_account_number' => '888999000',
            'bank_account_name' => 'Creator Sync',
            'status' => 'pending',
        ]);

        $crtPayout->selectedCashAccountId = $account->id;
        $crtPayout->update(['status' => 'paid']);

        // Re-save to verify idempotency
        $crtPayout->update(['notes' => 'Catatan kreator ulang']);
        app(FinanceLedgerService::class)->recordCreatorPayoutExpense($crtPayout->fresh(), $account->id);

        $this->assertSame(
            1,
            CashTransaction::where('reference_type', CreatorPayout::class)
                ->where('reference_id', $crtPayout->id)
                ->count()
        );

        // Opening 5.000.000 - 250.000 - 750.000 = 4.000.000
        $this->assertEquals(4000000.0, $account->fresh()->current_balance);
    }

    public function test_crm_directories_display_pending_payout_reminder_and_notify_finance_team(): void
    {
        $this->seedRoles();

        $marketing = User::factory()->create(['name' => 'Tim Marketing', 'email' => 'mkt-dir@miqa.web.id']);
        $marketing->assignRole('marketing');

        $finance = User::factory()->create(['name' => 'Tim Finance', 'email' => 'fin-dir@miqa.web.id']);
        $finance->assignRole('finance');

        $affiliate = User::factory()->create(['email' => 'aff-rem@miqa.web.id', 'affiliate_code' => 'AFFREM']);
        $affiliate->assignRole('miqans');

        $creator = User::factory()->create(['email' => 'crt-rem@miqa.web.id']);
        $creator->assignRole('creator');

        AffiliatePayout::create([
            'payout_number' => 'WD-AFF-202612-0009',
            'user_id' => $affiliate->id,
            'amount' => 300000,
            'bank_name' => 'Mandiri',
            'bank_account_number' => '11223344',
            'bank_account_name' => 'Aff Rem',
            'status' => 'pending',
        ]);

        CreatorPayout::create([
            'payout_number' => 'WD-KREATOR-202612-0009',
            'creator_id' => $creator->id,
            'amount' => 500000,
            'bank_name' => 'BRI',
            'bank_account_number' => '55667788',
            'bank_account_name' => 'Crt Rem',
            'status' => 'pending',
        ]);

        // Marketing views Daftar Affiliate & clicks "Ingatkan Tim Keuangan"
        $this->actingAs($marketing)
            ->get($this->adminUrl('affiliates'))
            ->assertOk()
            ->assertSee('Koordinasi Pencairan Komisi Affiliate')
            ->assertSee('1 Pending')
            ->assertSee('300.000')
            ->assertSee('Ingatkan Tim Keuangan');

        Livewire::actingAs($marketing)
            ->test(AffiliateDirectoryPage::class)
            ->call('notifyFinanceTeam');

        // Marketing views Daftar Kreator & clicks "Ingatkan Tim Keuangan"
        $this->actingAs($marketing)
            ->get($this->adminUrl('creators'))
            ->assertOk()
            ->assertSee('Koordinasi Pencairan Bagi Hasil Kreator')
            ->assertSee('1 Pending')
            ->assertSee('500.000')
            ->assertSee('Ingatkan Tim Keuangan');

        Livewire::actingAs($marketing)
            ->test(CreatorDirectoryPage::class)
            ->call('notifyFinanceTeam');

        // Finance user received both In-App database notifications
        $this->assertSame(2, $finance->fresh()->notifications()->count());
    }
}

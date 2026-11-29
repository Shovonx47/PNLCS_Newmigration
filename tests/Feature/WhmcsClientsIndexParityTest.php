<?php

use App\Http\Middleware\RedirectToInstaller;
use App\Models\Admin;
use App\Models\AdminRole;
use App\Models\Client;
use App\Models\ClientGroup;
use App\Models\Currency;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\MarketingConsent;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductGroup;
use App\Models\Service;

beforeEach(function () {
    $this->withoutMiddleware(RedirectToInstaller::class);
    $this->role = AdminRole::factory()->fullAdmin()->create();
    $this->admin = Admin::factory()->create(['role_id' => $this->role->id]);

    Currency::where('is_default', true)->update(['is_default' => false]);
    $this->bdt = Currency::factory()->create([
        'code' => 'BDT',
        'prefix' => '৳',
        'suffix' => ' Tk',
        'format' => 4,
        'rate' => 1.0,
        'is_default' => true,
    ]);
});

test('clients index renders exact WHMCS search bar, 20 advanced fields, custom fields, 9 columns, group highlight, active(total) services, and Hide Inactive Clients toggle', function () {
    $pbxGroup = ClientGroup::create([
        'name' => 'PBX',
        'color' => '#FF00DD',
        'discount_percent' => 0,
    ]);

    $cfSelect = CustomField::create([
        'type' => 'client',
        'rel_id' => 0,
        'field_name' => 'Identity Document Type',
        'field_type' => 'select',
        'field_options' => 'Smart NID,Old Nid,Passport',
    ]);
    $cfText = CustomField::create([
        'type' => 'client',
        'rel_id' => 0,
        'field_name' => 'Your Whatsapp No',
        'field_type' => 'text',
    ]);

    $activeClient = Client::factory()->create([
        'first_name' => 'Monoar',
        'last_name' => 'Dipto',
        'company_name' => 'Optiown',
        'email' => 'monoar@example.com',
        'status' => 'active',
        'group_id' => $pbxGroup->id,
    ]);
    $inactiveClient = Client::factory()->inactive()->create([
        'first_name' => 'Hidden',
        'last_name' => 'InactiveUser',
        'email' => 'inactive@example.com',
    ]);

    $pGroup = ProductGroup::create(['name' => 'VoIP', 'slug' => 'voip']);
    $product = Product::create(['group_id' => $pGroup->id, 'name' => 'SIP Trunk', 'slug' => 'sip-trunk', 'type' => 'other', 'pay_type' => 'recurring']);

    Service::create(['client_id' => $activeClient->id, 'product_id' => $product->id, 'status' => 'active', 'amount' => 500, 'billing_cycle' => 'monthly']);
    Service::create(['client_id' => $activeClient->id, 'product_id' => $product->id, 'status' => 'cancelled', 'amount' => 500, 'billing_cycle' => 'monthly']);

    $html = $this->actingAs($this->admin, 'admin')
        ->get(route('admin.clients.index'))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('View/Search Clients')
        ->toContain('Client/Company Name')
        ->toContain('Email Address')
        ->toContain('Phone Number')
        ->toContain('201-555-0123')
        ->toContain('Client Group')
        ->toContain('Advanced')
        ->toContain('Address 1')
        ->toContain('Address 2')
        ->toContain('State/Region')
        ->toContain('Payment Method')
        ->toContain('Credit Card Type')
        ->toContain('Credit Card Last Four')
        ->toContain('Automatic Credit Card Billing')
        ->toContain('Credit Balance')
        ->toContain('Signup Date')
        ->toContain('Marketing Emails Opt-in')
        ->toContain('Automatic Status Update')
        ->toContain('Tax Exempt Status')
        ->toContain('Late Fees')
        ->toContain('Overdue Notices')
        ->toContain('Separate Invoices')
        ->toContain('Identity Document Type')
        ->toContain('Your Whatsapp No')
        ->toContain('Jump to Page:')
        ->toContain('Hide Inactive Clients (1)')
        ->toContain('With Selected:')
        ->toContain('Send Message')
        ->toContain('background-color:#FF00DD')
        ->toContain('1 (2)')
        ->toContain('Monoar')
        ->toContain('Optiown')
        ->not->toContain('Hidden');

    // Toggling Hide Inactive Clients OFF shows inactive clients too
    $allHtml = $this->actingAs($this->admin, 'admin')
        ->get(route('admin.clients.index', ['hide_inactive' => 0]))
        ->assertOk()
        ->getContent();

    expect($allHtml)
        ->toContain('Hidden')
        ->toContain('InactiveUser');
});

test('clients index filters accurately across all primary, advanced, payment card, consent, billing flag, and custom field parameters', function () {
    $cfWhatsapp = CustomField::create([
        'type' => 'client',
        'rel_id' => 0,
        'field_name' => 'Your Whatsapp No',
        'field_type' => 'text',
    ]);

    $target = Client::factory()->create([
        'first_name' => 'Target',
        'last_name' => 'Customer',
        'company_name' => 'Target Corp',
        'email' => 'target@softcents.com',
        'phone_prefix' => '+880',
        'phone_number' => '1711998877',
        'address1' => 'House 12 Banani',
        'city' => 'Dhaka',
        'country' => 'BD',
        'default_payment_method' => 'banktransfer',
        'auto_charge' => true,
        'credit' => 250.00,
        'currency_id' => $this->bdt->id,
        'language' => 'en',
        'tax_exempt' => true,
        'late_fee_overide' => true,
        'overdue_notices_overide' => true,
        'separate_invoices' => true,
        'override_auto_suspend' => true,
        'status' => 'active',
        'created_at' => '2026-11-15 10:00:00',
    ]);

    $other = Client::factory()->create([
        'first_name' => 'Other',
        'last_name' => 'Person',
        'company_name' => 'Other LLC',
        'email' => 'other@example.com',
        'phone_number' => '5550001111',
        'address1' => '99 Broadway',
        'city' => 'New York',
        'country' => 'US',
        'default_payment_method' => 'manual',
        'auto_charge' => false,
        'credit' => 0,
        'tax_exempt' => false,
        'late_fee_overide' => false,
        'overdue_notices_overide' => false,
        'separate_invoices' => false,
        'override_auto_suspend' => false,
        'status' => 'active',
        'created_at' => '2026-05-01 10:00:00',
    ]);

    PaymentMethod::create([
        'client_id' => $target->id,
        'gateway_name' => 'stripe',
        'payment_type' => 'Visa',
        'description' => 'Visa ending 4242',
        'last_four' => '4242',
    ]);

    MarketingConsent::updateOrCreate(
        ['client_id' => $target->id],
        ['email_opt_in' => true]
    );

    CustomFieldValue::create([
        'field_id' => $cfWhatsapp->id,
        'rel_id' => $target->id,
        'value' => '+8801711998877',
    ]);

    $filterCases = [
        ['clientname' => 'Target Corp'],
        ['email' => 'target@softcents.com'],
        ['phonenumber' => '1711-998877'],
        ['address1' => 'Banani', 'city' => 'Dhaka', 'country' => 'BD'],
        ['paymentmethod' => 'banktransfer'],
        ['cardtype' => 'Visa', 'cardlastfour' => '4242'],
        ['autocc' => 'Enabled'],
        ['creditbalance' => '250'],
        ['signupdate' => '15/11/2026'],
        ['marketingoptin' => 'Opted-In'],
        ['autostatusupdate' => 'Disabled'],
        ['taxexempt' => 'Exempt'],
        ['latefees' => 'Disabled'],
        ['overduenotices' => 'Disabled'],
        ['separateinvoices' => 'Enabled'],
        ['customfield' => [$cfWhatsapp->id => '1711998877']],
    ];

    foreach ($filterCases as $params) {
        $resHtml = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.clients.index', $params))
            ->assertOk()
            ->getContent();

        expect($resHtml)
            ->toContain('target@softcents.com')
            ->not->toContain('other@example.com');
    }

    // With Selected -> Send Message pre-ticks selected client_ids in Mass Email
    $massMailHtml = $this->actingAs($this->admin, 'admin')
        ->get(route('admin.bulk.mass-email', ['client_ids' => [$target->id]]))
        ->assertOk()
        ->getContent();

    expect($massMailHtml)->toMatch('/name="client_ids\[\]"\s+value="'.$target->id.'"\s+checked/');
});

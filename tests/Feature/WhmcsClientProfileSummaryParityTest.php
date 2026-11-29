<?php

use App\Models\Admin;
use App\Models\AdminRole;
use App\Models\BillableItem;
use App\Models\Client;
use App\Models\ClientFile;
use App\Models\ClientGroup;
use App\Models\Contact;
use App\Models\Currency;
use App\Models\CustomField;
use App\Models\Domain;
use App\Models\Email;
use App\Models\EmailTemplate;
use App\Models\Invoice;
use App\Models\MarketingConsent;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductAddon;
use App\Models\ProductGroup;
use App\Models\Quote;
use App\Models\Service;
use App\Models\ServiceAddon;
use App\Models\Ticket;
use App\Models\TicketDepartment;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

test('client summary page renders exact WHMCS header, 14 tabs, 4-column summary boxes, and bottom tables', function () {
    $admin = Admin::factory()->create([
        'role_id' => AdminRole::factory()->fullAdmin()->create()->id,
    ]);

    $client = Client::factory()->create([
        'first_name' => 'Shovon',
        'last_name' => 'Islam',
        'company_name' => 'Softcents',
        'email' => 'shovonislam493@gmail.com',
        'address1' => 'sdfgdgdfg',
        'address2' => 'dfghf2',
        'city' => 'Dhaka',
        'state' => 'Dhaka',
        'postcode' => '1200',
        'country' => 'BD',
        'phone_prefix' => '+880',
        'phone_number' => '1734544744',
        'tax_exempt' => false,
        'auto_charge' => true,
        'overdue_notices_overide' => false,
        'late_fee_overide' => false,
    ]);

    Client::factory()->create([
        'first_name' => 'Other',
        'last_name' => 'Customer',
        'email' => 'other@example.com',
        'status' => 'inactive',
    ]);

    $pg = ProductGroup::factory()->create();
    $product = Product::factory()->create(['group_id' => $pg->id, 'name' => 'BDIX Hosting', 'type' => 'hostingaccount']);
    $order = Order::factory()->create(['client_id' => $client->id]);
    $service = Service::factory()->create([
        'client_id' => $client->id,
        'product_id' => $product->id,
        'order_id' => $order->id,
        'domain' => 'softcents.example',
        'amount' => 500,
        'status' => 'active',
    ]);
    $addonDef = ProductAddon::factory()->create(['name' => 'Dedicated IP']);
    ServiceAddon::factory()->create([
        'client_id' => $client->id,
        'service_id' => $service->id,
        'addon_id' => $addonDef->id,
        'amount' => 100,
        'status' => 'active',
    ]);
    Domain::factory()->create(['client_id' => $client->id, 'domain' => 'softcents.example', 'status' => 'active']);
    Quote::factory()->create(['client_id' => $client->id, 'subject' => 'Custom Cloud Setup', 'status' => 'Delivered']);
    Invoice::factory()->create(['client_id' => $client->id, 'status' => 'paid', 'total' => 500]);
    Transaction::factory()->create(['client_id' => $client->id, 'amount_in' => 500, 'amount_out' => 0, 'fees' => 0]);
    $dept = TicketDepartment::factory()->create();
    Ticket::factory()->create(['client_id' => $client->id, 'department_id' => $dept->id, 'title' => 'Need help']);
    BillableItem::create(['client_id' => $client->id, 'description' => 'Migration Setup', 'amount' => 150, 'recur' => false]);
    Contact::factory()->create(['client_id' => $client->id, 'first_name' => 'Billing', 'last_name' => 'Contact', 'email' => 'billing@softcents.example']);
    Email::create([
        'client_id' => $client->id,
        'subject' => 'Welcome to SoftCents',
        'message' => 'Hello Shovon',
        'date' => now(),
        'to' => $client->email,
    ]);
    $usr = User::factory()->create(['email' => $client->email]);
    $usr->clients()->attach($client->id, ['owner' => true]);

    $html = $this->actingAs($admin, 'admin')
        ->get(route('admin.clients.show', $client))
        ->assertOk()
        ->getContent();

    // Header, searchable switcher, and all 14 WHMCS tabs
    expect($html)
        ->toContain('Client Profile')
        ->toContain('Start Typing to Search Clients')
        ->toContain('Shovon Islam (Softcents) - #' . $client->id)
        ->toContain('Summary')
        ->toContain('Profile')
        ->toContain('Users')
        ->toContain('Contacts')
        ->toContain('Products/Services')
        ->toContain('Domains')
        ->toContain('Billable Items')
        ->toContain('Invoices')
        ->toContain('Quotes')
        ->toContain('Transactions')
        ->toContain('Tickets')
        ->toContain('Emails')
        ->toContain('Notes (0)')
        ->toContain('Log')
        ->not->toContain('Manage Users / Billing Identity')
        ->not->toContain('Mass Mail Tool');

    // Summary boxes & bottom tables
    expect($html)
        ->toContain('Clients Information')
        ->toContain('Invoices/Billing')
        ->toContain('Other Information')
        ->toContain('Pay Methods')
        ->toContain('Files')
        ->toContain('Recent Emails')
        ->toContain('Welcome to SoftCents')
        ->toContain('Other Actions')
        ->toContain('Send Email')
        ->toContain('Admin Notes')
        ->toContain('Exempt from Tax:')
        ->toContain('Auto CC Processing:')
        ->toContain('Send Overdue Reminders:')
        ->toContain('Apply Late Fees:')
        ->toContain('Login as Owner')
        ->toContain('Create Add Funds Invoice')
        ->toContain('Generate Due Invoices')
        ->toContain('View Account Statement')
        ->toContain('Merge Clients Accounts')
        ->toContain('Close Clients Account')
        ->toContain('Delete Clients Account')
        ->toContain('Export Client Data')
        ->toContain('Status Filter:')
        ->toContain('Addons')
        ->toContain('Current Quotes')
        ->toContain('Invoice Selected Items')
        ->toContain('Delete Selected Items')
        ->toContain('Bulk Actions')
        ->toContain('Show Advanced Options')
        ->toContain('Create Prorata Invoice')
        ->toContain('Module Commands')
        ->toContain('BDIX Hosting')
        ->toContain('Dedicated IP')
        ->toContain('Custom Cloud Setup');

    // All 14 tabs render 200 OK
    foreach (['summary', 'users', 'contacts', 'services', 'domains', 'billable-items', 'invoices', 'quotes', 'transactions', 'tickets', 'emails', 'notes', 'log'] as $tab) {
        $this->actingAs($admin, 'admin')
            ->get(route('admin.clients.show', ['client' => $client, 'tab' => $tab]))
            ->assertOk();
    }
});

test('client summary interactive actions work end to end', function () {
    Mail::fake();
    Storage::fake('local');

    $admin = Admin::factory()->create([
        'role_id' => AdminRole::factory()->fullAdmin()->create()->id,
    ]);

    $client = Client::factory()->create([
        'tax_exempt' => false,
        'auto_charge' => true,
        'overdue_notices_overide' => false,
        'late_fee_overide' => false,
    ]);
    $otherClient = Client::factory()->create(['credit' => 45.00]);

    // 1. Live toggle flags
    $this->actingAs($admin, 'admin')
        ->postJson(route('admin.clients.toggle-flag', $client), ['flag' => 'tax_exempt'])
        ->assertOk()
        ->assertJson(['success' => true, 'enabled' => true, 'display' => 'Yes']);
    expect($client->fresh()->tax_exempt)->toBeTrue();

    $this->actingAs($admin, 'admin')
        ->postJson(route('admin.clients.toggle-flag', $client), ['flag' => 'overdue_notices_overide'])
        ->assertOk()
        ->assertJson(['success' => true, 'enabled' => false, 'display' => 'No']);
    expect($client->fresh()->overdue_notices_overide)->toBeTrue();

    // 2. Admin notes save
    $this->actingAs($admin, 'admin')
        ->post(route('admin.clients.admin-notes', $client), ['notes' => 'VIP priority client'])
        ->assertRedirect();
    expect($client->fresh()->notes)->toBe('VIP priority client');

    // 3. Create Add Funds Invoice
    $this->actingAs($admin, 'admin')
        ->post(route('admin.clients.add-funds-invoice', $client), ['amount' => 150])
        ->assertRedirect();
    expect(Invoice::where('client_id', $client->id)->where('total', '>=', 150)->exists())->toBeTrue();

    // 4. Upload, download, delete private file
    $upload = UploadedFile::fake()->create('contract.pdf', 120, 'application/pdf');
    $this->actingAs($admin, 'admin')
        ->post(route('admin.clients.files.store', $client), [
            'title' => 'Service Contract',
            'file' => $upload,
            'admin_only' => '1',
        ])
        ->assertRedirect();

    $fileRec = ClientFile::where('client_id', $client->id)->first();
    expect($fileRec)->not->toBeNull()
        ->and($fileRec->admin_only)->toBeTrue();

    $this->actingAs($admin, 'admin')
        ->get(route('admin.clients.files.download', [$client, $fileRec]))
        ->assertOk();

    $this->actingAs($admin, 'admin')
        ->delete(route('admin.clients.files.destroy', [$client, $fileRec]))
        ->assertRedirect();
    expect(ClientFile::find($fileRec->id))->toBeNull();

    // 5. Send Email Template
    $tpl = EmailTemplate::factory()->create(['name' => 'Welcome Notice', 'subject' => 'Hi {$client_first_name}', 'message' => 'Body', 'type' => 'general']);
    $this->actingAs($admin, 'admin')
        ->post(route('admin.clients.send-email', $client), ['template_id' => $tpl->id])
        ->assertRedirect();
    Mail::assertSent(\App\Mail\BulkMassMail::class);

    // 6. Bulk Action update + Invoice Selected Items
    $pg = ProductGroup::factory()->create();
    $product = Product::factory()->create(['group_id' => $pg->id]);
    $order = Order::factory()->create(['client_id' => $client->id]);
    $service = Service::factory()->create([
        'client_id' => $client->id,
        'product_id' => $product->id,
        'order_id' => $order->id,
        'status' => 'active',
        'amount' => 200,
    ]);

    $this->actingAs($admin, 'admin')
        ->post(route('admin.clients.bulk-action', $client), [
            'selproducts' => [$service->id],
            'massupdate' => '1',
            'status' => 'suspended',
            'recurringamount' => '350',
            'billingcycle' => 'Annually',
        ])
        ->assertRedirect();

    $service->refresh();
    expect($service->status)->toBe('suspended')
        ->and((float) $service->amount)->toBe(350.0)
        ->and($service->billing_cycle)->toBe('Annually');

    // 7. Merge other client into main client
    $this->actingAs($admin, 'admin')
        ->post(route('admin.clients.merge', $client), [
            'other_client_id' => $otherClient->id,
            'direction' => 'from_other',
        ])
        ->assertRedirect(route('admin.clients.show', $client));
    expect((float) $client->fresh()->credit)->toBe(45.0)
        ->and(Client::find($otherClient->id))->toBeNull();

    // 8. Close client account
    $this->actingAs($admin, 'admin')
        ->post(route('admin.clients.close', $client))
        ->assertRedirect();
    expect($client->fresh()->status->value)->toBe('closed');
});

test('client profile tab renders WHMCS switches, custom field options, consent modal, and saves preferences', function () {
    $admin = Admin::factory()->create([
        'role_id' => AdminRole::factory()->fullAdmin()->create()->id,
    ]);

    $group = ClientGroup::create(['name' => 'VIP']);
    $client = Client::factory()->create([
        'first_name' => 'Shovon',
        'last_name' => 'Islam',
        'email' => 'shovon@example.test',
        'country' => 'BD',
        'phone_number' => '+8801734544744',
        'language' => 'english',
        'late_fee_overide' => false,
        'overdue_notices_overide' => false,
        'tax_exempt' => false,
        'separate_invoices' => false,
        'auto_charge' => true,
        'allow_sso' => true,
        'override_auto_suspend' => false,
    ]);

    $cfSelect = CustomField::create([
        'type' => 'client',
        'field_name' => 'Identity Document Type',
        'field_type' => 'select',
        'field_options' => 'Smart NID,Old Nid,Passport,Driving Licence',
    ]);

    if (Schema::hasTable('acv_verifications')) {
        DB::table('acv_verifications')->insert([
            'client_id' => $client->id,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    $html = $this->actingAs($admin, 'admin')
        ->get(route('admin.clients.edit', $client))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('View Marketing Opt-In Consent History')
        ->toContain('Email Notifications')
        ->toContain('General Emails - All account related emails')
        ->toContain('Check All')
        ->toContain('<option value="Smart NID">Smart NID</option>')
        ->toContain('<option value="Old Nid">Old Nid</option>')
        ->toContain('<option value="Driving Licence">Driving Licence</option>')
        ->toContain('Late Fees')
        ->toContain('Overdue Notices')
        ->toContain('Tax Exempt')
        ->toContain('Separate Invoices')
        ->toContain('Disable CC Processing')
        ->toContain('Marketing Emails Opt-in')
        ->toContain('Status Update')
        ->toContain('Allow Single Sign-On')
        ->toContain('Save Changes')
        ->toContain('Cancel Changes');

    if (Schema::hasTable('acv_verifications')) {
        expect($html)
            ->toContain('Advanced Client Verification')
            ->toContain('IN PROGRESS')
            ->toContain('View Details');
    }

    $this->actingAs($admin, 'admin')
        ->put(route('admin.clients.update', $client), [
            'has_profile_switches' => '1',
            'first_name' => 'Shovon',
            'last_name' => 'Islam',
            'email' => 'shovon@example.test',
            'country' => 'BD',
            'phone_prefix' => '+880',
            'phone_number' => '1734544744',
            'language' => '',
            'status' => 'active',
            'group_id' => $group->id,
            'currency_id' => Currency::where('is_default', true)->value('id'),
            'email_preferences' => ['general' => '1', 'invoice' => '1'],
            'custom_fields' => [$cfSelect->id => 'Old Nid'],
            'late_fees_enabled' => '0',
            'overdue_notices_enabled' => '0',
            'tax_exempt' => '1',
            'separate_invoices' => '1',
            'disable_cc_processing' => '1',
            'marketing_opt_in' => '1',
            'override_auto_suspend' => '1',
            'allow_sso' => '0',
            'notes' => 'Updated note',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.clients.show', $client));

    $fresh = $client->fresh();
    expect($fresh->late_fee_overide)->toBeTrue()
        ->and($fresh->overdue_notices_overide)->toBeTrue()
        ->and($fresh->tax_exempt)->toBeTrue()
        ->and($fresh->separate_invoices)->toBeTrue()
        ->and($fresh->auto_charge)->toBeFalse()
        ->and($fresh->override_auto_suspend)->toBeTrue()
        ->and($fresh->allow_sso)->toBeFalse()
        ->and($fresh->wantsEmailType('general'))->toBeTrue()
        ->and($fresh->wantsEmailType('support'))->toBeFalse()
        ->and(MarketingConsent::optedIn($fresh))->toBeTrue()
        ->and($cfSelect->valueFor($client->id))->toBe('Old Nid')
        ->and($fresh->notes)->toBe('Updated note');
});

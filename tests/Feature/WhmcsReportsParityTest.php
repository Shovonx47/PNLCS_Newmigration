<?php

use App\Http\Middleware\RedirectToInstaller;
use App\Models\Admin;
use App\Models\AdminRole;
use App\Models\Client;
use App\Models\Currency;
use App\Models\Domain;
use App\Models\GatewaySettings;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductGroup;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\TicketDepartment;
use App\Models\TicketFeedback;
use App\Models\Transaction;
use App\Services\ReportManager;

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

test('annual income report renders 3-year grouped bar chart, 5 WHMCS columns for all 12 months, and Balance footer', function () {
    $client = Client::factory()->create(['currency_id' => $this->bdt->id]);

    Transaction::create([
        'client_id' => $client->id,
        'date' => '2026-01-15',
        'gateway' => 'piprapay',
        'description' => 'Jan income',
        'amount_in' => 43118.76,
        'fees' => 0,
        'amount_out' => 0,
        'rate' => 1,
    ]);
    Transaction::create([
        'client_id' => $client->id,
        'date' => '2025-12-10',
        'gateway' => 'piprapay',
        'description' => 'Prior year income',
        'amount_in' => 125000,
        'fees' => 0,
        'amount_out' => 0,
        'rate' => 1,
    ]);

    $html = $this->actingAs($this->admin, 'admin')
        ->get(route('admin.reports.show', ['slug' => 'annual-income-report', 'year' => 2026]))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('Annual Income Report for 2026')
        ->toContain('Month')
        ->toContain('Amount In')
        ->toContain('Fees')
        ->toContain('Amount Out')
        ->toContain('Balance')
        ->toContain('January 2026')
        ->toContain('December 2026')
        ->toContain('43,119Tk')
        ->toContain('#3070CF')
        ->toContain('#F9D88C')
        ->toContain('#cb4c30')
        ->toContain('Balance:')
        ->toContain('&laquo; 2025');
});

test('new customers report renders WHMCS metric area chart, switcher links, and 4 columns across 12 months', function () {
    $client = Client::factory()->create(['created_at' => '2026-02-05 10:00:00']);
    Order::create([
        'order_num' => 'ORD-NC-1',
        'client_id' => $client->id,
        'date' => '2026-02-05',
        'amount' => 500,
        'status' => 'active',
    ]);

    $html = $this->actingAs($this->admin, 'admin')
        ->get(route('admin.reports.show', ['slug' => 'new-customers', 'year' => 2026]))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('New Customers')
        ->not->toContain('New Customers for 2026')
        ->toContain('New Signups')
        ->toContain('Orders Placed')
        ->toContain('Orders Completed')
        ->toContain('January 2026')
        ->toContain('December 2026')
        ->toContain('&laquo; 2025');

    $ordersHtml = $this->actingAs($this->admin, 'admin')
        ->get(route('admin.reports.show', ['slug' => 'new-customers', 'year' => 2026, 'show' => 'orders']))
        ->assertOk()
        ->getContent();

    expect($ordersHtml)->toContain('#DC3912');
});

test('ticket feedback scores renders Filters box, 0-10 rating chart, and No Data Found For This Report or staff ratings', function () {
    $emptyHtml = $this->actingAs($this->admin, 'admin')
        ->get(route('admin.reports.show', 'ticket-feedback-scores'))
        ->assertOk()
        ->getContent();

    expect($emptyHtml)
        ->toContain('Filters')
        ->toContain('Date Range')
        ->toContain('Generate Report')
        ->toContain('Average Rating')
        ->toContain('Staff Name')
        ->toContain('Total Ratings')
        ->toContain('No Data Found For This Report');

    $dept = TicketDepartment::create(['name' => 'Support', 'email' => 'support@example.com']);
    $client = Client::factory()->create();
    $ticket = Ticket::create([
        'tid' => 'TKT-FB-1',
        'department_id' => $dept->id,
        'client_id' => $client->id,
        'name' => 'Test User',
        'email' => $client->email,
        'title' => 'Need help',
        'message' => 'Hello',
        'status' => 'open',
    ]);
    TicketFeedback::create([
        'ticket_id' => $ticket->id,
        'admin_id' => $this->admin->id,
        'rating' => 9,
        'comments' => 'Great job',
    ]);

    $filledHtml = $this->actingAs($this->admin, 'admin')
        ->get(route('admin.reports.show', 'ticket-feedback-scores'))
        ->assertOk()
        ->getContent();

    expect($filledHtml)
        ->toContain(trim($this->admin->first_name.' '.$this->admin->last_name))
        ->not->toContain('No Data Found For This Report');
});

test('income forecast renders currency chooser, cumulative area chart, cycle breakdown columns, and Total Projected Income footer', function () {
    $client = Client::factory()->create(['currency_id' => $this->bdt->id]);
    $group = ProductGroup::create(['name' => 'Cloud PBX', 'slug' => 'cloud-pbx']);
    $product = Product::create(['group_id' => $group->id, 'name' => 'Starter PBX', 'slug' => 'starter-pbx', 'type' => 'other', 'pay_type' => 'recurring']);

    Service::create([
        'client_id' => $client->id,
        'product_id' => $product->id,
        'domain' => 'pbx.example.com',
        'amount' => 1000,
        'billing_cycle' => 'monthly',
        'next_due_date' => now()->startOfMonth()->toDateString(),
        'status' => 'active',
    ]);

    Domain::create([
        'client_id' => $client->id,
        'domain' => 'example.com',
        'registration_period' => 1,
        'recurring_amount' => 1500,
        'next_due_date' => now()->startOfMonth()->toDateString(),
        'status' => 'active',
    ]);

    $html = $this->actingAs($this->admin, 'admin')
        ->get(route('admin.reports.show', 'income-forecast'))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('Choose Currency')
        ->toContain('Cumulative Income Forecast Total')
        ->toContain('Monthly')
        ->toContain('Quarterly')
        ->toContain('Semi-Annual')
        ->toContain('Annual')
        ->toContain('Biennial')
        ->toContain('Triennial')
        ->toContain('Total Projected Income:')
        ->toContain('1,000Tk');
});

test('pdf batch resolves /admin/addons/pdf-export without 404, handles empty results, and downloads multi-page PDF', function () {
    $this->actingAs($this->admin, 'admin')
        ->get('/admin/addons/pdf-export')
        ->assertRedirect(route('admin.reports.show', 'pdf-batch'));

    GatewaySettings::updateOrCreate(
        ['gateway' => 'banktransfer', 'setting' => 'display_name'],
        ['value' => 'SoftCents System Billing']
    );

    $formHtml = $this->actingAs($this->admin, 'admin')
        ->get(route('admin.reports.show', 'pdf-batch'))
        ->assertOk()
        ->getContent();

    expect($formHtml)
        ->toContain('Batch PDF Invoice Export')
        ->toContain('Client Name')
        ->toContain('Filter By')
        ->toContain('Date Range')
        ->toContain('Payment Methods')
        ->toContain('Statuses')
        ->toContain('Sort Order')
        ->toContain('Download File');

    $client = Client::factory()->create();
    $invoice = Invoice::factory()->create([
        'client_id' => $client->id,
        'invoice_num' => 'INV-BATCH-1',
        'status' => 'unpaid',
        'payment_method' => 'banktransfer',
        'date' => now()->toDateString(),
        'due_date' => now()->addDays(7)->toDateString(),
        'subtotal' => 500,
        'total' => 500,
    ]);
    InvoiceItem::create([
        'invoice_id' => $invoice->id,
        'client_id' => $client->id,
        'type' => 'Hosting',
        'rel_id' => 0,
        'description' => 'Service fee',
        'amount' => 500,
    ]);

    // Empty criteria shows WHMCS info notice
    $this->actingAs($this->admin, 'admin')
        ->post(route('admin.reports.pdf-batch.download'), [
            'statuses' => ['Refunded'],
            'filterby' => 'Date Created',
        ])
        ->assertRedirect(route('admin.reports.show', 'pdf-batch'))
        ->assertSessionHas('no_results', true);

    // Matching unpaid invoice returns real multi-page PDF
    $response = $this->actingAs($this->admin, 'admin')
        ->post(route('admin.reports.pdf-batch.download'), [
            'client_id' => $client->id,
            'statuses' => ['Unpaid'],
            'filterby' => 'Date Created',
            'sortorder' => 'Invoice ID',
        ])
        ->assertOk();

    expect($response->headers->get('content-type'))->toContain('application/pdf')
        ->and($response->getContent())->toStartWith('%PDF-');
});

test('all discovered reports render 200 ok and reports sidebar matches WHMCS layout without Reports Overview', function () {
    $sidebarHtml = $this->actingAs($this->admin, 'admin')
        ->get(route('admin.reports.index'))
        ->assertOk()
        ->getContent();

    expect($sidebarHtml)
        ->not->toContain('>Reports Overview<')
        ->toContain('Affiliates Overview')
        ->toContain('Pdf Batch');

    foreach (app(ReportManager::class)->list() as $report) {
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.reports.show', $report->getSlug()))
            ->assertOk();
    }
});

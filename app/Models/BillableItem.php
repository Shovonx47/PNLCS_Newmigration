<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BillableItem extends Model {
    use HasFactory;

    protected $table = "billable_items";
    protected $fillable = ["client_id", "product_id", "description", "quantity", "unit", "amount", "rate", "invoice_action", "invoice_count", "recur", "recur_interval", "recur_cycle", "recur_for", "due_date", "invoice_id"];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'rate' => 'decimal:2',
            'quantity' => 'decimal:2',
            'recur' => 'boolean',
            'recur_for' => 'integer',
            'recur_interval' => 'integer',
            'invoice_count' => 'integer',
            'due_date' => 'date',
        ];
    }

    public function client() { return $this->belongsTo(Client::class); }

    public function product() { return $this->belongsTo(Product::class); }
}

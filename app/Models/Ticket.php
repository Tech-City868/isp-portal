<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    protected $fillable = [
        'ticket_no', 'customer_id', 'category_id', 'subject', 'description', 'priority', 'status', 'source',
        'opened_by', 'assigned_to', 'resolved_by', 'resolution', 'resolved_at', 'closed_at',
    ];
    protected $casts = ['resolved_at' => 'datetime', 'closed_at' => 'datetime'];

    public static function make(array $data): self
    {
        $t = self::create($data);
        $t->update(['ticket_no' => 'TKT-' . str_pad((string) $t->id, 6, '0', STR_PAD_LEFT)]);
        return $t;
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function category()
    {
        return $this->belongsTo(TicketCategory::class, 'category_id');
    }

    public function replies()
    {
        return $this->hasMany(TicketReply::class)->orderBy('id');
    }
}

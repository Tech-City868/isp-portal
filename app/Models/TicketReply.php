<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicketReply extends Model
{
    protected $fillable = ['ticket_id', 'author_type', 'author_name', 'body', 'is_internal'];
    protected $casts = ['is_internal' => 'boolean'];
}

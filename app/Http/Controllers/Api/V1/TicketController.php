<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketReply;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    private function err(string $m, string $code, int $status = 422): JsonResponse
    {
        return response()->json(['message' => $m, 'code' => $code], $status);
    }

    private function row($t, $cat = null): array
    {
        return [
            'id' => $t->id, 'ticket_no' => $t->ticket_no, 'subject' => $t->subject, 'status' => $t->status, 'priority' => $t->priority,
            'category' => $cat, 'created_at' => $t->created_at?->toIso8601String(), 'updated_at' => $t->updated_at?->toIso8601String(),
        ];
    }

    public function categories(): JsonResponse
    {
        return response()->json(['data' => TicketCategory::where('is_active', true)->orderBy('name')->get(['id', 'name'])]);
    }

    public function index(Request $request): JsonResponse
    {
        $c = $request->attributes->get('customer');
        $rows = Ticket::with('category')->where('customer_id', $c->id)->orderByDesc('id')->limit(50)->get();

        return response()->json(['data' => $rows->map(fn ($t) => $this->row($t, $t->category?->name))->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        $c = $request->attributes->get('customer');
        $d = $request->validate([
            'category_id' => ['nullable', Rule::exists('ticket_categories', 'id')->where('is_active', true)],
            'subject' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        if (Ticket::where('customer_id', $c->id)->whereIn('status', ['open', 'in_progress'])->count() >= 3) {
            return $this->err('Tomar 3 ta ticket age-i open ache. Oi gulo resolve hole notun ticket kholo.', 'too_many_open');
        }

        $t = Ticket::make([
            'customer_id' => $c->id, 'category_id' => $d['category_id'] ?? null, 'subject' => $d['subject'],
            'description' => ($d['description'] ?? '') !== '' ? $d['description'] : null,
            'priority' => 'normal', 'status' => 'open', 'source' => 'customer', 'opened_by' => $c->name,
        ])->load('category');

        return response()->json(['data' => $this->row($t, $t->category?->name)], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $c = $request->attributes->get('customer');
        $t = Ticket::with('category')->where('customer_id', $c->id)->find($id);
        if (! $t) {
            return $this->err('Ticket paoa jayni.', 'not_found', 404);
        }

        $replies = TicketReply::where('ticket_id', $t->id)->where('is_internal', false)->orderBy('id')->get()->map(fn ($r) => [
            'id' => $r->id, 'from' => $r->author_type === 'customer' ? 'me' : 'support', 'body' => $r->body, 'created_at' => $r->created_at?->toIso8601String(),
        ]);

        return response()->json(['data' => $this->row($t, $t->category?->name) + [
            'description' => $t->description,
            'resolution' => in_array($t->status, ['resolved', 'closed'], true) ? $t->resolution : null,
            'replies' => $replies,
        ]]);
    }

    public function reply(Request $request, int $id): JsonResponse
    {
        $c = $request->attributes->get('customer');
        $t = Ticket::where('customer_id', $c->id)->find($id);
        if (! $t) {
            return $this->err('Ticket paoa jayni.', 'not_found', 404);
        }
        if ($t->status === 'closed') {
            return $this->err('Ei ticket closed. Notun ticket kholo.', 'ticket_closed');
        }

        $d = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $r = TicketReply::create(['ticket_id' => $t->id, 'author_type' => 'customer', 'author_name' => $c->name, 'body' => $d['body'], 'is_internal' => false]);

        if ($t->status === 'resolved') {
            $t->update(['status' => 'open', 'resolved_at' => null, 'resolved_by' => null]);
        }

        return response()->json(['data' => ['id' => $r->id, 'from' => 'me', 'body' => $r->body, 'created_at' => $r->created_at?->toIso8601String()]], 201);
    }
}

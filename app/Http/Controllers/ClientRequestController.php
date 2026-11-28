<?php

namespace App\Http\Controllers;

use App\Models\ClientRequest;
use App\Models\Package;
use Illuminate\Http\Request;

class ClientRequestController extends Controller
{
    public function index(Request $request)
    {
        $status = (string) $request->query('status', 'pending');
        $rows = ClientRequest::with('package')
            ->when(in_array($status, ['pending', 'done', 'rejected'], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')->paginate(20)->withQueryString();
        $packages = Package::where('is_active', true)->orderBy('price')->get(['id', 'name']);

        return view('client_requests.index', compact('rows', 'status', 'packages'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'package_id' => ['nullable', 'exists:packages,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $data['package_id'] = $data['package_id'] ?: null;
        ClientRequest::create($data + ['status' => 'pending']);

        return back()->with('success', 'New connection request add hoyeche.');
    }

    public function reject(ClientRequest $clientRequest)
    {
        ClientRequest::where('id', $clientRequest->id)->where('status', 'pending')
            ->update(['status' => 'rejected', 'reviewed_by' => auth()->user()->name]);

        return back()->with('success', 'Rejected.');
    }
}

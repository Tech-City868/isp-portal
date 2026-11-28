<?php

namespace App\Http\Controllers;

use App\Models\ResellerNotice;
use Illuminate\Http\Request;

class ResellerNoticeController extends Controller
{
    public function index()
    {
        $notices = ResellerNotice::orderByDesc('id')->paginate(20);
        return view('reseller_notices.index', compact('notices'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:2000'],
        ]);
        ResellerNotice::create($data + ['is_active' => true]);
        return back()->with('success', 'Notice add hoyeche. Reseller der dashboard e dekhabe.');
    }

    public function toggle(ResellerNotice $notice)
    {
        $notice->update(['is_active' => ! $notice->is_active]);
        return back();
    }

    public function destroy(ResellerNotice $notice)
    {
        $notice->delete();
        return back()->with('success', 'Notice muche gese.');
    }
}

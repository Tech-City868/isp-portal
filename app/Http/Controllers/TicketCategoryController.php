<?php

namespace App\Http\Controllers;

use App\Models\TicketCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketCategoryController extends Controller
{
    public function index()
    {
        $items = TicketCategory::withCount('tickets')->orderBy('name')->get();
        return view('support_categories.index', compact('items'));
    }

    public function store(Request $request)
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:120', 'unique:ticket_categories,name']]);
        TicketCategory::create($d + ['is_active' => true]);
        return back()->with('success', 'Category add hoyeche.');
    }

    public function update(Request $request, TicketCategory $category)
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:120', Rule::unique('ticket_categories', 'name')->ignore($category->id)]]);
        $d['is_active'] = $request->boolean('is_active');
        $category->update($d);
        return back()->with('success', 'Update hoyeche.');
    }

    public function destroy(TicketCategory $category)
    {
        if ($category->tickets()->exists()) {
            return back()->withErrors(['name' => 'Ei category te ticket ache, delete kora jabe na. Inactive kore rakho.']);
        }
        $category->delete();
        return back()->with('success', 'Delete hoyeche.');
    }
}

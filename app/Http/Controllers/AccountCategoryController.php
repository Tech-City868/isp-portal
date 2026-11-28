<?php

namespace App\Http\Controllers;

use App\Models\AccountCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccountCategoryController extends Controller
{
    private function check(string $type): void
    {
        abort_unless(in_array($type, ['income', 'expense'], true), 404);
    }

    public function index(string $type)
    {
        $this->check($type);
        $items = AccountCategory::where('type', $type)->orderBy('name')->get();
        $counts = DB::table($type === 'income' ? 'incomes' : 'expenses')->whereNotNull('category_id')
            ->selectRaw('category_id as k, COUNT(*) as n')->groupBy('category_id')->pluck('n', 'k');

        return view('accounts.categories', compact('type', 'items', 'counts'));
    }

    public function store(Request $request, string $type)
    {
        $this->check($type);
        $d = $request->validate(['name' => ['required', 'string', 'max:120', Rule::unique('account_categories', 'name')->where('type', $type)]]);
        AccountCategory::create(['type' => $type, 'name' => trim($d['name']), 'is_active' => true]);
        return back()->with('success', 'Add hoyeche.');
    }

    public function update(Request $request, string $type, AccountCategory $category)
    {
        $this->check($type);
        abort_unless($category->type === $type, 404);
        $d = $request->validate(['name' => ['required', 'string', 'max:120', Rule::unique('account_categories', 'name')->where('type', $type)->ignore($category->id)]]);
        $category->update(['name' => trim($d['name']), 'is_active' => $request->boolean('is_active')]);
        return back()->with('success', 'Update hoyeche.');
    }

    public function destroy(string $type, AccountCategory $category)
    {
        $this->check($type);
        abort_unless($category->type === $type, 404);

        $used = DB::table($type === 'income' ? 'incomes' : 'expenses')->where('category_id', $category->id)->count();
        if ($used > 0) {
            return back()->withErrors(['name' => "Delete kora jabe na: {$used} ta entry te use hocche. Inactive kore rakho."]);
        }

        $category->delete();
        return back()->with('success', 'Delete hoyeche.');
    }
}

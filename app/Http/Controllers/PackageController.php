<?php

namespace App\Http\Controllers;

use App\Models\Package;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'download_mbps' => ['required', 'integer', 'min:1'],
            'upload_mbps' => ['required', 'integer', 'min:1'],
            'price' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function index()
    {
        $packages = Package::withCount('customers')->orderBy('price')->get();
        return view('packages.index', compact('packages'));
    }

    public function create()
    {
        return view('packages.form', ['package' => new Package(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $data['is_active'] = $request->boolean('is_active');
        Package::create($data);
        return redirect()->route('packages.index')->with('success', 'Package add hoyeche.');
    }

    public function edit(Package $package)
    {
        return view('packages.form', compact('package'));
    }

    public function update(Request $request, Package $package)
    {
        $data = $request->validate($this->rules());
        $data['is_active'] = $request->boolean('is_active');
        $package->update($data);
        return redirect()->route('packages.index')->with('success', 'Package update hoyeche.');
    }
}

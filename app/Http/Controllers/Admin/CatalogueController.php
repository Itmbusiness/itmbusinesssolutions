<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatalogueItem;
use App\Models\Package;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CatalogueController extends Controller
{
    public function index(): View
    {
        return view('pages.admin.catalogue.index', [
            'items' => CatalogueItem::orderBy('position')->orderBy('id')->get(),
            'services' => Service::published()->ordered()->get(),
            'packages' => Package::published()->ordered()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['item_key' => ['required', 'regex:/^(service|package):[1-9][0-9]*$/']]);
        [$type, $id] = explode(':', $data['item_key']);
        $source = $type === 'service' ? Service::published()->find($id) : Package::published()->find($id);
        if (! $source) {
            throw ValidationException::withMessages(['item_key' => 'Select a published service or package.']);
        }
        if (CatalogueItem::where('source_type', $type)->where('source_id', $source->id)->exists()) {
            throw ValidationException::withMessages(['item_key' => 'This offer is already in the catalogue.']);
        }

        CatalogueItem::create([
            'source_type' => $type,
            'source_id' => $source->id,
            'position' => (int) CatalogueItem::max('position') + 1,
            'is_active' => true,
        ]);

        return back()->with('status', 'Offer added to the catalogue.');
    }

    public function update(Request $request, CatalogueItem $item): RedirectResponse
    {
        $data = $request->validate([
            'position' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['required', 'boolean'],
        ]);
        $item->update($data);

        return back()->with('status', 'Catalogue item updated.');
    }

    public function destroy(CatalogueItem $item): RedirectResponse
    {
        $item->delete();

        return back()->with('status', 'Offer removed from the catalogue. Its service or package remains available.');
    }
}

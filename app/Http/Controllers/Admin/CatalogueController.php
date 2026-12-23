<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatalogueItem;
use App\Models\Package;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Support\CatalogueImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CatalogueController extends Controller
{
    public function index(Request $request): View
    {
        $items = CatalogueItem::orderBy('position')->orderBy('id')->get();
        CatalogueItem::primeSources($items);
        $term = mb_strtolower(trim($request->string('q')->toString()));
        $group = $request->string('group')->toString();
        $listed = $items->filter(fn (CatalogueItem $item): bool => ($group === '' || $group === 'all' || $item->groupKey() === $group)
            && ($term === '' || str_contains(mb_strtolower(($item->source()?->name ?: '').' '.($item->displayDescription() ?? '')), $term))
        );
        $selected = $items->map(fn (CatalogueItem $item): string => $item->source_type.':'.$item->source_id)->all();

        return view('pages.admin.catalogue.index', [
            'items' => $listed,
            'totalItems' => $items->count(),
            'activeItems' => $items->filter(fn (CatalogueItem $item): bool => $item->isShareable())->count(),
            'services' => Service::published()->ordered()->get()->reject(fn (Service $service): bool => in_array('service:'.$service->id, $selected, true)),
            'packages' => Package::published()->ordered()->get()->reject(fn (Package $package): bool => in_array('package:'.$package->id, $selected, true)),
            'groups' => ServiceCategory::published()->ordered()->get(['name', 'slug']),
            'q' => $request->string('q')->toString(),
            'group' => $group,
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
            'description' => ['nullable', 'string', 'max:500'],
        ]);
        $item->update($data);

        return back()->with('status', 'Catalogue item updated.');
    }

    public function destroy(CatalogueItem $item): RedirectResponse
    {
        $image = $item->image_path;
        $item->delete();
        app(CatalogueImage::class)->delete($image);

        return back()->with('status', 'Offer removed from the catalogue. Its service or package remains available.');
    }

    public function image(Request $request, CatalogueItem $item, CatalogueImage $images): RedirectResponse
    {
        $data = $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', Rule::dimensions()->maxWidth(3000)->maxHeight(3000)],
        ]);
        $file = $data['image'];
        abort_unless($file instanceof UploadedFile, 422);
        $previous = $item->image_path;
        $item->update(['image_path' => $images->store($file)]);
        $images->delete($previous);

        return back()->with('status', 'Catalogue image saved.');
    }

    public function removeImage(CatalogueItem $item, CatalogueImage $images): RedirectResponse
    {
        $previous = $item->image_path;
        $item->update(['image_path' => null]);
        $images->delete($previous);

        return back()->with('status', 'Custom image removed. The service image is showing again.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\CatalogueItem;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogueController extends Controller
{
    public function index(Request $request): View
    {
        $items = CatalogueItem::where('is_active', true)->orderBy('position')->orderBy('id')->get();
        CatalogueItem::primeSources($items);
        $items = $items->filter(fn (CatalogueItem $item): bool => $item->isShareable());
        $term = mb_strtolower(trim($request->string('q')->toString()));
        $group = $request->string('group')->toString();

        return view('pages.public.catalogue', [
            'items' => $items->filter(fn (CatalogueItem $item): bool => ($group === '' || $group === 'all' || $item->groupKey() === $group)
                && ($term === '' || str_contains(mb_strtolower(($item->source()?->name ?: '').' '.($item->displayDescription() ?? '')), $term))
            ),
            'groups' => ServiceCategory::published()->ordered()->get(['name', 'slug']),
            'q' => $request->string('q')->toString(),
            'group' => $group,
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Package;
use App\Models\Page;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Support\ToolCatalog;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(ToolCatalog $tools): View
    {
        return view('pages.public.home', [
            'page' => Page::published()->where('slug', 'home')->first(),
            'flagship' => Package::published()->where('slug', Package::FLAGSHIP_SLUG)->first(),
            'categories' => ServiceCategory::published()->ordered()->withCount(['services' => fn ($query) => $query->published()])->get(),
            'featured' => Service::published()->where('is_featured', true)->ordered()->with('category')->get(),
            'featuredTools' => $tools->featuredForHome(3),
            'articles' => Article::published()->with('category')->orderBy('position')->limit(3)->get(),
            'serviceCount' => Service::published()->count(),
            'categoryCount' => ServiceCategory::published()->count(),
        ]);
    }
}

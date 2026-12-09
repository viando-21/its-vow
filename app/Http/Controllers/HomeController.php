<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::where('is_active', true)->withCount(['products' => function ($q) {
            $q->where('is_active', true);
        }])->get();

        $newArrivals = Product::with(['category', 'primaryImage', 'variants' => function ($q) {
            $q->where('is_active', true);
        }])
            ->where('is_active', true)
            ->where('is_new_arrival', true)
            ->latest()
            ->take(8)
            ->get();

        $bestSellers = Product::with(['category', 'primaryImage', 'variants' => function ($q) {
            $q->where('is_active', true);
        }])
            ->where('is_active', true)
            ->where('is_best_seller', true)
            ->latest()
            ->take(8)
            ->get();

        $featuredProducts = Product::with(['category', 'primaryImage', 'variants' => function ($q) {
            $q->where('is_active', true);
        }])
            ->where('is_active', true)
            ->where('is_featured', true)
            ->latest()
            ->take(8)
            ->get();

        return view('shop.home', compact('categories', 'newArrivals', 'bestSellers', 'featuredProducts'));
    }

    public function about()
    {
        return view('shop.about');
    }

    public function contact()
    {
        return view('shop.contact');
    }

    public function privacyPolicy()
    {
        return view('shop.policies.privacy');
    }

    public function termsConditions()
    {
        return view('shop.policies.terms');
    }

    public function shippingPolicy()
    {
        return view('shop.policies.shipping');
    }

    public function returnPolicy()
    {
        return view('shop.policies.return');
    }
}

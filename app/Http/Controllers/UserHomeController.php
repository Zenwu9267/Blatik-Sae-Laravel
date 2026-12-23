<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\BlatikSaeApi;

class UserHomeController extends Controller
{
    protected $api;

    public function __construct(BlatikSaeApi $api)
    {
        $this->api = $api;
    }

    public function index()
    {
        // $categories = $this->api->getAllCategories();

        // ambil dari 5 terawal karena belum ada endpoint khusus featured
        $categories = $this->api->getCategories();
        $firstFiveCategories = array_slice($categories, 0, 5);
        
        // ambil dari 5 terawal karena belum ada endpoint khusus featured
        $featured = $this->api->getFeaturedProducts(8);

        // dump($firstFiveCategories);
        // dd($featured['products']);

        return view('components.user-home', [
            'categories' => $firstFiveCategories,
            'featured' => $featured['products'] ?? [],
            'title' => 'Home'
        ]);
    }
}

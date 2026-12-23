<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\BlatikSaeApi;

class AdminDashboardController extends Controller
{
    protected $api;

    public function __construct()
    {
        $this->api = new BlatikSaeApi();
    }

    public function index(Request $request)
    {
        $year = (int) $request->get('year', date('Y'));
        
        $response = $this->api->getDashboardStats($year);

        $stats = $response['data'] ?? [
        'cards' => [
            'totalProducts' => 0,
            'totalOrders' => 0,
            'totalRevenue' => 0,
            'totalUsers' => 0
        ],
        'revenueTrend' => [],
        'bestSeller' => ['name' => '-', 'totalSold' => 0, 'totalRevenue' => 0],
        'salesSummary' => ['totalSold' => 0],
        'topProducts' => [],
        'latestOrders' => []
    ];

       $prevYear = $year - 1;
       $nextYear = $year + 1;

        return view(
            'components.admin-dashboard',
            compact(
                'stats',
                'year',
                'prevYear',
                'nextYear'
            )
        );
    }
public function topProducts(Request $request)
{
    $month = (int) $request->get('month', date('n'));
    $year = (int) $request->get('year', date('Y'));

    $response = $this->api->getDashboardStats($year, $month);

    $stats = $response['data'];

    return view(
        'components.admin-top-products',
        compact('stats', 'month', 'year')
    );
}
}

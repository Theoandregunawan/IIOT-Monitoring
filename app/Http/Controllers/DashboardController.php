<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // Data ringkasan terakhir tiap compressor
        $latest = DB::table('compressor_data')
            ->select('compressor_id', 'pressure', 'ts', 'status_cm')
            ->whereIn('id', function ($q) {
                $q->select(DB::raw('MAX(id)'))
                  ->from('compressor_data')
                  ->groupBy('compressor_id');
            })
            ->orderBy('compressor_id')
            ->get();

        // Data default (hari ini)
        $rows = DB::table('compressor_data')
            ->select('id', 'compressor_id', 'pressure', 'ts', 'status_cm')
            ->whereDate('ts', Carbon::today())
            ->orderBy('ts', 'desc')
            ->limit(120)
            ->get();

        return view('dashboard', compact('latest', 'rows'));
    }

    // Endpoint API realtime
    public function getRealtime(Request $request)
    {
        $compressor = $request->input('compressor', 'all');
        $start = $request->input('start');
        $end = $request->input('end');

        // Default range = hari ini
        $startDate = $start ? Carbon::parse($start)->startOfDay() : Carbon::today();
        $endDate = $end ? Carbon::parse($end)->endOfDay() : Carbon::now();

        $query = DB::table('compressor_data')
            ->select('id', 'compressor_id', 'ts', 'pressure', 'status_cm')
            ->whereBetween('ts', [$startDate, $endDate])
            ->orderBy('ts', 'asc');

        if ($compressor !== 'all') {
            $query->where('compressor_id', intval($compressor));
        }

        $data = $query->get();

        return response()->json($data);
    }
}

//DashboardController.php
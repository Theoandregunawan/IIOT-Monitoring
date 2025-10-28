<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class RealtimeController extends Controller
{
    public function index(Request $req)
    {
        $comp = $req->get('compressor');
        $start = $req->get('start');
        $end = $req->get('end');

        $query = DB::table('compressor_data');

        // filter compressor
        if ($comp && $comp !== 'all') {
            $query->where('compressor_id', $comp);
        }

        // filter tanggal
        if ($start && $end) {
            $query->whereBetween('ts', [$start . ' 00:00:00', $end . ' 23:59:59']);
        } elseif ($start) {
            $query->whereBetween('ts', [$start . ' 00:00:00', $start . ' 23:59:59']);
        } else {
            // default: 7 hari terakhir
            $query->where('ts', '>=', now()->subDays(7));
        }

        $data = $query->orderBy('ts', 'asc')->get();

        return response()->json($data);
    }
}

// RealtimeController.php //

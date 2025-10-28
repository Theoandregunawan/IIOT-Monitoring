<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CompressorDataController extends Controller
{
    // Dashboard overview
    public function index()
    {
        $latest = DB::select("
            SELECT c1.*
            FROM compressor_data c1
            INNER JOIN (
                SELECT compressor_id, MAX(ts) AS max_ts
                FROM compressor_data
                GROUP BY compressor_id
            ) c2 ON c1.compressor_id = c2.compressor_id AND c1.ts = c2.max_ts
            ORDER BY c1.compressor_id
        ");

        $history = DB::table('compressor_data')
            ->orderBy('ts','desc')
            ->limit(200)
            ->get();

        return view('dashboard', [
            'latest' => $latest,
            'history' => $history,
            'rows' => $history
        ]);
    }

    // Returns recent raw rows (legacy)
    public function latest(Request $r)
    {
        $q = DB::table('compressor_data')->orderBy('ts','asc')->limit(500);
        if ($r->filled('compressor')) $q->where('compressor_id', $r->compressor);
        return response()->json($q->get());
    }

    // API used by charts (supports compressor + optional date range start/end)
    public function getRealtimeData(Request $r)
    {
        $compressor = $r->input('compressor', 'all');
        $start = $r->input('start', null);
        $end = $r->input('end', null);

        $q = DB::table('compressor_data')
            ->select('id','compressor_id','ts','pressure','status_cm')
            ->orderBy('ts','asc');

        if ($compressor !== 'all' && $compressor !== '') {
            $q->where('compressor_id', $compressor);
        }

        if ($start) {
            $q->where('ts', '>=', Carbon::parse($start)->startOfDay());
        }
        if ($end) {
            $q->where('ts', '<=', Carbon::parse($end)->endOfDay());
        }

        // limit to reasonable amount (e.g. 24h at 5-min ~ 288 rows per compressor)
        $rows = $q->limit(5000)->get();

        $rows = $rows->map(function($r){
            $r->ts = Carbon::parse($r->ts)->toIso8601String();
            $r->pressure = (float) $r->pressure;
            $r->status_cm = (int) $r->status_cm;
            return $r;
        });

        return response()->json($rows);
    }

    // Latest pressure per compressor (bar)
    public function getLatestPressure()
    {
        $rows = DB::table('compressor_data as c1')
            ->select('c1.compressor_id','c1.pressure','c1.status_cm')
            ->join(DB::raw('(SELECT compressor_id, MAX(ts) as max_ts FROM compressor_data GROUP BY compressor_id) as mx'),
                function($join){
                    $join->on('c1.compressor_id','=','mx.compressor_id')
                         ->on('c1.ts','=','mx.max_ts');
                })
            ->orderBy('c1.compressor_id')
            ->get();

        $present = $rows->pluck('compressor_id')->toArray();
        for ($i=1;$i<=3;$i++){
            if (!in_array($i,$present)) $rows->push((object)['compressor_id'=>$i,'pressure'=>0,'status_cm'=>0]);
        }

        return response()->json($rows);
    }

    // anomaly page
    public function anomaly(Request $r)
    {
        $q = DB::table('compressor_data')->where(function($qq){
            // If your schema doesn't have label_anomaly or anomaly_score, remove those checks.
            // This code assumes status_cm exists.
            $qq->where('status_cm','>',0);
        });

        if ($r->filled('compressor')) $q->where('compressor_id', $r->compressor);
        if ($r->filled('start')) $q->where('ts','>=', Carbon::parse($r->start)->startOfDay());
        if ($r->filled('end')) $q->where('ts','<=', Carbon::parse($r->end)->endOfDay());

        $rows = $q->orderBy('ts','desc')->paginate(20)->withQueryString();
        return view('anomaly', compact('rows'));
    }

    // scatter data for anomaly view
    public function anomalyScatter()
    {
        $rows = DB::table('compressor_data')
            ->select('compressor_id','pressure','dev','status_cm')
            ->orderBy('ts','asc')
            ->get();
        return response()->json($rows);
    }

    // compressor detail
    public function compressorDetail($id)
    {
        $rows = DB::table('compressor_data')->where('compressor_id',$id)->orderBy('ts','desc')->limit(200)->get();
        $latest = DB::table('compressor_data')->where('compressor_id',$id)->orderBy('ts','desc')->first();

        if ($rows->isEmpty()) {
            return redirect()->route('dashboard')->with('error','No data for Compressor '.$id);
        }

        return view('compressor.detail', [
            'compressor' => (int)$id,
            'rows' => $rows,
            'latest' => $latest
        ]);
    }

    // export CSV (general)
    public function export(Request $r)
    {
        $start = $r->input('start');
        $end = $r->input('end');
        $compressor = $r->input('compressor');

        $q = DB::table('compressor_data');
        if ($compressor) $q->where('compressor_id',$compressor);
        if ($start) $q->where('ts','>=', Carbon::parse($start)->startOfDay());
        if ($end) $q->where('ts','<=', Carbon::parse($end)->endOfDay());
        $rows = $q->orderBy('ts','asc')->get();

        if ($rows->isEmpty()) return back()->with('error','No data for selected range.');

        $filename = "export_" . now()->format('Ymd_His') . ".csv";
        $handle = fopen(sys_get_temp_dir().DIRECTORY_SEPARATOR.$filename,'w+');
        fputcsv($handle, array_keys((array)$rows->first()));
        foreach ($rows as $row) fputcsv($handle, (array)$row);
        fclose($handle);
        return response()->download(sys_get_temp_dir().DIRECTORY_SEPARATOR.$filename)->deleteFileAfterSend(true);
    }

    // export anomaly-only (if you have anomaly flags)
    public function exportAnomaly(Request $r)
    {
        $start = $r->input('start');
        $end = $r->input('end');
        $q = DB::table('compressor_data')->where('status_cm','>',0);
        if ($r->filled('compressor')) $q->where('compressor_id',$r->compressor);
        if ($start) $q->where('ts','>=', Carbon::parse($start)->startOfDay());
        if ($end) $q->where('ts','<=', Carbon::parse($end)->endOfDay());
        $rows = $q->orderBy('ts','asc')->get();
        if ($rows->isEmpty()) return back()->with('error','No anomaly data for selected range.');

        $filename = "anomaly_" . now()->format('Ymd_His') . ".csv";
        $handle = fopen(sys_get_temp_dir().DIRECTORY_SEPARATOR.$filename,'w+');
        fputcsv($handle, array_keys((array)$rows->first()));
        foreach ($rows as $row) fputcsv($handle,(array)$row);
        fclose($handle);
        return response()->download(sys_get_temp_dir().DIRECTORY_SEPARATOR.$filename)->deleteFileAfterSend(true);
    }

    // optional: generate dummy rows for quick testing
    public function generateDummy()
    {
        $now = Carbon::now();
        for ($c=1;$c<=3;$c++){
            for ($i=0;$i<20;$i++){
                $ts = $now->copy()->subMinutes(rand(0,600));
                DB::table('compressor_data')->insert([
                    'compressor_id'=>$c,
                    'ts'=>$ts,
                    'pressure'=>round(5.8 + rand(-30,80)/100,2),
                    'status_cm'=>rand(0,2),
                    'created_at'=>Carbon::now()
                ]);
            }
        }
        return redirect()->route('dashboard')->with('success','Dummy data generated.');
    }

    public function system()
    {
        $dbok = true;
        try { DB::select('SELECT 1'); } catch (\Throwable $e) { $dbok=false; }
        $last = DB::table('compressor_data')->orderBy('ts','desc')->first();
        return view('system', ['dbok'=>$dbok, 'last'=>$last]);
    }

    public function about()
    {
        return view('about');
    }
}

//CompressorDataController.php
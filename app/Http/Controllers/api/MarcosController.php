<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MarcosController extends Controller
{
    // ... (Fungsi store dan calculate masih sama persis seperti sebelumnya) ...

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'nik' => 'required|string|unique:customers,nik',
            'phone' => 'nullable|string',
            'evaluations' => 'required|array',
        ]);

        DB::beginTransaction();
        try {
            $customerId = DB::table('customers')->insertGetId([
                'name' => $request->name, 'nik' => $request->nik, 'phone' => $request->phone,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            $evaluationsData = [];
            foreach ($request->evaluations as $criteriaId => $value) {
                $criteria = DB::table('criterias')->where('id', $criteriaId)->first();
                $finalValue = ($criteria && $criteria->type === 'cost' && $value == 0) ? 0.1 : $value;
                $evaluationsData[] = [
                    'customer_id' => $customerId, 'criteria_id' => $criteriaId,
                    'value' => $finalValue, 'created_at' => now(), 'updated_at' => now(),
                ];
            }
            DB::table('evaluations')->insert($evaluationsData);
            DB::commit();

            return response()->json(['status' => 'success', 'message' => 'Data ditambahkan!'], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function calculate()
    {
        // (Kode perhitungan MARCOS tetap sama persis seperti versi sebelumnya)
        $criterias = DB::table('criterias')->get();
        $customers = DB::table('customers')->get();
        $evaluations = DB::table('evaluations')->get();

        if ($criterias->isEmpty() || $customers->isEmpty() || $evaluations->isEmpty()) {
            return response()->json(['status' => 'error', 'message' => 'Data tidak lengkap.'], 400);
        }

        $matrixX = [];
        foreach ($customers as $customer) {
            foreach ($criterias as $criteria) {
                $eval = $evaluations->where('customer_id', $customer->id)->where('criteria_id', $criteria->id)->first();
                $matrixX[$customer->id][$criteria->id] = $eval ? $eval->value : 0;
            }
        }

        $idealSolution = [];
        $antiIdealSolution = [];
        foreach ($criterias as $criteria) {
            $values = [];
            foreach ($customers as $customer) { $values[] = $matrixX[$customer->id][$criteria->id]; }
            if ($criteria->type == 'benefit') {
                $idealSolution[$criteria->id] = max($values); $antiIdealSolution[$criteria->id] = min($values);
            } else { 
                $idealSolution[$criteria->id] = min($values); $antiIdealSolution[$criteria->id] = max($values);
            }
        }

        $matrixN = [];
        foreach ($customers as $customer) {
            foreach ($criterias as $criteria) {
                $x_ij = $matrixX[$customer->id][$criteria->id]; $x_aai = $antiIdealSolution[$criteria->id];
                if ($x_aai == 0 || $x_ij == 0) { $matrixN[$customer->id][$criteria->id] = 0; continue; }
                $matrixN[$customer->id][$criteria->id] = ($criteria->type == 'benefit') ? ($x_ij / $x_aai) : ($x_aai / $x_ij);
            }
        }

        $n_ai = []; $n_aai = [];
        foreach ($criterias as $criteria) {
            $x_aai = $antiIdealSolution[$criteria->id]; $x_ai = $idealSolution[$criteria->id];
            if ($x_aai == 0 || $x_ai == 0) { $n_ai[$criteria->id] = 0; $n_aai[$criteria->id] = 0; continue; }
            $n_ai[$criteria->id] = ($criteria->type == 'benefit') ? ($x_ai / $x_aai) : ($x_aai / $x_ai);
            $n_aai[$criteria->id] = 1; 
        }

        $matrixV = []; $S = []; $S_ai = 0; $S_aai = 0;
        foreach ($customers as $customer) {
            $sumS = 0;
            foreach ($criterias as $criteria) {
                $v_ij = $matrixN[$customer->id][$criteria->id] * $criteria->weight;
                $sumS += $v_ij;
            }
            $S[$customer->id] = $sumS;
        }

        foreach ($criterias as $criteria) {
            $S_ai += $n_ai[$criteria->id] * $criteria->weight; $S_aai += $n_aai[$criteria->id] * $criteria->weight;
        }

        $results = [];
        foreach ($customers as $customer) {
            $K_minus = $S_aai != 0 ? $S[$customer->id] / $S_aai : 0;
            $K_plus = $S_ai != 0 ? $S[$customer->id] / $S_ai : 0;
            $f_K_plus = ($K_plus + $K_minus) != 0 ? $K_minus / ($K_plus + $K_minus) : 0;
            $f_K_minus = ($K_plus + $K_minus) != 0 ? $K_plus / ($K_plus + $K_minus) : 0;
            $denominator = 1 + ((1 - $f_K_plus) / ($f_K_plus ?: 1)) + ((1 - $f_K_minus) / ($f_K_minus ?: 1));
            $f_K = $denominator != 0 ? ($K_plus + $K_minus) / $denominator : 0;

            $results[] = ['customer_id' => $customer->id, 'name' => $customer->name, 'nik' => $customer->nik, 'marcos_score' => $f_K];
        }

        usort($results, function($a, $b) { return $b['marcos_score'] <=> $a['marcos_score']; });
        return response()->json(['status' => 'success', 'data' => $results], 200);
    }

    // ==========================================
    // FUNGSI BARU: Ambil Detail, Update, Delete
    // ==========================================

    public function show($id)
    {
        $customer = DB::table('customers')->where('id', $id)->first();
        if (!$customer) {
            return response()->json(['status' => 'error', 'message' => 'Nasabah tidak ditemukan'], 404);
        }

        $evaluations = DB::table('evaluations')->where('customer_id', $id)->get();
        $formattedEvaluations = [];
        foreach ($evaluations as $eval) {
            $formattedEvaluations[$eval->criteria_id] = $eval->value;
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'customer' => $customer,
                'evaluations' => $formattedEvaluations
            ]
        ], 200);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'nik' => 'required|string|unique:customers,nik,'.$id,
            'phone' => 'nullable|string',
            'evaluations' => 'required|array',
        ]);

        DB::beginTransaction();
        try {
            DB::table('customers')->where('id', $id)->update([
                'name' => $request->name, 'nik' => $request->nik, 'phone' => $request->phone, 'updated_at' => now(),
            ]);

            foreach ($request->evaluations as $criteriaId => $value) {
                $criteria = DB::table('criterias')->where('id', $criteriaId)->first();
                $finalValue = ($criteria && $criteria->type === 'cost' && $value == 0) ? 0.1 : $value;
                
                DB::table('evaluations')->updateOrInsert(
                    ['customer_id' => $id, 'criteria_id' => $criteriaId],
                    ['value' => $finalValue, 'updated_at' => now()]
                );
            }
            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Data berhasil diperbarui!'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        try {
            DB::table('customers')->where('id', $id)->delete();
            return response()->json(['status' => 'success', 'message' => 'Data berhasil dihapus!'], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Gagal menghapus data'], 500);
        }
    }
}
<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

use Illuminate\Http\Request;
use App\Models\Store;
class StoreController extends Controller
{
    public function newStore(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'location' => 'required|string|max:255',
        ]);
        Store::create([
            'name' => $request->name,
            'location' => $request->location,
        ]);

        return response()->json(['success' => 'Store created successfully.']);
    }


    public function updateStore(Request $request, $id)
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
           'location' => 'sometimes|string|max:255',
        ]);
    
        $store = store::findOrFail($id);
        $updateData = []; 
        if ($request->filled('name')) 
        { 
            $updateData['name'] = $request->name; 
        }
        if ($request->filled('location')) 
        { 
            $updateData['location'] = $request->location; 
        }
        $store->update($updateData);
        return response()->json(['success' => 'store updated successfully.']);
    }



public function listStores()
{
    $Stores = Store::all();
    return response()->json([
        'success' => true,
        'Stores' => $Stores
    ]);
}


public function deleteStore($id)
{
   
    $Store = Store::find($id);

    if (!$Store) {
        
        return response()->json([
            'success' => false,
            'message' => 'Store not found',
        ], 404);
    }
    
    $Store->delete();

  
    return response()->json([
        'success' => true,
        'message' => 'Store deleted successfully',
    ]);
}
public function searchStores(Request $request)
{
    // Check if the request is JSON or form-data and get input accordingly
    $name = $request->isJson() ? $request->json('name') : $request->input('name');

    // Validate the query input
    $request->validate([
        'name' => 'required|string|max:255',
    ]);

    // Perform the search
    $store = Store::where('name', 'LIKE', '%' . $name . '%')->get();

    // Return the results
    return response()->json([
        'success' => true,
        'data' => $store,
    ]);
}
public function generateReports()
    {
        $results = [];
        $reportDate = now();

        // 1. حساب المبيعات لكل المتاجر مباشرة عبر التجميع (Aggregation) بقاعدة البيانات لسرعة فائقة
        // وبناء استعلام مهيأ للبيانات الضخمة مقسم عبر الـ IDs لضمان ثبات السيرفر
        $query = DB::table('order_items')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->join('stores', 'products.store_id', '=', 'stores.id')
            ->select(
                'stores.id as store_id',
                'stores.name as store_name',
                DB::raw('SUM(order_items.price * order_items.quantity) as total_sales'),
                DB::raw('SUM(order_items.quantity) as total_qty')
            )
            ->groupBy('stores.id', 'stores.name');

        // 2. معالجة وتخزين التقرير الضخم على دفعات (Chunks) من 200 سجل لحماية الـ Memory Limit
        $query->chunkById(200, function ($records) use (&$results, $reportDate) {
            $insertBatch = [];

            foreach ($records as $record) {
                // تجهيز مصفوفة الإدخال الجماعي لتقليل زيارات قاعدة البيانات
                $insertBatch[] = [
                    'store_id' => $record->store_id,
                    'calculated_sales' => $record->total_sales,
                    'calculated_quantity' => $record->total_qty,
                    'report_date' => $reportDate,
                    'created_at' => $reportDate,
                    'updated_at' => $reportDate,
                ];

                // جمع المخرجات لإرسالها في استجابة الـ API للمستخدم
                $results[] = [
                    'store_name' => $record->store_name,
                    'total_sales' => (float)$record->total_sales,
                    'total_quantity' => (int)$record->total_qty
                ];
            }

            // 3. إدخال جماعي (Bulk Insert) لكل دفعة بدلاً من الاستدعاء الفردي المرهق
            if (!empty($insertBatch)) {
                DB::table('store_reports')->insert($insertBatch);
            }
        }, 'stores.id', 'store_id'); // تحديد عمود الترتيب والمفتاح الفريد لإنجاح عملية الـ chunkById

        return response()->json([
            'success' => true,
            'message' => 'تم جرد المبيعات ومعالجتها وحفظها كـ دفعات (Chunks) بنجاح.',
            'data' => $results
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Store;

class productController extends Controller
{

    public function newProduct(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric',
            //'image' => 'required|image', 
            'description' => 'required|string|max:2048',
            'store_id' => 'required|exists:stores,id',
            'quantity' => 'required|integer'
        ]);
        // $image = $request->file('image'); 
        // $imageName = time() . '.' . $image->getClientOriginalExtension(); 
        // $image->move(public_path('images'), $imageName); 
        // $imagePath = 'images/' . $imageName;
        Product::create([
            'name' => $request->name,
            'price' => $request->price,
           // 'image' => $imagePath,
            'description' => $request->description,
            'store_id' => $request->store_id,
            'quantity' => $request->quantity
        ]);

        return response()->json(['success' => 'Product created successfully.']);
    }

    public function updateProduct(Request $request, $id)
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'price' => 'sometimes|numeric',
            'description' => 'sometimes|string|max:2048',
            'store_id' => 'sometimes|exists:stores,id',
            'quantity' => 'sometimes|integer',
        ]);
    
        $product = Product::findOrFail($id);
        $updateData = []; 
        if ($request->filled('name')) 
        { 
            $updateData['name'] = $request->name; 
        }
         if ($request->filled('price')) {
             $updateData['price'] = $request->price; 
            } 
             if ($request->filled('description')) 
             {
                 $updateData['description'] = $request->description; 
                } 
             if ($request->filled('store_id')) 
             {
                 $updateData['store_id'] = $request->store_id; 
                } 
             if ($request->filled('quantity')) 
             {
                 $updateData['quantity'] = $request->quantity; 
                }
        $product->update($updateData);
        return response()->json(['success' => 'Product updated successfully.']);
    }
    
public function listProducts()
{
    $products = Product::all();
    return response()->json([
        'success' => true,
        'products' => $products
    ]);
}
public function listProductsByStore($store_id) 
{ 
    $products = Product::where('store_id', $store_id)->get(); 
    return response()->json(
        [ 
            'success' => true, 
            'products' => $products 
        ]); 
    }
    
public function detailProduct($id)
{
    $product = Product::find($id);

    if ($product) {
        return response()->json([
            'success' => true,
            'product' => $product,
        ]);
    } else {
        return response()->json([
            'success' => false,
            'message' => 'Product not found',
        ], 404);
    }
}
public function deleteProduct($id)
{
   
    $product = Product::find($id);

    if (!$product) {
        
        return response()->json([
            'success' => false,
            'message' => 'Product not found',
        ], 404);
    }
    
    $product->delete();

  
    return response()->json([
        'success' => true,
        'message' => 'Product deleted successfully',
    ]);
}

public function searchProducts(Request $request)
{
    // Check if the request is JSON or form-data and get input accordingly
    $name = $request->input('name');

    // Validate the query input
    $request->validate([
        'name' => 'required|string|max:255',
    ]);

    // Perform the search
    $products = Product::where('name', 'LIKE', '%' . $name . '%')->get();
    $store = Store::where('name', 'LIKE', '%' . $name . '%')->get();

    // Return the results
    return response()->json([
        'success' => true,
        'data' => $products,$store,
    ]);
}

}


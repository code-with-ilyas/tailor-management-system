<?php

namespace App\Http\Controllers;

use App\Models\Design;
use Illuminate\Http\Request;

class CartController extends Controller
{
    /**
     * View cart
     */
    public function index()
    {
        $cart = session()->get('cart', []);
        $total = 0;
        
        foreach ($cart as $item) {
            $total += $item['price'] * $item['quantity'];
        }
        
        return view('ecommerce.cart', compact('cart', 'total'));
    }
    
    /**
     * Add item to cart
     */
    public function add(Request $request)
    {
        $design = Design::findOrFail($request->design_id);
        
        $cart = session()->get('cart', []);
        
        if (isset($cart[$design->id])) {
            $cart[$design->id]['quantity'] = min($cart[$design->id]['quantity'] + 1, 50);
        } else {
            $cart[$design->id] = [
                'id' => $design->id,
                'name' => $design->name,
                'price' => $design->price,
                'quantity' => 1,
                'image' => $design->image,
            ];
        }
        
        session()->put('cart', $cart);
        
        return redirect()->route('ecommerce.cart')
            ->with('success', $design->name . ' added to cart!');
    }
    
    /**
     * Update cart quantity
     */
    public function update(Request $request)
    {
        $request->validate([
            'design_id' => 'required|integer',
            'quantity' => 'required|integer|min:1|max:50',
        ]);

        $cart = session()->get('cart', []);
        
        if (isset($cart[$request->design_id])) {
            $cart[$request->design_id]['quantity'] = $request->quantity;
            session()->put('cart', $cart);
        }
        
        return response()->json(['success' => true]);
    }
    
    /**
     * Remove item from cart
     */
    public function remove($designId)
    {
        $cart = session()->get('cart', []);
        
        if (isset($cart[$designId])) {
            unset($cart[$designId]);
            session()->put('cart', $cart);
        }
        
        return redirect()->route('ecommerce.cart')
            ->with('success', 'Item removed from cart!');
    }
    
    /**
     * Clear cart
     */
    public function clear()
    {
        session()->forget('cart');
        return redirect()->route('ecommerce.cart')
            ->with('success', 'Cart cleared!');
    }
}
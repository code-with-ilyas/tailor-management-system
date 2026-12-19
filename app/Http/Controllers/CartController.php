<?php

namespace App\Http\Controllers;

use App\Services\StorefrontContext;
use Illuminate\Http\Request;

class CartController extends Controller
{
    /** JSON cart item count for the storefront header badge. */
    public function count()
    {
        return response()->json(['count' => count(StorefrontContext::cart())]);
    }

    public function index()
    {
        $cart = StorefrontContext::validatedCart();
        $totals = StorefrontContext::cartTotals($cart);
        $total = $totals['total'];
        $subtotal = $totals['subtotal'];
        $tax = $totals['tax'];
        $deliveryFee = $totals['delivery_fee'];

        return view('ecommerce.cart', compact('cart', 'total', 'subtotal', 'tax', 'deliveryFee', 'totals'));
    }

    public function add(Request $request)
    {
        $validated = $request->validate([
            'design_id' => 'required|integer',
            'quantity' => 'nullable|integer|min:1|max:50',
        ]);

        $design = StorefrontContext::designsQuery()->findOrFail($validated['design_id']);
        $cart = StorefrontContext::cart();
        $quantity = (int) ($validated['quantity'] ?? 1);

        if (isset($cart[$design->id])) {
            $cart[$design->id]['quantity'] = min((int) $cart[$design->id]['quantity'] + $quantity, 50);
            $cart[$design->id]['price'] = $design->price;
            $cart[$design->id]['name'] = $design->name;
            $cart[$design->id]['image'] = $design->image;
        } else {
            $cart[$design->id] = [
                'id' => $design->id,
                'tenant_id' => $design->tenant_id,
                'name' => $design->name,
                'price' => $design->price,
                'quantity' => $quantity,
                'image' => $design->image,
            ];
        }

        StorefrontContext::putCart($cart);

        return redirect()->to(storefront_route('cart'))
            ->with('success', $design->name . ' added to cart!');
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'design_id' => 'required|integer',
            'quantity' => 'required|integer|min:1|max:50',
        ]);

        $design = StorefrontContext::designsQuery()->findOrFail($validated['design_id']);
        $cart = StorefrontContext::cart();

        if (isset($cart[$design->id])) {
            $cart[$design->id]['quantity'] = (int) $validated['quantity'];
            $cart[$design->id]['price'] = $design->price;
            $cart[$design->id]['name'] = $design->name;
            $cart[$design->id]['image'] = $design->image;
            StorefrontContext::putCart($cart);
        }

        $validatedCart = StorefrontContext::validatedCart();
        $totals = StorefrontContext::cartTotals($validatedCart);

        return response()->json([
            'success' => true,
            'count' => count($validatedCart),
            'subtotal' => $totals['subtotal'],
            'tax' => $totals['tax'],
            'delivery_fee' => $totals['delivery_fee'],
            'total' => $totals['total'],
        ]);
    }

    public function remove(Request $request)
    {
        // Read by route-parameter name: on /shop/{tenantSlug}/... routes a
        // positional $designId argument receives the tenant slug instead.
        $cart = StorefrontContext::cart();
        unset($cart[$request->route('designId')]);
        StorefrontContext::putCart($cart);

        return redirect()->to(storefront_route('cart'))
            ->with('success', 'Item removed from cart!');
    }

    public function clear()
    {
        StorefrontContext::forgetCart();

        return redirect()->to(storefront_route('cart'))
            ->with('success', 'Cart cleared!');
    }
}

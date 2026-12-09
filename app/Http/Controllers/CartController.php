<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    /**
     * Retrieve or create active cart for user/session
     */
    protected function getCart(Request $request): Cart
    {
        if (Auth::check()) {
            return Cart::firstOrCreate(['user_id' => Auth::id()]);
        }

        $sessionId = $request->session()->getId();
        return Cart::firstOrCreate(['session_id' => $sessionId]);
    }

    public function index(Request $request)
    {
        $cart = $this->getCart($request)->load([
            'items.productVariant.product.primaryImage'
        ]);

        $invalidItemIds = $cart->items
            ->filter(function ($item) {
                $variant = $item->productVariant;
                return !$variant
                    || !$variant->is_active
                    || !$variant->product
                    || $variant->product->trashed()
                    || !$variant->product->is_active
                    || (int) $item->quantity < 1;
            })
            ->pluck('id');

        if ($invalidItemIds->isNotEmpty()) {
            CartItem::whereIn('id', $invalidItemIds)->delete();
            $cart->load(['items.productVariant.product.primaryImage']);
            session()->flash('info', 'Beberapa produk di keranjang Anda sudah tidak tersedia dan otomatis dihapus.');
        }

        return view('shop.cart', compact('cart'));
    }

    public function add(Request $request)
    {
        $validated = $request->validate([
            'variant_id' => ['required', \Illuminate\Validation\Rule::exists('product_variants', 'id')->whereNull('deleted_at')],
            'quantity' => ['required', 'integer', 'min:1'],
        ], [
            'variant_id.required' => 'Pilihlah variasi ukuran dan warna produk terlebih dahulu.',
            'quantity.min' => 'Jumlah pembelian minimal 1 pcs.',
        ]);

        /** @var ProductVariant $variant */
        $variant = ProductVariant::with('product')->findOrFail($validated['variant_id']);

        if (!$variant->is_active || !$variant->product || $variant->product->trashed() || !$variant->product->is_active) {
            return back()->with('error', 'Produk ini sedang tidak aktif atau sudah dihapus.');
        }

        $cart = $this->getCart($request);
        $cartItem = CartItem::where('cart_id', $cart->id)
            ->where('product_variant_id', $variant->id)
            ->first();

        $currentQtyInCart = $cartItem ? $cartItem->quantity : 0;
        $requestedTotalQty = $currentQtyInCart + $validated['quantity'];

        // Strict backend stock validation
        if ($requestedTotalQty > $variant->available_stock) {
            $available = $variant->available_stock;
            if ($available <= 0) {
                return back()->with('error', "Maaf, stok untuk SKU {$variant->sku} ({$variant->size}/{$variant->color}) saat ini habis.");
            }

            return back()->with('error', "Stok tidak mencukupi. Anda sudah memiliki {$currentQtyInCart} item di keranjang, dan stok tersedia hanya tersisa {$available} pcs.");
        }

        if ($cartItem) {
            $cartItem->quantity = $requestedTotalQty;
            $cartItem->save();
        } else {
            CartItem::create([
                'cart_id' => $cart->id,
                'product_variant_id' => $variant->id,
                'quantity' => $validated['quantity'],
            ]);
        }

        return redirect()->route('cart.index')
            ->with('success', "Item {$variant->product->name} ({$variant->size} - {$variant->color}) berhasil ditambahkan ke keranjang.");
    }

    public function update(Request $request, CartItem $item)
    {
        $cart = $this->getCart($request);
        if ($item->cart_id !== $cart->id) {
            abort(403, 'Anda tidak berhak mengubah item keranjang ini.');
        }

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ], [
            'quantity.required' => 'Jumlah produk wajib diisi.',
            'quantity.integer' => 'Jumlah produk harus berupa bilangan bulat.',
            'quantity.min' => 'Jumlah pembelian minimal 1 pcs.',
        ]);

        $variant = $item->productVariant;
        if (!$variant || !$variant->is_active || !$variant->product || $variant->product->trashed() || !$variant->product->is_active) {
            return back()->with('error', 'Produk ini sudah tidak aktif atau telah dihapus.');
        }

        if ($validated['quantity'] > $variant->available_stock) {
            return back()->with('error', "Stok tidak mencukupi untuk varian {$variant->sku}. Tersedia hanya {$variant->available_stock} pcs.");
        }

        $item->quantity = $validated['quantity'];
        $item->save();

        return back()->with('success', 'Jumlah produk di keranjang berhasil diperbarui.');
    }

    public function remove(Request $request, CartItem $item)
    {
        $cart = $this->getCart($request);
        if ($item->cart_id !== $cart->id) {
            abort(403, 'Anda tidak berhak menghapus item keranjang ini.');
        }

        $item->delete();
        return back()->with('success', 'Item berhasil dihapus dari keranjang.');
    }
}

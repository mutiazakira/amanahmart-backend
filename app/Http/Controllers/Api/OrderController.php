<?php

    namespace App\Http\Controllers\Api;

    use App\Http\Controllers\Controller;
    use App\Models\Order;
    use App\Models\OrderItem;
    use App\Models\Product;
    use Illuminate\Http\Request;
    use Illuminate\Support\Facades\DB;

    class OrderController extends Controller
    {
        // Menampilkan semua order milik user yang login
        public function index(Request $request)
        {
            $orders = Order::with('items.product')
                ->where('user_id', $request->user()->id)
                ->latest()
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Riwayat order berhasil diambil',
                'data' => $orders
            ]);
        }

        // Checkout
        public function store(Request $request)
        {
            $request->validate([
                'tanggal' => 'required|date',
                'items' => 'required|array|min:1',
                'items.*.product_id' => 'required|exists:products,id',
                'items.*.qty' => 'required|integer|min:1',
            ]);

            DB::beginTransaction();

            try {

                $order = Order::create([
                    'user_id' => $request->user()->id,
                    'tanggal' => $request->tanggal,
                    'total' => 0,
                    'status' => 'pending',
                ]);

                $total = 0;

                foreach ($request->items as $item) {

                    $product = Product::findOrFail($item['product_id']);

                    $subtotal = $product->harga * $item['qty'];

                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'qty' => $item['qty'],
                        'harga' => $product->harga,
                        'subtotal' => $subtotal,
                    ]);

                    $total += $subtotal;

                    // Kurangi stok
                    $product->stok -= $item['qty'];
                    $product->save();
                }

                $order->update([
                    'total' => $total
                ]);

                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'Checkout berhasil',
                    'data' => $order->load('items.product')
                ], 201);

            } catch (\Exception $e) {

                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 500);

            }
        }

        // Detail order
        public function show(string $id)
        {
            $order = Order::with('items.product')->find($id);

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order tidak ditemukan'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Detail order',
                'data' => $order
            ]);
        }

        // Update status order
        public function update(Request $request, string $id)
        {
            $order = Order::find($id);

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order tidak ditemukan'
                ], 404);
            }

            $request->validate([
                'status' => 'required|string'
            ]);

            $order->update([
                'status' => $request->status
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Status order berhasil diubah',
                'data' => $order
            ]);
        }

        // Hapus order
        public function destroy(string $id)
        {
            $order = Order::find($id);

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order tidak ditemukan'
                ], 404);
            }

            $order->delete();

            return response()->json([
                'success' => true,
                'message' => 'Order berhasil dihapus'
            ]);
        }
    }
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Xendit\Configuration;
use Xendit\Invoice\InvoiceApi;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        // 1. Validasi input
        $request->validate([
            'name'             => 'required|string',
            'phone'            => 'required|string',
            'address'          => 'required|string',
            'items'            => 'required|array|min:1',
            'items.*.id'       => 'required|integer',
            'items.*.name'     => 'required|string',
            'items.*.price'    => 'required|numeric',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        // 2. Hitung total harga
        $total = collect($request->items)->sum(
            fn($item) => $item['price'] * $item['quantity']
        );

        // 3. Simpan order ke database
        $order = Order::create([
            'name'        => $request->name,
            'phone'       => $request->phone,
            'address'     => $request->address,
            'total_price' => $total,
            'status'      => 'pending',
        ]);

// 4. Simpan order items + kurangi stock
foreach ($request->items as $item) {
    OrderItem::create([
        'order_id'     => $order->id,
        'product_id'   => $item['id'],
        'product_name' => $item['name'],
        'price'        => $item['price'],
        'quantity'     => $item['quantity'],
        'subtotal'     => $item['price'] * $item['quantity'],
    ]);

    // Kurangi stock produk
    $product = \App\Models\Product::find($item['id']);
    if ($product) {
        $product->decrement('stock', $item['quantity']);
    }
}

// 5. Buat invoice di Xendit
Configuration::setXenditKey(config('xendit.secret_key'));
        $invoiceApi = new InvoiceApi();

        $frontendUrl = config('xendit.frontend_url');

        $invoiceData = [
            'external_id'          => 'order-' . $order->id . '-' . time(),
            'amount'               => (int) $total,
            'payer_email'          => $request->phone . '@kainnesse.com',
            'description'          => 'Pembayaran Order #' . $order->id . ' - Kainnesse Store',
            'success_redirect_url' => $frontendUrl . '/payment/success?order_id=' . $order->id,
            'failure_redirect_url' => $frontendUrl . '/payment/failed?order_id=' . $order->id,
            'currency'             => 'IDR',
            'items'                => collect($request->items)->map(fn($item) => [
                'name'     => $item['name'],
                'quantity' => $item['quantity'],
                'price'    => (int) $item['price'],
            ])->toArray(),
        ];

        $invoice = $invoiceApi->createInvoice($invoiceData);

        // 6. Simpan xendit_invoice_id dan payment_url ke order
        $order->update([
            'xendit_invoice_id' => $invoice['id'],
            'payment_url'       => $invoice['invoice_url'],
        ]);

        return response()->json([
            'message'     => 'Order berhasil dibuat',
            'order_id'    => $order->id,
            'payment_url' => $invoice['invoice_url'],
        ], 201);
    }

    public function webhook(Request $request)
    {
        // Verifikasi token dari Xendit
        $webhookToken = $request->header('x-callback-token');
        if ($webhookToken !== config('xendit.webhook_token')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $status     = $request->input('status');
        $externalId = $request->input('external_id');

        // Ambil order_id dari external_id (format: "order-{id}-{timestamp}")
        $orderId = explode('-', $externalId)[1] ?? null;
        $order   = Order::find($orderId);

        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        // Update status order
        $order->update([
            'status' => match($status) {
                'PAID'    => 'processing',
                'EXPIRED' => 'cancelled',
                default   => 'pending',
            }
        ]);

        return response()->json(['message' => 'OK']);
    }
}
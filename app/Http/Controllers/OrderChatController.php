<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\Rider;
use Illuminate\Http\Request;

class OrderChatController extends Controller
{
    public function store(Request $request, int $orderId)
    {
        $data = $request->validate([
            'pesan'       => ['required', 'string', 'max:1000'],
            'kode_lacak'  => ['nullable', 'string', 'max:30'],
            'sender_role' => ['nullable', 'in:pelanggan,seller,rider,admin'],
            'sender_name' => ['nullable', 'string', 'max:120'],
        ]);

        $order = Order::findOrFail($orderId);
        $user = $request->user();

        if ($user) {
            $rider = Rider::where('user_id', $user->id)->first();
            $isRiderAssigned = $rider && (int) $order->rider_id === (int) $rider->id;
            $adminEmails = array_map('strtolower', config('kuorder.admin_emails', []));
            $isAdmin = $user->role === 'admin' || in_array(strtolower($user->email), $adminEmails, true);
            $isKasir = $user->role === 'kasir';

            if ($isRiderAssigned) {
                $senderRole = 'rider';
                $senderName = $rider->nama ?: $user->name;
            } elseif ($isAdmin) {
                $senderRole = 'admin';
                $senderName = $user->name;
            } elseif ($isKasir) {
                $senderRole = 'admin';
                $senderName = $user->name;
            } elseif ((int) $order->dibuat_oleh === (int) $user->id) {
                $senderRole = $user->role === 'seller' ? 'seller' : 'pelanggan';
                $senderName = $user->name;
            } else {
                $kodeInput = strtoupper(trim((string) ($data['kode_lacak'] ?? $request->session()->get('ku_kode', ''))));
                if ($kodeInput !== '' && strtoupper($order->kode) === $kodeInput) {
                    $senderRole = $user->role === 'seller' ? 'seller' : 'pelanggan';
                    $senderName = $user->name;
                } else {
                    return redirect()->back()->with('toast', 'Anda tidak memiliki akses chat pada order ini.');
                }
            }
        } else {
            $kodeInput = strtoupper(trim((string) ($data['kode_lacak'] ?? $request->session()->get('ku_kode', ''))));
            if ($kodeInput === '' || strtoupper($order->kode) !== $kodeInput) {
                return redirect()->back()->with('toast', 'Kode pesanan tidak valid untuk mengirim chat.');
            }
            $senderRole = 'pelanggan';
            $senderName = trim((string) ($data['sender_name'] ?? '')) ?: ($order->pengirim_nama ?: 'Pelanggan');
        }

        $now = (int) round(microtime(true) * 1000);

        OrderMessage::create([
            'order_id'       => $order->id,
            'sender_user_id' => $user?->id,
            'sender_role'    => $senderRole,
            'sender_name'    => $senderName,
            'pesan'          => trim($data['pesan']),
            'dikirim_at'     => $now,
        ]);

        if (! $user) {
            $request->session()->put('ku_kode', strtoupper($order->kode));
        }

        return redirect()->back()->with('toast', 'Pesan terkirim.');
    }
}
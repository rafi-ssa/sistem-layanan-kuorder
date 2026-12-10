<?php

namespace App\Http\Controllers;

use App\Models\AdminChat;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminChatController extends Controller
{
    private function isAdmin($user): bool
    {
        if (! $user) {
            return false;
        }
        $adminEmails = array_map('strtolower', config('kuorder.admin_emails', []));

        return ($user->role ?? '') === 'admin' || in_array(strtolower((string) ($user->email ?? '')), $adminEmails, true);
    }

    private function getOrCreateGuestToken(Request $request): string
    {
        $token = (string) $request->session()->get('ku_admin_chat_token', '');
        if ($token === '') {
            $token = Str::random(32);
            $request->session()->put('ku_admin_chat_token', $token);
        }

        return $token;
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $admin = $this->isAdmin($user);
        $token = $this->getOrCreateGuestToken($request);

        if ($admin) {
            $selectedToken = trim((string) $request->query('token', ''));
            $threads = AdminChat::select('guest_token', 'sender_name')
                ->where('sender_role', 'pelanggan')
                ->orderByDesc('id')
                ->get()
                ->unique('guest_token')
                ->values();

            if ($selectedToken !== '' && ! $threads->contains('guest_token', $selectedToken)) {
                $selectedToken = '';
            }

            if ($selectedToken === '' && $threads->isNotEmpty()) {
                $selectedToken = (string) $threads->first()->guest_token;
            }

            $messages = $selectedToken !== ''
                ? AdminChat::where('guest_token', $selectedToken)->orderBy('dikirim_at')->get()
                : collect();

            return response()->json([
                'ok' => true,
                'is_admin' => true,
                'threads' => $threads,
                'active_token' => $selectedToken,
                'messages' => $messages,
            ]);
        }

        $messages = AdminChat::where('guest_token', $token)
            ->orderBy('dikirim_at')
            ->get();

        return response()->json([
            'ok' => true,
            'is_admin' => false,
            'active_token' => $token,
            'messages' => $messages,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'pesan' => ['required', 'string', 'max:1000'],
            'nama' => ['nullable', 'string', 'max:120'],
            'guest_token' => ['nullable', 'string', 'max:64', 'alpha_num'],
        ]);

        $user = $request->user();
        $admin = $this->isAdmin($user);
        $now = (int) round(microtime(true) * 1000);

        if ($admin) {
            $targetToken = trim((string) ($data['guest_token'] ?? ''));
            if ($targetToken === '') {
                return response()->json(['ok' => false, 'message' => 'Pilih percakapan pelanggan terlebih dahulu.'], 422);
            }

            $msg = AdminChat::create([
                'guest_token' => $targetToken,
                'sender_name' => $user->name ?: 'Admin',
                'sender_role' => 'admin',
                'sender_user_id' => $user->id,
                'pesan' => trim($data['pesan']),
                'dikirim_at' => $now,
            ]);
        } else {
            $token = $this->getOrCreateGuestToken($request);
            $nama = trim((string) ($data['nama'] ?? ''))
                ?: ($user?->name ?: (string) $request->session()->get('ku_chat_nama', 'Pelanggan'));

            $request->session()->put('ku_chat_nama', $nama);

            $msg = AdminChat::create([
                'guest_token' => $token,
                'sender_name' => $nama,
                'sender_role' => 'pelanggan',
                'sender_user_id' => $user?->id,
                'pesan' => trim($data['pesan']),
                'dikirim_at' => $now,
            ]);
        }

        return response()->json([
            'ok' => true,
            'message' => $msg,
        ]);
    }
}
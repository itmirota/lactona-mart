<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use App\Services\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VoucherController extends Controller
{
    public function index(): View
    {
        $vouchers = Voucher::with(['discount', 'usages'])->latest()->paginate(15);

        return view('admin.vouchers.index', compact('vouchers'));
    }

    public function create(): View
    {
        return view('admin.vouchers.create');
    }
    
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'event_name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'usage_type' => ['required', 'in:single,reusable'],

            'code_prefix' => [
                'exclude_unless:usage_type,single',
                'nullable',
                'string',
                'max:20',
                'regex:/^[A-Za-z0-9-]+$/',
            ],

            'total_vouchers' => [
                'exclude_unless:usage_type,single',
                'required',
                'integer',
                'min:1',
                'max:10000',
            ],

            'voucher_code' => [
                'exclude_unless:usage_type,reusable',
                'required',
                'string',
                'max:80',
                'regex:/^[A-Za-z0-9_-]+$/',
            ],

            'max_uses' => [
                'exclude_unless:usage_type,reusable',
                'nullable',
                'integer',
                'min:1',
                'max:1000000',
            ],
        ]);

        $voucher = DB::transaction(function () use ($validated) {
            $type = $validated['usage_type'];

            if ($type === 'reusable') {
                $code = strtoupper(trim($validated['voucher_code']));

                $existing = Voucher::query()
                    ->get(['codes'])
                    ->flatMap(fn (Voucher $voucher) => $voucher->codes ?? [])
                    ->map(fn ($existingCode) => strtoupper($existingCode));

                if ($existing->contains($code)) {
                    throw ValidationException::withMessages([
                        'voucher_code' => 'Kode voucher tersebut sudah digunakan. Pilih kode lain.',
                    ]);
                }

                $voucher = Voucher::create([
                    'event_name' => $validated['event_name'],
                    'description' => $validated['description'] ?? null,
                    'code_prefix' => null,
                    'total_vouchers' => 1,
                    'codes' => [$code],
                    'usage_type' => 'reusable',
                    'max_uses' => $validated['max_uses'] ?? null,
                ]);
            } else {
                $prefix = strtoupper(trim($validated['code_prefix'] ?? ''));

                $codes = [];
                $existing = Voucher::query()->get(['codes'])
                    ->flatMap(fn (Voucher $voucher) => $voucher->codes ?? [])
                    ->flip()
                    ->all();

                while (count($codes) < (int) $validated['total_vouchers']) {
                    $code = ($prefix !== '' ? $prefix.'-' : '')
                        .strtoupper(bin2hex(random_bytes(5)));

                    if (isset($existing[$code])) {
                        continue;
                    }

                    $existing[$code] = true;
                    $codes[] = $code;
                }

                $voucher = Voucher::create([
                    'event_name' => $validated['event_name'],
                    'description' => $validated['description'] ?? null,
                    'code_prefix' => $prefix ?: null,
                    'total_vouchers' => count($codes),
                    'codes' => $codes,
                    'usage_type' => 'single',
                    'max_uses' => null,
                ]);
            }

            ActivityLogger::log(
                'created',
                'Voucher',
                "Membuat voucher {$voucher->event_name}",
                $voucher,
                [
                    'event_name' => $voucher->event_name,
                    'usage_type' => $voucher->usage_type,
                    'total_vouchers' => $voucher->total_vouchers,
                    'max_uses' => $voucher->max_uses,
                ]
            );

            return $voucher;
        });

        return redirect()
            ->route('admin.vouchers.index')
            ->with('success', 'Voucher berhasil dibuat.');
    }
    
    public function download(Voucher $voucher): StreamedResponse
    {
        $filename = 'voucher-'.str($voucher->event_name)->slug().'.csv';

        return response()->streamDownload(function () use ($voucher): void {
            $output = fopen('php://output', 'w');

            // BOM agar karakter UTF-8 terbaca dengan benar di Excel.
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

            // Judul event pada baris pertama.
            fputcsv($output, [$voucher->event_name]);

            // Baris berikutnya hanya berisi kode voucher.
            foreach ($voucher->codes as $code) {
                fputcsv($output, [$code]);
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        if ($voucher->discount()->exists() || $voucher->usages()->exists()) {
            throw ValidationException::withMessages([
                'voucher' => 'Batch tidak dapat dihapus karena sudah terhubung ke promo atau memiliki kode yang digunakan.',
            ]);
        }

        $voucher->delete();

        return redirect()->route('admin.vouchers.index')->with('success', 'Batch voucher berhasil dihapus.');
    }
}

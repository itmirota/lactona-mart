<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Notifications\AdminDashboardNotification;
use App\Services\AdminDashboardNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

class AdminDashboardNotificationController extends Controller
{
    public function __construct(private readonly AdminDashboardNotificationService $notifications) {}

    public function updates(Request $request): JsonResponse
    {
        $this->authorizeNotifications($request);
        $this->notifications->synchronizeAlerts();

        [$start, $end] = $this->periodRange($request);
        $totalOrders = Order::query()
            ->whereBetween('created_at', [$start, $end])
            ->count();

        return response()->json($this->notifications->dashboardSnapshot($request->user(), $totalOrders));
    }

    public function markAsRead(Request $request, string $notification): JsonResponse
    {
        $this->authorizeNotifications($request);
        $storedNotification = $request->user()->notifications()
            ->where('type', AdminDashboardNotification::class)
            ->whereKey($notification)
            ->firstOrFail();
        $storedNotification->markAsRead();

        return response()->json([
            'success' => true,
            'unreadCount' => $request->user()->unreadNotifications()
                ->where('type', AdminDashboardNotification::class)
                ->count(),
        ]);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function periodRange(Request $request): array
    {
        $period = $request->query('period', '30days');
        $now = now();

        if ($period === 'custom') {
            $startDate = $request->query('start_date');
            $endDate = $request->query('end_date');

            if (is_string($startDate) && is_string($endDate)) {
                $validator = Validator::make([
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                ], [
                    'start_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:end_date'],
                    'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date', 'before_or_equal:today'],
                ]);

                if ($validator->passes()) {
                    $validatedDates = $validator->validated();

                    return [
                        Carbon::parse($validatedDates['start_date'])->startOfDay(),
                        Carbon::parse($validatedDates['end_date'])->endOfDay(),
                    ];
                }
            }
        }

        $start = match ($period) {
            'today' => $now->copy()->startOfDay(),
            '7days' => $now->copy()->subDays(6)->startOfDay(),
            'month' => $now->copy()->startOfMonth(),
            'year' => $now->copy()->startOfYear(),
            default => $now->copy()->subDays(29)->startOfDay(),
        };

        return [$start, $now];
    }

    private function authorizeNotifications(Request $request): void
    {
        abort_unless($request->user()->canAny([
            'dashboard.view',
            'orders.manage',
            'products.manage',
            'vouchers.manage',
        ]), 403);
    }
}

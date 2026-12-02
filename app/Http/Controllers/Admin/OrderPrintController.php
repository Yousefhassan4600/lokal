<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Filament\Facades\Filament;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OrderPrintController extends Controller
{
    public function receipt(Request $request, Order $order): View
    {
        $this->authorizeAdmin($request);

        return view('filament.store.pages.receipt', compact('order'));
    }

    public function thermal(Request $request, Order $order): View
    {
        $this->authorizeAdmin($request);

        return view('filament.store.pages.thermal-receipt', compact('order'));
    }

    public function preparation(Request $request, Order $order): View
    {
        $this->authorizeAdmin($request);

        return view('filament.store.pages.preparation', compact('order'));
    }

    public function bulk(Request $request): View
    {
        $this->authorizeAdmin($request);
        $ids = array_values(array_unique(array_filter(explode(',', (string) $request->query('orders')), fn ($id) => ctype_digit($id))));
        abort_if(count($ids) > 100, 422);
        $orders = Order::whereIn('id', $ids)->get();

        return view('filament.store.pages.bulk-receipt', compact('orders'));
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->canAccessPanel(Filament::getPanel('admin')), 403);
    }
}

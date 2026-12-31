<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BabelShipment;
use App\Models\Order;
use App\Services\BabelShipmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BabelShipmentController extends Controller
{
    public function __construct(private readonly BabelShipmentService $service) {}

    public function store(Request $request, Order $order): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);
        $data = $request->validate([
            'weight_kg' => ['required', 'integer', 'between:1,100'],
            'pickup_type' => ['required', Rule::in(['address', 'hub'])],
            'cod_amount' => ['required', 'numeric', 'decimal:0,2', 'between:0,99999999.99'],
            'syp_denomination' => ['nullable', Rule::in(['old', 'new'])],
            'confirm_receiver' => ['accepted'],
            'confirm_library_pays' => ['accepted'],
            'confirm_no_existing_shipment' => ['accepted'],
        ]);
        $shipment = $this->service->create($order, $request->user(), $data);

        return match ($shipment->state) {
            BabelShipment::REGISTERED => back()->with('success', 'سُجّلت الشحنة وبوليصتها في بابل. لم تتغير حالة الطلب أو الدفع أو المخزون.'),
            BabelShipment::REJECTED => back()->withErrors(['babel' => 'رفضت بابل الشحنة. راجع مرجع المحاولة مع بابل؛ لا تُنشئ شحنة أخرى قبل التحقق.']),
            default => back()->withErrors(['babel' => 'نتيجة الشحنة غير مؤكدة؛ قد تكون سُجّلت في بابل. راجع مرجع المحاولة ولا تعِد إرسالها.']),
        };
    }

    public function track(Request $request, Order $order): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);
        $this->service->track($order, $request->user());

        return back()->with('success', 'حُدّثت حالة تتبّع بابل فقط. لم تتغير حالة الطلب أو الدفع.');
    }
}

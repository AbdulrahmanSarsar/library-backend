@php
    $babelShipment = \App\Models\BabelShipment::query()->where('order_id', $order->id)->first();
    $babelConfigured = app(\App\Services\BabelClient::class)->configured();
    $babelPaid = $order->payment_status === \App\Enums\PaymentStatus::Paid;
    $babelCanCollect = $babelPaid || $order->payment_method === \App\Enums\PaymentMethod::CashOnDelivery;
    $babelStatuses = [
        'Created' => 'تم تسجيل الشحنة',
        'ChangedReceiver' => 'تعدّلت بيانات المستلم',
        'ArrivedToHub' => 'وصلت إلى مركز بابل',
        'EnRoute' => 'بالطريق بين المراكز',
        'DeliveryContact' => 'التواصل مع المستلم',
        'DeliveryFailed' => 'تعذّر التسليم',
        'CreatedFollowupShipment' => 'أُنشئت شحنة متابعة',
        'OutForDelivery' => 'خرجت للتسليم',
        'Delivered' => 'تم التسليم',
        'ReturnedToSender' => 'رجعت إلى المرسل',
        'Disposed' => 'تم إتلافها',
        'ShipmentLost' => 'الشحنة مفقودة',
    ];
@endphp
<section class="card p-6 space-y-4 no-print">
    <h2 class="font-bold">الشحن عبر بابل إكسبرس</h2>
    @error('babel')<p class="rounded-lg bg-amber-50 border border-amber-200 p-3 text-sm text-amber-900">{{ $message }}</p>@enderror
    @if($babelShipment)
        <div class="space-y-2 text-sm">
            <p><b>مرجع المحاولة:</b> <span dir="ltr" class="break-all">{{ $babelShipment->reference }}</span></p>
            @if($babelShipment->state === \App\Models\BabelShipment::REGISTERED)
                <p><b>رقم البوليصة:</b> <span dir="ltr" class="break-all">{{ $babelShipment->awb }}</span></p>
                <p><b>حالة بابل:</b> {{ $babelStatuses[$babelShipment->carrier_status] ?? 'غير متاحة' }}</p>
                @if($babelShipment->tracking_checked_at)<p class="muted">آخر تحديث تتبّع: {{ $babelShipment->tracking_checked_at->format('Y-m-d H:i') }}</p>@endif
                @if($babelConfigured)
                <form method="POST" action="{{ route('admin.orders.babel.track', $order) }}">
                    @csrf
                    <button class="btn-secondary w-full">تحديث تتبّع بابل</button>
                </form>
                @endif
            @elseif($babelShipment->state === \App\Models\BabelShipment::REJECTED)
                <p class="text-red-700 font-bold">رفضت بابل المحاولة. راجع بابل باستخدام المرجع قبل أي محاولة أخرى.</p>
            @else
                <p class="text-amber-800 font-bold">النتيجة غير مؤكدة؛ قد تكون الشحنة أُنشئت. لا تعاود إرسالها؛ تحقّق من المرجع في بابل.</p>
            @endif
            <div class="muted">وزن الشحنة: {{ $babelShipment->weight_kg }} كغ · التحصيل: {{ number_format((float) $babelShipment->cod_amount, 2) }} ل.س {{ $babelShipment->is_new_syp ? 'جديدة' : 'قديمة' }}</div>
        </div>
    @elseif(! $babelConfigured)
        <p class="muted text-sm">خدمة بابل غير مفعّلة؛ تُضبط بيانات حساب المكتبة على الخادم.</p>
    @elseif($order->status !== \App\Enums\OrderStatus::Preparing)
        <p class="muted text-sm">إنشاء بوليصة متاح للطلبات قيد التجهيز فقط.</p>
    @elseif(! $babelCanCollect)
        <p class="muted text-sm">تحقّق من الدفع الإلكتروني غير المؤكد قبل الشحن.</p>
    @else
        <p class="text-sm muted">إنشاء بوليصة فعلية لدى بابل إجراء يدوي منفصل عن حالة الطلب. لا يخصم الكتب أو يغيّر الدفع.</p>
        <form method="POST" action="{{ route('admin.orders.babel.store', $order) }}" class="space-y-3" onsubmit="return confirm('تأكيد إنشاء شحنة فعلية في بابل إكسبرس بهذا المبلغ والبيانات؟')">
            @csrf
            <div class="space-y-1">
                <label for="babel-weight" class="text-sm font-bold">وزن الطرد الفعلي (كغ كاملة، يُقرّب للأعلى)</label>
                <input id="babel-weight" class="field" type="number" name="weight_kg" min="1" max="100" step="1" required value="{{ old('weight_kg') }}">
                @error('weight_kg')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
            </div>
            <div class="space-y-1">
                <label for="babel-pickup" class="text-sm font-bold">طريقة تسليم الطرد لبابل</label>
                <select id="babel-pickup" name="pickup_type" required class="field">
                    <option value="" disabled @selected(!old('pickup_type'))>اختر الطريقة</option>
                    <option value="address" @selected(old('pickup_type') === 'address')>استلام من عنوان المكتبة المسجّل لدى بابل</option>
                    <option value="hub" @selected(old('pickup_type') === 'hub')>إيصال الطرد إلى مركز بابل</option>
                </select>
                @error('pickup_type')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
            </div>
            @if($babelPaid)
                <p class="text-sm"><b>المبلغ الذي سيحصّله السائق:</b> 0 ل.س (الطلب مدفوع)</p>
                <input type="hidden" name="cod_amount" value="0">
            @else
                <div class="space-y-1">
                    <label for="babel-cod" class="text-sm font-bold">أكّد مبلغ التحصيل — {{ number_format((float) $order->total_price,2) }} ل.س</label>
                    <input id="babel-cod" type="number" name="cod_amount" class="field" required min="0" max="99999999.99" step="0.01" value="{{ old('cod_amount') }}">
                    @error('cod_amount')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
                </div>
                <div class="space-y-1">
                    <label for="babel-syp" class="text-sm font-bold">فئة الليرة المستخدمة في مبلغ الطلب</label>
                    <select id="babel-syp" class="field" name="syp_denomination" required>
                        <option value="" disabled @selected(! old('syp_denomination'))>حدّد الفئة الصحيحة (لا تحويل آلي)</option>
                        <option value="old" @selected(old('syp_denomination') === 'old')>الليرة السورية القديمة</option>
                        <option value="new" @selected(old('syp_denomination') === 'new')>الليرة السورية الجديدة</option>
                    </select>
                    @error('syp_denomination')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
                </div>
            @endif
            <label class="flex gap-2 items-start text-sm">
                <input type="checkbox" name="confirm_receiver" value="1" required>
                راجعت اسم ورقم هاتف المستعير والعنوان والموقع المدرج في الطلب؛ هذه بيانات التوصيل التي سترسل لبابل.
            </label>
            @error('confirm_receiver')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
            <label class="flex gap-2 items-start text-sm">
                <input type="checkbox" name="confirm_library_pays" value="1" required>
                أوافق على أن رسوم شركة الشحن تُحمّل على حساب المكتبة لدى بابل (قد تنشأ رسوم فعلية).
            </label>
            @error('confirm_library_pays')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
            <label class="flex gap-2 items-start text-sm">
                <input type="checkbox" name="confirm_no_existing_shipment" value="1" required>
                تأكدت من عدم وجود أي بوليصة أخرى لنفس الطلب، وسأراجع بابل إن لم تصل نتيجة واضحة.
            </label>
            @error('confirm_no_existing_shipment')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
            <button class="btn-primary w-full">إنشاء بوليصة بابل إكسبرس</button>
        </form>
    @endif
    <p class="muted text-xs">تتبّع بابل منفصل عن حالة الطلب. تُحدّث حالة الطلب والدفع عبر إجراءات المكتبة المعتادة بعد التحقق؛ لا إلغاء أو إعادة إرسال آليين.</p>
</section>

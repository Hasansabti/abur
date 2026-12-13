{{-- نوافذ الفاتورة وسند القبض والتذكرة وفاتورة المبيعات --}}
{{-- تُستدعى داخل حلقة الحجوزات وتستخدم متغيرات الصف مباشرة --}}

                                {{-- ===================== نافذة الفاتورة ===================== --}}
                                @php
                                    // رابط عام موقّع يفتح الفاتورة في الجوال بدون تسجيل دخول
                                    $invoiceQr = '';
                                    if (
                                        \Illuminate\Support\Facades\Route::has('invoice.public') &&
                                        class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class)
                                    ) {
                                        try {
                                            $invoiceQr = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
                                                ->size(110)->margin(0)->errorCorrection('M')
                                                ->generate(\Illuminate\Support\Facades\URL::signedRoute('invoice.public', ['booking' => $booking->id]));
                                        } catch (\Throwable $e) {
                                            $invoiceQr = '';
                                        }
                                    }
                                @endphp
                                <template x-teleport="body">
                                    <div x-show="modal === 'invoice'" x-transition.opacity.duration.200ms
                                        style="display:none" @click.self="close()" class="ab-overlay top text-right"
                                        dir="rtl">
                                        <template x-if="mounted.invoice">
                                            <div class="modal-pop max-w-4xl w-full mx-auto" @click.self="close()">
                                                <div class="flex justify-between items-center mb-3 gap-3">
                                                    <h3 class="text-white font-bold text-sm">فاتورة رقم
                                                        R{{ $booking->id }}</h3>
                                                    <div class="flex gap-2">
                                                        <button type="button"
                                                            onclick="printReceipt('receipt-{{ $booking->id }}')"
                                                            class="ab-btn ab-btn-primary">طباعة</button>
                                                        <button type="button" @click="close()" class="ab-btn">إغلاق
                                                            ✕</button>
                                                    </div>
                                                </div>

                                                <div class="rc" id="receipt-{{ $booking->id }}">
                                                    {{-- رأس الفاتورة: الشعار والوكالة | العنوان | رمز QR --}}
                                                    <div class="inv-head">
                                                        <div class="inv-agency">
                                                            @if ($agencyLogo)
                                                                <img src="{{ $agencyLogo }}" alt="">
                                                            @endif
                                                            <div class="rc-agency-name">{{ $agName }}</div>
                                                            @if ($licenseNo)
                                                                <div class="rc-small">رقم الترخيص: {{ $licenseNo }}</div>
                                                            @endif
                                                            @if ($crNo)
                                                                <div class="rc-small">السجل التجاري: {{ $crNo }}</div>
                                                            @endif
                                                        </div>
                                                        <div class="rc-title">فاتورة</div>
                                                        <div class="inv-qr">
                                                            @if ($invoiceQr)
                                                                <div class="rc-qr">{!! $invoiceQr !!}</div>
                                                                <div class="rc-small">امسح الرمز لعرض الفاتورة</div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    <div class="inv-contact">
                                                        @if (!empty($agencyObj?->phone))
                                                            <span>التواصل: <bdi dir="ltr">{{ $agencyObj->phone }}</bdi></span>
                                                        @endif
                                                        @if (!empty($agencyObj?->email))
                                                            <span dir="ltr">{{ $agencyObj->email }}</span>
                                                        @endif
                                                        @if (!empty($agencyObj?->address))
                                                            <span>{{ $agencyObj->address }}</span>
                                                        @endif
                                                    </div>

                                                    <table class="rc-meta">
                                                        <tr>
                                                            <td style="text-align:right">رقم فاتورة
                                                                <b>R{{ $booking->id }}</b>
                                                            </td>
                                                            <td style="text-align:center">أنشئ بواسطة المدير</td>
                                                            <td style="text-align:left">
                                                                تاريخ الإنشاء
                                                                <b>{{ $booking->created_at?->format('d/m/Y') }}</b>
                                                                @if ($hijri($booking->created_at))
                                                                    <br>{{ $hijri($booking->created_at) }}
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    </table>

                                                    {{-- بيانات العميل والرحلة --}}
                                                    <table>
                                                        <tr>
                                                            <th style="width:14%">السيد/السيدة</th>
                                                            <td colspan="3">{{ $booking->customer_name }}</td>
                                                            <th style="width:12%">الهاتف</th>
                                                            <td colspan="2" dir="ltr">
                                                                {{ $booking->customer_phone ?: '-' }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th colspan="2">وذلك عن الرحلة</th>
                                                            <th>المدينة</th>
                                                            <th>الفندق</th>
                                                            <th>الوجبات</th>
                                                            <th>شركة الطيران</th>
                                                            <th>الترانزيت</th>
                                                        </tr>
                                                        <tr>
                                                            <td colspan="2">{{ $trip->title ?? '-' }}</td>
                                                            <td>{{ $trip->to_city ?? ($trip->destination ?? '-') }}</td>
                                                            <td>{{ $trip->hotel_name ?? ($trip->hotel ?? '-') }}</td>
                                                            <td>{{ $mealText }}</td>
                                                            <td>{{ $trip->airline ?? ($trip->airline_name ?? '-') }}</td>
                                                            <td>{{ $trip->transit ?? '-' }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th colspan="2">تاريخ السفر</th>
                                                            <th>وقت السفر</th>
                                                            <th>تاريخ الرجوع</th>
                                                            <th>وقت الرجوع</th>
                                                            <th>عدد الأيام</th>
                                                            <th>الليالي</th>
                                                        </tr>
                                                        <tr>
                                                            <td colspan="2">{{ $dep?->format('Y-m-d') ?? '-' }}</td>
                                                            <td>{{ $timeOf($dep) }}</td>
                                                            <td>{{ $ret?->format('Y-m-d') ?? '-' }}</td>
                                                            <td>{{ $timeOf($ret) }}</td>
                                                            <td>{{ $tripDays ?? '-' }}</td>
                                                            <td>{{ $tripNights ?? '-' }}</td>
                                                        </tr>
                                                        @if (!empty($trip->description))
                                                            <tr>
                                                                <td colspan="7">
                                                                    {{ \Illuminate\Support\Str::limit(strip_tags($trip->description), 220) }}
                                                                </td>
                                                            </tr>
                                                        @endif
                                                        <tr>
                                                            <th colspan="2">عدد المسافرين</th>
                                                            <th>عدد الرجال</th>
                                                            <th>عدد النساء</th>
                                                            <th>عدد المقاعد</th>
                                                            <th>عدد الأسرة</th>
                                                            <th>نوع الغرف</th>
                                                        </tr>
                                                        <tr>
                                                            <td colspan="2">{{ $mainPassengers }}</td>
                                                            <td>{{ $menCount ?: '-' }}</td>
                                                            <td>{{ $womenCount ?: '-' }}</td>
                                                            <td>{{ $booking->bookingSeats->count() }}</td>
                                                            <td>{{ $mainPassengers }}</td>
                                                            <td>{{ $hasSharedSeat ? 'مشتركة' : 'خاصة' }}</td>
                                                        </tr>
                                                    </table>

                                                    {{-- المسافرون والأسعار --}}
                                                    <table>
                                                        <tr>
                                                            <th style="width:5%">#</th>
                                                            <th style="width:22%">الاسم</th>
                                                            <th style="width:16%">الهوية / Passport</th>
                                                            <th style="width:12%">سنة الميلاد</th>
                                                            <th style="width:7%">العمر</th>
                                                            <th>طلبات أخرى</th>
                                                            <th style="width:14%">السعر</th>
                                                        </tr>
                                                        @foreach ($booking->bookingSeats as $i => $seat)
                                                            @php
                                                                $line = $seatLines[$i] ?? [
                                                                    'base' => 0,
                                                                    'room' => 0,
                                                                    'extras' => [],
                                                                ];
                                                                $nid = trim(
                                                                    (string) ($seat->passenger_passport ??
                                                                        $seat->passenger_national_id),
                                                                );
                                                                // إظهار آخر 4 خانات فقط
                                                                $nid =
                                                                    $nid === '' ||
                                                                    $nid === '0000000000' ||
                                                                    str_starts_with($nid, '99000000')
                                                                        ? '-'
                                                                        : str_repeat('*', max(0, mb_strlen($nid) - 4))
                                                                            . mb_substr($nid, -4);
                                                                $birthRaw =
                                                                    $seat->passenger_birthdate ??
                                                                    ($seat->passenger_birth_date ??
                                                                        ($seat->date_of_birth ?? null));
                                                                $birth = $birthRaw
                                                                    ? \Carbon\Carbon::parse($birthRaw)
                                                                    : null;
                                                                $extrasTxt = $line['extras'];
                                                                if (
                                                                    ($seatsData[$i]['room_type'] ?? '') ===
                                                                    'additional'
                                                                ) {
                                                                    array_unshift($extrasTxt, 'مقعد إضافي');
                                                                } elseif (!empty($seatsData[$i]['is_shared'])) {
                                                                    array_unshift($extrasTxt, 'غرفة مشتركة');
                                                                }
                                                            @endphp
                                                            <tr>
                                                                <td>{{ $loop->iteration }}</td>
                                                                <td>{{ $seat->passenger_name }}</td>
                                                                <td dir="ltr">{{ $nid }}</td>
                                                                <td>{{ $birth?->format('Y') ?? '' }}</td>
                                                                <td>{{ $birth?->age ?? '' }}</td>
                                                                <td>{{ implode(' ، ', $extrasTxt) }}</td>
                                                                <td>{{ number_format($line['base'] + $line['room'], 2) }}
                                                                    ريال</td>
                                                            </tr>
                                                        @endforeach
                                                        <tr>
                                                            <td colspan="5" class="rc-empty"></td>
                                                            <th>المبلغ بدون ضريبة</th>
                                                            <td>{{ number_format($grossTotal, 2) }} ريال</td>
                                                        </tr>
                                                        @if ($extraPaidTotal > 0)
                                                            <tr>
                                                                <td colspan="5" class="rc-empty"></td>
                                                                <th>مدفوعات إضافية</th>
                                                                <td>{{ number_format($extraPaidTotal, 2) }} ريال</td>
                                                            </tr>
                                                        @endif
                                                        <tr>
                                                            <td colspan="5" class="rc-empty"></td>
                                                            <th>VAT (Z0)</th>
                                                            <td>{{ number_format($vatAmount, 2) }} ريال</td>
                                                        </tr>
                                                        <tr>
                                                            <td colspan="5" class="rc-empty"></td>
                                                            <th>المبلغ شامل الضريبة</th>
                                                            <td><b>{{ number_format($totalWithVat, 2) }} ريال</b></td>
                                                        </tr>
                                                        <tr>
                                                            <td colspan="5" class="rc-empty"></td>
                                                            <th>المبلغ المدفوع</th>
                                                            <td><b>{{ number_format($paidAmount, 2) }} ريال</b></td>
                                                        </tr>
                                                        @if ($paidAmount - $totalWithVat > 0.009)
                                                            <tr>
                                                                <td colspan="5" class="rc-empty"></td>
                                                                <th>مبلغ زائد للعميل (لم يُسترد)</th>
                                                                <td><b>{{ number_format($paidAmount - $totalWithVat, 2) }} ريال</b></td>
                                                            </tr>
                                                        @endif
                                                        @if ($remainingAmount > 0.009)
                                                            <tr>
                                                                <td colspan="5" class="rc-empty"></td>
                                                                <th>المتبقي</th>
                                                                <td>{{ number_format($remainingAmount, 2) }} ريال</td>
                                                            </tr>
                                                        @endif
                                                        @if ($refundsTotal > 0)
                                                            <tr>
                                                                <td colspan="5" class="rc-empty"></td>
                                                                <th>إجمالي المسترد للعميل</th>
                                                                <td>{{ number_format($refundsTotal, 2) }} ريال</td>
                                                            </tr>
                                                        @endif
                                                    </table>

                                                    {{-- الأرصدة --}}
                                                    <table>
                                                        <tr>
                                                            <th colspan="7" style="background:#777;color:#fff">الأرصدة
                                                            </th>
                                                        </tr>
                                                        <tr>
                                                            <th style="width:8%">ID</th>
                                                            <th style="width:13%">أنشئ بواسطة</th>
                                                            <th style="width:16%">تاريخ الإنشاء</th>
                                                            <th>الملاحظات</th>
                                                            <th style="width:12%">طريقة الدفع</th>
                                                            <th style="width:14%">المبلغ</th>
                                                            <th style="width:11%" class="no-print">سند القبض</th>
                                                        </tr>
                                                        @forelse ($paymentRows as $k => $pr)
                                                            <tr>
                                                                <td>{{ $pr['id'] }}</td>
                                                                <td>{{ $pr['by'] }}</td>
                                                                <td>
                                                                    {{ $pr['date'] ? \Carbon\Carbon::parse($pr['date'])->format('Y-m-d') : '' }}
                                                                    @if ($pr['date'] && $hijri($pr['date']))
                                                                        <br><span
                                                                            class="rc-small">{{ $hijri($pr['date']) }}</span>
                                                                    @endif
                                                                </td>
                                                                <td>{{ $pr['notes'] }}</td>
                                                                <td>{{ $pr['method'] }}</td>
                                                                <td>{{ number_format($pr['amount'], 2) }} ريال</td>
                                                                <td class="no-print">
                                                                    @if ($pr['amount'] > 0 && empty($pr['refund_id']))
                                                                        <button type="button"
                                                                            @click="cashRc = {{ $k }}; go('cash')"
                                                                            class="ab-btn ab-btn-primary"
                                                                            style="padding:.25rem .5rem;font-size:.65rem">سند
                                                                            قبض</button>
                                                                        @if (($pr['status'] ?? 'valid') !== 'valid')
                                                                            <div class="rc-small" style="color:#a11d1d;font-weight:700">
                                                                                {{ ['partial' => 'مسترد جزئياً', 'refunded' => 'مسترد بالكامل', 'cancelled' => 'ملغي'][$pr['status']] ?? '' }}
                                                                            </div>
                                                                        @endif
                                                                    @elseif (!empty($pr['refund_id']))
                                                                        <a href="{{ route('agency.bookings.refunds.print', [$pr['refund_id'], 'voucher']) }}"
                                                                            target="_blank" class="ab-btn ab-btn-danger"
                                                                            style="padding:.25rem .5rem;font-size:.65rem">سند
                                                                            صرف</a>
                                                                        @if (($pr['refund_type'] ?? '') === 'price_reduction')
                                                                            <a href="{{ route('agency.bookings.refunds.print', [$pr['refund_id'], 'credit_note']) }}"
                                                                                target="_blank" class="ab-btn mt-1"
                                                                                style="padding:.25rem .5rem;font-size:.65rem">إشعار
                                                                                دائن</a>
                                                                        @endif
                                                                    @else
                                                                        <span class="rc-small">-</span>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td colspan="7" class="rc-small">لا توجد دفعات مسجلة
                                                                    بعد.</td>
                                                            </tr>
                                                        @endforelse
                                                        <tr>
                                                            <td colspan="4" class="rc-empty"></td>
                                                            <th>المبلغ المدفوع</th>
                                                            <td>{{ number_format($paidAmount, 2) }} ريال</td>
                                                            <td class="rc-empty no-print"></td>
                                                        </tr>
                                                        <tr>
                                                            <td colspan="4" class="rc-empty"></td>
                                                            <th>المبلغ شامل الضريبة</th>
                                                            <td>{{ number_format($totalWithVat, 2) }} ريال</td>
                                                            <td class="rc-empty no-print"></td>
                                                        </tr>
                                                        <tr>
                                                            <td colspan="4" class="rc-empty"></td>
                                                            <th>المتبقي</th>
                                                            <td><b>{{ number_format($remainingAmount, 2) }} ريال</b></td>
                                                            <td class="rc-empty no-print"></td>
                                                        </tr>
                                                        @if ($paidAmount - $totalWithVat > 0.009)
                                                            <tr>
                                                                <td colspan="4" class="rc-empty"></td>
                                                                <th>زائد للعميل</th>
                                                                <td><b>{{ number_format($paidAmount - $totalWithVat, 2) }} ريال</b></td>
                                                                <td class="rc-empty no-print"></td>
                                                            </tr>
                                                        @endif
                                                    </table>

                                                    <div class="rc-notes" x-data="{ editing: false }">
    <div class="rc-notes-title" style="display:flex;align-items:center;justify-content:space-between;gap:8px">
        <span>ملاحظات هامة :</span>
        <span class="no-print" style="display:inline-flex;gap:6px">
            <button type="button" x-show="editing" style="display:none"
                @click="$refs.notesList.insertAdjacentHTML('beforeend', '<li>بند جديد</li>')"
                class="ab-btn" style="padding:.2rem .5rem;font-size:.65rem">+ بند</button>
            <button type="button"
                @click="editing = !editing; if (editing) $nextTick(() => $refs.notesList.focus())"
                class="ab-btn" :class="editing ? 'ab-btn-primary' : ''"
                style="padding:.2rem .5rem;font-size:.65rem"
                x-text="editing ? 'تم' : 'تعديل الملاحظات'"></button>
        </span>
    </div>
    <ul x-ref="notesList" :contenteditable="editing ? 'true' : 'false'"
        :class="editing ? 'rc-notes-edit' : ''">
        @foreach ($receiptNotes as $note)
            <li>{{ $note }}</li>
        @endforeach
    </ul>
</div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                                {{-- =================== نهاية نافذة الفاتورة =================== --}}

                                {{-- ===================== سند القبض ===================== --}}
                                @foreach ($paymentRows as $k => $pr)
                                    @if ($pr['amount'] > 0 && empty($pr['refund_id']))
                                        @php
                                            $prDate = $pr['date'] ? \Carbon\Carbon::parse($pr['date'])->setTimezone('Asia/Riyadh') : null;
                                            $year = $prDate?->format('Y') ?? now()->format('Y');
                                            $rcNo = is_numeric($pr['id']) ? sprintf('RCPT-%s-%07d', $year, $pr['id']) : $pr['id'];

                                            // المبلغ كتابةً (يتطلب إضافة intl)
                                            $amountWords = '';
                                            if (class_exists(\NumberFormatter::class)) {
                                                $spell = new \NumberFormatter('ar', \NumberFormatter::SPELLOUT);
                                                [$riyals, $halalas] = array_map('intval', explode('.', number_format($pr['amount'], 2, '.', '')));
                                                $amountWords = $spell->format($riyals) . ' ريال'
                                                    . ($halalas ? ' و' . $spell->format($halalas) . ' هللة' : '')
                                                    . ' فقط لا غير';
                                            }

                                            // رمز التحقق: رابط موقّع فقط (بدون أي بيانات مالية داخل الرمز)
                                            $canVerify = \Illuminate\Support\Facades\Route::has('receipts.verify');
                                            $rcQr = '';
                                            if ($canVerify && class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class)) {
                                                try {
                                                    $rcQr = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
                                                        ->encoding('UTF-8')->size(100)->margin(0)->errorCorrection('M')
                                                        ->generate(\Illuminate\Support\Facades\URL::signedRoute('receipts.verify', ['booking' => $booking->id, 'no' => $rcNo]));
                                                } catch (\Throwable $e) {
                                                    $rcQr = '';
                                                }
                                            }

                                            // حالة السند (تُحسب في صفحة الحجوزات من المرتجعات وحالة الحجز)
                                            $rcStatusMap = [
                                                'valid'     => ['ساري', ''],
                                                'cancelled' => ['ملغي', 'rv-st-bad'],
                                                'partial'   => ['مسترد جزئياً', 'rv-st-warn'],
                                                'refunded'  => ['مسترد بالكامل', 'rv-st-bad'],
                                                'replaced'  => ['مستبدل', 'rv-st-warn'],
                                            ];
                                            [$rcStatusLabel, $rcStatusCls] = $rcStatusMap[$pr['status'] ?? 'valid'] ?? $rcStatusMap['valid'];

                                            // شعار المنصة (ضع الملف في public/images/abur-logo.png)
                                            $aburLogo = file_exists(public_path('images/abur-logo.png')) ? asset('images/abur-logo.png') : null;

                                            $rcRows = [
                                                ['👤', 'استلمنا من', $booking->customer_name, ''],
                                                ['💰', 'المبلغ وقدره', number_format($pr['amount'], 2) . ' ريال', 'rv-amount'],
                                                ['📄', 'المبلغ كتابةً', $amountWords ?: '-', ''],
                                                ['🤝', 'وذلك مقابل', ($pr['notes'] ?: 'دفعة حجز ' . ($trip->title ?? 'رحلة سياحية')) . ' (BK-' . $booking->id . ')', ''],
                                                ['💵', 'طريقة الاستلام', $pr['method'] === 'نقد' ? 'نقداً' : $pr['method'], ''],
                                                ['💳', 'رقم العملية', ($pr['ref'] ?? null) ?: '-', ''],
                                            ];
                                                $rcRefunded = (float) ($pr['refunded'] ?? 0);
                                                if ($rcRefunded > 0) {
                                                    $rcRows[] = ['↩️', 'المبلغ المسترد', number_format($rcRefunded, 2) . ' ريال', ''];
                                                    $rcRows[] = ['🧾', 'الصافي بعد الاسترداد', number_format($pr['amount'] - $rcRefunded, 2) . ' ريال', ''];
                                                }
                                                $rcVoid = in_array($pr['status'] ?? 'valid', ['cancelled', 'refunded']);
                                        @endphp
                                        <template x-teleport="body">
                                            <div x-show="modal === 'cash' && cashRc === {{ $k }}" x-transition.opacity.duration.200ms
                                                style="display:none" @click.self="close()" class="ab-overlay top text-right" dir="rtl">
                                                <template x-if="mounted.cash && cashRc === {{ $k }}">
                                                    <div class="modal-pop max-w-3xl w-full mx-auto" @click.self="close()">
                                                        <div class="flex justify-between items-center mb-3 gap-3">
                                                            <h3 class="text-white font-bold text-sm">سند قبض رقم {{ $rcNo }}</h3>
                                                            <div class="flex gap-2">
                                                                <button type="button" onclick="printReceipt('cash-receipt-{{ $booking->id }}-{{ $k }}')"
                                                                    class="ab-btn ab-btn-primary">طباعة</button>
                                                                <button type="button" @click="go('invoice')" class="ab-btn">← الفاتورة</button>
                                                                <button type="button" @click="close()" class="ab-btn">إغلاق ✕</button>
                                                            </div>
                                                        </div>

                                                        <div class="rc rc-v" id="cash-receipt-{{ $booking->id }}-{{ $k }}">
                                                            <div class="rv-wave rv-wave-top"></div>
                                                            @if ($rcVoid)
                                                                <div class="rv-watermark">{{ $rcStatusLabel }}</div>
                                                            @endif

                                                            <div class="rv-head">
                                                                <div class="rv-agency">
                                                                    @if ($agencyLogo)
                                                                        <img src="{{ $agencyLogo }}" alt="">
                                                                    @endif
                                                                    <div>
                                                                        <div class="rv-agency-name">{{ $agName }}</div>
                                                                        <div>للسياحة والسفر</div>
                                                                        @if ($crNo)
                                                                            <div class="rv-muted">سجل تجاري رقم: {{ $crNo }}</div>
                                                                        @endif
                                                                        @if ($licenseNo)
                                                                            <div class="rv-muted">رقم الترخيص: {{ $licenseNo }}</div>
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                                <div class="rv-brand">
                                                                    @if ($aburLogo)
                                                                        <img src="{{ $aburLogo }}" alt="عبور">
                                                                    @else
                                                                        <div class="rv-brand-name">عبور</div>
                                                                    @endif
                                                                    <div><b>منصة عبور التقنية</b></div>
                                                                    <div class="rv-muted">لإدارة الحجوزات والنقل</div>
                                                                </div>
                                                            </div>

                                                            <div class="rv-title-wrap">
                                                                <div class="rv-title">
                                                                    <b>سند قبض</b>
                                                                    <span>Payment Receipt</span>
                                                                </div>
                                                            </div>

                                                            <div class="rv-meta">
                                                                <div>
                                                                    <div>رقم السند</div>
                                                                    <div class="rv-pill" dir="ltr">{{ $rcNo }}</div>
                                                                </div>
                                                                <div>
                                                                    <div>تاريخ ووقت الإصدار</div>
                                                                    <div class="rv-pill" dir="ltr">{{ $prDate?->format('d-m-Y  h:i A') ?? '-' }}</div>
                                                                </div>
                                                            </div>

                                                            <div class="rv-box">
                                                                @foreach ($rcRows as [$icon, $label, $value, $cls])
                                                                    <div class="rv-row">
                                                                        <div class="rv-label"><span>{{ $icon }}</span> {{ $label }}</div>
                                                                        <div class="rv-value {{ $cls }}">{{ $value }}</div>
                                                                    </div>
                                                                @endforeach
                                                                <div class="rv-row">
                                                                    <div class="rv-label"><span>✅</span> حالة السند</div>
                                                                    <div class="rv-value"><span class="rv-status {{ $rcStatusCls }}">{{ $rcStatusLabel }}</span></div>
                                                                </div>
                                                            </div>

                                                            <div class="rv-bottom">
                                                                <div class="rv-thanks">
                                                                    <b>{{ $rcVoid ? 'تنبيه: ' . $rcStatusLabel : 'شكرًا لاختياركم منصة عبور' }}</b>
                                                                    <div>{{ $rcVoid ? 'هذا السند للتوثيق فقط' : 'مع تمنياتنا لكم برحلة آمنة وممتعة' }}</div>
                                                                </div>
                                                                <div class="rv-stamp-wrap">
                                                                    <div class="rv-stamp">
                                                                        <b>عبور</b>
                                                                        <span>منصة عبور التقنية</span>
                                                                        <small>★ معتمد إلكترونيًا ★</small>
                                                                    </div>
                                                                </div>
                                                                @if ($rcQr)
                                                                    <div class="rv-qr">
                                                                        {!! $rcQr !!}
                                                                        <div>للتحقق من صحة السند</div>
                                                                        <div dir="ltr">{{ $rcNo }}</div>
                                                                    </div>
                                                                @endif
                                                            </div>

                                                            <div class="rv-foot">
                                                                <span>🛡️ تم إصدار هذا السند إلكترونيًا عبر منصة عبور</span>
                                                                <span dir="ltr">🌐 www.abur.sa</span>
                                                            </div>
                                                            <div class="rv-wave rv-wave-bottom"></div>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                    @endif
                                @endforeach

                                @php
                                    $issue = $booking->created_at;
                                    $fromCity = trim((string) ($trip->from_city ?? ''));
                                    $toCity = trim((string) ($trip->to_city ?? ''));
                                    $roundTrip = true; // false = ذهاب فقط
                                    $routeText =
                                        $fromCity && $toCity
                                            ? 'من ' .
                                                implode(
                                                    ' الى ',
                                                    array_filter([$fromCity, $toCity, $roundTrip ? $fromCity : null]),
                                                )
                                            : $trip->title ?? '-';
                                    $arriveAt = $dep?->copy()->subMinutes(30); // الحضور قبل الإقلاع بـ 30 دقيقة
                                    // ركاب فعليون فقط (بدون المقاعد الإضافية)
                                    $mainSeats = $booking->bookingSeats->filter(
                                        fn($s) => !$s->is_extra &&
                                            empty($s->parent_seat_id) &&
                                            $cleanRoom($s->room_type) !== 'additional',
                                    );

                                    $passengers = $mainSeats
                                        ->pluck('passenger_name')
                                        ->filter()
                                        ->unique()
                                        ->implode('، ');

                                    $ownerNid = trim(
                                        (string) ($booking->customer_national_id ?:
                                        $mainSeats->first()->passenger_national_id ?? ''),
                                    );
                                    $ownerNid =
                                        $ownerNid === '' ||
                                        $ownerNid === '0000000000' ||
                                        str_starts_with($ownerNid, '99000000')
                                            ? '-'
                                            : $ownerNid;

                                    $tkMen = $mainSeats->filter($isMale)->count();
                                    $tkWomen = $mainSeats->filter($isFemale)->count();

                                    // مبلغ النقل = المقاعد الإضافية فقط، والباقي سكن
                                    $transportAmt = 0;
                                    foreach ($seatsData as $i => $sd) {
                                        if (($sd['room_type'] ?? '') === 'additional') {
                                            $transportAmt +=
                                                ($seatLines[$i]['base'] ?? 0) + ($seatLines[$i]['room'] ?? 0);
                                        }
                                    }
                                    $housingAmt = max(0, $totalWithVat - $transportAmt);

                                    $qrText =
                                        'BK-' . $booking->id . '|' . $agName . '|' . number_format($totalWithVat, 2);
                                    $qrSvg = '';
                                    if (class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class)) {
                                        try {
                                            $qrSvg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
                                                ->encoding('UTF-8')
                                                ->errorCorrection('M')
                                                ->size(100)
                                                ->margin(0)
                                                ->generate($qrText);
                                        } catch (\Throwable $e) {
                                            $qrSvg = ''; // لا نكسر صفحة الحجوزات بسبب الـ QR
                                        }
                                    }

                                    // رمز التذكرة: رابط موقّع يفتح التذكرة العامة (كاملة لمن يملك الرابط الموقّع)
                                    $ticketQr = '';
                                    if (
                                        \Illuminate\Support\Facades\Route::has('ticket.public') &&
                                        class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class)
                                    ) {
                                        try {
                                            $ticketQr = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
                                                ->size(100)->margin(0)->errorCorrection('M')
                                                ->generate(\Illuminate\Support\Facades\URL::signedRoute('ticket.public', ['booking' => $booking->id]));
                                        } catch (\Throwable $e) {
                                            $ticketQr = '';
                                        }
                                    }
                                    $ticketQr = $ticketQr ?: $qrSvg; // إذا المسار غير موجود يرجع للـ QR القديم
                                @endphp

                                {{-- ============ التذكرة الطويلة ============ --}}
                                <template x-teleport="body">
                                    <div x-show="modal === 'ticket'" x-transition.opacity.duration.200ms
                                        style="display:none" @click.self="close()" class="ab-overlay top text-right"
                                        dir="rtl">
                                        <template x-if="mounted.ticket">
                                            <div class="modal-pop max-w-sm w-full mx-auto" @click.self="close()">
                                                <div class="flex justify-between items-center mb-3 gap-3">
                                                    <h3 class="text-white font-bold text-sm">تذكرة رقم
                                                        {{ $booking->id }}</h3>
                                                    <div class="flex gap-2">
                                                        <button type="button"
                                                            onclick="printReceipt('ticket-{{ $booking->id }}')"
                                                            class="ab-btn ab-btn-primary">طباعة</button>
                                                        <button type="button" @click="close()" class="ab-btn">إغلاق
                                                            ✕</button>
                                                    </div>
                                                </div>

                                                <div class="rc rc-ticket" id="ticket-{{ $booking->id }}">
                                                    <div class="tk-head">
                                                        <div class="rc-agency-name">{{ $agName }}</div>
                                                        <div>فئة الترخيص: تنظيم الرحلات</div>
                                                        @if ($licenseNo)
                                                            <div>رقم الترخيص: {{ $toAr($licenseNo) }}</div>
                                                        @endif
                                                        @if ($crNo)
                                                            <div>رقم السجل التجاري: {{ $toAr($crNo) }}</div>
                                                        @endif
                                                        <div>
                                                            {{ $agencyObj->address ?? '' }}
                                                            @if (!empty($agencyObj?->phone))
                                                                - جوال {{ $toAr($agencyObj->phone) }}
                                                            @endif
                                                        </div>
                                                        <div class="tk-no">تذكرة رقم {{ $booking->id }}</div>
                                                    </div>

                                                    <table>
                                                        <tr>
                                                            <th>تاريخ الاصدار</th>
                                                            <td>{{ $toAr($hijriFmt($issue)) }} هـ</td>
                                                        </tr>
                                                        <tr>
                                                            <th>الموافق</th>
                                                            <td>{{ $toAr($issue?->format('Y/m/d')) }} م</td>
                                                        </tr>
                                                        <tr>
                                                            <th>اسم الراكب</th>
                                                            <td>{{ $passengers ?: $booking->customer_name }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>صاحب التذكرة</th>
                                                            <td>{{ $booking->customer_name }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>تاريخ السفر</th>
                                                            <td>{{ $dep ? $hijriFmt($dep, 'EEEE') : '' }} &nbsp;|&nbsp;
                                                                {{ $dep ? $toAr($hijriFmt($dep)) : '-' }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>تاريخ العودة</th>
                                                            <td>{{ $ret ? $hijriFmt($ret, 'EEEE') . ' | ' . $toAr($hijriFmt($ret)) : '' }}
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <th>جهة السفر</th>
                                                            <td>{{ $routeText }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>وقت الحضور</th>
                                                            <td>{{ $arriveAt ? $toAr($arriveAt->format('g:i')) : '-' }}
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <th>وقت المغادرة</th>
                                                            <td>{{ $dep ? $toAr($dep->format('g:i')) : '-' }}</td>
                                                        </tr>
                                                    </table>

                                                    <table>
                                                        <tr>
                                                            <th>نوع الخدمة</th>
                                                            <th>رجال</th>
                                                            <th>نساء</th>
                                                        </tr>
                                                        <tr>
                                                            <td>{{ $mealText === 'بدون' ? 'سكن' : 'شامل' }}</td>
                                                            <td>{{ $toAr($tkMen) }}</td>
                                                            <td>{{ $toAr($tkWomen) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>عدد المقاعد</th>
                                                            <td colspan="2">
                                                                {{ $toAr($booking->bookingSeats->count()) }}</td>
                                                        </tr>
                                                    </table>

                                                    <table>
                                                        <tr>
                                                            <th>مبلغ النقل</th>
                                                            <td>{{ $transportAmt > 0 ? $toAr(number_format($transportAmt, 0, '.', '')) : '' }}
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <th>مبلغ السكن</th>
                                                            <td>{{ $toAr(number_format($housingAmt, 0, '.', '')) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>الاجمالي</th>
                                                            <td>{{ $toAr(number_format($totalWithVat, 0, '.', '')) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>المدفوع</th>
                                                            <td>{{ $toAr(number_format($paidAmount, 0, '.', '')) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>المتبقي</th>
                                                            <td>{{ $remainingAmount > 0.009 ? $toAr(number_format($remainingAmount, 0, '.', '')) : '' }}
                                                            </td>
                                                        </tr>
                                                    </table>

                                                    <div class="rc-notes tk-notes" x-data="{ editing: false }">
                                                        <div class="rc-notes-title"
                                                            style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                                                            <span>ملاحظة :</span>
                                                            <span class="no-print" style="display:inline-flex;gap:6px">
                                                                <button type="button" x-show="editing" style="display:none"
                                                                    @click="$refs.ticketNotes.insertAdjacentHTML('beforeend', '<li>بند جديد</li>')"
                                                                    class="ab-btn" style="padding:.2rem .5rem;font-size:.65rem">+ بند</button>
                                                                <button type="button"
                                                                    @click="editing = !editing; if (editing) $nextTick(() => $refs.ticketNotes.focus())"
                                                                    class="ab-btn" :class="editing ? 'ab-btn-primary' : ''"
                                                                    style="padding:.2rem .5rem;font-size:.65rem"
                                                                    x-text="editing ? 'تم' : 'تعديل'"></button>
                                                            </span>
                                                        </div>
                                                        <ul x-ref="ticketNotes" :contenteditable="editing ? 'true' : 'false'"
                                                            :class="editing ? 'rc-notes-edit' : ''">
                                                            <li>الحضور قبل الوقت بـ ٣٠ دقيقة</li>
                                                        </ul>
                                                    </div>

                                                    @if ($ticketQr)
                                                        <div class="rc-qr" style="text-align:center">
                                                            {!! $ticketQr !!}</div>
                                                    @endif
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                {{-- ============ فاتورة مبيعات ============ --}}
                                <template x-teleport="body">
                                    <div x-show="modal === 'sale'" x-transition.opacity.duration.200ms
                                        style="display:none" @click.self="close()" class="ab-overlay top text-right"
                                        dir="rtl">
                                        <template x-if="mounted.sale">
                                            <div class="modal-pop max-w-3xl w-full mx-auto" @click.self="close()">
                                                <div class="flex justify-between items-center mb-3 gap-3">
                                                    <h3 class="text-white font-bold text-sm">فاتورة مبيعات No.
                                                        {{ $booking->id }}</h3>
                                                    <div class="flex gap-2">
                                                        <button type="button"
                                                            onclick="printReceipt('sale-{{ $booking->id }}')"
                                                            class="ab-btn ab-btn-primary">طباعة</button>
                                                        <button type="button" @click="close()" class="ab-btn">إغلاق
                                                            ✕</button>
                                                    </div>
                                                </div>

                                                <div class="rc rc-sale" id="sale-{{ $booking->id }}">
                                                    <div class="sl-head">
                                                        <div class="rc-agency-name" style="font-size:20px">
                                                            {{ $agName }}</div>
                                                        <div>لتنظيم الرحلات</div>
                                                        <div>فئة الرخص: تنظيم الرحلات</div>
                                                        <div>ترخيص رقم: {{ $licenseNo }} @if ($crNo)
                                                                - س.ت {{ $crNo }}
                                                            @endif
                                                        </div>
                                                    </div>

                                                    <div class="sl-box">
                                                        <div class="sl-title">فاتورة مبيعات</div>

                                                        <table class="sl-top">
                                                            <tr>
                                                                <td style="width:50%"><b>اسم العميل :</b>
                                                                    {{ $booking->customer_name }}</td>
                                                                <td style="width:50%"><b>التاريخ :</b>
                                                                    {{ $issue?->format('d/m/Y') }} م</td>
                                                            </tr>
                                                            <tr>
                                                                <td><b>الموافق :</b> {{ $hijriFmt($issue) }} هـ</td>
                                                                <td><b>No. :</b> <span
                                                                        style="color:#c00;font-weight:800">{{ $booking->id }}</span>
                                                                </td>
                                                            </tr>
                                                        </table>

                                                        <table class="sl-fields">
                                                            <tr>
                                                                <td><b>رقم الهاتف :</b>
                                                                    {{ $booking->customer_phone ?: '-' }}</td>
                                                                <td><b>رقم الهوية :</b> <bdi dir="ltr">{{ $ownerNid === '-' ? '-' : str_repeat('*', max(0, mb_strlen($ownerNid) - 4)) . mb_substr($ownerNid, -4) }}</bdi></td>
                                                            </tr>
                                                            <tr>
                                                                <td><b>البرنامج :</b> {{ $routeText }}</td>
                                                                <td><b>المدة :</b>
                                                                    {{ $tripDays ? $tripDays . ' أيام' : '' }}</td>
                                                            </tr>
                                                            <tr>
                                                                <td><b>تاريخ السفر :</b>
                                                                    {{ $dep ? $hijriFmt($dep) : '-' }}</td>
                                                                <td><b>السكن :</b>
                                                                    {{ $mealText === 'بدون' ? 'سكن' : 'شامل' }}</td>
                                                            </tr>
                                                            <tr>
                                                                <td><b>تاريخ العودة :</b>
                                                                    {{ $ret ? $hijriFmt($ret) : '' }}</td>
                                                                <td><b>وقت السفر :</b>
                                                                    {{ $arriveAt ? $arriveAt->format('g:i') : '-' }}</td>
                                                            </tr>
                                                        </table>

                                                        <hr class="sl-hr">

                                                        <table class="sl-pay">
                                                            <tr>
                                                                <td style="width:35%">
                                                                    @if ($qrSvg)
                                                                        <div class="rc-qr">{!! $qrSvg !!}</div>
                                                                    @endif
                                                                </td>
                                                                <td>
                                                                    <div><b>اجمالي المبلغ :</b>
                                                                        {{ number_format($totalWithVat, 0) }} ريال</div>
                                                                    <div><b>المدفوع :</b>
                                                                        {{ number_format($paidAmount, 0) }} ريال</div>
                                                                    <div><b>المتبقي :</b>
                                                                        {{ number_format($remainingAmount, 0) }} ريال
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                        </table>

                                                        <div class="sl-terms">
                                                            <div class="sl-terms-title">شروط واحكام</div>
                                                            <ul>
                                                                @foreach ($saleTerms as $t)
                                                                    <li>{{ $t }}</li>
                                                                @endforeach
                                                            </ul>
                                                        </div>

                                                        <table class="sl-sign">
                                                            <tr>
                                                                <td>توقيع العميل<div class="rc-sign-line"></div>
                                                                </td>
                                                                <td>ختم الوكالة</td>
                                                            </tr>
                                                        </table>

                                                        <div class="sl-foot">
                                                            {{ $agencyObj->address ?? '' }}
                                                            @if (!empty($agencyObj?->phone))
                                                                - جوال {{ $agencyObj->phone }}
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>


@once
    {{-- تنسيقات الفاتورة وسند القبض (تُنسخ أيضاً لنافذة الطباعة) --}}
    <style id="receiptStyles">
        .rc {
            font-family: Tahoma, Arial, sans-serif;
            color: #111;
            direction: rtl;
            background: #fff;
            padding: 22px 26px;
            font-size: 12px;
            line-height: 1.5;
            border-radius: 6px;
        }

        .rc table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .rc th,
        .rc td {
            border: 1px solid #6b6b6b;
            padding: 5px 8px;
            text-align: center;
            font-size: 11px;
            vertical-align: middle;
        }

        .rc th {
            background: #9d9d9d;
            font-weight: 700;
        }

        .rc .rc-empty {
            border: 1px solid #6b6b6b;
            background: #fff;
        }

        .rc .rc-head,
        .rc .rc-head td,
        .rc .rc-meta,
        .rc .rc-meta td {
            border: none;
        }

        .rc .rc-head td {
            vertical-align: top;
            padding: 0;
        }

        .rc .rc-head-contact {
            text-align: left;
            font-size: 10px;
            width: 40%;
        }

        .rc .rc-head-agency {
            text-align: right;
        }

        .rc .rc-logo {
            max-height: 70px;
            max-width: 140px;
            margin-bottom: 4px;
        }

        .rc .rc-agency-name {
            font-size: 15px;
            font-weight: 800;
        }

        .rc .rc-small {
            font-size: 10px;
            color: #444;
        }

        .rc .rc-title {
            text-align: center;
            font-size: 24px;
            font-weight: 800;
            margin: 14px 0 10px;
        }

        .rc .rc-meta td {
            font-size: 11px;
            padding: 2px 0;
        }

        .rc .rc-amount {
            font-size: 15px;
            font-weight: 800;
        }

        .rc .rc-sign,
        .rc .rc-sign td {
            border: none;
        }

        .rc .rc-sign td {
            padding-top: 14px;
            font-size: 11px;
            font-weight: 700;
            width: 50%;
        }

        .rc .rc-sign-line {
            margin-top: 34px;
            border-top: 1px dashed #6b6b6b;
            width: 160px;
            padding-top: 3px;
            font-size: 10px;
            font-weight: 400;
            text-align: center;
            color: #444;
        }

        .rc .rc-sign td:last-child .rc-sign-line {
            margin-right: auto;
            margin-left: 0;
        }

        .rc .rc-notes {
            margin-top: 14px;
            font-size: 10.5px;
        }

        .rc .rc-notes-title {
            font-weight: 800;
            margin-bottom: 4px;
        }

        .rc .rc-notes ul {
            margin: 0;
            padding: 0 18px 0 0;
            list-style: disc;
        }

        .rc .rc-notes li {
            margin-bottom: 2px;
        }

        /* رأس الفاتورة */
        .rc .inv-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .rc .inv-agency, .rc .inv-qr { width: 35%; }
        .rc .inv-agency { text-align: right; }
        .rc .inv-agency img { max-height: 70px; max-width: 140px; }
        .rc .inv-qr { text-align: left; }
        .rc .inv-contact { display: flex; flex-wrap: wrap; justify-content: center; gap: 4px 18px; font-size: 10px; border-top: 2px solid #6b6b6b; border-bottom: 1px solid #ccc; padding: 4px 0; margin: 8px 0 10px; }

        /* التذكرة الطويلة */
        .rc-ticket .tk-notes { border: 1px solid #6b6b6b; padding: 6px 8px; margin: 0 0 14px; }
        .rc-ticket {
            max-width: 340px;
            margin: 0 auto;
        }

        .rc-ticket .tk-head {
            text-align: center;
            font-size: 11px;
            margin-bottom: 8px;
        }

        .rc-ticket .tk-no {
            font-weight: 800;
            font-size: 14px;
            margin-top: 6px;
            text-align: right;
        }

        .rc-ticket th {
            background: #fff;
            text-align: right;
            width: 38%;
        }

        .rc-ticket table {
            margin-bottom: 14px;
        }

        /* فاتورة مبيعات */
        .rc-sale .sl-head {
            text-align: center;
            margin-bottom: 14px;
        }

        .rc-sale .sl-box {
            border: 1px solid #111;
            padding: 16px 20px;
        }

        .rc-sale .sl-title {
            text-align: center;
            font-size: 15px;
            font-weight: 800;
            text-decoration: underline;
            margin-bottom: 10px;
        }

        .rc-sale table,
        .rc-sale td {
            border: none !important;
            text-align: right;
            font-size: 12px;
            padding: 6px 4px;
        }

        .rc-sale .sl-hr {
            border: 0;
            border-top: 1px solid #111;
            margin: 10px 0;
        }

        .rc-sale .sl-pay td {
            vertical-align: middle;
            line-height: 2;
        }

        .rc-sale .sl-terms {
            font-size: 11px;
            margin-top: 8px;
        }

        .rc-sale .sl-terms-title {
            font-weight: 800;
            text-decoration: underline;
        }

        .rc-sale .sl-terms ul {
            margin: 4px 0;
            padding: 0 16px 0 0;
            list-style: disc;
        }

        .rc-sale .sl-sign td {
            text-align: center;
            padding-top: 14px;
        }

        .rc-sale .sl-foot {
            border-top: 1px solid #111;
            margin-top: 16px;
            padding-top: 6px;
            text-align: center;
            font-weight: 700;
        }

        .rc .rc-qr svg {
            width: 100px;
            height: 100px;
        }
        .rc .rc-notes-edit {
    outline: 2px dashed #2563eb;
    outline-offset: 4px;
    border-radius: 4px;
    background: #f8fafc;
    min-height: 40px;
}

        /* سند القبض */
        .rc.rc-v {
            padding: 0;
            overflow: hidden;
            color: #0d2b5c;
            font-size: 13px;
            border-radius: 10px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .rc-v * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .rc.rc-v { position: relative; }
        .rc-v .rv-watermark { position: absolute; top: 48%; left: 50%; transform: translate(-50%, -50%) rotate(-24deg); font-size: 64px; font-weight: 900; color: rgba(161, 29, 29, .18); border: 7px solid rgba(161, 29, 29, .18); border-radius: 16px; padding: 0 34px; white-space: nowrap; pointer-events: none; z-index: 2; }
        .rc-v .rv-wave { height: 14px; background: linear-gradient(90deg, #3cc3d6 0%, #0b4f9c 45%, #0d2b5c 100%); }
        .rc-v .rv-wave-top { border-bottom-right-radius: 100% 100%; }
        .rc-v .rv-wave-bottom { border-top-left-radius: 100% 100%; }
        .rc-v .rv-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 16px 28px 6px; }
        .rc-v .rv-agency { display: flex; align-items: center; gap: 12px; }
        .rc-v .rv-agency img { max-width: 80px; max-height: 70px; }
        .rc-v .rv-agency-name { font-size: 18px; font-weight: 800; }
        .rc-v .rv-muted { font-size: 11px; color: #5b6b86; }
        .rc-v .rv-brand { text-align: center; border-right: 2px solid #9db0cf; padding-right: 24px; }
        .rc-v .rv-brand img { max-height: 55px; max-width: 150px; }
        .rc-v .rv-brand-name { font-size: 34px; font-weight: 900; line-height: 1.2; }
        .rc-v .rv-title-wrap { display: flex; align-items: center; gap: 0; padding: 4px 28px 14px; }
        .rc-v .rv-title-wrap::before,
        .rc-v .rv-title-wrap::after { content: ""; flex: 1; border-top: 2px solid #9db0cf; }
        .rc-v .rv-title { background: #0d3672; color: #fff; text-align: center; border-radius: 10px; padding: 8px 60px; }
        .rc-v .rv-title b { display: block; font-size: 28px; }
        .rc-v .rv-title span { font-size: 14px; }
        .rc-v .rv-meta { display: flex; margin: 0 24px 14px; border: 1px solid #cdd8ea; border-radius: 10px; background: #f4f7fd; text-align: center; font-weight: 700; }
        .rc-v .rv-meta > div { flex: 1; padding: 8px 16px; }
        .rc-v .rv-meta > div + div { border-right: 1px solid #9db0cf; }
        .rc-v .rv-pill { background: #e3eaf8; border-radius: 8px; padding: 4px; margin-top: 4px; font-size: 16px; font-weight: 800; white-space: pre-wrap; }
        .rc-v .rv-box { margin: 0 24px; border: 1px solid #cdd8ea; border-radius: 10px; overflow: hidden; }
        .rc-v .rv-row { display: flex; }
        .rc-v .rv-row + .rv-row { border-top: 1px solid #cdd8ea; }
        .rc-v .rv-label { width: 30%; background: #eef2fb; padding: 9px 14px; font-weight: 700; }
        .rc-v .rv-label span { display: inline-block; width: 24px; }
        .rc-v .rv-value { flex: 1; padding: 9px 14px; text-align: center; font-weight: 800; font-size: 15px; overflow-wrap: anywhere; }
        .rc-v .rv-amount { font-size: 21px; }
        .rc-v .rv-status { display: inline-block; background: #d9f2e1; color: #14663a; border-radius: 20px; padding: 2px 48px; }
        .rc-v .rv-bottom { display: flex; align-items: center; margin: 14px 24px; padding-top: 14px; border-top: 2px solid #9db0cf; text-align: center; }
        .rc-v .rv-bottom > div { flex: 1; }
        .rc-v .rv-thanks { font-size: 13px; }
        .rc-v .rv-thanks b { font-size: 16px; }
        .rc-v .rv-stamp-wrap { display: flex; justify-content: center; border-right: 1px solid #9db0cf; border-left: 1px solid #9db0cf; }
        .rc-v .rv-stamp { width: 135px; height: 135px; border: 4px double #1d5bb0; border-radius: 50%; color: #1d5bb0; display: flex; flex-direction: column; justify-content: center; align-items: center; }
        .rc-v .rv-stamp b { font-size: 24px; }
        .rc-v .rv-stamp span, .rc-v .rv-stamp small { font-size: 10px; font-weight: 700; }
        .rc-v .rv-st-bad { background: #fde2e2; color: #a11d1d; }
        .rc-v .rv-st-warn { background: #fff1d6; color: #8a5a00; }
        .rc-v .rv-qr svg { width: 100px; height: 100px; }
        .rc-v .rv-qr div { font-size: 11px; font-weight: 700; }
        .rc-v .rv-foot { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 6px; margin: 0 24px 12px; padding: 8px 14px; background: #eef2fb; border-radius: 8px; font-weight: 700; font-size: 12px; }
    </style>

<script>
        function printReceipt(id) {
    const el = document.getElementById(id);
    if (!el) return;
    const clone = el.cloneNode(true);
    clone.querySelectorAll('[contenteditable]').forEach(n => n.removeAttribute('contenteditable'));
    clone.querySelectorAll('.rc-notes-edit').forEach(n => n.classList.remove('rc-notes-edit'));

    const css = document.getElementById('receiptStyles').textContent;
    const w = window.open('', '_blank', 'width=900,height=1100');
    if (!w) {
        alert('اسمح بالنوافذ المنبثقة لطباعة السند');
        return;
    }
    w.document.write(
        '<!DOCTYPE html><html dir="rtl" lang="ar"><head><meta charset="utf-8"><title>طباعة</title><style>' +
        css +
        '@@page{size:A4;margin:10mm}body{margin:0}.rc{padding:0}.no-print{display:none!important}</style></head><body>' +
        clone.outerHTML +
        '</body></html>'
    );
    w.document.close();
    w.addEventListener('load', function() {
        w.focus();
        w.print();
    });
}

</script>
@endonce
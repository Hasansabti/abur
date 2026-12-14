@extends('layouts.agency')

@section('content')
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap');

        /* خط موحّد لكل عناصر الصفحة (ما عدا أيقونات الخطوط) */
        .font-cairo,
        .font-cairo *:not(i):not([class*="fa-"]) {
            font-family: 'Cairo', sans-serif !important;
        }

        /* الأرقام بنفس الخط وبعرض متساوٍ */
        .font-cairo .font-mono {
            font-variant-numeric: tabular-nums;
        }

        /* أوزان أهدأ ومتدرجة */
        .font-cairo .font-black {
            font-weight: 700;
        }

        .font-cairo .font-bold {
            font-weight: 600;
        }

        /* أصغر حجم مقروء */
        .font-cairo .text-\[9px\],
        .font-cairo .text-\[10px\] {
            font-size: 11px;
        }

        [x-cloak] {
            display: none !important;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: #f8fafc;
            border-radius: 10px;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>

    {{-- منطق Alpine --}}
    <script>
        function tripPicker(options) {
            return {
                open: false,
                q: '',
                options,
                get filtered() {
                    const q = this.q.trim().toLowerCase();
                    return q ? this.options.filter(o => o.q.includes(q)) : this.options;
                },
                get groups() {
                    const m = {};
                    this.filtered.forEach(o => (m[o.group] ??= []).push(o));
                    return Object.entries(m);
                },
                get current() {
                    return this.options.find(o => o.active);
                },
                toggle() {
                    this.open = !this.open;
                    if (this.open) this.$nextTick(() => this.$refs.search.focus());
                },
                go(o) {
                    if (o) window.location.href = o.url;
                }
            };
        }

        function roomsBoard(cfg) {
            return {
                viewMode: (() => {
                    try {
                        return sessionStorage.getItem('roomsView') || 'shared_allocation';
                    } catch (e) {
                        return 'shared_allocation';
                    }
                })(),
                showFull: false,
                submitting: false,
                waitingMales: cfg.males || [],
                waitingFemales: cfg.females || [],
                targets: cfg.targets || [],
                assign: {
                    open: false,
                    roomUid: '',
                    roomLabel: '',
                    gender: '',
                    seatId: '',
                    search: ''
                },
                move: {
                    open: false,
                    seat: null,
                    search: '',
                    mode: '',
                    targetSeatId: '',
                    roomUid: '',
                    anchorId: ''
                },

                init() {
                    this.$watch('viewMode', v => {
                        try {
                            sessionStorage.setItem('roomsView', v);
                        } catch (e) {}
                    });
                    const lock = () => document.body.classList.toggle('overflow-hidden', this.assign.open || this.move
                        .open);
                    this.$watch('assign.open', lock);
                    this.$watch('move.open', lock);
                },

                /* ---------- نقل / تبديل ---------- */
                openMove(seat) {
                    this.submitting = false;
                    this.move = {
                        open: true,
                        seat,
                        search: '',
                        mode: '',
                        targetSeatId: '',
                        roomUid: '',
                        anchorId: ''
                    };
                },
                closeMove() {
                    this.move.open = false;
                },

                canTarget(t) {
                    const s = this.move.seat;
                    if (!s || t.key === s.group) return false;
                    return s.shared ? t.shared : (!t.shared && t.booking_id == s.booking_id);
                },
                canMoveInto(t) {
                    const s = this.move.seat;
                    if (!s || t.guests.length >= t.capacity) return false;
                    return s.shared || t.base === s.base;
                },
                get filteredTargets() {
                    const q = (this.move.search || '').trim().toLowerCase();
                    return this.targets.filter(t => this.canTarget(t) &&
                        (!q || (t.label + ' ' + t.guests.map(g => g.name).join(' ')).toLowerCase().includes(q)));
                },
                submitMove(mode, t, guest) {
                    if (this.submitting) return;
                    const s = this.move.seat;
                    if (!s) return;

                    // تنبيه عند اختلاف الجنس (الخادم هو المرجع النهائي للتحقق)
                    if (s.shared && s.gender) {
                        let mismatch;
                        if (mode === 'swap' && guest) {
                            mismatch = !!guest.gender && guest.gender !== s.gender;
                        } else {
                            mismatch = t.guests.some(g => g.gender && g.gender !== s.gender);
                        }
                        if (t.gender && t.gender !== 'mixed' && t.gender !== s.gender) mismatch = true;
                        if (mismatch && !confirm('اختلاف في الجنس بين المسافر والغرفة/المسافر الآخر، هل تريد المتابعة؟'))
                            return;
                    }

                    this.submitting = true;
                    this.move.mode = mode;
                    this.move.targetSeatId = guest ? guest.id : '';
                    this.move.roomUid = (mode === 'move' && t.shared) ? t.uid : '';
                    this.move.anchorId = (mode === 'move' && !t.shared) ? t.anchor : '';
                    this.$nextTick(() => this.$refs.moveForm.submit());
                },

                /* ---------- تسكين من قائمة الانتظار ---------- */
                openAssign(roomUid, roomLabel, gender) {
                    this.submitting = false;
                    this.assign = {
                        open: true,
                        roomUid: roomUid,
                        roomLabel: roomLabel,
                        gender: gender || '',
                        seatId: '',
                        search: ''
                    };
                    this.$nextTick(() => {
                        if (this.$refs.assignSearch) this.$refs.assignSearch.focus();
                    });
                },
                closeAssign() {
                    this.assign.open = false;
                },
                matches(p) {
                    const q = (this.assign.search || '').trim().toLowerCase();
                    if (!q) return true;
                    return (p.name || '').toLowerCase().includes(q) || String(p.booking_id).includes(q);
                },
                get filteredMales() {
                    if (this.assign.gender === 'female') return [];
                    return this.waitingMales.filter(p => this.matches(p));
                },
                get filteredFemales() {
                    if (this.assign.gender === 'male') return [];
                    return this.waitingFemales.filter(p => this.matches(p));
                },
                pick(id) {
                    if (this.submitting || !this.assign.roomUid) return;
                    this.submitting = true;
                    this.assign.seatId = id;
                    this.$nextTick(() => this.$refs.assignForm.submit());
                }
            };
        }
    </script>

    @php
        /* ============================================================
         | 1) بيانات الرحلة
         ============================================================ */
        $activeTrip = $trips->firstWhere('id', $selectedTripId);

        $rc1 = $rc2 = $rc3 = $rc4 = 0;
        if ($activeTrip) {
            $roomOptions = is_array($activeTrip->room_options)
                ? $activeTrip->room_options
                : (json_decode($activeTrip->room_options ?? '[]', true) ?:
                []);

            $rc1 = (int) ($roomOptions['single']['count'] ?? 0);
            $rc2 = (int) ($roomOptions['double']['count'] ?? 0);
            $rc3 = (int) ($roomOptions['triple']['count'] ?? 0);
            $rc4 = (int) ($roomOptions['quad']['count'] ?? 0);
        }

        $activeRoomsCount = ($rc1 > 0 ? 1 : 0) + ($rc2 > 0 ? 1 : 0) + ($rc3 > 0 ? 1 : 0) + ($rc4 > 0 ? 1 : 0);
        $gridCols = max($activeRoomsCount, 1);

        $mdGrid = match ($gridCols) {
            1 => 'md:grid-cols-1',
            2 => 'md:grid-cols-2',
            3 => 'md:grid-cols-3',
            default => 'md:grid-cols-4',
        };
        $mdSpan = match ($gridCols) {
            1 => 'md:col-span-1',
            2 => 'md:col-span-2',
            3 => 'md:col-span-3',
            default => 'md:col-span-4',
        };

        $agency = auth('employee')->check() ? auth('employee')->user()?->agency : auth('agency')->user();

        $allpeopleintrip = collect($allpeopleintrip ?? []);
        $roomsList = collect($roomsList ?? []);

        /* ============================================================
         | 1.5) اختيار الرحلة: الرحلات المجدولة + رحلاتها التابعة
         |  ملاحظة: اسم الحقل الذي يربط الرحلة بالرحلة المجدولة يُفحص من القائمة
         |  أدناه، عدّل القائمة إن كان اسم الحقل عندك مختلفاً.
         ============================================================ */
        $scheduleFields = [
            'recurrence_parent_id',
            'schedule_id',
            'scheduled_trip_id',
            'trip_schedule_id',
            'parent_trip_id',
        ];

        $scheduleKeyOf = function ($t) use ($scheduleFields) {
            foreach ($scheduleFields as $f) {
                $v = data_get($t, $f);
                if (filled($v)) {
                    return $f . '-' . $v;
                }
            }
            return null;
        };

        $depTs = fn($t) => $t->departure_at ? \Carbon\Carbon::parse($t->departure_at)->timestamp : PHP_INT_MAX;
        $depLabel = fn($t) => $t->departure_at ? \Carbon\Carbon::parse($t->departure_at)->format('Y-m-d') : '-';
        $tripUrl = fn($id) => route('agency.bookings.rooms', ['trip_id' => $id]);

        // أقرب رحلة قادمة داخل المجموعة، وإلا آخر رحلة
        $pickTarget = function ($col) use ($depTs) {
            $sorted = $col->sortBy($depTs)->values();
            $upcoming = $sorted->first(
                fn($t) => $t->departure_at && \Carbon\Carbon::parse($t->departure_at)->isFuture(),
            );
            return $upcoming ?? $sorted->last();
        };

        $tripsCol = collect($trips);
        $scheduledGroups = $tripsCol->filter(fn($t) => $scheduleKeyOf($t))->groupBy($scheduleKeyOf);
        $standaloneTrips = $tripsCol->reject(fn($t) => $scheduleKeyOf($t))->sortBy($depTs)->values();

        $activeKey = $activeTrip ? $scheduleKeyOf($activeTrip) : null;
        $siblingTrips = $activeKey
            ? collect($scheduledGroups->get($activeKey, []))->sortBy($depTs)->values()
            : collect();
        $siblingTitlesDiffer = $siblingTrips->pluck('title')->unique()->count() > 1;
        $tripOptions = collect();
        foreach ($scheduledGroups as $gKey => $gTrips) {
            $target = $pickTarget($gTrips);
            $tripOptions->push([
                'group' => 'الرحلات المجدولة',
                'label' => $gTrips->first()->title,
                'meta' => $gTrips->count() . ' رحلات',
                'url' => $tripUrl($target->id),
                'active' => $activeKey === $gKey,
                'q' => mb_strtolower($gTrips->pluck('title')->unique()->implode(' ')),
            ]);
        }
        foreach ($standaloneTrips as $t) {
            $tripOptions->push([
                'group' => 'رحلات منفردة',
                'label' => $t->title,
                'meta' => $depLabel($t),
                'url' => $tripUrl($t->id),
                'active' => !$activeKey && $selectedTripId == $t->id,
                'q' => mb_strtolower($t->title . ' ' . $depLabel($t) . ' #' . $t->id),
            ]);
        }

        $sibIdx = $activeTrip ? $siblingTrips->search(fn($t) => $t->id == $selectedTripId) : false;
        $prevTrip = $sibIdx !== false && $sibIdx > 0 ? $siblingTrips[$sibIdx - 1] : null;
        $nextTrip = $sibIdx !== false && $sibIdx < $siblingTrips->count() - 1 ? $siblingTrips[$sibIdx + 1] : null;

        /* ============================================================
         | 2) دوال مساعدة
         ============================================================ */
        $isLockedSeat = fn($seat) => $seat->booking &&
            ($seat->booking->status === 'locked' || $seat->booking->is_locked == 1);

        $isSharedSeat = function ($seat) {
            if (!$seat) {
                return false;
            }
            $rt = strtolower(trim((string) ($seat->room_type ?? '')));
            return $rt === 'shared' ||
                str_contains($rt, 'مشترك') ||
                str_contains($rt, 'مشاركة') ||
                !empty($seat->shared_room_type);
        };

        $cleanType = fn($type) => explode('_', (string) $type)[0];
        $seatName = fn($seat) => $seat->passenger_name ?: ($seat->booking?->customer_name ?: 'مسافر بدون اسم');
        $isExtraPassenger = fn($s) => (bool) ($s->is_extra ?? false) ||
            filled($s->parent_seat_id) ||
            ($s->room_type ?? '') === 'additional';

        // الجنس: لا نفترض "أنثى" لو الجنس غير محدد
        $genderIcon = fn($g) => $g === 'male' ? '👨' : ($g === 'female' ? '👩' : '👤');
        $genderText = fn($g) => $g === 'male' ? 'ذكر' : ($g === 'female' ? 'أنثى' : 'غير محدد');

        $bedMap = config('bed_types');
        if (empty($bedMap) && class_exists(\App\Support\BedTypes::class)) {
            $bedMap = \App\Support\BedTypes::all();
        }
        $bedLabels = collect($bedMap ?: [])
            ->collapse()
            ->all();

        // [مفرد, مزدوج] لكل نوع (كما هي عندك)
        $bedCounts = [
            /* نفس المصفوفة الحالية */
        ];

        $bedTypeLabel = fn($key) => $bedLabels[$key] ?? ($key ?: '—');

        $decodeJson = function ($v) {
            if (is_string($v)) {
                $t = trim($v);
                if ($t !== '' && ($t[0] === '{' || $t[0] === '[')) {
                    return json_decode($t, true) ?: $v;
                }
            }
            return $v;
        };

        $seatBedKey = function ($s) use ($cleanType, $decodeJson) {
            $full = (string) $s->room_type; // مثل double_2
            $base = $cleanType($full); // double
            $suffix = explode('_', $full, 2)[1] ?? null; // 2
            $shared = (string) ($s->shared_room_type ?? '');

            $sources = [
                $s->booking?->room_bed_types,
                $s->bed_type ?? null,
                $s->booking?->bed_type ?? null,
                data_get($s->room_options, 'bed_type'),
            ];

            foreach ($sources as $v) {
                $v = $decodeJson($v);

                if (is_array($v)) {
                    $v = $v[$full] ?? ($v[$base] ?? ($shared !== '' ? $v[$shared] ?? null : null));
                    $v = $decodeJson($v);

                    // لو محفوظة كقائمة لكل غرفة: ["twin_beds","double_bed"]
                    if (is_array($v)) {
                        $idx = $suffix ? (int) $suffix - 1 : 0;
                        $v = $v[$idx] ?? (reset($v) ?: null);
                    }
                }

                if (is_string($v) && $v !== '') {
                    return $v;
                }
            }
            return null;
        };

        // [مفرد, مزدوج] لكل نوع
        $bedCounts = [
            'single_bed' => [1, 0],
            'double_bed' => [0, 1],
            'twin_beds' => [2, 0],
            'three_singles' => [3, 0],
            'one_double_one_single' => [1, 1],
            'four_singles' => [4, 0],
            'two_doubles' => [0, 2],
            'one_double_two_singles' => [2, 1],
        ];

        $bedTypeLabel = fn($key) => $bedLabels[$key] ?? ($key ?: '—');

        $typeCapacity = ['single' => 1, 'double' => 2, 'triple' => 3, 'quad' => 4];

        $typeLabel = function ($type) {
            $t = mb_strtolower((string) $type);

            if (
                str_contains($t, 'مشترك') ||
                str_contains($t, 'مشاركة') ||
                str_contains($t, 'shared') ||
                str_contains($t, 'public')
            ) {
                if (str_contains($t, 'single') || str_contains($t, 'فردية')) {
                    return 'غرفة مشتركة (فردية)';
                }
                if (str_contains($t, 'double') || str_contains($t, 'ثنائية')) {
                    return 'غرفة مشتركة (ثنائية)';
                }
                if (str_contains($t, 'triple') || str_contains($t, 'ثلاثية')) {
                    return 'غرفة مشتركة (ثلاثية)';
                }
                if (str_contains($t, 'quad') || str_contains($t, 'رباعية')) {
                    return 'غرفة مشتركة (رباعية)';
                }
                return 'غرفة مشتركة (عام)';
            }

            return match ($t) {
                'single' => 'غرفة مفردة (Single)',
                'double' => 'غرفة ثنائية (Double)',
                'triple' => 'غرفة ثلاثية (Triple)',
                'quad' => 'غرفة رباعية (Quad)',
                default => 'غرفة خاصة',
            };
        };

        $roomsIndexById = $roomsList->keyBy('id');
        $roomsIndexByUid = $roomsList->keyBy('room_uid');

        $resolveRoom = function ($seat) use ($roomsIndexById, $roomsIndexByUid) {
            if (!$seat || !$seat->trip_room_id) {
                return null;
            }
            return $roomsIndexById->get($seat->trip_room_id) ??
                ($roomsIndexByUid->get($seat->trip_room_id) ?? $seat->room);
        };

        $getRoomCapacity = function ($room, $seat = null) {
            if ($room && isset($room->capacity) && (int) $room->capacity > 0) {
                return (int) $room->capacity;
            }
            $rt = mb_strtolower(
                (string) ($room?->room_type ?? ($seat?->room_type ?? ($seat?->shared_room_type ?? ''))),
            );
            if (str_contains($rt, 'ثنائية') || str_contains($rt, 'double')) {
                return 2;
            }
            if (str_contains($rt, 'ثلاثية') || str_contains($rt, 'triple')) {
                return 3;
            }
            if (str_contains($rt, 'رباعية') || str_contains($rt, 'quad')) {
                return 4;
            }
            return 1;
        };

        // جنس الغرفة: من الغرفة نفسها أو من النزلاء
        $resolveRoomGender = function ($declared, $seatsCol) {
            $declared = (string) $declared;
            if (!in_array($declared, ['male', 'female', 'mixed'], true)) {
                $u = $seatsCol->pluck('gender')->filter()->unique();
                $declared = $u->count() === 1 ? $u->first() : ($u->count() > 1 ? 'mixed' : '');
            }
            return in_array($declared, ['male', 'female', 'mixed'], true) ? $declared : '';
        };

        $roomLabel = fn($type, $no) => $typeLabel($type) . ($no ? ' - رقم ' . $no : '');

        /* ============================================================
         | 3) قوائم الانتظار (الغرف المشتركة فقط)
         ============================================================ */
        $waitingBase = $allpeopleintrip
            ->filter(
                fn($s) => $isSharedSeat($s) &&
                    is_null($s->trip_room_id) &&
                    !$isLockedSeat($s) &&
                    !$isExtraPassenger($s) &&
                    !str_contains($s->passenger_name ?? '', 'مغلق'),
            )
            ->unique('id');

        $sharedTypeNames = [
            'single' => 'فردية',
            'double' => 'ثنائية',
            'triple' => 'ثلاثية',
            'quad' => 'رباعية',
        ];

        $detectType = function (string $src): ?string {
            $src = mb_strtolower($src);
            return match (true) {
                str_contains($src, 'فردية') || str_contains($src, 'single') => 'single',
                str_contains($src, 'ثنائية') || str_contains($src, 'double') => 'double',
                str_contains($src, 'ثلاثية') || str_contains($src, 'triple') => 'triple',
                str_contains($src, 'رباعية') || str_contains($src, 'quad') => 'quad',
                default => null,
            };
        };

        $getSharedLabel = function ($s) use ($sharedTypeNames, $detectType) {
            $st = $s->shared_room_type ?? null;
            if (!$st || !isset($sharedTypeNames[$st])) {
                $st = $detectType((string) ($s->room_type ?? ''));
            }
            return $st && isset($sharedTypeNames[$st]) ? 'عام (مشترك - ' . $sharedTypeNames[$st] . ')' : 'عام (مشترك)';
        };

        $mapWaiting = fn($s) => [
            'id' => $s->id,
            'name' => $seatName($s),
            'booking_id' => $s->booking_id,
            'sub_label' => $getSharedLabel($s),
        ];

        $waitingMalesArr = $waitingBase->where('gender', 'male')->map($mapWaiting)->values();
        $waitingFemalesArr = $waitingBase->where('gender', 'female')->map($mapWaiting)->values();
        $waitingUnknown = $waitingBase->whereNotIn('gender', ['male', 'female'])->count();

        $boardConfig = [
            'males' => $waitingMalesArr,
            'females' => $waitingFemalesArr,
        ];

        /* ============================================================
         | 3.5) غرف العام: نجهزها مرة واحدة (المقاعد الإضافية لا تُحتسب من السعة)
         ============================================================ */
        $boardRooms = $roomsList->map(function ($room) use ($isExtraPassenger, $resolveRoomGender, $roomLabel) {
            $seatsList = $room->seats->reject($isExtraPassenger)->values();
            $capacity = max((int) $room->capacity, 0);

            return (object) [
                'room' => $room,
                'seats' => $seatsList,
                'capacity' => $capacity,
                'isFull' => $seatsList->count() >= $capacity,
                'gender' => $resolveRoomGender($room->gender_type ?? '', $seatsList),
                'typeLabel' => match ($room->room_type) {
                    'single' => 'مفردة (Single)',
                    'double' => 'ثنائية (Double)',
                    'triple' => 'ثلاثية (Triple)',
                    'quad' => 'رباعية (Quad)',
                    default => (string) $room->room_type,
                },
                'pickLabel' => $roomLabel($room->room_type, $room->room_number),
                'ref' => $room->room_uid,
            ];
        });

        $availableRoomsCount = $boardRooms->where('isFull', false)->count();

        /* ============================================================
         | 4) تسكين العملاء: كل غرفة لها لوحة، وغرف الحجز الواحد في بطاقة واحدة
         ============================================================ */
        $customerGroups = $allpeopleintrip
            ->filter(fn($s) => $s->room_type !== 'blocked' && !$isLockedSeat($s) && !$isExtraPassenger($s))
            ->filter(fn($s) => !$isSharedSeat($s) || !is_null($s->trip_room_id))
            ->groupBy(
                fn($s) => $isSharedSeat($s)
                    ? 'room-' . $s->trip_room_id
                    : 'booking-' . $s->booking_id . '-' . $cleanType($s->room_type),
            )
            // تقسيم كل مجموعة غير مشتركة إلى غرف حسب السعة
            ->flatMap(function ($seats, $k) use ($isSharedSeat, $cleanType, $typeCapacity) {
                $first = $seats->first();
                if ($isSharedSeat($first)) {
                    return [$k => $seats->values()];
                }

                $cap = $typeCapacity[$cleanType($first->room_type)] ?? 1;
                $seats = $seats->sortBy('id')->values();
                $need = (int) ceil($seats->count() / $cap);

                // لو الـ suffix (مثل quad_1 / quad_2) يمثل رقم الغرفة فعلاً نستخدمه، وإلا نقسم بالسعة
                $bySuffix = $seats->groupBy(fn($x) => explode('_', (string) $x->room_type, 2)[1] ?? '');
                $useSuffix =
                    !$bySuffix->has('') &&
                    $bySuffix->count() === $need &&
                    $bySuffix->every(fn($g) => $g->count() <= $cap);

                $chunks = $useSuffix ? $bySuffix->sortKeys(SORT_NATURAL)->values() : $seats->chunk($cap);
                return $chunks->mapWithKeys(fn($c, $i) => [$k . '-' . $i => $c->values()])->all();
            })
            ->map(function ($seats) use (
                $isSharedSeat,
                $cleanType,
                $resolveRoom,
                $getRoomCapacity,
                $bedTypeLabel,
                $bedCounts,
                $typeCapacity,
                $seatBedKey,
                $detectType,
            ) {
                $first = $seats->first();
                $shared = $isSharedSeat($first);

                $rooms = $seats
                    ->map(fn($x) => $resolveRoom($x))
                    ->filter()
                    ->unique(fn($r) => $r->id ?? $r->room_uid)
                    ->values();

                $primaryRoom = $rooms->first(fn($r) => filled($r->room_number)) ?? $rooms->first();
                $bookingIds = $seats->pluck('booking_id')->unique()->values();

                $subType = null;
                if ($shared) {
                    foreach (
                        [$first->shared_room_type ?? '', $first->room_type ?? '', $primaryRoom?->room_type ?? '']
                        as $src
                    ) {
                        $subType = $detectType((string) $src);
                        if ($subType) {
                            break;
                        }
                    }
                }

                $baseType = $cleanType($first->room_type);
                $type = $shared ? ($subType ? 'shared_' . $subType : 'shared') : $baseType;

                $rows = $seats->map(fn($x) => (object) ['main' => $x])->values();

                $roomCapacity = $shared
                    ? $getRoomCapacity($primaryRoom, $first)
                    : $typeCapacity[$baseType] ?? $getRoomCapacity($primaryRoom, $first);

                $bedKeys = $seats->map($seatBedKey)->filter()->unique()->values();
                $bedKey = $bedKeys->first();
                [$singleBeds, $doubleBeds] = $bedCounts[$bedKey] ?? [0, 0];

                $roomUidOrId =
                    $primaryRoom?->id ?? ($primaryRoom?->room_uid ?? $seats->pluck('trip_room_id')->filter()->first());

                $declaredGender = (string) ($primaryRoom?->gender_type ?? '');
                $effectiveGender =
                    $declaredGender !== '' ? $declaredGender : $seats->pluck('gender')->filter()->first() ?? '';

                return (object) [
                    'seats' => $seats->values(),
                    'seatIds' => $seats->pluck('id')->values()->all(),
                    'rows' => $rows,
                    'guestCount' => $rows->count(),
                    'bedTypes' => $bedKeys->map(fn($k) => $bedTypeLabel($k)),
                    'singleBeds' => $singleBeds,
                    'doubleBeds' => $doubleBeds,
                    'extraBeds' => (int) $seats->sum(fn($x) => (int) ($x->extra_bed_quantity ?? 0)),
                    'isShared' => $shared,
                    'bookingIds' => $bookingIds,
                    'bookingLabel' => $shared ? 'غرفة عامة' : '#' . $bookingIds->first(),
                    'rooms' => $rooms,
                    'roomIds' => $rooms->pluck('id')->filter()->values()->all(),
                    'primaryRoom' => $primaryRoom,
                    'roomNumber' => $primaryRoom?->room_number,
                    'notes' => $rooms->pluck('notes')->filter()->first(),
                    'type' => $type,
                    'assigned' => $seats->contains(fn($x) => !is_null($x->trip_room_id)),
                    'capacity' => $roomCapacity,
                    'isFull' => $seats->count() >= $roomCapacity,
                    'roomUidOrId' => $roomUidOrId,
                    'gender' => $effectiveGender,
                ];
            });

        // غرف الحجز الواحد الخاصة في بطاقة واحدة، والمشتركة كل واحدة لحالها
        $cardBlocks = $customerGroups
            ->map(fn($g, $key) => (object) ['key' => $key, 'g' => $g])
            ->groupBy(fn($i) => $i->g->isShared ? 'solo-' . $i->key : 'bk-' . $i->g->bookingIds->first())
            ->values();

        $guestsOf = fn($seats) => $seats
            ->map(fn($x) => ['id' => $x->id, 'name' => $seatName($x), 'gender' => $x->gender])
            ->values();

        $moveTargets = $customerGroups
            ->reject(fn($g) => $g->isShared)
            ->map(
                fn($g, $k) => [
                    'key' => $k,
                    'shared' => false,
                    'base' => $g->type,
                    'booking_id' => $g->bookingIds->first(),
                    'label' => $roomLabel($g->type, $g->roomNumber) . ' (حجز #' . $g->bookingIds->first() . ')',
                    'capacity' => $g->capacity,
                    'anchor' => $g->seats->first()->id,
                    'guests' => $guestsOf($g->seats),
                ],
            )
            ->values()
            ->merge(
                $boardRooms->map(
                    fn($b) => [
                        'key' => $b->room->id ? 'room-' . $b->room->id : 'uid-' . $b->room->room_uid,
                        'shared' => true,
                        'uid' => $b->room->id ?: $b->room->room_uid,
                        'label' => 'مشتركة: ' . $b->pickLabel,
                        'capacity' => $b->capacity,
                        'gender' => $b->gender,
                        'guests' => $guestsOf($b->seats),
                    ],
                ),
            )
            ->values();

        $boardConfig['targets'] = $moveTargets;

        /* ============================================================
         | 5) بيانات قالب الطباعة
         ============================================================ */
        $printGroups = $customerGroups
            ->filter(fn($g) => $g->assigned)
            ->sortBy(fn($g) => ($g->isShared ? 1000000 : 0) + (int) $g->bookingIds->first())
            ->values();
        $printPrivateRooms = $printGroups->where('isShared', false)->count();
        $printSharedRooms = $printGroups->where('isShared', true)->count();
        $printSeats = $printGroups->flatMap(fn($g) => $g->seats);
        $totalGuests = $printSeats->count();
        $printMales = $printSeats->where('gender', 'male')->count();
        $printFemales = $printSeats->where('gender', 'female')->count();
        $totalRoomsCount = $printGroups->count();
        $totalBookingsCount = $printSeats->pluck('booking_id')->unique()->count();
        $totalExtraBeds = $printGroups->sum(fn($g) => (int) ($g->extraBeds ?? 0));
        $printSingleBeds = $printGroups->sum('singleBeds');
        $printDoubleBeds = $printGroups->sum('doubleBeds');
        $unassignedGuestCount = $customerGroups->filter(fn($g) => !$g->assigned)->sum('guestCount');

        // بطاقات الإحصائيات (القيم تأتي من الكنترولر، وإن غابت نعرض 0)
        $statCards = [
            ['label' => 'إجمالي الغرف بالرحلة', 'value' => $totalRooms ?? 0, 'icon' => '🔑', 'num' => 'text-slate-900'],
            ['label' => 'إجمالي الأسرة المتاحة', 'value' => $totalBeds ?? 0, 'icon' => '🛏️', 'num' => 'text-slate-900'],
            ['label' => 'الأسرة المشغولة', 'value' => $occupiedBeds ?? 0, 'icon' => '👥', 'num' => 'text-slate-900'],
            [
                'label' => 'الأسرة الفارغة المتبقية',
                'value' => $availableBeds ?? 0,
                'icon' => '✨',
                'num' => 'text-emerald-600',
            ],
        ];

        $waitingPanels = [
            [
                'var' => 'waitingMales',
                'title' => '👨 مقاعد (ذكور)',
                'badge' => 'bg-blue-50 text-blue-700',
                'empty' => 'لا يوجد مقاعد رجال بالانتظار',
            ],
            [
                'var' => 'waitingFemales',
                'title' => '👩 مقاعد (إناث)',
                'badge' => 'bg-rose-50 text-rose-700',
                'empty' => 'لا يوجد مقاعد نساء بالانتظار',
            ],
        ];
    @endphp

    <div class="container mx-auto px-4 py-8 font-cairo" dir="rtl">

        {{-- رسائل التنبيه والنجاح --}}
        @if (session('success'))
            <div role="status"
                class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-2xl mb-6 text-xs font-bold text-right">
                ✓ {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div role="alert"
                class="bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-2xl mb-6 text-xs font-bold text-right">
                ⚠️ {{ session('error') }}
            </div>
        @endif
        @if ($errors->any())
            <div role="alert"
                class="bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-2xl mb-6 text-xs font-bold text-right">
                <ul class="space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>⚠️ {{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- هيدر الصفحة والتحكم --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6 text-right">
            <div>
                <h1 class="text-xl font-black text-slate-900 flex items-center gap-2">
                    <span class="p-2 bg-indigo-50 text-indigo-600 rounded-2xl text-lg">🏢</span>
                    <span>إدارة تسكين وتوزيع غرف الرحلات</span>
                </h1>
                <p class="text-xs text-slate-500 mt-1 font-medium">
                    الرحلة: <span
                        class="text-slate-800 font-bold">{{ $activeTrip ? $activeTrip->title : 'لم يتم اختيار رحلة بعد' }}</span>
                    @if ($activeTrip)
                        | الرمز: <span
                            class="font-mono bg-slate-100 px-1.5 py-0.5 rounded text-slate-700">#{{ $activeTrip->id }}</span>
                    @endif
                </p>
            </div>

            @if ($activeTrip)
                <div class="flex flex-wrap gap-2.5 items-center justify-start lg:justify-end">
                    <form action="{{ route('agency.bookings.auto_distribute', $activeTrip->id) }}" method="POST"
                        data-confirm="هل تريد ربط وتوزيع الحجوزات تلقائيًا وتسكين أصحاب الحجز الواحد في غرف متجاورة؟">
                        @csrf
                        <button type="submit"
                            class="bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white font-bold text-xs px-4 py-2.5 rounded-xl transition-all flex items-center gap-1.5 shadow-sm cursor-pointer">
                            <span>🤖</span> توزيع تلقائي
                        </button>
                    </form>

                    <a href="{{ route('agency.reports.meals', ['trip_id' => $activeTrip->id]) }}"
                        class="bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs px-4 py-2.5 rounded-xl transition-all flex items-center gap-1.5">
                        <span>🍽</span> تقرير الوجبات
                    </a>
                    <button type="button" data-print-report
                        class="bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs px-4 py-2.5 rounded-xl transition-all flex items-center gap-1.5 cursor-pointer">
                        <span>📄</span> تصدير كشف الغرف (PDF)
                    </button>
                </div>
            @endif
        </div>

        {{-- ===================== اختيار الرحلة ===================== --}}
        <div class="bg-white border border-slate-200/70 shadow-sm rounded-2xl p-5 mb-6 text-right space-y-4">
            <div x-data="tripPicker(@js($tripOptions->values()))" @click.outside="open = false" @keydown.escape.window="open = false"
                class="relative max-w-xl">
                <label class="block text-[11px] font-black text-slate-500 mb-1.5">الرحلة المجدولة / الرحلة</label>

                <button type="button" @click="toggle()" :aria-expanded="open"
                    class="w-full flex items-center justify-between gap-3 bg-slate-50 hover:bg-white text-slate-800 px-4 py-3 rounded-xl border border-slate-200 text-xs font-bold focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all cursor-pointer"
                    :class="open ? 'bg-white border-indigo-500 ring-4 ring-indigo-500/10' : ''">
                    <span class="flex items-center gap-2 min-w-0">
                        <span>🔎</span>
                        <span class="truncate" x-text="current ? current.label : 'اختر رحلة...'"></span>
                        <span x-show="current" class="text-[10px] font-mono text-slate-400 shrink-0"
                            x-text="current?.meta"></span>
                    </span>
                    <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform" :class="open ? 'rotate-180' : ''"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>

                <div x-show="open" x-cloak x-transition.opacity.duration.150ms
                    class="absolute z-40 mt-2 w-full bg-white border border-slate-200 rounded-2xl shadow-xl p-2">
                    <input type="text" x-ref="search" x-model="q" autocomplete="off"
                        @keydown.enter.prevent="go(filtered[0])" placeholder="ابحث باسم الرحلة أو التاريخ أو الرقم..."
                        class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 outline-none focus:border-indigo-500 font-bold text-slate-700 mb-2">

                    <div class="max-h-72 overflow-y-auto custom-scrollbar space-y-2 pl-1">
                        <template x-for="[name, items] in groups" :key="name">
                            <div>
                                <div class="text-[10px] font-black text-slate-400 px-2 py-1" x-text="name"></div>
                                <template x-for="o in items" :key="o.url">
                                    <button type="button" @click="go(o)"
                                        class="w-full flex items-center justify-between gap-2 text-right text-xs font-bold px-3 py-2 rounded-xl cursor-pointer transition-colors"
                                        :class="o.active ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-50'">
                                        <span class="truncate" x-text="o.label"></span>
                                        <span class="text-[10px] font-mono shrink-0 px-1.5 py-0.5 rounded-md"
                                            :class="o.active ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-500'"
                                            x-text="o.meta"></span>
                                    </button>
                                </template>
                            </div>
                        </template>
                        <div x-show="filtered.length === 0" class="text-[11px] text-slate-400 text-center py-6 font-bold">
                            لا توجد رحلات مطابقة
                        </div>
                    </div>
                </div>
            </div>

            {{-- أزرار الرحلات التابعة لنفس الرحلة المجدولة --}}
            @if ($siblingTrips->count() > 1)
                <div class="pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="text-[11px] font-black text-slate-500">
                            📅 رحلات نفس الجدولة ({{ $siblingTrips->count() }})
                        </span>
                        <div class="flex items-center gap-1.5">
                            @if ($prevTrip)
                                <a href="{{ $tripUrl($prevTrip->id) }}"
                                    class="px-2.5 py-1 rounded-lg border border-slate-200 text-[11px] font-black text-slate-600 hover:border-indigo-300 hover:text-indigo-700">
                                    → السابقة
                                </a>
                            @endif
                            @if ($nextTrip)
                                <a href="{{ $tripUrl($nextTrip->id) }}"
                                    class="px-2.5 py-1 rounded-lg border border-slate-200 text-[11px] font-black text-slate-600 hover:border-indigo-300 hover:text-indigo-700">
                                    التالية ←
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2 max-h-40 overflow-y-auto custom-scrollbar">
                        @foreach ($siblingTrips as $st)
                            @php
                                $isCurrent = $st->id == $selectedTripId;
                                $isPast = $st->departure_at && \Carbon\Carbon::parse($st->departure_at)->isPast();
                            @endphp
                            <a href="{{ $tripUrl($st->id) }}" @if ($isCurrent) aria-current="page" @endif
                                class="px-3.5 py-2 rounded-xl text-xs font-bold border transition-all flex items-center gap-2
                        {{ $isCurrent
                            ? 'bg-indigo-600 border-indigo-600 text-white shadow-sm'
                            : ($isPast
                                ? 'bg-slate-50 border-slate-200 text-slate-400 hover:text-indigo-700 hover:border-indigo-300'
                                : 'bg-white border-slate-200 text-slate-600 hover:border-indigo-300 hover:text-indigo-700') }}">
                                <span class="font-mono">{{ $depLabel($st) }}</span>
                                @if ($siblingTitlesDiffer)
                                    <span class="{{ $isCurrent ? 'text-indigo-100' : 'text-slate-400' }} font-medium">
                                        {{ \Illuminate\Support\Str::limit($st->title, 24) }}
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        @if (!$activeTrip)
            <div class="bg-white border border-slate-200/70 rounded-3xl p-8 text-center my-12">
                <h3 class="text-sm font-black text-slate-800">يرجى اختيار رحلة من القائمة أعلاه</h3>
                <p class="text-xs text-slate-500 mt-1 font-medium">اختر الرحلة ليتم توليد الغرف الافتراضية وعرض قوائم الركاب
                    المتاحين للتسكين.</p>
            </div>
        @else
            {{-- إحصائيات الغرف الكلية --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6 text-right">
                @foreach ($statCards as $card)
                    <div
                        class="bg-white border border-slate-200/70 rounded-2xl p-5 shadow-sm flex items-center justify-between">
                        <div>
                            <span class="text-[11px] text-slate-400 font-bold block mb-1">{{ $card['label'] }}</span>
                            <span class="text-xl font-black font-mono {{ $card['num'] }}">{{ $card['value'] }}</span>
                        </div>
                        <span
                            class="w-11 h-11 bg-indigo-50 text-indigo-600 flex items-center justify-center rounded-2xl text-lg">{{ $card['icon'] }}</span>
                    </div>
                @endforeach
            </div>

            {{-- تحديث مخزون الغرف --}}
            @if ($activeRoomsCount > 0)
                <div class="bg-white border border-slate-200/70 shadow-sm rounded-2xl p-6 mb-6 text-right">
                    <h3 class="text-xs font-black text-slate-800 mb-4 flex items-center gap-1.5">
                        <span>⚙️</span> تحديث مخزون الغرف المتاحة لهذه الرحلة
                    </h3>

                    <form action="{{ route('agency.bookings.update_rooms', $activeTrip->id) }}" method="POST"
                        data-confirm="سيتم تحديث مخزون الغرف. قد يؤثر إنقاص العدد على الغرف الحالية، هل تريد المتابعة؟"
                        class="grid grid-cols-2 {{ $mdGrid }} gap-4">
                        @csrf

                        @foreach ([['rooms_count_1', $rc1, 'غرف مفردة (Single):'], ['rooms_count_2', $rc2, 'غرف ثنائية (Double):'], ['rooms_count_3', $rc3, 'غرف ثلاثية (Triple):'], ['rooms_count_4', $rc4, 'غرف رباعية (Quad):']] as [$fname, $fval, $flabel])
                            @if ($fval > 0)
                                <div>
                                    <label for="{{ $fname }}"
                                        class="text-[11px] text-slate-500 mb-1.5 block font-bold">{{ $flabel }}</label>
                                    <input type="number" id="{{ $fname }}" name="{{ $fname }}"
                                        value="{{ $fval }}" min="0" max="500" step="1"
                                        required inputmode="numeric"
                                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-mono outline-none focus:border-indigo-500">
                                </div>
                            @endif
                        @endforeach

                        <div class="col-span-2 {{ $mdSpan }} flex justify-end mt-2">
                            <button type="submit"
                                class="bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white font-bold text-xs px-5 py-2.5 rounded-xl transition-all cursor-pointer">
                                تحديث وإرسال المخزون ✓
                            </button>
                        </div>
                    </form>
                </div>
            @else
                <div
                    class="bg-white border border-slate-200/70 rounded-2xl p-5 mb-6 text-center text-xs text-slate-600 font-bold flex flex-col sm:flex-row items-center justify-center gap-3">
                    <span>ℹ️ لا توجد غرف مخصصة أو متاحة لتحديث مخزونها في هذه الرحلة حالياً.</span>
                    <a href="{{ route('agency.trips.edit', $activeTrip->id) }}"
                        class="px-3 py-2 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-xl transition-all text-xs font-black inline-flex items-center gap-1">
                        ✏️ تعديل بيانات الرحلة
                    </a>
                </div>
            @endif

            <div x-data="roomsBoard(@js($boardConfig))" class="w-full">

                {{-- أزرار التحكم في العرض الرئيسي --}}
                <div class="inline-flex flex-wrap gap-1 mb-6 p-1 bg-slate-100 rounded-2xl text-right">
                    <button type="button" @click="viewMode = 'shared_allocation'"
                        :class="viewMode === 'shared_allocation' ? 'bg-white text-indigo-700 shadow-sm' :
                            'text-slate-500 hover:text-slate-700'"
                        class="px-4 py-2 rounded-xl text-xs font-black transition-all flex items-center gap-2 outline-none cursor-pointer">
                        <span>📊</span> غرف العام (المتاحة للتسكين)
                        <span class="font-mono text-[10px] opacity-70">({{ $availableRoomsCount }})</span>
                    </button>

                    <button type="button" @click="viewMode = 'customer_booked'"
                        :class="viewMode === 'customer_booked' ? 'bg-white text-indigo-700 shadow-sm' :
                            'text-slate-500 hover:text-slate-700'"
                        class="px-4 py-2 rounded-xl text-xs font-black transition-all flex items-center gap-2 outline-none cursor-pointer">
                        <span>🛎️</span> الغرف المحجوزة
                        <span class="font-mono text-[10px] opacity-70">({{ $customerGroups->count() }})</span>
                    </button>
                </div>

                {{-- ===================== القسم الأول: غرف العام ===================== --}}
                <div x-show="viewMode === 'shared_allocation'"
                    class="grid grid-cols-1 xl:grid-cols-4 gap-8 items-start text-right">

                    {{-- قوائم انتظار العام --}}
                    <div class="xl:col-span-1 space-y-5">
                        <h2 class="text-sm font-black text-slate-800 flex items-center gap-1.5 mb-2">
                            <span>📋</span> قوائم انتظار العام (المشتركة)
                        </h2>

                        @if ($waitingUnknown > 0)
                            <div
                                class="bg-amber-50 border border-amber-200 text-amber-800 rounded-2xl p-3 text-[11px] font-bold">
                                ⚠️ يوجد {{ $waitingUnknown }} مقعد مشترك بالانتظار بدون جنس محدد، لذلك لا يظهر في القوائم
                                أدناه.
                            </div>
                        @endif

                        @foreach ($waitingPanels as $panel)
                            <div class="bg-white border border-slate-200/70 shadow-sm rounded-2xl p-4">
                                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-3">
                                    <span
                                        class="text-xs font-black text-slate-800 flex items-center gap-1">{{ $panel['title'] }}</span>
                                    <span
                                        class="{{ $panel['badge'] }} font-mono text-[10px] px-2 py-0.5 rounded-lg font-bold"
                                        x-text="{{ $panel['var'] }}.length"></span>
                                </div>
                                <div class="space-y-2 max-h-[250px] overflow-y-auto custom-scrollbar pl-1">
                                    <template x-for="seat in {{ $panel['var'] }}" :key="seat.id">
                                        <div
                                            class="p-2.5 bg-slate-50 border border-slate-100 rounded-xl flex items-center justify-between text-right hover:bg-slate-100/70 transition-all">
                                            <div>
                                                <p class="text-xs font-bold text-slate-800" x-text="seat.name"></p>
                                                <p class="text-[10px] text-slate-400 font-mono mt-0.5">
                                                    حجز #<span x-text="seat.booking_id"></span> |
                                                    <span class="text-slate-500 font-bold text-[9px]"
                                                        x-text="seat.sub_label || 'عام (مشترك)'"></span>
                                                </p>
                                            </div>
                                            <span
                                                class="text-[9px] font-bold text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded-md cursor-default">بالانتظار</span>
                                        </div>
                                    </template>
                                    <div x-show="{{ $panel['var'] }}.length === 0"
                                        class="text-[11px] text-slate-400 text-center py-4">
                                        {{ $panel['empty'] }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- شبكة غرف العام --}}
                    <div class="xl:col-span-3">
                        <div
                            class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-5 pb-3 border-b border-slate-200/70">
                            <h2 class="text-sm font-black text-slate-800 flex items-center gap-1.5">
                                <span>🔓</span> غرف العام
                                <span class="text-[10px] font-mono font-bold text-slate-400">
                                    (متاحة {{ $availableRoomsCount }} من {{ $boardRooms->count() }})
                                </span>
                            </h2>

                            <label class="flex items-center gap-2 text-[11px] font-bold text-slate-600 cursor-pointer">
                                <input type="checkbox" x-model="showFull"
                                    class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                إظهار الغرف الممتلئة (لإلغاء التسكين)
                            </label>
                        </div>

                        @if ($boardRooms->isEmpty())
                            <div
                                class="bg-white border border-dashed border-slate-300 rounded-3xl p-8 text-center text-xs font-bold text-slate-400">
                                لا توجد غرف عامة لهذه الرحلة.
                            </div>
                        @else
                            @if ($availableRoomsCount === 0)
                                <div x-show="!showFull"
                                    class="bg-emerald-50 border border-emerald-100 rounded-2xl p-6 mb-4 text-center text-xs font-bold text-emerald-700">
                                    ✓ جميع الغرف العامة ممتلئة. فعّل «إظهار الغرف الممتلئة» لعرضها.
                                </div>
                            @endif

                            <div
                                class="max-h-[620px] overflow-y-auto custom-scrollbar p-3 bg-slate-100/60 rounded-3xl border border-slate-200/60">
                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                                    @foreach ($boardRooms as $b)
                                        @php
                                            $room = $b->room;
                                            $seatsList = $b->seats;
                                            $statusBadge = $b->isFull
                                                ? ['ممتلئة', 'bg-slate-100 text-slate-600']
                                                : ($seatsList->count() > 0
                                                    ? ['جزئية', 'bg-amber-50 text-amber-700']
                                                    : ['فارغة', 'bg-emerald-50 text-emerald-700']);
                                        @endphp

                                        <div x-show="showFull || {{ $b->isFull ? 'false' : 'true' }}"
                                            class="bg-white border border-slate-200/70 shadow-sm rounded-2xl p-4 flex flex-col justify-between transition-all hover:shadow-md">
                                            <div>
                                                <div
                                                    class="flex justify-between items-start border-b border-slate-100 pb-2.5 mb-3 gap-2">
                                                    <div>
                                                        <h4 class="text-xs font-black text-slate-900">غرفة
                                                            {{ $b->typeLabel }}</h4>
                                                        @if ($room->room_number)
                                                            <span
                                                                class="text-[10px] font-bold text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded mt-1 inline-block">غرفة
                                                                رقم: {{ $room->room_number }}</span>
                                                        @endif
                                                    </div>

                                                    <div class="flex flex-col items-end gap-1">
                                                        <span
                                                            class="text-[10px] font-bold px-2 py-0.5 rounded-lg {{ $statusBadge[1] }}">{{ $statusBadge[0] }}</span>
                                                        @if ($b->gender === 'male')
                                                            <span
                                                                class="text-[10px] font-bold bg-blue-50 text-blue-700 px-2 py-0.5 rounded-lg">👨
                                                                رجال</span>
                                                        @elseif($b->gender === 'female')
                                                            <span
                                                                class="text-[10px] font-bold bg-rose-50 text-rose-700 px-2 py-0.5 rounded-lg">👩
                                                                نساء</span>
                                                        @elseif($b->gender === 'mixed')
                                                            <span
                                                                class="text-[10px] font-bold bg-slate-100 text-slate-600 px-2 py-0.5 rounded-lg">👫
                                                                عائلية</span>
                                                        @else
                                                            <span
                                                                class="text-[10px] font-bold bg-slate-50 text-slate-400 px-2 py-0.5 rounded-lg">🎲
                                                                غير محددة</span>
                                                        @endif
                                                    </div>
                                                </div>

                                                <div class="space-y-2 mb-4">
                                                    @for ($i = 0; $i < $b->capacity; $i++)
                                                        @php $allocatedSeat = $seatsList->get($i); @endphp

                                                        @if ($allocatedSeat)
                                                            @php
                                                                $bk = $seatBedKey($allocatedSeat);
                                                                $movePayload = [
                                                                    'id' => $allocatedSeat->id,
                                                                    'name' => $seatName($allocatedSeat),
                                                                    'gender' => $allocatedSeat->gender,
                                                                    'shared' => true,
                                                                    'booking_id' => $allocatedSeat->booking_id,
                                                                    'group' => $room->id
                                                                        ? 'room-' . $room->id
                                                                        : 'uid-' . $room->room_uid,
                                                                    'base' => '',
                                                                ];
                                                            @endphp
                                                            <div
                                                                class="p-2 bg-slate-50 border border-slate-100 rounded-xl flex items-center justify-between text-right">
                                                                <div class="flex items-center gap-1.5">
                                                                    <span
                                                                        class="text-xs">{{ $genderIcon($allocatedSeat->gender) }}</span>
                                                                    <div>
                                                                        <p class="text-xs font-bold text-slate-800">
                                                                            {{ $seatName($allocatedSeat) }}</p>
                                                                        <p class="text-[9px] text-slate-400 font-mono">حجز
                                                                            #{{ $allocatedSeat->booking_id }}</p>
                                                                        @if ($bk)
                                                                            <p class="text-[9px] text-slate-500 font-bold">
                                                                                🛏️ {{ $bedTypeLabel($bk) }}</p>
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                                <div class="flex items-center gap-0.5">
                                                                    <button type="button" title="نقل / تبديل"
                                                                        aria-label="نقل أو تبديل {{ $seatName($allocatedSeat) }}"
                                                                        @click="openMove(@js($movePayload))"
                                                                        class="text-indigo-600 hover:bg-indigo-50 rounded-lg text-[11px] px-1.5 py-0.5 font-bold cursor-pointer">⇄</button>

                                                                    <form
                                                                        action="{{ route('agency.bookings.remove_passenger') }}"
                                                                        method="POST"
                                                                        data-confirm="هل أنت متأكد من إلغاء تسكين هذا المسافر؟">
                                                                        @csrf
                                                                        <input type="hidden" name="booking_seat_id"
                                                                            value="{{ $allocatedSeat->id }}">
                                                                        <button type="submit" title="إلغاء التسكين"
                                                                            aria-label="إلغاء تسكين {{ $seatName($allocatedSeat) }}"
                                                                            class="text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors text-[11px] px-1.5 py-0.5 font-bold cursor-pointer">✕</button>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        @else
                                                            <button type="button" data-uid="{{ $b->ref }}"
                                                                data-label="{{ $b->pickLabel }}"
                                                                data-gender="{{ $b->gender }}"
                                                                @click="openAssign($el.dataset.uid, $el.dataset.label, $el.dataset.gender)"
                                                                class="w-full text-[10px] text-slate-500 hover:text-indigo-700 font-black p-2.5 flex items-center justify-center gap-1.5 border border-dashed border-slate-300 hover:border-indigo-300 hover:bg-indigo-50/50 rounded-xl transition-all outline-none cursor-pointer">
                                                                <span>➕</span> تسكين مسافر بالسرير
                                                            </button>
                                                        @endif
                                                    @endfor
                                                </div>
                                            </div>

                                            <div
                                                class="pt-2 mt-2 border-t border-slate-100 flex items-center justify-between text-[10px] text-slate-400 font-semibold">
                                                <span>حالة الاستيعاب:</span>
                                                <span
                                                    class="font-mono font-bold {{ $b->isFull ? 'text-emerald-600' : 'text-slate-700' }}">
                                                    {{ $seatsList->count() }} / {{ $b->capacity }} أسرة
                                                    @if ($b->isFull)
                                                        ✓
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- ===================== القسم الثاني: تسكين العملاء ===================== --}}
                <div x-show="viewMode === 'customer_booked'" x-cloak class="w-full text-right space-y-10">

                    <div>
                        <h2 class="text-sm font-black text-slate-800 flex items-center gap-2 mb-1">
                            <span class="text-lg">🏨</span>
                            <span>التسكين للعملاء</span>
                        </h2>
                        <p class="text-[11px] text-slate-400 font-medium mb-3">
                            كل حجز في بطاقة واحدة تضم جميع غرفه (للأشخاص الفعليين فقط بدون المقاعد الإضافية)، والغرف
                            المشتركة تظهر كل غرفة في بطاقة مستقلة.
                        </p>

                        @if ($customerGroups->isNotEmpty())
                            <div
                                class="max-h-[680px] overflow-y-auto custom-scrollbar p-3 bg-slate-100/60 rounded-3xl border border-slate-200/60">
                                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 items-start">

                                    @foreach ($cardBlocks as $block)
                                        @php
                                            $multi = $block->count() > 1;
                                            $firstG = $block->first()->g;
                                            $bookingNo = $firstG->bookingIds->first();
                                            $blockGuests = $block->sum(fn($i) => $i->g->guestCount);
                                            $blockAssigned = $block->filter(fn($i) => $i->g->assigned)->count();
                                        @endphp

                                        {{-- بطاقة الحجز الواحدة: تضم كل غرفه --}}
                                        <div
                                            class="bg-white border border-slate-200/70 rounded-2xl shadow-sm hover:shadow-md transition-shadow overflow-hidden {{ $multi ? 'md:col-span-2 xl:col-span-2' : '' }}">

                                            {{-- رأس البطاقة --}}
                                            <div
                                                class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 bg-slate-50/80 border-b border-slate-100">
                                                <div class="flex items-center gap-2">
                                                    <span class="text-sm">{{ $firstG->isShared ? '🔓' : '🧾' }}</span>
                                                    <span class="text-xs font-black text-slate-900">
                                                        {{ $firstG->isShared ? 'غرفة عامة' : 'حجز #' . $bookingNo }}
                                                    </span>
                                                    @if ($firstG->isShared)
                                                        <span
                                                            class="text-[10px] font-bold bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded-md">مشتركة</span>
                                                    @else
                                                        <span
                                                            class="text-[10px] font-bold bg-slate-100 text-slate-600 px-2 py-0.5 rounded-md">خاصة</span>
                                                    @endif
                                                </div>

                                                <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-bold">
                                                    <span
                                                        class="bg-white border border-slate-200 text-slate-600 px-2 py-0.5 rounded-md">
                                                        {{ $block->count() }} {{ $block->count() > 1 ? 'غرف' : 'غرفة' }}
                                                    </span>
                                                    <span
                                                        class="bg-white border border-slate-200 text-slate-600 px-2 py-0.5 rounded-md">
                                                        {{ $blockGuests }} نزلاء
                                                    </span>
                                                    @if ($blockAssigned === $block->count())
                                                        <span
                                                            class="bg-emerald-50 text-emerald-700 px-2 py-0.5 rounded-md">✓
                                                            مسكّن</span>
                                                    @else
                                                        <span class="bg-amber-50 text-amber-700 px-2 py-0.5 rounded-md">
                                                            ⏳ {{ $blockAssigned }}/{{ $block->count() }} مسكّن
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>

                                            {{-- لوحات الغرف داخل البطاقة --}}
                                            <div class="p-3 grid grid-cols-1 {{ $multi ? 'sm:grid-cols-2' : '' }} gap-3">
                                                @foreach ($block as $item)
                                                    @php
                                                        $key = $item->key;
                                                        $g = $item->g;
                                                        $roomIdsJson = json_encode($g->roomIds);
                                                        $seatIdsJson = json_encode($g->seatIds);
                                                    @endphp

                                                    <div class="border border-slate-200/80 rounded-xl bg-white flex flex-col justify-between"
                                                        data-card data-group="{{ $key }}">

                                                        <div class="p-3 space-y-3">
                                                            <div
                                                                class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100">
                                                                <span
                                                                    class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                                                    <span>🛏️</span>
                                                                    <span>{{ $typeLabel($g->type) }}</span>
                                                                </span>
                                                                @if ($multi)
                                                                    <span
                                                                        class="text-[10px] font-mono font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-md">
                                                                        {{ $loop->iteration }}/{{ $block->count() }}
                                                                    </span>
                                                                @endif
                                                            </div>

                                                            <div
                                                                class="flex flex-wrap items-center gap-1.5 text-[10px] font-bold">
                                                                @if ($g->assigned)
                                                                    <span
                                                                        class="bg-emerald-50 text-emerald-700 px-2 py-0.5 rounded-md">✓
                                                                        مسكّن</span>
                                                                @else
                                                                    <span
                                                                        class="bg-amber-50 text-amber-700 px-2 py-0.5 rounded-md">⏳
                                                                        بانتظار تعيين رقم الغرفة</span>
                                                                @endif
                                                                <span
                                                                    class="bg-slate-100 text-slate-600 px-2 py-0.5 rounded-md">
                                                                    {{ $g->guestCount }} نزلاء
                                                                </span>
                                                                @if ($g->bedTypes->isNotEmpty())
                                                                    <span
                                                                        class="bg-slate-100 text-slate-600 px-2 py-0.5 rounded-md">
                                                                        {{ $g->bedTypes->implode(' / ') }}
                                                                    </span>
                                                                @endif
                                                                @if ($g->extraBeds)
                                                                    <span
                                                                        class="bg-amber-50 text-amber-700 px-2 py-0.5 rounded-md">
                                                                        + {{ $g->extraBeds }} سرير إضافي
                                                                    </span>
                                                                @endif
                                                            </div>

                                                            <div class="space-y-1.5">
                                                                @foreach ($g->rows as $r)
                                                                    @php
                                                                        $p = $r->main;
                                                                        $movePayload = [
                                                                            'id' => $p->id,
                                                                            'name' => $seatName($p),
                                                                            'gender' => $p->gender,
                                                                            'shared' => $g->isShared,
                                                                            'booking_id' => $p->booking_id,
                                                                            'group' => $key,
                                                                            'base' => $g->type,
                                                                        ];
                                                                    @endphp
                                                                    <div
                                                                        class="p-2 bg-slate-50 hover:bg-slate-100/80 border border-slate-100 rounded-lg flex items-center justify-between gap-2 transition-colors">
                                                                        <span
                                                                            class="text-xs font-bold text-slate-700 truncate flex items-center gap-1.5">
                                                                            <span>{{ $genderIcon($p->gender) }}</span>
                                                                            {{ $seatName($p) }}
                                                                        </span>

                                                                        <div class="flex items-center gap-1.5 shrink-0">
                                                                            @if ($g->isShared)
                                                                                <span
                                                                                    class="text-[9px] text-slate-400 font-mono bg-white px-1.5 py-0.5 rounded border border-slate-100">
                                                                                    #{{ $p->booking_id }}
                                                                                </span>
                                                                            @endif

                                                                            <button type="button" title="نقل / تبديل"
                                                                                aria-label="نقل أو تبديل {{ $seatName($p) }}"
                                                                                @click="openMove(@js($movePayload))"
                                                                                class="text-[11px] font-black text-indigo-600 hover:bg-indigo-50 rounded-lg px-2 py-1 cursor-pointer outline-none">
                                                                                ⇄
                                                                            </button>
                                                                        </div>
                                                                    </div>
                                                                @endforeach
                                                            </div>

                                                            @if ($g->isShared && !$g->isFull && $g->roomUidOrId)
                                                                <button type="button" data-uid="{{ $g->roomUidOrId }}"
                                                                    data-label="{{ $roomLabel($g->type, $g->roomNumber) }}"
                                                                    data-gender="{{ $g->gender }}"
                                                                    @click="openAssign($el.dataset.uid, $el.dataset.label, $el.dataset.gender)"
                                                                    class="w-full text-[11px] text-indigo-700 hover:bg-indigo-50 font-black p-2 rounded-xl flex items-center justify-center gap-1.5 transition-all border border-dashed border-indigo-300 outline-none cursor-pointer">
                                                                    <span>➕</span> تسكين مسافر إضافي بالغرفة
                                                                    ({{ $g->guestCount }}/{{ $g->capacity }})
                                                                </button>
                                                            @endif
                                                        </div>

                                                        <div
                                                            class="p-3 bg-slate-50/70 border-t border-slate-100 grid grid-cols-2 gap-2">
                                                            <div>
                                                                <label
                                                                    class="text-[10px] font-bold text-slate-500 block mb-1">رقم
                                                                    الغرفة:</label>
                                                                <div class="relative">
                                                                    <input type="text" value="{{ $g->roomNumber }}"
                                                                        maxlength="20" autocomplete="off"
                                                                        data-group="{{ $key }}"
                                                                        data-room-id="{{ $g->primaryRoom?->id }}"
                                                                        data-room-ids="{{ $roomIdsJson }}"
                                                                        data-booking-id="{{ $g->bookingIds->first() }}"
                                                                        data-room-type="{{ $g->type }}"
                                                                        data-seat-ids="{{ $seatIdsJson }}"
                                                                        placeholder="رقم الغرفة"
                                                                        class="ajax-room-number-input w-full bg-white text-slate-800 px-2 py-1.5 rounded-lg border border-slate-200 text-xs font-bold text-center outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/10 transition-all">
                                                                    <span
                                                                        class="save-status-indicator absolute inset-y-0 left-2 flex items-center text-[10px] font-bold text-emerald-600 hidden">✓</span>
                                                                </div>
                                                            </div>

                                                            <div>
                                                                <label
                                                                    class="text-[10px] font-bold text-slate-500 block mb-1">الملاحظات:</label>
                                                                <div class="relative">
                                                                    <input type="text" value="{{ $g->notes }}"
                                                                        maxlength="500" autocomplete="off"
                                                                        data-group="{{ $key }}"
                                                                        data-room-id="{{ $g->primaryRoom?->id }}"
                                                                        data-room-ids="{{ $roomIdsJson }}"
                                                                        data-booking-id="{{ $g->bookingIds->first() }}"
                                                                        data-room-type="{{ $g->type }}"
                                                                        data-seat-ids="{{ $seatIdsJson }}"
                                                                        placeholder="أضف ملاحظة..."
                                                                        class="ajax-room-notes-input w-full bg-white text-slate-700 px-2 py-1.5 rounded-lg border border-slate-200 text-xs outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/10 transition-all">
                                                                    <span
                                                                        class="save-notes-indicator absolute inset-y-0 left-2 flex items-center text-[10px] font-bold text-emerald-600 hidden">✓</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach

                                </div>{{-- نهاية الـ grid --}}
                            </div>{{-- نهاية max-h scroll --}}
                        @else
                            <div
                                class="bg-white border border-dashed border-slate-300 rounded-3xl p-8 text-center space-y-2">
                                <span class="text-2xl block">🏨</span>
                                <p class="text-xs font-bold text-slate-400">لا توجد غرف مسكنة حالياً للرحلة.</p>
                            </div>
                        @endif
                    </div>

                    {{-- كشف تفاصيل حجوزات غرف العملاء --}}
                    <div id="private-rooms-table">
                        <h2 class="text-sm font-black text-slate-800 flex items-center gap-1.5 mb-3">
                            <span>📋</span> كشف تفاصيل حجوزات غرف العملاء للرحلة
                        </h2>

                        @if ($customerGroups->isNotEmpty())
                            <div class="bg-white border border-slate-200/70 shadow-sm rounded-2xl p-5">
                                <div class="overflow-x-auto max-h-[450px] overflow-y-auto custom-scrollbar">
                                    <table class="w-full text-right text-xs border-collapse">
                                        <thead class="sticky top-0 bg-slate-50 z-10">
                                            <tr class="text-slate-600 border-b border-slate-100 font-bold">
                                                <th class="p-3 rounded-r-xl">رقم الحجز</th>
                                                <th class="p-3">النزيل</th>
                                                <th class="p-3">الجنس</th>
                                                <th class="p-3">نوع الغرفة</th>
                                                <th class="p-3">نوع السرير</th>
                                                <th class="p-3">سرير إضافي</th>
                                                <th class="p-3">حالة التسكين</th>
                                                <th class="p-3 rounded-l-xl text-center">رقم الغرفة</th>
                                            </tr>
                                        </thead>

                                        @foreach ($customerGroups as $key => $g)
                                            <tbody
                                                class="border-b border-slate-100 text-slate-700 font-medium hover:bg-slate-50/60 transition-colors">
                                                @foreach ($g->rows as $r)
                                                    @php $p = $r->main; @endphp
                                                    <tr>
                                                        @if ($loop->first)
                                                            <td rowspan="{{ $g->rows->count() }}"
                                                                class="p-3 font-bold text-slate-800 align-top">
                                                                <span class="block font-mono text-[11px] text-slate-500">
                                                                    @if ($g->isShared)
                                                                        غرفة عامة
                                                                        <span
                                                                            class="text-[10px] text-slate-400">({{ $g->bookingIds->map(fn($bid) => '#' . $bid)->implode('، ') }})</span>
                                                                    @else
                                                                        #BK-{{ $g->bookingIds->first() }}
                                                                    @endif
                                                                </span>
                                                                <span data-live-notes="{{ $key }}"
                                                                    class="{{ $g->notes ? '' : 'hidden' }} mt-2 inline-block bg-slate-100 text-slate-600 px-1.5 py-0.5 rounded-md text-[10px] font-medium max-w-[200px] truncate">{{ $g->notes ? '📝 ' . $g->notes : '' }}</span>
                                                            </td>
                                                        @endif

                                                        <td class="p-3">
                                                            <span class="flex items-center gap-1.5">
                                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>
                                                                {{ $seatName($p) }}
                                                            </span>
                                                        </td>

                                                        <td class="p-3">
                                                            <span
                                                                class="bg-slate-50 text-slate-700 text-[10px] px-2 py-0.5 rounded-md font-bold inline-block">
                                                                {{ $genderText($p->gender) }}
                                                            </span>
                                                        </td>

                                                        @if ($loop->first)
                                                            <td rowspan="{{ $g->rows->count() }}"
                                                                class="p-3 font-bold text-slate-800 align-top">
                                                                {{ $typeLabel($g->type) }}
                                                            </td>
                                                            <td rowspan="{{ $g->rows->count() }}"
                                                                class="p-3 align-top text-[11px]">
                                                                {{ $g->bedTypes->implode(' / ') ?: '—' }}
                                                            </td>
                                                            <td rowspan="{{ $g->rows->count() }}"
                                                                class="p-3 align-top font-mono">
                                                                {{ $g->extraBeds ?: '—' }}
                                                            </td>

                                                            <td rowspan="{{ $g->rows->count() }}" class="p-3 align-top">
                                                                @if ($g->assigned)
                                                                    <span data-live-status="{{ $key }}"
                                                                        class="bg-emerald-50 text-emerald-700 text-[10px] px-2 py-1 rounded-md font-bold inline-flex items-center gap-1">
                                                                        ✓ مسكّن
                                                                        {{ $g->roomNumber ? 'بالغرفة رقم #' . $g->roomNumber : '(بدون رقم)' }}
                                                                    </span>
                                                                @else
                                                                    <span data-live-status="{{ $key }}"
                                                                        class="bg-amber-50 text-amber-700 text-[10px] px-2 py-1 rounded-md font-bold inline-flex items-center gap-1">
                                                                        ⏳ بالانتظار (لم يُسكّن بعد)
                                                                    </span>
                                                                @endif
                                                            </td>

                                                            <td rowspan="{{ $g->rows->count() }}"
                                                                data-live-number="{{ $key }}"
                                                                class="p-3 text-center font-mono font-bold align-top text-lg">
                                                                {{ $g->roomNumber ?: '-' }}</td>
                                                        @endif
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        @endforeach
                                    </table>
                                </div>
                            </div>
                        @else
                            <div class="bg-white border border-slate-200/70 shadow-sm rounded-2xl p-6 text-center py-12">
                                <span class="text-3xl block mb-2">🛎️</span>
                                <h3 class="text-xs font-black text-slate-400">لا توجد حجوزات غرف حالياً للرحلة.</h3>
                            </div>
                        @endif
                    </div>
                </div>{{-- نهاية قسم تسكين العملاء --}}

                {{-- ===================== نافذة اختيار المسافر للتسكين ===================== --}}
                <div x-show="assign.open" x-cloak x-transition.opacity @keydown.escape.window="closeAssign()"
                    @click.self="closeAssign()" role="dialog" aria-modal="true" aria-label="تسكين مسافر"
                    class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-slate-900/50">
                    <div class="bg-white w-full max-w-md rounded-3xl shadow-2xl p-4 text-right font-cairo" dir="rtl">

                        <div class="flex items-start justify-between gap-3 mb-3">
                            <div>
                                <h3 class="text-sm font-black text-slate-900">تسكين مسافر</h3>
                                <p class="text-[11px] text-slate-500 font-bold mt-0.5" x-text="assign.roomLabel"></p>
                                <p x-show="assign.gender === 'male'" class="text-[10px] text-blue-600 font-bold mt-0.5">
                                    غرفة رجال: تظهر قائمة الذكور فقط
                                </p>
                                <p x-show="assign.gender === 'female'" class="text-[10px] text-rose-600 font-bold mt-0.5">
                                    غرفة نساء: تظهر قائمة الإناث فقط
                                </p>
                            </div>
                            <button type="button" @click="closeAssign()" aria-label="إغلاق"
                                class="text-slate-400 hover:text-slate-700 text-sm font-bold px-2 cursor-pointer">✕</button>
                        </div>

                        <form x-ref="assignForm" action="{{ route('agency.bookings.assign_passenger') }}"
                            method="POST" class="hidden">
                            @csrf
                            <input type="hidden" name="trip_id" value="{{ $activeTrip->id }}">
                            <input type="hidden" name="trip_room_id" :value="assign.roomUid">
                            <input type="hidden" name="booking_seat_id" :value="assign.seatId">
                        </form>

                        <input type="text" x-model="assign.search" x-ref="assignSearch" autocomplete="off"
                            placeholder="🔍 ابحث بالاسم أو رقم الحجز..."
                            class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:border-indigo-500 font-bold text-slate-700 mb-3">

                        <div class="max-h-72 overflow-y-auto custom-scrollbar space-y-3 pl-1">
                            <div x-show="filteredMales.length > 0">
                                <span
                                    class="text-[10px] font-black text-blue-700 bg-blue-50 px-2 py-0.5 rounded-md block mb-1">👨
                                    ذكور بالانتظار</span>
                                <template x-for="sm in filteredMales" :key="sm.id">
                                    <button type="button" @click="pick(sm.id)" :disabled="submitting"
                                        class="w-full text-right text-xs font-bold text-slate-700 p-2 hover:bg-slate-50 rounded-xl flex items-center justify-between cursor-pointer disabled:opacity-50">
                                        <div>
                                            <span x-text="sm.name"></span>
                                            <span class="text-[9px] text-slate-500 font-bold block"
                                                x-text="sm.sub_label"></span>
                                        </div>
                                        <span class="text-[10px] text-slate-400 font-mono"
                                            x-text="'#' + sm.booking_id"></span>
                                    </button>
                                </template>
                            </div>

                            <div x-show="filteredFemales.length > 0">
                                <span
                                    class="text-[10px] font-black text-rose-700 bg-rose-50 px-2 py-0.5 rounded-md block mb-1">👩
                                    إناث بالانتظار</span>
                                <template x-for="sf in filteredFemales" :key="sf.id">
                                    <button type="button" @click="pick(sf.id)" :disabled="submitting"
                                        class="w-full text-right text-xs font-bold text-slate-700 p-2 hover:bg-slate-50 rounded-xl flex items-center justify-between cursor-pointer disabled:opacity-50">
                                        <div>
                                            <span x-text="sf.name"></span>
                                            <span class="text-[9px] text-slate-500 font-bold block"
                                                x-text="sf.sub_label"></span>
                                        </div>
                                        <span class="text-[10px] text-slate-400 font-mono"
                                            x-text="'#' + sf.booking_id"></span>
                                    </button>
                                </template>
                            </div>

                            <div x-show="filteredMales.length === 0 && filteredFemales.length === 0"
                                class="text-[11px] text-slate-400 text-center py-6 font-bold">
                                لا يوجد مسافرون مطابقون بالانتظار
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ===================== نافذة نقل / تبديل مسافر ===================== --}}
                <div x-show="move.open" x-cloak x-transition.opacity @keydown.escape.window="closeMove()"
                    @click.self="closeMove()" role="dialog" aria-modal="true" aria-label="نقل أو تبديل مسافر"
                    class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-slate-900/50">
                    <div class="bg-white w-full max-w-lg rounded-3xl shadow-2xl p-4 text-right font-cairo" dir="rtl">
                        <div class="flex items-start justify-between mb-3">
                            <div>
                                <h3 class="text-sm font-black text-slate-900">نقل / تبديل مسافر</h3>
                                <p class="text-[11px] text-slate-500 font-bold mt-0.5" x-text="move.seat?.name"></p>
                                <p class="text-[10px] text-slate-400 mt-0.5"
                                    x-text="move.seat?.shared ? 'غرفة مشتركة: التبديل مع أي غرفة مشتركة' : 'غرفة خاصة: التبديل داخل نفس الحجز فقط'">
                                </p>
                            </div>
                            <button type="button" @click="closeMove()" aria-label="إغلاق"
                                class="text-slate-400 hover:text-slate-700 px-2 cursor-pointer">✕</button>
                        </div>

                        <form x-ref="moveForm" action="{{ route('agency.bookings.move_passenger') }}" method="POST"
                            class="hidden">
                            @csrf
                            <input type="hidden" name="trip_id" value="{{ $activeTrip->id }}">
                            <input type="hidden" name="seat_id" :value="move.seat?.id">
                            <input type="hidden" name="mode" :value="move.mode">
                            <input type="hidden" name="target_seat_id" :value="move.targetSeatId">
                            <input type="hidden" name="target_room_uid" :value="move.roomUid">
                            <input type="hidden" name="anchor_seat_id" :value="move.anchorId">
                        </form>

                        <input type="text" x-model="move.search" autocomplete="off"
                            placeholder="🔍 ابحث باسم مسافر أو نوع غرفة..."
                            class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:border-indigo-500 font-bold mb-3">

                        <div class="max-h-80 overflow-y-auto custom-scrollbar space-y-2 pl-1">
                            <template x-for="t in filteredTargets" :key="t.key">
                                <div class="border border-slate-200 bg-slate-50/50 rounded-2xl p-2.5">
                                    <div
                                        class="flex items-center justify-between text-[11px] font-black text-slate-800 mb-1.5">
                                        <span x-text="t.label"></span>
                                        <span class="font-mono text-slate-500"
                                            x-text="t.guests.length + ' / ' + t.capacity"></span>
                                    </div>
                                    <template x-for="g in t.guests" :key="g.id">
                                        <button type="button" :disabled="submitting" @click="submitMove('swap', t, g)"
                                            class="w-full text-right text-xs font-bold text-slate-700 p-1.5 hover:bg-white rounded-lg flex items-center justify-between disabled:opacity-50 cursor-pointer">
                                            <span
                                                x-text="(g.gender === 'male' ? '👨 ' : (g.gender === 'female' ? '👩 ' : '👤 ')) + g.name"></span>
                                            <span class="text-[10px] text-indigo-600">⇄ تبديل</span>
                                        </button>
                                    </template>
                                    <button type="button" x-show="canMoveInto(t)" :disabled="submitting"
                                        @click="submitMove('move', t, null)"
                                        class="w-full mt-1 text-[11px] font-black text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg p-1.5 disabled:opacity-50 cursor-pointer">
                                        ↪ نقل إلى هذه الغرفة (مكان فارغ)
                                    </button>
                                </div>
                            </template>
                            <div x-show="filteredTargets.length === 0"
                                class="text-[11px] text-slate-400 text-center py-6 font-bold">
                                لا توجد غرف مناسبة للنقل أو التبديل
                            </div>
                        </div>
                    </div>
                </div>
            </div>{{-- نهاية x-data roomsBoard --}}
        @endif
    </div>

    {{-- ===================== قالب الطباعة ===================== --}}
    @if ($activeTrip)
        <div id="print-area" class="hidden">
            <div class="w-full max-w-[297mm] mx-auto bg-white p-8 rounded-[2rem] border border-slate-200 text-right font-cairo"
                dir="rtl">
                <div class="flex items-center justify-between border-b-2 border-slate-100 pb-5 mb-5">
                    <div class="flex items-center gap-3 w-1/3">
                        <div
                            class="w-12 h-12 rounded-full overflow-hidden border-2 border-slate-100 shadow-sm bg-white flex items-center justify-center">
                            @if ($agency && $agency->iconA)
                                <img src="{{ asset('storage/' . $agency->iconA) }}" alt="شعار الوكالة"
                                    class="w-full h-full object-cover">
                            @else
                                🏢
                            @endif
                        </div>
                        <div>
                            <h2 class="text-sm font-black text-[#032B53]">{{ $agency?->name }}</h2>
                            <p class="text-[9px] text-slate-400 font-bold">لخدمات السياحة والسفر</p>
                        </div>
                    </div>

                    <div class="text-center w-1/3">
                        <h1 class="text-2xl font-black text-[#032B53] tracking-wide">تقرير تسكين الغرف</h1>
                        <p class="text-[10px] text-slate-500 font-bold uppercase tracking-widest mt-0.5">ACCOMMODATION
                            REPORT</p>
                        <div class="w-24 h-0.5 bg-[#032B53] mx-auto mt-2"></div>
                    </div>

                    <div class="flex items-center justify-end gap-3 w-1/3">
                        <img src="{{ asset('images/logo.jpeg') }}" alt="عبور" class="h-16 w-auto object-contain">
                    </div>
                </div>

                <div
                    class="grid grid-cols-5 gap-2 border border-slate-200 rounded-2xl p-4 bg-slate-50/50 mb-6 text-xs font-bold text-slate-700">
                    <div class="flex items-center gap-2 justify-center border-l border-slate-200">
                        <span class="text-base">💼</span>
                        <div>
                            <span class="text-[10px] text-slate-400 block">اسم الرحلة</span>
                            <span class="text-[#032B53] font-black text-[11px]">{{ $activeTrip->title }}</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 justify-center border-l border-slate-200">
                        <span class="text-base">🏨</span>
                        <div>
                            <span class="text-[10px] text-slate-400 block">الفندق</span>
                            <span
                                class="text-[#032B53] font-black text-[11px]">{{ $activeTrip->hotel_name ?? '---' }}</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 justify-center border-l border-slate-200">
                        <span class="text-base">📍</span>
                        <div>
                            <span class="text-[10px] text-slate-400 block">المدينة</span>
                            <span
                                class="text-[#032B53] font-black text-[11px]">{{ $activeTrip->to_city ?? '---' }}</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 justify-center border-l border-slate-200">
                        <span class="text-base">📅</span>
                        <div>
                            <span class="text-[10px] text-slate-400 block">تاريخ المغادرة</span>
                            <span class="text-[#032B53] font-mono text-[11px]">
                                {{ $activeTrip->departure_at ? \Carbon\Carbon::parse($activeTrip->departure_at)->format('d / m / Y') : '---' }}
                            </span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 justify-center">
                        <span class="text-base">📅</span>
                        <div>
                            <span class="text-[10px] text-slate-400 block">تاريخ الوصول</span>
                            <span class="text-[#032B53] font-mono text-[11px]">
                                {{ $activeTrip->arrival_at ? \Carbon\Carbon::parse($activeTrip->arrival_at)->format('d / m / Y') : '---' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div
                    class="bg-[#032B53] text-white grid grid-cols-[50px_130px_1fr_110px_200px_200px] items-center font-black text-[11px] text-center py-3.5 rounded-2xl mb-4 shadow-sm">
                    <div class="text-center">م</div>
                    <div class="border-r border-white/20 text-center">رقم الحجز</div>
                    <div class="border-r border-white/20 text-center">الغرفة والنزلاء</div>
                    <div class="border-r border-white/20 text-center">نوع الغرفة</div>
                    <div class="border-r border-white/20 text-center">ملاحظات السكن والغرف</div>
                    <div class="border-r border-white/20 text-center">ملاحظات الفندق والإدارة</div>
                </div>

                <div class="space-y-4">
                    @forelse($printGroups as $g)
                        @php
                            $personIconsCount = min($g->seats->count(), 4);
                            $typeIcons = match ($g->type) {
                                'single' => 1,
                                'double' => 2,
                                'triple' => 3,
                                'quad' => 4,
                                default => min($g->seats->count(), 4),
                            };
                            $printTypeLabel = $typeLabel($g->type);
                            $prevGroup = $loop->first ? null : $printGroups[$loop->index - 1];
                        @endphp
                        @if ($loop->first || $prevGroup->isShared !== $g->isShared)
                            <div class="rounded-xl px-4 py-2 text-xs font-black flex items-center justify-between bg-slate-100 text-slate-800"
                                style="break-after: avoid;">
                                <span>{{ $g->isShared ? '🔓 الغرف المشتركة (عام): نزلاء من حجوزات مختلفة' : '🔒 الغرف الخاصة: لأصحاب الحجز' }}</span>
                                <span class="font-mono">{{ $g->isShared ? $printSharedRooms : $printPrivateRooms }}
                                    غرفة</span>
                            </div>
                        @endif

                        <div
                            class="grid grid-cols-[50px_130px_1fr_110px_200px_200px] items-stretch border border-slate-200 rounded-2xl overflow-hidden min-h-[110px] page-break-inside-avoid bg-white">
                            <div
                                class="flex items-center justify-center bg-slate-50/80 border-l border-slate-200 font-bold text-slate-800">
                                <span
                                    class="w-7 h-7 rounded-lg bg-[#032B53] text-white flex items-center justify-center font-black text-xs">
                                    {{ $loop->iteration }}
                                </span>
                            </div>

                            <div
                                class="border-l border-slate-200 p-3 flex flex-col items-center justify-center bg-slate-50/40">
                                <span class="font-mono font-black text-xs text-[#032B53] text-center">
                                    @if ($g->isShared)
                                        عام: {{ $g->bookingIds->implode('، ') }}
                                    @else
                                        {{ $g->bookingIds->first() }}
                                    @endif
                                </span>
                                <div class="flex items-center justify-center gap-0.5 text-slate-500 my-1.5">
                                    @for ($i = 0; $i < $personIconsCount; $i++)
                                        <span class="text-xs">👤</span>
                                    @endfor
                                </div>
                                <span class="text-[10px] text-slate-500 font-bold">{{ $g->seats->count() }} نزلاء</span>
                            </div>

                            <div class="border-l border-slate-200 p-3 flex items-center justify-center bg-white">
                                <div
                                    class="border border-slate-200 rounded-xl bg-slate-50/30 p-2.5 flex-1 min-w-[130px] max-w-[260px] shadow-sm">
                                    <div
                                        class="flex items-center justify-center gap-1 border-b border-slate-100 pb-1 mb-1.5 text-[#032B53] font-black text-[10px]">
                                        <span>🛏️</span>
                                        <span>الغرفة {{ $g->roomNumber ?: 'بدون رقم' }}</span>
                                    </div>
                                    <ul class="text-[10px] text-slate-700 space-y-1">
                                        @foreach ($g->seats as $index => $p)
                                            <li class="truncate flex items-center gap-1">
                                                <span
                                                    class="text-slate-400 font-mono text-[9px]">{{ $index + 1 }}.</span>
                                                <span class="font-bold text-slate-800">{{ $seatName($p) }}</span>
                                                @if ($g->isShared)
                                                    <span
                                                        class="text-[9px] text-slate-500 font-mono">#{{ $p->booking_id }}</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>

                            <div
                                class="border-l border-slate-200 p-3 flex flex-col items-center justify-center text-center bg-white">
                                <span
                                    class="text-[9px] font-black px-2 py-0.5 rounded-md mb-1 bg-slate-100 text-slate-700">
                                    {{ $g->isShared ? '🔓 مشتركة' : '🔒 خاصة' }}
                                </span>
                                <span class="text-[11px] font-black text-slate-800 mb-1">{{ $printTypeLabel }}</span>

                                <div class="flex items-center justify-center gap-0.5 text-[#032B53]">
                                    @for ($i = 0; $i < $typeIcons; $i++)
                                        <span class="text-[10px]">👤</span>
                                    @endfor
                                </div>
                                <span
                                    class="text-[9px] text-slate-500 mt-1">{{ $g->bedTypes->implode(' / ') ?: 'نوع السرير غير محدد' }}</span>
                                @if ($g->extraBeds)
                                    <span class="text-[9px] text-slate-700 font-bold">أسرة إضافية:
                                        {{ $g->extraBeds }}</span>
                                @endif
                            </div>

                            <div
                                class="border-l border-slate-200 p-3 flex items-center justify-center text-center bg-slate-50/10">
                                <span class="text-[11px] text-slate-600 italic font-medium leading-relaxed">
                                    {{ $g->notes ?: 'لا توجد ملاحظات خاصة بالمسكن' }}
                                </span>
                            </div>

                            <div class="p-3 flex flex-col justify-between bg-white">
                                <h4 class="text-[9px] font-black text-slate-400 mb-1 text-center">📝 ملاحظات الفندق</h4>
                                <div class="flex-1 flex flex-col justify-around gap-1.5">
                                    <div class="border-b border-dashed border-slate-300 h-4"></div>
                                    <div class="border-b border-dashed border-slate-300 h-4"></div>
                                    <div class="border-b border-dashed border-slate-300 h-4"></div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div
                            class="p-8 text-center text-slate-400 italic text-xs font-bold border border-dashed border-slate-200 rounded-2xl">
                            لا توجد غرف مسكنة للطباعة حالياً
                        </div>
                    @endforelse
                </div>

                <div class="mt-8 grid grid-cols-3 gap-6 items-end">
                    <div class="col-span-1 border border-slate-200 rounded-2xl p-4 bg-slate-50/30 text-right">
                        <h4 class="text-xs font-black text-[#032B53] flex items-center gap-1 mb-2">
                            <span>📝</span> ملاحظات هامة للطباعة:
                        </h4>
                        <ul class="text-[10px] text-slate-500 font-bold space-y-1.5 leading-relaxed">
                            <li class="flex items-start gap-1">
                                <span class="text-slate-400">•</span>
                                <span>يرجى تسليم هذا الكشف المعتمد رسمياً إلى موظفي استقبال الفندق لتسهيل عملية توزيع
                                    الغرف.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="col-span-2 grid grid-cols-4 gap-3">
                        @foreach ([['إجمالي النزلاء', $totalGuests], ['إجمالي الغرف', $totalRoomsCount], ['أسرة مفردة / مزدوجة', $printSingleBeds . ' / ' . $printDoubleBeds], ['أسرة إضافية', $totalExtraBeds], ['غير مسكّنين', $unassignedGuestCount], ['النساء', $printFemales], ['الرجال', $printMales], ['عدد الحجوزات', $totalBookingsCount]] as [$sLabel, $sValue])
                            <div
                                class="border border-slate-200 rounded-2xl p-3 text-center bg-white shadow-sm flex flex-col justify-between">
                                <span class="text-[9px] text-slate-400 font-bold block mb-1">{{ $sLabel }}</span>
                                <span class="text-base font-black text-[#032B53] font-mono">{{ $sValue }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- جافا سكريبت --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            /* ---------- 0) عام: تأكيد + منع الإرسال المزدوج للنماذج (بدون inline handlers) ---------- */
            document.addEventListener('submit', function(e) {
                const f = e.target;
                if (!(f instanceof HTMLFormElement)) return;

                const msg = f.dataset.confirm;
                if (msg && !confirm(msg)) {
                    e.preventDefault();
                    return;
                }
                if (f.dataset.submitted === '1') {
                    e.preventDefault();
                    return;
                }
                f.dataset.submitted = '1';
                f.querySelectorAll('button[type="submit"]').forEach(b => b.disabled = true);
            });

            // عند الرجوع بزر "رجوع" المتصفح نعيد تفعيل الأزرار
            window.addEventListener('pageshow', function(e) {
                if (!e.persisted) return;
                document.querySelectorAll('form[data-submitted]').forEach(f => {
                    delete f.dataset.submitted;
                    f.querySelectorAll('button[type="submit"]').forEach(b => b.disabled = false);
                });
            });

            document.querySelectorAll('[data-print-report]').forEach(btn =>
                btn.addEventListener('click', printCustomTable));



            /* ---------- 1) حفظ رقم الغرفة والملاحظات عبر AJAX ---------- */
            const CSRF = @js(csrf_token());
            const TRIP_ID = @js($selectedTripId);
            const ROUTES = {
                room_number: @js(route('agency.bookings.room_number.update')),
                notes: @js(route('agency.bookings.room_notes.update'))
            };

            const borderStates = {
                idle: 'border-slate-200',
                saving: 'border-indigo-400',
                ok: 'border-emerald-500',
                error: 'border-rose-400'
            };

            const esc = s => (window.CSS && CSS.escape) ? CSS.escape(String(s)) : String(s).replace(/["\\]/g,
                '\\$&');

            function setBorder(input, state) {
                input.classList.remove(...Object.values(borderStates));
                input.classList.add(borderStates[state]);
            }

            function syncCardIds(input, newRoomId) {
                const card = input.closest('[data-card]');
                if (!card) return;
                card.querySelectorAll('.ajax-room-number-input, .ajax-room-notes-input').forEach(i => {
                    i.dataset.roomId = newRoomId;
                    i.dataset.roomIds = JSON.stringify([newRoomId]);
                });
            }

            function updateTable(group, field, value) {
                const g = esc(group);
                if (field === 'room_number') {
                    document.querySelectorAll(`[data-live-number="${g}"]`).forEach(el => {
                        el.textContent = value || '-';
                    });
                    document.querySelectorAll(`[data-live-status="${g}"]`).forEach(el => {
                        el.className =
                            'bg-emerald-50 text-emerald-700 text-[10px] px-2 py-1 rounded-md font-bold inline-flex items-center gap-1';
                        el.textContent = value ? `✓ مسكّن بالغرفة رقم #${value}` : '✓ مسكّن (بدون رقم)';
                    });
                } else {
                    document.querySelectorAll(`[data-live-notes="${g}"]`).forEach(el => {
                        el.textContent = value ? '📝 ' + value : '';
                        el.classList.toggle('hidden', !value);
                    });
                }
            }

            function parseJsonArray(str) {
                try {
                    const v = JSON.parse(str || '[]');
                    return Array.isArray(v) ? v : [];
                } catch (e) {
                    return [];
                }
            }

            async function saveRoomField(input, field, indicatorSelector) {
                if (input.dataset.busy === '1') return;
                const value = input.value.trim();

                // لا إرسال إن لم تتغير القيمة
                if (value === (input.dataset.original || '')) return;

                if (field === 'room_number' && value !== '') {
                    const duplicated = Array.from(document.querySelectorAll('.ajax-room-number-input'))
                        .some(o => o !== input && o.value.trim() === value);
                    if (duplicated && !confirm(
                            `رقم الغرفة ${value} مُدخل مسبقاً لغرفة أخرى. هل تريد المتابعة؟`)) {
                        input.value = input.dataset.original || '';
                        return;
                    }
                }

                input.dataset.busy = '1';
                input.readOnly = true;
                setBorder(input, 'saving');
                const indicator = input.parentElement.querySelector(indicatorSelector);

                try {
                    const res = await fetch(ROUTES[field], {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': CSRF,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            room_id: input.dataset.roomId || null,
                            room_ids: parseJsonArray(input.dataset.roomIds),
                            seat_ids: parseJsonArray(input.dataset.seatIds),
                            [field]: value,
                            trip_id: TRIP_ID,
                            booking_id: input.dataset.bookingId,
                            room_type: input.dataset.roomType
                        })
                    });

                    if (res.status === 419) throw new Error(
                        'انتهت صلاحية الجلسة، حدّث الصفحة ثم أعد المحاولة.');
                    if (res.status === 401) throw new Error('يجب تسجيل الدخول من جديد.');
                    if (res.status === 403) throw new Error('ليست لديك صلاحية لتنفيذ هذا الإجراء.');
                    if (res.status === 429) throw new Error('محاولات كثيرة، انتظر قليلاً ثم أعد المحاولة.');

                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.success) {
                        throw new Error(data.message || 'حدث خطأ أثناء الحفظ.');
                    }

                    input.dataset.original = value;
                    if (data.new_room_id) syncCardIds(input, data.new_room_id);
                    updateTable(input.dataset.group, field, value);

                    setBorder(input, 'ok');
                    if (indicator) indicator.classList.remove('hidden');
                    setTimeout(() => {
                        if (indicator) indicator.classList.add('hidden');
                        setBorder(input, 'idle');
                    }, 2000);
                } catch (err) {
                    input.value = input.dataset.original || '';
                    setBorder(input, 'error');
                    setTimeout(() => setBorder(input, 'idle'), 3000);
                    alert(err.message || 'حدث خطأ أثناء الحفظ.');
                } finally {
                    input.readOnly = false;
                    input.dataset.busy = '0';
                }
            }

            function bindRoomInputs(selector, field, indicatorSelector) {
                document.querySelectorAll(selector).forEach(input => {
                    input.dataset.original = input.value.trim();
                    input.addEventListener('keydown', e => {
                        if (e.key === 'Enter') {
                            e.preventDefault();
                            input.blur();
                        }
                    });
                    input.addEventListener('change', () => saveRoomField(input, field, indicatorSelector));
                });
            }

            bindRoomInputs('.ajax-room-number-input', 'room_number', '.save-status-indicator');
            bindRoomInputs('.ajax-room-notes-input', 'notes', '.save-notes-indicator');
        });

        /* ---------- 3) الطباعة عبر iframe مخفي ---------- */
        function printCustomTable() {
            const printElement = document.getElementById('print-area');

            if (!printElement) {
                alert('لم يتم العثور على قالب الطباعة للرحلة الحالية!');
                return;
            }

            const old = document.getElementById('print-iframe');
            if (old) old.remove();

            const iframe = document.createElement('iframe');
            iframe.id = 'print-iframe';
            iframe.setAttribute('aria-hidden', 'true');
            iframe.style.cssText =
                'position:fixed;left:-10000px;top:0;width:1123px;height:794px;border:0;visibility:hidden;';
            document.body.appendChild(iframe);

            const doc = iframe.contentWindow.document;
            doc.open();
            doc.write(
                '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><title>تقرير السكن - منصة عبور</title></head><body></body></html>'
            );
            doc.close();

            const pending = [];
            document.querySelectorAll('link[rel="stylesheet"]').forEach(l => {
                const link = doc.createElement('link');
                link.rel = 'stylesheet';
                link.href = l.href;
                pending.push(new Promise(r => {
                    link.onload = link.onerror = r;
                }));
                doc.head.appendChild(link);
            });
            document.querySelectorAll('style').forEach(s => doc.head.appendChild(doc.importNode(s, true)));

            const printStyle = doc.createElement('style');
            printStyle.textContent = `
                @page { size: A4 landscape; margin: 6mm; }
                body { font-family: 'Cairo', sans-serif !important; background: #fff; padding: 12px; color: #000; }
                * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
                .page-break-inside-avoid { page-break-inside: avoid !important; break-inside: avoid !important; }
            `;
            doc.head.appendChild(printStyle);

            doc.body.innerHTML = '<div class="w-full font-cairo">' + printElement.innerHTML + '</div>';

            Array.from(doc.images).forEach(img => {
                if (!img.complete) {
                    pending.push(new Promise(r => {
                        img.onload = img.onerror = r;
                    }));
                }
            });
            if (doc.fonts && doc.fonts.ready) pending.push(doc.fonts.ready);

            iframe.contentWindow.addEventListener('afterprint', () => iframe.remove());

            Promise.race([Promise.all(pending), new Promise(r => setTimeout(r, 5000))]).then(() => {
                setTimeout(() => {
                    iframe.contentWindow.focus();
                    iframe.contentWindow.print();
                }, 300);
            });
        }
    </script>
@endsection
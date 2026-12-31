<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin Dashboard | HomeCourt PickleHouse</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])
    <style>
        body { font-family: 'Inter', sans-serif; }
        [x-cloak] { display: none !important; }
        @media print {
            body * { visibility: hidden; }
            #printable-receipt, #printable-receipt * { visibility: visible; }
            #printable-receipt { position: absolute; left: 0; top: 0; width: 100%; }
        }
    </style>
    <script type="application/json" id="bookings-data">{!! json_encode($bookings, JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <script type="application/json" id="courts-data">{!! json_encode($courts, JSON_HEX_TAG) !!}</script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen antialiased flex flex-col"
      x-data="adminDashboard(JSON.parse(document.getElementById('bookings-data').textContent), JSON.parse(document.getElementById('courts-data').textContent))">

    <!-- AJAX FLASH TOAST -->
    <div x-show="flashMessage" x-cloak x-transition
         class="fixed top-4 right-4 z-[60] max-w-sm rounded-2xl border p-4 text-sm font-bold shadow-2xl"
         :class="flashType === 'error' ? 'border-red-500/30 bg-red-900/90 text-red-200' : 'border-lime-500/30 bg-lime-900/90 text-lime-200'"
         x-text="flashMessage">
    </div>

    <!-- Top Navigation Header -->
    <header class="border-b border-slate-800 bg-slate-900/90 backdrop-blur-md sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-6 py-4 flex justify-between items-center">
            <div class="flex items-center space-x-3">
                <span class="text-2xl">🏓</span>
                <span class="text-xl font-extrabold text-lime-400">HomeCourt <span class="text-white">Admin</span></span>
            </div>
            <div class="flex items-center space-x-4">
                <span class="text-xs font-semibold text-slate-400 bg-slate-800 px-3 py-1.5 rounded-lg border border-slate-700">👤 {{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="text-xs font-bold text-red-400 hover:text-red-300 transition">Logout</button>
                </form>
            </div>
        </div>
    </header>

    <main class="flex-grow max-w-7xl mx-auto w-full px-6 py-8">

        @if (session('success'))
            <div class="mb-6 rounded-2xl border border-lime-500/30 bg-lime-900/20 p-4 text-lime-300 font-bold text-sm">
                ✓ {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="mb-6 rounded-2xl border border-red-500/30 bg-red-900/20 p-4 text-red-300 font-bold text-sm">
                ✕ {{ session('error') }}
            </div>
        @endif

        <!-- TOP METRICS GRID -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-7 gap-4 mb-8">
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Bookings</div>
                <div class="text-2xl font-black text-white mt-1">{{ $totalBookings }}</div>
            </div>
            <div class="bg-slate-900 border border-amber-500/30 rounded-2xl p-4 bg-amber-500/5">
    <div class="text-[10px] font-bold uppercase tracking-wider text-amber-400">Pending</div>
    <div class="text-2xl font-black text-amber-400 mt-1">{{ $pendingCount }}</div>
        <template x-if="pendingByCourt.length > 0">
    <div class="flex flex-col gap-1.5 mt-2">
        <template x-for="data in pendingByCourt" :key="data.courtName">
            <div>
                <button @click="expandedPendingCourt = (expandedPendingCourt === data.courtName ? null : data.courtName)" class="w-full text-left text-[9px] font-bold text-amber-300 bg-amber-500/10 border border-amber-500/20 hover:border-amber-400 px-2 py-1 rounded-lg transition" x-text="data.courtName + ' (' + data.count + ')'"></button>
                <template x-if="expandedPendingCourt === data.courtName">
                    <select @change="goToPendingDate($event.target.value)" class="mt-1 w-full text-[9px] bg-slate-950 border border-amber-500/30 rounded-lg px-2 py-1 text-amber-300 outline-none focus:border-amber-400">
                        <option value="">Select a date...</option>
                        <template x-for="d in data.dates" :key="data.courtName + d.date">
                            <option :value="d.date" x-text="formatDateShort(d.date) + ' — ' + d.count + ' slot' + (d.count > 1 ? 's' : '')"></option>
                        </template>
                    </select>
                </template>
            </div>
        </template>
    </div>
</template>
</div>
            <div class="bg-slate-900 border border-emerald-500/30 rounded-2xl p-4 bg-emerald-500/5">
                <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-400">Confirmed</div>
                <div class="text-2xl font-black text-emerald-400 mt-1">{{ $confirmedCount }}</div>
            </div>
            <div class="bg-slate-900 border border-blue-500/30 rounded-2xl p-4 bg-blue-500/5">
                <div class="text-[10px] font-bold uppercase tracking-wider text-blue-400">Today's</div>
                <div class="text-2xl font-black text-blue-400 mt-1">{{ $todaysCount }}</div>
            </div>
            <div class="bg-slate-900 border border-red-500/30 rounded-2xl p-4 bg-red-500/5">
                <div class="text-[10px] font-bold uppercase tracking-wider text-red-400">Cancelled</div>
                <div class="text-2xl font-black text-red-400 mt-1">{{ $cancelledCount }}</div>
            </div>

            <div class="bg-slate-900 border border-lime-500/40 rounded-2xl p-4 bg-lime-500/5 col-span-2 flex flex-col justify-between">
                <div class="flex justify-between items-start mb-2 gap-2">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-lime-400">Revenue Tracker</div>
                    <div class="flex gap-1 items-center">
                        <input type="date" x-model="revenueFilterDate" class="bg-slate-950 border border-lime-500/30 rounded-lg px-2 py-1 text-[10px] text-white outline-none focus:border-lime-400" title="Filter by Date">
                        <select x-model="revenueFilterCourt" class="bg-slate-950 border border-lime-500/30 rounded-lg px-2 py-1 text-[10px] text-white outline-none focus:border-lime-400" title="Filter by Court">
                            <option value="">All Courts</option>
                            <template x-for="c in courts" :key="c.id"><option :value="c.id" x-text="c.name"></option></template>
                        </select>
                        <button type="button" @click="revenueFilterDate = ''; revenueFilterCourt = ''" class="bg-slate-800 hover:bg-slate-700 text-slate-300 text-[10px] px-2 py-1 rounded border border-slate-700 transition" title="Clear Filters">Clear</button>
                    </div>
                </div>
                <div class="text-[10px] text-slate-400 mt-1">Court revenue</div>
                <div class="text-2xl font-black text-lime-400" x-text="calculatedRevenue"></div>
                <div class="mt-1 text-[11px] font-bold text-amber-300">Booking fees: <span x-text="calculatedFees"></span></div>
                
            </div>
            
        </div>

        <button type="button" @click="showRevenueBreakdown = !showRevenueBreakdown" class="mt-2 text-[10px] font-bold text-lime-400/70 hover:text-lime-400 underline">
    <span x-text="showRevenueBreakdown ? 'Hide monthly breakdown' : 'View monthly breakdown'"></span>
</button>

<template x-if="showRevenueBreakdown">
    <div class="mt-3 pt-3 border-t border-lime-500/20">
        <div class="flex items-center justify-between mb-2">
            <span class="text-[10px] font-bold text-lime-400/70 uppercase">Year</span>
            <select x-model.number="revenueBreakdownYear" class="bg-slate-950 border border-lime-500/30 rounded-lg px-2 py-1 text-[11px] text-white outline-none focus:border-lime-400">
                <template x-for="y in availableRevenueYears" :key="y">
                    <option :value="y" x-text="y"></option>
                </template>
            </select>
        </div>
        <div class="flex flex-col gap-1 max-h-48 overflow-y-auto pr-1">
            <template x-for="m in monthlyRevenueBreakdown" :key="m.month">
                <div class="flex justify-between items-center text-[11px] py-1 px-2 rounded-lg" :class="m.total > 0 ? 'bg-lime-500/10' : 'opacity-40'">
                    <span class="text-slate-300" x-text="m.month"></span>
                    <span class="text-slate-500" x-text="m.count + ' booking' + (m.count !== 1 ? 's' : '')"></span>
                    <span class="text-amber-300" x-text="m.fees > 0 ? '+₱' + m.fees.toFixed(2) + ' fees' : ''"></span>
                    <span class="font-bold text-lime-400" x-text="'₱' + m.total.toFixed(2)"></span>
                </div>
            </template>
        </div>
    </div>
</template>

        <!-- NAVIGATION CONTROLS -->
        <div class="flex space-x-3 mb-6 border-b border-slate-800 pb-3">
            <button @click="activeTab = 'bookings'" :class="activeTab === 'bookings' ? 'bg-lime-400 text-slate-950 font-bold' : 'bg-slate-900 text-slate-400 hover:text-white'" class="px-5 py-2.5 rounded-xl text-sm transition">📋 Booking History</button>
            <button @click="activeTab = 'schedule'" :class="activeTab === 'schedule' ? 'bg-lime-400 text-slate-950 font-bold' : 'bg-slate-900 text-slate-400 hover:text-white'" class="px-5 py-2.5 rounded-xl text-sm transition">🗓️ Schedule Grid</button>
            <button @click="activeTab = 'openplay'" :class="activeTab === 'openplay' ? 'bg-lime-400 text-slate-950 font-bold' : 'bg-slate-900 text-slate-400 hover:text-white'" class="px-5 py-2.5 rounded-xl text-sm transition">🏓 Open Play</button>
            <button @click="activeTab = 'courts'" :class="activeTab === 'courts' ? 'bg-lime-400 text-slate-950 font-bold' : 'bg-slate-900 text-slate-400 hover:text-white'" class="px-5 py-2.5 rounded-xl text-sm transition">⚙️ Court Settings</button>
            <button @click="activeTab = 'pricing'" :class="activeTab === 'pricing' ? 'bg-lime-400 text-slate-950 font-bold' : 'bg-slate-900 text-slate-400 hover:text-white'" class="px-5 py-2.5 rounded-xl text-sm transition">💰 Pricing</button>
        </div>

        <!-- SECTION 1: INTERACTIVE SCHEDULE GRID -->
        <div x-show="activeTab === 'schedule'" x-cloak x-effect="selectedDate; selectedCourtId; walkInSlots = []" class="bg-slate-900 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xl">
            <div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <div class="text-xs font-bold uppercase tracking-widest text-lime-400">Admin Live Schedule</div>
                    <h3 class="text-2xl font-black text-white mt-1">Select Court & Slot Verification</h3>
                </div>

                <div class="flex flex-wrap items-end gap-3">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Quick Day Nav</label>
                        <div class="flex items-center bg-slate-800 rounded-xl border border-slate-700 p-1">
                            <button type="button" @click="changeDate(-1)" class="px-2.5 py-1 text-xs font-bold text-slate-300 hover:text-white hover:bg-slate-700 rounded-lg transition">◀ Prev</button>
                            <button type="button" @click="setToday()" class="px-2.5 py-1 text-xs font-bold text-lime-400 hover:bg-slate-700 rounded-lg transition">Today</button>
                            <button type="button" @click="changeDate(1)" class="px-2.5 py-1 text-xs font-bold text-slate-300 hover:text-white hover:bg-slate-700 rounded-lg transition">Next ▶</button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Date</label>
                        <input type="date" x-model="selectedDate" class="rounded-xl border border-slate-700 bg-slate-800 px-3 py-1.5 text-white text-xs outline-none focus:border-lime-400">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Court</label>
                        <select x-model="selectedCourtId" @change="$dispatch('court-changed')" class="rounded-xl border border-slate-700 bg-slate-800 px-3 py-1.5 text-white text-xs outline-none focus:border-lime-400">
                            <template x-for="c in courts" :key="c.id"><option :value="c.id" x-text="c.name"></option></template>
                        </select>
                    </div>
                </div>
            </div>

            <div class="mb-4 flex items-center justify-between gap-3 rounded-2xl border border-slate-700 bg-slate-800/60 px-4 py-3"><div class="text-sm text-slate-300"><span x-show="walkInSlots.length === 0">Click free slots below, then press the button to book.</span><span x-show="walkInSlots.length > 0"><b class="text-white" x-text="walkInSlots.length"></b> slot(s) · <b class="text-lime-400" x-text="'₱' + walkInTotal.toFixed(2)"></b> <span class="text-[11px] text-slate-400">(no booking fee)</span></span></div><div class="flex gap-2"><button type="button" x-show="walkInSlots.length > 0" @click="clearWalkIn()" class="px-3 py-2 text-xs font-bold text-slate-400 hover:text-white">Clear</button><button type="button" :disabled="walkInSlots.length === 0" @click="showWalkInModal = true" :class="walkInSlots.length === 0 ? 'bg-slate-700 text-slate-500 cursor-not-allowed' : 'bg-lime-400 text-slate-950 hover:bg-lime-300'" class="rounded-xl px-5 py-2 text-sm font-bold">Book selected slots</button></div></div>
   <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
                <template x-for="slot in allSlots" :key="slot">
                    <button @click="handleSlotClick(slot)" :class="getSlotStyle(slot)" class="p-3 rounded-2xl border text-center transition flex flex-col items-center justify-between min-h-[105px] relative overflow-hidden group">
                        <div class="text-xs font-bold text-slate-300" x-text="slotRange(slot)"></div>
                        <div class="my-1.5 w-full text-center">
                            <template x-if="getBookingForSlot(slot)">
                                <div class="flex flex-col items-center">
                                    <span class="text-[11px] font-black tracking-wider text-lime-400 truncate max-w-full" x-text="getBookingForSlot(slot).booking_reference"></span>
                                    <span class="text-[10px] font-medium text-slate-300 truncate max-w-full" x-text="getBookingForSlot(slot).customer_name || getBookingForSlot(slot).customer?.full_name"></span>
                                </div>
                            </template>
                            <template x-if="!getBookingForSlot(slot)">
                                <span class="text-[11px] font-medium text-slate-600 group-hover:text-lime-400 transition" x-text="(isWalkInSelected(slot) ? '✓ ' : '+ Walk-In · ') + '₱' + walkInRate(slot)"></span>
                            </template>
                        </div>
                        <span class="text-[9px] uppercase px-2 py-0.5 rounded-md truncate max-w-full font-extrabold tracking-wide" :class="getBadgeStyle(slot)" x-text="getSlotStatusLabel(slot)"></span>
                    </button>
                </template>
            </div>
        </div>

        <div x-show="activeTab === 'schedule' && walkInSlots.length > 0" x-cloak class="fixed bottom-4 left-1/2 -translate-x-1/2 z-40 flex items-center gap-4 rounded-2xl border border-lime-400/40 bg-slate-900/95 px-5 py-3 shadow-2xl backdrop-blur"><div class="text-sm text-white"><span class="font-black" x-text="walkInSlots.length"></span> slot(s) selected · <span class="font-black text-lime-400" x-text="'₱' + walkInTotal.toFixed(2)"></span> <span class="text-[11px] text-slate-400">(no booking fee)</span></div><button type="button" @click="clearWalkIn()" class="text-xs font-bold text-slate-400 hover:text-white">Clear</button><button type="button" @click="showWalkInModal = true" class="rounded-xl bg-lime-400 px-4 py-2 text-sm font-bold text-slate-950 hover:bg-lime-300">Walk-in booking</button></div>
<!-- SECTION 2: BOOKING HISTORY TABLE -->
        <div x-show="activeTab === 'bookings'" x-cloak class="bg-slate-900 border border-slate-800 rounded-3xl overflow-hidden shadow-xl">
    <div class="bg-slate-950 p-4 border-b border-slate-800 flex flex-wrap gap-4 items-end">
        <div>
            <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Filter by Date</label>
            <input type="date" x-model="historyFilterDate" class="rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-white text-xs outline-none focus:border-lime-400">
        </div>
        <div>
            <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Filter by Court</label>
            <select x-model="historyFilterCourt" class="rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-white text-xs outline-none focus:border-lime-400">
                <option value="">All Courts</option>
                <template x-for="c in courts" :key="c.id"><option :value="c.id" x-text="c.name"></option></template>
            </select>
        </div>
        <div>
            <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Search Reference / Name</label>
            <input type="text" x-model="historySearchQuery" placeholder="e.g. PKL-XOPCOD or name" class="rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-white text-xs outline-none focus:border-lime-400 w-56">
        </div>
        <button @click="historyFilterDate = ''; historyFilterCourt = ''; historySearchQuery = ''" class="px-3 py-1.5 text-xs font-bold text-slate-400 hover:text-white bg-slate-800 rounded-lg">Clear Filters</button>
        <button type="button" @click="showDeleteAllModal = true" class="ml-auto px-3 py-1.5 text-xs font-bold text-red-300 hover:text-white bg-red-900/40 hover:bg-red-800/60 rounded-lg border border-red-700/50">🗑 Delete All Bookings</button>
    </div>

    

            <!-- BULK VERIFICATION PANEL: customers with more than one pending booking -->
            <template x-if="pendingByCustomer.length > 0">
                <div class="hc-snap p-4 border-b border-slate-800 bg-amber-500/5">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-amber-400">Multiple Pending Bookings — Verify Together</h4>
                        <span class="text-[11px] font-semibold text-slate-500" x-text="pendingByCustomer.length + ' group' + (pendingByCustomer.length > 1 ? 's' : '') + (pendingByCustomer.length > 2 ? ' · swipe →' : '')"></span>
                    </div>
                    
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <template x-for="group in pendingByCustomer" :key="group.key">
    <div class="bg-slate-950 border border-amber-500/30 rounded-xl p-3 flex flex-col gap-2">
        <div>
            <div class="text-sm font-bold text-white" x-text="group.customer_name"></div>
            <div class="text-[11px] text-slate-400" x-text="group.bookings.length + ' pending bookings'"></div>
            <div class="text-[11px] text-lime-400 font-semibold" x-text="group.courts.join(', ')"></div>
            <div class="text-[11px] text-slate-500" x-text="'Submitted ' + formatSubmitted(groupSubmittedAt(group)) + ' · ' + timeAgo(groupSubmittedAt(group))"></div>
            <div class="text-[11px] text-white font-bold mt-0.5" x-text="'Total: ₱' + group.totalPending.toFixed(2)"></div>
        </div>
        <button @click="selectedGroupId = group.key" class="w-full bg-slate-800 hover:bg-slate-700 text-white text-[11px] font-bold py-1.5 rounded-lg border border-slate-700">Review & Verify</button>
    </div>
</template>
                    </div>
                </div>
            </template>

            <!-- RECENTLY CONFIRMED PANEL: quick-download invoices right after verifying -->
<template x-if="recentlyConfirmed.length > 0">
    <div class="hc-snap p-4 border-b border-slate-800 bg-emerald-500/5">
        <div class="flex items-center justify-between mb-3">
            <h4 class="text-xs font-bold uppercase tracking-wider text-emerald-400">Recently Confirmed — Quick Download</h4>
            <span class="text-[11px] font-semibold text-slate-500" x-text="recentlyConfirmed.length + ' booking' + (recentlyConfirmed.length > 1 ? 's' : '') + (recentlyConfirmed.length > 2 ? ' · swipe →' : '')"></span>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <template x-for="group in recentlyConfirmed" :key="group.baseRef">
                <div class="bg-slate-950 border border-emerald-500/30 rounded-xl p-3 flex flex-col gap-2">
                    <div>
                        <div class="text-sm font-bold text-white" x-text="group.customer_name"></div>
                        <div class="text-[11px] text-slate-400" x-text="group.bookings.length + ' slot' + (group.bookings.length > 1 ? 's' : '') + ' — ' + courtsLabel(group)"></div>
                        <div class="text-[11px] text-slate-500" x-text="datesLabel(group)"></div>
                        <div class="text-[11px] text-emerald-400 font-bold mt-0.5" x-text="'₱' + group.total.toFixed(2)"></div>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" @click="selectedBooking = firstBooking(group)" class="flex-1 bg-slate-800 hover:bg-slate-700 text-white text-[11px] font-bold py-1.5 rounded-lg border border-slate-700">View</button>
                        <button @click="downloadInvoice(group.bookings)" class="flex-[2] bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-bold py-1.5 rounded-lg">📄 Download Invoice</button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</template>

            <style>
    .hc-history{max-height:70vh;overflow:auto;scrollbar-width:thin;scrollbar-color:#334155 transparent}
    .hc-history::-webkit-scrollbar{width:8px;height:8px}
    .hc-history::-webkit-scrollbar-thumb{background:#334155;border-radius:9999px}
    .hc-history{max-height:70vh;overflow:auto;scrollbar-width:thin;scrollbar-color:#334155 transparent}
    .hc-history::-webkit-scrollbar{width:8px;height:8px}
    .hc-history::-webkit-scrollbar-thumb{background:#334155;border-radius:9999px}
    .hc-history thead th{position:sticky;top:0;z-index:5;background:#020617;box-shadow:0 1px 0 #1e293b}
    .hc-history input[type=checkbox]{accent-color:#a3e635}
    .hc-history tbody td:nth-child(2){white-space:nowrap}
    html{color-scheme:dark}
    .hc-snap .flex.gap-2 > button{flex:1 1 0}
    .hc-snap .flex.gap-2 > button:last-child{flex:2 1 0}
    .hc-history input[type=checkbox]{accent-color:#a3e635}
</style>
<div class="hc-history overflow-auto max-h-[70vh] dark-scroll">
                <table class="w-full text-left text-xs text-slate-300">
                    <thead class="bg-slate-950 text-slate-400 font-bold uppercase border-b border-slate-800">
                        <tr>
                            <th class="p-4 w-10"><input type="checkbox" class="w-4 h-4 cursor-pointer accent-lime-400" :checked="allVisibleSelected" @change="toggleSelectAll()" title="Select all shown"></th>
                            <th class="p-4">Reference</th>
                            <th class="p-4">Customer</th>
                            <th class="p-4">Submitted</th>
                            <th class="p-4">Date</th>
                            <th class="p-4">Court</th>
                            <th class="p-4">Time</th>
                            <th class="p-4">Amount</th>
                            <th class="p-4">Status</th>
                            <th class="p-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60 font-medium">
                        <template x-if="filteredHistory.length === 0">
                            <tr><td colspan="10" class="p-8 text-center text-slate-500">No bookings found.</td></tr>
                        </template>
                        <template x-for="b in filteredHistory.slice(0, historyLimit)" :key="b.id">
                            <tr class="hover:bg-slate-800/40 transition" :class="isSelected(b.id) ? 'bg-lime-400/5' : ''">
                                <td class="p-4 w-10"><input type="checkbox" class="w-4 h-4 cursor-pointer accent-lime-400" :checked="isSelected(b.id)" @change="toggleSelect(b.id)"></td>
                                <td class="p-4 font-extrabold text-lime-400" x-text="b.booking_reference"></td>
                                <td class="p-4 text-white font-bold"><span x-text="b.customer_name || b.customer?.full_name || 'N/A'"></span><template x-if="b.payment_reference"><div class="text-[10px] font-mono font-semibold text-slate-400">Ref: <span class="text-lime-300" x-text="b.payment_reference"></span></div></template></td>
                                <td class="p-4"><div class="text-white font-semibold" x-text="formatSubmitted(b.created_at)"></div><div class="text-[10px] text-slate-500" x-text="timeAgo(b.created_at)"></div></td>
                                <td class="p-4" x-text="formatDate(b.booking_date)"></td>
                                <td class="p-4 text-white font-bold" x-text="b.court?.name || 'N/A'"></td>
                                <td class="p-4" x-text="formatTime((b.start_time || '').substring(0,5)) + ' - ' + formatTime((b.end_time || '').substring(0,5))"></td>
                                <td class="p-4 font-bold text-white"><span x-text="'₱' + parseFloat(b.total_price || 0).toFixed(2)"></span><template x-if="parseFloat(b.booking_fee || 0) > 0"><div class="text-[10px] font-semibold text-amber-300" x-text="'+ ₱' + parseFloat(b.booking_fee).toFixed(2) + ' booking fee'"></div></template></td>
                                <td class="p-4">
                                    <span class="px-2 py-1 rounded-md text-[10px] font-bold"
                                          :class="b.payment_status === 'Verified' ? 'bg-emerald-500/20 text-emerald-400' : (b.payment_status === 'Rejected' ? 'bg-red-500/20 text-red-400' : 'bg-amber-500/20 text-amber-400')"
                                          x-text="b.payment_status"></span><template x-if="isOverdue(b)"><div class="mt-1 text-[10px] font-bold text-red-400">⚠ Did not pay within 20 minutes</div></template>
                                </td>
                                <td class="p-4 text-right space-x-1">
                                    <button @click="selectedBooking = b" class="bg-slate-800 hover:bg-slate-700 text-white text-[11px] px-2.5 py-1.5 rounded-lg border border-slate-700">View</button>
                                    <button @click="deleteBookingAction(b.id)" class="bg-red-900/40 hover:bg-red-800/60 text-red-300 text-[11px] px-2.5 py-1.5 rounded-lg border border-red-700/50">Del</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                <div x-show="filteredHistory.length > historyLimit" class="p-4 text-center">
                    <button type="button" @click="historyLimit += 50" class="px-4 py-2 text-xs font-bold text-white bg-slate-800 hover:bg-slate-700 rounded-lg border border-slate-700"
                            x-text="'Show 50 more (' + (filteredHistory.length - historyLimit) + ' left)'"></button>
                </div>
            </div>
        </div>

        {{-- OPEN PLAY PANEL --}}
        @php
            $opErrors = $errors->getBag('openplay');
            $opCourts = $courts->where('status', 'active');
        @endphp

        <div class="hco-panel"
             x-show="activeTab === 'openplay'"
             style="display:none;"
             x-init="if (new URLSearchParams(location.search).get('tab') === 'openplay'{{ (session()->has('openplay_msg') || $opErrors->any()) ? ' || true' : '' }}) activeTab = 'openplay'">
            <style>
                .hco-panel *{box-sizing:border-box}
                .hco-panel .hco-eyebrow{margin:0;font-size:12px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:#A3E635}
                .hco-panel .hco-h1{margin:6px 0 0;font-size:26px;font-weight:800;color:#fff}
                .hco-panel .hco-sub{margin:6px 0 0;font-size:14px;line-height:1.6;color:#94A3B8}
                .hco-panel .hco-card{margin-top:22px;border:1px solid rgba(148,163,184,.14);background:#0B1327;border-radius:20px;padding:22px}
                .hco-panel .hco-card h2{margin:0 0 16px;font-size:18px;font-weight:800;color:#fff}
                .hco-panel .hco-grid{display:grid;gap:14px;grid-template-columns:minmax(0,1fr)}
                @media (min-width:720px){
                    .hco-panel .hco-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
                    .hco-panel .hco-grid.three{grid-template-columns:repeat(3,minmax(0,1fr))}
                    .hco-panel .hco-grid .full{grid-column:1 / -1}
                }
                .hco-panel .hco-l{display:block;margin-bottom:6px;font-size:12px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#94A3B8}
                .hco-panel .hco-in{width:100%;border:1px solid rgba(148,163,184,.22);background:#070E21;color:#fff;border-radius:12px;padding:11px 13px;font-family:inherit;font-size:14px;outline:none;color-scheme:dark}
                .hco-panel .hco-in:focus{border-color:#A3E635;box-shadow:0 0 0 3px rgba(163,230,53,.18)}
                .hco-panel textarea.hco-in{min-height:84px;resize:vertical}
                .hco-panel .hco-courts{display:flex;flex-wrap:wrap;gap:8px}
                .hco-panel .hco-court{position:relative}
                .hco-panel .hco-court input{position:absolute;opacity:0;pointer-events:none}
                .hco-panel .hco-court span{display:inline-block;border:1px solid rgba(148,163,184,.25);background:#070E21;border-radius:9999px;padding:8px 14px;font-size:13px;font-weight:700;color:#CBD5E1;cursor:pointer;user-select:none}
                .hco-panel .hco-court input:checked + span{border-color:#A3E635;background:#A3E635;color:#0B1327}
                .hco-panel .hco-court input:focus-visible + span{outline:2px solid #A3E635;outline-offset:2px}
                .hco-panel .hco-btn{border:0;border-radius:12px;background:#A3E635;padding:12px 22px;font-family:inherit;font-size:14px;font-weight:800;color:#0B1327;cursor:pointer}
                .hco-panel .hco-btn:hover{background:#BEF264}
                .hco-panel .hco-btn.ghost{background:rgba(148,163,184,.12);color:#E2E8F0}
                .hco-panel .hco-btn.ghost:hover{background:rgba(148,163,184,.22)}
                .hco-panel .hco-btn.danger{background:rgba(248,113,113,.14);color:#FCA5A5}
                .hco-panel .hco-btn.danger:hover{background:rgba(248,113,113,.26)}
                .hco-panel .hco-btn.sm{padding:8px 14px;font-size:12px}
                .hco-panel .hco-msg{margin-top:18px;border-radius:14px;padding:12px 16px;font-size:14px;line-height:1.55}
                .hco-panel .hco-msg.ok{border:1px solid rgba(163,230,53,.35);background:rgba(163,230,53,.12);color:#D9F99D}
                .hco-panel .hco-msg.err{border:1px solid rgba(248,113,113,.35);background:rgba(248,113,113,.10);color:#FECACA}
                .hco-panel .hco-msg ul{margin:6px 0 0;padding-left:18px;list-style:disc}
                .hco-panel .hco-list{display:grid;gap:12px}
                .hco-panel .hco-sess{display:flex;flex-wrap:wrap;justify-content:space-between;gap:14px;border:1px solid rgba(148,163,184,.14);background:#070E21;border-radius:16px;padding:16px 18px}
                .hco-panel .hco-sess h3{margin:0;font-size:16px;font-weight:800;line-height:1.35;color:#fff;overflow-wrap:anywhere}
                .hco-panel .hco-sess > div:first-child{flex:1 1 320px;min-width:0}
                .hco-panel .hco-side{flex:0 0 auto}
                .hco-panel .hco-meta{overflow-wrap:anywhere}
                .hco-panel .hco-badge{max-width:100%;overflow-wrap:anywhere}
                .hco-panel .hco-meta{margin:6px 0 0;font-size:13px;line-height:1.6;color:#94A3B8}
                .hco-panel .hco-badges{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px}
                .hco-panel .hco-badge{border-radius:9999px;background:rgba(148,163,184,.12);padding:4px 11px;font-size:12px;font-weight:700;color:#CBD5E1}
                .hco-panel .hco-badge.lime{background:rgba(163,230,53,.14);color:#BEF264}
                .hco-panel .hco-badge.red{background:rgba(248,113,113,.14);color:#FCA5A5}
                .hco-panel .hco-empty{padding:26px;text-align:center;font-size:14px;color:#94A3B8}
                .hco-panel .hco-side{display:flex;flex-direction:column;align-items:flex-end;gap:10px}
                .hco-panel .hco-count{text-align:right;font-size:22px;font-weight:800;line-height:1;color:#A3E635}
                .hco-panel .hco-count small{display:block;margin-top:4px;font-size:11px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#94A3B8}
                .hco-panel .hco-stats{display:grid;gap:12px;margin-top:22px;grid-template-columns:repeat(2,minmax(0,1fr))}
                @media (min-width:900px){.hco-panel .hco-stats{grid-template-columns:repeat(4,minmax(0,1fr))}}
                .hco-panel .hco-stat{border:1px solid rgba(148,163,184,.14);background:#0B1327;border-radius:18px;padding:16px 18px}
                .hco-panel .hco-stat small{display:block;font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#94A3B8}
                .hco-panel .hco-stat b{display:block;margin-top:8px;font-size:26px;font-weight:800;line-height:1.1;color:#A3E635}
                .hco-panel .hco-stat b.w{color:#FCD34D}
                .hco-panel .hco-stat em{display:block;margin-top:4px;font-size:12px;font-style:normal;font-weight:600;color:#94A3B8}
                .hco-panel .hco-statnote{margin:10px 0 0;font-size:12px;line-height:1.6;color:#64748B}
                .hco-panel .hco-rev{display:flex;gap:18px;justify-content:flex-end;margin-top:2px}
                .hco-panel .hco-rev div{text-align:right}
                .hco-panel .hco-rev small{display:block;font-size:10px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#94A3B8}
                .hco-panel .hco-rev b{display:block;margin-top:2px;font-size:16px;font-weight:800;color:#A3E635}
                .hco-panel .hco-rev b.w{color:#FCD34D}
                .hco-panel .hco-cardhead{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-bottom:16px}
                .hco-panel .hco-overlay{position:fixed;inset:0;z-index:1000;display:flex;align-items:center;justify-content:center;padding:20px;background:rgba(2,6,23,.78);-webkit-backdrop-filter:blur(3px);backdrop-filter:blur(3px)}
                .hco-panel .hco-modal{position:relative;width:100%;max-width:440px;border:1px solid #DC2626;background:#0B1327;border-radius:20px;padding:22px;box-shadow:0 30px 60px -20px rgba(0,0,0,.7)}
                .hco-panel .hco-modal h3{margin:0;display:flex;align-items:center;gap:8px;font-size:18px;font-weight:800;color:#F87171}
                .hco-panel .hco-modal p{margin:10px 0 0;font-size:13px;line-height:1.6;color:#CBD5E1}
                .hco-panel .hco-modal p b{color:#fff}
                .hco-panel .hco-modal p.warn{border:1px solid rgba(251,191,36,.35);background:rgba(251,191,36,.1);border-radius:12px;padding:10px 12px;color:#FCD34D}
                .hco-panel .hco-modal p.warn b{color:#FDE68A}
                .hco-panel .hco-modal .x{position:absolute;right:14px;top:14px;border:0;background:none;color:#94A3B8;font-size:22px;line-height:1;cursor:pointer}
                .hco-panel .hco-modal label{display:block;margin-top:16px;font-size:12px;font-weight:700;color:#94A3B8}
                .hco-panel .hco-modal label code{border-radius:6px;background:rgba(248,113,113,.12);padding:1px 6px;font-family:inherit;font-weight:800;color:#F87171}
                .hco-panel .hco-modal input[type=text]{width:100%;margin-top:6px;border:1px solid #DC2626;background:#050B1A;color:#fff;border-radius:12px;padding:11px 13px;font-family:inherit;font-size:14px;outline:none}
                .hco-panel .hco-modal input[type=text]:focus{box-shadow:0 0 0 3px rgba(220,38,38,.25)}
                .hco-panel .hco-modal .row{display:flex;align-items:center;justify-content:flex-end;gap:12px;margin-top:18px}
                .hco-panel .hco-modal .cancel{border:0;background:none;padding:10px 14px;font-family:inherit;font-size:13px;font-weight:800;color:#94A3B8;cursor:pointer}
                .hco-panel .hco-modal .cancel:hover{color:#fff}
                .hco-panel .hco-modal .go{border:0;border-radius:12px;background:#DC2626;padding:11px 20px;font-family:inherit;font-size:13px;font-weight:800;color:#fff;cursor:pointer}
                .hco-panel .hco-modal .go:disabled{opacity:.35;cursor:not-allowed}
            </style>

            <p class="hco-eyebrow">Open play</p>
            <h2 class="hco-h1">Create &amp; manage sessions</h2>
            <p class="hco-sub">Sessions that players join one by one. The courts you pick are blocked from normal booking during the session.</p>

            @if (session('openplay_msg'))
                <div class="hco-msg ok">{{ session('openplay_msg') }}</div>
            @endif

            @if ($opErrors->any())
                <div class="hco-msg err">
                    <strong>Please fix the following:</strong>
                    <ul>
                        @foreach ($opErrors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

                        {{-- Open play revenue (court bookings are NOT included) --}}
            <div class="hco-stats">
                <div class="hco-stat">
                    <small>Today</small>
                    <b>₱{{ number_format($openPlayStats['today'], 2) }}</b>
                    <em>from today's sessions</em>
                </div>
                <div class="hco-stat">
                    <small>This month</small>
                    <b>₱{{ number_format($openPlayStats['month'], 2) }}</b>
                    <em>{{ now()->format('F Y') }}</em>
                </div>
                <div class="hco-stat">
                    <small>All time</small>
                    <b>₱{{ number_format($openPlayStats['all'], 2) }}</b>
                    <em>{{ number_format($openPlayStats['players']) }} players paid</em>
                </div>
                <div class="hco-stat">
                    <small>Waiting verification</small>
                    <b class="w">₱{{ number_format($openPlayStats['pending'], 2) }}</b>
                    <em>not counted yet</em>
                </div>
            </div>
            <p class="hco-statnote">Open play revenue only: verified entries on sessions that are not cancelled. Court booking revenue stays in the main Revenue Tracker above.</p>

            {{-- New session --}}
            <section class="hco-card">
                <h2>New session</h2>

                <form method="POST" action="{{ route('admin.open-play.store') }}">
                    @csrf

                    <div class="hco-grid">
                        <div class="full">
                            <label class="hco-l" for="op_title">Title</label>
                            <input class="hco-in" id="op_title" name="title" type="text" maxlength="120" required value="{{ old('title', 'Open Play') }}">
                        </div>

                        <div class="full">
                            <div class="hco-grid three">
                                <div>
                                    <label class="hco-l" for="op_date">Date</label>
                                    <input class="hco-in" id="op_date" name="session_date" type="date" min="{{ now()->format('Y-m-d') }}" required value="{{ old('session_date', now()->format('Y-m-d')) }}">
                                </div>
                                <div>
                                    <label class="hco-l" for="op_start">Start time</label>
                                    <input class="hco-in" id="op_start" name="start_time" type="time" required value="{{ old('start_time', '18:00') }}">
                                </div>
                                <div>
                                    <label class="hco-l" for="op_end">End time</label>
                                    <input class="hco-in" id="op_end" name="end_time" type="time" required value="{{ old('end_time', '21:00') }}">
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="hco-l" for="op_price">Price per player (₱)</label>
                            <input class="hco-in" id="op_price" name="price_per_player" type="number" min="0" step="1" required value="{{ old('price_per_player', 70) }}">
                        </div>
                        <div>
                            <label class="hco-l" for="op_capacity">Total spots (capacity)</label>
                            <input class="hco-in" id="op_capacity" name="capacity" type="number" min="1" max="500" required value="{{ old('capacity', 20) }}">
                        </div>

                        <div>
                            <label class="hco-l" for="op_format">Format</label>
                            <select class="hco-in" id="op_format" name="format">
                                <option value="Traditional" @selected(old('format') === 'Traditional')>Traditional</option>
                                <option value="Smart Cycle" @selected(old('format') === 'Smart Cycle')>Smart Cycle</option>
                            </select>
                        </div>
                        <div>
                            <label class="hco-l" for="op_skill">Skill level (optional)</label>
                            <input class="hco-in" id="op_skill" name="skill_level" type="text" maxlength="150" placeholder="Beginner to Intermediate welcome" value="{{ old('skill_level') }}">
                        </div>

                        <div class="full">
                            <label class="hco-l" for="op_inclusions">Inclusions (optional)</label>
                            <textarea class="hco-in" id="op_inclusions" name="inclusions" maxlength="1000" placeholder="Unli play, free water, equipment...">{{ old('inclusions') }}</textarea>
                        </div>

                        <div class="full">
                            <label class="hco-l">Courts used by this session</label>
                            <div class="hco-courts">
                                @foreach ($opCourts as $court)
                                    <label class="hco-court">
                                        <input type="checkbox" name="courts[]" value="{{ $court->id }}" @checked(in_array($court->id, old('courts', [])))>
                                        <span>{{ $court->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <div style="display:flex;gap:8px;margin-top:10px;">
                                <button type="button" class="hco-btn ghost sm" onclick="document.querySelectorAll('.hco-panel .hco-court input').forEach(function (i) { i.checked = true; })">Select all</button>
                                <button type="button" class="hco-btn ghost sm" onclick="document.querySelectorAll('.hco-panel .hco-court input').forEach(function (i) { i.checked = false; })">Clear</button>
                            </div>
                        </div>
                    </div>

                    <div style="margin-top:20px;">
                        <button type="submit" class="hco-btn">Create session</button>
                    </div>
                </form>
            </section>

            {{-- Upcoming sessions --}}
            <section class="hco-card">
                <h2>Upcoming sessions</h2>

                <div class="hco-list">
                    @forelse ($openPlayUpcoming as $s)
                        @php
                            $taken = (int) ($s->taken ?? 0);
                            $cancelMsg = 'Cancel "' . $s->title . '"? Its courts will open for booking again.'
                                . ($taken > 0 ? ' ' . $taken . ' player(s) already joined, so please message them.' : '');
                        @endphp
                        <div class="hco-sess">
                            <div>
                                <h3>{{ $s->title }}</h3>
                                <p class="hco-meta">
                                    {{ $s->startsAt()->format('D, M j, Y') }}
                                    &middot; {{ $s->startsAt()->format('g:i A') }} – {{ $s->endsAt()->format('g:i A') }}
                                </p>
                                <div class="hco-badges">
                                    @foreach ($s->courts as $c)
                                        <span class="hco-badge lime">{{ $c->name }}</span>
                                    @endforeach
                                    <span class="hco-badge">₱{{ number_format((float) $s->price_per_player, 0) }} / player</span>
                                    <span class="hco-badge">{{ $s->format }}</span>
                                    @if ($s->skill_level)
                                        <span class="hco-badge">{{ $s->skill_level }}</span>
                                    @endif
                                </div>
                                @if ($s->inclusions)
                                    <p class="hco-meta">Inclusions: {{ $s->inclusions }}</p>
                                @endif
                            </div>

                            <div class="hco-side">
                                <div class="hco-count">{{ $taken }} / {{ $s->capacity }}<small>players</small></div>
                                @php
                                    $revDone = $s->entries->where('payment_status', 'Verified')->where('entry_status', 'Confirmed')->sum('total_price');
                                    $revWait = $s->entries->where('entry_status', 'Pending Verification')->sum('total_price');
                                @endphp
                                <div class="hco-rev">
                                    <div><small>Collected</small><b>₱{{ number_format((float) $revDone, 2) }}</b></div>
                                    <div><small>Waiting</small><b class="w">₱{{ number_format((float) $revWait, 2) }}</b></div>
                                </div>
                                <form method="POST" action="{{ route('admin.open-play.cancel', $s) }}" style="margin:0" onsubmit="return confirm({{ \Illuminate\Support\Js::from($cancelMsg) }})">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="hco-btn danger sm">Cancel session</button>
                                </form>
                            </div>

                            @include('admin.partials.open-play-roster', ['s' => $s])
                        </div>
                    @empty
                        <div class="hco-empty">No upcoming sessions yet. Create one above.</div>
                    @endforelse
                </div>
            </section>

            {{-- Past and cancelled --}}
            @if ($openPlayPast->isNotEmpty())
                <section class="hco-card">
                    @php $pt = $openPlayPastTotals; @endphp
                    <div x-data="{ delOpen: false, delText: '' }" @keydown.escape.window="delOpen = false; delText = ''">
                        <div class="hco-cardhead">
                            <h2 style="margin:0">Past and cancelled</h2>
                            @if ($pt['sessions'] > 0)
                                <button type="button" class="hco-btn danger sm" @click="delOpen = true">Delete all ({{ $pt['sessions'] }})</button>
                            @endif
                        </div>

                        <div class="hco-overlay" x-show="delOpen" x-cloak style="display:none;" x-transition.opacity @click.self="delOpen = false; delText = ''">
                            <div class="hco-modal" role="dialog" aria-modal="true" aria-labelledby="opdel-title">
                                <button type="button" class="x" @click="delOpen = false; delText = ''" aria-label="Close">&times;</button>

                                <h3 id="opdel-title">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                                    Delete ALL Past Sessions
                                </h3>

                                <p>
                                    This permanently deletes <b>{{ $pt['sessions'] }}</b> {{ \Illuminate\Support\Str::plural('session', $pt['sessions']) }}
                                    and <b>{{ $pt['entries'] }}</b> player {{ \Illuminate\Support\Str::plural('entry', $pt['entries']) }}: every past or cancelled open play session, including ones not listed here. Upcoming sessions are not touched. This cannot be undone.
                                </p>

                                @if ($pt['revenue'] > 0)
                                    <p class="warn">Heads up: <b>₱{{ number_format($pt['revenue'], 2) }}</b> of verified revenue from these sessions will also disappear from the Open Play totals. Customers' old confirmation links for them will stop working.</p>
                                @endif

                                <form method="POST" action="{{ route('admin.open-play.delete-past') }}">
                                    @csrf
                                    @method('DELETE')

                                    <label for="opdel-confirm">Type <code>DELETE ALL</code> to confirm</label>
                                    <input id="opdel-confirm" type="text" name="confirm" x-model="delText" placeholder="DELETE ALL" autocomplete="off" spellcheck="false">

                                    <div class="row">
                                        <button type="button" class="cancel" @click="delOpen = false; delText = ''">Cancel</button>
                                        <button type="submit" class="go" :disabled="delText !== 'DELETE ALL'">Delete Everything</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="hco-list">
                        @foreach ($openPlayPast as $s)
                            <div class="hco-sess" style="opacity:.85">
                                <div>
                                    <h3>{{ $s->title }}</h3>
                                    <p class="hco-meta">
                                        {{ $s->startsAt()->format('D, M j, Y') }}
                                        &middot; {{ $s->startsAt()->format('g:i A') }} – {{ $s->endsAt()->format('g:i A') }}
                                    </p>
                                    <div class="hco-badges">
                                        @foreach ($s->courts as $c)
                                            <span class="hco-badge">{{ $c->name }}</span>
                                        @endforeach
                                        <span class="hco-badge {{ $s->status === 'Cancelled' ? 'red' : '' }}">{{ $s->status === 'Cancelled' ? 'Cancelled' : 'Past' }}</span>
                                    </div>
                                </div>
                                <div class="hco-side">
                                <div class="hco-count" style="color:#94A3B8">{{ (int) ($s->taken ?? 0) }} / {{ $s->capacity }}<small>players</small></div>
                                    @php
                                        $revDone = $s->entries->where('payment_status', 'Verified')->where('entry_status', 'Confirmed')->sum('total_price');
                                    @endphp
                                    @if ($s->status === 'Cancelled')
                                        <span class="hco-badge red">Not counted in revenue</span>
                                    @else
                                        <div class="hco-rev">
                                            <div><small>Collected</small><b>₱{{ number_format((float) $revDone, 2) }}</b></div>
                                        </div>
                                    @endif
                                </div>

                                @include('admin.partials.open-play-roster', ['s' => $s])
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        <!-- SECTION 4: PRICING & HOURS -->
        <div x-show="activeTab === 'pricing'" x-cloak x-data="pricingEditor(@js($pricing))">
            <form method="POST" action="{{ route('admin.pricing.update') }}" class="space-y-6">
                @csrf @method('PUT')

                <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 sm:p-8">
                    <div class="mb-6 border-b border-slate-800 pb-4">
                        <h2 class="text-xl font-bold text-white">Pricing &amp; Hours</h2>
                        <p class="text-xs text-slate-400">Changes apply to the website, booking page and new invoices right away. Existing bookings keep the price they were booked at.</p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Opening time</label>
                            <select name="open_hour" x-model.number="openHour" class="w-full rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-white text-sm">
                                <template x-for="h in 24" :key="h"><option :value="h-1" x-text="hourLabel(h-1)"></option></template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Closing time</label>
                            <select name="close_hour" x-model.number="closeHour" class="w-full rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-white text-sm">
                                <template x-for="h in 24" :key="h"><option :value="h-1" x-text="hourLabel(h-1)"></option></template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Booking fee (₱ per booking, not per hour)</label>
                            <input type="number" step="0.01" min="0" name="booking_fee" x-model="fee" required class="w-full rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-white text-sm">
                        </div>
                    </div>
                    <p class="mt-3 text-[11px] text-slate-500">Closing time earlier than opening time means the courts stay open past midnight (e.g. open 4:00 AM, close 2:00 AM). This also updates every court's operating hours.</p>
                </div>

                <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 sm:p-8">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-bold text-white">Hourly rates</h3>
                        <button type="button" @click="addRow()" class="px-3 py-1.5 bg-slate-800 text-lime-400 text-xs font-bold rounded-lg border border-slate-700 hover:bg-slate-700">+ Add range</button>
                    </div>

                    <div class="space-y-3">
                        <template x-for="(r, i) in rules" :key="i">
                            <div class="grid grid-cols-2 sm:grid-cols-12 gap-3 items-end bg-slate-950 border border-slate-800 rounded-2xl p-4">
                                <div class="col-span-2 sm:col-span-3">
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Name</label>
                                    <input type="text" :name="`rules[${i}][label]`" x-model="r.label" maxlength="40" required class="w-full rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-white text-sm">
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">From</label>
                                    <select :name="`rules[${i}][start_hour]`" x-model.number="r.start_hour" class="w-full rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-white text-sm">
                                        <template x-for="h in hourChoices" :key="h"><option :value="h" x-text="hourLabel(h)" :selected="h === r.start_hour"></option></template>
                                    </select>
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Until</label>
                                    <select :name="`rules[${i}][end_hour]`" x-model.number="r.end_hour" class="w-full rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-white text-sm">
                                        <template x-for="h in hourChoices" :key="h"><option :value="h" x-text="hourLabel(h)" :selected="h === r.end_hour"></option></template>
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">₱ / hour</label>
                                    <input type="number" step="0.01" min="0" :name="`rules[${i}][rate]`" x-model="r.rate" required class="w-full rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-white text-sm">
                                </div>
                                <div class="sm:col-span-1 text-right">
                                    <button type="button" @click="removeRow(i)" x-show="rules.length > 1" class="px-3 py-2 bg-red-900/60 text-red-300 text-xs rounded-lg border border-red-700/40 hover:bg-red-600 hover:text-white">Del</button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <p class="mt-4 text-[11px]" :class="coverageOk ? 'text-slate-500' : 'text-amber-300 font-bold'" x-text="coverageMessage"></p>

                    <div class="mt-6 flex justify-end">
                        <button type="submit" :disabled="!coverageOk" :class="coverageOk ? 'bg-lime-400 text-slate-950 hover:bg-lime-300' : 'bg-slate-700 text-slate-400 cursor-not-allowed'" class="px-6 py-2.5 text-sm font-bold rounded-xl">Save pricing</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- SECTION 3: COURT MANAGEMENT -->
        <div x-show="activeTab === 'courts'" x-cloak>
            <div class="mb-6 flex justify-between items-center border-b border-slate-800 pb-4">
                <div>
                    <h2 class="text-xl font-bold text-white">Manage Courts</h2>
                    <p class="text-xs text-slate-400">Update rates, operational hours, or add/remove courts entirely.</p>
                </div>
                <button @click="showAddCourtModal = true" class="px-4 py-2 bg-lime-400 text-slate-950 text-sm font-bold rounded-xl hover:bg-lime-300 shadow-lg shadow-lime-400/20 flex items-center gap-2">
                    <span>+</span> Add New Court
                </button>
            </div>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($courts as $court)
                    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 flex flex-col justify-between relative overflow-hidden group">

                        <form method="POST" action="{{ route('admin.courts.destroy', $court->id) }}" class="absolute top-4 right-4 opacity-0 group-hover:opacity-100 transition" onsubmit="return confirm('WARNING: Are you sure you want to completely delete {{ $court->name }}? This action cannot be undone.');">
                            @csrf @method('DELETE')
                            <button type="submit" class="bg-red-900/80 text-red-300 text-[10px] px-2 py-1 rounded border border-red-700/50 hover:bg-red-600 hover:text-white">Delete Court</button>
                        </form>

                        <form method="POST" action="{{ route('admin.courts.update', $court->id) }}" class="space-y-4 mt-4">
                            @csrf @method('PUT')
                            <div class="flex justify-between items-center">
                                <h3 class="text-lg font-bold text-white flex items-center gap-2">🏓 {{ $court->name }}</h3>
                            </div>

                            <div>
                                <label class="block text-xs text-slate-400 font-semibold mb-1">Status</label>
                                <select name="status" class="w-full rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-white text-xs outline-none">
                                    <option value="active" {{ $court->status === 'active' ? 'selected' : '' }}>🟢 Active</option>
                                    <option value="maintenance" {{ $court->status === 'maintenance' ? 'selected' : '' }}>🛠 Maintenance</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs text-slate-400 font-semibold mb-1">Classification</label>
                                <select name="classification" class="w-full rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-white text-xs outline-none">
                                    <option value="Indoor" {{ $court->classification === 'Indoor' ? 'selected' : '' }}>Indoor</option>
                                    <option value="Outdoor" {{ $court->classification === 'Outdoor' ? 'selected' : '' }}>Outdoor</option>
                                </select>
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-xs text-slate-400 font-semibold mb-1">Open Time</label>
                                    <input type="time" name="operating_hours_start" value="{{ $court->operating_hours_start }}" class="w-full rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-white text-xs outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs text-slate-400 font-semibold mb-1">Close Time</label>
                                    <input type="time" name="operating_hours_end" value="{{ $court->operating_hours_end }}" class="w-full rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-white text-xs outline-none">
                                </div>
                            </div>

                            <button type="submit" class="w-full bg-slate-800 hover:bg-slate-700 text-white font-bold py-2.5 rounded-xl border border-slate-700 transition">Update Settings</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>

    </main>

    <!-- MODAL: WALK-IN BOOKING -->
    <div x-show="showWalkInModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 backdrop-blur-sm p-4">
        <div @click.away="showWalkInModal = false" class="bg-slate-900 border border-slate-800 rounded-3xl w-full max-w-md flex flex-col overflow-hidden shadow-2xl relative p-6">
            <button @click="showWalkInModal = false" class="absolute top-5 right-5 text-slate-400 hover:text-white">✕</button>
            <h2 class="text-xl font-black text-white mb-2">Walk-In Booking</h2>
            <div class="text-xs text-slate-400 mb-6 flex gap-2">
                <span class="bg-slate-800 px-2 py-1 rounded" x-text="'Date: ' + selectedDate"></span>
                <span class="bg-slate-800 px-2 py-1 rounded" x-text="'Time: ' + walkInSlots.map(s => slotRange(s)).join(', ')"></span>
            </div>

            <form method="POST" action="{{ route('admin.bookings.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="booking_date" :value="selectedDate">
                <input type="hidden" name="court_id" :value="selectedCourtId">
                <template x-for="s in walkInSlots" :key="s"><input type="hidden" name="slots[]" :value="s"></template>
                (leave the Replace box EMPTY)
                <input type="hidden" name="booking_status" value="Confirmed">

                <div>
                    <label class="block text-xs text-slate-400 font-semibold mb-1">Customer Name</label>
                    <input type="text" name="customer_name" required class="w-full rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-white text-sm outline-none focus:border-lime-400" placeholder="Walk-in Customer Name">
                </div>
                <div>
                    <label class="block text-xs text-slate-400 font-semibold mb-1">Contact Number (Optional)</label>
                    <input type="text" name="contact_number" class="w-full rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-white text-sm outline-none focus:border-lime-400" placeholder="e.g. 09123456789">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-400 font-semibold mb-1">Total (₱) · no booking fee</label>
                        <input type="number" step="0.01" name="total_price_display" readonly :value="walkInTotal.toFixed(2)" class="w-full rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-white text-sm outline-none focus:border-lime-400" placeholder="150.00">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-400 font-semibold mb-1">Payment Status</label>
                        <select name="payment_status" class="w-full rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-white text-sm outline-none focus:border-lime-400">
                            <option value="Verified">Paid (Verified)</option>
                            <option value="Pending">Pending</option>
                        </select>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-800 flex justify-end gap-3 mt-4">
                    <button type="button" @click="showWalkInModal = false" class="px-4 py-2 text-slate-400 text-sm font-bold hover:text-white">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-lime-400 text-slate-950 text-sm font-bold rounded-xl hover:bg-lime-300">Confirm Walk-In</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: ADD NEW COURT -->
    <div x-show="showAddCourtModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 backdrop-blur-sm p-4">
        <div @click.away="showAddCourtModal = false" class="bg-slate-900 border border-slate-800 rounded-3xl w-full max-w-md flex flex-col overflow-hidden shadow-2xl relative p-6">
            <button @click="showAddCourtModal = false" class="absolute top-5 right-5 text-slate-400 hover:text-white">✕</button>
            <h2 class="text-xl font-black text-white mb-6">Add New Court</h2>

            <form method="POST" action="{{ route('admin.courts.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs text-slate-400 font-semibold mb-1">Court Name (e.g., Court 4)</label>
                    <input type="text" name="name" required class="w-full rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-white text-sm outline-none focus:border-lime-400">
                </div>
                <div>
                    <label class="block text-xs text-slate-400 font-semibold mb-1">Initial Status</label>
                    <select name="status" required class="w-full rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-white text-sm outline-none focus:border-lime-400">
                        <option value="active">🟢 Active</option>
                        <option value="maintenance">🛠 Maintenance</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-slate-400 font-semibold mb-1">Classification</label>
                    <select name="classification" required class="w-full rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-white text-sm outline-none focus:border-lime-400">
                        <option value="Indoor">Indoor</option>
                        <option value="Outdoor">Outdoor</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-400 font-semibold mb-1">Open Time</label>
                        <input type="time" name="operating_hours_start" value="05:00" required class="w-full rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-white text-sm outline-none focus:border-lime-400">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-400 font-semibold mb-1">Close Time</label>
                        <input type="time" name="operating_hours_end" value="23:00" required class="w-full rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-white text-sm outline-none focus:border-lime-400">
                    </div>
                </div>
                <div class="pt-4 border-t border-slate-800 flex justify-end gap-3 mt-4">
                    <button type="button" @click="showAddCourtModal = false" class="px-4 py-2 text-slate-400 text-sm font-bold hover:text-white">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-lime-400 text-slate-950 text-sm font-bold rounded-xl hover:bg-lime-300">Create Court</button>
                </div>
            </form>
        </div>
    </div>

    <style>
    .dark-scroll{scrollbar-width:thin;scrollbar-color:#334155 transparent;color-scheme:dark}
    .hc-snap > .grid{display:flex;gap:12px;overflow-x:auto;scroll-snap-type:x proximity;-webkit-overflow-scrolling:touch;padding-bottom:10px;scrollbar-width:thin;scrollbar-color:#334155 transparent}
    .hc-snap > .grid::-webkit-scrollbar{height:6px}
    .hc-snap > .grid::-webkit-scrollbar-thumb{background:#334155;border-radius:9999px}
    .hc-snap > .grid > div{flex:none;width:min(300px,85%);scroll-snap-align:start}
    .dark-scroll::-webkit-scrollbar{width:8px}
    .dark-scroll::-webkit-scrollbar-track{background:transparent}
    .dark-scroll::-webkit-scrollbar-thumb{background:#334155;border-radius:9999px}
</style>
<!-- SELECTION BAR -->
    <div x-show="selectedCount > 0 && activeTab === 'bookings'" x-cloak x-transition class="fixed bottom-6 left-1/2 -translate-x-1/2 z-40 flex items-center gap-3 bg-slate-900 border border-slate-700 rounded-2xl px-4 py-3 shadow-2xl">
        <span class="text-sm font-bold text-white" x-text="selectedCount + ' selected'"></span>
        <button type="button" @click="selectedIds = []" class="px-3 py-1.5 text-xs font-bold text-slate-300 hover:text-white bg-slate-800 rounded-lg">Clear</button>
        <button type="button" @click="deleteSelectedAction()" class="px-4 py-1.5 text-xs font-bold text-red-300 hover:text-white bg-red-900/40 hover:bg-red-800/60 rounded-lg border border-red-700/50">🗑 Delete selected</button>
    </div>

    <!-- MODAL: BOOKING VERIFICATION -->
    <div x-show="selectedBooking !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 backdrop-blur-sm p-4">
        <div @click.away="selectedBooking = null; showRejectModal = false;" class="bg-slate-900 border border-slate-800 rounded-3xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden shadow-2xl relative">
            <button @click="selectedBooking = null; showRejectModal = false;" class="absolute top-5 right-5 text-slate-400 hover:text-white">✕</button>
            <div class="p-6 sm:p-8 overflow-y-auto" id="printable-receipt">
                <div class="text-xs font-bold uppercase tracking-widest text-lime-400">Review Booking</div>
                <h2 class="text-2xl font-black text-white mt-1 mb-2" x-text="selectedBooking?.booking_reference"></h2>
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 mb-6 text-xs text-slate-400">
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold" :class="selectedBooking?.payment_status === 'Verified' ? 'bg-emerald-500/20 text-emerald-400' : (selectedBooking?.payment_status === 'Rejected' ? 'bg-red-500/20 text-red-400' : 'bg-amber-500/20 text-amber-400')" x-text="selectedBooking?.payment_status"></span>
                    <span>Submitted <span class="font-semibold text-slate-200" x-text="formatSubmitted(selectedBooking?.created_at)"></span></span>
                    <span class="text-slate-500" x-text="'· ' + timeAgo(selectedBooking?.created_at)"></span>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div class="bg-slate-950 border border-slate-800 rounded-xl p-4">
                        <h3 class="text-xs font-bold uppercase text-slate-500 mb-2">Customer Info</h3>
                        <div class="font-bold text-white" x-text="selectedBooking?.customer_name || selectedBooking?.customer?.full_name || 'Walk-In Customer'"></div>
                        <div class="text-slate-400 text-sm" x-text="selectedBooking?.customer?.contact_number || selectedBooking?.contact_number || 'No contact provided'"></div>
                    </div>
                    <div class="bg-slate-950 border border-slate-800 rounded-xl p-4">
                        <h3 class="text-xs font-bold uppercase text-slate-500 mb-2">Booking Info</h3>
                        <div class="flex justify-between text-sm mb-1"><span class="text-slate-400">Court</span> <span class="font-bold text-white" x-text="selectedBooking?.court?.name"></span></div>
                        <div class="flex justify-between text-sm mb-1"><span class="text-slate-400">Date</span> <span class="font-bold text-white" x-text="formatDate(selectedBooking?.booking_date)"></span></div>
                        <div class="flex justify-between text-sm mb-1"><span class="text-slate-400">Time</span> <span class="font-bold text-white" x-text="selectedBooking ? formatBookingTime(selectedBooking) : ''"></span></div>
                        <div class="flex justify-between text-sm"><span class="text-slate-400">Players</span> <span class="font-bold text-white" x-text="selectedBooking?.number_of_players || 4"></span></div>
                    </div>
                </div>

                <div class="mt-4 bg-slate-950 border border-slate-800 rounded-xl p-4">
                    <h3 class="text-xs font-bold uppercase text-slate-500 mb-2">Payment Details</h3>
                    <div class="flex justify-between text-sm mb-1"><span class="text-slate-400">Method</span> <span class="font-bold text-white" x-text="selectedBooking?.payment_method || 'Cash / Walk-in'"></span></div>
                    <div class="flex justify-between text-sm mb-1"><span class="text-slate-400">Payment Ref</span> <span class="font-bold tracking-wider tabular-nums text-lime-300 select-all" x-text="selectedBooking?.payment_reference || '—'"></span></div>
                    <div class="flex justify-between text-sm mb-2"><span class="text-slate-400" x-text="getInvoiceGroup(selectedBooking).length > 1 ? 'This slot' : 'Total Due'"></span> <span class="font-black text-lime-400" x-text="'₱' + (parseFloat(selectedBooking?.total_price || 0) + parseFloat(selectedBooking?.booking_fee || 0)).toFixed(2)"></span></div>

                    <template x-if="selectedBooking?.payment_status === 'Verified'"><span class="inline-block px-2.5 py-1 rounded bg-emerald-500/20 text-emerald-400 text-[10px] font-bold">VERIFIED</span></template>
                    <template x-if="selectedBooking?.payment_status === 'Rejected'">
                        <div>
                            <span class="inline-block px-2.5 py-1 rounded bg-red-500/20 text-red-400 text-[10px] font-bold mb-1">REJECTED</span>
                            <div class="text-[11px] text-red-400" x-text="'Reason: ' + selectedBooking?.rejection_reason"></div>
                        </div>
                    </template>
                </div>

                <template x-if="getInvoiceGroup(selectedBooking).length > 1">
                    <div class="mt-4">
                        <h3 class="text-xs font-bold uppercase text-slate-500 mb-2" x-text="'All slots in this booking (' + getInvoiceGroup(selectedBooking).length + ')'"></h3>
                        <div class="bg-slate-950 border border-slate-800 rounded-xl divide-y divide-slate-800 max-h-64 overflow-y-auto dark-scroll">
                            <template x-for="s in sortedSlots(selectedBooking)" :key="s.id">
                                <div class="px-4 py-2.5 flex items-center justify-between gap-3" :class="s.id === selectedBooking.id ? 'bg-lime-400/5' : ''">
                                    <div>
                                        <div class="text-xs font-bold text-lime-400" x-text="s.booking_reference"></div>
                                        <div class="text-[11px] text-slate-300" x-text="(s.court?.name || 'N/A') + ' • ' + formatDate(s.booking_date) + ' • ' + formatBookingTime(s)"></div>
                                    </div>
                                    <div class="text-xs font-bold text-white" x-text="'₱' + parseFloat(s.total_price || 0).toFixed(2)"></div>
                                </div>
                            </template>
                        </div>
                        <div class="flex justify-between text-sm mt-3 px-1">
                            <span class="text-slate-400">Booking total (incl. fee)</span>
                            <span class="font-black text-lime-400" x-text="'₱' + bookingGroupTotal(selectedBooking).toFixed(2)"></span>
                        </div>
                    </div>
                </template>

                <div class="mt-8 pt-6 border-t border-slate-800 flex flex-wrap gap-3" x-show="!showRejectModal" data-html2canvas-ignore>
                    <button type="button" @click="downloadInvoice(getInvoiceGroup(selectedBooking))" class="px-4 py-2 bg-slate-800 text-white text-sm font-bold rounded-xl hover:bg-slate-700 transition">📄 Download PDF</button>
                    <div class="ml-auto flex gap-3">
                        <template x-if="selectedBooking?.payment_status !== 'Verified'">
                            <button type="button" @click="approveBooking(selectedBooking.id)" class="px-5 py-2 bg-lime-400 text-slate-950 text-sm font-bold rounded-xl hover:bg-lime-300 shadow-lg shadow-lime-400/20">✓ Approve Payment</button>
                        </template>
                        <template x-if="selectedBooking?.payment_status !== 'Rejected'">
                            <button @click="showRejectModal = true" type="button" class="px-5 py-2 bg-red-900/40 text-red-400 text-sm font-bold rounded-xl hover:bg-red-900/60 border border-red-900/50">✕ Reject</button>
                        </template>
                    </div>
                </div>

                <div class="mt-8 pt-6 border-t border-slate-800" x-show="showRejectModal" x-cloak data-html2canvas-ignore x-data="{ rejectReason: '' }">
                    <div class="flex flex-col gap-3">
                        <label class="text-sm font-bold text-red-400">Reason for rejection:</label>
                        <textarea x-model="rejectReason" rows="2" class="w-full rounded-xl border border-red-900 bg-slate-950 px-4 py-3 text-white outline-none focus:border-red-500"></textarea>
                        <div class="flex justify-end gap-3 mt-2">
                            <button type="button" @click="showRejectModal = false" class="px-4 py-2 text-slate-400 text-sm font-bold">Cancel</button>
                            <button type="button"
        @click="if (rejectReason.trim()) { rejectBooking(selectedBooking.id, rejectReason); showRejectModal = false; rejectReason = ''; } else { alert('Please enter a reason.'); }"
        class="px-5 py-2 bg-red-600 text-white text-sm font-bold rounded-xl hover:bg-red-500 shadow-lg shadow-red-600/20">Confirm Rejection</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL: BULK VERIFY/REJECT FOR CUSTOMER -->
    <div x-show="selectedGroup !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 backdrop-blur-sm p-4">
        <div @click.away="selectedGroupId = null; showGroupRejectForm = false;" class="bg-slate-900 border border-slate-800 rounded-3xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden shadow-2xl relative">
            <button @click="selectedGroupId = null; showGroupRejectForm = false;" class="absolute top-5 right-5 text-slate-400 hover:text-white">✕</button>
            <div class="p-6 sm:p-8 overflow-y-auto">
                <div class="text-xs font-bold uppercase tracking-widest text-lime-400">Review Bookings</div>
                <h2 class="text-2xl font-black text-white mt-1 mb-1" x-text="selectedGroup?.customer_name"></h2>
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 mb-6 mt-1 text-xs text-slate-400">
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-500/20 text-amber-400">PENDING</span>
                    <span>Submitted <span class="font-semibold text-slate-200" x-text="formatSubmitted(groupSubmittedAt(selectedGroup))"></span></span>
                    <span class="text-slate-500" x-text="'· ' + timeAgo(groupSubmittedAt(selectedGroup))"></span>
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div class="bg-slate-950 border border-slate-800 rounded-xl p-4">
                        <h3 class="text-xs font-bold uppercase text-slate-500 mb-2">Customer Info</h3>
                        <div class="font-bold text-white" x-text="selectedGroup?.customer_name"></div>
                        <div class="text-slate-400 text-sm" x-text="selectedGroup?.bookings[0]?.customer?.contact_number || 'No contact provided'"></div>
                    </div>
                    <div class="bg-slate-950 border border-slate-800 rounded-xl p-4">
                        <h3 class="text-xs font-bold uppercase text-slate-500 mb-2">Booking Info</h3>
                        <div class="flex justify-between text-sm mb-1"><span class="text-slate-400">Court</span> <span class="font-bold text-white text-right" x-text="(selectedGroup?.courts || []).join(', ')"></span></div>
                        <div class="flex justify-between text-sm mb-1"><span class="text-slate-400">Slots</span> <span class="font-bold text-white" x-text="selectedGroup?.bookings.length || 0"></span></div>
                        <div class="flex justify-between text-sm"><span class="text-slate-400">Players</span> <span class="font-bold text-white" x-text="selectedGroup?.bookings[0]?.number_of_players || '—'"></span></div>
                    </div>
                </div>

                <div class="mt-4 bg-slate-950 border border-slate-800 rounded-xl p-4">
                    <h3 class="text-xs font-bold uppercase text-slate-500 mb-2">Payment Details</h3>
                    <div class="flex justify-between text-sm mb-1"><span class="text-slate-400">Method</span> <span class="font-bold text-white" x-text="selectedGroup?.bookings[0]?.payment_method || '—'"></span></div>
                    <div class="flex justify-between text-sm mb-1"><span class="text-slate-400">Payment Ref</span> <span class="font-bold tracking-wider tabular-nums text-lime-300 select-all" x-text="selectedGroup?.payment_reference || '—'"></span></div>
                    <div class="flex justify-between text-sm"><span class="text-slate-400">Total Due</span> <span class="font-black text-lime-400" x-text="'₱' + (selectedGroup?.totalPending || 0).toFixed(2)"></span></div>
                </div>

                <h3 class="text-xs font-bold uppercase text-slate-500 mt-6 mb-2" x-text="'Slots (' + (selectedGroup?.bookings.length || 0) + ')'"></h3>
                <div class="bg-slate-950 border border-slate-800 rounded-xl divide-y divide-slate-800 mb-2 max-h-64 overflow-y-auto dark-scroll">
                    <template x-for="b in sortedGroupBookings" :key="b.id">
                        <div class="p-3 flex justify-between items-center text-sm">
                            <div>
                                <div class="font-bold text-lime-400 text-xs" x-text="b.booking_reference"></div>
                                <div class="text-slate-300 text-xs" x-text="(b.court?.name || 'N/A') + ' • ' + formatDate(b.booking_date) + ' • ' + formatTime((b.start_time||'').substring(0,5)) + ' - ' + formatTime((b.end_time||'').substring(0,5))"></div>
                            </div>
                            <div class="font-bold text-white text-xs" x-text="'₱' + parseFloat(b.total_price || 0).toFixed(2)"></div>
                        </div>
                    </template>
                </div>

                <div class="mt-6 pt-6 border-t border-slate-800 flex flex-wrap justify-end gap-3" x-show="!showGroupRejectForm">
                    <button type="button" @click="verifyAllForCustomer(selectedGroup.customer_id, '', selectedGroup.customer_name, selectedGroup.payment_reference); selectedGroupId = null;" class="px-5 py-2 bg-lime-400 text-slate-950 text-sm font-bold rounded-xl hover:bg-lime-300 shadow-lg shadow-lime-400/20">✓ Verify All</button>
                    <button type="button" @click="showGroupRejectForm = true" class="px-5 py-2 bg-red-900/40 text-red-400 text-sm font-bold rounded-xl hover:bg-red-900/60 border border-red-900/50">✕ Reject All</button>
                </div>

                <div class="mt-6 pt-6 border-t border-slate-800" x-show="showGroupRejectForm" x-cloak x-data="{ groupRejectReason: '' }">
                    <div class="flex flex-col gap-3">
                        <label class="text-sm font-bold text-red-400">Reason for rejecting all these bookings:</label>
                        <textarea x-model="groupRejectReason" rows="2" class="w-full rounded-xl border border-red-900 bg-slate-950 px-4 py-3 text-white outline-none focus:border-red-500"></textarea>
                        <div class="flex justify-end gap-3 mt-2">
                            <button type="button" @click="showGroupRejectForm = false" class="px-4 py-2 text-slate-400 text-sm font-bold">Cancel</button>
                            <button type="button"
                                    @click="if (groupRejectReason.trim()) { rejectAllForCustomer(selectedGroup.customer_id, '', selectedGroup.customer_name, groupRejectReason, selectedGroup.payment_reference); selectedGroupId = null; showGroupRejectForm = false; groupRejectReason = ''; } else { alert('Please enter a reason.'); }"
                                    class="px-5 py-2 bg-red-600 text-white text-sm font-bold rounded-xl hover:bg-red-500 shadow-lg shadow-red-600/20">Confirm Rejection</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL: DELETE ALL BOOKINGS -->
    <div x-show="showDeleteAllModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 backdrop-blur-sm p-4">
        <div @click.away="showDeleteAllModal = false; deleteAllConfirmText = ''" class="bg-slate-900 border border-red-800 rounded-3xl w-full max-w-md flex flex-col overflow-hidden shadow-2xl relative p-6">
            <button @click="showDeleteAllModal = false; deleteAllConfirmText = ''" class="absolute top-5 right-5 text-slate-400 hover:text-white">✕</button>
            <h2 class="text-xl font-black text-red-400 mb-2">⚠ Delete ALL Bookings</h2>
            <p class="text-sm text-slate-300 mb-4">
                This permanently deletes <span class="font-bold text-white" x-text="bookings.length"></span> booking(s) — every booking in the system, regardless of any filter currently applied. This cannot be undone.
            </p>
            <label class="block text-xs text-slate-400 font-semibold mb-1">Type <span class="font-mono text-red-400">DELETE ALL</span> to confirm</label>
            <input type="text" x-model="deleteAllConfirmText" class="w-full rounded-xl border border-red-900 bg-slate-950 px-3 py-2 text-white text-sm outline-none focus:border-red-500 mb-4" placeholder="DELETE ALL">
            <div class="flex justify-end gap-3">
                <button type="button" @click="showDeleteAllModal = false; deleteAllConfirmText = ''" class="px-4 py-2 text-slate-400 text-sm font-bold hover:text-white">Cancel</button>
                <button type="button"
                        :disabled="deleteAllConfirmText !== 'DELETE ALL'"
                        :class="deleteAllConfirmText === 'DELETE ALL' ? 'bg-red-600 hover:bg-red-500 cursor-pointer' : 'bg-red-900/40 cursor-not-allowed opacity-50'"
                        @click="deleteAllBookingsAction()"
                        class="px-5 py-2 text-white text-sm font-bold rounded-xl shadow-lg shadow-red-600/20 transition">Delete Everything</button>
            </div>
        </div>
    </div>

    <!-- ALPINE COMPONENT -->
    <script>
        function loadPdfLibs() {
    return new Promise((resolve, reject) => {
        if (window.html2canvas && window.jspdf) { resolve(); return; }
        const load = (src) => new Promise((res, rej) => {
            const s = document.createElement('script');
            s.src = src;
            s.onload = res;
            s.onerror = () => rej(new Error('Could not load PDF library: ' + src));
            document.head.appendChild(s);
        });
        Promise.all([
            load('https://unpkg.com/html2canvas-pro@1.5.8/dist/html2canvas-pro.min.js'),
            load('https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js')
        ]).then(resolve).catch(reject);
    });
}

        function formatInvoiceTime(time) {
    if (!time) return '';
    const [hour, minute] = time.split(':').map(Number);
    if (hour === 23 && minute === 59) return '12:00 AM'; // stored as 23:59, really midnight
    return `${hour % 12 || 12}:${String(minute).padStart(2, '0')} ${hour >= 12 && hour < 24 ? 'PM' : 'AM'}`;
}

function buildInvoiceHtml(bookings) { const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const first = bookings[0];
    const courtName    = first.court?.name || 'N/A';
    const customerName = first.customer_name || first.customer?.full_name || 'Walk-In Customer';
    const contact       = first.customer?.contact_number || first.contact_number || 'No contact provided';
    const baseRef        = first.booking_reference.replace(/-\d+$/, '');

    const dateIssued = new Date().toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' });
    const bookingDate = first.booking_date
        ? new Date(first.booking_date + 'T00:00:00').toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' })
        : 'N/A';

    const allVerified = bookings.every(b => b.payment_status === 'Verified');
    const anyRejected  = bookings.some(b => b.payment_status === 'Rejected');
    const statusLabel = allVerified ? 'PAID' : anyRejected ? 'PARTIALLY REJECTED' : 'PENDING';
    const statusColor = allVerified ? '#16a34a' : anyRejected ? '#dc2626' : '#d97706';

    const hoursTotal = bookings.reduce((sum, b) => sum + parseFloat(b.total_price || b.total_amount || 0), 0);
    const feeTotal   = bookings.reduce((sum, b) => sum + parseFloat(b.booking_fee || 0), 0);
    const grandTotal = hoursTotal + feeTotal;

    const rows = bookings.map(b => { const courtName = b.court?.name || 'N/A';
        const startTime = formatInvoiceTime((b.start_time || '').substring(0, 5));
        const endTime   = formatInvoiceTime((b.end_time || '').substring(0, 5));
        const amount    = parseFloat(b.total_price || b.total_amount || 0).toFixed(2);
        return `
            <tr>
                <td style="padding:12px;font-size:13px;border-bottom:1px solid #f0f0f0;">${esc(courtName)} Rental (${b.number_of_players || 2} players)</td>
                <td style="padding:12px;font-size:13px;border-bottom:1px solid #f0f0f0;">${bookingDate}</td>
                <td style="padding:12px;font-size:13px;border-bottom:1px solid #f0f0f0;">${startTime} - ${endTime}</td>
                <td style="padding:12px;font-size:13px;text-align:right;border-bottom:1px solid #f0f0f0;">₱${amount}</td>
            </tr>`;
    }).join('');

    return `
    <div style="width:800px;padding:48px;background:#ffffff;font-family:Arial,Helvetica,sans-serif;color:#1a1a1a;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:3px solid #65a30d;padding-bottom:20px;margin-bottom:32px;">
            <div style="display:flex;align-items:center;gap:14px;">
                <img src="{{ asset('images/logo.png') }}" alt="HomeCourt PickleHouse" style="height:56px;width:auto;" crossorigin="anonymous">
                <div>
                    <div style="font-size:22px;font-weight:800;">HomeCourt <span style="color:#65a30d;">PickleHouse</span></div>
                    <div style="font-size:11px;color:#666;margin-top:2px;">Premium Pickleball Court Rentals</div>
                    <div style="font-size:11px;color:#666;margin-top:2px;">📍 Purok 1, Salvacion Panabo City, Davao Del Norte, Philippines</div>
                </div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:28px;font-weight:800;letter-spacing:2px;">INVOICE</div>
                <div style="font-size:12px;color:#666;margin-top:4px;">#${esc(baseRef)}</div>
            </div>
        </div>

        <div style="display:flex;justify-content:space-between;margin-bottom:32px;">
            <div>
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#999;letter-spacing:1px;margin-bottom:6px;">Billed To</div>
                <div style="font-size:15px;font-weight:700;">${esc(customerName)}</div>
                <div style="font-size:13px;color:#555;margin-top:2px;">${esc(contact)}</div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:11px;color:#999;">Invoice Date: <span style="color:#1a1a1a;font-weight:600;">${dateIssued}</span></div>
                <div style="font-size:11px;color:#999;margin-top:6px;">Status: <span style="color:${statusColor};font-weight:700;">${statusLabel}</span></div>
            </div>
        </div>

        <table style="width:100%;border-collapse:collapse;margin-bottom:24px;">
            <thead>
                <tr style="background:#f4f4f5;">
                    <th style="text-align:left;padding:10px 12px;font-size:11px;text-transform:uppercase;color:#666;border-bottom:2px solid #e4e4e7;">Description</th>
                    <th style="text-align:left;padding:10px 12px;font-size:11px;text-transform:uppercase;color:#666;border-bottom:2px solid #e4e4e7;">Date</th>
                    <th style="text-align:left;padding:10px 12px;font-size:11px;text-transform:uppercase;color:#666;border-bottom:2px solid #e4e4e7;">Time</th>
                    <th style="text-align:right;padding:10px 12px;font-size:11px;text-transform:uppercase;color:#666;border-bottom:2px solid #e4e4e7;">Amount</th>
                </tr>
            </thead>
            <tbody>${rows}</tbody>
        </table>

        <div style="display:flex;justify-content:flex-end;margin-bottom:40px;">
            <div style="width:240px;">
                <div style="display:flex;justify-content:space-between;padding:6px 0;font-size:13px;color:#666;">
                    <span>Court rental</span><span>₱${hoursTotal.toFixed(2)}</span>
                </div>
                ${feeTotal > 0 ? `<div style="display:flex;justify-content:space-between;padding:6px 0;font-size:13px;color:#666;"><span>Booking fee</span><span>₱${feeTotal.toFixed(2)}</span></div>` : ''}
                <div style="display:flex;justify-content:space-between;padding:12px 0;margin-top:6px;border-top:2px solid #1a1a1a;font-size:16px;font-weight:800;">
                    <span>Total Due</span><span>₱${grandTotal.toFixed(2)}</span>
                </div>
            </div>
        </div>

        <div style="border-top:1px solid #e4e4e7;padding-top:20px;">
            <div style="font-size:11px;color:#999;">Payment Method: <span style="color:#1a1a1a;font-weight:600;">${esc(first.payment_method || 'N/A')}</span></div>
            <div style="font-size:12px;color:#999;margin-top:16px;">Thank you for choosing HomeCourt PickleHouse. See you on the court!</div>
        </div>
    </div>`;
}

// true = one line per court for back-to-back hours; false = one line per hour
const INVOICE_MERGE_SLOTS = true;

function buildInvoiceContext(bookings) {
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const first = bookings[0];
    const allVerified = bookings.every(b => b.payment_status === 'Verified');
    const anyRejected = bookings.some(b => b.payment_status === 'Rejected');
    const hoursTotal = bookings.reduce((sum, b) => sum + parseFloat(b.total_price || b.total_amount || 0), 0);
    const feeTotal   = bookings.reduce((sum, b) => sum + parseFloat(b.booking_fee || 0), 0);
    return {
        esc,
        customerName: first.customer_name || first.customer?.full_name || 'Walk-In Customer',
        contact: first.customer?.contact_number || first.contact_number || 'No contact provided',
        baseRef: first.booking_reference.replace(/-\d+$/, ''),
        dateIssued: new Date().toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric', timeZone: 'Asia/Manila' }),
        statusLabel: allVerified ? 'PAID' : anyRejected ? 'PARTIALLY REJECTED' : 'PENDING',
        statusColor: allVerified ? '#16a34a' : anyRejected ? '#dc2626' : '#d97706',
        totalHours: bookings.length,
        hoursTotal,
        feeTotal,
        grandTotal: hoursTotal + feeTotal,
        paymentMethod: first.payment_method || 'N/A',
    };
}

function buildInvoiceLines(bookings) {
    const money   = b => parseFloat(b.total_price || b.total_amount || 0);
    const hourKey = b => { const h = parseInt((b.start_time || '00').substring(0, 2), 10); return h < 4 ? h + 24 : h; };
    const courtNo = b => parseInt((b.court?.name || '').replace(/\D/g, ''), 10) || 0;
    const fmtDate = d => d ? new Date(d + 'T00:00:00').toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' }) : 'N/A';

    const sorted = [...bookings].sort((a, b) =>
        String(a.booking_date).localeCompare(String(b.booking_date)) ||
        courtNo(a) - courtNo(b) ||
        hourKey(a) - hourKey(b));

    const lines = [];
    let prev = null;
    sorted.forEach(b => {
        const canMerge = INVOICE_MERGE_SLOTS && prev
            && prev.courtId === b.court_id
            && prev.dateRaw === b.booking_date
            && hourKey(b) === prev.lastKey + 1;
        if (canMerge) {
            prev.end = b.end_time;
            prev.hours += 1;
            prev.amount += money(b);
            prev.lastKey = hourKey(b);
        } else {
            prev = {
                courtId: b.court_id,
                court: b.court?.name || 'N/A',
                dateRaw: b.booking_date,
                date: fmtDate(b.booking_date),
                start: b.start_time,
                end: b.end_time,
                hours: 1,
                amount: money(b),
                players: b.number_of_players || 2,
                lastKey: hourKey(b),
            };
            lines.push(prev);
        }
    });
    return lines;
}

function paginateInvoiceLines(lines) {
    const FIRST = 15, FIRST_WITH_TOTALS = 8, NEXT = 20, NEXT_WITH_TOTALS = 12;
    if (lines.length <= FIRST_WITH_TOTALS) return [lines];
    const pages = [];
    const rest = lines.slice();
    pages.push(rest.splice(0, FIRST));
    let totalsPlaced = false;
    while (rest.length) {
        if (rest.length <= NEXT_WITH_TOTALS) { pages.push(rest.splice(0)); totalsPlaced = true; break; }
        pages.push(rest.splice(0, NEXT));
    }
    if (!totalsPlaced) pages.push([]); // totals get their own page
    return pages;
}

function buildInvoicePageHtml(ctx, lines, pageNo, pageCount, isLast) {
    const e = ctx.esc;
    const cell = 'padding:10px 12px;font-size:13px;border-bottom:1px solid #f0f0f0;';
    const th = 'padding:10px 12px;font-size:11px;text-transform:uppercase;color:#666;border-bottom:2px solid #e4e4e7;';
    const time = t => formatInvoiceTime((t || '').substring(0, 5));

    const rows = lines.map(l => `
        <tr>
            <td style="${cell}">${e(l.court)} Rental${l.hours > 1 ? ' · ' + l.hours + ' hrs' : ''} (${l.players} players)</td>
            <td style="${cell}">${l.date}</td>
            <td style="${cell}">${time(l.start)} - ${time(l.end)}</td>
            <td style="${cell}text-align:right;">₱${l.amount.toFixed(2)}</td>
        </tr>`).join('');

    const header = pageNo === 1 ? `
        <div style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:3px solid #65a30d;padding-bottom:20px;margin-bottom:32px;">
            <div style="display:flex;align-items:center;gap:14px;">
                <img src="{{ asset('images/logo.png') }}" alt="HomeCourt PickleHouse" style="height:56px;width:auto;" crossorigin="anonymous">
                <div>
                    <div style="font-size:22px;font-weight:800;">HomeCourt <span style="color:#65a30d;">PickleHouse</span></div>
                    <div style="font-size:11px;color:#666;margin-top:2px;">Premium Pickleball Court Rentals</div>
                    <div style="font-size:11px;color:#666;margin-top:2px;">📍 Purok 1, Salvacion Panabo City, Davao Del Norte, Philippines</div>
                </div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:28px;font-weight:800;letter-spacing:2px;">INVOICE</div>
                <div style="font-size:12px;color:#666;margin-top:4px;">#${e(ctx.baseRef)}</div>
            </div>
        </div>
        <div style="display:flex;justify-content:space-between;margin-bottom:32px;">
            <div>
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#999;letter-spacing:1px;margin-bottom:6px;">Billed To</div>
                <div style="font-size:15px;font-weight:700;">${e(ctx.customerName)}</div>
                <div style="font-size:13px;color:#555;margin-top:2px;">${e(ctx.contact)}</div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:11px;color:#999;">Invoice Date: <span style="color:#1a1a1a;font-weight:600;">${ctx.dateIssued}</span></div>
                <div style="font-size:11px;color:#999;margin-top:6px;">Status: <span style="color:${ctx.statusColor};font-weight:700;">${ctx.statusLabel}</span></div>
            </div>
        </div>` : `
        <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:3px solid #65a30d;padding-bottom:14px;margin-bottom:24px;">
            <div style="font-size:16px;font-weight:800;">HomeCourt <span style="color:#65a30d;">PickleHouse</span></div>
            <div style="text-align:right;">
                <div style="font-size:18px;font-weight:800;letter-spacing:2px;">INVOICE <span style="font-size:12px;font-weight:600;color:#666;letter-spacing:0;">(continued)</span></div>
                <div style="font-size:12px;color:#666;margin-top:2px;">#${e(ctx.baseRef)} · ${e(ctx.customerName)}</div>
            </div>
        </div>`;

    const table = lines.length ? `
        <table style="width:100%;border-collapse:collapse;margin-bottom:24px;">
            <thead>
                <tr style="background:#f4f4f5;">
                    <th style="text-align:left;${th}">Description</th>
                    <th style="text-align:left;${th}">Date</th>
                    <th style="text-align:left;${th}">Time</th>
                    <th style="text-align:right;${th}">Amount</th>
                </tr>
            </thead>
            <tbody>${rows}</tbody>
        </table>` : '';

    const totals = isLast ? `
        <div style="display:flex;justify-content:flex-end;margin-bottom:40px;">
            <div style="width:260px;">
                <div style="display:flex;justify-content:space-between;padding:6px 0;font-size:13px;color:#666;">
                    <span>Court rental (${ctx.totalHours} hr${ctx.totalHours > 1 ? 's' : ''})</span><span>₱${ctx.hoursTotal.toFixed(2)}</span>
                </div>
                ${ctx.feeTotal > 0 ? `<div style="display:flex;justify-content:space-between;padding:6px 0;font-size:13px;color:#666;"><span>Booking fee</span><span>₱${ctx.feeTotal.toFixed(2)}</span></div>` : ''}
                <div style="display:flex;justify-content:space-between;padding:12px 0;margin-top:6px;border-top:2px solid #1a1a1a;font-size:16px;font-weight:800;">
                    <span>Total Due</span><span>₱${ctx.grandTotal.toFixed(2)}</span>
                </div>
            </div>
        </div>
        <div style="border-top:1px solid #e4e4e7;padding-top:20px;">
            <div style="font-size:11px;color:#999;">Payment Method: <span style="color:#1a1a1a;font-weight:600;">${e(ctx.paymentMethod)}</span></div>
            <div style="font-size:12px;color:#999;margin-top:16px;">Thank you for choosing HomeCourt PickleHouse. See you on the court!</div>
        </div>` : '';

    const pager = pageCount > 1 ? `<div style="text-align:right;font-size:11px;color:#999;margin-top:16px;">Page ${pageNo} of ${pageCount}</div>` : '';

    return `<div style="width:800px;padding:48px;background:#ffffff;font-family:Arial,Helvetica,sans-serif;color:#1a1a1a;">${header}${table}${totals}${pager}</div>`;
}

async function downloadInvoice(bookings) {
    if (!bookings || bookings.length === 0) return;

    try {
        await loadPdfLibs();
    } catch (err) {
        alert('Could not load the PDF library. Check your internet connection and try again.');
        return;
    }

    const ctx   = buildInvoiceContext(bookings);
    const pages = paginateInvoiceLines(buildInvoiceLines(bookings));
    const { jsPDF } = window.jspdf;
    const pdf = new jsPDF({ unit: 'in', format: 'letter', orientation: 'portrait' });

    for (let i = 0; i < pages.length; i++) {
        const wrapper = document.createElement('div');
        wrapper.innerHTML = buildInvoicePageHtml(ctx, pages[i], i + 1, pages.length, i === pages.length - 1);
        wrapper.style.position = 'fixed';
        wrapper.style.top = '0';
        wrapper.style.left = '-99999px';
        document.body.appendChild(wrapper);

        try {
            const canvas = await html2canvas(wrapper, {
                scale: 2, useCORS: true, backgroundColor: '#ffffff',
                // Skip the rest of the dashboard: copying thousands of rows made this slow
                ignoreElements: el => el.parentElement === document.body && el !== wrapper && el.tagName !== 'STYLE' && el.tagName !== 'LINK'
            });
            const imgData = canvas.toDataURL('image/jpeg', 0.98);
            let w = 7.5;
            let h = (canvas.height * w) / canvas.width;
            if (h > 10) { w = w * (10 / h); h = 10; } // never run off the page
            if (i > 0) pdf.addPage();
            pdf.addImage(imgData, 'JPEG', 0.5, 0.5, w, h);
        } finally {
            document.body.removeChild(wrapper);
        }
    }

    pdf.save(`Invoice_${ctx.baseRef}.pdf`);
}

// Old single-page version (no longer used)
async function downloadInvoiceOld(bookings) {
    if (!bookings || bookings.length === 0) return;

    try {
        await loadPdfLibs();
    } catch (e) {
        alert('Could not load the PDF library. Check your internet connection and try again.');
        return;
    }

    const wrapper = document.createElement('div');
    wrapper.innerHTML = buildInvoiceHtml(bookings);
    wrapper.style.position = 'fixed';
    wrapper.style.top = '0';
    wrapper.style.left = '-99999px';
    document.body.appendChild(wrapper);

    try {
        const canvas = await html2canvas(wrapper, { scale: 2, useCORS: true, backgroundColor: '#ffffff' });
        const imgData = canvas.toDataURL('image/jpeg', 0.98);
        const { jsPDF } = window.jspdf;
        const pdf = new jsPDF({ unit: 'in', format: 'letter', orientation: 'portrait' });

        const pageWidth = pdf.internal.pageSize.getWidth() - 1;
        const pageHeight = (canvas.height * pageWidth) / canvas.width;

        pdf.addImage(imgData, 'JPEG', 0.5, 0.5, pageWidth, pageHeight);
        pdf.save(`Invoice_${bookings[0].booking_reference.replace(/-\d+$/, '')}.pdf`);
    } finally {
        document.body.removeChild(wrapper);
    }
}

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]').getAttribute('content');
}

        async function apiPatch(url, body = {}) {
            const res = await fetch(url, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify(body),
            });

            const data = await res.json().catch(() => ({}));

            if (!res.ok) {
                throw new Error(data.message || 'Something went wrong. Please try again.');
            }

            return data;
        }

        async function apiDelete(url) {
            const res = await fetch(url, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
            });

            const data = await res.json().catch(() => ({}));

            if (!res.ok) {
                throw new Error(data.message || 'Something went wrong. Please try again.');
            }

            return data;
        }

        document.addEventListener('alpine:init', () => {
            Alpine.data('adminDashboard', (allBookings, allCourts) => ({
                activeTab: 'bookings',
                selectedBooking: null,
                selectedGroupId: null,
                expandedPendingCourt: null,
                showRejectModal: false,
                showRevenueBreakdown: false,
                revenueBreakdownYear: new Date().getFullYear(),
                showGroupRejectForm: false,
                showAddCourtModal: false,
                showWalkInModal: false,
                showDeleteAllModal: false,
                selectedIds: [],
                historyLimit: 50, // rows drawn in the history table
                init() {
                    ['historyFilterDate', 'historyFilterCourt', 'historySearchQuery']
                        .forEach(f => this.$watch(f, () => this.historyLimit = 50));
                },
                deleteAllConfirmText: '',
                walkInSlot: null, walkInSlots: [], pricing: @js($pricing),

                bookings: allBookings,
                courts: allCourts,

                flashMessage: '',
                flashType: 'success',
                showFlash(message, type = 'success') {
                    this.flashMessage = message;
                    this.flashType = type;
                    setTimeout(() => { this.flashMessage = ''; }, 4000);
                },

                selectedDate: new Date().toISOString().split('T')[0],
                selectedCourtId: allCourts.length > 0 ? String(allCourts[0].id) : '1',
                get allSlots() {
                    const court = this.courts.find(c => String(c.id) === String(this.selectedCourtId));
                    if (!court) return [];

                    let startHour = parseInt((court.operating_hours_start || '00:00').substring(0, 2), 10);
                    let endHour = parseInt((court.operating_hours_end || '00:00').substring(0, 2), 10);

                    if (startHour === 0 && endHour === 0 && (court.operating_hours_start === court.operating_hours_end)) {
                        let slots = [];
                        for (let i = 0; i < 24; i++) {
                            slots.push(String(i).padStart(2, '0') + ':00');
                        }
                        return slots;
                    }

                    if (endHour <= startHour) {
                        endHour += 24;
                    }

                    let slots = [];
                    for (let i = startHour; i <= endHour; i++) {
                        let displayHour = i % 24;
                        let hourString = String(displayHour).padStart(2, '0');
                        slots.push(hourString + ':00');
                    }

                    return slots;
                },

                historyFilterDate: '',
                historySearchQuery: '',
                historyFilterCourt: '',
                revenueFilterDate: '',
                revenueFilterCourt: '',

                showHistoryRow(rowDate, rowCourtId) {
                    const matchDate = this.historyFilterDate === '' || rowDate === this.historyFilterDate;
                    const matchCourt = this.historyFilterCourt === '' || String(rowCourtId) === String(this.historyFilterCourt);
                    return matchDate && matchCourt;
                },

                get filteredHistory() {
                    return this.bookings.filter(b => {
                        if (!this.showHistoryRow(b.booking_date, b.court_id)) return false;
                        if (this.historySearchQuery.trim() === '') return true;
                        const q = this.historySearchQuery.trim().toLowerCase();
                        const ref = (b.booking_reference || '').toLowerCase();
                        const name = (b.customer_name || b.customer?.full_name || '').toLowerCase();
                        const contact = (b.customer?.contact_number || b.contact_number || '').toLowerCase();
                        return ref.includes(q) || name.includes(q) || contact.includes(q);
                    });
                },

                formatDate(dateStr) {
                    if (!dateStr) return '';
                    const d = new Date(dateStr + 'T00:00:00');
                    return d.toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' });
                },

                formatSubmitted(iso) {
    if (!iso) return '—';
    const d = new Date(iso);
    if (isNaN(d)) return '—';
    return d.toLocaleString('en-US', { timeZone: 'Asia/Manila', month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit', hour12: true });
},

timeAgo(iso) {
    if (!iso) return '';
    const mins = Math.floor((Date.now() - new Date(iso).getTime()) / 60000);
    if (isNaN(mins)) return '';
    if (mins < 1) return 'just now';
    if (mins < 60) return mins + ' min ago';
    const h = Math.floor(mins / 60);
    if (h < 24) return h + ' hr' + (h > 1 ? 's' : '') + ' ago';
    const d = Math.floor(h / 24);
    return d + ' day' + (d > 1 ? 's' : '') + ' ago';
},

formatBookingTime(b) {
    return this.formatTime((b.start_time || '').substring(0, 5)) + ' - ' + this.formatTime((b.end_time || '').substring(0, 5));
},

groupSubmittedAt(group) {
    if (!group) return null;
    const t = group.bookings.map(b => b.created_at).filter(Boolean).sort();
    return t[0] || null;
},

get calculatedRevenue() {
                    let rev = 0;
                    this.bookings.forEach(b => {
                        const matchDate = this.revenueFilterDate === '' || b.booking_date === this.revenueFilterDate;
                        const matchCourt = this.revenueFilterCourt === '' || String(b.court_id) === String(this.revenueFilterCourt);

                        if (matchDate && matchCourt && b.payment_status === 'Verified') {
                            rev += parseFloat(b.total_price || 0);
                        }
                    });
                    return '₱' + rev.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                },

                get calculatedFees() {
                    let fees = 0;
                    this.bookings.forEach(b => {
                        const matchDate = this.revenueFilterDate === '' || b.booking_date === this.revenueFilterDate;
                        const matchCourt = this.revenueFilterCourt === '' || String(b.court_id) === String(this.revenueFilterCourt);
                        if (matchDate && matchCourt && b.payment_status === 'Verified') {
                            fees += parseFloat(b.booking_fee || 0);
                        }
                    });
                    return '₱' + fees.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                },

                changeDate(offsetDays) {
                    let current = new Date(this.selectedDate);
                    current.setDate(current.getDate() + offsetDays);
                    this.selectedDate = current.toISOString().split('T')[0];
                },
                setToday() { this.selectedDate = new Date().toISOString().split('T')[0]; },

                get activeBookings() {
                    return this.bookings.filter(b => String(b.court_id) === String(this.selectedCourtId) && b.booking_date === this.selectedDate && b.booking_status !== 'Cancelled' && b.booking_status !== 'Rejected');
                },
                getBookingForSlot(slotTime) {
                    return this.activeBookings.find(b => slotTime >= (b.start_time || '').substring(0, 5) && slotTime < (b.end_time || '').substring(0, 5));
                },
                getSlotStatusLabel(slotTime) {
                    const booking = this.getBookingForSlot(slotTime);
                    return booking ? (booking.booking_status || 'Booked') : (this.isWalkInSelected(slotTime) ? 'Selected' : 'Available');
                },
                getSlotStyle(slotTime) {
                    const booking = this.getBookingForSlot(slotTime);
                    if (!booking) return this.isWalkInSelected(slotTime) ? 'bg-lime-400/20 border-lime-400 text-lime-300 cursor-pointer' : 'bg-slate-800 border-slate-700 text-slate-400 hover:border-slate-500 cursor-pointer';
                    const status = (booking.booking_status || '').toLowerCase();
                    if (status === 'confirmed') return 'bg-emerald-500/20 border-emerald-500/40 text-emerald-300 hover:border-emerald-400 cursor-pointer';
                    if (status.includes('pending') || status.includes('verification')) return 'bg-amber-500/20 border-amber-500/50 text-amber-300 animate-pulse hover:border-amber-400 cursor-pointer';
                    return 'bg-red-500/10 border-red-500/30 text-red-400 hover:border-red-400 cursor-pointer';
                },
                getBadgeStyle(slotTime) {
                    const booking = this.getBookingForSlot(slotTime);
                    if (!booking) return this.isWalkInSelected(slotTime) ? 'bg-lime-400 text-slate-950' : 'bg-slate-700 text-slate-400';
                    return (booking.booking_status || '').toLowerCase() === 'confirmed' ? 'bg-emerald-500/30 text-emerald-300' : 'bg-amber-500/30 text-amber-300';
                },
                toggleWalkInSlot(slot) { const i = this.walkInSlots.indexOf(slot); if (i === -1) { this.walkInSlots.push(slot); } else { this.walkInSlots.splice(i, 1); } const key = s => { const h = parseInt(s.split(':')[0], 10); return h < this.pricing.open_hour ? h + 24 : h; }; this.walkInSlots.sort((a, b) => key(a) - key(b)); }, isWalkInSelected(slot) { return this.walkInSlots.includes(slot); }, walkInRate(slot) { let h = parseInt(slot.split(':')[0], 10); if (h < this.pricing.open_hour) h += 24; const r = this.pricing.rules.find(x => h >= x.start_hour && h < x.end_hour) || this.pricing.rules[this.pricing.rules.length - 1]; return Number(r.rate); }, get walkInTotal() { return this.walkInSlots.reduce((t, s) => t + this.walkInRate(s), 0); }, clearWalkIn() { this.walkInSlots = []; }, handleSlotClick(slotTime) {
                    const booking = this.getBookingForSlot(slotTime);
                    if (booking) {
                        this.selectedBooking = booking;
                    } else {
                        this.toggleWalkInSlot(slotTime);
                        /* the form opens from the "Walk-in booking" bar */
                    }
                },
                slotRange(slot) { const h = parseInt(slot.split(':')[0], 10); return this.formatTime(slot) + ' - ' + this.formatTime(String(h + 1).padStart(2, '0') + ':00'); }, isOverdue(b) { return b.booking_status === 'Pending Verification' && !!b.created_at && (Date.now() - new Date(b.created_at).getTime()) > 20 * 60 * 1000; }, formatTime(time) {
                    if (!time) return '';
                    const [hour, minute] = time.split(':').map(Number);
                    return `${hour % 12 || 12}:${String(minute).padStart(2, '0')} ${hour >= 12 && hour < 24 ? 'PM' : 'AM'}`;
                },

                mergeBooking(updated) {
                    const idx = this.bookings.findIndex(b => b.id === updated.id);
                    if (idx !== -1) {
                        this.bookings[idx] = updated;
                    } else {
                        this.bookings.unshift(updated);
                    }
                    if (this.selectedBooking && this.selectedBooking.id === updated.id) {
                        this.selectedBooking = updated;
                    }
                },

                getInvoiceGroup(booking) {
                    if (!booking) return [];
                    const baseRef = booking.booking_reference.replace(/-\d+$/, '');
                    return this.bookings
                        .filter(b =>
                            (b.booking_reference === baseRef || b.booking_reference.startsWith(baseRef + '-')) &&
                            b.payment_status === booking.payment_status
                        )
                        .sort((a, b) => (a.start_time || '').localeCompare(b.start_time || ''));
                },

                removeBooking(id) {
                    this.bookings = this.bookings.filter(b => b.id !== id);
                    if (this.selectedBooking && this.selectedBooking.id === id) {
                        this.selectedBooking = null;
                    }
                },

                async approveBooking(id) {
                    try {
                        const data = await apiPatch(`/admin/bookings/${id}/approve`);
                        this.mergeBooking(data.booking);
                        this.showFlash(data.message);
                    } catch (e) {
                        this.showFlash(e.message, 'error');
                    }
                },

                async rejectBooking(id, reason) {
                    try {
                        const data = await apiPatch(`/admin/bookings/${id}/reject`, { rejection_reason: reason });
                        this.mergeBooking(data.booking);
                        this.showRejectModal = false;
                        this.showFlash(data.message);
                    } catch (e) {
                        this.showFlash(e.message, 'error');
                    }
                },

                firstBooking(group) {
                    return [...group.bookings].sort((a, b) => (a.booking_reference || '').localeCompare(b.booking_reference || ''))[0];
                },

                isSelected(id) { return this.selectedIds.includes(id); },

                toggleSelect(id) {
                    this.selectedIds = this.isSelected(id) ? this.selectedIds.filter(x => x !== id) : [...this.selectedIds, id];
                },

                get selectedCount() {
                    return this.bookings.filter(b => this.selectedIds.includes(b.id)).length;
                },

                get allVisibleSelected() {
                    return this.filteredHistory.slice(0, this.historyLimit).length > 0 && this.filteredHistory.slice(0, this.historyLimit).every(b => this.selectedIds.includes(b.id));
                },

                toggleSelectAll() {
                    const ids = this.filteredHistory.slice(0, this.historyLimit).map(b => b.id);
                    this.selectedIds = this.allVisibleSelected
                        ? this.selectedIds.filter(id => !ids.includes(id))
                        : [...new Set([...this.selectedIds, ...ids])];
                },

                async deleteSelectedAction() {
                    const ids = this.bookings.filter(b => this.selectedIds.includes(b.id)).map(b => b.id);
                    if (!ids.length) return;
                    if (!confirm('Permanently delete ' + ids.length + ' selected booking(s)? This cannot be undone.')) return;
                    let ok = 0, failed = 0;
                    for (const id of ids) {
                        try { await apiDelete(`/admin/bookings/${id}`); this.removeBooking(id); ok++; }
                        catch (e) { failed++; }
                    }
                    this.selectedIds = this.selectedIds.filter(id => this.bookings.some(b => b.id === id));
                    this.showFlash(failed ? (ok + ' deleted, ' + failed + ' failed.') : (ok + ' booking(s) deleted permanently.'), failed ? 'error' : 'success');
                },

                courtsLabel(group) {
                    const names = [...new Set(group.bookings.map(b => b.court?.name || 'N/A'))]
                        .sort((a, b) => (parseInt(a.replace(/\D/g, ''), 10) || 0) - (parseInt(b.replace(/\D/g, ''), 10) || 0));
                    return names.length > 3 ? names.length + ' courts' : names.join(', ');
                },

                datesLabel(group) {
                    const dates = [...new Set(group.bookings.map(b => b.booking_date))].sort();
                    if (dates.length <= 1) return this.formatDate(dates[0]);
                    return this.formatDate(dates[0]) + ' – ' + this.formatDate(dates[dates.length - 1]);
                },

                sortedSlots(booking) {
                    const key = b => {
                        const h = parseInt((b.start_time || '00').substring(0, 2), 10);
                        return b.booking_date + '-' + String(b.court?.name || '').replace(/\D/g, '').padStart(3, '0') + '-' + String(h < 4 ? h + 24 : h).padStart(2, '0');
                    };
                    return [...this.getInvoiceGroup(booking)].sort((a, b) => key(a).localeCompare(key(b)));
                },

                bookingGroupTotal(booking) {
                    return this.getInvoiceGroup(booking).reduce((sum, b) => sum + parseFloat(b.total_price || b.total_amount || 0) + parseFloat(b.booking_fee || 0), 0);
                },

                async deleteBookingAction(id) {
                    if (!confirm('Delete this booking?')) return;
                    try {
                        const data = await apiDelete(`/admin/bookings/${id}`);
                        this.removeBooking(id);
                        this.showFlash(data.message);
                    } catch (e) {
                        this.showFlash(e.message, 'error');
                    }
                },

                // Live-computed groups of customers with more than one pending
                // booking. This is a getter, not a stored snapshot, so it can
                // never go stale — it re-reads `this.bookings` fresh every
                // time it's accessed.
                get pendingByCustomer() {
    const groups = {};
    this.bookings.forEach(b => {
        if (b.booking_status !== 'Pending Verification') return;
        if (!this.showHistoryRow(b.booking_date, b.court_id)) return;

        if (this.historySearchQuery.trim() !== '') {
            const q = this.historySearchQuery.trim().toLowerCase();
            const ref = (b.booking_reference || '').toLowerCase();
            const name = (b.customer_name || b.customer?.full_name || '').toLowerCase();
            const contact = (b.customer?.contact_number || b.contact_number || '').toLowerCase();
            if (!ref.includes(q) && !name.includes(q) && !contact.includes(q)) return;
        }

        const name = b.customer_name || b.customer?.full_name || 'Unknown Customer';
        const key = b.customer_id + '-' + name + '-' + (b.payment_reference || '');
        if (!groups[key]) {
            groups[key] = {
                customer_id: b.customer_id,
                court_id: b.court_id,
                customer_name: name,
                court_name: '', key, payment_reference: b.payment_reference || '', courts: [],
                bookings: [],
                totalPending: 0,
            };
        }
        groups[key].bookings.push(b); const cn = b.court?.name || 'Unknown Court'; if (!groups[key].courts.includes(cn)) groups[key].courts.push(cn);
        groups[key].totalPending += parseFloat(b.total_price || 0) + parseFloat(b.booking_fee || 0);
    });
    return Object.values(groups).filter(g => g.bookings.length > 1);
},

goToPendingDate(date) {
    if (!date) return;
    this.historyFilterDate = date;
    this.expandedPendingCourt = null;
    this.activeTab = 'bookings';
},

// Groups the 5 most recently confirmed bookings by their base reference
// (so a 3-slot booking shows as ONE entry, not three), newest first.
get recentlyConfirmed() {
    const groups = {};
    this.bookings.forEach(b => {
        if (b.payment_status !== 'Verified') return;
        const baseRef = b.booking_reference.replace(/-\d+$/, '');
        if (!groups[baseRef]) {
            groups[baseRef] = {
                baseRef,
                customer_name: b.customer_name || b.customer?.full_name || 'N/A',
                court_name: b.court?.name || 'N/A',
                booking_date: b.booking_date,
                bookings: [],
                total: 0,
                maxId: 0,
            };
        }
        groups[baseRef].bookings.push(b);
        groups[baseRef].total += parseFloat(b.total_price || b.total_amount || 0) + parseFloat(b.booking_fee || 0);
        if (b.id > groups[baseRef].maxId) groups[baseRef].maxId = b.id;
    });
    return Object.values(groups)
        .sort((a, b) => b.maxId - a.maxId)
        .slice(0, 30);
},

get sortedGroupBookings() {
    const g = this.selectedGroup;
    if (!g) return [];
    // after-midnight slots (before 4 AM) count as the end of that booking day
    const key = b => {
        const h = parseInt((b.start_time || '00').substring(0, 2), 10);
        return b.booking_date + '-' + String(h < 4 ? h + 24 : h).padStart(2, '0');
    };
    return [...g.bookings].sort((a, b) => key(a).localeCompare(key(b)));
},

get selectedGroup() {
    if (this.selectedGroupId === null) return null;
    return this.pendingByCustomer.find(g => g.key === this.selectedGroupId) || null;
},

                async verifyAllForCustomer(customerId, courtId, customerName, paymentRef = '') {
    try {
        const data = await apiPatch(`/admin/customers/${customerId}/verify-all?court_id=${courtId}&customer_name=${encodeURIComponent(customerName)}&payment_reference=${encodeURIComponent(paymentRef || '')}`);
        data.bookings.forEach(b => this.mergeBooking(b));
        this.showFlash(data.message);
    } catch (e) {
        this.showFlash(e.message, 'error');
    }
},

async rejectAllForCustomer(customerId, courtId, customerName, reason, paymentRef = '') {
    try {
        const data = await apiPatch(`/admin/customers/${customerId}/reject-all?court_id=${courtId}&customer_name=${encodeURIComponent(customerName)}&payment_reference=${encodeURIComponent(paymentRef || '')}`, { rejection_reason: reason });
        data.bookings.forEach(b => this.mergeBooking(b));
        this.showFlash(data.message);
    } catch (e) {
        this.showFlash(e.message, 'error');
    }
},

                async deleteAllBookingsAction() {
                    if (this.deleteAllConfirmText !== 'DELETE ALL') return;
                    try {
                        const data = await apiDelete(`/admin/bookings`);
                        this.bookings = [];
                        this.selectedBooking = null;
                        this.selectedGroupId = null;
                        this.showDeleteAllModal = false;
                        this.deleteAllConfirmText = '';
                        this.showFlash(data.message);
                    } catch (e) {
                        this.showFlash(e.message, 'error');
                    }
                },

                // { 'Court 1': 4, 'Court 2': 1 } — counts pending bookings per court
// { 'Court 1': { count: 10, dates: [{date: '2026-10-05', count: 2}, {date: '2026-10-09', count: 1}, ...] } }
get pendingByCourt() {
    const map = {};
    this.bookings.forEach(b => {
        if (b.booking_status !== 'Pending Verification') return;
        const courtName = b.court?.name || 'Unknown Court';
        if (!map[courtName]) map[courtName] = { count: 0, byDate: {}, latestId: 0 };
        map[courtName].count++;
        map[courtName].byDate[b.booking_date] = (map[courtName].byDate[b.booking_date] || 0) + 1;
        // Track the highest booking id in this court's pending list — a
        // higher id means it was created more recently.
        if (b.id > map[courtName].latestId) map[courtName].latestId = b.id;
    });

    // Build each court's date breakdown (unchanged)
    Object.keys(map).forEach(court => {
        map[court].dates = Object.entries(map[court].byDate)
            .sort((a, b) => a[0].localeCompare(b[0]))
            .map(([date, count]) => ({ date, count }));
    });

    // Convert to an array and sort courts so whichever has the newest
    // pending booking appears first — new submissions are easy to spot.
    return Object.entries(map)
        .map(([courtName, data]) => ({ courtName, ...data }))
        .sort((a, b) => b.latestId - a.latestId);
},

// '2026-10-05' -> '10/05/2026'
formatDateShort(dateStr) {
    if (!dateStr) return '';
    const [y, m, d] = dateStr.split('-');
    return `${m}/${d}/${y}`;
},

// Every year that has at least one Verified booking, newest first
get availableRevenueYears() {
    const years = new Set();
    this.bookings.forEach(b => {
        if (!b.booking_date) return;
        years.add(parseInt(b.booking_date.substring(0, 4), 10));
    });
    if (years.size === 0) years.add(new Date().getFullYear());
    return Array.from(years).sort((a, b) => b - a);
},

// 12-month breakdown for the selected year
get monthlyRevenueBreakdown() {
    const monthNames = ['January','February','March','April','May','June','July','August','September','October','November','December'];
    const totals = Array(12).fill(0);
    const counts = Array(12).fill(0);
    const fees = Array(12).fill(0);

    this.bookings.forEach(b => {
        if (b.payment_status !== 'Verified') return;
        const year = parseInt(b.booking_date.substring(0, 4), 10);
        if (year !== this.revenueBreakdownYear) return;
        const month = parseInt(b.booking_date.substring(5, 7), 10) - 1;
        totals[month] += parseFloat(b.total_price || b.total_amount || 0);
        fees[month] += parseFloat(b.booking_fee || 0);
        counts[month]++;
    });

    return monthNames.map((name, i) => ({
        month: name,
        total: totals[i],
        count: counts[i],
        fees: fees[i],
    }));
},

            }));
        });
    </script>
    <script>
        function pricingEditor(p) {
            return {
                openHour: p.open_hour,
                closeHour: p.close_hour,
                fee: p.booking_fee,
                rules: p.rules.map(r => ({ label: r.label, start_hour: r.start_hour, end_hour: r.end_hour, rate: r.rate })),
                get closeService() { return this.closeHour <= this.openHour ? this.closeHour + 24 : this.closeHour; },
                get hourChoices() {
                    const out = [];
                    for (let h = this.openHour; h <= this.closeService; h++) out.push(h);
                    return out;
                },
                hourLabel(h) {
                    const h24 = h % 24;
                    return `${h24 % 12 || 12}:00 ${h24 >= 12 ? 'PM' : 'AM'}` + (h >= 24 ? ' (next day)' : '');
                },
                addRow() {
                    const last = this.rules[this.rules.length - 1];
                    this.rules.push({ label: 'New rate', start_hour: last ? last.end_hour : this.openHour, end_hour: this.closeService, rate: last ? last.rate : 0 });
                },
                removeRow(i) { this.rules.splice(i, 1); },
                get sorted() { return [...this.rules].sort((a, b) => a.start_hour - b.start_hour); },
                get coverageOk() {
                    let cursor = this.openHour;
                    for (const r of this.sorted) {
                        if (r.start_hour !== cursor || r.end_hour <= cursor) return false;
                        cursor = r.end_hour;
                    }
                    return cursor === this.closeService && this.rules.length > 0;
                },
                get coverageMessage() {
                    return this.coverageOk
                        ? `Ranges cover ${this.hourLabel(this.openHour)} to ${this.hourLabel(this.closeService)} with no gaps.`
                        : `Ranges must run back-to-back from ${this.hourLabel(this.openHour)} to ${this.hourLabel(this.closeService)}: each "From" must equal the previous "Until".`;
                },
            };
        }
    </script>
</body>
</html>
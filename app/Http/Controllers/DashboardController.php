<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Booking;
use App\Models\BookingPerson;
use App\Models\Company;
use App\Models\Package;
use App\Models\Transaction;
use App\Models\ExpenseTransaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // Strictly set package to hajj
        $package = 'hajj';

        $year = $request->filled('year') ? (int) $request->get('year') : 2027;
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        session(['dashboard_package' => $package]);
        session(['dashboard_year' => $year]);
        session(['dashboard_company_year' => $year]);

        $isCompany = isCompanyUser();
        $authCompanyId = $isCompany ? getAuthCompanyId() : null;
        $authCompany = $isCompany ? getAuthCompany() : null;
        $user = Auth::guard('company')->user() ?? Auth::guard('web')->user();

        // 1. Available Years
        $bookingYears = Booking::whereNotNull('package_year')
            ->selectRaw('package_year as yr')
            ->distinct()
            ->pluck('yr')
            ->toArray();

        $companyYears = Company::whereNotNull('company_year')
            ->selectRaw('company_year as yr')
            ->distinct()
            ->pluck('yr')
            ->toArray();

        $expenseYears = ExpenseTransaction::whereNotNull('year')
            ->selectRaw('year as yr')
            ->distinct()
            ->pluck('yr')
            ->toArray();

        $availableYears = collect(array_merge($bookingYears, $companyYears, $expenseYears, [2027, 2026, 2025]))
            ->map(fn($y) => (int)$y)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->toArray();

        // 2. Base Query for Live Operational Bookings
        $baseQuery = function () use ($package, $year, $fromDate, $toDate, $isCompany, $authCompanyId) {
            $q = Booking::query();
            if ($year) {
                $q->where(function ($sub) use ($year) {
                    $sub->where('package_year', $year)
                        ->orWhereNull('package_year');
                });
            }
            if ($package && $package !== 'all') {
                $q->where('package_type', $package);
            }
            if ($isCompany && $authCompanyId) {
                $q->where('company_id', $authCompanyId);
            }
            if ($fromDate) {
                $q->whereDate('created_at', '>=', $fromDate);
            }
            if ($toDate) {
                $q->whereDate('created_at', '<=', $toDate);
            }
            return $q;
        };

        // All filtered bookings with relations
        $allBookings = $baseQuery()
            ->with([
                'persons',
                'company',
                'client',
                'package',
                'transactions' => function ($tq) use ($fromDate, $toDate) {
                    $tq->where('status', 'confirmed');
                    if ($fromDate) {
                        $tq->whereDate('payment_date', '>=', $fromDate);
                    }
                    if ($toDate) {
                        $tq->whereDate('payment_date', '<=', $toDate);
                    }
                }
            ])
            ->get();

        // 3. Quota Calculations
        if ($isCompany && $authCompany) {
            $totalQuota = (int) ($authCompany->allocated_quota ?: ($authCompany->quota ?? 0));
        } else {
            $compQuotaQuery = Company::query();
            if ($year) {
                $compQuotaQuery->where(function ($q) use ($year) {
                    $q->where('company_year', $year)->orWhereNull('company_year');
                });
            }
            $companiesForQuota = $compQuotaQuery->get();
            $totalQuota = (int) $companiesForQuota->sum(function ($c) {
                return (int) ($c->allocated_quota ?: ($c->quota ?? 0));
            });
            if ($totalQuota <= 0) {
                $totalQuota = (int) Company::get()->sum(function ($c) {
                    return (int) ($c->allocated_quota ?: ($c->quota ?? 0));
                });
            }
        }

        $verifiedCount = 0;
        $activePackages = 0;
        $totalRegistered = 0;
        $maleVerified = 0;
        $femaleVerified = 0;
        $pakistaniCount = 0;
        $overseasCount = 0;

        $planCounts = [
            'full_payment' => 0,
            'first_installment' => 0,
            'second_installment' => 0,
            'third_installment' => 0,
        ];

        $totalMoraGuarantee = 0;
        $totalCollection = 0;
        $oneLinkCollection = 0;
        $cardCollection = 0;
        $manualCollection = 0;

        $clientsData = [];

        foreach ($allBookings as $booking) {
            $paxCount = max(1, (int)($booking->no_of_pax ?? 1));
            $totalRegistered += $paxCount;

            $bookingAmount = (float)($booking->total_amount ?? 0);
            $directReceived = (float)($booking->total_received ?? 0);
            $txPaid = (float)$booking->transactions->sum('amount');
            $totalPaid = $directReceived + $txPaid;
            $balance = $bookingAmount - $totalPaid;

            // Mora 5% Guarantee
            $moraAmount = $bookingAmount * 0.05;
            $totalMoraGuarantee += $moraAmount;

            // Active Hujjaj (Bookings that have started payments or are confirmed/approved)
            if ($totalPaid > 0 || in_array($booking->status, ['approved', 'confirmed'])) {
                $activePackages += $paxCount;
            }

            // Verified Count (Full payment made or status confirmed/approved)
            $isVerified = ($balance <= 0 && $bookingAmount > 0) || in_array($booking->status, ['approved', 'confirmed']);
            if ($isVerified) {
                $verifiedCount += $paxCount;
            }

            // Payment Channel Breakdown
            $bOnelink = 0;
            $bCard = 0;
            $bManual = 0;

            foreach ($booking->transactions as $tx) {
                $type = strtolower($tx->payment_type ?? '');
                $amt = (float)$tx->amount;
                if (str_contains($type, '1link') || str_contains($type, '1-link') || str_contains($type, 'psid') || str_contains($type, 'online')) {
                    $bOnelink += $amt;
                } elseif (str_contains($type, 'card') || str_contains($type, 'credit') || str_contains($type, 'debit')) {
                    $bCard += $amt;
                } else {
                    $bManual += $amt;
                }
            }

            if ($directReceived > 0) {
                $bManual += $directReceived;
            }

            $totalCollection += $totalPaid;
            $oneLinkCollection += $bOnelink;
            $cardCollection += $bCard;
            $manualCollection += $bManual;

            // Gender & Nationality breakdown from BookingPerson
            if ($booking->persons->isNotEmpty()) {
                foreach ($booking->persons as $person) {
                    $g = strtolower(trim($person->gender ?? ''));
                    if ($g === 'female' || $g === 'f') {
                        $femaleVerified++;
                    } else {
                        $maleVerified++;
                    }

                    $nat = strtolower(trim($person->nationality ?? ''));
                    $ptype = strtolower(trim($person->passport_type ?? ''));
                    if (in_array($nat, ['pakistani', 'pakistan', 'pk']) || $ptype === 'p' || empty($nat)) {
                        $pakistaniCount++;
                    } else {
                        $overseasCount++;
                    }
                }
            } else {
                $maleVerified += $paxCount;
                $pakistaniCount += $paxCount;
            }

            // Payment Plan Count
            $mode = strtolower(trim($booking->payment_mode ?? ''));
            if ($totalPaid <= 0 && !$isVerified) {
                $planDisplay = 'Pending';
            } elseif ($isVerified || $mode === 'full payment' || $mode === 'full') {
                $planCounts['full_payment'] += $paxCount;
                $planDisplay = 'Full Payment';
            } elseif ($totalPaid > 0) {
                $ratio = $bookingAmount > 0 ? ($totalPaid / $bookingAmount) : 0;
                if ($ratio <= 0.40 || $mode === '1st installment' || $mode === 'first installment') {
                    $planCounts['first_installment'] += $paxCount;
                    $planDisplay = '1st Installment';
                } elseif ($ratio <= 0.75 || $mode === '2nd installment' || $mode === 'second installment') {
                    $planCounts['second_installment'] += $paxCount;
                    $planDisplay = '2nd Installment';
                } else {
                    $planCounts['third_installment'] += $paxCount;
                    $planDisplay = '3rd Installment';
                }
            } else {
                $planDisplay = 'Pending';
            }

            // Client Data for Company view
            $leadPerson = $booking->persons->first();
            $statusText = $isVerified ? 'Verified' : ($totalPaid > 0 ? 'Partially Paid' : 'Pending');

            $clientsData[] = [
                'id' => $booking->id,
                'name' => $leadPerson->full_name ?? ($booking->client->name ?? ($booking->booking_for === 'company' ? ($booking->company->company_name ?? 'Pilgrim #' . $booking->id) : 'Pilgrim #' . $booking->id)),
                'cnic' => $leadPerson->cnic ?? ($booking->cnic ?? '-'),
                'application_no' => $booking->booking_number ?? ($leadPerson->hajj_app_no ?? '-'),
                'passport_no' => $leadPerson->passport_number ?? ($booking->passport_number ?? '-'),
                'receipt_no' => $booking->receipt_no ?? '-',
                'payment_plan' => $planDisplay,
                'package_amount' => $bookingAmount,
                'mora_guarantee' => $moraAmount,
                'total_paid' => $totalPaid,
                'balance' => $balance,
                'onelink' => $bOnelink,
                'card' => $bCard,
                'manual' => $bManual,
                'status' => $statusText,
            ];
        }

        $utilizedQuota = $verifiedCount;
        $remainingQuota = max(0, $totalQuota - $utilizedQuota);

        // Fallback if no booking persons registered yet
        if ($maleVerified == 0 && $femaleVerified == 0 && $totalRegistered > 0) {
            $maleVerified = $totalRegistered;
            $pakistaniCount = $totalRegistered;
        }

        // 4. Last 9 Days Trends
        $trendStartDate = Carbon::now()->subDays(8)->format('Y-m-d');

        $paymentTrends = Transaction::where('status', 'confirmed')
            ->whereDate('payment_date', '>=', $trendStartDate)
            ->when($isCompany && $authCompanyId, function ($q) use ($authCompanyId) {
                $q->where('company_id', $authCompanyId);
            })
            ->groupBy(DB::raw('DATE(payment_date)'))
            ->select(DB::raw('DATE(payment_date) as date_val'), DB::raw('SUM(amount) as total_amount'))
            ->pluck('total_amount', 'date_val');

        $memberTrends = Booking::whereDate('created_at', '>=', $trendStartDate)
            ->when($isCompany && $authCompanyId, function ($q) use ($authCompanyId) {
                $q->where('company_id', $authCompanyId);
            })
            ->groupBy(DB::raw('DATE(created_at)'))
            ->select(DB::raw('DATE(created_at) as date_val'), DB::raw('SUM(COALESCE(no_of_pax, 1)) as total_count'))
            ->pluck('total_count', 'date_val');

        $dates = [];
        $paymentTrendData = [];
        $memberTrendData = [];
        for ($i = 8; $i >= 0; $i--) {
            $d = Carbon::now()->subDays($i);
            $dateStr = $d->format('Y-m-d');
            $dates[] = $d->format('d M');
            $paymentTrendData[] = (float)($paymentTrends[$dateStr] ?? 0);
            $memberTrendData[] = (int)($memberTrends[$dateStr] ?? 0);
        }

        // 5. Packages by Category
        $categoryCounts = [
            'economy' => 0,
            'standard' => 0,
            'premium' => 0,
            'luxury' => 0,
        ];

        $packageQuery = Package::query()
            ->when($isCompany && $authCompanyId, function ($q) use ($authCompanyId) {
                $q->where('company_id', $authCompanyId);
            })
            ->get();

        foreach ($packageQuery as $pkg) {
            $cat = strtolower(trim($pkg->category ?? ''));
            if (str_contains($cat, 'econ') || str_contains($cat, 'sharing') || str_contains($cat, '3')) {
                $categoryCounts['economy']++;
            } elseif (str_contains($cat, 'stand') || str_contains($cat, 'quad') || str_contains($cat, '4')) {
                $categoryCounts['standard']++;
            } elseif (str_contains($cat, 'prem') || str_contains($cat, 'triple') || str_contains($cat, '5')) {
                $categoryCounts['premium']++;
            } elseif (str_contains($cat, 'lux') || str_contains($cat, 'exec') || str_contains($cat, 'vip') || str_contains($cat, 'double')) {
                $categoryCounts['luxury']++;
            } else {
                $categoryCounts['economy']++;
            }
        }

        foreach ($allBookings as $b) {
            if ($b->package) {
                $cat = strtolower(trim($b->package->category ?? ''));
                if (str_contains($cat, 'econ')) {
                    $categoryCounts['economy']++;
                } elseif (str_contains($cat, 'stand')) {
                    $categoryCounts['standard']++;
                } elseif (str_contains($cat, 'prem')) {
                    $categoryCounts['premium']++;
                } elseif (str_contains($cat, 'lux') || str_contains($cat, 'exec')) {
                    $categoryCounts['luxury']++;
                }
            }
        }

        $packagesByCategory = $categoryCounts;
        $paymentPlanCounts = $planCounts;

        // 6. Admin Munazzam Organizers Summary Table Data
        $organizersData = [];
        if (!$isCompany) {
            $allCompanies = Company::when($year, function ($q) use ($year) {
                $q->where(function ($sub) use ($year) {
                    $sub->where('company_year', $year)->orWhereNull('company_year');
                });
            })->orderBy('company_name')->get();
            $compBookingsMap = Booking::with(['transactions' => function ($q) {
                $q->where('status', 'confirmed');
            }])
                ->when($year, function ($q) use ($year) {
                    $q->where(function ($sub) use ($year) {
                        $sub->where('package_year', $year)->orWhereNull('package_year');
                    });
                })
                ->when($fromDate, function ($q) use ($fromDate) {
                    $q->whereDate('created_at', '>=', $fromDate);
                })
                ->when($toDate, function ($q) use ($toDate) {
                    $q->whereDate('created_at', '<=', $toDate);
                })
                ->get()
                ->groupBy('company_id');

            $compPackagesMap = Package::groupBy('company_id')
                ->select('company_id', DB::raw('COUNT(*) as count'))
                ->pluck('count', 'company_id');

            foreach ($allCompanies as $comp) {
                $cBookings = $compBookingsMap->get($comp->id, collect());
                $cQuota = (int)($comp->allocated_quota ?: ($comp->quota ?? 0));
                $cPackages = (int)($compPackagesMap[$comp->id] ?? 0);

                $cVerified = 0;
                $cPayments = 0;
                $cMora = 0;
                $cOnelink = 0;
                $cCard = 0;
                $cManual = 0;

                foreach ($cBookings as $cb) {
                    $pax = max(1, (int)($cb->no_of_pax ?? 1));
                    $bAmt = (float)($cb->total_amount ?? 0);
                    $dRec = (float)($cb->total_received ?? 0);
                    $tPaid = $dRec + (float)$cb->transactions->sum('amount');
                    $bal = $bAmt - $tPaid;

                    if ($bal <= 0 || in_array($cb->status, ['approved', 'confirmed'])) {
                        $cVerified += $pax;
                    }

                    $cPayments += $tPaid;
                    $cMora += ($bAmt * 0.05);

                    foreach ($cb->transactions as $ctx) {
                        $ctype = strtolower($ctx->payment_type ?? '');
                        $camt = (float)$ctx->amount;
                        if (str_contains($ctype, '1link') || str_contains($ctype, '1-link') || str_contains($ctype, 'psid') || str_contains($ctype, 'online')) {
                            $cOnelink += $camt;
                        } elseif (str_contains($ctype, 'card') || str_contains($ctype, 'credit') || str_contains($ctype, 'debit')) {
                            $cCard += $camt;
                        } else {
                            $cManual += $camt;
                        }
                    }
                    if ($dRec > 0) {
                        $cManual += $dRec;
                    }
                }

                $cUtil = $cQuota > 0 ? round(($cVerified / $cQuota) * 100, 2) : 0;

                $organizersData[] = [
                    'id' => $comp->id,
                    'munazzam_no' => $comp->company_code ?? ($comp->munazzam_no ?? $comp->id),
                    'company_name' => $comp->company_name ?? ($comp->name ?? 'Company #' . $comp->id),
                    'quota_allotted' => $cQuota,
                    'packages' => $cPackages,
                    'verified_quota' => $cVerified,
                    'utilization_percentage' => $cUtil,
                    'total_payments' => $cPayments,
                    'mora_guarantee' => $cMora,
                    'onelink' => $cOnelink,
                    'card' => $cCard,
                    'manual' => $cManual,
                ];
            }
        }

        // 7. Company Quotas Overview calculation (for interactive dropdown)
        $companyQuotasQuery = Company::query();
        if ($year) {
            $companyQuotasQuery->where(function ($q) use ($year) {
                $q->where('company_year', $year)->orWhereNull('company_year');
            });
        }
        if ($isCompany && $authCompanyId) {
            $companyQuotasQuery->where('id', $authCompanyId);
        }

        $companyQuotas = $companyQuotasQuery->orderBy('company_name')
            ->get()
            ->map(function ($comp) use ($year) {
                $bookingsQuery = Booking::where('company_id', $comp->id);
                if ($year) {
                    $bookingsQuery->where(function ($sub) use ($year) {
                        $sub->where('package_year', $year)->orWhereNull('package_year');
                    });
                }

                $activeBookings = (clone $bookingsQuery)->whereNotIn('status', ['rejected', 'cancelled']);
                $usedPaxCount = (int) (clone $activeBookings)->sum('no_of_pax');
                $usedBookingsCount = (int) (clone $activeBookings)->count();
                $totalAmount = (float) (clone $bookingsQuery)->sum('total_amount');
                $totalReceived = (float) (clone $bookingsQuery)->sum('total_received');
                $balance = max(0, $totalAmount - $totalReceived);

                $compTotalQuota = (int) ($comp->allocated_quota ?: (($comp->quota ?? 0) + $usedPaxCount));
                $remainingQuota = max(0, $compTotalQuota - $usedPaxCount);

                return [
                    'id' => $comp->id,
                    'name' => $comp->company_name ?? ($comp->name ?? 'Company #' . $comp->id),
                    'code' => $comp->company_code ?? 'N/A',
                    'total_quota' => $compTotalQuota,
                    'total_amount' => $totalAmount,
                    'total_received' => $totalReceived,
                    'balance' => $balance,
                    'used_pax' => (int) $usedPaxCount,
                    'used_bookings' => (int) $usedBookingsCount,
                    'remaining_quota' => $remainingQuota,
                    'usage_percentage' => $compTotalQuota > 0 ? round(($usedPaxCount / $compTotalQuota) * 100) : 0,
                ];
            });

        // 8. Retain all legacy ERP metrics
        $now = Carbon::now();
        $weekAgo = Carbon::now()->subDays(7);
        $lastWeekStart = Carbon::now()->subDays(14);
        $lastWeekEnd = Carbon::now()->subDays(7);

        $totalUsers = User::count();
        $usersThisWeek = User::where('created_at', '>=', $weekAgo)->count();
        $usersLastWeek = User::whereBetween('created_at', [$lastWeekStart, $lastWeekEnd])->count();
        $usersTrend = $usersLastWeek > 0 ? round((($usersThisWeek - $usersLastWeek) / $usersLastWeek) * 100, 1) : 0;

        $totalBookings = $allBookings->count();
        $bookingsThisWeek = $baseQuery()->where('created_at', '>=', $weekAgo)->count();
        $bookingsLastWeek = $baseQuery()->whereBetween('created_at', [$lastWeekStart, $lastWeekEnd])->count();
        $bookingsTrend = $bookingsLastWeek > 0 ? round((($bookingsThisWeek - $bookingsLastWeek) / $bookingsLastWeek) * 100, 1) : 0;

        $totalCompanies = Company::count();
        $companiesThisWeek = Company::where('created_at', '>=', $weekAgo)->count();
        $companiesLastWeek = Company::whereBetween('created_at', [$lastWeekStart, $lastWeekEnd])->count();
        $companiesTrend = $companiesLastWeek > 0 ? round((($companiesThisWeek - $companiesLastWeek) / $companiesLastWeek) * 100, 1) : 0;

        $totalRevenue = $allBookings->sum('total_amount');
        $revenueThisWeek = $baseQuery()->where('created_at', '>=', $weekAgo)->sum('total_amount');
        $revenueLastWeek = $baseQuery()->whereBetween('created_at', [$lastWeekStart, $lastWeekEnd])->sum('total_amount');
        $revenueTrend = $revenueLastWeek > 0 ? round((($revenueThisWeek - $revenueLastWeek) / $revenueLastWeek) * 100, 1) : 0;

        $expQuery = function () use ($package, $year) {
            $q = ExpenseTransaction::where('year', $year);
            if ($package !== 'all') {
                $q->where('hajj_umrah', $package);
            }
            return $q;
        };
        $totalExpensesPkr = $expQuery()->where('currency', 'PKR')->sum('amount');
        $totalExpensesSar = $expQuery()->where('currency', 'SAR')->sum('amount');
        $totalExpensesSarInPkr = $expQuery()->where('currency', 'SAR')->selectRaw('SUM(amount * exchange_rate) as total')->value('total') ?? 0;
        $totalExpenses = $totalExpensesPkr + $totalExpensesSarInPkr;
        $expensesThisWeek = $expQuery()->where('date', '>=', $weekAgo->toDateString())->sum('amount');
        $expensesLastWeek = $expQuery()->whereBetween('date', [$lastWeekStart->toDateString(), $lastWeekEnd->toDateString()])->sum('amount');
        $expensesTrend = $expensesLastWeek > 0 ? round((($expensesThisWeek - $expensesLastWeek) / $expensesLastWeek) * 100, 1) : 0;

        $recentBookings = $baseQuery()->with(['client', 'company'])->latest()->take(10)->get();
        $monthlyData = $this->monthlyBookings($year, $package);

        $flightsThisMonth = $baseQuery()->whereMonth('created_at', $now->month)->where('flight_charges', '>', 0)->count();
        $hotelsThisMonth = $baseQuery()->whereMonth('created_at', $now->month)->whereHas('hotels')->count();
        $visasApproved = $baseQuery()->where('visa_charges', '>', 0)->count();

        $totalReceived = $totalCollection;
        $receivedTrend = 0;
        $profit = $totalRevenue - $totalExpenses;
        $isProfit = $profit >= 0;

        $pendingBookings = $baseQuery()->where(function ($q) {
            $q->where('status', 'pending')->orWhereNull('status');
        })->count();
        $submittedBookings = $baseQuery()->where('status', 'submitted')->count();
        $approvedBookings = $baseQuery()->whereIn('status', ['approved', 'confirmed'])->count();
        $rejectedBookings = $baseQuery()->whereIn('status', ['rejected', 'cancelled'])->count();

        return view('dashboard', compact(
            'package',
            'year',
            'availableYears',
            'fromDate',
            'toDate',
            'user',
            'isCompany',
            'authCompany',

            'totalQuota',
            'utilizedQuota',
            'verifiedCount',
            'remainingQuota',
            'activePackages',
            'totalRegistered',
            'totalCollection',
            'oneLinkCollection',
            'cardCollection',
            'manualCollection',
            'totalMoraGuarantee',
            'dates',
            'paymentTrendData',
            'memberTrendData',
            'maleVerified',
            'femaleVerified',
            'pakistaniCount',
            'overseasCount',
            'organizersData',
            'clientsData',
            'packagesByCategory',
            'paymentPlanCounts',

            // Legacy variables
            'totalUsers',
            'usersTrend',
            'totalExpenses',
            'expensesTrend',
            'totalExpensesPkr',
            'totalExpensesSar',
            'totalExpensesSarInPkr',
            'totalBookings',
            'bookingsTrend',
            'pendingBookings',
            'submittedBookings',
            'approvedBookings',
            'rejectedBookings',
            'totalCompanies',
            'companiesTrend',
            'companyQuotas',
            'totalRevenue',
            'revenueTrend',
            'recentBookings',
            'monthlyData',
            'flightsThisMonth',
            'hotelsThisMonth',
            'visasApproved',
            'totalReceived',
            'receivedTrend',
            'profit',
            'isProfit'
        ));
    }

    private function monthlyBookings(int $year, string $packageType): array
    {
        $q = Booking::selectRaw('MONTH(created_at) as month, COUNT(*) as total');
        if ($year) {
            $q->where(function ($sub) use ($year) {
                $sub->where('package_year', $year)->orWhereNull('package_year');
            });
        }
        if ($packageType !== 'all') {
            $q->where('package_type', $packageType);
        }
        if (isCompanyUser()) {
            $q->where('company_id', getAuthCompanyId());
        }

        $rows = $q->groupBy('month')->pluck('total', 'month');

        return collect(range(1, 12))
            ->map(fn($m) => $rows[$m] ?? 0)
            ->values()
            ->toArray();
    }
}

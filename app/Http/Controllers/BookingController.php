<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Client;
use App\Models\Company;
use App\Models\Package;
use App\Models\Transaction;
use App\Mail\BookingCreatedAdminMail;
use App\Mail\BookingApprovedCompanyMail;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        // Auto backfill booking_number only if any records are missing it (quick check)
        if (Booking::whereNull('booking_number')->exists()) {
            $missingNumberBookings = Booking::whereNull('booking_number')->get();
            foreach ($missingNumberBookings as $b) {
                $b->update(['booking_number' => 'BK-' . ($b->package_year ?? date('Y')) . '-' . str_pad($b->id, 5, '0', STR_PAD_LEFT)]);
            }
        }

        // Server-Side DataTables AJAX handler
        if ($request->ajax() || $request->has('draw') || $request->wantsJson()) {
            $baseQuery = Booking::query();

            if (isCompanyUser()) {
                $baseQuery->where('company_id', getAuthCompanyId());
            }

            if ($request->filled('company_id') && $request->company_id !== 'all') {
                $baseQuery->where('company_id', $request->company_id);
            }

            if ($request->filled('package_type') && $request->package_type !== 'all') {
                $baseQuery->where('package_type', $request->package_type);
            }

            if ($request->filled('package_year') && $request->package_year !== 'all') {
                $baseQuery->where(function ($q) use ($request) {
                    $q->where('package_year', $request->package_year)
                      ->orWhereNull('package_year');
                });
            }

            $status = $request->get('status', 'all');
            if ($request->filled('status') && $status !== 'all') {
                if ($status === 'pending') {
                    $baseQuery->where(function ($q) {
                        $q->where('status', 'pending')
                          ->orWhereNull('status');
                    })->where('is_first_approved', 0)
                      ->where('is_final_approved', 0);
                } elseif (in_array($status, ['first_approved', 'first_approval', '1st_approved'])) {
                    $baseQuery->where(function ($q) {
                        $q->where('status', 'first_approved')
                          ->orWhere(function ($sub) {
                              $sub->where('is_first_approved', 1)
                                  ->where('is_final_approved', 0)
                                  ->whereNotIn('status', ['rejected', 'cancelled']);
                          });
                    });
                } elseif ($status === 'approved') {
                    $baseQuery->where(function ($q) {
                        $q->where('is_final_approved', 1)
                          ->orWhereIn('status', ['approved', 'confirmed']);
                    });
                } elseif ($status === 'rejected') {
                    $baseQuery->where('status', 'rejected');
                } elseif ($status === 'cancelled') {
                    $baseQuery->where('status', 'cancelled');
                } else {
                    $baseQuery->where('status', $status);
                }
            }

            $recordsTotal = (clone $baseQuery)->count();
            $query = clone $baseQuery;

            // Search Filter
            $searchValue = trim($request->input('search.value', ''));
            if ($searchValue !== '') {
                $cleanCnic = str_replace('-', '', $searchValue);
                $query->where(function ($q) use ($searchValue, $cleanCnic) {
                    $q->where('booking_number', 'like', "%{$searchValue}%")
                      ->orWhere('passport_number', 'like', "%{$searchValue}%")
                      ->orWhere('cnic', 'like', "%{$searchValue}%")
                      ->orWhere('cnic', 'like', "%{$cleanCnic}%")
                      ->orWhere('status', 'like', "%{$searchValue}%")
                      ->orWhereHas('persons', function ($pq) use ($searchValue, $cleanCnic) {
                          $pq->where('full_name', 'like', "%{$searchValue}%")
                             ->orWhere('given_name', 'like', "%{$searchValue}%")
                             ->orWhere('surname', 'like', "%{$searchValue}%")
                             ->orWhere('passport_number', 'like', "%{$searchValue}%")
                             ->orWhere('cnic', 'like', "%{$searchValue}%")
                             ->orWhere('cnic', 'like', "%{$cleanCnic}%");
                      })
                      ->orWhereHas('company', function ($cq) use ($searchValue) {
                          $cq->where('company_name', 'like', "%{$searchValue}%")
                             ->orWhere('company_code', 'like', "%{$searchValue}%");
                      })
                      ->orWhereHas('client', function ($clq) use ($searchValue, $cleanCnic) {
                          $clq->where('name', 'like', "%{$searchValue}%")
                              ->orWhere('cnic', 'like', "%{$searchValue}%")
                              ->orWhere('cnic', 'like', "%{$cleanCnic}%");
                      })
                      ->orWhereHas('package', function ($pkgQ) use ($searchValue) {
                          $pkgQ->where('name', 'like', "%{$searchValue}%")
                               ->orWhere('code', 'like', "%{$searchValue}%");
                      });
                });
            }

            // Individual Column Searches
            $colSearches = [];
            if ($request->has('columns') && is_array($request->input('columns'))) {
                foreach ($request->input('columns') as $col) {
                    $name = $col['data'] ?? '';
                    $val = trim($col['search']['value'] ?? '');
                    if ($val !== '' && $name !== '') {
                        $colSearches[$name] = $val;
                    }
                }
            }

            // Fallback / explicit params (col_*)
            $explicitMap = [
                'booking_number'  => 'col_booking_number',
                'status'          => 'col_status',
                'passenger'       => 'col_passenger',
                'company'         => 'col_company',
                'cnic'            => 'col_cnic',
                'passport'        => 'col_passport',
                'package_name'    => 'col_package_name',
                'package_code'    => 'col_package_code',
                'total_amount'    => 'col_total_amount',
                'received_amount' => 'col_received_amount',
                'balance_amount'  => 'col_balance_amount',
            ];
            foreach ($explicitMap as $colKey => $paramKey) {
                if (!isset($colSearches[$colKey]) && $request->filled($paramKey)) {
                    $colSearches[$colKey] = trim($request->input($paramKey));
                }
            }

            if (!empty($colSearches)) {
                if (isset($colSearches['booking_number'])) {
                    $bVal = $colSearches['booking_number'];
                    $query->where('booking_number', 'like', "%{$bVal}%");
                }

                if (isset($colSearches['status'])) {
                    $sVal = strtolower($colSearches['status']);
                    if ($sVal === 'pending') {
                        $query->where(function ($q) {
                            $q->where('status', 'pending')->orWhereNull('status');
                        })->where('is_first_approved', 0)->where('is_final_approved', 0);
                    } elseif (in_array($sVal, ['first_approved', 'first_approval', '1st_approved', '1st approval', '1st approved'])) {
                        $query->where(function ($q) {
                            $q->where('status', 'first_approved')
                              ->orWhere(function ($sub) {
                                  $sub->where('is_first_approved', 1)
                                      ->where('is_final_approved', 0)
                                      ->whereNotIn('status', ['rejected', 'cancelled']);
                              });
                        });
                    } elseif (in_array($sVal, ['approved', 'confirmed'])) {
                        $query->where(function ($q) {
                            $q->where('is_final_approved', 1)
                              ->orWhereIn('status', ['approved', 'confirmed']);
                        });
                    } elseif ($sVal === 'rejected') {
                        $query->where('status', 'rejected');
                    } elseif ($sVal === 'cancelled') {
                        $query->where('status', 'cancelled');
                    } else {
                        $query->where('status', 'like', "%{$sVal}%");
                    }
                }

                if (isset($colSearches['passenger'])) {
                    $pVal = $colSearches['passenger'];
                    $query->where(function ($q) use ($pVal) {
                        $q->whereHas('persons', function ($pq) use ($pVal) {
                            $pq->where('full_name', 'like', "%{$pVal}%")
                               ->orWhere('given_name', 'like', "%{$pVal}%")
                               ->orWhere('surname', 'like', "%{$pVal}%");
                        })
                        ->orWhereHas('client', function ($clq) use ($pVal) {
                            $clq->where('name', 'like', "%{$pVal}%");
                        })
                        ->orWhere('given_name', 'like', "%{$pVal}%")
                        ->orWhere('sur_name', 'like', "%{$pVal}%");
                    });
                }

                if (isset($colSearches['company'])) {
                    $cVal = $colSearches['company'];
                    $query->where(function ($q) use ($cVal) {
                        $q->whereHas('company', function ($cq) use ($cVal) {
                            $cq->where('company_name', 'like', "%{$cVal}%")
                               ->orWhere('company_code', 'like', "%{$cVal}%");
                        })
                        ->orWhereHas('client', function ($clq) use ($cVal) {
                            $clq->where('name', 'like', "%{$cVal}%")
                               ->orWhere('company_name', 'like', "%{$cVal}%");
                        });
                    });
                }

                if (isset($colSearches['cnic'])) {
                    $cnicVal = $colSearches['cnic'];
                    $cleanCnicVal = str_replace('-', '', $cnicVal);
                    $query->where(function ($q) use ($cnicVal, $cleanCnicVal) {
                        $q->where('cnic', 'like', "%{$cnicVal}%")
                          ->orWhere('cnic', 'like', "%{$cleanCnicVal}%")
                          ->orWhereHas('persons', function ($pq) use ($cnicVal, $cleanCnicVal) {
                              $pq->where('cnic', 'like', "%{$cnicVal}%")
                                 ->orWhere('cnic', 'like', "%{$cleanCnicVal}%");
                          })
                          ->orWhereHas('client', function ($clq) use ($cnicVal, $cleanCnicVal) {
                              $clq->where('cnic', 'like', "%{$cnicVal}%")
                                 ->orWhere('cnic', 'like', "%{$cleanCnicVal}%");
                          });
                    });
                }

                if (isset($colSearches['passport']) || isset($colSearches['passport_number'])) {
                    $passVal = $colSearches['passport'] ?? $colSearches['passport_number'];
                    $query->where(function ($q) use ($passVal) {
                        $q->where('passport_number', 'like', "%{$passVal}%")
                          ->orWhereHas('persons', function ($pq) use ($passVal) {
                              $pq->where('passport_number', 'like', "%{$passVal}%");
                          });
                    });
                }

                if (isset($colSearches['package_name'])) {
                    $pkgVal = $colSearches['package_name'];
                    $query->where(function ($q) use ($pkgVal) {
                        $q->where('package_name', 'like', "%{$pkgVal}%")
                          ->orWhereHas('package', function ($pkgQ) use ($pkgVal) {
                              $pkgQ->where('name', 'like', "%{$pkgVal}%");
                          });
                    });
                }

                if (isset($colSearches['package_code'])) {
                    $codeVal = $colSearches['package_code'];
                    $query->whereHas('package', function ($pkgQ) use ($codeVal) {
                        $pkgQ->where('code', 'like', "%{$codeVal}%");
                    });
                }

                if (isset($colSearches['total_amount'])) {
                    $cleanVal = preg_replace('/[^0-9.]/', '', $colSearches['total_amount']);
                    if ($cleanVal !== '') {
                        $query->where('total_amount', 'like', "%{$cleanVal}%");
                    }
                }

                if (isset($colSearches['received_amount']) || isset($colSearches['total_received'])) {
                    $cleanVal = preg_replace('/[^0-9.]/', '', $colSearches['received_amount'] ?? $colSearches['total_received']);
                    if ($cleanVal !== '') {
                        $query->where(function ($q) use ($cleanVal) {
                            $q->where('total_received', 'like', "%{$cleanVal}%")
                              ->orWhereHas('transactions', function ($tq) use ($cleanVal) {
                                  $tq->where('amount', 'like', "%{$cleanVal}%");
                              });
                        });
                    }
                }

                if (isset($colSearches['balance_amount']) || isset($colSearches['balance'])) {
                    $cleanVal = preg_replace('/[^0-9.]/', '', $colSearches['balance_amount'] ?? $colSearches['balance']);
                    if ($cleanVal !== '') {
                        $query->where('balance', 'like', "%{$cleanVal}%");
                    }
                }
            }

            $recordsFiltered = (clone $query)->count();

            // Ordering
            $columnsMap = [
                0 => null,
                1 => 'id',
                2 => 'booking_number',
                3 => 'status',
                4 => null,
                5 => 'company_id',
                6 => 'cnic',
                7 => 'passport_number',
                8 => 'package_name',
                9 => null,
                10 => 'total_amount',
                11 => 'total_received',
                12 => 'balance',
                13 => null,
            ];
            $orderColIdx = $request->input('order.0.column');
            $orderDir = strtolower($request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
            if (isset($columnsMap[$orderColIdx]) && $columnsMap[$orderColIdx]) {
                $query->orderBy($columnsMap[$orderColIdx], $orderDir);
            } else {
                $query->latest('id');
            }

            $start = max(0, intval($request->input('start', 0)));
            $length = intval($request->input('length', 10));
            if ($length < 1) $length = 10;
            if ($length > 100) $length = 100;

            $bookings = $query->with(['client', 'company', 'transactions', 'package', 'persons'])
                ->offset($start)
                ->limit($length)
                ->get();

            $data = [];
            foreach ($bookings as $idx => $booking) {
                $firstPax = $booking->persons ? $booking->persons->first() : null;
                $paxName = $firstPax ? ($firstPax->full_name ?: trim(($firstPax->given_name ?? '') . ' ' . ($firstPax->surname ?? ''))) : ($booking->client->name ?? $booking->given_name ?? '—');
                $rawCnic = $firstPax?->cnic ?? ($booking->cnic ?? ($booking->client->cnic ?? null));
                $paxCnic = $rawCnic ? formatCnic($rawCnic) : '—';
                $paxPassport = $firstPax?->passport_number ?? ($booking->passport_number ?? null);
                $totalPaxCount = $booking->no_of_pax ?? ($booking->persons ? $booking->persons->count() : 1);

                // Financials
                $txns = $booking->transactions;
                $hasTxns = $txns && $txns->isNotEmpty();
                $totalReceived = $hasTxns ? (float) $txns->where('status', 'confirmed')->sum('amount') : (float) ($booking->total_received ?? 0);
                if ($hasTxns && $totalReceived == 0 && !$booking->is_final_approved) {
                    $totalReceived = (float) $txns->sum('amount');
                }
                $displayBalance = max(0, (float) $booking->total_amount - $totalReceived);

                // Checkbox
                $checkboxHtml = '<input type="checkbox" class="form-check-input booking-select-cb" value="' . $booking->id . '" onchange="onBookingSelectChange(this)">';

                // Booking Number
                $bNum = e($booking->booking_number ?? ('BK-' . $booking->id));
                $bookingNoHtml = '<a href="' . route('booking.show', $booking->id) . '" target="_blank" class="fw-bold text-primary">' . $bNum . '</a>';
                if ($totalPaxCount) {
                    $bookingNoHtml .= '<br><small class="text-muted">' . $totalPaxCount . ' Pax</small>';
                }

                // Status Badge
                if ($booking->status === 'rejected') {
                    $statusHtml = '<span class="badge bg-danger text-white px-2 py-1 fs-11"><i class="mdi mdi-close-circle me-1"></i> Rejected</span>';
                } elseif ($booking->status === 'cancelled') {
                    $statusHtml = '<span class="badge bg-secondary text-white px-2 py-1 fs-11"><i class="mdi mdi-cancel me-1"></i> Cancelled</span>';
                } elseif ($booking->is_final_approved || in_array($booking->status, ['approved', 'confirmed'])) {
                    $statusHtml = '<span class="badge bg-success text-white px-2 py-1 fs-11" title="Approved Booking"><i class="mdi mdi-check-decagram me-1"></i> Approved</span>';
                } elseif ($booking->is_first_approved || $booking->status === 'first_approved') {
                    $statusHtml = '<span class="badge bg-info text-white px-2 py-1 fs-11" title="1st Approved"><i class="mdi mdi-check me-1"></i> 1st Approved</span>';
                } elseif ($booking->status === 'submitted') {
                    $statusHtml = '<span class="badge bg-primary text-white px-2 py-1 fs-11"><i class="mdi mdi-send me-1"></i> Submitted</span>';
                } else {
                    $statusHtml = '<span class="badge bg-warning text-dark px-2 py-1 fs-11"><i class="mdi mdi-clock-outline me-1"></i> Pending</span>';
                }

                // Passenger
                $compName = $booking->company ? ($booking->company->company_name ?? $booking->company->name) : ($booking->client->name ?? null);
                $passengerHtml = '<span class="fw-semibold text-dark d-block">' . e($paxName) . '</span>';
                if ($totalPaxCount > 1) {
                    $passengerHtml .= '<span class="badge bg-soft-primary text-primary fs-10 me-1">+' . ($totalPaxCount - 1) . ' More Pax</span>';
                }
                if ($compName) {
                    $passengerHtml .= '<div class="text-muted fs-11 mt-1"><i class="mdi mdi-office-building me-1 text-success"></i>' . e($compName) . '</div>';
                }

                // Passport
                if ($paxPassport && $paxPassport !== '—') {
                    $passportHtml = '<span class="badge bg-soft-dark text-dark fs-11">' . e($paxPassport) . '</span>';
                } else {
                    $passportHtml = '<span class="text-muted fs-12">—</span>';
                }

                // Company / Client
                if ($booking->company) {
                    $companyHtml = '<span class="badge bg-soft-success text-success fs-12 fw-semibold"><i class="mdi mdi-office-building me-1"></i>' . e($booking->company->company_name ?? $booking->company->name) . '</span>';
                } elseif ($booking->client) {
                    $companyHtml = '<span class="badge bg-soft-info text-info fs-12 fw-semibold"><i class="mdi mdi-account me-1"></i>Client: ' . e($booking->client->name) . '</span>';
                } else {
                    $companyHtml = '<span class="badge bg-soft-secondary text-secondary fs-12"><i class="mdi mdi-shield-account me-1"></i>Admin Direct</span>';
                }

                // Package
                $pkgNameHtml = '<span class="fw-semibold text-dark">' . e(ucfirst($booking->package->name ?? ($booking->package_name ?? 'Custom Package'))) . '</span>';
                $pkgCodeHtml = '<span class="badge bg-primary fs-11">' . e(ucfirst($booking->package->code ?? 'STD')) . '</span>';

                // Amounts
                $totalAmtHtml = 'PKR ' . number_format($booking->total_amount);
                $receivedAmtHtml = 'PKR ' . number_format($totalReceived);
                $balColor = $displayBalance > 0 ? 'text-danger' : 'text-success';
                $balanceAmtHtml = '<span class="fw-bold ' . $balColor . '">PKR ' . number_format($displayBalance) . '</span>';

                // Actions
                $actions = '<div class="d-flex gap-1 align-items-center">';

                if (isCompanyUser() || (auth('web')->check() && auth('web')->user()->can('booking_show'))) {
                    $actions .= '<a href="' . route('booking.show', $booking->id) . '" target="_blank" class="btn btn-sm btn-outline-primary" title="View Details"><i class="mdi mdi-eye"></i></a>';
                }

                $actions .= '<button type="button" onclick="exportSingleBookingExcel(' . $booking->id . ')" class="btn btn-sm btn-outline-success" title="Download Excel for this Booking"><i class="mdi mdi-file-excel"></i></button>';

                $actions .= '<a href="' . route('booking.pdf', $booking->id) . '" target="_blank" class="btn btn-sm btn-outline-danger" title="Download Application Form (PDF)"><i class="mdi mdi-file-pdf-box"></i></a>';

                $actions .= '<a href="' . route('booking.voucher', $booking->id) . '" target="_blank" class="btn btn-sm btn-outline-warning" title="Hotel Voucher"><i class="mdi mdi-file-document-outline"></i></a>';

                $actions .= '<a href="' . route('booking.download-zip', $booking->id) . '" class="btn btn-sm btn-outline-info" title="Download Documents (ZIP)"><i class="mdi mdi-download"></i></a>';

                if ($booking->canBeEdited()) {
                    $actions .= '<a href="' . route('booking.edit', $booking->id) . '" class="btn btn-sm btn-outline-success" title="Edit Booking"><i class="mdi mdi-pencil"></i></a>';
                }

                if (isCompanyUser() || (auth('web')->check() && (auth('web')->user()->isAdmin() || auth('web')->user()->canApproveOrManage() || auth('web')->user()->can('booking_edit') || auth('web')->user()->can('booking_show')))) {
                    $actions .= '<a href="' . route('booking.edit-details', $booking->id) . '" class="btn btn-sm btn-outline-primary" title="Edit Pilgrim & Service Details"><i class="mdi mdi-account-edit"></i></a>';
                }

                if ($booking->isFinalApproved() && (isCompanyUser() || (auth('web')->check() && auth('web')->user()->can('client_Transactions_create')))) {
                    $actions .= '<a href="' . route('transaction.create', ['booking_id' => $booking->id]) . '" class="btn btn-sm btn-outline-success" title="Add Payment / Transaction"><i class="mdi mdi-cash-plus"></i></a>';
                }

                if (isCompanyUser() || (auth('web')->check() && auth('web')->user()->can('booking_trash'))) {
                    $actions .= '<form action="' . route('booking.delete', $booking->id) . '" method="POST" onsubmit="return confirm(\'Move to trash?\')" style="display:inline-block;">'
                        . csrf_field()
                        . method_field('DELETE')
                        . '<button type="submit" class="btn btn-sm btn-outline-danger" title="Move to Trash"><i class="mdi mdi-delete"></i></button>'
                        . '</form>';
                }

                $actions .= '</div>';

                $data[] = [
                    'checkbox'        => $checkboxHtml,
                    'index'           => $start + $idx + 1,
                    'booking_number'  => $bookingNoHtml,
                    'status'          => $statusHtml,
                    'passenger'       => $passengerHtml,
                    'company'         => $companyHtml,
                    'cnic'            => $paxCnic,
                    'passport'        => $passportHtml,
                    'package_name'    => $pkgNameHtml,
                    'package_code'    => $pkgCodeHtml,
                    'total_amount'    => $totalAmtHtml,
                    'received_amount' => $receivedAmtHtml,
                    'balance_amount'  => $balanceAmtHtml,
                    'action'          => $actions,
                ];
            }

            return response()->json([
                'draw'            => intval($request->input('draw', 1)),
                'recordsTotal'    => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
                'data'            => $data,
            ]);
        }

        // Fast page load (Zero heavy model queries on page load)
        $trashCount = isCompanyUser()
            ? Booking::onlyTrashed()->where('company_id', getAuthCompanyId())->count()
            : Booking::onlyTrashed()->count();

        $selectedPackageType = $request->get('package_type', 'all');
        $selectedYear = $request->get('package_year', 'all');
        $selectedStatus = $request->get('status', 'all');
        $selectedCompanyId = $request->get('company_id', 'all');

        $companies = isCompanyUser()
            ? Company::where('id', getAuthCompanyId())->get(['id', 'company_name'])
            : Company::orderBy('company_name')->get(['id', 'company_name']);

        return view('booking.index', compact(
            'trashCount',
            'selectedPackageType',
            'selectedYear',
            'selectedStatus',
            'selectedCompanyId',
            'companies'
        ));
    }

    public function exportData(Request $request)
    {
        $query = Booking::with(['client', 'company', 'transactions', 'package', 'persons']);

        if (isCompanyUser()) {
            $query->where('company_id', getAuthCompanyId());
        }

        if ($request->filled('ids')) {
            $ids = is_array($request->ids) ? $request->ids : explode(',', $request->ids);
            $ids = array_filter(array_map('intval', $ids));
            if (!empty($ids)) {
                $query->whereIn('id', $ids);
            }
        } else {
            if ($request->filled('company_id') && $request->company_id !== 'all') {
                $query->where('company_id', $request->company_id);
            }

            if ($request->filled('package_type') && $request->package_type !== 'all') {
                $query->where('package_type', $request->package_type);
            }

            if ($request->filled('package_year') && $request->package_year !== 'all') {
                $query->where(function ($q) use ($request) {
                    $q->where('package_year', $request->package_year)
                      ->orWhereNull('package_year');
                });
            }

            $status = $request->get('status', 'all');
            if ($request->filled('status') && $status !== 'all') {
                if ($status === 'pending') {
                    $query->where(function ($q) {
                        $q->where('status', 'pending')
                          ->orWhereNull('status');
                    })->where('is_first_approved', 0)
                      ->where('is_final_approved', 0);
                } elseif (in_array($status, ['first_approved', 'first_approval', '1st_approved'])) {
                    $query->where(function ($q) {
                        $q->where('status', 'first_approved')
                          ->orWhere(function ($sub) {
                              $sub->where('is_first_approved', 1)
                                  ->where('is_final_approved', 0)
                                  ->whereNotIn('status', ['rejected', 'cancelled']);
                          });
                    });
                } elseif ($status === 'approved') {
                    $query->where(function ($q) {
                        $q->where('is_final_approved', 1)
                          ->orWhereIn('status', ['approved', 'confirmed']);
                    });
                } elseif ($status === 'rejected') {
                    $query->where('status', 'rejected');
                } elseif ($status === 'cancelled') {
                    $query->where('status', 'cancelled');
                } else {
                    $query->where('status', $status);
                }
            }
        }

        $bookings = $query->latest('id')->get();

        $exportBookingsData = $bookings->map(function ($b) {
            $firstPax = $b->persons ? $b->persons->first() : null;
            $mainPaxName = $firstPax ? ($firstPax->full_name ?: trim(($firstPax->given_name ?? '') . ' ' . ($firstPax->surname ?? ''))) : ($b->client->name ?? $b->given_name ?? '—');
            $rawMainCnic = $firstPax?->cnic ?? ($b->cnic ?? ($b->client->cnic ?? null));
            $mainPaxCnic = $rawMainCnic ? formatCnic($rawMainCnic) : '—';
            $mainPaxPassport = $firstPax?->passport_number ?? ($b->passport_number ?? '—');
            $totalPaxCount = $b->no_of_pax ?? ($b->persons ? $b->persons->count() : 1);

            $txns = $b->transactions;
            $hasTxns = $txns && $txns->isNotEmpty();
            $totalReceived = $hasTxns ? (float) $txns->where('status', 'confirmed')->sum('amount') : (float) ($b->total_received ?? 0);
            if ($hasTxns && $totalReceived == 0 && !$b->is_final_approved) {
                $totalReceived = (float) $txns->sum('amount');
            }
            $balance = max(0, (float) $b->total_amount - $totalReceived);

            $statusLabel = 'Pending';
            if (in_array($b->status, ['rejected', 'cancelled'])) {
                $statusLabel = ucfirst($b->status);
            } elseif ($b->is_final_approved || in_array($b->status, ['approved', 'confirmed'])) {
                $statusLabel = 'Approved';
            } elseif ($b->is_first_approved || $b->status === 'first_approved') {
                $statusLabel = '1st Approved';
            } elseif ($b->status === 'submitted') {
                $statusLabel = 'Submitted';
            }

            $companyOrClient = 'Admin Direct';
            if ($b->company) {
                $companyOrClient = $b->company->company_name ?? $b->company->name;
            } elseif ($b->client) {
                $companyOrClient = 'Client: ' . $b->client->name;
            }

            $pilgrimsList = [];
            if ($b->persons && $b->persons->count() > 0) {
                foreach ($b->persons as $idx => $p) {
                    $pilgrimsList[] = [
                        'index' => $idx + 1,
                        'name' => $p->full_name ?: trim(($p->given_name ?? '') . ' ' . ($p->surname ?? '')),
                        'father_name' => $p->father_name ?? '—',
                        'gender' => $p->gender ?? '—',
                        'dob' => $p->dob ?? '—',
                        'cnic' => ($p->cnic ? formatCnic($p->cnic) : '—'),
                        'passport' => $p->passport_number ?? '—',
                        'passport_expiry' => $p->passport_expiry_date ?? '—',
                        'phone' => $p->phone ?? ($p->whatsapp_number ?? '—'),
                        'nominee_name' => $p->nominee_name ?? '—',
                        'nominee_mobile' => $p->nominee_mobile ?? '—',
                        'city' => $p->city ?? '—',
                        'blood_group' => $p->blood_group ?? '—',
                    ];
                }
            } else {
                $pilgrimsList[] = [
                    'index' => 1,
                    'name' => $mainPaxName,
                    'father_name' => '—',
                    'gender' => '—',
                    'dob' => '—',
                    'cnic' => $mainPaxCnic,
                    'passport' => $mainPaxPassport,
                    'passport_expiry' => '—',
                    'phone' => $b->phone ?? '—',
                    'nominee_name' => $b->nominee_name ?? '—',
                    'nominee_mobile' => $b->nominee_mobile ?? '—',
                    'city' => '—',
                    'blood_group' => '—',
                ];
            }

            return [
                'id' => (int) $b->id,
                'booking_number' => $b->booking_number ?? ('BK-' . $b->id),
                'date' => $b->created_at ? $b->created_at->format('d M, Y') : '—',
                'status' => $statusLabel,
                'company_or_client' => $companyOrClient,
                'package_name' => ucfirst($b->package->name ?? ($b->package_name ?? 'Custom Package')),
                'package_code' => ucfirst($b->package->code ?? 'STD'),
                'package_type' => ucfirst($b->package_type ?? 'Hajj'),
                'package_year' => $b->package_year ?? date('Y'),
                'total_pax' => (int) $totalPaxCount,
                'main_pax_name' => $mainPaxName,
                'main_pax_cnic' => $mainPaxCnic,
                'main_pax_passport' => $mainPaxPassport,
                'total_amount' => (float) $b->total_amount,
                'received_amount' => (float) $totalReceived,
                'balance_amount' => (float) $balance,
                'discount' => (float) ($b->discount ?? 0),
                'discount_reason' => $b->discount_reason ?? '',
                'pilgrims' => $pilgrimsList,
            ];
        })->values()->all();

        return response()->json($exportBookingsData);
    }

    public function create()
    {
        $clients   = Client::where('status', 'active')->get();
        $companies = isCompanyUser() ? collect([getAuthCompany()])->filter() : Company::all();
        $packageQuery = Package::with(['accommodations.hotel', 'transports', 'transportFlights', 'transportTrains', 'companies'])->latest();
        if (isCompanyUser()) {
            $companyId = getAuthCompanyId();
            $packageQuery->where(function($q) use ($companyId) {
                $q->where('company_id', $companyId)
                  ->orWhereHas('companies', function($cq) use ($companyId) {
                      $cq->where('companies.id', $companyId);
                  })
                  ->orWhere(function($sub) {
                      $sub->whereNull('company_id')
                          ->whereDoesntHave('companies');
                  });
            });
        }
        $packages  = $packageQuery->get();
        $years     = [date('Y'), date('Y') + 1, date('Y') + 2];

        return view('booking.create', compact('clients', 'companies', 'packages', 'years'));
    }

    public static function normalizePaymentType($mode)
    {
        if (!$mode) return 'cash';
        $m = strtolower(trim($mode));
        if (str_contains($m, 'bank') || str_contains($m, 'transfer')) return 'bank_transfer';
        if (str_contains($m, 'cheque') || str_contains($m, 'check')) return 'cheque';
        if (str_contains($m, 'online')) return 'online';
        return 'cash';
    }

    public function store(Request $request)
    {
        \Log::info('Store Request: ', $request->all());
        $request->validate([
            'booking_for'                    => 'nullable|in:client,company',
            'client_id'                      => 'nullable|exists:clients,id',
            'company_id'                     => 'nullable|exists:companies,id',
            'package_id'                     => 'required|exists:packages,id',
            'package_type'                   => 'nullable|in:hajj',
            'discount'                       => 'nullable|numeric|min:0',
            'discount_reason'                => 'nullable|string|max:255',
            'persons.*.surname'              => 'required',
            'persons.*.given_name'           => 'required',
            'persons.*.passport_number'      => 'required',
            'persons.*.dob'                  => 'required',
            'persons.*.passport_expiry_date' => 'required',
            'persons.*.photo'                => 'nullable',
        ], [
            'persons.*.photo.uploaded'       => 'The passenger photo failed to upload. Please ensure the file size is under 20MB and is a valid image.',
            'persons.*.photo.max'            => 'The passenger photo may not be greater than 20MB.',
        ]);

        if (isCompanyUser()) {
            $bookingFor = 'company';
            $clientId   = null;
            $companyId  = getAuthCompanyId();
        } else {
            $bookingFor = $request->booking_for ?? 'client';
            if ($bookingFor === 'company' && $request->filled('company_id')) {
                $companyId = $request->company_id;
                $clientId  = null;
            } else {
                $bookingFor = 'client';
                $companyId  = null;
                $clientId   = $request->filled('client_id') ? $request->client_id : null;
            }
        }

        $bookingYear = $request->package_year ?? 2027;

        // Check for duplicate passenger entries (Passport / CNIC)
        if ($request->has('persons') && is_array($request->persons)) {
            $duplicateError = $this->checkDuplicatePassengers($request->persons, $bookingYear);
            if ($duplicateError) {
                return redirect()->back()->withInput()->withErrors(['error' => $duplicateError]);
            }
        }

        if ($companyId) {
            $company = \App\Models\Company::find($companyId);
            if ($company) {
                $totalAllocated = (int) ($company->allocated_quota ?: $company->quota);
                $bookedPax = (int) \App\Models\Booking::where('company_id', $companyId)
                    ->whereNotIn('status', ['rejected', 'cancelled'])
                    ->sum('no_of_pax');
                
                $availableQuota = max(0, $totalAllocated - $bookedPax);
                $requestedPax = (int) ($request->no_of_pax ?? (is_array($request->persons) ? count($request->persons) : 1));
                
                if ($requestedPax > $availableQuota) {
                    return redirect()->back()->withInput()->withErrors([
                        'error' => "Quota limit exceeded! Company '{$company->company_name}' has an allocated quota of {$totalAllocated} pax ({$bookedPax} already booked). Only {$availableQuota} seat(s) remaining. You requested {$requestedPax} seat(s)."
                    ]);
                }
            }
        }

        $discount = floatval($request->discount ?? 0);
        $total = max(0, (($request->package_cost ?? 0) * ($request->no_of_pax ?? 1))
            + ($request->extra_facilities_amount ?? 0) - $discount);

        $nextId = (Booking::withTrashed()->max('id') ?? 0) + 1;
        $generatedBookingNumber = 'BK-' . $bookingYear . '-' . str_pad($nextId, 5, '0', STR_PAD_LEFT);

        $payments = $request->input('payments', []);
        $totalReceived = 0;
        $firstPaymentMode = null;
        $firstReceiptNo = null;

        if (!empty($payments) && is_array($payments)) {
            foreach ($payments as $p) {
                $totalReceived += floatval($p['amount'] ?? 0);
            }
            $firstPayment = reset($payments);
            $firstPaymentMode = $firstPayment['payment_type'] ?? null;
            $firstReceiptNo = $firstPayment['reference_number'] ?? null;
        } else {
            $totalReceived = floatval($request->total_received ?? 0);
            $firstPaymentMode = $request->payment_mode ?? null;
            $firstReceiptNo = $request->receipt_no ?? null;
        }

        $bookingData = array_merge(
            $request->except(['payments', 'persons', 'hotels', 'transports', 'visas', 'flight_persons', '_token', 'cnic_front', 'cnic_back', 'passport_photo', 'photo', 'medical_certificate', 'flight_attachment', 'payment_proof']),
            [
                'booking_number'          => $generatedBookingNumber,
                'booking_for'             => $bookingFor,
                'client_id'               => $clientId,
                'company_id'              => $companyId,
                'package_type'            => 'hajj',
                'status'                  => 'pending',
                'payment_mode'            => $firstPaymentMode,
                'receipt_no'              => $firstReceiptNo,
                'package_cost'            => $request->package_cost ?? 0,
                'extra_facilities_amount' => $request->extra_facilities_amount ?? 0,
                'extra_facilities_details'=> $request->extra_facilities_details ?? null,
                'discount'                => $discount,
                'discount_reason'         => $request->discount_reason ?? null,
                'flight_charges'          => 0,
                'total_received'          => $totalReceived,
                'total_amount'            => $total,
                'balance'                 => $total - $totalReceived,
            ]
        );

        if ($request->hasFile('flight_attachment')) {
            $bookingData['flight_attachment'] = uploadFileToPublic($request->file('flight_attachment'), 'bookings/flight_attachment');
        }

        if ($request->hasFile('payment_proof')) {
            $bookingData['payment_proof'] = uploadFileToPublic($request->file('payment_proof'), 'bookings/payment_proofs');
        }

        $bookingData = $this->sanitizeInput($bookingData);
        $booking = Booking::create($bookingData);

        // Process dynamic payment entries into Transaction table & sync to Ledger
        if (!empty($payments) && is_array($payments)) {
            foreach ($payments as $idx => $payment) {
                $payAmount = floatval($payment['amount'] ?? 0);
                if ($payAmount > 0) {
                    $proofFilename = null;
                    if ($request->hasFile("payments.$idx.proof_of_payment")) {
                        $file = $request->file("payments.$idx.proof_of_payment");
                        $proofFilename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $destinationDir = public_path('assets/images/transaction_proofs');
                        if (!file_exists($destinationDir)) {
                            mkdir($destinationDir, 0777, true);
                        }
                        $file->move($destinationDir, $proofFilename);
                    }

                    $txnStatus = isCompanyUser() ? 'pending' : 'confirmed';
                    $pType = self::normalizePaymentType($payment['payment_type'] ?? 'cash');

                    $txn = Transaction::create([
                        'client_id'        => $clientId,
                        'company_id'       => $companyId,
                        'booking_id'       => $booking->id,
                        'payment_type'     => $pType,
                        'amount'           => $payAmount,
                        'payment_date'     => !empty($payment['payment_date']) ? $payment['payment_date'] : now()->toDateString(),
                        'reference_number' => $payment['reference_number'] ?? $payment['receipt_no'] ?? null,
                        'proof_of_payment' => $proofFilename,
                        'notes'            => $payment['notes'] ?? ('Booking #' . $booking->booking_number . ' Payment'),
                        'status'           => $txnStatus,
                    ]);

                    if ($txn->status === 'confirmed') {
                        \App\Services\LedgerSyncService::syncTransactionToLedger($txn);
                    }
                }
            }
        }

        if ($request->has('persons')) {
            foreach ($request->persons as $idx => $person) {
                $surname   = isset($person['surname']) ? trim($person['surname']) : null;
                $givenName = isset($person['given_name']) ? trim($person['given_name']) : null;
                $customFullName = isset($person['full_name']) ? trim($person['full_name']) : null;

                $derivedName = trim(($givenName ?? '') . ' ' . ($surname ?? ''));
                if (!empty($derivedName)) {
                    $paxName = $derivedName;
                } elseif (!empty($customFullName)) {
                    $paxName = $customFullName;
                } else {
                    if ($idx === 0 && $booking->client) {
                        $paxName = $booking->client->name;
                    } else {
                        $paxName = 'Passenger ' . ($idx + 1);
                    }
                }

                $personData = [
                    'full_name'            => $paxName,
                    'surname'              => $surname,
                    'given_name'           => $givenName,
                    'father_name'          => $person['father_name'] ?? null,
                    'dob'                  => $person['dob'] ?? null,
                    'gender'               => $person['gender'] ?? null,
                    'marital_status'       => $person['marital_status'] ?? null,
                    'fiqa'                 => $person['fiqa'] ?? null,
                    'city'                 => $person['city'] ?? null,
                    'province'             => $person['province'] ?? null,
                    'district'             => $person['district'] ?? null,
                    'tehsil'               => $person['tehsil'] ?? null,
                    'residential_address'  => $person['residential_address'] ?? null,
                    'postal_address'       => $person['postal_address'] ?? null,
                    'blood_group'          => $person['blood_group'] ?? null,
                    'passport_number'      => $person['passport_number'] ?? null,
                    'passport_issue_date'  => $person['passport_issue_date'] ?? null,
                    'passport_expiry_date' => $person['passport_expiry_date'] ?? null,
                    'passport_type'        => $person['passport_type'] ?? 'P',
                    'cnic'                 => $person['cnic'] ?? null,
                    'hajj_app_no'          => $person['hajj_app_no'] ?? null,
                    'phone'                => $person['phone'] ?? null,
                    'whatsapp_number'      => $person['whatsapp_number'] ?? null,
                    'email'                => !empty($person['email']) ? strtolower(trim($person['email'])) : null,
                    'nominee_name'         => $person['nominee_name'] ?? null,
                    'nominee_relation'     => $person['nominee_relation'] ?? null,
                    'nominee_cnic'         => $person['nominee_cnic'] ?? null,
                    'nominee_mobile'       => $person['nominee_mobile'] ?? null,
                    'bank_name'            => $person['bank_name'] ?? null,
                    'account_number'       => $person['account_number'] ?? null,
                    'iban'                 => $person['iban'] ?? null,
                ];

                $docFields = ['cnic_front', 'cnic_back', 'passport_photo', 'photo', 'medical_certificate'];

                foreach ($docFields as $field) {
                    if ($request->hasFile("persons.$idx.$field")) {
                        $path = uploadFileToPublic($request->file("persons.$idx.$field"), 'bookings/persons/' . $field);
                        $personData[$field] = $path;
                    }
                }

                $personData = $this->sanitizeInput($personData);
                $booking->persons()->create($personData);

                if ($idx === 0) {
                    $booking->update([
                        'given_name'      => $givenName ?: ($booking->client?->name ?? $paxName),
                        'sur_name'        => $surname,
                        'passport_number' => $personData['passport_number'] ?? $booking->passport_number,
                        'cnic'            => $personData['cnic'] ?? $booking->cnic,
                        'phone'           => $personData['phone'] ?? $booking->phone,
                    ]);
                }

                // Auto-sync or create App User account for Main Passenger (default password '123456')
                if ($idx === 0 && !empty($personData['email'])) {
                    $this->syncPersonAppAccount($personData, $booking);
                }
            }
        }

        if ($request->has('hotels')) {
            foreach ($request->hotels as $idx => $hotel) {
                if (!empty($hotel['hotel_name'])) {
                    $hotelData = $hotel;
                    if ($request->hasFile("hotels.$idx.hotel_voucher")) {
                        $hotelData['hotel_voucher'] = uploadFileToPublic($request->file("hotels.$idx.hotel_voucher"), 'bookings/hotels');
                    }
                    $hotelData = $this->sanitizeInput($hotelData);
                    $booking->hotels()->create($hotelData);
                }
            }
        }

        if ($request->has('transports')) {
            foreach ($request->transports as $idx => $transport) {
                $routeName = trim($transport['route'] ?? '');
                $hasDetails = !empty($transport['notes']) || $request->hasFile("transports.$idx.transport_ticket");

                if (!empty($routeName) || $hasDetails) {
                    $transportData = $transport;
                    $transportData['route'] = !empty($routeName) ? $routeName : ('Route ' . ($idx + 1));
                    if ($request->hasFile("transports.$idx.transport_ticket")) {
                        $transportData['transport_ticket'] = uploadFileToPublic($request->file("transports.$idx.transport_ticket"), 'bookings/transports');
                    }
                    $transportData = $this->sanitizeInput($transportData);
                    $booking->transports()->create($transportData);
                }
            }
        }

        if ($request->has('visas')) {
            foreach ($request->visas as $idx => $visa) {
                if (!empty($visa['passport_number']) || !empty($visa['given_name']) || !empty($visa['company']) || !empty($visa['send_to']) || !empty($visa['status']) || $request->hasFile("visas.$idx.visa_attachment")) {
                    $visaData = $visa;
                    if ($request->hasFile("visas.$idx.visa_attachment")) {
                        $visaData['visa_attachment'] = uploadFileToPublic($request->file("visas.$idx.visa_attachment"), 'bookings/visas');
                    }
                    $visaData = $this->sanitizeInput($visaData);
                    $booking->visas()->create($visaData);
                }
            }
        }

        logUserActivity(
            'Booking Created',
            'Type: ' . $booking->booking_for . ' | Package: ' . $booking->package_type . ' | Total: ' . $booking->total_amount,
            $booking->id,
            'Booking'
        );

        // Notify Admin regarding new booking creation
        if (isCompanyUser() || $booking->company_id) {
            $companyName = $booking->company->company_name ?? ($booking->company->name ?? 'Company');
            sendAppNotification(
                'New Booking Pending Approval',
                "{$companyName} created Booking #{$booking->booking_number} ({$booking->no_of_pax} Pax). Awaiting your approval.",
                route('booking.show', $booking->id),
                'warning',
                'mdi-book-clock-outline',
                true // for_admin
            );

            try {
                $adminEmails = \App\Models\User::whereNull('company_id')->where('status', 'active')->pluck('email')->filter()->toArray();
                if (empty($adminEmails)) {
                    $firstUser = \App\Models\User::first();
                    if ($firstUser && $firstUser->email) {
                        $adminEmails = [$firstUser->email];
                    }
                }
                if (!empty($adminEmails)) {
                    Mail::to($adminEmails)->send(new BookingCreatedAdminMail($booking));
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Failed sending admin booking created mail: ' . $e->getMessage());
            }
        }

        return redirect()->route('booking.index')->with('success', 'Booking created successfully!');
    }

    private function authorizeBookingAccess(Booking $booking)
    {
        if (isCompanyUser() && $booking->company_id != getAuthCompanyId()) {
            abort(403, 'Unauthorized access to this booking.');
        }
    }

    public function show($id)
    {
        $booking = Booking::with(['package.accommodations.hotel', 'package.maktabAddress', 'client', 'company', 'persons', 'hotels', 'transports', 'visas'])->findOrFail($id);
        $this->authorizeBookingAccess($booking);
        return view('booking.show', compact('booking'));
    }

    public function edit($id)
    {
        $booking   = Booking::with(['package', 'persons', 'hotels', 'transports', 'visas'])->findOrFail($id);
        $this->authorizeBookingAccess($booking);

        if (!$booking->canBeEdited()) {
            return redirect()->route('booking.show', $booking->id)->with('error', 'This booking cannot be edited because it has already received final approval from Admin.');
        }
        $clients   = Client::where('status', 'active')->get();
        $companies = isCompanyUser() ? collect([getAuthCompany()])->filter() : Company::all();
        $packageQuery = Package::with(['accommodations.hotel', 'transports', 'transportFlights', 'transportTrains', 'companies'])->latest();
        if (isCompanyUser()) {
            $companyId = getAuthCompanyId();
            $packageQuery->where(function($q) use ($companyId) {
                $q->where('company_id', $companyId)
                  ->orWhereHas('companies', function($cq) use ($companyId) {
                      $cq->where('companies.id', $companyId);
                  })
                  ->orWhere(function($sub) {
                      $sub->whereNull('company_id')
                          ->whereDoesntHave('companies');
                  });
            });
        }
        $packages  = $packageQuery->get();
        if ($booking->package && !$packages->contains('id', $booking->package_id)) {
            $packages->push($booking->package);
        }
        $years     = [date('Y'), date('Y') + 1, date('Y') + 2];

        $bookingTransactions = Transaction::where('booking_id', $booking->id)->get();
        $transactionsPaid = $bookingTransactions->where('status', 'confirmed')->sum('amount');

        return view('booking.edit', compact('booking', 'clients', 'companies', 'packages', 'years', 'transactionsPaid', 'bookingTransactions'));
    }

    public function update(Request $request, $id)
    {
        \Log::info('Update Request ID ' . $id . ': ', $request->all());
        $booking = Booking::with(['persons', 'company'])->findOrFail($id);
        $this->authorizeBookingAccess($booking);

        if (!$booking->canBeEdited()) {
            return redirect()->route('booking.show', $booking->id)->with('error', 'This booking cannot be edited because it has already received final approval from Admin.');
        }

        $request->validate([
            'booking_for'  => 'nullable|in:client,company',
            'client_id'    => 'nullable|exists:clients,id',
            'company_id'   => 'nullable|exists:companies,id',
            'package_id'   => 'required|exists:packages,id',
            'package_type' => 'nullable|in:hajj',
            'discount'     => 'nullable|numeric|min:0',
            'discount_reason' => 'nullable|string|max:255',
            'persons.*.surname'              => 'required',
            'persons.*.given_name'            => 'required',
            'persons.*.passport_number'       => 'required',
            'persons.*.dob'                   => 'required',
            'persons.*.passport_expiry_date' => 'required',
        ]);

        $bookingYear = $request->package_year ?? $booking->package_year ?? 2027;

        // Check for duplicate passenger entries (Passport / CNIC), excluding this booking
        if ($request->has('persons') && is_array($request->persons)) {
            $duplicateError = $this->checkDuplicatePassengers($request->persons, $bookingYear, $booking->id);
            if ($duplicateError) {
                return redirect()->back()->withInput()->withErrors(['error' => $duplicateError]);
            }
        }

        $previousStatus = $booking->status;
        $existingPersons = $booking->persons->values();

        if (isCompanyUser()) {
            $bookingFor = 'company';
            $clientId  = null;
            $companyId = getAuthCompanyId();
            // If the booking was previously rejected, editing it automatically moves it to 'pending'
            if ($previousStatus === 'rejected') {
                $newStatus = 'pending';
            } else {
                $newStatus = $previousStatus; // Company user keeps existing status
            }
        } else {
            $bookingFor = $request->booking_for ?? 'company';
            $clientId  = $bookingFor === 'client'  ? $request->client_id  : null;
            $companyId = $bookingFor === 'company' ? $request->company_id : null;
            $requestedStatus = $request->status ?? $previousStatus;

            $user = auth()->user();

            // If the booking was previously rejected, auto-revert to 'pending' unless explicitly approved/cancelled
            if ($previousStatus === 'rejected') {
                if (in_array($requestedStatus, ['approved', 'confirmed'])) {
                    if ($user && $user->isAdmin()) {
                        $newStatus = 'approved';
                    } elseif ($user && $user->can_approve_booking) {
                        $newStatus = 'first_approved';
                        $booking->first_approved_by = $user->id;
                        $booking->first_approved_at = now();
                    } else {
                        $newStatus = 'pending';
                    }
                } elseif ($requestedStatus === 'cancelled') {
                    $newStatus = 'cancelled';
                } else {
                    // Left as rejected or set to pending or untouched -> auto goes to 'pending'
                    $newStatus = 'pending';
                }
            } else {
                if (in_array($requestedStatus, ['approved', 'confirmed', 'first_approved'])) {
                    if ($user && !$user->isAdmin() && $user->can_approve_booking) {
                        $newStatus = 'first_approved';
                        $booking->first_approved_by = $user->id;
                        $booking->first_approved_at = now();
                    } elseif ($user && $user->isAdmin()) {
                        $newStatus = 'approved';
                    } else {
                        $newStatus = $previousStatus;
                    }
                } else {
                    $newStatus = $requestedStatus;
                }
            }
        }

        if ($companyId) {
            $company = \App\Models\Company::find($companyId);
            if ($company) {
                $totalAllocated = (int) ($company->allocated_quota ?: $company->quota);
                $bookedPaxOther = (int) \App\Models\Booking::where('company_id', $companyId)
                    ->where('id', '!=', $booking->id)
                    ->whereNotIn('status', ['rejected', 'cancelled'])
                    ->sum('no_of_pax');
                
                $availableQuota = max(0, $totalAllocated - $bookedPaxOther);
                $requestedPax = (int) ($request->no_of_pax ?? (is_array($request->persons) ? count($request->persons) : 1));
                
                if ($requestedPax > $availableQuota) {
                    return redirect()->back()->withInput()->withErrors([
                        'error' => "Quota limit exceeded! Company '{$company->company_name}' has an allocated quota of {$totalAllocated} pax ({$bookedPaxOther} booked in other bookings). Only {$availableQuota} seat(s) available. You requested {$requestedPax} seat(s)."
                    ]);
                }
            }
        }

        $discount = floatval($request->discount ?? 0);
        $total = max(0, (($request->package_cost ?? 0) * ($request->no_of_pax ?? 1))
            + ($request->extra_facilities_amount ?? 0) - $discount);

        $payments = $request->input('payments', []);
        $submittedTxnIds = [];
        $totalReceived = 0;

        if (!empty($payments) && is_array($payments)) {
            foreach ($payments as $idx => $payment) {
                $payAmount = floatval($payment['amount'] ?? 0);
                if ($payAmount <= 0 && empty($payment['id'])) {
                    continue; // Skip empty row
                }

                $proofFilename = null;
                if ($request->hasFile("payments.$idx.proof_of_payment")) {
                    $file = $request->file("payments.$idx.proof_of_payment");
                    $proofFilename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $destinationDir = public_path('assets/images/transaction_proofs');
                    if (!file_exists($destinationDir)) {
                        mkdir($destinationDir, 0777, true);
                    }
                    $file->move($destinationDir, $proofFilename);
                } else {
                    $proofFilename = $payment['old_proof_of_payment'] ?? null;
                }

                $pType = self::normalizePaymentType($payment['payment_type'] ?? 'cash');
                $pDate = !empty($payment['payment_date']) ? $payment['payment_date'] : now()->toDateString();
                $pRef  = $payment['reference_number'] ?? null;
                $pNotes = $payment['notes'] ?? null;

                if (!empty($payment['id'])) {
                    $txn = Transaction::where('booking_id', $booking->id)->find($payment['id']);
                    if ($txn) {
                        $updateData = [
                            'client_id'        => $clientId,
                            'company_id'       => $companyId,
                            'payment_type'     => $pType,
                            'amount'           => $payAmount,
                            'payment_date'     => $pDate,
                            'reference_number' => $pRef,
                            'notes'            => $pNotes,
                        ];
                        if ($proofFilename) {
                            $updateData['proof_of_payment'] = $proofFilename;
                        }
                        $txn->update($updateData);

                        if ($txn->status === 'confirmed') {
                            \App\Services\LedgerSyncService::syncTransactionToLedger($txn);
                        }
                        $submittedTxnIds[] = $txn->id;
                        $totalReceived += $payAmount;
                    }
                } else if ($payAmount > 0) {
                    $txnStatus = isCompanyUser() ? 'pending' : 'confirmed';
                    $newTxn = Transaction::create([
                        'client_id'        => $clientId,
                        'company_id'       => $companyId,
                        'booking_id'       => $booking->id,
                        'payment_type'     => $pType,
                        'amount'           => $payAmount,
                        'payment_date'     => $pDate,
                        'reference_number' => $pRef,
                        'proof_of_payment' => $proofFilename,
                        'notes'            => $pNotes ?: ('Booking #' . $booking->booking_number . ' Payment'),
                        'status'           => $txnStatus,
                    ]);

                    if ($newTxn->status === 'confirmed') {
                        \App\Services\LedgerSyncService::syncTransactionToLedger($newTxn);
                    }
                    $submittedTxnIds[] = $newTxn->id;
                    $totalReceived += $payAmount;
                }
            }

            // Remove any transactions that were removed by user from the payment rows
            $deletedTxns = Transaction::where('booking_id', $booking->id)
                ->whereNotIn('id', $submittedTxnIds)
                ->get();
            foreach ($deletedTxns as $delTxn) {
                if ($delTxn->agent_transaction_id) {
                    \App\Models\AgentTransaction::find($delTxn->agent_transaction_id)?->delete();
                }
                $delTxn->delete();
            }
        } else {
            $totalReceived = floatval($request->total_received ?? 0);
        }

        $bookingData = array_merge(
            $request->except(['payments', 'persons', 'hotels', 'transports', 'visas', 'flight_persons', '_token', '_method', 'cnic_front', 'cnic_back', 'passport_photo', 'photo', 'medical_certificate', 'flight_attachment', 'payment_proof', 'old_payment_proof']),
            [
                'booking_for'             => $bookingFor,
                'client_id'               => $clientId,
                'company_id'              => $companyId,
                'status'                  => $newStatus,
                'payment_mode'            => $request->payment_mode ?? null,
                'receipt_no'              => $request->receipt_no ?? null,
                'package_type'            => 'hajj',
                'package_cost'            => $request->package_cost ?? 0,
                'extra_facilities_amount' => $request->extra_facilities_amount ?? 0,
                'extra_facilities_details'=> $request->extra_facilities_details ?? null,
                'discount'                => $discount,
                'discount_reason'         => $request->discount_reason ?? null,
                'flight_charges'          => 0,
                'total_received'          => $totalReceived,
                'total_amount'            => $total,
                'balance'                 => $total - $totalReceived,
            ]
        );

        if ($request->hasFile('flight_attachment')) {
            $bookingData['flight_attachment'] = uploadFileToPublic($request->file('flight_attachment'), 'bookings/flight_attachment');
        } else {
            $bookingData['flight_attachment'] = $request->input('old_flight_attachment');
        }

        if ($request->hasFile('payment_proof')) {
            $bookingData['payment_proof'] = uploadFileToPublic($request->file('payment_proof'), 'bookings/payment_proofs');
        } else {
            $bookingData['payment_proof'] = $request->input('old_payment_proof');
        }

        $bookingData = $this->sanitizeInput($bookingData);
        $booking->update($bookingData);

        $booking->persons()->delete();
        if ($request->has('persons')) {
            foreach ($request->persons as $idx => $person) {
                $surname   = isset($person['surname']) ? trim($person['surname']) : null;
                $givenName = isset($person['given_name']) ? trim($person['given_name']) : null;
                $customFullName = isset($person['full_name']) ? trim($person['full_name']) : null;

                $derivedName = trim(($givenName ?? '') . ' ' . ($surname ?? ''));
                if (!empty($derivedName)) {
                    $paxName = $derivedName;
                } elseif (!empty($customFullName)) {
                    $paxName = $customFullName;
                } else {
                    if ($idx === 0 && $booking->client) {
                        $paxName = $booking->client->name;
                    } else {
                        $paxName = 'Passenger ' . ($idx + 1);
                    }
                }

                $oldPerson = $existingPersons->get($idx);
                $hajjAppNo = ($previousStatus === 'approved' && !empty($oldPerson->hajj_app_no))
                    ? $oldPerson->hajj_app_no
                    : ($person['hajj_app_no'] ?? null);

                $personData = [
                    'full_name'            => $paxName,
                    'surname'              => $surname,
                    'given_name'           => $givenName,
                    'father_name'          => $person['father_name'] ?? null,
                    'dob'                  => $person['dob'] ?? null,
                    'gender'               => $person['gender'] ?? null,
                    'marital_status'       => $person['marital_status'] ?? null,
                    'fiqa'                 => $person['fiqa'] ?? null,
                    'city'                 => $person['city'] ?? null,
                    'province'             => $person['province'] ?? null,
                    'district'             => $person['district'] ?? null,
                    'tehsil'               => $person['tehsil'] ?? null,
                    'residential_address'  => $person['residential_address'] ?? null,
                    'postal_address'       => $person['postal_address'] ?? null,
                    'blood_group'          => $person['blood_group'] ?? null,
                    'passport_number'      => $person['passport_number'] ?? null,
                    'passport_issue_date'  => $person['passport_issue_date'] ?? null,
                    'passport_expiry_date' => $person['passport_expiry_date'] ?? null,
                    'passport_type'        => $person['passport_type'] ?? ($person['old_passport_type'] ?? 'P'),
                    'cnic'                 => $person['cnic'] ?? null,
                    'hajj_app_no'          => $hajjAppNo,
                    'phone'                => $person['phone'] ?? null,
                    'whatsapp_number'      => $person['whatsapp_number'] ?? null,
                    'email'                => !empty($person['email']) ? strtolower(trim($person['email'])) : null,
                    'nominee_name'         => $person['nominee_name'] ?? null,
                    'nominee_relation'     => $person['nominee_relation'] ?? null,
                    'nominee_cnic'         => $person['nominee_cnic'] ?? null,
                    'nominee_mobile'       => $person['nominee_mobile'] ?? null,
                    'bank_name'            => $person['bank_name'] ?? null,
                    'account_number'       => $person['account_number'] ?? null,
                    'iban'                 => $person['iban'] ?? null,
                ];

                $docFields = ['cnic_front', 'cnic_back', 'passport_photo', 'photo', 'medical_certificate'];
                foreach ($docFields as $field) {
                    if ($request->hasFile("persons.$idx.$field")) {
                        $personData[$field] = uploadFileToPublic($request->file("persons.$idx.$field"), 'bookings/persons/' . $field);
                    } else {
                        $personData[$field] = $person['old_' . $field] ?? null;
                    }
                }

                $personData = $this->sanitizeInput($personData);
                $booking->persons()->create($personData);

                if ($idx === 0) {
                    $booking->update([
                        'given_name'      => $givenName ?: ($booking->client?->name ?? $paxName),
                        'sur_name'        => $surname,
                        'passport_number' => $personData['passport_number'] ?? $booking->passport_number,
                        'cnic'            => $personData['cnic'] ?? $booking->cnic,
                        'phone'           => $personData['phone'] ?? $booking->phone,
                    ]);
                }

                // Auto-sync or create App User account for Main Passenger (default password '123456')
                if ($idx === 0 && !empty($personData['email'])) {
                    $this->syncPersonAppAccount($personData, $booking);
                }
            }
        }

        $booking->hotels()->delete();
        if ($request->has('hotels')) {
            foreach ($request->hotels as $idx => $hotel) {
                if (!empty($hotel['hotel_name'])) {
                    $hotelData = $hotel;
                    if ($request->hasFile("hotels.$idx.hotel_voucher")) {
                        $hotelData['hotel_voucher'] = uploadFileToPublic($request->file("hotels.$idx.hotel_voucher"), 'bookings/hotels');
                    } else {
                        $hotelData['hotel_voucher'] = $hotel['old_hotel_voucher'] ?? null;
                    }

                    unset($hotelData['old_hotel_voucher']);
                    $hotelData = $this->sanitizeInput($hotelData);
                    $booking->hotels()->create($hotelData);
                }
            }
        }

        $booking->transports()->delete();

        if ($request->has('transports')) {
            foreach ($request->transports as $idx => $transport) {
                $routeName = trim($transport['route'] ?? '');
                $hasDetails = !empty($transport['notes']) || $request->hasFile("transports.$idx.transport_ticket") || !empty($transport['old_transport_ticket']);

                if (!empty($routeName) || $hasDetails) {
                    $transportData = $transport;
                    $transportData['route'] = !empty($routeName) ? $routeName : ('Route ' . ($idx + 1));
                    if ($request->hasFile("transports.$idx.transport_ticket")) {
                        $transportData['transport_ticket'] = uploadFileToPublic($request->file("transports.$idx.transport_ticket"), 'bookings/transports');
                    } else {
                        $transportData['transport_ticket'] = $transport['old_transport_ticket'] ?? null;
                    }
                    unset($transportData['old_transport_ticket']);
                    $transportData = $this->sanitizeInput($transportData);
                    $booking->transports()->create($transportData);
                }
            }
        }

        $booking->visas()->delete();
        if ($request->has('visas')) {
            foreach ($request->visas as $idx => $visa) {
                if (!empty($visa['passport_number']) || !empty($visa['given_name']) || !empty($visa['company']) || !empty($visa['send_to']) || !empty($visa['status']) || $request->hasFile("visas.$idx.visa_attachment")) {
                    $visaData = $visa;
                    if ($request->hasFile("visas.$idx.visa_attachment")) {
                        $visaData['visa_attachment'] = uploadFileToPublic($request->file("visas.$idx.visa_attachment"), 'bookings/visas');
                    } else {
                        $visaData['visa_attachment'] = $visa['old_visa_attachment'] ?? null;
                    }
                    unset($visaData['old_visa_attachment']);
                    $visaData = $this->sanitizeInput($visaData);
                    $booking->visas()->create($visaData);
                }
            }
        }

        logUserActivity(
            'Booking Updated',
            "Booking #{$booking->booking_number} | Status: {$booking->status} | Pax: {$booking->no_of_pax} | Total: PKR " . number_format($booking->total_amount, 0),
            $booking->id,
            'Booking',
            $booking->company_id
        );

        if ($previousStatus !== $bookingData['status']) {
            logUserActivity(
                'Booking Status Changed',
                "Booking #{$booking->booking_number} status changed from '{$previousStatus}' to '{$bookingData['status']}'",
                $booking->id,
                'Booking',
                $booking->company_id
            );
        }

        // If status changed to approved, deduct Company quota & notify the company
        if ($previousStatus !== 'approved' && in_array($bookingData['status'], ['approved', 'confirmed']) && $booking->company_id) {
            if ($booking->company) {
                $pax = $booking->no_of_pax ?? 1;
                $currentQuota = $booking->company->quota ?? 0;
                $newQuota = max(0, $currentQuota - $pax);
                $booking->company->update(['quota' => $newQuota]);

                logUserActivity(
                    'Company Quota Deducted',
                    "Company '{$booking->company->company_name}' quota deducted by {$pax} on Booking #{$booking->booking_number} Approval (Remaining Quota: {$newQuota})",
                    $booking->company_id,
                    'Company'
                );
            }

            sendAppNotification(
                'Booking Approved!',
                "Your Booking #{$booking->booking_number} has been approved by Administrator. (" . ($booking->no_of_pax ?? 1) . " Quota utilized)",
                route('booking.show', $booking->id),
                'success',
                'mdi-check-decagram-outline',
                false,
                $booking->company_id
            );

            try {
                $companyEmail = $booking->company->login->email ?? ($booking->company->emails->first()->email ?? null);
                if ($companyEmail) {
                    Mail::to($companyEmail)->send(new BookingApprovedCompanyMail($booking));
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Failed sending company booking approved mail: ' . $e->getMessage());
            }
        }

        // If status is approved, ensure is_final_approved = 1 and sync transactions to ledger
        if (in_array($bookingData['status'], ['approved', 'confirmed'])) {
            $booking->update(['is_final_approved' => 1]);
            $bookingTxns = Transaction::where('booking_id', $booking->id)->get();
            foreach ($bookingTxns as $bTxn) {
                if ($bTxn->status !== 'rejected') {
                    $bTxn->update(['status' => 'confirmed']);
                }
                \App\Services\LedgerSyncService::syncTransactionToLedger($bTxn);
            }
        } elseif (in_array($bookingData['status'], ['rejected', 'cancelled', 'pending'])) {
            $booking->is_final_approved = 0;
            $booking->is_first_approved = 0;
            $booking->first_approved_by = null;
            $booking->first_approved_at = null;
            $booking->save();
            $bookingTxns = Transaction::where('booking_id', $booking->id)->get();
            foreach ($bookingTxns as $bTxn) {
                \App\Services\LedgerSyncService::deleteSyncedLedgerEntry($bTxn);
            }

            if ($previousStatus === 'rejected' && $bookingData['status'] === 'pending') {
                logUserActivity(
                    'Booking Re-submitted (Pending)',
                    "Booking #{$booking->booking_number} was edited and automatically set to 'pending' from 'rejected'",
                    $booking->id,
                    'Booking',
                    $booking->company_id
                );

                if (isCompanyUser() && $booking->company) {
                    sendAppNotification(
                        'Rejected Booking Updated',
                        "Company '{$booking->company->company_name}' edited rejected Booking #{$booking->booking_number}. It is now Pending for your review.",
                        route('booking.show', $booking->id),
                        'warning',
                        'mdi-alert-circle-outline',
                        true
                    );
                }
            }
        }

        return redirect()->route('booking.index')->with('success', 'Booking updated!');
    }

    public function editDetails($id)
    {
        $booking   = Booking::with(['package', 'persons', 'hotels', 'transports', 'visas'])->findOrFail($id);
        $this->authorizeBookingAccess($booking);

        $clients   = Client::where('status', 'active')->get();
        $companies = isCompanyUser() ? collect([getAuthCompany()])->filter() : Company::all();
        $packageQuery = Package::with(['accommodations.hotel', 'transports', 'transportFlights', 'transportTrains', 'companies'])->latest();
        if (isCompanyUser()) {
            $companyId = getAuthCompanyId();
            $packageQuery->where(function($q) use ($companyId) {
                $q->where('company_id', $companyId)
                  ->orWhereHas('companies', function($cq) use ($companyId) {
                      $cq->where('companies.id', $companyId);
                  })
                  ->orWhere(function($sub) {
                      $sub->whereNull('company_id')
                          ->whereDoesntHave('companies');
                  });
            });
        }
        $packages  = $packageQuery->get();
        if ($booking->package && !$packages->contains('id', $booking->package_id)) {
            $packages->push($booking->package);
        }
        $years     = [date('Y'), date('Y') + 1, date('Y') + 2];

        return view('booking.edit-details', compact('booking', 'clients', 'companies', 'packages', 'years'));
    }

    public function updateDetails(Request $request, $id)
    {
        \Log::info('Update Details Request ID ' . $id . ': ', $request->all());
        $booking = Booking::with(['persons', 'company', 'client'])->findOrFail($id);
        $this->authorizeBookingAccess($booking);

        $wasRejected = ($booking->status === 'rejected');

        // Only Flight details are updated on Booking Master
        $bookingUpdateData = [
            'departure_flight'  => $request->departure_flight ?? $booking->departure_flight,
            'departure_airline' => $request->departure_airline ?? $booking->departure_airline,
            'departure_date'    => $request->departure_date ?? $booking->departure_date,
            'departure_time'    => $request->departure_time ?? $booking->departure_time,
            'departure_pnr'     => $request->departure_pnr ?? $booking->departure_pnr,
            'arrival_flight'    => $request->arrival_flight ?? $booking->arrival_flight,
            'arrival_airline'   => $request->arrival_airline ?? $booking->arrival_airline,
            'arrival_date'      => $request->arrival_date ?? $booking->arrival_date,
            'arrival_time'      => $request->arrival_time ?? $booking->arrival_time,
            'arrival_pnr'       => $request->arrival_pnr ?? $booking->arrival_pnr,
        ];

        // Auto move to 'pending' if booking was rejected
        if ($wasRejected) {
            $bookingUpdateData['status'] = 'pending';
            $bookingUpdateData['is_first_approved'] = 0;
            $bookingUpdateData['is_final_approved'] = 0;
            $bookingUpdateData['first_approved_by'] = null;
            $bookingUpdateData['first_approved_at'] = null;
        }

        if ($request->hasFile('flight_attachment')) {
            $bookingUpdateData['flight_attachment'] = uploadFileToPublic($request->file('flight_attachment'), 'bookings/flight_attachment');
        } elseif ($request->filled('old_flight_attachment')) {
            $bookingUpdateData['flight_attachment'] = $request->input('old_flight_attachment');
        }

        $bookingUpdateData = $this->sanitizeInput($bookingUpdateData);
        $booking->update($bookingUpdateData);

        if ($wasRejected) {
            logUserActivity(
                'Booking Re-submitted (Pending)',
                "Booking #{$booking->booking_number} details updated and automatically set to 'pending' from 'rejected'",
                $booking->id,
                'Booking',
                $booking->company_id
            );

            if (isCompanyUser() && $booking->company) {
                sendAppNotification(
                    'Rejected Booking Updated',
                    "Company '{$booking->company->company_name}' updated details for rejected Booking #{$booking->booking_number}. Status is now Pending for re-review.",
                    route('booking.show', $booking->id),
                    'warning',
                    'mdi-alert-circle-outline',
                    true
                );
            }
        }

        // Update Hotels
        $booking->hotels()->delete();
        if ($request->has('hotels')) {
            foreach ($request->hotels as $idx => $hotel) {
                if (!empty($hotel['hotel_name'])) {
                    $hotelData = $hotel;
                    if ($request->hasFile("hotels.$idx.hotel_voucher")) {
                        $hotelData['hotel_voucher'] = uploadFileToPublic($request->file("hotels.$idx.hotel_voucher"), 'bookings/hotels');
                    } else {
                        $hotelData['hotel_voucher'] = $hotel['old_hotel_voucher'] ?? null;
                    }

                    unset($hotelData['old_hotel_voucher']);
                    $hotelData = $this->sanitizeInput($hotelData);
                    $booking->hotels()->create($hotelData);
                }
            }
        }

        // Update Transports
        $booking->transports()->delete();
        if ($request->has('transports')) {
            foreach ($request->transports as $idx => $transport) {
                $routeName = trim($transport['route'] ?? '');
                $hasDetails = !empty($transport['notes']) || $request->hasFile("transports.$idx.transport_ticket") || !empty($transport['old_transport_ticket']);

                if (!empty($routeName) || $hasDetails) {
                    $transportData = $transport;
                    $transportData['route'] = !empty($routeName) ? $routeName : ('Route ' . ($idx + 1));
                    if ($request->hasFile("transports.$idx.transport_ticket")) {
                        $transportData['transport_ticket'] = uploadFileToPublic($request->file("transports.$idx.transport_ticket"), 'bookings/transports');
                    } else {
                        $transportData['transport_ticket'] = $transport['old_transport_ticket'] ?? null;
                    }
                    unset($transportData['old_transport_ticket']);
                    $transportData = $this->sanitizeInput($transportData);
                    $booking->transports()->create($transportData);
                }
            }
        }

        // Update Visas
        $booking->visas()->delete();
        if ($request->has('visas')) {
            foreach ($request->visas as $idx => $visa) {
                if (!empty($visa['passport_number']) || !empty($visa['given_name']) || !empty($visa['company']) || !empty($visa['send_to']) || !empty($visa['status']) || $request->hasFile("visas.$idx.visa_attachment")) {
                    $visaData = $visa;
                    if ($request->hasFile("visas.$idx.visa_attachment")) {
                        $visaData['visa_attachment'] = uploadFileToPublic($request->file("visas.$idx.visa_attachment"), 'bookings/visas');
                    } else {
                        $visaData['visa_attachment'] = $visa['old_visa_attachment'] ?? null;
                    }
                    unset($visaData['old_visa_attachment']);
                    $visaData = $this->sanitizeInput($visaData);
                    $booking->visas()->create($visaData);
                }
            }
        }

        logUserActivity(
            'Booking Services Updated',
            "Booking #{$booking->booking_number} | Flight, Hotel, Transport & Visa Details Updated",
            $booking->id,
            'Booking',
            $booking->company_id
        );

        return redirect()->route('booking.show', $booking->id)->with('success', 'Booking flight, hotel, transport & visa details updated successfully!');
    }

    public function destroy($id)
    {
        $booking = Booking::with(['client', 'company'])->findOrFail($id);
        $this->authorizeBookingAccess($booking);

        if ($booking->isFinalApproved() && !auth()->user()?->canApproveOrManage()) {
            return redirect()->back()->with('error', 'Final approved bookings cannot be deleted.');
        }

        // If approved booking is deleted, restore company quota
        if (in_array($booking->status, ['approved', 'confirmed']) && $booking->company_id && $booking->company) {
            $pax = $booking->no_of_pax ?? 1;
            $booking->company->increment('quota', $pax);
        }

        logUserActivity(
            'Booking Deleted',
            'Client: ' . ($booking->client->name ?? $booking->company->name ?? 'N/A') . ' | Package: ' . $booking->package_type,
            $booking->id,
            'Booking'
        );

        $booking->delete();

        return redirect()->route('booking.index')->with('success', 'Moved to trash.');
    }

    public function quickStatusUpdate(Request $request, $id)
    {
        $booking = Booking::with(['company', 'client'])->findOrFail($id);
        $this->authorizeBookingAccess($booking);

        if (isCompanyUser()) {
            return redirect()->back()->with('error', 'Company users cannot change booking status.');
        }

        $user = auth()->user();
        
        $previousStatus = $booking->status;
        $requestedStatus = $request->status;

        if (!$requestedStatus) {
            return redirect()->back()->with('error', 'Please select a valid status.');
        }

        if (in_array($requestedStatus, ['approved', 'confirmed', 'first_approved'])) {
            if (!$user->isAdmin()) {
                if (in_array($previousStatus, ['approved', 'confirmed', 'first_approved'])) {
                    return redirect()->back()->with('error', 'You have already approved this booking or it is locked for non-admin users.');
                }
                if ($user->can_approve_booking) {
                    $booking->is_first_approved = 1;
                    $booking->first_approved_by = $user->id;
                    $booking->first_approved_at = now();
                    $booking->status = 'first_approved';
                    $booking->save();

                    sendAppNotification(
                        'Booking Approved by User',
                        "Booking #{$booking->booking_number} has been approved by {$user->name}. Please review and give final Admin approval.",
                        route('booking.show', $booking->id),
                        'info',
                        'mdi-account-check-outline',
                        true
                    );

                    logUserActivity(
                        'Booking Approved by User',
                        "Booking #{$booking->booking_number} approved by user '{$user->name}' (Awaiting Admin approval)",
                        $booking->id,
                        'Booking',
                        $booking->company_id
                    );

                    return redirect()->back()->with('success', 'Booking approved! Admin has been notified to give final approval.');
                } else {
                    return redirect()->back()->with('error', 'You do not have permission to approve bookings.');
                }
            } else {
                // Admin User Final Approval
                if (!$booking->is_first_approved) {
                    $booking->is_first_approved = 1;
                    $booking->first_approved_by = $user->id;
                    $booking->first_approved_at = now();
                }

                $booking->is_final_approved = 1;
                $booking->status = 'approved';
                $booking->save();

                // Confirm and sync all non-rejected transactions for this booking to Account Panel ledger
                $bookingTxns = Transaction::where('booking_id', $booking->id)->get();
                foreach ($bookingTxns as $bTxn) {
                    if ($bTxn->status !== 'rejected') {
                        $bTxn->update(['status' => 'confirmed']);
                    }
                    \App\Services\LedgerSyncService::syncTransactionToLedger($bTxn);
                }

                // Deduct Quota if not previously final approved
                if (!in_array($previousStatus, ['approved', 'confirmed']) && $booking->company_id && $booking->company) {
                    $pax = $booking->no_of_pax ?? 1;
                    $currentQuota = $booking->company->quota ?? 0;
                    $newQuota = max(0, $currentQuota - $pax);
                    $booking->company->update(['quota' => $newQuota]);

                    logUserActivity(
                        'Company Quota Deducted',
                        "Company '{$booking->company->company_name}' quota deducted by {$pax} on Booking #{$booking->booking_number} Final Approval (Remaining Quota: {$newQuota})",
                        $booking->company_id,
                        'Company'
                    );

                    sendAppNotification(
                        'Booking Approved!',
                        "Your Booking #{$booking->booking_number} has received final approval from Administrator.",
                        route('booking.show', $booking->id),
                        'success',
                        'mdi-check-decagram-outline',
                        false,
                        $booking->company_id
                    );
                }

                return redirect()->back()->with('success', 'Booking approved by Admin! Company quota deducted.');
            }
        }

        // Handle Rejection / Cancellation / Pending reset
        if (in_array($requestedStatus, ['rejected', 'cancelled', 'pending', 'submitted'])) {
            // Restore quota if previously final approved
            if ($booking->is_final_approved && in_array($requestedStatus, ['rejected', 'cancelled']) && $booking->company_id && $booking->company) {
                $pax = $booking->no_of_pax ?? 1;
                $currentQuota = $booking->company->quota ?? 0;
                $newQuota = $currentQuota + $pax;
                $booking->company->update(['quota' => $newQuota]);
            }

            if (in_array($requestedStatus, ['rejected', 'cancelled', 'pending'])) {
                $booking->is_first_approved = 0;
                $booking->is_final_approved = 0;
                $booking->first_approved_by = null;
                $booking->first_approved_at = null;
            }

            $booking->status = $requestedStatus;
            $booking->save();

            // Desync transactions from Account Panel ledger
            $bookingTxns = Transaction::where('booking_id', $booking->id)->get();
            foreach ($bookingTxns as $bTxn) {
                \App\Services\LedgerSyncService::deleteSyncedLedgerEntry($bTxn);
            }

            logUserActivity(
                'Booking Status Changed',
                "Booking #{$booking->booking_number} status changed from '{$previousStatus}' to '{$requestedStatus}'",
                $booking->id,
                'Booking',
                $booking->company_id
            );

            return redirect()->back()->with('success', 'Booking status updated to ' . ucfirst($requestedStatus));
        }

        return redirect()->back()->with('error', 'Invalid status selected.');
    }

    public function trash()
    {
        $query = Booking::onlyTrashed()->with(['client', 'company']);
        if (isCompanyUser()) {
            $query->where('company_id', getAuthCompanyId());
        }
        $bookings = $query->latest()->get();
        return view('booking.trash', compact('bookings'));
    }

    public function restore($id)
    {
        $booking = Booking::onlyTrashed()->with(['client', 'company'])->findOrFail($id);
        $this->authorizeBookingAccess($booking);
        $booking->restore();

        // If approved booking is restored, re-deduct company quota
        if (in_array($booking->status, ['approved', 'confirmed']) && $booking->company_id && $booking->company) {
            $pax = $booking->no_of_pax ?? 1;
            $currentQuota = $booking->company->quota ?? 0;
            $newQuota = max(0, $currentQuota - $pax);
            $booking->company->update(['quota' => $newQuota]);
        }

        logUserActivity(
            'Booking Restored',
            'Client: ' . ($booking->client->name ?? $booking->company->name ?? 'N/A') . ' | Package: ' . $booking->package_type,
            $booking->id,
            'Booking',
            $booking->company_id
        );

        return redirect()->route('booking.index')->with('success', 'Booking restored.');
    }

    public function agreement(Booking $booking)
    {
        $this->authorizeBookingAccess($booking);
        $booking->load(['client', 'company', 'persons', 'hotels', 'transports', 'visas']);
        return view('booking.agreement', compact('booking'));
    }

    public function saveAgreementSignature(Request $request)
    {
        $booking = Booking::findOrFail($request->booking_id);
        $this->authorizeBookingAccess($booking);

        $signature = str_replace('data:image/png;base64,', '', $request->signature);
        $signature = str_replace(' ', '+', $signature);

        $relDir = 'assets/uploads/signatures';
        $sigDir = public_path($relDir);
        if (!file_exists($sigDir)) {
            @mkdir($sigDir, 0777, true);
        }

        $fileName = $relDir . '/' . uniqid() . '.png';
        file_put_contents(public_path($fileName), base64_decode($signature));

        $booking->update(['agreement_signature' => $fileName]);

        logUserActivity(
            'Agreement Signature Submitted',
            "Booking #{$booking->booking_number} digital agreement signature saved",
            $booking->id,
            'Booking',
            $booking->company_id
        );

        return response()->json(['success' => true, 'path' => $fileName]);
    }

    public function voucher(Booking $booking)
    {
        $this->authorizeBookingAccess($booking);
        $booking->load(['client', 'company', 'persons', 'hotels']);
        return view('booking.voucher', compact('booking'));
    }

    public function pdf($id)
    {
        $booking = Booking::with([
            'package.maktabAddress',
            'client',
            'company.emails',
            'company.contactNumbers',
            'company.addresses',
            'company.banks',
            'persons',
            'hotels',
            'transports',
            'visas',
            'transactions'
        ])->findOrFail($id);
        $this->authorizeBookingAccess($booking);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('booking.pdf', compact('booking'));
        $pdf->setPaper('a4', 'portrait');

        $fileName = 'Booking-Confirmation-' . ($booking->booking_number ?? ('BK-' . $booking->id)) . '.pdf';

        if (request()->has('stream')) {
            return $pdf->stream($fileName);
        }

        return $pdf->download($fileName);
    }

    public function downloadDocument($bookingId, $personId, $field)
    {
        $booking = Booking::with(['persons', 'client'])->findOrFail($bookingId);
        $this->authorizeBookingAccess($booking);

        $filePath = null;
        $hajiName = 'Haji';

        if ($personId == 0) {
            $filePath = $booking->$field;
            $hajiName = $booking->client ? $booking->client->name : ($booking->given_name ?? 'Client');
        } else {
            $person = $booking->persons->where('id', $personId)->first();
            if ($person) {
                $filePath = $person->$field;
                $hajiName = $person->full_name ?? ($person->given_name ?? 'Passenger');
            }
        }

        if (!$filePath) {
            return redirect()->back()->with('error', 'No document found for download.');
        }

        $fullPath = resolveFilePath($filePath);
        if (!$fullPath || !file_exists($fullPath)) {
            return redirect()->back()->with('error', 'Document file does not exist on server.');
        }

        $extension = pathinfo($fullPath, PATHINFO_EXTENSION);
        $cleanHajiName = \Illuminate\Support\Str::slug($hajiName, '_');
        $cleanBookingNumber = \Illuminate\Support\Str::slug($booking->booking_number ?? ('BK-' . $booking->id), '_');
        $cleanField = \Illuminate\Support\Str::slug($field, '_');

        $downloadFileName = "{$cleanBookingNumber}_{$cleanHajiName}_{$cleanField}.{$extension}";

        return response()->download($fullPath, $downloadFileName);
    }

    public function downloadZip($bookingId)
    {
        $booking = Booking::with(['persons', 'client', 'hotels', 'transports', 'visas'])->findOrFail($bookingId);
        $this->authorizeBookingAccess($booking);
        $bookingNumber = $booking->booking_number ?? ('BK-' . $booking->id);

        $zipFileName = \Illuminate\Support\Str::slug($bookingNumber, '_') . '_documents.zip';
        $zipPath = storage_path('app/public/' . $zipFileName);

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return redirect()->back()->with('error', 'Could not create zip archive.');
        }

        $fields = [
            'cnic_front'          => 'CNIC_Front',
            'cnic_back'           => 'CNIC_Back',
            'passport_photo'      => 'Passport_First_Page',
            'photo'               => 'Haji_Picture',
            'medical_certificate' => 'Medical_Certificate',
            'flight_attachment'   => 'Flight_Ticket',
        ];

        $filesAdded = 0;

        // Main booking files
        $clientName = $booking->client ? $booking->client->name : 'Client';
        foreach ($fields as $field => $label) {
            if (!empty($booking->$field)) {
                $fullPath = resolveFilePath($booking->$field);
                if ($fullPath && file_exists($fullPath)) {
                    $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
                    $inZipName = \Illuminate\Support\Str::slug($bookingNumber, '_') . '_' . \Illuminate\Support\Str::slug($clientName, '_') . '_' . $label . '.' . $ext;
                    $zip->addFile($fullPath, $inZipName);
                    $filesAdded++;
                }
            }
        }

        // Passenger documents
        foreach ($booking->persons as $index => $person) {
            $pName = $person->full_name ?? ($person->given_name ?? ('Passenger_' . ($index + 1)));
            foreach (['cnic_front', 'cnic_back', 'passport_photo', 'photo', 'medical_certificate'] as $field) {
                if (!empty($person->$field)) {
                    $fullPath = resolveFilePath($person->$field);
                    if ($fullPath && file_exists($fullPath)) {
                        $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
                        $label = $fields[$field] ?? $field;
                        $inZipName = \Illuminate\Support\Str::slug($bookingNumber, '_') . '_' . \Illuminate\Support\Str::slug($pName, '_') . '_' . $label . '.' . $ext;
                        $zip->addFile($fullPath, $inZipName);
                        $filesAdded++;
                    }
                }
            }
        }

        // Hotel Vouchers
        foreach ($booking->hotels as $index => $hotel) {
            if (!empty($hotel->hotel_voucher)) {
                $fullPath = resolveFilePath($hotel->hotel_voucher);
                if ($fullPath && file_exists($fullPath)) {
                    $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
                    $hName = $hotel->hotel_name ?? ('Hotel_' . ($index + 1));
                    $inZipName = \Illuminate\Support\Str::slug($bookingNumber, '_') . '_Hotel_Voucher_' . \Illuminate\Support\Str::slug($hName, '_') . '.' . $ext;
                    $zip->addFile($fullPath, $inZipName);
                    $filesAdded++;
                }
            }
        }

        // Transport Tickets
        foreach ($booking->transports as $index => $transport) {
            if (!empty($transport->transport_ticket)) {
                $fullPath = resolveFilePath($transport->transport_ticket);
                if ($fullPath && file_exists($fullPath)) {
                    $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
                    $rName = $transport->route ?? ('Transport_' . ($index + 1));
                    $inZipName = \Illuminate\Support\Str::slug($bookingNumber, '_') . '_Transport_Ticket_' . \Illuminate\Support\Str::slug($rName, '_') . '.' . $ext;
                    $zip->addFile($fullPath, $inZipName);
                    $filesAdded++;
                }
            }
        }

        // Visa Attachments
        foreach ($booking->visas as $index => $visa) {
            if (!empty($visa->visa_attachment)) {
                $fullPath = resolveFilePath($visa->visa_attachment);
                if ($fullPath && file_exists($fullPath)) {
                    $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
                    $vName = $visa->given_name ?? ($visa->passport_number ?? ('Visa_' . ($index + 1)));
                    $inZipName = \Illuminate\Support\Str::slug($bookingNumber, '_') . '_Visa_' . \Illuminate\Support\Str::slug($vName, '_') . '.' . $ext;
                    $zip->addFile($fullPath, $inZipName);
                    $filesAdded++;
                }
            }
        }

        $zip->close();

        if ($filesAdded === 0) {
            if (file_exists($zipPath)) {
                unlink($zipPath);
            }
            return redirect()->back()->with('error', 'No document files found to download for this booking.');
        }

        return response()->download($zipPath)->deleteFileAfterSend(true);
    }

    private function sanitizeInput($data)
    {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = $this->sanitizeInput($value);
            }
            return $data;
        }
        return ($data === '' || $data === 'null') ? null : $data;
    }

    /**
     * Auto-sync or create App User account for Booking Person with default password '123456'.
     */
    protected function syncPersonAppAccount(array $personData, Booking $booking)
    {
        if (empty($personData['email'])) {
            return;
        }

        try {
            $email = strtolower(trim($personData['email']));
            $user = \App\Models\AppPanel\User::firstOrNew(['email' => $email]);

            $fullName = $personData['full_name'] ?? null;
            if (empty($fullName)) {
                $given = $personData['given_name'] ?? '';
                $sur   = $personData['surname'] ?? '';
                $fullName = trim($sur . ' ' . $given);
            }
            
            $user->name = !empty($fullName) ? $fullName : ($user->name ?? 'Pilgrim');
            if (!$user->exists || empty($user->password)) {
                $user->password = '123456';
            }
            if (!empty($personData['phone'])) {
                $user->phone = $personData['phone'];
            }
            if (!empty($personData['cnic'])) {
                $user->cnic = $personData['cnic'];
            }
            if (!empty($personData['passport_number'])) {
                $user->passport = $personData['passport_number'];
            }
            if (!empty($booking->company_id)) {
                $user->hgo_id = $booking->company_id;
            }
            $user->user_type = 'client';
            $user->role = 'user';
            $user->status = 'active';
            $user->email_verified_at = $user->email_verified_at ?: now();
            $user->save();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Failed to auto-sync app account for {$personData['email']}: " . $e->getMessage());
        }
    }

    /**
     * Validate against duplicate passengers within the form and across existing active bookings for the season/year.
     *
     * @param array $persons
     * @param int|string|null $bookingYear
     * @param int|null $excludeBookingId
     * @return string|null Error message if duplicate found, null otherwise
     */
    protected function checkDuplicatePassengers(array $persons, $bookingYear = null, $excludeBookingId = null): ?string
    {
        $seenPassports = [];
        $seenCnics = [];

        foreach ($persons as $idx => $person) {
            $passport = strtoupper(trim((string)($person['passport_number'] ?? '')));
            $rawCnic = preg_replace('/[^0-9]/', '', (string)($person['cnic'] ?? ''));
            $given = trim((string)($person['given_name'] ?? ''));
            $sur = trim((string)($person['surname'] ?? ''));
            $paxName = trim($given . ' ' . $sur) ?: ('Passenger ' . ($idx + 1));

            // 1. Check duplicate within the same submitted request
            if (!empty($passport)) {
                if (isset($seenPassports[$passport])) {
                    return "Duplicate entry detected! Passport '{$passport}' ({$paxName}) is entered multiple times in this booking.";
                }
                $seenPassports[$passport] = $paxName;
            }

            if (!empty($rawCnic) && strlen($rawCnic) >= 5) {
                if (isset($seenCnics[$rawCnic])) {
                    return "Duplicate entry detected! CNIC '{$person['cnic']}' ({$paxName}) is entered multiple times in this booking.";
                }
                $seenCnics[$rawCnic] = $paxName;
            }

            // 2. Check duplicate across existing active bookings in database
            if (!empty($passport)) {
                $existingPerson = \App\Models\BookingPerson::whereRaw('UPPER(TRIM(passport_number)) = ?', [$passport])
                    ->whereHas('booking', function ($q) use ($bookingYear, $excludeBookingId) {
                        $q->whereNotIn('status', ['rejected', 'cancelled']);
                        if (!empty($bookingYear)) {
                            $q->where('package_year', $bookingYear);
                        }
                        if ($excludeBookingId) {
                            $q->where('id', '!=', $excludeBookingId);
                        }
                    })
                    ->with('booking')
                    ->first();

                if ($existingPerson && $existingPerson->booking) {
                    $bNum = $existingPerson->booking->booking_number ?? ('#' . $existingPerson->booking->id);
                    $bStatus = ucfirst(str_replace('_', ' ', $existingPerson->booking->status));
                    $pName = $existingPerson->full_name ?: trim(($existingPerson->given_name ?? '') . ' ' . ($existingPerson->surname ?? ''));
                    return "Duplicate entry detected! Passenger '{$pName}' with Passport '{$passport}' is already booked under Booking #{$bNum} (Status: {$bStatus}).";
                }
            }

            if (!empty($rawCnic) && strlen($rawCnic) >= 5) {
                $existingPersonByCnic = \App\Models\BookingPerson::whereRaw("REPLACE(REPLACE(cnic, '-', ''), ' ', '') = ?", [$rawCnic])
                    ->whereHas('booking', function ($q) use ($bookingYear, $excludeBookingId) {
                        $q->whereNotIn('status', ['rejected', 'cancelled']);
                        if (!empty($bookingYear)) {
                            $q->where('package_year', $bookingYear);
                        }
                        if ($excludeBookingId) {
                            $q->where('id', '!=', $excludeBookingId);
                        }
                    })
                    ->with('booking')
                    ->first();

                if ($existingPersonByCnic && $existingPersonByCnic->booking) {
                    $bNum = $existingPersonByCnic->booking->booking_number ?? ('#' . $existingPersonByCnic->booking->id);
                    $bStatus = ucfirst(str_replace('_', ' ', $existingPersonByCnic->booking->status));
                    $pName = $existingPersonByCnic->full_name ?: trim(($existingPersonByCnic->given_name ?? '') . ' ' . ($existingPersonByCnic->surname ?? ''));
                    return "Duplicate entry detected! Passenger '{$pName}' with CNIC '{$person['cnic']}' is already booked under Booking #{$bNum} (Status: {$bStatus}).";
                }
            }
        }

        return null;
    }
}

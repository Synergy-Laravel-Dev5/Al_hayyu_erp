<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Client;
use App\Models\Company;
use App\Models\Package;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class BookingController extends Controller
{
    use AuthorizesRequests;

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

                $actions .= '<a href="' . route('booking.hajj-id-card', $booking->id) . '" target="_blank" class="btn btn-sm btn-outline-dark" title="Hajj ID Card"><i class="mdi mdi-card-account-details-outline"></i></a>';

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

    public function create(Request $request)
    {
        if (isCompanyUser()) {
            if (!companyCan('booking_create')) {
                abort(403, 'This action is unauthorized.');
            }
        } else {
            $this->authorize('booking_create');
        }

        if (isCompanyUser()) {
            $authCompanyId = getAuthCompanyId();
            $request->merge(['company_id' => $authCompanyId]);
            $clients   = Client::where('status', 'active')->where('company_id', $authCompanyId)->get();
            $companies = Company::where('id', $authCompanyId)->get();
            $packages  = Package::with(['accommodations', 'transportFlights', 'transports', 'transportTrains'])
                ->where(function ($q) use ($authCompanyId) {
                    $q->where('company_id', $authCompanyId)
                      ->orWhereHas('companies', function ($cq) use ($authCompanyId) {
                          $cq->where('companies.id', $authCompanyId);
                      });
                })
                ->latest()
                ->get();
        } else {
            $clients   = Client::where('status', 'active')->get();
            $companies = Company::all();
            $packages  = Package::with(['accommodations', 'transportFlights', 'transports', 'transportTrains'])->latest()->get();
        }
        $years     = [date('Y'), date('Y') + 1, date('Y') + 2];
        $airlines  = \App\Models\Airline::all();
        $hotels    = \App\Models\Hotel::all();
        $roomTypes = \App\Models\RoomType::where('status', 'active')->orderBy('capacity')->get();
        $nextHbNumber = \App\Models\BookingPerson::generateNextHbNumber();
        $nextHajjId   = \App\Models\BookingPerson::generateNextHajjId();
        $vehicles  = \App\Models\Vehicle::where('status', 'active')->orderBy('vehicle_type')->orderBy('brand_name')->get();
        if ($vehicles->isEmpty()) {
            $vehicles = \App\Models\Vehicle::all();
        }
        $routes = \App\Models\Route::where('status', 'active')->orderBy('start_place')->get();
        if ($routes->isEmpty()) {
            $routes = \App\Models\Route::all();
        }
        $travelRoutes = \App\Models\TravelRoute::where('status', 'active')->orderBy('name')->get();
        if ($travelRoutes->isEmpty()) {
            $travelRoutes = \App\Models\TravelRoute::all();
        }

        return view('booking.create', compact('clients', 'companies', 'years', 'airlines', 'hotels', 'roomTypes', 'packages', 'nextHbNumber', 'nextHajjId', 'vehicles', 'routes', 'travelRoutes'));
    }

    public function store(Request $request)
    {
        if (isCompanyUser()) {
            if (!companyCan('booking_create')) {
                abort(403, 'This action is unauthorized.');
            }
        } else {
            $this->authorize('booking_create');
        }

        if (isCompanyUser()) {
            $request->merge(['company_id' => getAuthCompanyId()]);
        }

        // Sanitize package_type to lowercase before validation
        if ($request->has('package_type')) {
            $request->merge(['package_type' => strtolower(trim((string)$request->package_type)) ?: 'hajj']);
        }

        $request->validate([
            'booking_for'     => 'required|in:client,company,both',
            'client_id'       => 'required_if:booking_for,client,both|nullable|exists:clients,id',
            'company_id'      => 'required_if:booking_for,company,both|nullable|exists:companies,id',
            'package_id'      => 'nullable|exists:packages,id',
            'package_type'    => 'nullable|in:umrah,hajj,other',
            'camp'            => 'nullable|string|max:150',
            'qurbani_option'  => 'nullable|string|max:100',
            'qurbani_qty'     => 'nullable|integer|min:0',
            'qurbani_charges' => 'nullable|numeric|min:0',
        ]);

        // Calculate actual booking pax count
        $paxCount = 0;
        if ($request->has('persons') && is_array($request->persons)) {
            foreach ($request->persons as $p) {
                $name = !empty($p['full_name']) ? trim($p['full_name']) : trim(($p['given_name'] ?? '') . ' ' . ($p['surname'] ?? ''));
                if (!empty($name) || !empty($p['passport_number'])) {
                    $paxCount++;
                }
            }
        }
        if ($paxCount === 0) {
            $paxCount = max(1, (int) ($request->no_of_pax ?: 1));
        }

        // Validate Room Capacities - Block if room is full
        if ($request->has('hotels') && is_array($request->hotels)) {
            foreach ($request->hotels as $hotel) {
                $hotelName = trim($hotel['hotel_name'] ?? '');
                $roomNumber = trim($hotel['room_number'] ?? '');
                $roomType = $hotel['room_type'] ?? null;
                $checkIn = !empty($hotel['check_in']) ? $hotel['check_in'] : null;
                $checkOut = !empty($hotel['check_out']) ? $hotel['check_out'] : null;
                $location = $hotel['location'] ?? null;

                if (!empty($hotelName) && !empty($roomNumber)) {
                    $occ = \App\Models\HotelRoomCapacity::getRoomOccupancy($hotelName, $roomNumber, $roomType, $checkIn, $checkOut, null, $location);

                    if (($occ['occupied_beds'] + $paxCount) > $occ['capacity']) {
                        $available = max(0, $occ['capacity'] - $occ['occupied_beds']);
                        $errorMsg = "Cannot create booking: Room {$roomNumber} at {$hotelName} is FULL! (Capacity: {$occ['capacity']} beds, Already Booked: {$occ['occupied_beds']} beds, Available: {$available} beds, Booking Pax: {$paxCount}). Please select a different room or increase bed capacity in the Rooming List report.";
                        return back()->withInput()->with('error', $errorMsg);
                    }
                }
            }
        }

        $clientId  = in_array($request->booking_for, ['client', 'both'], true) ? $request->client_id : null;
        $companyId = in_array($request->booking_for, ['company', 'both'], true) ? $request->company_id : null;
        if (isCompanyUser() && !$companyId) {
            $companyId = getAuthCompanyId();
        }
        if (isCompanyUser()) {
            $request->merge([
                'status' => 'pending',
                'is_first_approved' => 0,
                'is_final_approved' => 0,
            ]);
        }

        $packageCost    = (float) ($request->package_cost ?? 0);
        $noOfPax        = max(1, (int) ($request->no_of_pax ?: 1));
        $visaCharges    = (float) ($request->visa_charges ?? 0);
        $flightCharges  = (float) ($request->flight_charges ?? 0);
        $otherCharges   = (float) ($request->other_charges ?? 0);
        $qurbaniCharges = (float) ($request->qurbani_charges ?? 0);
        $discount       = (float) ($request->discount ?? 0);
        $totalReceived  = (float) ($request->total_received ?? 0);

        $total = ($packageCost * $noOfPax)
            + $visaCharges
            + $flightCharges
            + $otherCharges
            + $qurbaniCharges
            - $discount;
        $balance = $total - $totalReceived;

        $bookingData = array_merge(
            $request->except(['persons', 'hotels', 'transports', 'visas', 'flight_persons', '_token']),
            [
                'package_id'      => $request->package_id ?: null,
                'client_id'       => $clientId,
                'company_id'      => $companyId,
                'package_type'    => $request->package_type ?? 'hajj',
                'camp'            => $request->camp ?: null,
                'room_breakdown'  => $request->room_breakdown ?: null,
                'qurbani_option'  => $request->qurbani_option ?? 'not_included',
                'qurbani_qty'     => (int) ($request->qurbani_qty ?? 0),
                'qurbani_charges' => $qurbaniCharges,
                'package_cost'    => $packageCost,
                'no_of_pax'       => $noOfPax,
                'visa_charges'    => $visaCharges,
                'flight_charges'  => $flightCharges,
                'other_charges'   => $otherCharges,
                'discount'        => $discount,
                'total_received'  => $totalReceived,
                'total_amount'    => $total,
                'balance'         => $balance,
                'remarks'         => $request->remarks ?: null,
                'departure_date'  => !empty($request->departure_date) ? $request->departure_date : null,
                'arrival_date'    => !empty($request->arrival_date) ? $request->arrival_date : null,
                'departure_time'  => !empty($request->departure_time) ? $request->departure_time : null,
                'arrival_time'    => !empty($request->arrival_time) ? $request->arrival_time : null,
                'visa_dob'        => !empty($request->visa_dob) ? $request->visa_dob : null,
            ]
        );

        $plainAppPassword = '123456@';
        $bookingData['app_password'] = \Illuminate\Support\Facades\Hash::make($plainAppPassword);
        $bookingData['app_password_plain'] = $plainAppPassword;

        DB::beginTransaction();
        try {
            $booking = Booking::create($bookingData);

            if ($request->has('persons') && is_array($request->persons)) {
                $uploadDir = public_path('uploads/booking_persons');
                if (!file_exists($uploadDir)) {
                    @mkdir($uploadDir, 0777, true);
                }

                // Determine unified HB number for all persons in this booking
                $bookingHbNumber = null;
                foreach ($request->persons as $p) {
                    if (!empty($p['hb_number'])) {
                        $bookingHbNumber = \App\Models\BookingPerson::formatHbNumber($p['hb_number']);
                        break;
                    }
                }
                if (empty($bookingHbNumber)) {
                    $bookingHbNumber = \App\Models\BookingPerson::generateNextHbNumber();
                }

                foreach ($request->persons as $index => $person) {
                    $name = !empty($person['full_name']) ? trim($person['full_name']) : trim(($person['given_name'] ?? '') . ' ' . ($person['surname'] ?? ''));
                    if (!empty($name) || !empty($person['passport_number'])) {
                        $personData = $person;
                        $personData['full_name'] = $name ?: 'Passenger';
                        $personData['given_name'] = !empty($person['given_name']) ? trim($person['given_name']) : null;
                        $personData['surname'] = !empty($person['surname']) ? trim($person['surname']) : null;
                        $personData['hb_number'] = $bookingHbNumber;
                        if (!empty($person['hajj_id'])) {
                            $personData['hajj_id'] = \App\Models\BookingPerson::formatHajjId($person['hajj_id'], $booking->id, $booking->company_id);
                        } else {
                            $personData['hajj_id'] = \App\Models\BookingPerson::generateNextHajjId($booking->id, $booking->company_id);
                        }
                        $issueDate = !empty($person['date_of_issue']) ? $person['date_of_issue'] : (!empty($person['passport_issue_date']) ? $person['passport_issue_date'] : null);
                        $personData['date_of_issue'] = $issueDate;
                        $personData['passport_issue_date'] = $issueDate;
                        $personData['dob'] = !empty($person['dob']) ? $person['dob'] : null;
                        $personData['passport_expiry_date'] = !empty($person['passport_expiry_date']) ? $person['passport_expiry_date'] : null;

                        $personData['ticket_status'] = !empty($person['ticket_status']) ? $person['ticket_status'] : 'on_ticket';

                        if ($request->hasFile("persons.{$index}.photo")) {
                            try {
                                $file = $request->file("persons.{$index}.photo");
                                $filename = time() . '_' . $index . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                                $file->move($uploadDir, $filename);
                                $personData['photo'] = 'uploads/booking_persons/' . $filename;
                            } catch (\Throwable $fe) {
                                Log::warning('Person photo upload skipped: ' . $fe->getMessage());
                            }
                        }

                        if ($request->hasFile("persons.{$index}.passport_image")) {
                            try {
                                $pFile = $request->file("persons.{$index}.passport_image");
                                $pFilename = 'pass_' . time() . '_' . $index . '_' . uniqid() . '.' . $pFile->getClientOriginalExtension();
                                $pFile->move($uploadDir, $pFilename);
                                $personData['passport_image'] = 'uploads/booking_persons/' . $pFilename;
                            } catch (\Throwable $pe) {
                                Log::warning('Person passport upload skipped: ' . $pe->getMessage());
                            }
                        }

                        $personData['father_name'] = !empty($person['father_name']) ? trim($person['father_name']) : null;
                        unset($personData['existing_photo'], $personData['existing_passport_image']);
                        $booking->persons()->create($personData);
                    }
                }
            }

            if ($request->has('hotels') && is_array($request->hotels)) {
                foreach ($request->hotels as $hotel) {
                    if (!empty($hotel['hotel_name'])) {
                        $hotelData = $hotel;
                        $hotelData['no_of_rooms'] = (!empty($hotel['no_of_rooms']) && is_numeric($hotel['no_of_rooms'])) ? (int)$hotel['no_of_rooms'] : 1;
                        $hotelData['no_of_nights'] = (!empty($hotel['no_of_nights']) && is_numeric($hotel['no_of_nights'])) ? (int)$hotel['no_of_nights'] : 1;
                        $hotelData['check_in'] = !empty($hotel['check_in']) ? $hotel['check_in'] : null;
                        $hotelData['check_out'] = !empty($hotel['check_out']) ? $hotel['check_out'] : null;
                        $hotelData['room_type'] = !empty($hotel['room_type']) ? $hotel['room_type'] : 'quad';
                        $hotelData['room_number'] = !empty($hotel['room_number']) ? trim($hotel['room_number']) : null;
                        $hotelData['gender'] = !empty($hotel['gender']) ? trim($hotel['gender']) : 'Any';
                        $hotelData['location'] = !empty($hotel['location']) ? $hotel['location'] : 'makkah';
                        $hotelData['allotment_basis'] = !empty($hotel['allotment_basis']) ? $hotel['allotment_basis'] : 'room';
                        $hotelData['meal_plan'] = !empty($hotel['meal_plan']) ? $hotel['meal_plan'] : 'Half Board';
                        $hotelData['hijri_check_in'] = !empty($hotel['hijri_check_in']) ? trim($hotel['hijri_check_in']) : null;
                        $hotelData['hijri_check_out'] = !empty($hotel['hijri_check_out']) ? trim($hotel['hijri_check_out']) : null;
                        if ($hotelData['allotment_basis'] === 'bed') {
                            $hotelData['no_of_beds'] = (!empty($hotel['no_of_beds']) && is_numeric($hotel['no_of_beds'])) ? (int)$hotel['no_of_beds'] : (int)$hotelData['no_of_rooms'];
                        } else {
                            $hotelData['no_of_beds'] = (!empty($hotel['no_of_beds']) && is_numeric($hotel['no_of_beds'])) ? (int)$hotel['no_of_beds'] : 0;
                        }
                        unset($hotelData['hotel_voucher']);
                        $booking->hotels()->create($hotelData);
                    }
                }
            }

            if ($request->has('transports') && is_array($request->transports)) {
                foreach ($request->transports as $transport) {
                    if (!empty($transport['route'])) {
                        $tData = $transport;
                        $tData['transport_type'] = !empty($transport['transport_type']) ? $transport['transport_type'] : 'bus';
                        $tData['notes'] = $transport['notes'] ?? null;
                        $booking->transports()->create($tData);
                    }
                }
            }

            if ($request->has('visas') && is_array($request->visas)) {
                foreach ($request->visas as $visa) {
                    if (!empty($visa['passport_number']) || !empty($visa['given_name'])) {
                        $vData = $visa;
                        $vData['status'] = !empty($visa['status']) ? $visa['status'] : 'pending';
                        $vData['date_of_birth'] = !empty($visa['date_of_birth']) ? $visa['date_of_birth'] : null;
                        $booking->visas()->create($vData);
                    }
                }
            }

            logUserActivity(
                'Booking Created',
                'Type: ' . $request->booking_for . ' | Package: ' . $booking->package_type . ' | Total: ' . $booking->total_amount,
                $booking->id,
                'Booking'
            );

            DB::commit();

            return redirect()->route('booking.index')->with('success', 'Booking created successfully!');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Booking store error: ' . $e->getMessage(), [
                'exception' => $e,
                'trace'     => $e->getTraceAsString(),
            ]);
            return back()->withInput()->with('error', 'Booking save failed: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $this->authorize('booking_view');
        $booking = Booking::with(['client', 'company', 'package', 'persons', 'hotels', 'transports', 'visas'])->findOrFail($id);
        return view('booking.show', compact('booking'));
    }

    public function edit($id)
    {
        if (isCompanyUser()) {
            if (!companyCan('booking_edit')) {
                abort(403, 'This action is unauthorized.');
            }
        } else {
            $this->authorize('booking_edit');
        }
        $booking   = Booking::with(['package', 'persons', 'hotels', 'transports', 'visas'])->findOrFail($id);
        if (isCompanyUser() && (int) $booking->company_id !== (int) getAuthCompanyId()) {
            abort(403, 'This action is unauthorized.');
        }
        if (isCompanyUser()) {
            $authCompanyId = getAuthCompanyId();
            $clients   = Client::where('status', 'active')->where('company_id', $authCompanyId)->get();
            $companies = Company::where('id', $authCompanyId)->get();
            $packages  = Package::with(['accommodations', 'transportFlights', 'transports', 'transportTrains'])
                ->where(function ($q) use ($authCompanyId) {
                    $q->where('company_id', $authCompanyId)
                      ->orWhereHas('companies', function ($cq) use ($authCompanyId) {
                          $cq->where('companies.id', $authCompanyId);
                      });
                })
                ->latest()
                ->get();
        } else {
            $clients   = Client::where('status', 'active')->get();
            $companies = Company::all();
            $packages  = Package::with(['accommodations', 'transportFlights', 'transports', 'transportTrains'])->latest()->get();
        }
        $years     = [date('Y'), date('Y') + 1, date('Y') + 2];
        $airlines  = \App\Models\Airline::all();
        $hotels    = \App\Models\Hotel::all();
        $roomTypes = \App\Models\RoomType::where('status', 'active')->orderBy('capacity')->get();

        $transactionsPaid = Transaction::where('client_id', $booking->client_id)
            ->where('status', 'confirmed')
            ->sum('amount');

        $bookingHbNumber = $booking->persons->pluck('hb_number')->filter()->first();
        if (empty($bookingHbNumber)) {
            $bookingHbNumber = \App\Models\BookingPerson::generateNextHbNumber($booking->id);
        }
        $vehicles  = \App\Models\Vehicle::where('status', 'active')->orderBy('vehicle_type')->orderBy('brand_name')->get();
        if ($vehicles->isEmpty()) {
            $vehicles = \App\Models\Vehicle::all();
        }
        $routes = \App\Models\Route::where('status', 'active')->orderBy('start_place')->get();
        if ($routes->isEmpty()) {
            $routes = \App\Models\Route::all();
        }
        $travelRoutes = \App\Models\TravelRoute::where('status', 'active')->orderBy('name')->get();
        if ($travelRoutes->isEmpty()) {
            $travelRoutes = \App\Models\TravelRoute::all();
        }

        return view('booking.edit', compact('booking', 'clients', 'companies', 'years', 'transactionsPaid', 'airlines', 'hotels', 'roomTypes', 'packages', 'bookingHbNumber', 'vehicles', 'routes', 'travelRoutes'));
    }

    public function update(Request $request, $id)
    {
        if (isCompanyUser()) {
            if (!companyCan('booking_edit')) {
                abort(403, 'This action is unauthorized.');
            }
        } else {
            $this->authorize('booking_edit');
        }
        $booking = Booking::findOrFail($id);
        if (isCompanyUser() && (int) $booking->company_id !== (int) getAuthCompanyId()) {
            abort(403, 'This action is unauthorized.');
        }

        // Sanitize package_type to lowercase before validation
        if ($request->has('package_type')) {
            $request->merge(['package_type' => strtolower(trim((string)$request->package_type)) ?: 'hajj']);
        }

        $request->validate([
            'booking_for'     => 'required|in:client,company,both',
            'client_id'       => 'required_if:booking_for,client,both|nullable|exists:clients,id',
            'company_id'      => 'required_if:booking_for,company,both|nullable|exists:companies,id',
            'package_id'      => 'nullable|exists:packages,id',
            'package_type'    => 'nullable|in:umrah,hajj,other',
            'camp'            => 'nullable|string|max:150',
            'qurbani_option'  => 'nullable|string|max:100',
            'qurbani_qty'     => 'nullable|integer|min:0',
            'qurbani_charges' => 'nullable|numeric|min:0',
        ]);

        // Calculate actual booking pax count
        $paxCount = 0;
        $explicitDeletedIds = [];
        if ($request->has('deleted_person_ids') && is_array($request->deleted_person_ids)) {
            $explicitDeletedIds = array_map('intval', $request->deleted_person_ids);
        }

        if ($request->has('persons') && is_array($request->persons)) {
            foreach ($request->persons as $p) {
                if (!empty($p['id']) && in_array((int)$p['id'], $explicitDeletedIds)) {
                    continue;
                }
                $name = !empty($p['full_name']) ? trim($p['full_name']) : trim(($p['given_name'] ?? '') . ' ' . ($p['surname'] ?? ''));
                if (!empty($name) || !empty($p['passport_number'])) {
                    $paxCount++;
                }
            }
        }
        if ($paxCount === 0) {
            $paxCount = max(1, (int) ($request->no_of_pax ?: 1));
        }

        // Validate Room Capacities - Block if room is full
        if ($request->has('hotels') && is_array($request->hotels)) {
            foreach ($request->hotels as $h) {
                $hotelName = trim($h['hotel_name'] ?? '');
                $roomNumber = trim($h['room_number'] ?? '');
                $roomType = $h['room_type'] ?? null;
                $checkIn = !empty($h['check_in']) ? $h['check_in'] : null;
                $checkOut = !empty($h['check_out']) ? $h['check_out'] : null;
                $location = $h['location'] ?? null;

                if (!empty($hotelName) && !empty($roomNumber)) {
                    $occ = \App\Models\HotelRoomCapacity::getRoomOccupancy($hotelName, $roomNumber, $roomType, $checkIn, $checkOut, $booking->id, $location);

                    if (($occ['occupied_beds'] + $paxCount) > $occ['capacity']) {
                        $available = max(0, $occ['capacity'] - $occ['occupied_beds']);
                        $errorMsg = "Cannot update booking: Room {$roomNumber} at {$hotelName} is FULL! (Capacity: {$occ['capacity']} beds, Already Booked: {$occ['occupied_beds']} beds, Available: {$available} beds, Booking Pax: {$paxCount}). Please select a different room or increase bed capacity in the Rooming List report.";
                        return back()->withInput()->with('error', $errorMsg);
                    }
                }
            }
        }

        $clientId  = in_array($request->booking_for, ['client', 'both'], true) ? $request->client_id : null;
        $companyId = in_array($request->booking_for, ['company', 'both'], true) ? $request->company_id : null;
        if (isCompanyUser() && !$companyId) {
            $companyId = getAuthCompanyId();
        }

        $packageCost    = (float) ($request->package_cost ?? 0);
        $noOfPax        = $paxCount > 0 ? $paxCount : max(1, (int) ($request->no_of_pax ?: 1));
        $visaCharges    = (float) ($request->visa_charges ?? 0);
        $flightCharges  = (float) ($request->flight_charges ?? 0);
        $otherCharges   = (float) ($request->other_charges ?? 0);
        $qurbaniCharges = (float) ($request->qurbani_charges ?? 0);
        $discount       = (float) ($request->discount ?? 0);
        $totalReceived  = (float) ($request->total_received ?? 0);

        // Sanitize room_breakdown so sharing sum does not exceed $noOfPax
        $roomBreakdown = $request->room_breakdown ?: null;
        if (is_array($roomBreakdown)) {
            $rbKeys = ['c_double_pax', 'c_triple_pax', 'c_quad_pax', 'a_double_pax', 'a_triple_pax', 'a_quad_pax'];
            $rbTotal = 0;
            foreach ($rbKeys as $k) {
                $rbTotal += (int) ($roomBreakdown[$k] ?? 0);
            }
            if ($rbTotal > $noOfPax) {
                $excess = $rbTotal - $noOfPax;
                foreach ($rbKeys as $k) {
                    if ($excess <= 0) break;
                    $val = (int) ($roomBreakdown[$k] ?? 0);
                    if ($val > 0) {
                        $sub = min($val, $excess);
                        $roomBreakdown[$k] = (string) ($val - $sub);
                        $excess -= $sub;
                    }
                }
            }
        }

        $total = ($packageCost * $noOfPax)
            + $visaCharges
            + $flightCharges
            + $otherCharges
            + $qurbaniCharges
            - $discount;
        $balance = $total - $totalReceived;


        $bookingData = array_merge(
            $request->except([
                'persons',
                'hotels',
                'transports',
                'visas',
                'flight_persons',
                '_token',
                '_method',
                'app_password',
                'app_password_plain',
                'deleted_person_ids'
            ]),
            [
                'package_id'      => $request->package_id ?: null,
                'client_id'       => $clientId,
                'company_id'      => $companyId,
                'package_type'    => $request->package_type ?? ($booking->package_type ?? 'hajj'),
                'camp'            => $request->camp ?: null,
                'room_breakdown'  => !empty($roomBreakdown) ? $roomBreakdown : null,
                'qurbani_option'  => $request->qurbani_option ?? 'not_included',
                'qurbani_qty'     => (int) ($request->qurbani_qty ?? 0),
                'qurbani_charges' => $qurbaniCharges,
                'package_cost'    => $packageCost,
                'no_of_pax'       => $noOfPax,
                'visa_charges'    => $visaCharges,
                'flight_charges'  => $flightCharges,
                'other_charges'   => $otherCharges,
                'discount'        => $discount,
                'total_received'  => $totalReceived,
                'total_amount'    => $total,
                'balance'         => $balance,
                'remarks'         => $request->remarks ?: null,
                'departure_date'  => !empty($request->departure_date) ? $request->departure_date : null,
                'arrival_date'    => !empty($request->arrival_date) ? $request->arrival_date : null,
                'departure_time'  => !empty($request->departure_time) ? $request->departure_time : null,
                'arrival_time'    => !empty($request->arrival_time) ? $request->arrival_time : null,
                'visa_dob'        => !empty($request->visa_dob) ? $request->visa_dob : null,
            ]
        );

        // Check if existing database record is missing an app password
        $currentPassword = $booking->getRawOriginal('app_password');
        if (empty($currentPassword) || trim((string)$currentPassword) === '') {
            $plainAppPassword = '123456@';
            $bookingData['app_password']       = Hash::make($plainAppPassword);
            $bookingData['app_password_plain'] = $plainAppPassword;
        }

        DB::beginTransaction();
        try {
            $booking->update($bookingData);

            // Collect IDs of submitted persons that still exist
            $submittedPersonIds = [];
            if ($request->has('persons') && is_array($request->persons)) {
                foreach ($request->persons as $p) {
                    if (!empty($p['id'])) {
                        $pId = (int)$p['id'];
                        if (!in_array($pId, $explicitDeletedIds)) {
                            $submittedPersonIds[] = $pId;
                        }
                    }
                }
            }

            // Delete persons that were removed (either explicitly or omitted from remaining persons)
            $personsToDelete = $booking->persons()
                ->where(function($q) use ($submittedPersonIds, $explicitDeletedIds) {
                    if (!empty($submittedPersonIds)) {
                        $q->whereNotIn('id', $submittedPersonIds);
                    }
                    if (!empty($explicitDeletedIds)) {
                        $q->orWhereIn('id', $explicitDeletedIds);
                    }
                })->get();

            foreach ($personsToDelete as $delPerson) {
                \App\Models\BookingPersonRoomAllocation::where('booking_person_id', $delPerson->id)->delete();
                \App\Models\PersonDocument::where('person_id', $delPerson->id)->delete();
                \App\Models\HajiGroupPerson::where('booking_person_id', $delPerson->id)->delete();
                \App\Models\QurbaniBatchHajji::where('booking_person_id', $delPerson->id)->delete();
                $delPerson->delete();
            }

            if ($request->has('persons') && is_array($request->persons)) {
                $uploadDir = public_path('uploads/booking_persons');
                if (!file_exists($uploadDir)) {
                    @mkdir($uploadDir, 0777, true);
                }

                // Determine unified HB number for all persons in this booking
                $bookingHbNumber = null;
                foreach ($request->persons as $p) {
                    if (!empty($p['hb_number'])) {
                        $bookingHbNumber = \App\Models\BookingPerson::formatHbNumber($p['hb_number']);
                        break;
                    }
                }
                if (empty($bookingHbNumber)) {
                    $bookingHbNumber = $booking->persons()->whereNotNull('hb_number')->where('hb_number', '!=', '')->value('hb_number');
                }
                if (empty($bookingHbNumber)) {
                    $bookingHbNumber = \App\Models\BookingPerson::generateNextHbNumber($booking->id);
                }
                $bookingHbNumber = \App\Models\BookingPerson::formatHbNumber($bookingHbNumber);

                foreach ($request->persons as $index => $p) {
                    $personId = !empty($p['id']) ? (int) $p['id'] : null;
                    if ($personId && in_array($personId, $explicitDeletedIds)) {
                        continue;
                    }

                    $name = !empty($p['full_name']) ? trim($p['full_name']) : trim(($p['given_name'] ?? '') . ' ' . ($p['surname'] ?? ''));
                    if (!empty($name) || !empty($p['passport_number'])) {
                        $pData = $p;
                        unset($pData['id']);
                        $pData['full_name'] = $name ?: 'Passenger';
                        $pData['given_name'] = !empty($p['given_name']) ? trim($p['given_name']) : null;
                        $pData['surname'] = !empty($p['surname']) ? trim($p['surname']) : null;
                        $pData['hb_number'] = $bookingHbNumber;
                        if (!empty($p['hajj_id'])) {
                            $pData['hajj_id'] = \App\Models\BookingPerson::formatHajjId($p['hajj_id'], $booking->id, $booking->company_id);
                        } else {
                            $pData['hajj_id'] = \App\Models\BookingPerson::generateNextHajjId($booking->id, $booking->company_id);
                        }
                        $issueDate = !empty($p['date_of_issue']) ? $p['date_of_issue'] : (!empty($p['passport_issue_date']) ? $p['passport_issue_date'] : null);
                        $pData['date_of_issue'] = $issueDate;
                        $pData['passport_issue_date'] = $issueDate;
                        $pData['dob'] = !empty($p['dob']) ? $p['dob'] : null;
                        $pData['passport_expiry_date'] = !empty($p['passport_expiry_date']) ? $p['passport_expiry_date'] : null;

                        $pData['ticket_status'] = !empty($p['ticket_status']) ? $p['ticket_status'] : 'on_ticket';

                        if ($request->hasFile("persons.{$index}.photo")) {
                            try {
                                $file = $request->file("persons.{$index}.photo");
                                $filename = time() . '_' . $index . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                                $file->move($uploadDir, $filename);
                                $pData['photo'] = 'uploads/booking_persons/' . $filename;
                            } catch (\Throwable $fe) {
                                Log::warning('Person photo upload skipped on update: ' . $fe->getMessage());
                            }
                        } elseif (!empty($p['existing_photo'])) {
                            $pData['photo'] = $p['existing_photo'];
                        }

                        if ($request->hasFile("persons.{$index}.passport_image")) {
                            try {
                                $pFile = $request->file("persons.{$index}.passport_image");
                                $pFilename = 'pass_' . time() . '_' . $index . '_' . uniqid() . '.' . $pFile->getClientOriginalExtension();
                                $pFile->move($uploadDir, $pFilename);
                                $pData['passport_image'] = 'uploads/booking_persons/' . $pFilename;
                            } catch (\Throwable $pe) {
                                Log::warning('Person passport upload skipped on update: ' . $pe->getMessage());
                            }
                        } elseif (!empty($p['existing_passport_image'])) {
                            $pData['passport_image'] = $p['existing_passport_image'];
                        }

                        unset($pData['existing_photo'], $pData['existing_passport_image']);

                        if ($personId) {
                            $existingPerson = $booking->persons()->where('id', $personId)->first();
                            if ($existingPerson) {
                                if (empty($pData['photo']) && !empty($existingPerson->photo)) {
                                    $pData['photo'] = $existingPerson->photo;
                                }
                                if (empty($pData['passport_image']) && !empty($existingPerson->passport_image)) {
                                    $pData['passport_image'] = $existingPerson->passport_image;
                                }
                                if (empty($p['hajj_id']) && !empty($existingPerson->hajj_id)) {
                                    $pData['hajj_id'] = $existingPerson->hajj_id;
                                }
                                $existingPerson->update($pData);
                                continue;
                            }
                        }

                        $booking->persons()->create($pData);
                    }
                }
            }

            $booking->hotels()->delete();
            if ($request->has('hotels') && is_array($request->hotels)) {
                foreach ($request->hotels as $h) {
                    if (!empty($h['hotel_name'])) {
                        $hData = $h;
                        $hData['no_of_rooms'] = (!empty($h['no_of_rooms']) && is_numeric($h['no_of_rooms'])) ? (int)$h['no_of_rooms'] : 1;
                        $hData['no_of_nights'] = (!empty($h['no_of_nights']) && is_numeric($h['no_of_nights'])) ? (int)$h['no_of_nights'] : 1;
                        $hData['check_in'] = !empty($h['check_in']) ? $h['check_in'] : null;
                        $hData['check_out'] = !empty($h['check_out']) ? $h['check_out'] : null;
                        $hData['room_type'] = !empty($h['room_type']) ? $h['room_type'] : 'quad';
                        $hData['room_number'] = !empty($h['room_number']) ? trim($h['room_number']) : null;
                        $hData['gender'] = !empty($h['gender']) ? trim($h['gender']) : 'Any';
                        $hData['location'] = !empty($h['location']) ? $h['location'] : 'makkah';
                        $hData['allotment_basis'] = !empty($h['allotment_basis']) ? $h['allotment_basis'] : 'room';
                        $hData['meal_plan'] = !empty($h['meal_plan']) ? $h['meal_plan'] : 'Half Board';
                        $hData['hijri_check_in'] = !empty($h['hijri_check_in']) ? trim($h['hijri_check_in']) : null;
                        $hData['hijri_check_out'] = !empty($h['hijri_check_out']) ? trim($h['hijri_check_out']) : null;
                        if ($hData['allotment_basis'] === 'bed') {
                            $hData['no_of_beds'] = (!empty($h['no_of_beds']) && is_numeric($h['no_of_beds'])) ? (int)$h['no_of_beds'] : (int)$hData['no_of_rooms'];
                        } else {
                            $hData['no_of_beds'] = (!empty($h['no_of_beds']) && is_numeric($h['no_of_beds'])) ? (int)$h['no_of_beds'] : 0;
                        }
                        unset($hData['hotel_voucher']);
                        $booking->hotels()->create($hData);
                    }
                }
            }

            $booking->transports()->delete();
            if ($request->has('transports') && is_array($request->transports)) {
                foreach ($request->transports as $t) {
                    if (!empty($t['route'])) {
                        $tData = $t;
                        $tData['transport_type'] = !empty($t['transport_type']) ? $t['transport_type'] : 'bus';
                        $tData['notes'] = $t['notes'] ?? null;
                        $booking->transports()->create($tData);
                    }
                }
            }

            $booking->visas()->delete();
            if ($request->has('visas') && is_array($request->visas)) {
                foreach ($request->visas as $v) {
                    if (!empty($v['passport_number']) || !empty($v['given_name'])) {
                        $vData = $v;
                        $vData['status'] = !empty($v['status']) ? $v['status'] : 'pending';
                        $vData['date_of_birth'] = !empty($v['date_of_birth']) ? $v['date_of_birth'] : null;
                        $booking->visas()->create($vData);
                    }
                }
            }

            logUserActivity('Booking Updated', 'Package: ' . $booking->package_type . ' | Total: ' . $booking->total_amount, $booking->id, 'Booking');

            DB::commit();

            return redirect()->route('booking.index')->with('success', 'Booking updated successfully!');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Booking update error: ' . $e->getMessage(), [
                'exception' => $e,
                'trace'     => $e->getTraceAsString(),
            ]);
            return back()->withInput()->with('error', 'Booking update failed: ' . $e->getMessage());
        }
    }

    public function editDetails($id)
    {
        if (isCompanyUser()) {
            if (!companyCan('booking_edit') && !companyCan('booking_view')) {
                abort(403, 'This action is unauthorized.');
            }
        } else {
            $this->authorize('booking_edit');
        }

        $booking = Booking::with(['client', 'company', 'package', 'persons', 'hotels', 'transports', 'visas'])->findOrFail($id);
        if (isCompanyUser() && (int) $booking->company_id !== (int) getAuthCompanyId()) {
            abort(403, 'This action is unauthorized.');
        }

        $packages = Package::with(['accommodations', 'transportFlights', 'transports', 'transportTrains'])->latest()->get();

        return view('booking.edit-details', compact('booking', 'packages'));
    }

    public function updateDetails(Request $request, $id)
    {
        if (isCompanyUser()) {
            if (!companyCan('booking_edit') && !companyCan('booking_view')) {
                abort(403, 'This action is unauthorized.');
            }
        } else {
            $this->authorize('booking_edit');
        }

        $booking = Booking::findOrFail($id);
        if (isCompanyUser() && (int) $booking->company_id !== (int) getAuthCompanyId()) {
            abort(403, 'This action is unauthorized.');
        }

        DB::beginTransaction();
        try {
            $flightData = [
                'departure_date'    => !empty($request->departure_date) ? $request->departure_date : null,
                'departure_flight'  => $request->departure_flight ?: null,
                'departure_time'    => !empty($request->departure_time) ? $request->departure_time : null,
                'departure_airline' => $request->departure_airline ?: null,
                'departure_pnr'     => $request->departure_pnr ?: null,
                'arrival_date'      => !empty($request->arrival_date) ? $request->arrival_date : null,
                'arrival_flight'    => $request->arrival_flight ?: null,
                'arrival_time'      => !empty($request->arrival_time) ? $request->arrival_time : null,
                'arrival_airline'   => $request->arrival_airline ?: null,
                'arrival_pnr'       => $request->arrival_pnr ?: null,
            ];

            if ($request->hasFile('flight_attachment')) {
                $flightData['flight_attachment'] = $request->file('flight_attachment')->store('bookings/flight_attachment', 'public');
            } elseif ($request->filled('old_flight_attachment')) {
                $flightData['flight_attachment'] = $request->old_flight_attachment;
            }

            $booking->update($flightData);

            // Sync Hotels
            $booking->hotels()->delete();
            if ($request->has('hotels') && is_array($request->hotels)) {
                foreach ($request->hotels as $idx => $h) {
                    if (!empty($h['hotel_name']) || !empty($h['location'])) {
                        $hData = $h;
                        unset($hData['old_hotel_voucher'], $hData['hotel_voucher']);
                        $hData['no_of_nights'] = max(1, (int) ($h['no_of_nights'] ?? 1));
                        $hData['no_of_rooms'] = max(1, (int) ($h['no_of_rooms'] ?? 1));
                        $hData['check_in'] = !empty($h['check_in']) ? $h['check_in'] : null;
                        $hData['check_out'] = !empty($h['check_out']) ? $h['check_out'] : null;
                        $hData['makkah_nights'] = isset($h['makkah_nights']) && $h['makkah_nights'] !== '' ? (int) $h['makkah_nights'] : null;
                        $hData['madinah_nights'] = isset($h['madinah_nights']) && $h['madinah_nights'] !== '' ? (int) $h['madinah_nights'] : null;

                        if ($request->hasFile("hotels.{$idx}.hotel_voucher")) {
                            $hData['hotel_voucher'] = $request->file("hotels.{$idx}.hotel_voucher")->store('bookings/hotels', 'public');
                        } elseif (!empty($h['old_hotel_voucher'])) {
                            $hData['hotel_voucher'] = $h['old_hotel_voucher'];
                        }

                        $booking->hotels()->create($hData);
                    }
                }
            }

            // Sync Transports
            $booking->transports()->delete();
            if ($request->has('transports') && is_array($request->transports)) {
                foreach ($request->transports as $idx => $t) {
                    if (!empty($t['route'])) {
                        $tData = $t;
                        unset($tData['old_transport_ticket'], $tData['transport_ticket']);
                        $tData['transport_type'] = !empty($t['transport_type']) ? $t['transport_type'] : 'bus';
                        $tData['notes'] = $t['notes'] ?? null;

                        if ($request->hasFile("transports.{$idx}.transport_ticket")) {
                            $tData['transport_ticket'] = $request->file("transports.{$idx}.transport_ticket")->store('bookings/transports', 'public');
                        } elseif (!empty($t['old_transport_ticket'])) {
                            $tData['transport_ticket'] = $t['old_transport_ticket'];
                        }

                        $booking->transports()->create($tData);
                    }
                }
            }

            // Sync Visas
            $booking->visas()->delete();
            if ($request->has('visas') && is_array($request->visas)) {
                foreach ($request->visas as $idx => $v) {
                    if (!empty($v['passport_number']) || !empty($v['given_name'])) {
                        $vData = $v;
                        unset($vData['old_visa_attachment'], $vData['visa_attachment']);
                        $vData['status'] = !empty($v['status']) ? $v['status'] : 'pending';
                        $vData['date_of_birth'] = !empty($v['date_of_birth']) ? $v['date_of_birth'] : null;

                        if ($request->hasFile("visas.{$idx}.visa_attachment")) {
                            $vData['visa_attachment'] = $request->file("visas.{$idx}.visa_attachment")->store('bookings/visas', 'public');
                        } elseif (!empty($v['old_visa_attachment'])) {
                            $vData['visa_attachment'] = $v['old_visa_attachment'];
                        }

                        $booking->visas()->create($vData);
                    }
                }
            }

            logUserActivity('Booking Service Details Updated', 'Booking #' . ($booking->booking_number ?? $booking->id), $booking->id, 'Booking');

            DB::commit();

            return redirect()->route('booking.show', $booking->id)->with('success', 'Booking service details updated successfully!');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Booking updateDetails error: ' . $e->getMessage(), [
                'exception' => $e,
                'trace'     => $e->getTraceAsString(),
            ]);
            return back()->withInput()->with('error', 'Failed to update service details: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $this->authorize('booking_trash');
        $booking = Booking::with(['client', 'company'])->findOrFail($id);

        logUserActivity(
            'Booking Deleted',
            'Client: ' . ($booking->client->name ?? $booking->company->name ?? 'N/A') . ' | Package: ' . $booking->package_type,
            $booking->id,
            'Booking'
        );

        $booking->delete();

        return redirect()->route('booking.index')->with('success', 'Moved to trash.');
    }

    public function trash()
    {
        $this->authorize('booking_trash_view');
        $bookings = Booking::onlyTrashed()->with(['client', 'company'])->latest()->get();
        return view('booking.trash', compact('bookings'));
    }

    public function restore($id)
    {
        $this->authorize('booking_restore');
        $booking = Booking::onlyTrashed()->with(['client', 'company'])->findOrFail($id);
        $booking->restore();

        logUserActivity(
            'Booking Restored',
            'Client: ' . ($booking->client->name ?? $booking->company->name ?? 'N/A') . ' | Package: ' . $booking->package_type,
            $booking->id,
            'Booking'
        );

        return redirect()->route('booking.index')->with('success', 'Booking restored.');
    }

    public function agreement(Booking $booking)
    {
        $booking->load(['client', 'company', 'persons', 'hotels', 'transports', 'visas']);
        return view('booking.agreement', compact('booking'));
    }

    public function hajjIdCard(Booking $booking)
    {
        if (isCompanyUser()) {
            if (!companyCan('booking_view') && !companyCan('booking_show')) {
                abort(403, 'This action is unauthorized.');
            }
            if ((int) $booking->company_id !== (int) getAuthCompanyId()) {
                abort(403, 'This action is unauthorized.');
            }
        } else {
            $this->authorize('booking_show');
        }

        $booking->load(['client', 'company', 'package.maktabAddress', 'persons', 'hotels', 'transports']);
        return view('booking.hajj-id-card', compact('booking'));
    }

    public function liveEpass(Request $request, Booking $booking)
    {
        $personId = (int) $request->query('person', 0);
        $token    = (string) $request->query('token', '');
        $expected = hash_hmac('sha256', $booking->id . '|' . $personId, config('app.key'));

        if (!$token || !hash_equals($expected, $token)) {
            abort(403, 'Invalid or expired Hajj E-Pass QR code.');
        }

        $booking->load(['client', 'company', 'package.maktabAddress', 'persons', 'hotels', 'transports']);
        $person = $personId > 0
            ? ($booking->persons->firstWhere('id', $personId) ?? $booking->persons->first())
            : $booking->persons->first();

        return view('booking.epass', compact('booking', 'person'));
    }

    public function quickStatusUpdate(Request $request, $id)
    {
        if (isCompanyUser()) {
            abort(403, 'This action is unauthorized.');
        }
        $user = auth('web')->user();
        if (!$user || (!$user->isAdmin() && !$user->canApproveOrManage() && !$user->can('booking_edit'))) {
            $this->authorize('booking_edit');
        }

        $request->validate([
            'status' => 'required|in:pending,approved,confirmed,rejected,cancelled',
        ]);

        $booking = Booking::findOrFail($id);
        $newStatus = $request->status;

        $updateData = ['status' => $newStatus];
        if (in_array($newStatus, ['approved', 'confirmed'], true)) {
            $updateData['status'] = 'approved';
            $updateData['is_first_approved'] = 1;
            $updateData['is_final_approved'] = 1;
        } elseif ($newStatus === 'pending') {
            $updateData['is_first_approved'] = 0;
            $updateData['is_final_approved'] = 0;
        } else {
            $updateData['is_final_approved'] = 0;
        }

        $booking->update($updateData);

        logUserActivity(
            'Booking Status Updated',
            'Booking #' . ($booking->booking_number ?? $booking->id) . ' status changed to ' . ucfirst($updateData['status']),
            $booking->id,
            'Booking',
            $booking->company_id
        );

        return back()->with('success', 'Booking status updated to ' . ucfirst($updateData['status']) . '.');
    }

    private function resolveStoredFilePath(?string $rawPath): ?string
    {
        if (empty($rawPath)) {
            return null;
        }
        $clean = ltrim(str_replace('\\', '/', trim($rawPath)), '/');
        $candidates = [
            public_path($clean),
            public_path('storage/' . $clean),
            storage_path('app/public/' . $clean),
            storage_path('app/' . $clean),
        ];
        foreach ($candidates as $path) {
            if (is_file($path) && is_readable($path)) {
                return $path;
            }
        }
        return null;
    }

    public function downloadDocument(Booking $booking, \App\Models\BookingPerson $person, string $field)
    {
        if (isCompanyUser() && (int) $booking->company_id !== (int) getAuthCompanyId()) {
            abort(403, 'This action is unauthorized.');
        }

        $allowed = ['photo', 'passport_photo', 'passport_image', 'cnic_front', 'cnic_back', 'medical_certificate'];
        if (!in_array($field, $allowed, true) || (int) $person->booking_id !== (int) $booking->id) {
            abort(404);
        }

        $fullPath = $this->resolveStoredFilePath($person->{$field} ?? null);
        if (!$fullPath) {
            return back()->with('error', 'Document file not found.');
        }

        $ext = pathinfo($fullPath, PATHINFO_EXTENSION) ?: 'bin';
        $safeName = preg_replace('/[^A-Za-z0-9_-]+/', '_', ($person->full_name ?: 'person') . '_' . $field) . '.' . $ext;
        return response()->download($fullPath, $safeName);
    }

    public function downloadZip(Booking $booking)
    {
        if (isCompanyUser() && (int) $booking->company_id !== (int) getAuthCompanyId()) {
            abort(403, 'This action is unauthorized.');
        }

        $booking->load(['persons', 'hotels', 'transports', 'visas']);
        $filesToZip = [];

        if ($p = $this->resolveStoredFilePath($booking->flight_attachment ?? null)) {
            $filesToZip['flight_attachment_' . basename($p)] = $p;
        }
        if ($p = $this->resolveStoredFilePath($booking->payment_proof ?? null)) {
            $filesToZip['payment_proof_' . basename($p)] = $p;
        }

        foreach ($booking->persons as $idx => $person) {
            $pFolder = 'persons/' . ($idx + 1) . '_' . preg_replace('/[^A-Za-z0-9_-]+/', '_', $person->full_name ?: 'pilgrim');
            foreach (['photo', 'passport_photo', 'passport_image', 'cnic_front', 'cnic_back', 'medical_certificate'] as $field) {
                if ($fullPath = $this->resolveStoredFilePath($person->{$field} ?? null)) {
                    $ext = pathinfo($fullPath, PATHINFO_EXTENSION) ?: 'bin';
                    $filesToZip["{$pFolder}/{$field}.{$ext}"] = $fullPath;
                }
            }
        }

        foreach ($booking->hotels as $idx => $hotel) {
            if ($fullPath = $this->resolveStoredFilePath($hotel->hotel_voucher ?? null)) {
                $filesToZip['hotels/' . ($idx + 1) . '_' . basename($fullPath)] = $fullPath;
            }
        }

        foreach ($booking->transports as $idx => $transport) {
            if ($fullPath = $this->resolveStoredFilePath($transport->transport_ticket ?? null)) {
                $filesToZip['transports/' . ($idx + 1) . '_' . basename($fullPath)] = $fullPath;
            }
        }

        foreach ($booking->visas as $idx => $visa) {
            if ($fullPath = $this->resolveStoredFilePath($visa->visa_attachment ?? null)) {
                $filesToZip['visas/' . ($idx + 1) . '_' . basename($fullPath)] = $fullPath;
            }
        }

        if (empty($filesToZip)) {
            return back()->with('error', 'No uploaded documents found for this booking.');
        }

        if (!class_exists(\ZipArchive::class)) {
            return back()->with('error', 'ZIP extension is not enabled on the server.');
        }

        $zipFileName = 'Booking_' . preg_replace('/[^A-Za-z0-9_-]+/', '_', $booking->booking_number ?? ('BK-' . $booking->id)) . '_Docs.zip';
        $tmpZip = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('bk_zip_', true) . '.zip';

        $zip = new \ZipArchive();
        if ($zip->open($tmpZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return back()->with('error', 'Unable to create ZIP archive.');
        }

        foreach ($filesToZip as $entryName => $diskPath) {
            $zip->addFile($diskPath, $entryName);
        }
        $zip->close();

        return response()->download($tmpZip, $zipFileName)->deleteFileAfterSend(true);
    }

    public function saveAgreementSignature(Request $request)
    {
        $booking = Booking::findOrFail($request->booking_id);

        $signature = str_replace('data:image/png;base64,', '', $request->signature);
        $signature = str_replace(' ', '+', $signature);

        $fileName = 'signatures/' . uniqid() . '.png';

        Storage::disk('public')->put($fileName, base64_decode($signature));

        $booking->update(['agreement_signature' => $fileName]);

        return response()->json(['success' => true, 'path' => $fileName]);
    }

    public function pdf($id)
    {
        if (isCompanyUser()) {
            if (!companyCan('booking_show') && !companyCan('booking_view')) {
                abort(403, 'This action is unauthorized.');
            }
        } else {
            $this->authorize('booking_show');
        }

        $booking = Booking::with([
            'client',
            'company.addresses',
            'company.contactNumbers',
            'company.emails',
            'company.licenses',
            'package.accommodations',
            'package.transports',
            'package.transportFlights',
            'persons',
            'hotels',
            'transports',
            'visas',
        ])->findOrFail($id);

        if (isCompanyUser() && (int) $booking->company_id !== (int) getAuthCompanyId()) {
            abort(403, 'This action is unauthorized.');
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('booking.pdf', compact('booking'))
            ->setPaper('a4', 'portrait')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', true);

        $fileName = 'Hajj-Application-' . ($booking->booking_number ?? ('BK-' . $booking->id)) . '.pdf';
        return $pdf->download($fileName);
    }

    public function voucher(Booking $booking)
    {
        if (isCompanyUser()) {
            if (!companyCan('booking_show') && !companyCan('booking_view')) {
                abort(403, 'This action is unauthorized.');
            }
            if ((int) $booking->company_id !== (int) getAuthCompanyId()) {
                abort(403, 'This action is unauthorized.');
            }
        } else {
            $this->authorize('booking_show');
        }
        $booking->load([
            'client',
            'company.addresses',
            'company.contactNumbers',
            'company.emails',
            'company.licenses',
            'package.accommodations',
            'package.transports',
            'package.transportFlights',
            'persons',
            'hotels',
            'transports',
            'visas'
        ]);
        return view('booking.voucher', compact('booking'));
    }

    /**
     * Delete a single person from booking (e.g. from booking details)
     */
    public function deletePerson($bookingId, $personId)
    {
        $booking = Booking::findOrFail($bookingId);
        $person = \App\Models\BookingPerson::where('booking_id', $booking->id)->where('id', $personId)->firstOrFail();

        if ($booking->persons()->count() <= 1) {
            return back()->with('error', 'Cannot remove passenger: A booking must have at least one passenger.');
        }

        $personName = $person->full_name;

        // Clean up child allocations and linked records for this person
        \App\Models\BookingPersonRoomAllocation::where('booking_person_id', $person->id)->delete();
        \App\Models\PersonDocument::where('person_id', $person->id)->delete();
        \App\Models\HajiGroupPerson::where('booking_person_id', $person->id)->delete();
        \App\Models\QurbaniBatchHajji::where('booking_person_id', $person->id)->delete();

        $person->delete();

        // Update pax count
        $newPax = max(1, $booking->persons()->count());
        $booking->no_of_pax = $newPax;

        // Sanitize room_breakdown so room sharing sum does not exceed newPax
        if (!empty($booking->room_breakdown) && is_array($booking->room_breakdown)) {
            $rb = $booking->room_breakdown;
            $rbKeys = ['c_double_pax', 'c_triple_pax', 'c_quad_pax', 'a_double_pax', 'a_triple_pax', 'a_quad_pax'];
            $rbTotal = 0;
            foreach ($rbKeys as $k) {
                $rbTotal += (int) ($rb[$k] ?? 0);
            }
            if ($rbTotal > $newPax) {
                $excess = $rbTotal - $newPax;
                foreach ($rbKeys as $k) {
                    if ($excess <= 0) break;
                    $val = (int) ($rb[$k] ?? 0);
                    if ($val > 0) {
                        $sub = min($val, $excess);
                        $rb[$k] = (string) ($val - $sub);
                        $excess -= $sub;
                    }
                }
                $booking->room_breakdown = $rb;
            }
        }

        // Recalculate total if package cost is set
        if (!empty($booking->package_cost) && $booking->package_cost > 0) {
            $total = ($booking->package_cost * $newPax)
                + ($booking->visa_charges ?? 0)
                + ($booking->flight_charges ?? 0)
                + ($booking->other_charges ?? 0)
                + ($booking->qurbani_charges ?? 0)
                - ($booking->discount ?? 0);
            $booking->total_amount = $total;
            $booking->balance = $total - ($booking->total_received ?? 0);
        }
        $booking->save();

        return back()->with('success', "Passenger {$personName} removed from booking successfully.");
    }
}

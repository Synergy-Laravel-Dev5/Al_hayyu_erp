<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingPerson;
use App\Models\AppPanel\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClientBookingController extends Controller
{
    /**
     * Get all bookings associated with the logged-in client.
     */
    public function index(Request $request)
    {
        $user = $request->user() ?: Auth::guard('app_user')->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated'
            ], 401);
        }

        $bookings = $this->getUserBookingsQuery($user)
            ->with(['company', 'package.accommodations.hotel', 'package.maktabAddress', 'persons', 'hotels', 'visas', 'transports', 'transactions'])
            ->latest()
            ->get();

        $formatted = $bookings->map(function ($booking) use ($user) {
            return $this->formatBookingSummary($booking, $user);
        });

        return response()->json([
            'success'  => true,
            'count'    => $formatted->count(),
            'bookings' => $formatted,
            'data'     => $formatted,
        ]);
    }

    /**
     * Get single full booking details with flights, hotels, visas, passengers, and ledger.
     */
    public function show($id, Request $request)
    {
        $user = $request->user() ?: Auth::guard('app_user')->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated'
            ], 401);
        }

        $booking = Booking::with([
            'company',
            'package.accommodations.hotel',
            'package.transports',
            'package.transportFlights',
            'package.transportTrains',
            'package.terms',
            'package.maktabAddress',
            'package.giveaways',
            'package.trainingSessions',
            'persons',
            'hotels',
            'transports',
            'visas',
            'transactions'
        ])->find($id);

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'booking' => $this->formatFullBooking($booking, $user),
            'data'    => $this->formatFullBooking($booking, $user),
        ]);
    }

    /**
     * Get the latest/active booking details for the logged-in client directly.
     */
    public function activeBooking(Request $request)
    {
        $user = $request->user() ?: Auth::guard('app_user')->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated'
            ], 401);
        }

        $booking = $this->getUserBookingsQuery($user)
            ->with([
                'company',
                'package.accommodations.hotel',
                'package.transports',
                'package.transportFlights',
                'package.transportTrains',
                'package.terms',
                'package.maktabAddress',
                'package.giveaways',
                'package.trainingSessions',
                'persons',
                'hotels',
                'transports',
                'visas',
                'transactions'
            ])
            ->latest()
            ->first();

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'No active booking found for this account.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'booking' => $this->formatFullBooking($booking, $user),
            'data'    => $this->formatFullBooking($booking, $user),
        ]);
    }

    /**
     * Query helper to find bookings by email, passport, cnic, or client_id.
     */
    protected function getUserBookingsQuery(User $user)
    {
        $email    = strtolower(trim($user->email ?? ''));
        $passport = !empty($user->passport) ? trim($user->passport) : null;
        $cnic     = !empty($user->cnic) ? trim($user->cnic) : null;
        $phone    = !empty($user->phone) ? trim($user->phone) : null;

        // Get booking IDs from booking_persons
        $personBookingIds = BookingPerson::where(function ($q) use ($email, $passport, $cnic, $phone) {
            if ($email) {
                $q->orWhere('email', $email);
            }
            if ($passport) {
                $q->orWhere('passport_number', $passport);
            }
            if ($cnic) {
                $cnicClean = preg_replace('/\D/', '', $cnic);
                $cnicFmt = formatCnic($cnic);
                $q->orWhereIn('cnic', array_unique(array_filter([$cnic, $cnicClean, $cnicFmt])));
            }
            if ($phone) {
                $q->orWhere('phone', $phone);
            }
        })->pluck('booking_id')->toArray();

        return Booking::where(function ($q) use ($personBookingIds, $passport, $cnic, $phone) {
            $hasCondition = false;

            if (!empty($personBookingIds)) {
                $q->whereIn('id', $personBookingIds);
                $hasCondition = true;
            }

            if ($passport) {
                $hasCondition ? $q->orWhere('passport_number', $passport) : $q->where('passport_number', $passport);
                $hasCondition = true;
            }
            if ($cnic) {
                $cnicClean = preg_replace('/\D/', '', $cnic);
                $cnicFmt = formatCnic($cnic);
                $cnicValues = array_unique(array_filter([$cnic, $cnicClean, $cnicFmt]));
                $hasCondition ? $q->orWhereIn('cnic', $cnicValues) : $q->whereIn('cnic', $cnicValues);
                $hasCondition = true;
            }
            if ($phone) {
                $hasCondition ? $q->orWhere('phone', $phone) : $q->where('phone', $phone);
                $hasCondition = true;
            }

            if (!$hasCondition) {
                $q->whereRaw('1 = 0');
            }
        });
    }

    /**
     * Format a summary card of the booking.
     */
    protected function formatBookingSummary(Booking $booking, User $user)
    {
        // Find matching person
        $matchingPerson = $booking->persons->first(function ($p) use ($user) {
            $userCnicClean = preg_replace('/\D/', '', (string)($user->cnic ?? ''));
            $pCnicClean = preg_replace('/\D/', '', (string)($p->cnic ?? ''));
            return (strtolower(trim($p->email ?? '')) === strtolower(trim($user->email)))
                || (!empty($user->passport) && $p->passport_number === $user->passport)
                || (!empty($user->cnic) && ($p->cnic === $user->cnic || (!empty($userCnicClean) && $userCnicClean === $pCnicClean)));
        }) ?: $booking->persons->first();

        return [
            'id'             => $booking->id,
            'booking_number' => $booking->booking_number ?? ('BK-' . $booking->id),
            'package_name'   => $booking->package_name ?? ($booking->package->name ?? 'Hajj Package'),
            'package_year'   => $booking->package_year ?? date('Y'),
            'package_type'   => $booking->package_type ?? 'hajj',
            'status'         => $booking->status ?? 'pending',
            'no_of_pax'      => $booking->no_of_pax ?? $booking->persons->count(),
            'voucher_number' => $booking->voucher_number,
            'card_number'    => $booking->card_number,
            'hajj_app_no'    => $matchingPerson?->hajj_app_no,
            'passenger_name' => $matchingPerson?->full_name ?? $user->name,
            'passport_number'=> $matchingPerson?->passport_number ?? $user->passport,
            'company_name'   => $booking->company->company_name ?? ($booking->company->name ?? 'Al-Afuw Munazzam'),
            'departure_date' => $booking->departure_date,
            'arrival_date'   => $booking->arrival_date,
            'camp'           => $booking->package?->accommodations?->whereNotNull('camp')->pluck('camp')->first(),
            'maktab_number'  => $booking->package?->maktab_number,
            'total_amount'   => (float) $booking->total_amount,
            'total_paid'     => (float) $booking->total_paid,
            'balance'        => (float) $booking->balance,
            'created_at'     => $booking->created_at ? $booking->created_at->toIso8601String() : null,
        ];
    }

    /**
     * Format full comprehensive booking object.
     */
    protected function formatFullBooking(Booking $booking, User $user)
    {
        // Matching pilgrim
        $myPerson = $booking->persons->first(function ($p) use ($user) {
            $userCnicClean = preg_replace('/\D/', '', (string)($user->cnic ?? ''));
            $pCnicClean = preg_replace('/\D/', '', (string)($p->cnic ?? ''));
            return (strtolower(trim($p->email ?? '')) === strtolower(trim($user->email)))
                || (!empty($user->passport) && $p->passport_number === $user->passport)
                || (!empty($user->cnic) && ($p->cnic === $user->cnic || (!empty($userCnicClean) && $userCnicClean === $pCnicClean)));
        }) ?: $booking->persons->first();

        // Format Company
        $companyData = null;
        if ($booking->company) {
            $c = $booking->company;
            $companyData = [
                'id'           => $c->id,
                'name'         => $c->name,
                'company_name' => $c->company_name ?? $c->name,
                'email'        => $c->email,
                'phone'        => $c->phone,
                'address'      => $c->address,
                'logo_url'     => $c->logo ? asset('storage/' . $c->logo) : null,
            ];
        }

        // Format My Profile in this booking
        $myProfile = null;
        if ($myPerson) {
            $myProfile = [
                'id'                   => $myPerson->id,
                'full_name'            => $myPerson->full_name,
                'surname'              => $myPerson->surname,
                'given_name'           => $myPerson->given_name,
                'father_name'          => $myPerson->father_name,
                'dob'                  => $myPerson->dob,
                'gender'               => $myPerson->gender,
                'city'                 => $myPerson->city,
                'blood_group'          => $myPerson->blood_group,
                'passport_number'      => $myPerson->passport_number,
                'passport_issue_date'  => $myPerson->passport_issue_date,
                'passport_expiry_date' => $myPerson->passport_expiry_date,
                'cnic'                 => $myPerson->cnic,
                'hajj_app_no'          => $myPerson->hajj_app_no,
                'phone'                => $myPerson->phone,
                'email'                => $myPerson->email,
                'nominee_name'         => $myPerson->nominee_name,
                'nominee_relation'     => $myPerson->nominee_relation,
                'nominee_cnic'         => $myPerson->nominee_cnic,
                'nominee_mobile'       => $myPerson->nominee_mobile,
                'documents'            => [
                    'photo'               => $this->getPublicUrl($myPerson->photo),
                    'passport_photo'      => $this->getPublicUrl($myPerson->passport_photo),
                    'cnic_front'          => $this->getPublicUrl($myPerson->cnic_front),
                    'cnic_back'           => $this->getPublicUrl($myPerson->cnic_back),
                    'medical_certificate' => $this->getPublicUrl($myPerson->medical_certificate),
                ]
            ];
        }

        // Format all Passengers in this booking
        $passengers = $booking->persons->map(function ($p) {
            return [
                'id'              => $p->id,
                'full_name'       => $p->full_name,
                'surname'         => $p->surname,
                'given_name'      => $p->given_name,
                'father_name'     => $p->father_name,
                'gender'          => $p->gender,
                'passport_number' => $p->passport_number,
                'cnic'            => $p->cnic,
                'hajj_app_no'     => $p->hajj_app_no,
                'phone'           => $p->phone,
                'photo_url'       => $this->getPublicUrl($p->photo),
            ];
        });

        // Format Hotels
        $hotels = $booking->hotels->map(function ($h) {
            return [
                'id'            => $h->id,
                'location'      => ucfirst($h->location ?? 'Hotel'),
                'hotel_name'    => $h->hotel_name,
                'no_of_nights'  => $h->no_of_nights,
                'room_type'     => ucfirst($h->room_type ?? 'Standard'),
                'no_of_rooms'   => $h->no_of_rooms,
                'check_in'      => $h->check_in,
                'check_out'     => $h->check_out,
                'voucher_url'   => $this->getPublicUrl($h->hotel_voucher),
            ];
        });

        // Format Flights
        $flights = [
            'departure' => [
                'date'        => $booking->departure_date,
                'flight_no'   => $booking->departure_flight,
                'time'        => $booking->departure_time,
                'airline'     => $booking->departure_airline,
                'pnr'         => $booking->departure_pnr,
            ],
            'arrival' => [
                'date'        => $booking->arrival_date,
                'flight_no'   => $booking->arrival_flight,
                'time'        => $booking->arrival_time,
                'airline'     => $booking->arrival_airline,
                'pnr'         => $booking->arrival_pnr,
            ],
            'attachment_url' => $this->getPublicUrl($booking->flight_attachment),
        ];

        // Format Ground Transports
        $transports = $booking->transports->map(function ($t) {
            return [
                'id'             => $t->id,
                'route'          => $t->route,
                'transport_type' => ucfirst(str_replace('_', ' ', $t->transport_type ?? 'Bus')),
                'notes'          => $t->notes,
                'ticket_url'     => $this->getPublicUrl($t->transport_ticket),
            ];
        });

        // Format Visas
        $visas = $booking->visas->map(function ($v) {
            return [
                'id'              => $v->id,
                'passport_number' => $v->passport_number,
                'given_name'      => $v->given_name,
                'company'         => $v->company,
                'send_to'         => $v->send_to,
                'status'          => $v->status ?? 'Approved',
                'attachment_url'  => $this->getPublicUrl($v->visa_attachment),
            ];
        });

        // Format Financials & Transactions
        $transactions = $booking->transactions->map(function ($tr) {
            $proof = $tr->proof_of_payment;
            $proofUrl = null;
            if ($proof) {
                if (file_exists(public_path('assets/images/transaction_proofs/' . $proof))) {
                    $proofUrl = asset('assets/images/transaction_proofs/' . $proof);
                } else {
                    $proofUrl = $this->getPublicUrl($proof);
                }
            }

            return [
                'id'                   => $tr->id,
                'transaction_id'       => $tr->transaction_id ?? ('TRX-' . $tr->id),
                'amount'               => (float) $tr->amount,
                'payment_type'         => ucfirst($tr->payment_type ?? 'Cash'),
                'payment_mode'         => ucfirst($tr->payment_type ?? $tr->payment_mode ?? 'Cash'),
                'payment_date'         => $tr->payment_date ? \Carbon\Carbon::parse($tr->payment_date)->format('Y-m-d') : ($tr->created_at ? $tr->created_at->format('Y-m-d') : null),
                'reference_number'     => $tr->reference_number,
                'proof_of_payment_url' => $proofUrl,
                'notes'                => $tr->notes,
                'status'               => $tr->status ?? 'confirmed',
                'date'                 => $tr->payment_date ? \Carbon\Carbon::parse($tr->payment_date)->format('Y-m-d') : ($tr->created_at ? $tr->created_at->format('Y-m-d') : null),
            ];
        });

        $financials = [
            'package_cost'            => (float) $booking->package_cost,
            'extra_facilities_amount' => (float) $booking->extra_facilities_amount,
            'discount'                => (float) $booking->discount,
            'discount_reason'         => $booking->discount_reason,
            'total_amount'            => (float) $booking->total_amount,
            'total_received'          => (float) $booking->total_received,
            'total_paid'              => (float) $booking->total_paid,
            'balance'                 => (float) $booking->balance,
            'payment_mode'            => $booking->payment_mode,
            'receipt_no'              => $booking->receipt_no,
            'payment_proof_url'       => $this->getPublicUrl($booking->payment_proof),
            'transactions'            => $transactions,
        ];

        // Format Package Facilities & Maktab Info & Accommodations (Mina, Arafat, Camps, Hotels, Azizia)
        $packageInfo = null;
        $packageAccommodations = [];
        $minaCamp = null;
        $arafatCamp = null;

        if ($booking->package) {
            $p = $booking->package;

            if ($p->accommodations) {
                $packageAccommodations = $p->accommodations->map(function ($acc) {
                    return [
                        'id'                     => $acc->id,
                        'place'                  => ucfirst($acc->place ?? 'Makkah'),
                        'accommodation_type'     => ucfirst($acc->accommodation_type ?? 'Hotel'),
                        'saudi_star_rating'      => $acc->saudi_star_rating ? (string) $acc->saudi_star_rating : null,
                        'hotel_name'             => $acc->hotel ? $acc->hotel->name : ($acc->hotel ?? null),
                        'distance_meters'        => $acc->distance ? (int) $acc->distance : null,
                        'camp'                   => $acc->camp,
                        'arafat'                 => $acc->arafat,
                        'sharing'                => $acc->sharing,
                        'sharing_type'           => $acc->sharing_type ? ucfirst($acc->sharing_type) : null,
                        'bedding'                => $acc->bedding,
                        'nights'                 => $acc->nights ?? $acc->days,
                        'days'                   => $acc->days,
                        'check_in'               => $acc->check_in ? $acc->check_in->format('Y-m-d') : null,
                        'check_out'              => $acc->check_out ? $acc->check_out->format('Y-m-d') : null,
                        'azizia_date'            => $acc->azizia_date ? $acc->azizia_date->format('Y-m-d') : null,
                        'food_package'           => $acc->food_package,
                        'shuttle'                => $acc->shuttle,
                        'makkah_ziarat'          => $acc->makkah_ziarat,
                        'madinah_ziarat'         => $acc->madinah_ziarat,
                        'group_ziarat'           => $acc->group_ziarat,
                        'religious_lectures'     => $acc->religious_lectures,
                        'distribution'           => $acc->distribution,
                        'note'                   => $acc->note,
                    ];
                });

                // Extract Mina Camp info if present
                $minaAcc = $p->accommodations->first(function ($a) {
                    return strtolower($a->place ?? '') === 'mina' || !empty($a->camp);
                });
                if ($minaAcc) {
                    $minaCamp = [
                        'place'       => 'Mina',
                        'camp_number' => $minaAcc->camp,
                        'sharing'     => $minaAcc->sharing_type ?? $minaAcc->sharing,
                        'bedding'     => $minaAcc->bedding,
                        'nights'      => $minaAcc->nights ?? $minaAcc->days,
                        'food'        => $minaAcc->food_package,
                        'shuttle'     => $minaAcc->shuttle,
                    ];
                }

                // Extract Arafat Tent info if present
                $arafatAcc = $p->accommodations->first(function ($a) {
                    return strtolower($a->place ?? '') === 'arafat' || !empty($a->arafat);
                });
                if ($arafatAcc) {
                    $arafatCamp = [
                        'place'     => 'Arafat',
                        'tent_info' => $arafatAcc->arafat,
                        'food'      => $arafatAcc->food_package,
                        'shuttle'   => $arafatAcc->shuttle,
                    ];
                }
            }

            $packageInfo = [
                'id'             => $p->id,
                'name'           => $p->name,
                'code'           => $p->code,
                'year'           => $p->year,
                'maktab'         => $p->maktab,
                'maktab_number'  => $p->maktab_number,
                'maktab_address' => $p->maktabAddress?->maktab_address,
                'office_address' => $p->maktabAddress?->office_address,
                'zone'           => $p->zone,
                'food_included'  => (bool) $p->food_included,
                'ticket_included'=> (bool) $p->ticket_included,
                'qurbani_included'=>(bool) $p->qurbani_included,
                'giveaways'      => $p->giveaways->pluck('name'),
                'accommodations' => $packageAccommodations,
                'training_sessions' => $p->trainingSessions->map(function ($ts) {
                    return [
                        'title'    => $ts->title ?? $ts->name,
                        'date'     => $ts->date,
                        'time'     => $ts->time,
                        'location' => $ts->location,
                    ];
                }),
            ];
        }

        return [
            'id'                     => $booking->id,
            'booking_number'         => $booking->booking_number ?? ('BK-' . $booking->id),
            'package_name'           => $booking->package_name ?? ($booking->package->name ?? 'Hajj Package'),
            'package_year'           => $booking->package_year ?? date('Y'),
            'package_type'           => $booking->package_type ?? 'hajj',
            'status'                 => $booking->status ?? 'pending',
            'no_of_pax'              => $booking->no_of_pax ?? $booking->persons->count(),
            'voucher_number'         => $booking->voucher_number,
            'card_number'            => $booking->card_number,
            'care_of'                => $booking->care_of,
            'phone'                  => $booking->phone,
            'emergency_phone'        => $booking->emergency_phone,
            'created_at'             => $booking->created_at ? $booking->created_at->toIso8601String() : null,

            'voucher_url'            => url('booking/voucher/' . $booking->id),
            'pdf_url'                => url('booking/pdf/' . $booking->id),
            'agreement_url'          => url('booking/' . $booking->id . '/hajj-agreement'),
            'agreement_signature_url'=> $this->getPublicUrl($booking->agreement_signature),

            'company'                => $companyData,
            'my_pilgrim_profile'     => $myProfile,
            'all_passengers'         => $passengers,
            'package_accommodations' => $packageAccommodations,
            'mina_camp'              => $minaCamp,
            'arafat_camp'            => $arafatCamp,
            'hotels'                 => $hotels,
            'flights'                => $flights,
            'ground_transports'      => $transports,
            'visas'                  => $visas,
            'financials'             => $financials,
            'package_inclusions'     => $packageInfo,
        ];
    }

    /**
     * Helper to generate absolute URL for uploaded files.
     */
    protected function getPublicUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        if (file_exists(public_path($path))) {
            return asset($path);
        }
        if (file_exists(public_path('storage/' . $path))) {
            return asset('storage/' . $path);
        }
        if (file_exists(public_path('assets/' . $path))) {
            return asset('assets/' . $path);
        }
        if (file_exists(public_path('assets/images/' . $path))) {
            return asset('assets/images/' . $path);
        }
        if (file_exists(public_path('assets/images/transaction_proofs/' . $path))) {
            return asset('assets/images/transaction_proofs/' . $path);
        }
        if (file_exists(public_path('uploads/' . $path))) {
            return asset('uploads/' . $path);
        }
        return asset('storage/' . $path);
    }
}

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Hajj Application Details - {{ $booking->booking_number ?? ('BK-' . $booking->id) }}</title>
    <style>
        @page {
            margin: 8mm 9mm 12mm 9mm;
            size: A4 portrait;
        }

        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 6.5pt;
            line-height: 1.2;
            color: #000000;
            background: #ffffff;
        }

        /* ── Base Table Elements ── */
        table {
            width: 100%;
            border-collapse: collapse;
        }

        .bordered-table {
            width: 100%;
            border: 0.75pt solid #000000;
            border-collapse: collapse;
        }

        .bordered-table td, .bordered-table th {
            border: 0.5pt solid #cccccc;
            vertical-align: top;
            text-transform: uppercase;
        }

        .section-header-bar {
            background-color: #ededed;
            border: 0.75pt solid #000000;
            font-size: 6.2pt;
            font-weight: bold;
            color: #000000;
            padding: 2.5px 6px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .section-gap {
            margin-top: 4px;
        }

        /* ── Labels & Values ── */
        .lbl {
            font-size: 4.8pt;
            color: #333333;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.1px;
            display: block;
            margin-bottom: 1px;
        }

        .val {
            font-size: 6.2pt;
            color: #000000;
            font-weight: normal;
            display: block;
            line-height: 1.15;
            text-transform: uppercase;
        }

        .val-bold {
            font-size: 6.4pt;
            font-weight: bold;
            color: #000000;
            display: block;
            line-height: 1.15;
            text-transform: uppercase;
        }

        /* ── Page Footer ── */
        .page-footer {
            position: fixed;
            bottom: -8mm;
            left: 0;
            right: 0;
            font-size: 6pt;
            color: #333333;
        }
    </style>
</head>
<body>

@php
    $alAfuwLogoPath = public_path('assets/images/al_hayyu.png');
    if (!file_exists($alAfuwLogoPath)) {
        $alAfuwLogoPath = public_path('assets/images/logo.png');
    }
    $alAfuwLogo = file_exists($alAfuwLogoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($alAfuwLogoPath)) : '';

    $declarationPath = public_path('assets/images/declaration_section.png');
    $declarationImg = file_exists($declarationPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($declarationPath)) : '';

    $personsList = $booking->persons && $booking->persons->count() > 0 ? $booking->persons : collect([
        (object) [
            'id' => 0,
            'full_name' => $booking->client ? $booking->client->name : ($booking->given_name ?? 'Haji Applicant'),
            'surname' => $booking->visa_sur_name ?? '',
            'given_name' => $booking->visa_given_name ?? ($booking->client ? $booking->client->name : ''),
            'father_name' => $booking->care_of ?? '',
            'dob' => $booking->visa_dob ?? '',
            'gender' => 'Male',
            'city' => $booking->client ? $booking->client->city : '',
            'blood_group' => '',
            'passport_number' => $booking->passport_number ?? '',
            'passport_issue_date' => '',
            'passport_expiry_date' => '',
            'cnic' => $booking->cnic ?? ($booking->client ? $booking->client->cnic : ''),
            'phone' => $booking->phone ?? ($booking->client ? $booking->client->phone : ''),
            'photo' => $booking->photo ?? null,
            'passport_photo' => $booking->passport_photo ?? null,
            'nominee_name' => $booking->nominee_name ?? '',
            'nominee_relation' => $booking->nominee_relation ?? '',
            'nominee_cnic' => $booking->nominee_cnic ?? '',
            'nominee_mobile' => $booking->nominee_mobile ?? '',
        ]
    ]);
    $totalPersons = $personsList->count();
    $primaryPerson = $personsList->first();

    $appNumber = $booking->booking_number ?? ('HAJJ-' . ($booking->package_year ?? '2027') . '-' . str_pad($booking->id, 8, '0', STR_PAD_LEFT));
    $entryTimestamp = $booking->created_at ? $booking->created_at->format('d/m/Y h:i:s A') : now()->format('d/m/Y h:i:s A');
    $podCity = $primaryPerson->city ?? ($booking->client->city ?? 'Lahore');
@endphp

    <!-- Fixed Footer -->
    <div class="page-footer">
        <table style="width: 100%;">
            <tr>
                <td style="text-align: left; border: none;">Hajj Group ID: {{ $appNumber }}</td>
                <td style="text-align: right; border: none;">Printed on: {{ now()->format('d/m/Y h:i A') }}</td>
            </tr>
        </table>
    </div>

    <!-- 1. Header Box (Al-Hayyu Official Branding) -->
    <table class="bordered-table" style="border: 0.75pt solid #000000; margin-bottom: 0;">
        <tr>
            <td style="width: 20%; text-align: center; vertical-align: middle; padding: 4px; border: none;">
                @if($alAfuwLogo)
                    <img src="{{ $alAfuwLogo }}" style="height: 48px; width: auto; display: inline-block;" />
                @endif
            </td>
            <td style="width: 80%; text-align: center; vertical-align: middle; padding: 3px; border: none;">
                <div style="font-size: 11pt; font-weight: bold; color: #001030; line-height: 1.15;">Al-Hayyu Munazzam PRIVATE LIMITED</div>
                <div style="font-size: 7.8pt; color: #111111; margin-top: 1px;">Approved Hajj & Umrah Tour Operator — Hajj {{ $booking->package_year ?? '2027' }}</div>
                <div style="font-size: 9pt; font-weight: bold; color: #000000; margin-top: 2px;">Pilgrim Booking Application & Details Form</div>
            </td>
        </tr>
    </table>

    <!-- 2. Application Form Details Bar -->
    <table class="bordered-table" style="border-top: none; margin-bottom: 0;">
        <tr>
            <td style="width: 25%; padding: 2.5px 5px; border-right: 0.75pt solid #000000; border-top: none;">
                <span class="lbl">Application Details No.</span>
                <span class="val-bold">{{ $appNumber }}</span>
            </td>
            <td style="width: 50%; text-align: center; vertical-align: middle; padding: 2.5px 5px; border-right: 0.75pt solid #000000; border-top: none;">
                <span style="font-size: 7.8pt; font-weight: bold; letter-spacing: 0.5px;">APPLICATION FORM DETAILS</span>
            </td>
            <td style="width: 25%; text-align: right; padding: 2.5px 5px; border-top: none;">
                <span class="lbl" style="text-align: right;">Entry Timestamp</span>
                <span class="val" style="text-align: right;">{{ $entryTimestamp }}</span>
            </td>
        </tr>
    </table>

    <!-- 3. GROUP & APPLICANT INFORMATION -->
    <div class="section-gap">
        <div class="section-header-bar">GROUP & APPLICANT INFORMATION</div>
        <table class="bordered-table" style="border-top: none;">
            <tr>
                <td style="width: 25%; padding: 2.5px 5px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                    <span class="lbl">Haji / Applicant Name</span>
                    <span class="val-bold" style="color: #001030;">{{ $primaryPerson->full_name ?: ($primaryPerson->given_name . ' ' . $primaryPerson->surname) }}</span>
                </td>
                <td style="width: 25%; padding: 2.5px 5px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                    <span class="lbl">Organiser / Company Name</span>
                    <span class="val-bold" style="color: #001030;">{{ $booking->company->company_name ?? ($booking->client->name ?? 'Al-Hayyu Munazzam') }}</span>
                </td>
                <td style="width: 25%; padding: 2.5px 5px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                    <span class="lbl">Group ID / Booking #</span>
                    <span class="val-bold">{{ $appNumber }}</span>
                </td>
                <td style="width: 25%; padding: 2.5px 5px; border-bottom: 0.5pt solid #cccccc;">
                    <span class="lbl">Group Size</span>
                    <span class="val">{{ str_pad($booking->no_of_pax ?? $totalPersons, 2, '0', STR_PAD_LEFT) }} Pax</span>
                </td>
            </tr>
            <tr>
                <td style="width: 25%; padding: 2.5px 5px; border-right: 0.5pt solid #cccccc;">
                    <span class="lbl">Point of Departure (POD)</span>
                    <span class="val">{{ $podCity }}</span>
                </td>
                <td style="width: 25%; padding: 2.5px 5px; border-right: 0.5pt solid #cccccc;">
                    <span class="lbl">Package Type</span>
                    <span class="val">{{ $booking->package_type ? ucwords($booking->package_type) : ($booking->package->package_type ?? 'Long Package') }}</span>
                </td>
                <td style="width: 25%; padding: 2.5px 5px; border-right: 0.5pt solid #cccccc;">
                    <span class="lbl">Package Category</span>
                    <span class="val">{{ $booking->package->category ?? 'Private' }}</span>
                </td>
                <td style="width: 25%; padding: 2.5px 5px;">
                    <span class="lbl">City of Embarkation</span>
                    <span class="val">{{ $podCity }}</span>
                </td>
            </tr>
        </table>
    </div>

    @foreach($personsList as $idx => $person)
        @php
            $pPhoto = null;
            $photoPath = !empty($person->photo) ? $person->photo : (!empty($booking->photo) ? $booking->photo : null);
            if ($photoPath) {
                $cand = resolveFilePath($photoPath);
                if ($cand && file_exists($cand)) {
                    $pPhoto = 'data:' . (mime_content_type($cand) ?: 'image/jpeg') . ';base64,' . base64_encode(file_get_contents($cand));
                }
            }

            $pBio = null;
            $passportPath = !empty($person->passport_photo) ? $person->passport_photo : (!empty($booking->passport_photo) ? $booking->passport_photo : null);
            if ($passportPath) {
                $cand = resolveFilePath($passportPath);
                if ($cand && file_exists($cand)) {
                    $pBio = 'data:' . (mime_content_type($cand) ?: 'image/jpeg') . ';base64,' . base64_encode(file_get_contents($cand));
                }
            }

            $dob = $person->dob ?? ($booking->visa_dob ?? null);
            $age = $dob ? \Carbon\Carbon::parse($dob)->age : '—';
            if ($age !== '—' && $age <= 0) { $age = '—'; }
            $formattedDob = $dob ? \Carbon\Carbon::parse($dob)->format('d-m-Y') : '—';

            $issueDate = $person->passport_issue_date ? \Carbon\Carbon::parse($person->passport_issue_date)->format('d-m-Y') : '—';
            $expiryDate = $person->passport_expiry_date ? \Carbon\Carbon::parse($person->passport_expiry_date)->format('d-m-Y') : '—';
        @endphp

        <div style="{{ ($totalPersons > 1 && $idx < $totalPersons - 1) ? 'page-break-after: always;' : '' }} page-break-inside: avoid;">
            <!-- 4. PERSONAL INFORMATION (MEMBER X of Y) -->
            <div class="section-gap">
                <table style="width: 100%; border: 0.75pt solid #000000; background-color: #ededed;">
                    <tr>
                        <td style="padding: 2.5px 6px; font-size: 6.2pt; font-weight: bold; text-transform: uppercase; border: none;">
                            PERSONAL INFORMATION (MEMBER {{ $idx + 1 }} of {{ $totalPersons }})
                        </td>
                        <td style="padding: 2.5px 6px; font-size: 6.2pt; font-weight: bold; text-align: right; width: 140px; text-transform: uppercase; border: none;">
                            UPLOAD PHOTOGRAPH
                        </td>
                    </tr>
                </table>
                <table class="bordered-table" style="border-top: none;">
                    <tr>
                        <!-- Left Grid -->
                        <td style="width: 80%; padding: 0; border: none; vertical-align: top;">
                            <table style="width: 100%; border-collapse: collapse;">
                                <!-- Row 1 -->
                                <tr>
                                    <td style="width: 33.3%; padding: 2px 5px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                                        <span class="lbl">CNIC / B-Form</span>
                                        <span class="val">{{ formatCnic($person->cnic ?? ($booking->cnic ?? '')) ?: '—' }}</span>
                                    </td>
                                    <td style="width: 33.3%; padding: 2px 5px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                                        <span class="lbl">Surname (as per Passport)</span>
                                        <span class="val">{{ $person->surname ?? ($booking->visa_sur_name ?? '—') }}</span>
                                    </td>
                                    <td style="width: 33.4%; padding: 2px 5px; border-bottom: 0.5pt solid #cccccc;">
                                        <span class="lbl">Given Name (as per Passport)</span>
                                        <span class="val">{{ $person->given_name ?? ($person->full_name ?? ($booking->visa_given_name ?? ($booking->client->name ?? '—'))) }}</span>
                                    </td>
                                </tr>
                                <!-- Row 2 -->
                                <tr>
                                    <td style="padding: 2px 5px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                                        <span class="lbl">Father's / Husband's Name</span>
                                        <span class="val">{{ $person->father_name ?? ($booking->care_of ?? '—') }}</span>
                                    </td>
                                    <td style="padding: 2px 5px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                                        <span class="lbl">Date of Birth</span>
                                        <span class="val">{{ $formattedDob }}</span>
                                    </td>
                                    <td style="padding: 2px 5px; border-bottom: 0.5pt solid #cccccc;">
                                        <span class="lbl">Age</span>
                                        <span class="val">{{ $age }}</span>
                                    </td>
                                </tr>
                                <!-- Row 3 -->
                                <tr>
                                    <td style="padding: 2px 5px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                                        <span class="lbl">Gender</span>
                                        <span class="val">{{ $person->gender ? ucfirst($person->gender) : '—' }}</span>
                                    </td>
                                    <td style="padding: 2px 5px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                                        <span class="lbl">Marital Status</span>
                                        <span class="val">{{ $person->marital_status ?? '—' }}</span>
                                    </td>
                                    <td style="padding: 2px 5px; border-bottom: 0.5pt solid #cccccc;">
                                        <span class="lbl">Fiqa</span>
                                        <span class="val">{{ $person->fiqa ?? '—' }}</span>
                                    </td>
                                </tr>
                                <!-- Row 4 -->
                                <tr>
                                    <td style="padding: 2px 5px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                                        <span class="lbl">Mobile Number</span>
                                        <span class="val">{{ $person->phone ?? ($booking->phone ?? ($booking->client->phone ?? '—')) }}</span>
                                    </td>
                                    <td colspan="2" style="padding: 2px 5px; border-bottom: 0.5pt solid #cccccc;">
                                        <span class="lbl">WhatsApp Number</span>
                                        <span class="val">{{ $person->whatsapp_number ?? ($person->phone ?? ($booking->emergency_phone ?? ($booking->phone ?? ($booking->client->phone ?? '—')))) }}</span>
                                    </td>
                                </tr>
                                <!-- Row 5 -->
                                <tr>
                                    <td style="padding: 2px 5px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                                        <span class="lbl">Email Address</span>
                                        <span class="val" style="font-size: 5.5pt;">{{ $person->email ?? ($booking->client->email ?? ($booking->company->email ?? ($booking->company->emails->first()->email ?? '—'))) }}</span>
                                    </td>
                                    <td style="padding: 2px 5px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                                        <span class="lbl">Province</span>
                                        <span class="val">{{ $person->province ?? '—' }}</span>
                                    </td>
                                    <td style="padding: 2px 5px; border-bottom: 0.5pt solid #cccccc;">
                                        <span class="lbl">District</span>
                                        <span class="val">{{ $person->district ?? ($person->city ?? ($booking->client->city ?? '—')) }}</span>
                                    </td>
                                </tr>
                                <!-- Row 6 -->
                                <tr>
                                    <td style="padding: 2px 5px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                                        <span class="lbl">Tehsil</span>
                                        <span class="val">{{ $person->tehsil ?? ($person->city ?? ($booking->client->city ?? '—')) }}</span>
                                    </td>
                                    <td style="padding: 2px 5px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                                        <span class="lbl">Residential Address</span>
                                        <span class="val">{{ $person->residential_address ?? ($booking->client->address ?? ($booking->company->addresses->first()->address ?? '—')) }}</span>
                                    </td>
                                    <td style="padding: 2px 5px; border-bottom: 0.5pt solid #cccccc;">
                                        <span class="lbl">Postal Address</span>
                                        <span class="val">{{ $person->postal_address ?? ($booking->client->address ?? ($booking->company->addresses->first()->address ?? '—')) }}</span>
                                    </td>
                                </tr>
                                <!-- Row 7 -->
                                <tr>
                                    <td colspan="3" style="padding: 2px 5px;">
                                        <span class="lbl">Relationship with group members</span>
                                        <span class="val">{{ $idx == 0 ? 'Self' : ($person->relationship ?? 'Member') }}</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                        <!-- Right Haji Photo -->
                        <td style="width: 20%; padding: 4px; border-left: 0.75pt solid #000000; vertical-align: middle; text-align: center;">
                            @if($pPhoto)
                                <img src="{{ $pPhoto }}" style="width: 78px; height: 100px; object-fit: cover; border: 0.5pt solid #666; display: block; margin: 0 auto;" />
                            @else
                                <div style="width: 78px; height: 100px; border: 0.5pt dashed #aaaaaa; display: block; margin: 0 auto; text-align: center; background-color: #fafafa;">
                                    <span style="display: block; font-size: 5pt; color: #aaaaaa; margin-top: 42px; letter-spacing: 0.5px;">PHOTOGRAPH</span>
                                </div>
                            @endif
                        </td>
                    </tr>
                </table>
            </div>

            <!-- 5. PASSPORT INFORMATION -->
            <div class="section-gap">
                <div class="section-header-bar">PASSPORT INFORMATION</div>
                <table class="bordered-table" style="border-top: none;">
                    <tr>
                        <td style="width: 25%; padding: 2px 5px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                            <span class="lbl">Passport Number</span>
                            <span class="val">{{ $person->passport_number ?? ($booking->passport_number ?? '—') }}</span>
                        </td>
                        <td style="width: 25%; padding: 2px 5px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                            <span class="lbl">Date of Issue</span>
                            <span class="val">{{ $issueDate }}</span>
                        </td>
                        <td style="width: 25%; padding: 2px 5px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                            <span class="lbl">Date of Expiry</span>
                            <span class="val">{{ $expiryDate }}</span>
                        </td>
                        <td style="width: 25%; padding: 2px 5px; border-bottom: 0.5pt solid #cccccc;">
                            <span class="lbl">Passport Type</span>
                            <span class="val">{{ $person->passport_type ?? 'P' }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="4" style="padding: 2px 5px; text-align: center;">
                            <span class="lbl" style="text-align: left; margin-bottom: 2px;">Passport Bio Page</span>
                            @if($pBio)
                                <img src="{{ $pBio }}" style="max-width: 400px; height: 130px; border: 0.5pt solid #bbbbbb; display: block; margin: 2px auto;" />
                            @else
                                <div style="height: 35px; border: 0.5pt dashed #cccccc; text-align: center; background-color: #fafafa; margin: 2px auto;">
                                    <span style="display: block; font-size: 5.5pt; color: #aaaaaa; line-height: 35px;">No Passport Bio Page Attached</span>
                                </div>
                            @endif
                        </td>
                    </tr>
                </table>
            </div>

            <!-- 6. NOMINEE / NEXT OF KIN INFORMATION -->
            <div class="section-gap">
                <div class="section-header-bar">NOMINEE / NEXT OF KIN INFORMATION</div>
                <table class="bordered-table" style="border-top: none;">
                    <tr>
                        <td style="width: 25%; padding: 2px 5px; border-right: 0.5pt solid #cccccc;">
                            <span class="lbl">Nominee Name</span>
                            <span class="val">{{ $person->nominee_name ?? ($booking->nominee_name ?? '—') }}</span>
                        </td>
                        <td style="width: 25%; padding: 2px 5px; border-right: 0.5pt solid #cccccc;">
                            <span class="lbl">Nominee CNIC</span>
                            <span class="val">{{ formatCnic($person->nominee_cnic ?? ($booking->nominee_cnic ?? '')) ?: '—' }}</span>
                        </td>
                        <td style="width: 25%; padding: 2px 5px; border-right: 0.5pt solid #cccccc;">
                            <span class="lbl">Relationship</span>
                            <span class="val">{{ $person->nominee_relation ?? ($booking->nominee_relation ?? '—') }}</span>
                        </td>
                        <td style="width: 25%; padding: 2px 5px;">
                            <span class="lbl">Contact Number</span>
                            <span class="val">{{ $person->nominee_mobile ?? ($booking->nominee_mobile ?? ($booking->emergency_phone ?? '—')) }}</span>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    @endforeach

    <!-- 7. IBAN INFORMATION -->
    @php
        $primaryPerson = $personsList->first();
        $ibanNum = $primaryPerson->iban ?? ($primaryPerson->account_number ?? ($booking->company && $booking->company->banks->first() ? ($booking->company->banks->first()->iban ?? $booking->company->banks->first()->account_number) : '—'));
    @endphp
    <div class="section-gap">
        <table class="bordered-table">
            <tr>
                <td style="width: 25%; background-color: #ededed; font-weight: bold; font-size: 6.2pt; padding: 2px 6px; border-right: 0.75pt solid #000000;">
                    IBAN / BANK DETAILS
                </td>
                <td style="width: 75%; font-size: 6.5pt; font-weight: bold; padding: 2px 6px; border: none;">
                    {{ $primaryPerson && $primaryPerson->bank_name ? ($primaryPerson->bank_name . ' — ') : '' }}{{ $ibanNum }}
                </td>
            </tr>
        </table>
    </div>

    <!-- 8. BOOKING & PAYMENT DETAILS -->
    <div class="section-gap">
        <div class="section-header-bar">BOOKING & PAYMENT DETAILS</div>
        <table class="bordered-table" style="border-top: none;">
            <tr>
                <td style="width: 50%; padding: 2.5px 5px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                    <span class="lbl">Package Name & Code</span>
                    <span class="val-bold">{{ $booking->package->name ?? ($booking->package_name ?? 'Hajj Package') }} (Code: {{ $booking->package->package_code ?? ($booking->package_type ?? 'Standard') }})</span>
                    <span style="font-size: 5.5pt; color: #444444; display: block; margin-top: 1px;">Category: {{ $booking->package->category ?? 'Standard' }}</span>
                </td>
                <td style="width: 50%; padding: 2.5px 5px; border-bottom: 0.5pt solid #cccccc;">
                    <span class="lbl">Munazzam / Organization Details</span>
                    <span class="val-bold">{{ strtoupper($booking->company->company_name ?? ($booking->company->name ?? 'Al-Hayyu Munazzam PRIVATE LIMITED')) }}</span>
                    <span style="font-size: 5.5pt; color: #444444; display: block; margin-top: 1px;">{{ strtoupper($booking->company->email ?? ($booking->company->emails->first()->email ?? 'STT.HAJJ@GMAIL.COM')) }}</span>
                </td>
            </tr>
            <tr>
                <td style="width: 50%; padding: 2.5px 5px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                    <span class="lbl">Package Price & Duration</span>
                    <span class="val-bold">PKR {{ number_format($booking->total_amount, 2) }} • {{ $booking->package->duration ?? 14 }} Days Duration</span>
                </td>
                <td style="width: 50%; padding: 2.5px 5px; border-bottom: 0.5pt solid #cccccc;">
                    <span class="lbl">Package Description</span>
                    <span class="val">{{ $booking->package->description ?? 'Fixed Package' }}</span>
                </td>
            </tr>
            <tr>
                <td colspan="2" style="padding: 2.5px 5px;">
                    <span class="lbl">Additional Facilities Details</span>
                    <span class="val">
                        @if(!empty($booking->extra_facilities_details))
                            {{ $booking->extra_facilities_details }} {{ $booking->extra_facilities_amount > 0 ? ('(PKR ' . number_format($booking->extra_facilities_amount, 2) . ')') : '' }}
                        @elseif(($booking->extra_facilities_amount ?? 0) > 0)
                            Facilities included: PKR {{ number_format($booking->extra_facilities_amount, 2) }}
                        @else
                            No additional facilities specified
                        @endif
                    </span>
                </td>
            </tr>
        </table>
    </div>

    <!-- 8.5 ACCOMMODATION & CAMP DETAILS -->
    @if(($booking->package && $booking->package->accommodations && $booking->package->accommodations->count()) || ($booking->hotels && $booking->hotels->count()))
        <div class="section-gap">
            <div class="section-header-bar">ACCOMMODATION & CAMP DETAILS</div>
            <table class="bordered-table" style="border-top: none;">
                <thead>
                    <tr style="background-color: #f7f7f7; border-bottom: 0.75pt solid #000000;">
                        <th style="padding: 2px 4px; font-size: 5pt; font-weight: bold; text-align: left; border-right: 0.5pt solid #cccccc;">Location</th>
                        <th style="padding: 2px 4px; font-size: 5pt; font-weight: bold; text-align: left; border-right: 0.5pt solid #cccccc;">Type</th>
                        <th style="padding: 2px 4px; font-size: 5pt; font-weight: bold; text-align: left; border-right: 0.5pt solid #cccccc;">Hotel / Tent Name</th>
                        <th style="padding: 2px 4px; font-size: 5pt; font-weight: bold; text-align: left; border-right: 0.5pt solid #cccccc;">Camp & Arafat</th>
                        <th style="padding: 2px 4px; font-size: 5pt; font-weight: bold; text-align: left; border-right: 0.5pt solid #cccccc;">Sharing & Room</th>
                        <th style="padding: 2px 4px; font-size: 5pt; font-weight: bold; text-align: center; border-right: 0.5pt solid #cccccc;">Nights</th>
                        <th style="padding: 2px 4px; font-size: 5pt; font-weight: bold; text-align: left;">Food & Shuttle</th>
                    </tr>
                </thead>
                <tbody>
                    @if($booking->package && $booking->package->accommodations)
                        @foreach($booking->package->accommodations as $pAcc)
                            <tr>
                                <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc; font-weight: bold;">{{ ucfirst($pAcc->place ?? 'N/A') }}</td>
                                <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">{{ ucfirst($pAcc->accommodation_type ?? 'Hotel') }}{{ $pAcc->saudi_star_rating ? (' (' . $pAcc->saudi_star_rating . '★)') : '' }}</td>
                                <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">{{ $pAcc->hotel ? $pAcc->hotel->name : ($pAcc->hotel ?? 'N/A') }}</td>
                                <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                                    @if($pAcc->camp) <div><strong>Camp:</strong> {{ $pAcc->camp }}</div> @endif
                                    @if($pAcc->arafat) <div><strong>Arafat:</strong> {{ $pAcc->arafat }}</div> @endif
                                    @if(!$pAcc->camp && !$pAcc->arafat) - @endif
                                </td>
                                <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">{{ ucfirst($pAcc->sharing_type ?? $pAcc->sharing ?? '-') }}</td>
                                <td style="padding: 2px 4px; text-align: center; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">{{ $pAcc->nights ?? $pAcc->days ?? '-' }}</td>
                                <td style="padding: 2px 4px; border-bottom: 0.5pt solid #cccccc;">
                                    @if($pAcc->food_package) {{ $pAcc->food_package }} @endif
                                    @if($pAcc->shuttle) {{ $pAcc->food_package ? ' | ' : '' }}Shuttle: {{ $pAcc->shuttle }} @endif
                                    @if(!$pAcc->food_package && !$pAcc->shuttle) - @endif
                                </td>
                            </tr>
                        @endforeach
                    @endif
                    @if($booking->hotels)
                        @foreach($booking->hotels as $bHotel)
                            <tr>
                                <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc; font-weight: bold;">{{ ucfirst($bHotel->location ?? 'N/A') }}</td>
                                <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">Hotel</td>
                                <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">{{ $bHotel->hotel_name }}</td>
                                <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">-</td>
                                <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                                    {{ ucfirst($bHotel->room_type ?? '-') }}
                                    @if(strtolower(trim($bHotel->room_type ?? '')) === 'sharing' && ($bHotel->male_beds > 0 || $bHotel->female_beds > 0))
                                        <br><span style="font-size:8pt;color:#555555;">({{ $bHotel->male_beds ? $bHotel->male_beds.'M' : '' }}{{ ($bHotel->male_beds && $bHotel->female_beds) ? ', ' : '' }}{{ $bHotel->female_beds ? $bHotel->female_beds.'F' : '' }})</span>
                                    @endif
                                </td>
                                <td style="padding: 2px 4px; text-align: center; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">{{ $bHotel->no_of_nights ?? '-' }}</td>
                                <td style="padding: 2px 4px; border-bottom: 0.5pt solid #cccccc;">-</td>
                            </tr>
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>
    @endif

    <!-- 9. PAYMENT METHODS & STATUS (Installments Table) -->
    @php
        $hasTxns = $booking->transactions && $booking->transactions->count() > 0;
        $totalPaid = $hasTxns ? (float) $booking->transactions->where('status', 'confirmed')->sum('amount') : (float) ($booking->total_received ?? 0);
        if ($hasTxns && $totalPaid == 0 && !$booking->is_final_approved) {
            $totalPaid = (float) $booking->transactions->sum('amount');
        }
        $balanceRemaining = max(0, (float) $booking->total_amount - $totalPaid);
        $txnCount = $hasTxns ? $booking->transactions->count() : 0;
        $advancePaid = (float) ($booking->total_received ?? 0);

        $runningTotal = 0;
        $fullPaymentMarked = false;
        $isAdvanceFull = false;

        if (!$hasTxns && ($advancePaid > 0 || $booking->payment_mode)) {
            $runningTotal += $advancePaid;
            if ($booking->total_amount > 0 && round($runningTotal, 2) >= round((float) $booking->total_amount, 2)) {
                $isAdvanceFull = true;
                $fullPaymentMarked = true;
            }
        }
    @endphp
    <div class="section-gap">
        <div class="section-header-bar">PAYMENT METHODS & STATUS</div>
        <table class="bordered-table" style="border-top: none;">
            <thead>
                <tr style="background-color: #f7f7f7; border-bottom: 0.75pt solid #000000;">
                    <th style="padding: 2px 4px; font-size: 5pt; font-weight: bold; text-align: left; border-right: 0.5pt solid #cccccc;">Tracking ID</th>
                    <th style="padding: 2px 4px; font-size: 5pt; font-weight: bold; text-align: left; border-right: 0.5pt solid #cccccc;">PSID / Ref ID</th>
                    <th style="padding: 2px 4px; font-size: 5pt; font-weight: bold; text-align: left; border-right: 0.5pt solid #cccccc;">Method</th>
                    <th style="padding: 2px 4px; font-size: 5pt; font-weight: bold; text-align: left; border-right: 0.5pt solid #cccccc;">Installment</th>
                    <th style="padding: 2px 4px; font-size: 5pt; font-weight: bold; text-align: right; border-right: 0.5pt solid #cccccc;">Amount</th>
                    <th style="padding: 2px 4px; font-size: 5pt; font-weight: bold; text-align: center; border-right: 0.5pt solid #cccccc;">Status</th>
                    <th style="padding: 2px 4px; font-size: 5pt; font-weight: bold; text-align: left; border-right: 0.5pt solid #cccccc;">Transaction ID</th>
                    <th style="padding: 2px 4px; font-size: 5pt; font-weight: bold; text-align: center;">Date</th>
                </tr>
            </thead>
            <tbody>
                <!-- Advance / Single Payment Row (for legacy bookings without transaction rows) -->
                @if(!$hasTxns && ($advancePaid > 0 || $booking->payment_mode))
                    <tr>
                        <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">{{ 100055900 + $booking->id }}</td>
                        <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">{{ $booking->receipt_no ? $booking->receipt_no : (81122700 + $booking->id) }}</td>
                        <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">{{ $booking->payment_mode ? ucfirst($booking->payment_mode) : 'Manual' }}</td>
                        <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                            {{ $isAdvanceFull ? 'Full Payment' : '1st (Advance)' }}
                        </td>
                        <td style="padding: 2px 4px; text-align: right; font-weight: bold; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">{{ number_format($advancePaid, 2) }}</td>
                        <td style="padding: 2px 4px; text-align: center; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                            <span style="color: #15803d; font-weight: bold;">PAID / CONFIRMED</span>
                        </td>
                        <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">{{ $booking->receipt_no ?? 'ADV-' . $booking->id }}</td>
                        <td style="padding: 2px 4px; text-align: center; border-bottom: 0.5pt solid #cccccc;">{{ $booking->created_at ? $booking->created_at->format('d-M-Y') : now()->format('d-M-Y') }}</td>
                    </tr>
                @endif

                <!-- Transaction Rows -->
                @foreach($booking->transactions as $tIdx => $txn)
                    @php
                        $ord = $tIdx + 1;
                        $suffix = 'th';
                        if ($ord == 1) { $suffix = 'st'; }
                        elseif ($ord == 2) { $suffix = 'nd'; }
                        elseif ($ord == 3) { $suffix = 'rd'; }

                        $isThisFull = false;
                        if (strtolower($txn->status) === 'confirmed' || !$booking->is_final_approved) {
                            $runningTotal += (float) $txn->amount;
                            if (!$fullPaymentMarked && $booking->total_amount > 0 && (round($runningTotal, 2) >= round((float) $booking->total_amount, 2) || ($balanceRemaining <= 0 && $loop->last))) {
                                $isThisFull = true;
                                $fullPaymentMarked = true;
                            }
                        }
                    @endphp
                    <tr>
                        <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">{{ 100055900 + $booking->id + $tIdx + 1 }}</td>
                        <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">{{ $txn->reference_number ? $txn->reference_number : (81122700 + $txn->id) }}</td>
                        <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">{{ $txn->payment_type ? ucfirst(str_replace('_', ' ', $txn->payment_type)) : 'Manual' }}</td>
                        <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                            {{ $isThisFull ? 'Full Payment' : ($ord . $suffix . ' Installment') }}
                        </td>
                        <td style="padding: 2px 4px; text-align: right; font-weight: bold; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">{{ number_format($txn->amount, 2) }}</td>
                        <td style="padding: 2px 4px; text-align: center; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">
                            @if(strtolower($txn->status) == 'confirmed')
                                <span style="color: #15803d; font-weight: bold;">CONFIRMED</span>
                            @elseif(strtolower($txn->status) == 'pending')
                                <span style="color: #b45309; font-weight: bold;">PENDING</span>
                            @else
                                <span style="color: #b91c1c; font-weight: bold;">{{ strtoupper($txn->status) }}</span>
                            @endif
                        </td>
                        <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; border-bottom: 0.5pt solid #cccccc;">{{ $txn->reference_number ?? 'TXN-' . $txn->id }}</td>
                        <td style="padding: 2px 4px; text-align: center; border-bottom: 0.5pt solid #cccccc;">{{ $txn->payment_date ? \Carbon\Carbon::parse($txn->payment_date)->format('d-M-Y') : $txn->created_at->format('d-M-Y') }}</td>
                    </tr>
                @endforeach

                <!-- Pending Remaining Balance Row (if any) -->
                @if($balanceRemaining > 0)
                    <tr>
                        <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; color: #666;">-</td>
                        <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; color: #666;">-</td>
                        <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc;">Due on Arrival</td>
                        <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; font-weight: bold; color: #b91c1c;">Remaining Balance</td>
                        <td style="padding: 2px 4px; text-align: right; font-weight: bold; color: #b91c1c; border-right: 0.5pt solid #cccccc;">{{ number_format($balanceRemaining, 2) }}</td>
                        <td style="padding: 2px 4px; text-align: center; border-right: 0.5pt solid #cccccc;">
                            <span style="color: #b91c1c; font-weight: bold;">PENDING</span>
                        </td>
                        <td style="padding: 2px 4px; border-right: 0.5pt solid #cccccc; color: #666;">-</td>
                        <td style="padding: 2px 4px; text-align: center; color: #666;">Due on Arrival</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    <!-- 10. DECLARATION / حلف نامہ برائے عقیدہ ختم نبوت و اقرار ایمان -->
    <div class="section-gap" style="page-break-inside: avoid;">
        @if($declarationImg)
            <img src="{{ $declarationImg }}" style="width: 100%; display: block;" />
        @endif
    </div>

</body>
</html>

<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use App\Models\TransportationDocument;
use Illuminate\Http\Request;

class TransportationDocumentController extends Controller
{


public function store(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:account_users,id',
            'jeddah_agreement' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'jeddah_voucher' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'makkah_agreement' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'makkah_voucher' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'madina_agreement' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'madina_voucher' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'madina_airport_agreement' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'madina_airport_voucher' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'makkah_hotel_agreement' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'makkah_hotel_voucher' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'madina_hotel_agreement' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'madina_hotel_voucher' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'mashaer_agreement' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'mashaer_voucher' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
        ]);

        $data = ['user_id' => $request->user_id];

        $targetDir = public_path('assets/transportation_document');
        if (!file_exists($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        $fileFields = [
            'jeddah_agreement',
            'jeddah_voucher',
            'makkah_agreement',
            'makkah_voucher',
            'madina_agreement',
            'madina_voucher',
            'madina_airport_agreement',
            'madina_airport_voucher',
            'makkah_hotel_agreement',
            'makkah_hotel_voucher',
            'madina_hotel_agreement',
            'madina_hotel_voucher',
            'mashaer_agreement',
            'mashaer_voucher',
        ];

        foreach ($fileFields as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $fileName = time() . '_' . $field . '.' . $file->getClientOriginalExtension();
                $file->move($targetDir, $fileName);
                $data[$field] = $fileName;
            } else {
                $data[$field] = null;
            }
        }

        TransportationDocument::create($data);

        return redirect()->route('account.hgo_document.show')
                         ->with('success', 'Transportation documents uploaded successfully!');
    }

}

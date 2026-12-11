<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use App\Models\OtherdDocument;
use Illuminate\Http\Request;

class OtherdDocumentController extends Controller
{
   
    public function store(Request $request)
    {
        // Validate inputs
        $request->validate([
            'user_id'                     => 'required|exists:account_users,id',
            'roza_permit_agreement'       => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'roza_permit_voucher'         => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'zamzam_agreement'            => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'zamzam_voucher'              => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'qurbani_agreement'           => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'qurbani_voucher'             => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'zone_camp_agreement'         => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'zone_camp_voucher'           => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'spc_charges_agreement'       => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'spc_charges_voucher'         => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'visa_fee_agreement'          => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'visa_fee_voucher'            => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'rawdah_permits_agreement'   => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'rawdah_permits_voucher'     => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'ziarat_agreement'            => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'ziarat_voucher'              => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'others_custom_agreement'     => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'others_custom_voucher'       => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
        ]);

        $data = [];
        $data['user_id'] = $request->user_id;

        $targetDir = public_path('assets/other_documents');
        if (!file_exists($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        $fileFields = [
            'roza_permit_agreement',
            'roza_permit_voucher',
            'zamzam_agreement',
            'zamzam_voucher',
            'qurbani_agreement',
            'qurbani_voucher',
            'zone_camp_agreement',
            'zone_camp_voucher',
            'spc_charges_agreement',
            'spc_charges_voucher',
            'visa_fee_agreement',
            'visa_fee_voucher',
            'rawdah_permits_agreement',
            'rawdah_permits_voucher',
            'ziarat_agreement',
            'ziarat_voucher',
            'others_custom_agreement',
            'others_custom_voucher',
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

        OtherdDocument::create($data);

        return redirect()->route('account.hgo_document.show')
            ->with('success', 'Documents uploaded successfully!');
    }

}

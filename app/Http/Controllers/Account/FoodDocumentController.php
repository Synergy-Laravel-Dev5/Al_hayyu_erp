<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use App\Models\FoodDocument;
use Illuminate\Http\Request;

class FoodDocumentController extends Controller
{
   

public function store(Request $request)
    {
        // dd($request->all());

        $request->validate([
            'user_id'          => 'required|exists:account_users,id',
            'azizia_agreement' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'azizia_voucher'   => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'makkah_agreement' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'makkah_voucher'   => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'madina_agreement' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
            'madina_voucher'   => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,jfif,doc,docx|max:204800',
        ]);

        $data = [];
        $data['user_id'] = $request->user_id;

        $targetDir = public_path('assets/food_document');
        if (!file_exists($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        $fileFields = [
            'azizia_agreement',
            'azizia_voucher',
            'makkah_agreement',
            'makkah_voucher',
            'madina_agreement',
            'madina_voucher',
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

        FoodDocument::create($data);

        return redirect()->route('account.hgo_document.show')->with('success', 'Documents uploaded successfully!');
    }

}

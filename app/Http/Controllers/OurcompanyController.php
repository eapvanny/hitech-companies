<?php

namespace App\Http\Controllers;

use App\Models\Accreditation;
use App\Models\Corevalue;
use App\Models\em_message;
use App\Models\Ourcompany;
use App\Models\Vissionmission;
use Illuminate\Support\Facades\File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class OurcompanyController extends Controller
{
    public function index(){
        $data['about'] = Ourcompany::find(1)->get()->first();
        $data['messages'] = em_message::orderBy('id', 'desc')->get();
        $data['vision_mission'] = Vissionmission::find(1)->get()->first();
        $data['core_values'] = Corevalue::all();
        $data['accreditations'] = Accreditation::all();
        return view('admin.abouts.our-company', $data);
    }

    public function edit(){
        $data['about'] = Ourcompany::find(1)->get()->first();
        return view('admin.abouts.edit-ourcompany', $data);
    }

    
    public function doEdit(Request $r)
    {
        $validate = Validator::make($r->all(), [
            'img' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'description_kh' => 'required',
            'description_en' => 'required',
        ]);

        if ($validate->fails()) {
            return redirect()->back()
                ->withErrors($validate)
                ->withInput()
                ->with('error', 'Please check the required fields.');
        }

        try {
            // Get existing record
            $run = Ourcompany::first();
            $old_img = $run->img;
            $uploadPath = 'uploads'; // storage/app/public/uploads
            $data = [];

            // Active status
            $data['active_status'] = $r->filled('active_status') ? 1 : 0;

            // Update image only if a new image is uploaded
            if ($r->hasFile('img')) {

                // Delete old image (if exists)
                if ($old_img && File::exists(storage_path('app/public/' . $old_img))) {
                    File::delete(storage_path('app/public/' . $old_img));
                }
                // Store new image
                $data['img'] = $r->file('img')->store($uploadPath, 'public');

            } else {
                $data['img'] = $old_img; // keep old
            }

            // Description
            $data['description_kh'] = $r->description_kh;
            $data['description_en'] = $r->description_en;

            // Update or create
            if ($run) {
                $update = $run->update($data);
            } else {
                $update = Ourcompany::create($data);
            }

            if ($update) {
                return redirect()->route('about.company')
                    ->with('success', 'Edit our company has successfully.');
            }

            return redirect()->back()
                ->with('error', 'Failed to edit our company.');

        } catch (\Exception $e) {

            Log::error('Ourcompany update error: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', 'Something went wrong while updating our company.');
        }
    }

}

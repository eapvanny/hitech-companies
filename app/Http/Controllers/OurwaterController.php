<?php

namespace App\Http\Controllers;

use App\Models\MainWaterPhoto;
use App\Models\Our_water;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class OurwaterController extends Controller
{
    public function index(){
        $data['waters'] = Our_water::all();
        $data['mainWaters'] = MainWaterPhoto::orderBy('id', 'desc')->get();
        return view('admin.our-waters.our-water', $data);
    }

    
    public function save(Request $r)
    {
        $validator = Validator::make($r->all(), [
            'img'            => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
            'bottle'         => 'required|string',
            'title_kh'       => 'required|string|max:255',
            'description_kh' => 'required|string|max:600',
            'title'          => 'required|string|max:255',
            'description'    => 'required|string|max:600',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Check duplicate bottle
        $check = Our_water::where('bottle', $r->bottle)->exists();

        if ($check) {
            return redirect()->back()
                ->with('error', 'Water ' . $r->bottle . ' has added already.')
                ->withInput();
        }

        // Prepare data
        $data = [
            'bottle'         => $r->bottle,
            'title_kh'       => $r->title_kh,
            'description_kh' => $r->description_kh,
            'title'          => $r->title,
            'description'    => $r->description,
            'active_status'  => $r->has('active_status') ? 1 : 0,
        ];

        // Upload image
        if ($r->hasFile('img')) {
            $uploadPath = 'uploads/our-waters';

            $data['img'] = $r->file('img')->store($uploadPath, 'public');
        }

        // Save to database
        $create = Our_water::create($data);

        if ($create) {
            return redirect()->back()
                ->with('success', 'Our water has added successfully.');
        }

        return redirect()->back()
            ->with('error', 'Failed to add our water.');
    }


    public function delete($id){
        $delete = Our_water::findOrFail($id);
        $bottle = $delete->bottle;

        $delete->delete();
        return redirect()->back()->with('success', 'Delete water bottle '. $bottle .' has successfully.');
    }

    public function status($id){
        $check = Our_water::select('active_status')->where('id', $id)->get()->first();
        $run = Our_water::findOrFail($id);
        if($check->active_status == 0){
            $run->update(['active_status' => 1]);
        }else{
            $run->update(['active_status' => 0]);
        }

        if($run == true){
            return redirect()->back()->with('success', 'Active status has changed successfully.');
            
        }else{
            return redirect()->back()->with('error', 'Fialed to changed active status.');
        }


    }
    
    public function getForm($id){
        $data['social'] = Our_water::findOrFail($id);
        
        // $data['social'] = $check->get();

        // dd($data['social']);
        return view('admin.our-waters.edit-water', $data);
    }

    
    public function doEdit(Request $r, $id)
    {
        $validator = Validator::make($r->all(), [
            'img'            => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'bottle'         => 'required|string',
            'title_kh'       => 'required|string|max:255',
            'description_kh' => 'required|string|max:600',
            'title'          => 'required|string|max:255',
            'description'    => 'required|string|max:600',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $run = Our_water::findOrFail($id);

        // Check duplicate bottle, excluding current record
        $check = Our_water::where('bottle', $r->bottle)
            ->where('id', '!=', $id)
            ->exists();

        if ($check) {
            return redirect()->back()
                ->with('error', 'Water ' . $r->bottle . ' has added already.')
                ->withInput();
        }

        // Prepare data
        $data = [
            'bottle'         => $r->bottle,
            'title_kh'       => $r->title_kh,
            'description_kh' => $r->description_kh,
            'title'          => $r->title,
            'description'    => $r->description,
            'active_status'  => $r->has('active_status') ? 1 : 0,
        ];

        // Update image only if a new image is uploaded
        if ($r->hasFile('img')) {

            $uploadPath = 'uploads/our-waters';

            // Store new image (creates folder automatically)
            $newImage = $r->file('img')->store($uploadPath, 'public');

            // Delete old image if it exists
            if ($run->img && Storage::disk('public')->exists($run->img)) {
                Storage::disk('public')->delete($run->img);
            }

            $data['img'] = $newImage;
        }

        // Update database
        $update = $run->update($data);

        if ($update) {
            return redirect()->route('our-water')
                ->with('success', 'Our water has edited successfully.');
        }

        return redirect()->route('our-water')
            ->with('error', 'Failed to edit our water.');
    }

}

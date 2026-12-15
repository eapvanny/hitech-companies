<?php

namespace App\Http\Controllers;

use App\Models\MainWaterPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;

class MainPhotoWaterController extends Controller
{
    // public function index(){
    //     $data['mainWaters'] = MainWaterPhoto::orderBy('id', 'desc')->get();
    //     return view('admin.our-waters.our-water', $data);
    // }

    public function post(){
        return view('admin.our-waters.post-main-photo');
    }
    
    public function add(Request $r)
    {
        $validate = Validator::make($r->all(), [
            'img'      => 'required|file|image',
            'title_kh' => 'required|max:500',
            'title_en' => 'required|max:500',
            'des_kh'   => 'required|max:1200',
            'des_en'   => 'required|max:1200',
        ]);

        if ($validate->fails()) {
            return redirect()->back()
                ->withErrors($validate)
                ->withInput();
        }

        $data = [];

        if ($r->hasFile('img')) {
            $data['img'] = $r->file('img')->store('uploads', 'public');
        }

        $data['title_kh'] = $r->title_kh;
        $data['title_en'] = $r->title_en;
        $data['des_kh']   = $r->des_kh;
        $data['des_en']   = $r->des_en;

        $post = MainWaterPhoto::create($data);

        if ($post) {
            return redirect()->route('our-water')
                ->with('success', 'Add new post successfully.');
        }

        return redirect()->back()
            ->with('error', 'Failed to add new post.')
            ->withInput();
    }

    public function delete($id){

        $check = MainWaterPhoto::findOrFail($id);
        $data = $check->get()->first();
        $post = $data->title_en;
        if($data == true){
            $img = $data->img;
            if(File::exists(storage_path('app/public/' . $img))){
                File::delete(storage_path('app/public/' . $img));
            }
            $delete = $check->delete();

            if($delete == true){
                return redirect()->route('our-water')->with('success', 'Delete post on Water has successfully.');
            }else{
                return redirect()->back()->with('error', 'Failed to delete post.');
            }
        }
    }

    public function edit($id){
        $check = MainWaterPhoto::findOrFail($id);

        $data['data'] = $check;
        return view('admin.our-waters.edit-main-photo', $data);
    }
    
    public function doEdit(Request $r, $id){
        $check = MainWaterPhoto::findOrFail($id);
        $result = $check->get()->first();


        $validate = Validator::make($r->all(),[
            'img' => 'file|image',
            'title_kh' => 'required|max:255',
            'title_en' => 'required|max:255',
            'des_kh' => 'required|max:600',
            'des_en' => 'required|max:600',
        ]);

        if($validate->fails()){
            return redirect()->back()->with('error', 'Field are required.');
        }

        $old_img = $result->img;
        $uploadPath = 'uploads'; // storage/app/public/uploads
        $data       = [];

        // HANDLE IMAGE UPLOAD
        // --------------------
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

        $data['title_kh'] = $r->title_kh;
        $data['title_en'] = $r->title_en;
        $data['des_kh'] = $r->des_kh;
        $data['des_en'] = $r->des_en;
        $edit = $check->update($data);

        if($edit == true){
            return redirect()->route('our-water')->with('success', 'Edit post on Water has successfully.');
        }else{
            return redirect()->back()->with('error', 'Failed to edit post.');
        }

    }
}

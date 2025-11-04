<?php

namespace App\Http\Controllers;

use Exception;
use Illuminate\Http\Request;
use Cloudinary\Cloudinary;

class ImageController extends Controller
{
    public function upload(Request $request){
        //validar que se envie una imagen
        $request->validate([
            'image'=>'required|image|mimes:jpeg, png, jpg,|max:10240'

        ]);
        try {
            //configurar instancia de cloudinary
            $cloudinary=new Cloudinary([
                'cloud' => [
                    'cloud_name' => env('CLOUDINARY_NAME'),
                    'api_key' => env('CLOUDINARY_API_KEY'),
                    'api_secret' => env('CLOUDINARY_API_SECRET'),
                ],
            ]);

          //subir la image a la nube
          $uploudedFile= $request->file('image');
          $result=$cloudinary->uploadApi()->upload($uploudedFile->getRealPath());
            return response()->json([
            'status'=>'success',
            'message'=>'Image uploaded successfully',
            'data'=> $result
                
            ],200);
            
        }catch(Exception $e){
            return response()->json([
                'status' => 'error',
                'message' => 'Image upload failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

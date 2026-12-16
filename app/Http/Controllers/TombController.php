<?php

namespace App\Http\Controllers;

use App\Models\Tomb;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Carbon\Carbon;


class TombController extends Controller
{
    //

    // public function allTomb()
    // {
    //     $tombs = Tomb::latest()->get();

    //     return view('admin.tomb.all_tomb',compact('tombs'));
    // }



    /*
  public function allTomb()
{
    $tombs = Tomb::all()->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            // Normalize different date formats to Carbon
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                // Format: d/m/Y (e.g., 29/4/2021)
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                // Format: Y-m-d (e.g., 2025-05-20)
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {
            // If the format is incorrect or parsing fails
        }

        return 0; // If unrecognized or invalid, push to end
    })->values(); // Reindex collection

    return view('admin.tomb.all_tomb', compact('tombs'));
}
    */
/////
/*
public function allTomb()
{
    $tombs = Tomb::all()->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                // Format: d/m/Y
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                // Format: Y-m-d
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {}

        return 0;
    })->values();

    // Format DeathDate to Y-m-d
    foreach ($tombs as $tomb) {
        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->DeathDate)) {
                $tomb->DeathDate = \Carbon\Carbon::createFromFormat('d/m/Y', $tomb->DeathDate)->format('Y-m-d');
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->DeathDate)) {
                // Already correct format, optional to reformat:
                $tomb->DeathDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->DeathDate)->format('Y-m-d');
            }
        } catch (\Exception $e) {
            $tomb->DeathDate = null; // Or leave as-is if preferred
        }
    }

    return view('admin.tomb.all_tomb', compact('tombs'));
}
    */



    /* good
    public function allTomb()
{
    $tombs = Tomb::all()->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                // Assuming DeathDate is in d/m/Y format
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {}

        return 0;
    })->values();

    foreach ($tombs as $tomb) {
        // Format DeathDate to Y-m-d
        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->DeathDate)) {
                $tomb->DeathDate = \Carbon\Carbon::createFromFormat('d/m/Y', $tomb->DeathDate)->format('Y-m-d');
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->DeathDate)) {
                $tomb->DeathDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->DeathDate)->format('Y-m-d');
            }
        } catch (\Exception $e) {
            $tomb->DeathDate = null;
        }

        // Format birthDateFull to m/d/Y (correct interpretation of your data)
        try {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->birthDateFull)) {
                $tomb->birthDateFull = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->birthDateFull)->format('m/d/Y');
            } elseif (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->birthDateFull)) {
                // This is m/d/Y (e.g. 10/19/1986), so parse accordingly
                $tomb->birthDateFull = \Carbon\Carbon::createFromFormat('m/d/Y', $tomb->birthDateFull)->format('m/d/Y');
            }
        } catch (\Exception $e) {
            $tomb->birthDateFull = null;
        }
    }

    return view('admin.tomb.all_tomb', compact('tombs'));
}


*/

public function allTomb()
{
    $tombs = Tomb::all()->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {}

        return 0;
    })->values();

    foreach ($tombs as $tomb) {
        // Format DeathDate to Y-m-d
        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->DeathDate)) {
                $tomb->DeathDate = \Carbon\Carbon::createFromFormat('d/m/Y', $tomb->DeathDate)->format('Y-m-d');
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->DeathDate)) {
                $tomb->DeathDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->DeathDate)->format('Y-m-d');
            }
        } catch (\Exception $e) {
            $tomb->DeathDate = null;
        }

        // Format birthDateFull to Y-m-d
        try {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->birthDateFull)) {
                $tomb->birthDateFull = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->birthDateFull)->format('Y-m-d');
            } elseif (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->birthDateFull)) {
                // Parse as m/d/Y and convert to Y-m-d
                $tomb->birthDateFull = \Carbon\Carbon::createFromFormat('m/d/Y', $tomb->birthDateFull)->format('Y-m-d');
            }
        } catch (\Exception $e) {
            $tomb->birthDateFull = null;
        }
    }

    return view('admin.tomb.all_tomb', compact('tombs'));
}



    public function addTomb()
    {

        return view('admin.tomb.add_tomb');
    }

    public function addTombStore(Request $request)
    {


        $request->validate([
            'Name' => 'required|string',
            'DeathDate' => 'required|string',
            'BirtDate' => 'required|string',
            // 'Vertical' => 'required|string',
            // 'Horizontal' => 'required|string',
            // 'TombNumber' => 'required|string',
            // 'TombPlace' => 'required|string',
            // 'Latitude' => 'required|string',

            // 'Longitude' => 'required|string',

            'Photo2' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:6000',
            'DeathPhoto' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:6000',

        ], [
            'Name.required' => 'حقل الاسم مطلوب.',
            'Name.string' => 'يجب أن يكون الاسم  نصًا.',

            'DeathDate.required' => 'حقل تاريخ الوفاة مطلوب.',
            'BirtDate.required' => 'حقل العمر مطلوب.',


            'Vertical.required' => 'حقل عمودي مطلوب.',
            'Horizontal.required' => 'حقل أفقي مطلوب.',
            'Horizontal.required' => 'حقل أفقي مطلوب.',







            'Photo2.image' => 'يجب أن يكون الملف صورة.',
            'Photo2.mimes' => 'يجب أن تكون الصورة من نوع jpeg أو png أو jpg أو gif.',
            'Photo2.max' => 'يجب ألا يتجاوز حجم الصورة 2 ميغابايت.',



            'DeathPhoto.image' => 'يجب أن يكون شهادة الوفاة صورة.',
            'DeathPhoto.mimes' => 'يجب أن تكون الصورة من نوع jpeg أو png أو jpg أو gif.',
            'DeathPhoto.max' => 'يجب ألا يتجاوز حجم شهادة الوفاة 2 ميغابايت.',
        ]);



        $filenamePhoto2 = "non.jpg";

        if ($request->file('Photo2')) {
            // $file = $request->file('photo');
            // $filename = date('YmdHi').$file->getClientOriginalName();
            // $file->move(public_path('upload/user_images'),$filename);


            $file = $request->file('Photo2');
            $filenamePhoto2 = date('YmdHi') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('photos2'), $filenamePhoto2);
        }


        $filenameDeathPhoto = "non.jpg";

        if ($request->file('DeathPhoto')) {
            // $file = $request->file('photo');
            // $filename = date('YmdHi').$file->getClientOriginalName();
            // $file->move(public_path('upload/user_images'),$filename);


            $file = $request->file('DeathPhoto');
            $filenameDeathPhoto = date('YmdHi') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('death_photos'), $filenameDeathPhoto);
        }

        // 'TombNumber' => 'required|string',
        // 'TombPlace' => 'required|string',
        // 'Latitude' => 'required|string',

        // 'Longitude' => 'required|string',

        Tomb::create([
            'Name' => $request->Name,
            'DeathDate' => $request->DeathDate,

            'BirtDate' => $request->BirtDate,
            'birthDateFull' => $request->birthDateFull,


            'Vertical' => $request->Vertical,
                        'BlockNumber' => $request->BlockNumber,


            'Horizontal' => $request->Horizontal,
            'TombNumber' => $request->TombNumber,

            'TombPlace' => $request->TombPlace,


            'Latitude' => $request->Latitude,
            'Longitude' => $request->Longitude,
            'Photo2' =>  $filenamePhoto2,
            'DeathPhoto' => $filenameDeathPhoto,

        ]);

        $notification = array(
            'message' => 'تم اضافة المرقد',
            'alert-type' => 'success'
        );

        return redirect()->route('all.tomb')->with($notification);


        // return $request;

    }


    public function editTomb($id)
    {

        $tomb = Tomb::findOrFail($id);






        return view('admin.tomb.edit_tomb',compact('tomb'));





    }




    public function editTombStore(Request $request)
    {


        $tomb_id = $request->id;
        $old_Photo2 = $request->old_Photo2;
        $old_DeathPhoto = $request->old_DeathPhoto;

        $tomb = Tomb::findOrFail($tomb_id);


        $request->validate([
            'Name' => 'required|string',
            'DeathDate' => 'required|string',
            'BirtDate' => 'required|string',
            // 'Vertical' => 'required|string',
            // 'Horizontal' => 'required|string',
            // 'TombNumber' => 'required|string',
            // 'TombPlace' => 'required|string',
            // 'Latitude' => 'required|string',

            // 'Longitude' => 'required|string',

            'Photo2' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:6000',
            'DeathPhoto' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:6000',

        ], [
            'Name.required' => 'حقل الاسم مطلوب.',
            'Name.string' => 'يجب أن يكون الاسم  نصًا.',

            'DeathDate.required' => 'حقل تاريخ الوفاة مطلوب.',
            'BirtDate.required' => 'حقل العمر مطلوب.',


            'Vertical.required' => 'حقل عمودي مطلوب.',
            'Horizontal.required' => 'حقل أفقي مطلوب.',
            'Horizontal.required' => 'حقل أفقي مطلوب.',







            'Photo2.image' => 'يجب أن يكون الملف صورة.',
            'Photo2.mimes' => 'يجب أن تكون الصورة من نوع jpeg أو png أو jpg أو gif.',
            'Photo2.max' => 'يجب ألا يتجاوز حجم الصورة 2 ميغابايت.',



            'DeathPhoto.image' => 'يجب أن يكون شهادة الوفاة صورة.',
            'DeathPhoto.mimes' => 'يجب أن تكون الصورة من نوع jpeg أو png أو jpg أو gif.',
            'DeathPhoto.max' => 'يجب ألا يتجاوز حجم شهادة الوفاة 2 ميغابايت.',
        ]);




        // $filename = "";

        $pathPhoto2 = 'photos2/'.$old_Photo2;




        if ($request->file('Photo2')) {


            $file = $request->file('Photo2');
            $filename = date('YmdHi') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('photos2'), $filename);


            if (file_exists($pathPhoto2) && $old_Photo2 != "" ) {
                unlink($pathPhoto2);
             }


             $tomb->Photo2 = $filename;








        }


        $pathDeathPhoto = 'death_photos/'.$old_DeathPhoto;




        if ($request->file('DeathPhoto')) {


            $file = $request->file('DeathPhoto');
            $filename = date('YmdHi') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('death_photos'), $filename);


            if (file_exists($pathDeathPhoto) && $old_DeathPhoto != "" ) {
                unlink($pathDeathPhoto);
             }


             $tomb->DeathPhoto = $filename;








        }


        $tomb->Name = $request->Name;
        $tomb->DeathDate = $request->DeathDate;
        $tomb->BirtDate = $request->BirtDate;

                $tomb->birthDateFull = $request->birthDateFull;

        $tomb->Vertical = $request->Vertical;
        $tomb->Horizontal = $request->Horizontal;
                $tomb->BlockNumber = $request->BlockNumber;


        $tomb->TombNumber = $request->TombNumber;
        $tomb->TombPlace = $request->TombPlace;
        $tomb->Latitude = $request->Latitude;
        $tomb->Longitude = $request->Longitude;

        $tomb->save();

        $notification = array(
            'message' => 'تم التعديل',
            'alert-type' => 'success'
        );
        return redirect()->route('all.tomb')->with($notification);











    }


    public function deleteTomb($id){


        $tomb = Tomb::findOrFail($id);
        $DeathPhoto = $tomb->DeathPhoto;
        $Photo2 = $tomb->Photo2;




        // unlink($img );

      //  return $user->photo;

        $pathDeathPhoto = 'death_photos/'.$tomb->DeathPhoto;

        if ($tomb->DeathPhoto&& file_exists(public_path($pathDeathPhoto))) {
            unlink(public_path($pathDeathPhoto));
        }


        $pathPhoto2 = 'photos2/'.$tomb->Photo2;

        if ($tomb->Photo2 && file_exists(public_path($pathPhoto2))) {
            unlink(public_path($pathPhoto2));
        }


        Tomb::findOrFail($id)->delete();
        $notification = array(
            'message' => 'تم حذف',
            'alert-type' => 'success'
        );
        return redirect()->route('all.tomb')->with($notification);

        // return redirect()->back()->with($notification);
    }// End Method



    /*

    public function showFrontEndTomb($id)
    {

        $tomb = Tomb::findOrFail($id);
        // return "mm";

        return view('frontend.tomb.tomb',compact('tomb'));
    }
        */

        public function showFrontEndTomb($id)
{
    $tomb = Tomb::findOrFail($id);

    // Format DeathDate to Y-m-d
    try {
        if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->DeathDate)) {
            $tomb->DeathDate = \Carbon\Carbon::createFromFormat('d/m/Y', $tomb->DeathDate)->format('Y-m-d');
        } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->DeathDate)) {
            $tomb->DeathDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->DeathDate)->format('Y-m-d');
        }
    } catch (\Exception $e) {
        $tomb->DeathDate = null;
    }

    // Format birthDateFull to Y-m-d
    try {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->birthDateFull)) {
            $tomb->birthDateFull = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->birthDateFull)->format('Y-m-d');
        } elseif (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->birthDateFull)) {
            $tomb->birthDateFull = \Carbon\Carbon::createFromFormat('m/d/Y', $tomb->birthDateFull)->format('Y-m-d');
        }
    } catch (\Exception $e) {
        $tomb->birthDateFull = null;
    }

    return view('frontend.tomb.tomb', compact('tomb'));
}



    public function tombInactive($id){
        Tomb::findOrFail($id)->update(['status' => 'inactive']);
        $notification = array(
            'message' => ' غير مفعل',
            'alert-type' => 'success'
        );
        return redirect()->back()->with($notification);
    }// End Method
      public function tombActive($id){
        Tomb::findOrFail($id)->update(['status' => 'active']);
        $notification = array(
            'message' => 'مفعل',
            'alert-type' => 'success'
        );
        return redirect()->back()->with($notification);
    }// End Method



    /// API


    /*
    public function searchTombApi(Request $request)
    {




        $keyWord = $request->keyWord;

        // Normalize Arabic characters for matching
        $normalizedKey = $this->normalizeArabic($keyWord);






        $results = Tomb::whereRaw("REPLACE(REPLACE(REPLACE(LOWER(Name), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا') LIKE ?", ['%' . $normalizedKey . '%'])
            ->orderByRaw("CASE
                            WHEN LOWER(SUBSTRING_INDEX(REPLACE(REPLACE(REPLACE(Name, 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), ' ', 1)) = ?
                            THEN 0
                            ELSE 1
                         END", [$normalizedKey])
            ->get();


        return response()->json($results);


    }
        */



        /*
        public function searchTombApi(Request $request)
{
    if ($request->filled('page')) {
        return $this->searchTombsPaginated($request, 'name');
    }

    $keyWord = $request->keyWord;

    // Normalize Arabic characters for matching
    $normalizedKey = $this->normalizeArabic($keyWord);

    $results = Tomb::whereRaw("REPLACE(REPLACE(REPLACE(LOWER(Name), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا') LIKE ?", ['%' . $normalizedKey . '%'])
        ->orderByRaw("CASE
                        WHEN LOWER(SUBSTRING_INDEX(REPLACE(REPLACE(REPLACE(Name, 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), ' ', 1)) = ?
                        THEN 0
                        ELSE 1
                     END", [$normalizedKey])
        ->get();

    // Sort results by most recent DeathDate
    $sortedResults = $results->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {
            // Invalid format
        }

        return 0;
    })->values(); // Reindex the collection

    return response()->json($sortedResults);
}
    */


    /* last one
    public function searchTombApi(Request $request)
{
    if ($request->filled('page')) {
        return $this->searchTombsPaginated($request, 'name');
    }

    $keyWord = $request->keyWord;

    // Normalize Arabic characters for matching
    $normalizedKey = $this->normalizeArabic($keyWord);

    $results = Tomb::whereRaw("REPLACE(REPLACE(REPLACE(LOWER(Name), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا') LIKE ?", ['%' . $normalizedKey . '%'])
        ->orderByRaw("CASE
                        WHEN LOWER(SUBSTRING_INDEX(REPLACE(REPLACE(REPLACE(Name, 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), ' ', 1)) = ?
                        THEN 0
                        ELSE 1
                     END", [$normalizedKey])
        ->get();

    // Sort and normalize DeathDate
    $sortedResults = $results->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {}

        return 0;
    })->values();

    // Format DeathDate for all results
    foreach ($sortedResults as $tomb) {
        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->DeathDate)) {
                $tomb->DeathDate = \Carbon\Carbon::createFromFormat('d/m/Y', $tomb->DeathDate)->format('Y-m-d');
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->DeathDate)) {
                $tomb->DeathDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->DeathDate)->format('Y-m-d');
            }
        } catch (\Exception $e) {
            $tomb->DeathDate = null;
        }
    }

    return response()->json($sortedResults);
}

*/

public function searchTombApi(Request $request)
{
    if ($request->filled('page')) {
        return $this->searchTombsPaginated($request, 'name');
    }

    $keyWord = $request->keyWord;

    // Normalize Arabic characters for matching
    $normalizedKey = $this->normalizeArabic($keyWord);

    $results = Tomb::whereRaw("REPLACE(REPLACE(REPLACE(LOWER(Name), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا') LIKE ?", ['%' . $normalizedKey . '%'])
        ->orderByRaw("CASE
                        WHEN LOWER(SUBSTRING_INDEX(REPLACE(REPLACE(REPLACE(Name, 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), ' ', 1)) = ?
                        THEN 0
                        ELSE 1
                     END", [$normalizedKey])
        ->get();

    // Sort by DeathDate descending
    $sortedResults = $results->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {}

        return 0;
    })->values();

    // Format DeathDate and birthDateFull
    foreach ($sortedResults as $tomb) {
        // Format DeathDate
        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->DeathDate)) {
                $tomb->DeathDate = \Carbon\Carbon::createFromFormat('d/m/Y', $tomb->DeathDate)->format('Y-m-d');
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->DeathDate)) {
                $tomb->DeathDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->DeathDate)->format('Y-m-d');
            }
        } catch (\Exception $e) {
            $tomb->DeathDate = null;
        }

        // Parse and reformat birthDateFull
        $formattedBirthDate = null;
        try {
            if (!empty($tomb->birthDateFull)) {
                if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->birthDateFull)) {
                    $formattedBirthDate = \Carbon\Carbon::createFromFormat('m/d/Y', $tomb->birthDateFull)->format('Y-m-d');
                } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->birthDateFull)) {
                    $formattedBirthDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->birthDateFull)->format('Y-m-d');
                }
            }
        } catch (\Exception $e) {
            $formattedBirthDate = null;
        }

        $tomb->birthDateFull = $formattedBirthDate;
    }

    return response()->json($sortedResults);
}







/*

    public function searchTombByPlaceApi(Request $request)
    {


        $keyWord = $request->keyWord;

        // Normalize Arabic characters for matching
        $normalizedKey = $this->normalizeArabic($keyWord);






        $results = Tomb::whereRaw("REPLACE(REPLACE(REPLACE(LOWER(TombPlace), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا') LIKE ?", ['%' . $normalizedKey . '%'])
            ->orderByRaw("CASE
                            WHEN LOWER(SUBSTRING_INDEX(REPLACE(REPLACE(REPLACE(Name, 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), ' ', 1)) = ?
                            THEN 0
                            ELSE 1
                         END", [$normalizedKey])
            ->get();



        return response()->json($results);




    }
        */



        /*
        public function searchTombByPlaceApi(Request $request)
{
    if ($request->filled('page')) {
        return $this->searchTombsPaginated($request, 'place');
    }

    $keyWord = $request->keyWord;

    // Normalize Arabic characters for matching
    $normalizedKey = $this->normalizeArabic($keyWord);

    $results = Tomb::whereRaw("REPLACE(REPLACE(REPLACE(LOWER(TombPlace), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا') LIKE ?", ['%' . $normalizedKey . '%'])
        ->orderByRaw("CASE
                        WHEN LOWER(SUBSTRING_INDEX(REPLACE(REPLACE(REPLACE(Name, 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), ' ', 1)) = ?
                        THEN 0
                        ELSE 1
                     END", [$normalizedKey])
        ->get();

    // Sort results by most recent DeathDate
    $sortedResults = $results->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {
            // Ignore invalid formats
        }

        return 0;
    })->values(); // Reindex collection

    return response()->json($sortedResults);
}

*/

/*
public function searchTombByPlaceApi(Request $request)
{
    $keyWord = $request->keyWord;

    // Normalize Arabic characters for matching
    $normalizedKey = $this->normalizeArabic($keyWord);

    $results = Tomb::whereRaw("REPLACE(REPLACE(REPLACE(LOWER(TombPlace), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا') LIKE ?", ['%' . $normalizedKey . '%'])
        ->orderByRaw("CASE
                        WHEN LOWER(SUBSTRING_INDEX(REPLACE(REPLACE(REPLACE(Name, 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), ' ', 1)) = ?
                        THEN 0
                        ELSE 1
                     END", [$normalizedKey])
        ->get();

    // Sort results by most recent DeathDate
    $sortedResults = $results->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {}

        return 0;
    })->values(); // Reindex collection

    // Format DeathDate and add DeathDateHuman
    \Carbon\Carbon::setLocale('ar'); // Set Arabic locale for human-readable format

    foreach ($sortedResults as $tomb) {
        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->DeathDate)) {
                $carbonDate = \Carbon\Carbon::createFromFormat('d/m/Y', $tomb->DeathDate);
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->DeathDate)) {
                $carbonDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->DeathDate);
            }

            if (isset($carbonDate)) {
                $tomb->DeathDate = $carbonDate->format('Y-m-d');
                $tomb->DeathDateHuman = $carbonDate->diffForHumans();
            }
        } catch (\Exception $e) {
            $tomb->DeathDate = null;
            $tomb->DeathDateHuman = null;
        }
    }

    return response()->json($sortedResults);
}
    */


    public function searchTombByPlaceApi(Request $request)
{
    if ($request->filled('page')) {
        return $this->searchTombsPaginated($request, 'place');
    }

    $keyWord = $request->keyWord;

    // Normalize Arabic characters for matching
    $normalizedKey = $this->normalizeArabic($keyWord);

    $results = Tomb::whereRaw("REPLACE(REPLACE(REPLACE(LOWER(TombPlace), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا') LIKE ?", ['%' . $normalizedKey . '%'])
        ->orderByRaw("CASE
                        WHEN LOWER(SUBSTRING_INDEX(REPLACE(REPLACE(REPLACE(Name, 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), ' ', 1)) = ?
                        THEN 0
                        ELSE 1
                     END", [$normalizedKey])
        ->get();

    // Sort results by most recent DeathDate
    $sortedResults = $results->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {}

        return 0;
    })->values(); // Reindex collection

    \Carbon\Carbon::setLocale('ar'); // Set Arabic for human date

    foreach ($sortedResults as $tomb) {
        // Format DeathDate and DeathDateHuman
        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->DeathDate)) {
                $carbonDate = \Carbon\Carbon::createFromFormat('d/m/Y', $tomb->DeathDate);
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->DeathDate)) {
                $carbonDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->DeathDate);
            }

            if (isset($carbonDate)) {
                $tomb->DeathDate = $carbonDate->format('Y-m-d');
                $tomb->DeathDateHuman = $carbonDate->diffForHumans();
            }
        } catch (\Exception $e) {
            $tomb->DeathDate = null;
            $tomb->DeathDateHuman = null;
        }

        // Format birthDateFull to Y-m-d
        $formattedBirthDate = null;
        try {
            if (!empty($tomb->birthDateFull)) {
                if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->birthDateFull)) {
                    $formattedBirthDate = \Carbon\Carbon::createFromFormat('m/d/Y', $tomb->birthDateFull)->format('Y-m-d');
                } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->birthDateFull)) {
                    $formattedBirthDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->birthDateFull)->format('Y-m-d');
                }
            }
        } catch (\Exception $e) {
            $formattedBirthDate = null;
        }

        $tomb->birthDateFull = $formattedBirthDate;
    }

    return response()->json($sortedResults);
}




/*
    public function searchTombByBlockApi(Request $request)
    {




 $keyWord = $request->keyWord;

        $results = Tomb::where('BlockNumber',$keyWord)->get();

        return response()->json($results);


    }
        */


        /*
        public function searchTombByBlockApi(Request $request)
{
    if ($request->filled('page')) {
        return $this->searchTombsPaginated($request, 'block');
    }

    $keyWord = $request->keyWord;

    $results = Tomb::where('BlockNumber', $keyWord)->get();

    // Sort results by most recent DeathDate
    $sortedResults = $results->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {
            // Invalid date format
        }

        return 0;
    })->values(); // Reindex collection

    return response()->json($sortedResults);
}
    */


/////

/*
public function searchTombByBlockApi(Request $request)
{
    $keyWord = $request->keyWord;

    $results = Tomb::where('BlockNumber', $keyWord)->get();

    // Sort results by most recent DeathDate
    $sortedResults = $results->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {
            // Invalid date
        }

        return 0;
    })->values(); // Reindex collection

    // Format DeathDate and add DeathDateHuman
    \Carbon\Carbon::setLocale('ar'); // Set Arabic for human-readable time

    foreach ($sortedResults as $tomb) {
        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->DeathDate)) {
                $carbonDate = \Carbon\Carbon::createFromFormat('d/m/Y', $tomb->DeathDate);
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->DeathDate)) {
                $carbonDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->DeathDate);
            }

            if (isset($carbonDate)) {
                $tomb->DeathDate = $carbonDate->format('Y-m-d');
                $tomb->DeathDateHuman = $carbonDate->diffForHumans();
            }
        } catch (\Exception $e) {
            $tomb->DeathDate = null;
            $tomb->DeathDateHuman = null;
        }
    }

    return response()->json($sortedResults);
}
    */

    public function searchTombByBlockApi(Request $request)
{
    if ($request->filled('page')) {
        return $this->searchTombsPaginated($request, 'block');
    }

    $keyWord = $request->keyWord;

    $results = Tomb::where('BlockNumber', $keyWord)->get();

    // Sort results by most recent DeathDate
    $sortedResults = $results->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {
            // Invalid date
        }

        return 0;
    })->values(); // Reindex collection

    \Carbon\Carbon::setLocale('ar'); // Set Arabic for human-readable time

    foreach ($sortedResults as $tomb) {
        // Format DeathDate and DeathDateHuman
        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->DeathDate)) {
                $carbonDate = \Carbon\Carbon::createFromFormat('d/m/Y', $tomb->DeathDate);
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->DeathDate)) {
                $carbonDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->DeathDate);
            }

            if (isset($carbonDate)) {
                $tomb->DeathDate = $carbonDate->format('Y-m-d');
                $tomb->DeathDateHuman = $carbonDate->diffForHumans();
            }
        } catch (\Exception $e) {
            $tomb->DeathDate = null;
            $tomb->DeathDateHuman = null;
        }

        // Format birthDateFull to Y-m-d
        $formattedBirthDate = null;
        try {
            if (!empty($tomb->birthDateFull)) {
                if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->birthDateFull)) {
                    $formattedBirthDate = \Carbon\Carbon::createFromFormat('m/d/Y', $tomb->birthDateFull)->format('Y-m-d');
                } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->birthDateFull)) {
                    $formattedBirthDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->birthDateFull)->format('Y-m-d');
                }
            }
        } catch (\Exception $e) {
            $formattedBirthDate = null;
        }

        $tomb->birthDateFull = $formattedBirthDate;
    }

    return response()->json($sortedResults);
}



    // Helper function to normalize Arabic letters
private function normalizeArabic($text)
{
    $text = str_replace(['أ', 'إ', 'آ'], 'ا', $text);
    return mb_strtolower($text);
}

    /**
     * High-speed backwards-compatible paginated search endpoint handler.
     * Triggered only when `page` is provided in the request payload; legacy callers
     * without `page` continue receiving the exact original JSON array response.
     */
    private function searchTombsPaginated(Request $request, string $mode)
    {
        $rawKeyword = trim((string) $request->input('keyWord', ''));
        $page = max(1, (int) $request->input('page', 1));
        $perPage = min(100, max(5, (int) $request->input('per_page', 25)));
        $sort = (string) $request->input('sort', 'latest'); // latest | alpha | block

        $normalizedQuery = $this->normalizeArabicExtended($rawKeyword);
        $query = Tomb::query();

        if ($mode === 'block') {
            $cleanBlock = preg_replace('/^(القطعه|قطعه|البلوك|بلوك)\s*/u', '', $normalizedQuery);
            $cleanBlock = trim($cleanBlock !== '' ? $cleanBlock : $rawKeyword);
            $query->where(function ($q) use ($cleanBlock, $rawKeyword) {
                $q->where('BlockNumber', $cleanBlock)
                  ->orWhere('BlockNumber', $rawKeyword)
                  ->orWhere('BlockNumber', 'LIKE', '%' . $cleanBlock . '%');
            });
        } elseif ($mode === 'place') {
            $tokens = array_values(array_filter(preg_split('/\s+/u', $normalizedQuery) ?: []));
            $sqlExpr = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(COALESCE(TombPlace, '')), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), 'ة', 'ه'), 'ى', 'ي')";
            foreach ($tokens as $tok) {
                $query->whereRaw("$sqlExpr LIKE ?", ['%' . $tok . '%']);
            }
        } else {
            $tokens = array_values(array_filter(preg_split('/\s+/u', $normalizedQuery) ?: []));
            $sqlExpr = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(COALESCE(Name, '')), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), 'ة', 'ه'), 'ى', 'ي')";
            foreach ($tokens as $tok) {
                $query->whereRaw("$sqlExpr LIKE ?", ['%' . $tok . '%']);
            }
        }

        $results = $query->get();
        $firstQueryToken = '';
        if ($normalizedQuery !== '') {
            $parts = preg_split('/\s+/u', $normalizedQuery);
            $firstQueryToken = $parts[0] ?? '';
        }

        // Fast lightweight sort (uses pure mktime math instead of instantiating hundreds of Carbon objects)
        if ($sort === 'alpha') {
            $sorted = $results->sortBy(function ($tomb) {
                return trim((string) ($tomb->Name ?? ''));
            })->values();
        } elseif ($sort === 'block') {
            $sorted = $results->sortBy(function ($tomb) {
                $bn = trim((string) ($tomb->BlockNumber ?? ''));
                return is_numeric($bn) ? (int) $bn : 999999;
            })->values();
        } else {
            $sorted = $results->sort(function ($a, $b) use ($firstQueryToken, $mode) {
                if ($mode === 'name' && $firstQueryToken !== '') {
                    $aFirst = strtok($this->normalizeArabicExtended((string) ($a->Name ?? '')), ' ') ?: '';
                    $bFirst = strtok($this->normalizeArabicExtended((string) ($b->Name ?? '')), ' ') ?: '';
                    $aExact = ($aFirst === $firstQueryToken) ? 0 : 1;
                    $bExact = ($bFirst === $firstQueryToken) ? 0 : 1;
                    if ($aExact !== $bExact) {
                        return $aExact <=> $bExact;
                    }
                }
                $ta = $this->fastDateTimestamp($a->DeathDate ?? null);
                $tb = $this->fastDateTimestamp($b->DeathDate ?? null);
                if ($ta !== $tb) {
                    return $tb <=> $ta; // newest first
                }
                return ((int) ($b->id ?? 0)) <=> ((int) ($a->id ?? 0));
            })->values();
        }

        $total = $sorted->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $pageSlice = $sorted->forPage($page, $perPage)->values();

        // Format Carbon dates ONLY for the 25 items in the current page slice!
        \Carbon\Carbon::setLocale('ar');
        foreach ($pageSlice as $tomb) {
            $this->formatSingleTombDates($tomb);
        }

        return response()->json([
            'data' => $pageSlice,
            'meta' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => $lastPage,
                'has_more' => $page < $lastPage,
            ],
        ]);
    }

    private function normalizeArabicExtended(string $text): string
    {
        $western = strtr($text, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي',
            'ـ' => '',
        ]);
        $clean = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $western) ?? $western;
        return mb_strtolower(trim($clean));
    }

    private function fastDateTimestamp(?string $date): int
    {
        if ($date === null) {
            return 0;
        }
        $d = trim($date);
        if ($d === '' || $d === '0000-00-00') {
            return 0;
        }
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $d, $m)) {
            return (int) (@mktime(0, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1]) ?: 0);
        }
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $d, $m)) {
            return (int) (@mktime(0, 0, 0, (int) $m[2], (int) $m[1], (int) $m[3]) ?: 0);
        }
        return 0;
    }

    private function formatSingleTombDates($tomb): void
    {
        try {
            $carbonDate = null;
            $rawDeath = (string) ($tomb->DeathDate ?? '');
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $rawDeath)) {
                $carbonDate = \Carbon\Carbon::createFromFormat('d/m/Y', $rawDeath);
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}/', $rawDeath)) {
                $carbonDate = \Carbon\Carbon::createFromFormat('Y-m-d', substr($rawDeath, 0, 10));
            }

            if ($carbonDate !== null) {
                $tomb->DeathDate = $carbonDate->format('Y-m-d');
                $tomb->DeathDateHuman = $carbonDate->diffForHumans();
            }
        } catch (\Exception $e) {
            $tomb->DeathDate = null;
            $tomb->DeathDateHuman = null;
        }

        $formattedBirthDate = null;
        try {
            $rawBirth = (string) ($tomb->birthDateFull ?? '');
            if ($rawBirth !== '') {
                if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $rawBirth)) {
                    $formattedBirthDate = \Carbon\Carbon::createFromFormat('m/d/Y', $rawBirth)->format('Y-m-d');
                } elseif (preg_match('/^\d{4}-\d{2}-\d{2}/', $rawBirth)) {
                    $formattedBirthDate = \Carbon\Carbon::createFromFormat('Y-m-d', substr($rawBirth, 0, 10))->format('Y-m-d');
                }
            }
        } catch (\Exception $e) {
            $formattedBirthDate = null;
        }
        $tomb->birthDateFull = $formattedBirthDate;
    }





// public function searchTombByDateApi(Request $request)
// {
//     $keyWord = $request->keyWord;

//     // Get all records first
//     $results = Tomb::all()->map(function ($item) use ($keyWord) {
//         // Mark valid if exact match
//         $item->valid = ($item->DeathDate === $keyWord);

//         // Add a sortable date field
//         try {
//             $item->parsedDeathDate = Carbon::createFromFormat('d/m/Y', $item->DeathDate);
//         } catch (\Exception $e) {
//             $item->parsedDeathDate = null; // Handle invalid formats safely
//         }

//         return $item;
//     });

//     // Sort by parsedDeathDate descending (newest first)
//     $sortedResults = $results->sortByDesc('parsedDeathDate')->values();

//     return response()->json($sortedResults);
// }



/*
public function searchTombByDateApi(Request $request)
{
    // return "ada";
    $keyWord = $request->keyWord;
    $limit = (int) $request->limit; // default is 0 if not set

    // Get all re   cords first
    $results = Tomb::all()->map(function ($item) use ($keyWord) {
        // Mark valid if exact match
        $item->valid = ($item->DeathDate === $keyWord);

        // Add a sortable date field
        try {
            $item->parsedDeathDate = Carbon::createFromFormat('d/m/Y', $item->DeathDate);
        } catch (\Exception $e) {
            $item->parsedDeathDate = null; // Handle invalid formats safely
        }

        return $item;
    });

    // Sort by id descending (newest entries first)
    $sortedResults = $results->sortByDesc('id')->values();

    // Apply limit if it's greater than 0
    if ($limit > 0) {
        $sortedResults = $sortedResults->take($limit);
    }

    return response()->json($sortedResults);
}

*/

public function searchTombByDateApi(Request $request)
{
    // return "ada";
    $keyWord = $request->keyWord;
    $limit = (int) $request->limit; // default is 0 if not set

    // Get all records first
    $results = Tomb::all()->map(function ($item) use ($keyWord) {
        // Mark valid if exact match
        $item->valid = ($item->DeathDate === $keyWord);

        // Add a sortable date field
        $item->parsedDeathDateTimestamp = -PHP_INT_MAX;
        try {
            $date = trim($item->DeathDate);
            if (!empty($date)) {
                if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                    $parts = explode('/', $date);
                    $day = str_pad($parts[0], 2, '0', STR_PAD_LEFT);
                    $month = str_pad($parts[1], 2, '0', STR_PAD_LEFT);
                    $year = $parts[2];
                    $item->parsedDeathDateTimestamp = \Carbon\Carbon::createFromFormat('d/m/Y', "$day/$month/$year")->timestamp;
                } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                    $item->parsedDeathDateTimestamp = \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
                }
            }
        } catch (\Exception $e) {
            $item->parsedDeathDateTimestamp = -PHP_INT_MAX; // Handle invalid formats safely
        }

        return $item;
    });

    // Sort by parsedDeathDateTimestamp descending (newest entries first).
    // Invalid/empty dates will have timestamp -PHP_INT_MAX and will appear at the end.
    $sortedResults = $results->sortByDesc('parsedDeathDateTimestamp')->values();

    // Apply limit if it's greater than 0
    if ($limit > 0) {
        $sortedResults = $sortedResults->take($limit);
    }

    return response()->json($sortedResults);
}




    public function addTombApi(Request $request) {


    // Create user
    $tombCreated = Tomb::create([
       'Name' => $request->Name,
            'DeathDate' => $request->DeathDate,

            'BirtDate' => $request->BirtDate,
            'Vertical' => $request->Vertical,
            'Horizontal' => $request->Horizontal,
            'TombNumber' => $request->TombNumber,
            'Latitude' => $request->Latitude,
            'Longitude' => $request->Longitude,
            'Photo2' =>  $request->Photo2,
            'DeathPhoto' => $request->DeathPhoto,
            'BlockNumber' => $request->BlockNumber,
            'TombPlace' => $request->TombPlace,




    ]);

    if ($tombCreated) {

        return response()->json([
            'success' => true,
            'message' => 'tomb Created successful',
            'tomb' => $tombCreated,
        ], 201);
    }

    return response()->json([
        'success' => false,
        'message' => 'Registration failed'
    ], 500);
}

  public function uploadImageDeathApi(Request $request)
    {



        if ($request->file('photo')) {
            $file = $request->file('photo');
            @unlink(public_path('photos2/'.$user->photo));
            $filename = 'app-'.date('YmdHi').$file->getClientOriginalName();
            $file->move(public_path('photos2'),$filename);


            return response()->json(['link' => $filename], 200);

        }

      else {
            return response()->json(['error' => 'Image not provided'], 400);
        }




    }


      public function uploadImageShahedApi(Request $request)
    {



        if ($request->file('photo')) {
            $file = $request->file('photo');
            @unlink(public_path('death_photos/'.$user->photo));
            $filename = 'app-'.date('YmdHi').$file->getClientOriginalName();
            $file->move(public_path('death_photos'),$filename);


            return response()->json(['link' => $filename], 200);

        }

      else {
            return response()->json(['error' => 'Image not provided'], 400);
        }




    }




        public function editTombApi(Request $request)
    {


        // return "ok";
        $tomb_id = $request->id;

        $tomb = Tomb::findOrFail($tomb_id);









        $tomb->Name = $request->Name;
        $tomb->DeathDate = $request->DeathDate;
        $tomb->BirtDate = $request->BirtDate;

        $tomb->Vertical = $request->Vertical;

        $tomb->Horizontal = $request->Horizontal;
        $tomb->TombNumber = $request->TombNumber;
        $tomb->Latitude = $request->Latitude;
        $tomb->Longitude = $request->Longitude;
        $tomb->Photo2 = $request->Photo2;

         $tomb->DeathPhoto = $request->DeathPhoto;

                  $tomb->BlockNumber = $request->BlockNumber;
                                    $tomb->TombPlace = $request->TombPlace;




        $tomb->save();





        $token = "Non";

        return response()->json([
            'success' => true,
            'message' => 'updated tomb successful',
            'tomb' => $tomb, // Return all user data
            'token' => $token
        ], 200);







    }



      public function uploadUpadteImageApi(Request $request,$id)
    {


        $tomb = Tomb::find($id);
        $imageFolder = $request->imageFolder;



        if ($request->file('photo')) {
            $file = $request->file('photo');
            @unlink(public_path($imageFolder.'/'.$user->Photo));
            $filename = 'app-'.date('YmdHi').$file->getClientOriginalName();
            $file->move(public_path($imageFolder),$filename);


            return response()->json(['link' => $filename], 200);

        }

      else {
            return response()->json(['error' => 'Image not provided'], 400);
        }




    }


}

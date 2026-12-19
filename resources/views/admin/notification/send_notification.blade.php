@extends('admin.master_admin')
@section('admin')
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<div class="col-lg-16">
    <div class="card">

           <form action="{{ route('send.notification.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
        <div class="card-body">
            @if(!empty($isMemorialPrefill))
                <div class="alert border-0 mb-4 d-flex align-items-center gap-2"
                     style="background:#fdf8e8;color:#5c430d;border-right:4px solid #c89b3c !important;border-radius:10px;">
                    <i class="bx bx-book-heart fs-4 text-warning"></i>
                    <div>
                        <strong>تم تجهيز إشعار الدعاء تلقائياً من «ذكرى الوفاء»</strong> — يمكنك مراجعة النص أو تعديله ثم اختيار المستلمين والضغط على إرسال.
                    </div>
                </div>
            @endif



            <div class="row mb-3">
                <div class="col-sm-3">
                    <h6 class="mb-0">عنوان الاشعار</h6>
                </div>
                <div class="col-sm-9 text-secondary">
                    <input type="text" class="form-control" name="title" value="{{ old('title', $prefillTitle ?? '') }}">
                 @error('title') <span class="text-danger">{{ $message }}</span> @enderror

                </div>
            </div>

                 <!-- Profile Picture -->
                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">الصورة</h6>
                                </div>
                                <div class="col-sm-9 text-secondary">
                                    <input name="Photo" type="file" id="image" class="form-control" />
                                    @error('Photo') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <!-- Profile Picture Preview -->
                            <div class="row mb-3">
                                <div class="col-sm-3"></div>
                                <div class="col-sm-9 text-secondary">
                                    <img id="showImage" src="{{ url('no_image.jpg') }}" alt="Admin" width="110">
                                </div>
                            </div>


            <div class="row mb-3">
                <div class="col-sm-3">
                    <h6 class="mb-0">الوصف</h6>
                </div>
                <div class="col-sm-9 text-secondary">
                    <textarea id="elm1" name="description">{{ old('description', $prefillDescription ?? '') }}</textarea>
                    @error('description') <span class="text-danger">{{ $message }}</span> @enderror


                </div>
            </div>


<div class="row mb-3">
    <div class="col-sm-3">
        <h6 class="mb-0">ارسال الاشعار الى</h6>
    </div>
    <div class="col-sm-9 text-secondary">
        {{-- <select name="user_select" class="form-select" aria-label="Default select example">
            <option selected value="all">الكل</option>
            @foreach ($users as $user)
                <option value="{{ $user->id }}">{{ $user->Name }}</option>
            @endforeach
        </select> --}}

        		<select class="form-select select2-hidden-accessible" name="user_select[]" id="multiple-select-field" data-placeholder="اختر" multiple="" data-select2-id="select2-data-multiple-select-field" tabindex="-1" aria-hidden="true">


                                     <option  value="all">الكل</option>
            @foreach ($users as $user)
                									<option value="{{ $user->id }}"  data-select2-id="{{ $user->id }}">{{ $user->Name }}</option>

            @endforeach


								</select>
                                @error('user_select')
    <div class="text-danger">{{ $message }}</div>
@enderror
    </div>
</div>












            <div class="row">
                <div class="col-sm-3"></div>
                <div class="col-sm-9 text-secondary">
                    <input type="submit" class="btn btn-primary px-4" value="ارسال الاشعار">
                </div>
            </div>


        </div>
           </form>
    </div>

</div>

<script type="text/javascript">
    $(document).ready(function(){
        $('#image').change(function(e){
            var reader = new FileReader();
            reader.onload = function(e){
                $('#showImage').attr('src',e.target.result);
            }
            reader.readAsDataURL(e.target.files['0']);
        });
    });
</script>

<script>
    $(document).ready(function () {
        const $select = $('#multiple-select-field');

        // Initialize Select2
        $select.select2({
            theme: 'bootstrap-5',
            placeholder: "اختر المستخدمين"
        });

        // Listen to change event
        $select.on('change', function () {
            const selected = $(this).val(); // Get selected values

            // إذا تم اختيار "الكل"
            if (selected.includes("all") && selected.length > 1) {
                // اجعل القيمة فقط "الكل"
                $(this).val(["all"]).trigger("change");
            }

            // إذا كان "الكل" محدد، واختر خيار آخر → احذف "الكل"
            if (!selected.includes("all") && selected.length > 0) {
                const newValues = selected.filter(value => value !== "all");
                if (newValues.length !== selected.length) {
                    $(this).val(newValues).trigger("change");
                }
            }
        });
    });
</script>



@endsection

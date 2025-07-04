@extends('admin.master_admin')
@section('admin')

<!--breadcrumb-->
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
    <div class="breadcrumb-title pe-3">كل الاشعارات</div>
    <div class="ps-3">
        <nav aria-label="breadcrumb">

        </nav>
    </div>

</div>
<!--end breadcrumb-->

<hr/>
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table id="example" class="table table-striped table-bordered" style="width:100%">
                <thead>
<tr>
<th>الرقم</th>
<th>العنوان</th>
{{-- <th> الوصف</th> --}}
<th> تم الارسال الى</th>
<th>وقت الإرسال</th>

<th>الحالة</th>


<th>الاجراء</th>
</tr>
</thead>
<tbody>
@foreach($notification as $key => $item)
<tr>
<td> {{ $key+1 }} </td>
<td>{{ $item->title }}</td>
{{-- <td>{{ $item->des }}</td> --}}
<td>{{ $item->user->Name }}</td>
<td>{{ Carbon\Carbon::parse($item->created_at)->diffForHumans() }}</td>

<td>
    @if ($item->user_view == 'no')
        <span class="badge bg-dark">لم تتم المشاهدة</span>
    @elseif ($item->user_view == 'yes')
        <span class="badge bg-success">تمت المشاهدة</span>
    @else
        <span class="badge bg-danger">تم الحذف</span>
    @endif
</td>


<td>
<a href="{{ route('delete.notification',$item->id) }}" class="btn btn-danger" id="delete" >حذف</a>

</td>
</tr>
@endforeach


</tbody>
<tfoot>
<tr>
  <th>الرقم</th>
<th>العنوان</th>
{{-- <th> الوصف</th> --}}
<th> تم الارسال الى</th>
<th>وقت الإرسال</th>

<th>الحالة</th>

</tr>
</tfoot>
</table>
        </div>
    </div>
</div>



@endsection

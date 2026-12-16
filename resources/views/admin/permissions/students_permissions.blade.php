@extends('layouts.admin')
@push('title', get_phrase('Students Permissions'))
@push('meta')@endpush
@push('css')
<style>
    td, th {
        text-align: center;
    }
</style>
@endpush
@section('content')




<!-- Table -->
<div class="row">
    <div class="col-md-12">
        @if (session('msg'))
            <div class="alert alert-success">
                {{ session('msg') }}
            </div>
        @endif

        <div class="table-responsive overflow-auto course_list overflow-auto" id="batchTable">
            

<table class="table eTable eTable-2 print-table">

<?php 

$permissions = DB::table('students_permission')->get();

?>


<meta name="csrf-token" content="{{ csrf_token() }}">

<br/>
<h5>Role: Student</h5>
<hr/>
<p id="msg" style="color:green;"></p>
<table class="table eTable eTable-2 print-table">
    <tr>
        <th>S.No</th>
        <!--<th>Slug</th>-->
        <th>Name</th>
        <th>Status</th>
        <!--<th>Action</th>-->
    </tr>

@foreach($permissions as $key => $row)
<tr>
    <td>{{ $key+1 }}</td>
    <!--<td>{{ $row->slug }}</td>-->
    <td>{{ $row->name }}</td>

    <!-- ✅ AJAX Toggle Switch -->
    <td align="center">
        <label class="switch">
            <input type="checkbox" class="togglePermission"
                   data-id="{{ $row->id }}"
                   {{ $row->value == 1 ? 'checked' : '' }}>
            <span class="slider"></span>
        </label>
    </td>

    <!--<td>-->
    <!--    <a href="/permissions/edit/{{ $row->id }}">✏ Edit</a> |-->
    <!--    <a href="/permissions/delete/{{ $row->id }}" onclick="return confirm('Delete?')">🗑 Delete</a>-->
    <!--</td>-->
</tr>
@endforeach

</table>






            
          
          
        </div>
    </div>
</div>


<!-- ✅ jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
    }
});

$('.togglePermission').change(function () {

    let id = $(this).data('id');
    let value = $(this).is(':checked') ? 1 : 0;
    console.warn(value);
            

    $.ajax({
        url: "{{route('admin.toggleStatus_for_students')}}",
        type: "POST",
        data: { id: id, value: value},
        success: function (response) {
            console.warn(response);
            
            $('#msg').text('✅ Permission Updated Successfully');
        }
    });

});
</script>


<style>
/* ✅ Modern Toggle Switch */
.switch {
  position: relative;
  display: inline-block;
  width: 50px;
  height: 25px;
}
.switch input { display:none; }

.slider {
  position: absolute;
  cursor: pointer;
  inset: 0;
  background-color: #ccc;
  transition: .4s;
  border-radius: 30px;
}

.slider:before {
  position: absolute;
  content: "";
  height: 20px;
  width: 20px;
  left: 4px;
  bottom: 2.5px;
  background-color: white;
  transition: .4s;
  border-radius: 50%;
}

input:checked + .slider {
  background-color: #4CAF50;
}

input:checked + .slider:before {
  transform: translateX(22px);
}
</style>


@endsection



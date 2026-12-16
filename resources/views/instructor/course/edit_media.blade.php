<div class="row mb-3">
    <label for="thumbnail" class="form-label ol-form-label col-sm-2 col-form-label">{{ get_phrase('Thumbnail') }}</label>
    <div class="col-sm-10">
        <input type="file" name="thumbnail" class="form-control ol-form-control" id="thumbnail" accept="image/*" />

    <button class="btn btn-sm btn-outline-primary btn-primarys" type="button" id="uploadthumbnailBtn" style="display:none;">
       Upload Thumbnail
    </button>
    <input type="hidden" id="uploadedThumbnail" name="uploadedThumbnail" value="{{ $course_details->thumbnail }}" />
    
    <div class="progressthumbnail" style="display:none; margin-top:10px;">
      <div id="progressBarthumbnail" style="width:0%; height:20px; background:#00f; color:#fff; text-align:center;">
        0%
      </div>
    </div>
        
    </div>
    
    <script>
$(document).ready(function () {

  // File select hone par upload button dikhao
  $('#thumbnail').on('change', function () {
    if (this.files.length > 0) {
      $('#uploadthumbnailBtn').show();
      $('.progressthumbnail').hide();
      $('#progressBarthumbnail').css('width', '0%').text('0%');
      $('#uploadthumbnailStatus').html('');
    }
  });

  // Upload button click
  $('#uploadthumbnailBtn').on('click', function () {

    let formData = new FormData();
    formData.append('thumbnail', $('#thumbnail')[0].files[0]);
    formData.append('_token', '{{ csrf_token() }}'); // Laravel

    $.ajax({
      url: '{{route("instructor.course_thumbnails_upload")}}',
      type: 'POST',
      data: formData,
      processData: false,
      contentType: false,

      xhr: function () {
        let xhr = new window.XMLHttpRequest();
        xhr.upload.addEventListener("progress", function (e) {
          if (e.lengthComputable) {
            let percent = Math.round((e.loaded / e.total) * 100);
            $('.progressthumbnail').show();
            $('#progressBarthumbnail')
              .css('width', percent + '%')
              .text(percent + '%');
          }
        }, false);
        return xhr;
      },

      beforeSend: function () {
        $('#uploadthumbnailStatus').html('Uploading...');
      },

      success: function (response) {
        $('#uploadthumbnailStatus').html('✅ Image uploaded successfully');
        $('#uploadedThumbnail').val(response.url);
      },

      error: function () {
        $('#uploadthumbnailStatus').html('❌ Upload failed');
      }
    });

  });

});
</script>





    
    <img id="imagePreview1" class="imagePreview1 d-hiddens" style="display:nones" src="{{ $course_details->thumbnail }}" />
       <script>
document.getElementById('thumbnail').addEventListener('change', function () {

    let file = this.files[0];
    if (!file) return;

    let img = document.getElementById('imagePreview1');

    img.src = URL.createObjectURL(file);
    img.classList.remove('d-hidden');
});
</script>

    
    
</div>

<div class="row mb-3">
    <label for="banner" class="form-label ol-form-label col-sm-2 col-form-label">{{ get_phrase('Banner') }}</label>
    <div class="col-sm-10">
        <input type="file" name="banner" class="form-control ol-form-control" id="banner" accept="image/*" />

    <button class="btn btn-sm btn-outline-primary btn-primarys" type="button" id="uploadbannerBtn" style="display:none;">
       Upload Banner
    </button>
    <input type="hidden" id="uploadedBanner" name="uploadedBanner" value="{{ $course_details->banner }}" />
    
    <div class="progressbanner" style="display:none; margin-top:10px;">
      <div id="progressBarbanner" style="width:0%; height:20px; background:#0000ff; color:#fff; text-align:center;" class="progress-bar progress-bar-striped progress-bar-animated">
        0%
      </div>
    </div>
        
    </div>
    
    <img id="imagePreview2" class="imagePreview2 d-hiddens" style="display:nones" src="{{ $course_details->banner }}" />




  <script>
$(document).ready(function () {

  // File select hone par upload button dikhao
  $('#banner').on('change', function () {
    if (this.files.length > 0) {
      $('#uploadbannerBtn').show();
      $('.progressbanner').hide();
      $('#progressBarbanner').css('width', '0%').text('0%');
      $('#uploadbannerStatus').html('');
    }
  });

  // Upload button click
  $('#uploadbannerBtn').on('click', function () {

    let formData = new FormData();
    formData.append('thumbnail', $('#banner')[0].files[0]);
    formData.append('_token', '{{ csrf_token() }}'); // Laravel

    $.ajax({
      url: '{{route("instructor.course_thumbnails_upload")}}',
      type: 'POST',
      data: formData,
      processData: false,
      contentType: false,

      xhr: function () {
        let xhr = new window.XMLHttpRequest();
        xhr.upload.addEventListener("progress", function (e) {
          if (e.lengthComputable) {
            let percent = Math.round((e.loaded / e.total) * 100);
            $('.progressbanner').show();
            $('#progressBarbanner')
              .css('width', percent + '%')
              .text(percent + '%');
          }
        }, false);
        return xhr;
      },

      beforeSend: function () {
        $('#uploadbannerStatus').html('Uploading...');
      },

      success: function (response) {
        $('#uploadbannerStatus').html('✅ Image uploaded successfully');
        $('#uploadedBanner').val(response.url);
      },

      error: function () {
        $('#uploadbannerStatus').html('❌ Upload failed');
      }
    });

  });

});
</script>

       <script>
document.getElementById('banner').addEventListener('change', function () {

    let file = this.files[0];
    if (!file) return;

    let img = document.getElementById('imagePreview2');

    img.src = URL.createObjectURL(file);
    img.classList.remove('d-hidden');
});
</script>

<style>
    
.d-hidden{
    display:none;
}    
    
</style>
    
    
</div>

<hr class="bg-secondary my-4">

<div class="row mb-3">
    @php
        $preview_video_type = str_contains($course_details->preview, 'youtu') ? 'youtube' : '';
        $preview_video_type = str_contains($course_details->preview, 'vimeo') && $preview_video_type == '' ? 'vimeo' : '';
        $preview_video_type = str_contains($course_details->preview, 'http') && $preview_video_type == '' ? 'html5' : '';
    @endphp
    <label for="preview_video_link" class="form-label ol-form-label col-sm-2 col-form-label">{{ get_phrase('Preview Video') }}</label>
    <div class="col-sm-10">
        <input type="radio" onchange="$('#preview_link_input').toggleClass('d-hidden'); $('#preview_file_input').toggleClass('d-hidden');" class="form-check-input" value="link" name="preview_video_provider" id="preview_video_link" @if ($preview_video_type != '') checked @endif>&nbsp;<label for="preview_video_link">{{ get_phrase('Video Link') }}</label>
        &nbsp;&nbsp;
        <input type="radio" onchange="$('#preview_link_input').toggleClass('d-hidden'); $('#preview_file_input').toggleClass('d-hidden');" class="form-check-input" value="file" name="preview_video_provider" id="preview_video_file" @if ($preview_video_type == '') checked @endif>&nbsp;<label for="preview_video_file">{{ get_phrase('Video File') }}
    </div>
</div>

<div class="row mb-3 @if ($preview_video_type == '') d-hidden @endif" id="preview_link_input">
    <label for="preview_link" class="form-label ol-form-label col-sm-2 col-form-label">{{ get_phrase('Video link') }}</label>
    <div class="col-sm-10">
        <input type="text" name = "preview_link" id = "preview_link" class="form-control ol-form-control" value="{{ $course_details->preview }}">
        <small class="text-muted">{{ get_phrase('Supported URL') }}: <b>{{ get_phrase('Youtube') }}</b> {{ get_phrase('or') }} <b>{{ get_phrase('Vimeo') }}</b> {{ get_phrase('or') }} <b>{{ get_phrase('HTML5') }}</b></small>
    </div>
</div>

<!--<div class="row mb-3 @if ($preview_video_type != '') d-hidden @endif" id="preview_file_input">-->
<!--    <label for="preview" class="form-label ol-form-label col-sm-2 col-form-label">{{ get_phrase('Preview Video File') }}</label>-->
<!--    <div class="col-sm-10">-->
<!--        <input type="file" name="preview" class="form-control ol-form-control" id="preview" accept="video/*" />-->
<!--        <small class="text-muted">{{ get_phrase('Supported Video file') }}: <b>.{{ get_phrase('mp4') }}</b> {{ get_phrase('or') }} <b>.{{ get_phrase('webm') }}</b> {{ get_phrase('or') }} <b>.{{ get_phrase('ogg') }}</b></small>-->
<!--    </div>-->
<!--</div>-->




<div class="row mb-3 @if($preview_video_type != '') d-hidden @endif" id="preview_file_input">
    <label for="preview" class="form-label ol-form-label col-sm-2 col-form-label">{{get_phrase('Preview Video File')}}</label>
    <div class="col-sm-10">
        <input type="file" name="previewVideoAccepted" class="form-control ol-form-control" id="preview" accept="video/*" />
        <input type="hidden" name="preview" id="previewVideo" />
        <small class="text-muted">{{get_phrase('Supported Video file')}}: <b>.{{get_phrase('mp4')}}</b> {{get_phrase('or')}} <b>.{{get_phrase('webm')}}</b> {{get_phrase('or')}} <b>.{{get_phrase('ogg')}}</b></small><br/>
        
        
<button type="button"
        id="uploadBtn"
        class="btn btn-primary mt-2"
        style="display:none; margin-top:10px;">
    Upload Video
</button>

<div class="progress mt-2" style="height:20px; display:none;" id="progressWrapper">
    <div class="progress-bar progress-bar-striped progress-bar-animated"
         id="progressBar"
         style="width:0%">
        0%
    </div>
</div>

<meta name="csrf-token" content="{{ csrf_token() }}">  
        
        
        
    </div>
</div>

<br/>
<video id="videoPreview" controls class="d-hiddens preview-box-video" src="{{ $course_details->preview }}"></video>

<style>
    
.preview-box-video,  .imagePreview1, .imagePreview2 {
    width: 80px;
    height: 80px;
    object-fit: cover;
}    

@media only screen and (min-width:1200px){
    
 #videoPreview, .imagePreview1, .imagePreview2 {
     margin-left:9.6vw;
 }   
    
}  
    
</style>



<script>
document.getElementById('preview').addEventListener('change', function () {
    if (this.files.length > 0) {
        document.getElementById('uploadBtn').style.display = 'inline-block';
    }
});

document.getElementById('uploadBtn').addEventListener('click', function () {

    let file = document.getElementById('preview').files[0];

    if (!file) {
        alert('Please select a video');
        return;
    }

    let formData = new FormData();
    formData.append('preview', file);
    formData.append('_token', "{{ csrf_token() }}");

    let xhr = new XMLHttpRequest();
    xhr.open('POST', "{{ route('instructor.course_video.upload') }}", true);

    xhr.setRequestHeader(
        'X-CSRF-TOKEN',
        document.querySelector('meta[name="csrf-token"]').getAttribute('content')
    );

    document.getElementById('progressWrapper').style.display = 'block';

    xhr.upload.onprogress = function (e) {
        if (e.lengthComputable) {
            let percent = Math.round((e.loaded / e.total) * 100);
            let bar = document.getElementById('progressBar');
            bar.style.width = percent + '%';
            bar.innerHTML = percent + '%';
        }
    };

    xhr.onload = function () {
        if (xhr.status === 200 || xhr.status === 412) {
            let response = JSON.parse(xhr.responseText);
            document.getElementById('previewVideo').value = response.url;
            let video = document.getElementById('videoPreview');
            // video.classList.remove('d-hidden');
            document.getElementById('videoPreview').src = response.url;
            // alert('Video uploaded successfully');
        } else {
            alert('Upload failed');
        }
    };

    xhr.send(formData);
});
</script>





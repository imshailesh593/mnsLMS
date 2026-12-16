@php
    $requirements = $course_details->requirements ? json_decode($course_details->requirements) : [];
    $outcomes = $course_details->outcomes ? json_decode($course_details->outcomes) : [];
@endphp

<div class="ps-box p-0 shadow-none">
    <div class="requirment d-block">
        <div class="row row-gap-4">
            
            
            <div class="col-sm-12">
                <div class="requirment-left ">
                    <h4 class="g-title mb-20">{{ get_phrase('Media') }}</h4>
                    
                    
                    
                    
                    
                    <!-- Thumbnail Video -->
<div class="video-thumb" onclick="openVideo()">
    <img src="{{ $course_details->thumbnail }}" alt="Video Thumbnail">
    <span class="play-btn">▶</span>
</div>

<!-- Video Modal -->
<!--<div class="video-modal" id="videoModal">-->
<!--    <span class="close-btn" onclick="closeVideo()">✖</span>-->

<!--    <video id="popupVideo" controls>-->
<!--        <source src="{{ $course_details->preview }}" type="video/mp4">-->
<!--        Your browser does not support the video tag.-->
<!--    </video>-->
<!--</div>-->


@php use Illuminate\Support\Str; @endphp


@php
    $youtubeId = null;

    if (
        Str::contains($course_details->preview, 'youtube.com') ||
        Str::contains($course_details->preview, 'youtu.be')
    ) {
        preg_match(
            '/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i',
            $course_details->preview,
            $matches
        );

        $youtubeId = $matches[1] ?? null;
    }
@endphp


<div class="video-modal" id="videoModal">
    <span class="close-btn" onclick="closeVideo()">✖</span>

    @if($youtubeId)
        <!-- YouTube -->
        <iframe
            id="youtubeFrame"
            src="https://www.youtube.com/embed/{{ $youtubeId }}?autoplay=1"
            frameborder="0"
            allow="autoplay; encrypted-media"
            allowfullscreen>
        </iframe>
    @else
        <!-- Uploaded Video -->
        <video id="popupVideo" controls autoplay>
            <source src="{{ $course_details->preview }}" type="video/mp4">
        </video>
    @endif
</div>





                    
                    
 <style>
     
     
/* Thumbnail */
.video-thumb {
    position: relative;
    width: 320px;
    cursor: pointer;
}

.video-thumb img {
    width: 100%;
    border-radius: 8px;
}

/* Play button */
.play-btn {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-size: 50px;
    color: white;
    background: rgba(0,0,0,0.6);
    border-radius: 50%;
    padding: 10px 20px;
}

/* Modal background */
.video-modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.85);
    z-index: 9999;
    justify-content: center;
    align-items: center;
}

/* Video inside modal */
.video-modal video {
    width: 80%;
    max-width: 900px;
    border-radius: 10px;
}

/* Close button */
.close-btn {
    position: absolute;
    top: 20px;
    right: 30px;
    font-size: 30px;
    color: #fff;
    cursor: pointer;
}
     
     
     
 </style>                   
                    
                    
                    
 <script>
function openVideo() {
    document.getElementById('videoModal').style.display = 'flex';
    document.getElementById('popupVideo').play();
}

// function closeVideo() {
//     let video = document.getElementById('popupVideo');
//     video.pause();
//     video.currentTime = 0;
//     document.getElementById('videoModal').style.display = 'none';
// }
</script>


<script>
document.addEventListener("DOMContentLoaded", function () {

    document.querySelector(".close-btn").addEventListener("click", function () {
        closeVideo();
    });

});

function closeVideo() {
    const modal = document.getElementById("videoModal");

    // Stop HTML5 video
    const video = document.getElementById("popupVideo");
    if (video) {
        video.pause();
        video.currentTime = 0;
    }

    // Stop YouTube iframe
    const iframe = document.getElementById("youtubeFrame");
    if (iframe) {
        iframe.src = iframe.src;
    }

    modal.style.display = "none";
}
</script>


                   
                    
                    
                    
                </div>
            </div>
       
       
       
        </div>
    </div>
</div>
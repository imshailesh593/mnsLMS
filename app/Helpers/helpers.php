<?php

if (!function_exists('getYoutubeId')) {
    function getYoutubeId($url)
    {
        preg_match(
            '/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i',
            $url,
            $matches
        );
        return $matches[1] ?? '';
    }
}


?>
function setUpLiveStream(){
    const currentStream = new Object();
    currentStream.type = "none";
    const $screenContainer = $('#home-screen');
    const $logo = $('<img>').attr('src', 'images/logo.png').css({
        width: '100%',
        height: '100%',
        objectFit: 'contain',
        display: 'none'
    });
    $screenContainer.append($logo);
    if(currentStream.type === "video"){
        const $video = $('<video></video>').attr({
            controls: true,
            autoplay: true,
            loop: true,
            muted: true
        }).css({
            width: '100%',
            height: '100%',
            objectFit: 'cover'
        }).append('<source src="BNB.mp4" type="video/mp4">');
        $screenContainer.append($video);
        $video.on('ended', function() {
        $video.hide();
        $logo.show();
    });
    }else{
        $logo.show
    }
}
<style>
	#single-post-page {
		width: 100%;
		background: #111;
		color: #fff;
		padding: 1rem;
		box-sizing: border-box;
	}

	#single-post-wrap {
		width: 100%;
		max-width: 860px;
		margin: 0 auto;
		border: 1px solid rgba(255,255,255,0.14);
		border-radius: 14px;
		background: #181818;
		overflow: hidden;
        display: flex;

	}

	#single-post-art {
		width: 30%;
		background: #222 center center / cover no-repeat;
	}
    #single-post-art img {
        width: 100%;
    }

	#single-post-body {
		padding: 1rem;
		text-align: left;
	}

	#single-post-title {
		font-size: 1.3rem;
		line-height: 1.3;
		margin-bottom: .35rem;
		color: #fff;
		font-family: "Audiowide", sans-serif;
	}

	#single-post-meta {
		color: #bbb;
		margin-bottom: .75rem;
		font-size: .95rem;
	}

	#single-post-description {
		color: #ddd;
		margin-bottom: 1rem;
		white-space: pre-wrap;
		line-height: 1.45;
	}

	#single-post-controls {
		display: flex;
		flex-wrap: wrap;
		align-items: center;
		gap: .6rem;
	}

	.single-post-btn {
		cursor: pointer;
        width: 3em;
        height: 3em;
	}
	#single-post-open-list {
		border: 0;
		border-radius: 50%;
		background: rgb(243, 32, 49);
		color: #fff;
		padding: .6em;
	}
	#single-post-open-list:disabled { opacity: .5; cursor: not-allowed; }
	#single-post-open-list svg { width: 100%; height: 100%; display: block; }
	.list-modal .modal-content { max-height: 80vh; overflow-y: auto; }
	.list-modal .song-item {
		display: block;
		width: 100%;
		text-align: left;
		margin: .5em 0;
		padding: .75em;
		border: 1px solid #555;
		border-radius: .5em;
		background: #222;
		color: #fff;
		cursor: pointer;
	}
	.list-modal .song-item.active { background: rgb(243, 32, 49); }

	#single-post-duration {
		color: #ddd;
		font-weight: 700;
	}

	@media (max-width: 640px) {
        #single-post-wrap {
            flex-direction: column;
        }
		#single-post-page {
			padding: .4rem;
		}

		#single-post-body {
			padding: .8rem;
		}

		#single-post-title {
			font-size: 1.08rem;
		}
	}
</style>

<section id="single-post-wrap">
	<div id="single-post-art"></div>
	<div id="single-post-body">
		<h2 id="single-post-title">Press Play</h2>
		<div id="single-post-meta"></div>
		<div id="single-post-description"></div>
		<div id="single-post-controls">
			<img id="single-post-play" class="single-post-btn" src="images/buttons/play-button.png" alt="Play">
            <img style="display:none;" id="single-post-pause" class="single-post-btn" src="images/buttons/pause-button.png" alt="Pause">
			<button type="button" id="single-post-open-list" class="single-post-btn" aria-label="Open playlist" title="Open playlist" disabled>
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h2m3 0h11M4 12h2m3 0h11M4 18h2m3 0h11" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
			</button>
			<span id="single-post-duration">0:00 / 0:00</span>
		</div>
	</div>
</section>

<script>
    var singlePostState = {
        postid: null,
		durationCache: {},
		pendingSharedPost: null,
		waitingForVideos: false
    };
    $(document).ready(function(){
        var params = new URLSearchParams(window.location.search);
        if (params.get('share') === '1') {
			singlePostState.pendingSharedPost = params.get('p');
			if (singlePostState.pendingSharedPost) resolveSharedPost();
			else {
				currentSong = null;
				$('#single-post-title').text('Post not found');
			}
			showSinglePostPage();
        }
        $(document).on('click', '#single-post-open-list', function(){
            showAssociatedListModal(currentSong);
        });
		$(document).on('videosLoaded videosLoadFailed', resolveSharedPost);
    });
	function resolveSharedPost(){
		var postid = singlePostState.pendingSharedPost;
		if (!postid) return;
		if (singlePostState.waitingForVideos && currentSong) {
			singlePostState.pendingSharedPost = null;
			singlePostState.waitingForVideos = false;
			return;
		}
		var post = findPostById(postid);
		if (post) {
			singlePostState.pendingSharedPost = null;
			singlePostState.waitingForVideos = false;
			currentSong = post;
			updateSinglePostPage();
		} else if (typeof videosLoadState !== 'undefined' && videosLoadState === 'loading') {
			singlePostState.waitingForVideos = true;
			currentSong = null;
			$('#single-post-title').text('Loading post...');
			$('#single-post-open-list').prop('disabled', true);
		} else {
			singlePostState.pendingSharedPost = null;
			singlePostState.waitingForVideos = false;
			currentSong = null;
			$('#single-post-title').text(typeof videosLoadState !== 'undefined' && videosLoadState === 'error' ? 'Unable to load post' : 'Post not found');
			$('#single-post-open-list').prop('disabled', true);
		}
	}
    function showSinglePostPage(){
        $('.page').css('display', 'none');
        $('#single-post-page').css('display', 'flex');
    }
    function updateSinglePostPage(){
        if (!currentSong) return;
		singlePostState.postid = currentSong.postid;
        $('#single-post-title').text(currentSong.name || currentSong.title || 'Untitled');
        $('#single-post-meta').text('Post #' + currentSong.postid);
        $('#single-post-description').text(currentSong.description || '');
		$('#single-post-art').empty().append(PublicSafety.image(getArtwork(currentSong), 'Post Artwork'));
		$('#single-post-open-list').prop('disabled', !getAssociatedList(currentSong));
        prefetchDuration(currentSong);

    }
    function getArtwork(post){
        if (!post) return '';
        if (post.cover_art) return post.cover_art;
        if (post.picturepath) return post.picturepath;
		if (post.youtube_id) return 'https://img.youtube.com/vi/' + encodeURIComponent(post.youtube_id) + '/hqdefault.jpg';
        return 'images/logo.png';
    }

    function prefetchDuration(post){
        if (!post || !post.path || singlePostState.durationCache[post.postid]) return;
        var media = document.createElement('audio');
        media.preload = 'metadata';
		media.src = PublicSafety.safeUrl(post.path);
        media.onloadedmetadata = function(){
            singlePostState.durationCache[post.postid] = isFinite(media.duration) ? media.duration : 0;
            if ($('#single-post-page').is(':visible')) updateDuration(post);
        };
    }

    function updateDuration(post){
        var current = 0;
        var total = 0;
        var isCurrent = !!(window.currentSong && post && currentSong.postid == post.postid);
		var media = isCurrent ? getCurrentMedia() : null;
        try{
			if (media) {
				current = isFinite(media.currentTime) ? media.currentTime : 0;
				total = isFinite(media.duration) ? media.duration : 0;
            } else if (isCurrent && currentSong.type === 'youtube' && window.ytPlayer) {
                if (typeof ytPlayer.getCurrentTime === 'function') current = ytPlayer.getCurrentTime() || 0;
                if (typeof ytPlayer.getDuration === 'function') total = ytPlayer.getDuration() || 0;
            } else if (post && singlePostState.durationCache[post.postid]) {
                total = singlePostState.durationCache[post.postid];
            }
        } catch(e){}
        $('#single-post-duration').text(formatSeconds(current) + ' / ' + formatSeconds(total));
    }

    function formatSeconds(total){
        if (!isFinite(total) || total < 0) return '0:00';
        var m = Math.floor(total / 60);
        var s = Math.floor(total % 60);
        return m + ':' + (s < 10 ? '0' + s : s);
    }
    function isCurrentPlaying(){
        try{
            if (!window.currentSong) return false;
			var media = getCurrentMedia();
			if (media) return !media.paused && !media.ended;
            if (currentSong.type === 'youtube' && window.ytPlayer && typeof ytPlayer.getPlayerState === 'function') {
                return ytPlayer.getPlayerState() === 1;
            }
        } catch(e){}
        return false;
    }
    function renderSinglePost(postid){
        var resolvedPostId = postid || (window.currentSong ? currentSong.postid : null);
        var post = findPostById(resolvedPostId);
        if (!post) {
            $('#single-post-title').text('Post not found');
            $('#single-post-meta').text('');
            $('#single-post-description').text('');
            //$('#single-post-art').css('background-image', 'none');
            $('#single-post-play-toggle').text('Play').prop('disabled', true);
            $('#single-post-open-list').prop('disabled', true);
            $('#single-post-duration').text('0:00 / 0:00');
            return;
        }

        singlePostState.postid = post.postid;
        var postType = post.list;
        var title = postType === 'playlist' ? ((post.artist || '') + ' - ' + (post.name || post.title || 'Untitled')) : (post.name || post.title || 'Untitled');
        var meta = postType === 'episodes' ? 'Episode' : (postType === 'playlist' ? 'Playlist Song' : (postType === 'youtube' ? 'Video' : 'Post'));
        var description = post.description || '';

		$('#single-post-art').empty().append(PublicSafety.image(getArtwork(post), 'Post Artwork'));
        $('#single-post-title').text(title);
        $('#single-post-meta').text(meta + (post.postid ? (' • #' + post.postid) : ''));
        $('#single-post-description').text(description);

        var isCurrent = !!(window.currentSong && currentSong.postid == post.postid);
		if (isCurrent) syncPlaybackControls();
		$('#single-post-open-list').prop('disabled', !getAssociatedList(post));

        prefetchDuration(post);
        updateDuration(post);
    }

	function getAssociatedList(post){
		if (!post) return null;
		if (post.list === 'episodes') return { modal: '#episode-playlist-modal', container: '#episode-playlist-list', items: episodes };
		if (post.list === 'playlist') return { modal: '#weekly-playlist-modal', container: '#weekly-playlist-list', items: playlist };
		if (post.list === 'youtube') return { modal: '#videos-playlist-modal', container: '#videos-playlist-list', items: videos };
		if (post.list === 'mixtapes') return { modal: '#mixtapes-playlist-modal', container: '#mixtapes-playlist-list', items: mixtapes };
		if (post.list === 'interviews') return { modal: '#interviews-playlist-modal', container: '#interviews-playlist-list', items: interviews };
		return null;
	}

	function showAssociatedListModal(post){
		var list = getAssociatedList(post);
		if (!list) return;
		var $container = $(list.container).empty();
		var items = list.items.filter(function(item) {
			return item && (Number(item.cataloged) === 0 || item.cataloged == null || String(item.postid) === String(post.postid));
		});
		if (!items.length) $container.text('No items available.');
		items.forEach(function(item) {
			var title = item.name || item.title || 'Untitled';
			var label = item.artist ? item.artist + ' - ' + title : title;
			var $item = $('<button type="button" class="song-item"></button>')
				.attr('data-postid', item.postid).text(label);
			if (String(item.postid) === String(post.postid)) $item.addClass('active').attr('aria-current', 'true');
			$container.append($item);
		});
		$(list.modal).css('display', 'flex');
    }
    
	(function(){

		function getArtwork(post){
			if (!post) return '';
			if (post.cover_art) return post.cover_art;
			if (post.picturepath) return post.picturepath;
			if (post.youtube_id) return 'https://img.youtube.com/vi/' + encodeURIComponent(post.youtube_id) + '/hqdefault.jpg';
			return 'images/logo.png';
		}

		function formatSeconds(total){
			if (!isFinite(total) || total < 0) return '0:00';
			var m = Math.floor(total / 60);
			var s = Math.floor(total % 60);
			return m + ':' + (s < 10 ? '0' + s : s);
		}

		function isCurrentPlaying(){
			try{
				if (!window.currentSong) return false;
				var media = getCurrentMedia();
				if (media) return !media.paused && !media.ended;
				if (currentSong.type === 'youtube' && window.ytPlayer && typeof ytPlayer.getPlayerState === 'function') {
					return ytPlayer.getPlayerState() === 1;
				}
			} catch(e){}
			return false;
		}
		function updateDuration(post){
			var current = 0;
			var total = 0;
			var isCurrent = !!(window.currentSong && post && currentSong.postid == post.postid);
			var media = isCurrent ? getCurrentMedia() : null;
			try{
				if (media) {
					current = isFinite(media.currentTime) ? media.currentTime : 0;
					total = isFinite(media.duration) ? media.duration : 0;
				} else if (isCurrent && currentSong.type === 'youtube' && window.ytPlayer) {
					if (typeof ytPlayer.getCurrentTime === 'function') current = ytPlayer.getCurrentTime() || 0;
					if (typeof ytPlayer.getDuration === 'function') total = ytPlayer.getDuration() || 0;
				} else if (post && singlePostState.durationCache[post.postid]) {
					total = singlePostState.durationCache[post.postid];
				}
			} catch(e){}
			$('#single-post-duration').text(formatSeconds(current) + ' / ' + formatSeconds(total));
		}

		function renderSinglePost(postid){
			var resolvedPostId = postid || (window.currentSong ? currentSong.postid : null);
			var post = findPostById(resolvedPostId);
			if (!post) {
				$('#single-post-title').text('Post not found');
				$('#single-post-meta').text('');
				$('#single-post-description').text('');
				//$('#single-post-art').css('background-image', 'none');
				$('#single-post-art').html('');
				$('#single-post-play-toggle').text('Play').prop('disabled', true);
				$('#single-post-open-list').prop('disabled', true);
				$('#single-post-duration').text('0:00 / 0:00');
				return;
			}

			singlePostState.postid = post.postid;
			var postType = post.list;
			var title = postType === 'playlist' ? ((post.artist || '') + ' - ' + (post.name || post.title || 'Untitled')) : (post.name || post.title || 'Untitled');
			var meta = postType === 'episodes' ? 'Episode' : (postType === 'playlist' ? 'Playlist Song' : (postType === 'youtube' ? 'Video' : 'Post'));
			var description = post.description || '';

			$('#single-post-art').empty().append(PublicSafety.image(getArtwork(post), 'Post Artwork'));
			$('#single-post-title').text(title);
			$('#single-post-meta').text(meta + (post.postid ? (' • #' + post.postid) : ''));
			$('#single-post-description').text(description);

			var isCurrent = !!(window.currentSong && currentSong.postid == post.postid);
			if (isCurrent) syncPlaybackControls();
			$('#single-post-open-list').prop('disabled', !getAssociatedList(post));

			prefetchDuration(post);
			updateDuration(post);
		}


		//window.openSinglePostPage = openSinglePostPage;

		$(document).ready(function(){

			$(document).on('click', '#player-banner #song-art, #player-banner #song-art img', function(){
				showSinglePostPage();
			});

			
			

			setInterval(function(){
				if (!$('#single-post-page').is(':visible')) return;

				if (window.currentSong && currentSong.postid && currentSong.postid !== singlePostState.postid) {
					renderSinglePost(currentSong.postid);
					return;
				}

				var post = findPostById(singlePostState.postid);
				if (post) {
					updateDuration(post);
				}
			}, 400);
		});
	})();
</script>

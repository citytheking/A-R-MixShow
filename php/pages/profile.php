<style>
    .edit-profile-button{
        display: inline-block;
        width: 5%;
        cursor: pointer;
    }
    .profile-field{
        color: #333;
    }
    #profile-picture{
        width: 30%;
    }
    #profile-header{
        text-align: center;
        color: #333;
        display: flex;
        justify-content: center;
        align-items: center;
        flex-direction: row;
    }
    .favorite-item {
        padding: 10px;
        margin: 5px 0;
        background-color: #333;
        color: white;
        cursor: pointer;
        border-radius: 5px;
        text-align: center;
    }
    .favorite-item:hover {
        background-color: lightgray;
    }   
    .favorite-item.active {
        background-color: rgb(243, 32, 49);
    }
    #editpicture-cropper-modal.cropper-modal-overlay{
        display: none;
        position: fixed;
        inset: 0;
        z-index: 10001;
        background: rgba(0, 0, 0, 0.85);
        align-items: center;
        justify-content: center;
        flex-direction: column;
        padding: 1rem;
    }
    #editpicture-cropper-modal .cropper-wrapper {
        max-width: 600px;
        max-height: min(450px, calc(100vh - 8rem));
        margin-bottom: 15px;
        background: #fff;
        padding: 10px;
        border-radius: 8px;
    }
    #editpicture-cropper-modal .cropper-wrapper img {
        max-width: 100%;
        max-height: 100%;
        display: block;
    }
    #editpicture-cropper-modal .crop-btn {
        padding: 10px 20px;
        border: none;
        border-radius: 4px;
        color: #fff;
        cursor: pointer;
    }
    #editpicture-crop-cancel {
        background: #666;
    }
    #editpicture-crop-confirm {
        background: #28a745;
    }
</style>
<div class="container" id="profile-container">
    <div id="profile-header">
    <h2 id="profile-username" data-field="username" class="profile-field">User Profile</h2><img data-field="username" class="edit-profile-button" src="images/buttons/edit-button.png" alt="Edit Username Button">
    </div>
    <form data-field="username" class="edit-profile-form" id="username-edit-form" method="post" enctype="multipart/form-data">
        <input type="text" name="editusername"><br/>
        <span class="form-message" data-field="editusername"></span><br/>
        <input type=submit value="Update Username">
    </form>
    <a href="#forgotpassword" class="forgot-password-link">Change Password</a>
    <script>
    $('.forgot-password-link').click(function(e){
        e.preventDefault();
        $('#forgot-password-modal').css('display','flex');
    });

    </script>
    <div id="profile-info">
        <p id="error-message"></p>
        <img id="profile-picture" src="images/profilepictures/default.jpeg" alt="Profile Picture"><img data-field="picture" class="edit-profile-button" src="images/buttons/edit-button.png" alt="Edit Picture Button">
        
        <form data-field="picture" class="edit-profile-form" id="picture-edit-form" method="post" enctype="multipart/form-data">
        <!--<input type="file" name="editpicture" accept="image/*"><br/> -->
        <div class='dropzone' id='editpicture'></div>
        <span class="form-message" data-field="editpicture"></span><br/>
        <input type=submit value="Update Profile Picture">
        </form>

        <div id="editpicture-cropper-modal" class="cropper-modal-overlay">
            <div class="cropper-wrapper">
                <img id="editpicture-image-to-crop" src="" alt="Profile Picture Source">
            </div>
            <div style="display:flex; gap:.5rem; align-items:center; justify-content:center;">
                <button type="button" id="editpicture-crop-cancel" class="crop-btn">Cancel</button>
                <button type="button" id="editpicture-crop-confirm" class="crop-btn">Confirm Square Crop</button>
            </div>
        </div>
        
        <p><strong>Email:</strong> <span data-field="email" class="profile-field" id="profile-email"></span><img data-field="email" class="edit-profile-button" src="images/buttons/edit-button.png" alt="Edit Email Button"></p>
        <form data-field="email" class="edit-profile-form" id="email-edit-form" method="post" enctype="multipart/form-data">
        <input type="email" name="editemail"><br/>
        <span class="form-message" data-field="editemail"></span><br/>
        <input type=submit value="Update Email">
        </form>

        <p><strong>Phone:</strong> <span data-field="phone" class="profile-field" id="profile-phone"></span><img data-field="phone" class="edit-profile-button" src="images/buttons/edit-button.png" alt="Edit Phone Button"></p>
        <form data-field="phone" class="edit-profile-form" id="phone-edit-form" method="post" enctype="multipart/form-data">
        <input type="text" name="editphone"><br/>
        <span class="form-message" data-field="editphone"></span><br/>
        <input type=submit value="Update Phone">
        </form>
        
        <p><strong>Zipcode:</strong> <span data-field="zipcode" class="profile-field" id="profile-zipcode"></span><img data-field="zipcode" class="edit-profile-button" src="images/buttons/edit-button.png" alt="Edit Zipcode Button"></p>
        <form data-field="zipcode" class="edit-profile-form" id="zipcode-edit-form" method="post" enctype="multipart/form-data">
        <input type="text" name="editzipcode"><br/>
        <span class="form-message" data-field="editzipcode"></span><br/>
        <input type=submit value="Update Zipcode">
        </form>

        <p><strong>Location:</strong> <span data-field="location" class="profile-field" id="profile-location"></span><img data-field="location" class="edit-profile-button" src="images/buttons/edit-button.png" alt="Edit Location Button"></p>
        <form data-field="location" class="edit-profile-form" id="location-edit-form" method="post" enctype="multipart/form-data">
        <input type="text" name="editlocation"><br/>
        <span class="form-message" data-field="editlocation"></span><br/>
        <input type=submit value="Update Location">
        </form>

    </div>
    <div id ="favorites-section" class="edit-section">
        <h3>Favorites</h3>
        <div id="favorites-list">Loading favorites...</div>
    </div>
</div>
<script>
var profileLoaded = null;
var editProfilePictureDropzone = null;
var editPictureCropper = null;
var pendingOriginalEditPictureFile = null;
if(loggedIn && loggedInUser){
    loadProfile(loggedInUser);
}
function showEditPictureCropperModal(){
    $('#editpicture-cropper-modal').css('display', 'flex');
}
function hideEditPictureCropperModal(){
    $('#editpicture-cropper-modal').css('display', 'none');
    if(editPictureCropper){
        try { editPictureCropper.destroy(); } catch (e) {}
        editPictureCropper = null;
    }
}
function initEditPictureDropzone(){
    if(typeof Dropzone === 'undefined') return null;
    Dropzone.autoDiscover = false;

    var dz = new Dropzone('#editpicture', {
        url: 'php/functions/profile-picture-change.php',
        paramName: 'profile_picture',
        maxFilesize: 2,
        maxFiles: 1,
        autoProcessQueue: false,
        acceptedFiles: 'image/*',
        addRemoveLinks: true,
        dictDefaultMessage: 'Drag & drop your profile picture here',
        dictRemoveFile: 'Remove File'
    });

    dz.on('addedfile', function(file){
        if(dz._suppressCrop){
            dz._suppressCrop = false;
            return;
        }

        pendingOriginalEditPictureFile = file;
        $('#editpicture-crop-confirm').prop('disabled', true);
        showEditPictureCropperModal();
        var reader = new FileReader();
        reader.onload = function(ev){
            if (pendingOriginalEditPictureFile !== file || dz.files.indexOf(file) === -1) return;
            var imageEl = document.getElementById('editpicture-image-to-crop');
            imageEl.src = ev.target.result;
            if(editPictureCropper){
                editPictureCropper.destroy();
                editPictureCropper = null;
            }
            editPictureCropper = new Cropper(imageEl, {
                aspectRatio: 1,
                viewMode: 1,
                autoCropArea: 1,
                responsive: true,
                background: false
            });
            $('#editpicture-crop-confirm').prop('disabled', false);
        };
        reader.onerror = function(){ console.error('Unable to read profile picture. Cancel and try again.'); };
        reader.readAsDataURL(file);
    });

    dz.on('removedfile', function(){
        if(dz.getAcceptedFiles().length === 0){
            pendingOriginalEditPictureFile = null;
            hideEditPictureCropperModal();
        }
    });

    $('#editpicture-crop-cancel').off('click').on('click', function(){
        var pending = pendingOriginalEditPictureFile;
        pendingOriginalEditPictureFile = null;
        hideEditPictureCropperModal();
        $('#editpicture-crop-confirm').prop('disabled', false);
        if(pending) try { dz.removeFile(pending); } catch (e) {}
    });

    $('#editpicture-crop-confirm').off('click').on('click', function(){
        var $btn = $(this);
        $btn.prop('disabled', true);

        if(!editPictureCropper){
            $btn.prop('disabled', false);
            return;
        }

        var canvas;
        try {
            canvas = editPictureCropper.getCroppedCanvas({ width: 800, height: 800 });
        } catch (e) {
            $btn.prop('disabled', false);
            return;
        }

        if (!canvas) { $btn.prop('disabled', false); return; }
        var pending = pendingOriginalEditPictureFile;
        canvas.toBlob(function(blob){
            if (!pending || pendingOriginalEditPictureFile !== pending) return;
            if(!blob){
                $btn.prop('disabled', false);
                return;
            }
            var croppedFile = new File([blob], 'profile_square_' + Date.now() + '.png', { type: 'image/png' });
            pendingOriginalEditPictureFile = null;
            hideEditPictureCropperModal();
            try { dz.removeFile(pending); } catch (e) {}
            dz._suppressCrop = true;
            dz.addFile(croppedFile);
            pendingOriginalEditPictureFile = null;
            $btn.prop('disabled', false);
        }, 'image/png');
    });

    return dz;
}
function loadProfile(user, showPage){
    if(profileLoaded && profileLoaded.username === user) return;
    $.ajax({
        url: 'php/functions/profile-load.php',
        method: 'POST',
        dataType: 'json',
        data: { username : user },
        beforeSend: function() {
            $('.profile-field').text('Loading profile...');
        },
        success: function(response) {
            if(response.status === 'error'){
                $('#error-message').text(response.message);
            }else{
                //$('#welcome-message').text('Welcome, ' + response.username);
                profileLoaded = response;
                if(showPage){
                    showProfile();
                }
            } 
        },
        error: function() {
            $('.profile-field').text('An error occurred while loading the profile.');
        }
    });
}
function loadFavorites(user){
    $.ajax({
        url: 'php/functions/favorites-load.php',
        method: 'POST',
        dataType: 'json',
        data: { username : user },
        beforeSend: function() {
            $('#favorites-list').html('Loading favorites...');
        },
        success: function(response) {
            if(response.status === 'error'){
                $('#favorites-list').text('Error loading favorites: ' + response.message);
            }else if(response.status === 'no_favorites'){
                $('#favorites-list').html('No favorites found.');
            }else{
                var $favorites = $('#favorites-list').empty();
                response.favorites.forEach(function(favorite) {
                    var cp = findPostById(favorite.postid);
                    if (!cp) return;
                    var label;
                    if (cp.list === 'playlist') label = cp.artist + ' - ' + cp.name;
                    else if (cp.list === 'youtube') label = cp.artist + ' - ' + cp.title;
                    else if (cp.list === 'episodes' || cp.list === 'mixtapes' || cp.list === 'interviews') label = cp.name;
                    else return;
                    var $item = $('<div class="favorite-item"></div>').attr('data-postid', favorite.postid).text(label);
                    if (currentSong && String(cp.postid) === String(currentSong.postid)) $item.addClass('active');
                    $favorites.append($item);
                });
                $('.favorite-item').click(function() {
                    var postid = $(this).data('postid');
                    var song = findPostById(postid);
                    if(song){
                        currentSong = song;
                        checkCurrentSong(currentSong);
                        playCurrentSong(true);
                    }
                });
            } 
        },
        error: function() {
            $('#favorites-list').html('An error occurred while loading favorites.');
        }
    });
}
function userLogout(){
    $.ajax({
        url: 'php/functions/user-logout.php',
        method: 'POST',
        dataType: 'json',
        success: function(response) {
            PublicCsrf.setToken(response.csrfToken);
            loggedIn = false;
            loggedInUser = null;
            userProfile = null;
            //$('#welcome-message').text('');
            $('#profile-username').text('User Profile');
            $('#profile-email').text('');
            $('#profile-phone').text('');
            $('#profile-zipcode').text('');
            $('#profile-location').text('');
            $('#profile-picture').attr('src', 'images/profilepictures/default.jpeg');
            setUpNav();
        },
        error: function(xhr) {
            $('#error-message').text((xhr.responseJSON && xhr.responseJSON.message) || 'Unable to log out. Please try again.');
        }
    });
}
function showProfile(){
    $('.page').css('display', 'none');
    $('#profile-username').text(profileLoaded.username);
    $('#profile-email').text(profileLoaded.email);
    $('#profile-phone').text(profileLoaded.phone);
    $('#profile-zipcode').text(profileLoaded.zipcode);
    $('#profile-location').text(profileLoaded.location);
    $('#profile-picture').attr('src', PublicSafety.safeUrl(profileLoaded.picture) || 'images/profilepictures/default.jpeg');
    $('#error-message').text("");
    if(profileLoaded.username === loggedInUser){
        $('input[name="editusername"]').val(profileLoaded.username);
        $('input[name="editemail"]').val(profileLoaded.email);
        $('input[name="editphone"]').val(profileLoaded.phone);
        $('input[name="editzipcode"]').val(profileLoaded.zipcode);
        $('input[name="editlocation"]').val(profileLoaded.location);
        $('.edit-profile-button').show();
        $('.change-password-link').css('display', 'block');
    } else {
        $('.edit-profile-form').hide();
        $('.edit-profile-button').hide();
        $('.change-password-link').css('display', 'none');
    }
    $('#profile-page').css('display', 'flex');
}
function updateProfileField(field, value){
    $.ajax({
        url: 'php/functions/profile-edit.php',
        method: 'POST',
        dataType: 'json',
        contentType: 'application/json',
        data: JSON.stringify({ field: field, value: value }),
        success: function(response) {
            if(response.status === 'error'){
                $.each(response, function(index, error) {
                    if(index !== 'status' && index !== 'message'){
                        $('.form-message').filter(function() { return $(this).attr('data-field') === index; }).text(error);
                    }
                });
                $('.form-message').filter(function() { return $(this).attr('data-field') === 'edit' + field; }).text(response.message);
            }else{
                loadProfile(loggedInUser);
            }
        },
        error: function() {
            $('.form-message').filter(function() { return $(this).attr('data-field') === 'edit' + field; }).text('An error occurred while updating the profile.');
        }
    });
}
$(document).ready(function(){
    editProfilePictureDropzone = initEditPictureDropzone();
    $('.edit-profile-form').hide();
    $('.edit-profile-button').click(function(){
        var field = $(this).data('field');
        $('form[data-field="' + field + '"]').toggle();
    });
    $('.edit-profile-button').hide();
    if(loggedIn){
        loadProfile(loggedInUser);
        loadFavorites(loggedInUser);
    }
    $('#profile-page').hide();
    $('#username-edit-form').submit(function(e){
        e.preventDefault();
        var newUsername = $(this).find('input[name="editusername"]').val();
        updateProfileField('username', newUsername);
    });
    $('#email-edit-form').submit(function(e){
        e.preventDefault();
        var newEmail = $(this).find('input[name="editemail"]').val();
        updateProfileField('email', newEmail);
    });
    $('#phone-edit-form').submit(function(e){
        e.preventDefault();
        var newPhone = $(this).find('input[name="editphone"]').val();
        updateProfileField('phone', newPhone);
    });
    $('#zipcode-edit-form').submit(function(e){
        e.preventDefault();
        var newZipcode = $(this).find('input[name="editzipcode"]').val();
        updateProfileField('zipcode', newZipcode);
    });
    $('#location-edit-form').submit(function(e){
        e.preventDefault();
        var newLocation = $(this).find('input[name="editlocation"]').val();
        updateProfileField('location', newLocation);
    });
    $('#picture-edit-form').submit(function(e){
        e.preventDefault();
        e.stopPropagation();
        var formData = new FormData(this);
        if(editProfilePictureDropzone && editProfilePictureDropzone.getAcceptedFiles().length > 0) {
            formData.append('profile_picture', editProfilePictureDropzone.getAcceptedFiles()[0]);
        }
        $.ajax({
            url: 'php/functions/profile-picture-change.php',
            method: 'POST',
            dataType: 'json',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if(response.status === 'error'){
                    $('#error-message').text(response.message);
                }else{
                    $('#error-message').text("");
                    editProfilePictureDropzone.removeAllFiles();
                    loadProfile(loggedInUser);
                }
            },
            error: function() {
                $('#error-message').text('An error occurred while updating the profile picture.');
            }
        });
    });
});
</script>
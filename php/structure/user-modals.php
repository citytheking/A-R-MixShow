<script src="js/public-safety.js"></script>
<style>
    #signup-modal, #login-modal, #forgot-password-modal{
        z-index:1200;
        border-radius: 4em;
        padding: 1em;
        background: #000;
    }
    #signup-form {
        max-height: 85vh; 
        overflow-y: auto;
        padding-top: 15rem;
        background: none;
        color:#fff;
    }
    #signup-form label, #login-form label, #forgot-password-form label {
        font-weight: bold;
        font-size:.9em;
        text-transform: uppercase;
        margin-top: 1.8em;
    }
    #signup-form h2, #login-form h2, #forgot-password-form h2 {
        font-size: 3em;
        color: #fff;
        font-weight: bold;
    }
    #login-form {
        max-height: 85vh; 
        overflow-y: auto;
        background: none;
        color:#fff;
    }
    #forgot-password-form {
        max-height: 85vh; 
        overflow-y: auto;
        background: none;
        color:#fff;
    }
    #signup-form input[type="text"],
    #signup-form input[type="password"],
    #signup-form input[type="email"],
    #signup-form textarea, #signup-form .dropzone,
    #login-form input[type="text"],
    #login-form input[type="password"], #forgot-password-form input[type="email"] {
        color: #fff;
        font-size: 1.2em;
        width: 100%;
        border: .3em solid #fff;
        background: none;
        padding: 0.5em;
    }
    a#sign-up-button, a#forgot-password-button {
        color: rgb(243, 32, 49);
        text-decoration: underline;
        cursor: pointer;
    }
</style>
<?php 
$registerMessage = []; 
$loggedIn = false;
if (isset($_SESSION['profile'])) {
    $loggedIn = true;
    $itpaa = $_SESSION['profile']['itpaa'];
}
?>
<div id="login-modal" class="modal">
    <div class="modal-content">
        <span class="close-button">&times;</span>
        <form class="edit-section" id="login-form" onsubmit="userLogin(event)">
            <h2>Sign In</h2>
            <label for="login-username">Username or Email</label>
            <input id="login-username" class="form-text-input" type="text" name="loginusername" placeholder="Username or Email" required>
            <label for="login-password">Password</label>
            <input id="login-password" class="form-text-input" type="password" name="loginpassword" placeholder="Password" required>
            <button id="login-button" name="login" type="submit">Sign In</button>
            <span class="form-message" id="login-message"></span>
            <p style="color: #fff;">Don't have an account? <a id="sign-up-button" href="#signup">Create one</a></p>
            <p><a id="forgot-password-button" href="#forgot-password">Forgot Password?</a></p>
        </form>
        
    </div>
</div>
<script>
    var loggedIn = false;
    var userProfile = null;
    var loggedInUser = null;
    var ttsr = false;
    var itpaa = 0;
    // Close only the dialog containing the control, including dynamically created dialogs.
    $(document).on('click', '.modal .close-button', function(e) {
        e.preventDefault();
        var $modal = $(this).closest('.modal');
        if ($modal.is('#signup-modal') && typeof cancelSignupCrop === 'function') cancelSignupCrop();
        if ($modal.is('#episode-timestamps-modal') && typeof closeEpisodeTimestampsModal === 'function') {
            closeEpisodeTimestampsModal();
        } else {
            $modal.hide();
        }
    });
    $(document).on('keydown', '.modal .close-button:not(button)', function(e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            $(this).trigger('click');
        }
    });
    $(document).ready(function() {
        $('.modal .close-button:not(button)').attr({role: 'button', tabindex: '0', 'aria-label': 'Close'});
    });
    <?php 
    if ($loggedIn) { 
        echo 'loggedIn = true;'; 
        echo 'loggedInUser ='. json_encode($_SESSION['profile']['username'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) .';';
        echo 'itpaa ='. json_encode($_SESSION['profile']['itpaa'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) .';';
        echo 'userProfile = ' . json_encode($_SESSION['profile'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) . ';';
    } 
    ?>
    function userLogin(e){
        e.preventDefault();
        var username = $('#login-form input[name="loginusername"]').val();
        var password = $('#login-form input[name="loginpassword"]').val();
        $.ajax({
            url: 'php/functions/user-login.php',
            method: 'POST',
            dataType: 'json',
            data: {
                loginusername: username,
                password: password
            },
            success: function(response) {
                if(response.status === 'error'){
                    $('#login-message').text(response.message);
                }else{
                    $('#login-message').text('');
                    $('#login-modal').hide();
                    loggedIn = true;
                    userProfile = response; 
                    profileLoaded = response;
                    loggedInUser = response.username;
                    setUpNav();
                    // Comments are temporarily unavailable.
                }
            },
            error: function(xhr) {
                $('#login-message').text((xhr.responseJSON && xhr.responseJSON.message) || 'Unable to sign in. Please try again.');
            }
        });
    }
</script>
<div id="signup-modal" class="modal user-modal">
    <div class="modal-content">
        <span class="close-button">&times;</span>
        <form class="edit-section" id="signup-form" method="post" enctype="multipart/form-data">
            <h2>Create Profile</h2>
            <label for="signup-username">Username</label>
            <input id="signup-username" class="form-text-input" type="text" <?php echo isset($_POST['username']) ? 'value="' . htmlspecialchars($_POST['username']) . '"' : ''; ?> name="username" placeholder="Username" required>
            <span class="form-message" data-field="username"></span>
            <label for="signup-password">Password</label>
            <input id="signup-password" class="form-text-input" type="password" name="password" placeholder="Password" required>
            <span class="form-requirements" id="password-requirements">Password must be at least 8 characters, include uppercase and lowercase letters, a number, and a special character.</span>
            <span class="form-message" data-field="password"></span>
            <label for="signup-confirm-password">Confirm Password</label>
            <input id="signup-confirm-password" class="form-text-input" type="password" name="confirm_password" placeholder="Confirm Password" required>
            <span class="form-message" data-field="confirm_password"></span>
            <label for="signup-email">Email</label>
            <input id="signup-email" class="form-text-input" type="email" <?php echo isset($_POST['email']) ? 'value="' . htmlspecialchars($_POST['email']) . '"' : ''; ?> pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$" name="email" placeholder="Email" required>
            <span class="form-message" data-field="email"></span>
            <label for="mailing-list-checkbox">Subscribe to mailing list</label>
            <!--<input type="hidden" name="mailing_list" value="no">-->
            <input type="checkbox" id="mailing-list-checkbox" name="mailing_list" value="yes">
            <span class="form-message" data-field="mailing_list"></span>
            <label for="signup-zipcode">Zipcode</label>
            <input id="signup-zipcode" class="form-text-input" type="text" <?php echo isset($_POST['zipcode']) ? 'value="' . htmlspecialchars($_POST['zipcode']) . '"' : ''; ?>  name="zipcode" placeholder="Zipcode" required>
            <span class="form-message" data-field="zipcode"></span>
            <label for="signup-location">Location (optional)</label>
            <input id="signup-location" class="form-text-input" type="text" <?php echo isset($_POST['location']) ? 'value="' . htmlspecialchars($_POST['location']) . '"' : ''; ?> name="location" placeholder="Location (optional)">
            <span class="form-message" data-field="location"></span>
            <label for="signup-phone">Phone (optional)</label>
            <input id="signup-phone" class="form-text-input" type="text" <?php echo isset($_POST['phone']) ? 'value="' . htmlspecialchars($_POST['phone']) . '"' : ''; ?> name="phone" placeholder="Phone (optional)">
            <span class="form-message" data-field="phone"></span>
            <label id="signup-profile-picture-label" for="signup-profile-picture-input">Profile Picture (optional)</label>
            <div class='dropzone' id='profile_picture'></div>
            <span class="form-message" data-field="picture"></span>
            <button name="register" id="register-button" type="submit">Create Account</button>
            <span class="form-message" data-field="submit"></span>
        </form>
    </div>
</div>
<link href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css" rel="stylesheet" />
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
<script>
if (typeof Dropzone !== 'undefined') {
    Dropzone.autoDiscover = false;
} else {
    console.warn('Dropzone not loaded - continuing without it');
}
//Dropzone.autoDiscover = false;
var profilePictureDropzone = null;
var cropperInstance = null;
var pendingSignupCrop = null;
function cancelSignupCrop(){
    var pending = pendingSignupCrop;
    pendingSignupCrop = null;
    $('#cropperModal').hide();
    $('#cropConfirmBtn').prop('disabled', false);
    if (cropperInstance) { cropperInstance.destroy(); cropperInstance = null; }
    if (pending && pending.dz.files.indexOf(pending.file) !== -1) pending.dz.removeFile(pending.file);
}
// Reusable setup: attaches Dropzone to selector and enables crop-to-square flow.
function setupCropDropzone(selector, uploadUrl, paramName, maxSizeMB = 2){
    var dz = new Dropzone(selector, {
        url: uploadUrl,
        paramName: paramName,
        maxFilesize: maxSizeMB,
        maxFiles: 1,
        autoProcessQueue: false,
        acceptedFiles: 'image/*',
        addRemoveLinks: true,
        dictDefaultMessage: 'Drag & drop your profile picture here',
        dictRemoveFile: 'Remove File',
    });

    // Dropzone replaces its hidden input after each selection.
    function labelProfilePictureInput() {
        if (dz.hiddenFileInput) {
            dz.hiddenFileInput.id = 'signup-profile-picture-input';
            dz.hiddenFileInput.setAttribute('aria-labelledby', 'signup-profile-picture-label');
        }
    }
    labelProfilePictureInput();
    new MutationObserver(labelProfilePictureInput).observe(document.body, { childList: true });

    dz.on('addedfile', function(file){
        // If we programmatically added this file (cropped), skip opening cropper
        if (dz._suppressCrop) { dz._suppressCrop = false; return; }
        if (pendingSignupCrop) cancelSignupCrop();
        var pending = pendingSignupCrop = { dz: dz, file: file };
        $('#cropConfirmBtn').prop('disabled', true);
        $('#cropperModal').css('display', 'flex');
        var reader = new FileReader();
        reader.onload = function(edz){
            if (pendingSignupCrop !== pending || dz.files.indexOf(file) === -1) return;
            $('#imageToCrop').attr('src', edz.target.result);
            if(cropperInstance) { cropperInstance.destroy(); cropperInstance = null; }
            var image = document.getElementById('imageToCrop');
            cropperInstance = new Cropper(image, { aspectRatio: 1, viewMode: 1 });
            $('#cropConfirmBtn').prop('disabled', false);
        };
        reader.onerror = function(){ console.error('Unable to read profile picture. Cancel and try again.'); };
        reader.readAsDataURL(file);
    });

    dz.on('removedfile', function(file){
        if (pendingSignupCrop && pendingSignupCrop.dz === dz && pendingSignupCrop.file === file) cancelSignupCrop();
    });

    $('#cropCancelBtn').off('click').on('click', cancelSignupCrop);
    $('#cropConfirmBtn').off('click').on('click', function(){
            var $btn = $(this);
            var pending = pendingSignupCrop;
            $btn.prop('disabled', true);
            if(!cropperInstance || !pending){
                console.warn('No cropper instance available');
                $btn.prop('disabled', false);
                return;
            }
            var canvas;
            try{
                canvas = cropperInstance.getCroppedCanvas({ width: 800, height: 800 });
            }catch(err){
                console.error('Error getting cropped canvas', err);
                $btn.prop('disabled', false);
                return;
            }
            if (!canvas) { $btn.prop('disabled', false); return; }
            // Convert to blob and add to Dropzone
            canvas.toBlob(function(blob){
                if (pendingSignupCrop !== pending) return;
                if(!blob){ console.error('Cropped blob is null'); $btn.prop('disabled', false); return; }
                var croppedFile = new File([blob], 'cropped_' + Date.now() + '.png', { type: blob.type });
                pendingSignupCrop = null;
                $('#cropperModal').hide();
                if (cropperInstance) { cropperInstance.destroy(); cropperInstance = null; }
                try{
                    dz.removeFile(pending.file);
                }catch(e){ console.warn('removeAllFiles failed', e); }
                try{
                    // mark to suppress cropper for this programmatic add
                    dz._suppressCrop = true;
                    dz.addFile(croppedFile);
                    console.log('Cropped file added to Dropzone', croppedFile);
                }catch(e){
                    console.error('Failed to add cropped file to Dropzone', e);
                    dz._suppressCrop = false;
                }
                $btn.prop('disabled', false);
            }, 'image/png');
    });

    return dz;
}

$(document).ready(function() {
    profilePictureDropzone = (typeof Dropzone !== 'undefined') ? setupCropDropzone('#profile_picture', 'php/functions/user-registration.php', 'profile_picture', 2) : null;

    $(document).on('submit', '#signup-form', function(e){
        e.preventDefault();
        console.log('signup-form submit handler fired');
        var formData = new FormData(this);
        if(profilePictureDropzone && profilePictureDropzone.getAcceptedFiles && profilePictureDropzone.getAcceptedFiles().length > 0) {
            formData.append('profile_picture', profilePictureDropzone.getAcceptedFiles()[0]);
        }
        $.ajax({
            url: 'php/functions/user-registration.php',
            method: 'POST',
            dataType: 'json',
            processData: false,
            contentType: false,
            data: formData,
            beforeSend: function() {
                console.log('signup ajax beforeSend');
                $('#signup-form .form-message[data-field="submit"]').text('Registering...');
            },
            error: function(xhr, status, error) {
                console.error('signup ajax error', status, error, xhr);
                $('#signup-form .form-message[data-field="submit"]').text('An error occurred: ' + error);
            },
            success: function(response) {
                $registerMessage = response[0];
                $.each($registerMessage, function(key, message) {
                    if(key !== 'status') {
                        $('.form-message').filter(function() { return $(this).attr('data-field') === key; }).text(message);
                    }
                });
                if($registerMessage.status === 'success'){
                    $('#signup-modal').css('display', 'none');
                    $('#signup-form')[0].reset();
                    $('#login-modal').css('display', 'flex');
                    $('#login-message').text($registerMessage['submit']);
                    if(profilePictureDropzone && profilePictureDropzone.removeAllFiles) profilePictureDropzone.removeAllFiles();
                }
            }
        });
    });
});

</script>
<div id="forgot-password-modal" class="modal">
    <div class="modal-content">
        <span class="close-button">&times;</span>
        <form class="edit-section" id="forgot-password-form" onsubmit="forgotPassword(event)">
            <h2>Reset Password</h2>
            <label for="forgot-password-email">Email Address</label>
            <input id="forgot-password-email" class="form-text-input" type="email" name="email" placeholder="Enter your email address" required>
            <button id="reset-password-button" name="reset_password" type="submit">Send Reset Link</button>
            <span class="form-message" id="forgot-password-message"></span>
        </form>
    </div>
</div>
<script>
    var token = null;
    $(document).ready(function(){
        $('.modal').css('display','none');
        if(urlParams.has('rt')){
            token = urlParams.get('rt');
            $.ajax({
                url: 'php/functions/profile-password-reset.php',
                method: 'POST',
                dataType: 'text',
                data: { token: token },
                beforeSend: function() {
                    $('#forgot-password-form').css('display', 'none');
                    $('#forgot-password-modal .modal-content').append('<div id="reset-container"><p>Loading...</p></div>');
                    $('#forgot-password-modal').css('display', 'flex');
                },
                success: function(response) {
                    var $container = $('#reset-container').empty();
                    if (typeof response === 'string' && response.indexOf('<form id="reset-password-form"') === 0) {
                        var $form = $('<form id="reset-password-form" class="edit-section" method="POST"></form>');
                        $form.append($('<input type="hidden" name="token">').val(token));
                        $form.append('<label for="new_password">New Password:</label><input type="password" name="new_password" required placeholder="New Password"><input type="checkbox" id="show-password"> Show Password <input type="password" name="new_confirm_password" required placeholder="Confirm Password"><input type="checkbox" id="show-confirm-password"> Show Confirm Password <button value="Reset Password" type="submit">Reset Password</button><span id="reset-password-message"></span>');
                        $container.append($form);
                    } else {
                        $container.text(response);
                    }
                },
                error: function() {
                    $('#reset-container').text('Unable to load the reset form. Please try again.');
                }
            });
        }
        $('#forgot-password-button').click(function(e){
            e.preventDefault();
            $('.modal').css('display','none');
            $('#forgot-password-modal').css('display', 'flex');
        });
        $('#sign-up-button').click(function(e){
            e.preventDefault();
            $('.modal').css('display','none');
            $('#signup-modal').css('display', 'flex');
        });
     
        $("#forgot-password-modal").on("change", "#show-password", function() {
            var passwordField = $("input[name='new_password']");
            if (this.checked) {
                passwordField.attr("type", "text");
            } else {
                passwordField.attr("type", "password");
            }
        });
            
        $("#forgot-password-modal").on("change", "#show-confirm-password", function() {
            var confirmPasswordField = $("input[name='new_confirm_password']");
            if (this.checked) {
                confirmPasswordField.attr("type", "text");
            } else {
                confirmPasswordField.attr("type", "password");
            }
        });

        $('#forgot-password-modal').on('submit', '#reset-password-form', function(e){
            e.preventDefault();
            var newPassword = $(this).find('input[name="new_password"]').val();
            var confirmPassword = $(this).find('input[name="new_confirm_password"]').val();
            //alert('New Password: ' + newPassword + '\nConfirm Password: ' + confirmPassword);
            /*
            if(newPassword !== confirmPassword){
                $('#reset-password-message').text('Passwords do not match.');
                return;
            }*/
            $.ajax({
                url: 'php/functions/profile-password-reset.php',
                method: 'POST',
                dataType: 'text',
                data: { new_password: newPassword, new_confirm_password: confirmPassword, token: token },
                beforeSend: function() {
                    $('#reset-password-message').text('Processing...');
                },
                success: function(resp) {
                    $('#reset-password-message').text(resp);
                    if(resp.includes('successfully')){
                        setTimeout(function(){
                            if (!$('#forgot-password-modal').is(':visible')) return;
                            $('#forgot-password-modal').css('display', 'none');
                            $('#login-modal').css('display', 'flex');
                            $('#login-message').text('Password reset successfully. Please log in.');
                            $('#reset-password-form')[0].reset();
                            $('#forgot-password-message').text('');
                            $('#forgot-password-form').css('display', 'flex');
                            $('#reset-container').remove();
                        }, 2000);
                    }
                },
                error: function(xhr) {
                    $('#reset-password-message').text((xhr.responseJSON && xhr.responseJSON.message) || 'Unable to reset the password. Please try again.');
                }
            });
        });
    });
    function forgotPassword(e){
        e.preventDefault();
        var email = $('#forgot-password-form input[name="email"]').val();
        $.ajax({
            url: 'php/functions/profile-password-reset.php',
            method: 'POST',
            dataType: 'text',
            data: { email: email },
            success: function(response) {
                $('#forgot-password-message').text("If an account with that email exists, a reset link has been sent.");
            },
            error: function(xhr) {
                $('#forgot-password-message').text((xhr.responseJSON && xhr.responseJSON.message) || 'Unable to request a reset link. Please try again.');
            }
        });
    }
</script>
<div id="cropperModal" class="cropper-modal-overlay">
  <div class="cropper-wrapper">
    <img id="imageToCrop" src="" alt="Source Image">
  </div>
    <div class="cropper-actions">
        <button type="button" id="cropCancelBtn" class="crop-btn">Cancel</button>
        <button type="button" id="cropConfirmBtn" class="crop-btn">Confirm Crop</button>
    </div>
</div>
<style>
.cropper-modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.7);z-index:9999;align-items:center;justify-content:center;flex-direction:column}
.cropper-wrapper{background:#fff;padding:12px;border-radius:6px;max-width:90%;max-height:calc(100vh - 8rem);overflow:auto}
.cropper-wrapper img{max-width:100%;height:auto;display:block}
.crop-btn{display:inline-block;margin:8px;padding:8px 12px;border:none;background:#2b6cb0;color:#fff;border-radius:4px;cursor:pointer}
.cropper-actions{display:flex;flex-wrap:wrap;justify-content:center;flex-shrink:0}
#cropCancelBtn{background:#666}
</style>
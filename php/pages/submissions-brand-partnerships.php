<style>
    #submissions-brand-partnerships-page {
        background-color: rgb(243, 32, 49);
        color: #fff;
        padding: 1em;
        text-align: left;;
    }
    #bp-submission-form-title{
        font-size: 3em;
        text-align:left;
    }
    #bp-submission-form-introduction {
        width: 90%;
        margin: 0.5em 0;
        font-family: "Pliant", sans-serif;
        color: #fff;
        font-size: 1.2em;
        font-weight: 600;
        text-align: left;

    }
    #bp-submission-form {
        width: 90%;
        margin: 0 auto;
        background: none;
        color: #fff;
        align-items: flex-start;
    }
    #bp-submission-form label {
        font-weight: bold;
        font-size:.9em;
        text-transform: uppercase;
    }
    #bp-submission-form input[type="text"],
    #bp-submission-form input[type="email"],
    #bp-submission-form textarea, #bp-submission-form .dropzone {
        color: #fff;
        font-size: 1.2em;
        width: 100%;
        padding: 0.5em;
        background: none;
        border: .2em solid #fff;
        font-weight:600;
        font-family: "Pliant", sans-serif;
    }
    #bp-submit-track-button {
        background-color: #fff;
        color: rgb(243, 32, 49);
        font-size: 1.5em;
        padding: 0.5em 1em;
        border: none;
        cursor: pointer;
    }
    #bp-submission-status {
        font-size: 1.2em;
        color: #fff;
    }
    .dropzone{
        color:#000;
        width:100%;
    }
</style>
<!--<h2 class="page-title">Submit Your Music</h2>-->
<form class="edit-section" id="bp-submission-form">
    <h3 id="bp-submission-form-title">BRAND PARTNERSHIPS</h3>
    <p>Sign in before submitting a track.</p>
    <p id="bp-submission-form-introduction">Independent and hungry? This is the door. Send your record to the show inbox. If it's real, it spins. Strength is in the voice, not the label. </p>
    <!-- Form fields -->
    <label for="bp-submit_name">Your Name</label><br/>
    <input class="form-text-input" id="bp-submit_name" name="name" type="text" required><br/>
    <label for="bp-submit_email">Email</label><br/>
    <input class="form-text-input" id="bp-submit_email" name="email" type="email" required><br/>
    <label for="bp-submit_title">Track Title</label><br/>
    <input class="form-text-input" id="bp-submit_title" name="title" type="text" required><br/>
    <label for="bp-submit_artist">Artist</label><br/>
    <input class="form-text-input" id="bp-submit_artist" name="artist" type="text" required><br/>
    <label for="bp-submit_description">Description</label><br/>
    <textarea id="bp-submit_description" name="description" maxlength="1000" rows="4" placeholder="Optional info about the track"></textarea><br/>
    <label>Track File (MP3)</label>
    <div id="bp-submission-dropzone" class="dropzone"></div>
    <br/>
    <button id="bp-submit-track-button" type="button">Submit Track</button>
    <div id="bp-submission-status" style="margin-top:8px"></div>
</form>
<script>
Dropzone.autoDiscover = false;
var submissionDZ = null;

$(document).ready(function(){
    submissionDZ = new Dropzone('#bp-submission-dropzone', {
        url: 'php/functions/submission-submit.php',
        paramName: 'trackfile',
        maxFilesize: 25, // MB
        maxFiles: 1,
        acceptedFiles: '.mp3,audio/mpeg',
        autoProcessQueue: false,
        addRemoveLinks: true,
        dictDefaultMessage: 'Drop MP3 here or click to choose file',
    });

    $('#bp-submit-track-button').on('click', function(){
        var statusEl = $('#bp-submission-status');
        statusEl.text('');
        // basic client-side validation
        if(!$('#bp-submit_name').val() || !$('#bp-submit_email').val() || !$('#bp-submit_title').val() || !$('#bp-submit_artist').val()){
            statusEl.text('Please fill required fields.');
            return;
        }
        if(submissionDZ.getAcceptedFiles().length === 0){
            statusEl.text('Please attach an MP3 file.');
            return;
        }

        $('#bp-submit-track-button').prop('disabled', true).text('Submitting...');
        var fd = new FormData();
        fd.append('name', $('#bp-submit_name').val());
        fd.append('email', $('#bp-submit_email').val());
        fd.append('title', $('#bp-submit_title').val());
        fd.append('artist', $('#bp-submit_artist').val());
        fd.append('description', $('#bp-submit_description').val());
        fd.append('trackfile', submissionDZ.getAcceptedFiles()[0]);

        $.ajax({
            url: 'php/functions/submission-submit.php',
            method: 'POST',
            dataType: 'json',
            data: fd,
            processData: false,
            contentType: false,
            success: function(resp){
                try{ var j = (typeof resp === 'object') ? resp : JSON.parse(resp); } catch(e){ j = { status: 'error', message: 'Invalid server response' }; }
                if(j.status === 'success'){
                    statusEl.text('Submission received. Thank you!');
                    $('#bp-submission-form')[0].reset();
                    submissionDZ.removeAllFiles(true);
                } else {
                    statusEl.text('Error: ' + (j.message || 'Submission failed'));
                }
            },
            error: function(xhr){
                statusEl.text(xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Upload failed.');
            },
            complete: function(){ $('#bp-submit-track-button').prop('disabled', false).text('Submit Track'); }
        });
    });
});
</script>
<style>
</style>

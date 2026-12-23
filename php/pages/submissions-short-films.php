<style>
    #submissions-short-films-page {
        background-color: rgb(243, 32, 49);
        color: #fff;
        padding: 1em;
        text-align: left;;
    }
    #sf-submission-form-title{
        font-size: 3em;
        text-align:left;
    }
    #sf-submission-form-introduction {
        width: 90%;
        margin: 0.5em 0;
        font-family: "Pliant", sans-serif;
        color: #fff;
        font-size: 1.2em;
        font-weight: 600;
        text-align: left;

    }
    #sf-submission-form {
        width: 90%;
        margin: 0 auto;
        background: none;
        color: #fff;
        align-items: flex-start;
    }
    #sf-submission-form label {
        font-weight: bold;
        font-size:.9em;
        text-transform: uppercase;
    }
    #sf-submission-form input[type="text"],
    #sf-submission-form input[type="email"],
    #sf-submission-form textarea, #sf-submission-form .dropzone {
        color: #fff;
        font-size: 1.2em;
        width: 100%;
        padding: 0.5em;
        background: none;
        border: .2em solid #fff;
        font-weight:600;
        font-family: "Pliant", sans-serif;
    }
    #sf-submit-track-button {
        background-color: #fff;
        color: rgb(243, 32, 49);
        font-size: 1.5em;
        padding: 0.5em 1em;
        border: none;
        cursor: pointer;
    }
    #sf-submission-status {
        font-size: 1.2em;
        color: #fff;
    }
    .dropzone{
        color:#000;
        width:100%;
    }
</style>
<!--<h2 class="page-title">Submit Your Music</h2>-->
<form class="edit-section" id="sf-submission-form">
    <h3 id="sf-submission-form-title">SUBMIT A SHORT FILM</h3>
    <p>Sign in before submitting a track.</p>
    <p id="sf-submission-form-introduction">Independent and hungry? This is the door. Send your record to the show inbox. If it's real, it spins. Strength is in the voice, not the label. </p>
    <!-- Form fields -->
    <label for="sf-submit_name">Your Name</label><br/>
    <input class="form-text-input" id="sf-submit_name" name="name" type="text" required><br/>
    <label for="sf-submit_email">Email</label><br/>
    <input class="form-text-input" id="sf-submit_email" name="email" type="email" required><br/>
    <label for="sf-submit_title">Track Title</label><br/>
    <input class="form-text-input" id="sf-submit_title" name="title" type="text" required><br/>
    <label for="sf-submit_artist">Artist</label><br/>
    <input class="form-text-input" id="sf-submit_artist" name="artist" type="text" required><br/>
    <label for="sf-submit_description">Description</label><br/>
    <textarea id="sf-submit_description" name="description" maxlength="1000" rows="4" placeholder="Optional info about the track"></textarea><br/>
    <label>Track File (MP3)</label>
    <div id="sf-submission-dropzone" class="dropzone"></div>
    <br/>
    <button id="sf-submit-track-button" type="button">Submit Track</button>
    <div id="sf-submission-status" style="margin-top:8px"></div>
</form>
<script>
Dropzone.autoDiscover = false;
var submissionDZ = null;

$(document).ready(function(){
    submissionDZ = new Dropzone('#sf-submission-dropzone', {
        url: 'php/functions/submission-submit.php',
        paramName: 'trackfile',
        maxFilesize: 25, // MB
        maxFiles: 1,
        acceptedFiles: '.mp3,audio/mpeg',
        autoProcessQueue: false,
        addRemoveLinks: true,
        dictDefaultMessage: 'Drop MP3 here or click to choose file',
    });

    $('#sf-submit-track-button').on('click', function(){
        var statusEl = $('#sf-submission-status');
        statusEl.text('');
        // basic client-side validation
        if(!$('#sf-submit_name').val() || !$('#sf-submit_email').val() || !$('#sf-submit_title').val() || !$('#sf-submit_artist').val()){
            statusEl.text('Please fill required fields.');
            return;
        }
        if(submissionDZ.getAcceptedFiles().length === 0){
            statusEl.text('Please attach an MP3 file.');
            return;
        }

        $('#sf-submit-track-button').prop('disabled', true).text('Submitting...');
        var fd = new FormData();
        fd.append('name', $('#sf-submit_name').val());
        fd.append('email', $('#sf-submit_email').val());
        fd.append('title', $('#sf-submit_title').val());
        fd.append('artist', $('#sf-submit_artist').val());
        fd.append('description', $('#sf-submit_description').val());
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
                    $('#sf-submission-form')[0].reset();
                    submissionDZ.removeAllFiles(true);
                } else {
                    statusEl.text('Error: ' + (j.message || 'Submission failed'));
                }
            },
            error: function(xhr){
                statusEl.text(xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Upload failed.');
            },
            complete: function(){ $('#sf-submit-track-button').prop('disabled', false).text('Submit Track'); }
        });
    });
});
</script>
<style>
</style>

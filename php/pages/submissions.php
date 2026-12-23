<style>
    #submissions-page {
        background-color: rgb(243, 32, 49);
        color: #fff;
        padding: 1em;
        text-align: left;;
    }
    #submission-form-title{
        font-size: 3em;
        text-align:left;
    }
    #submission-form-introduction {
        width: 90%;
        margin: 0.5em 0;
        font-family: "Pliant", sans-serif;
        color: #fff;
        font-size: 1.2em;
        font-weight: 600;
        text-align: left;

    }
    #submission-form {
        width: 90%;
        margin: 0 auto;
        background: none;
        color: #fff;
        align-items: flex-start;
    }
    #submission-form label {
        font-weight: bold;
        font-size:.9em;
        text-transform: uppercase;
    }
    #submission-form input[type="text"],
    #submission-form input[type="email"],
    #submission-form textarea, #submission-form .dropzone {
        color: #fff;
        font-size: 1.2em;
        width: 100%;
        padding: 0.5em;
        background: none;
        border: .2em solid #fff;
        font-weight:600;
        font-family: "Pliant", sans-serif;
    }
    #submit-track-button {
        background-color: #fff;
        color: rgb(243, 32, 49);
        font-size: 1.5em;
        padding: 0.5em 1em;
        border: none;
        cursor: pointer;
    }
    #submission-status {
        font-size: 1.2em;
        color: #fff;
    }
    .dropzone{
        color:#000;
        width:100%;
    }
</style>
<!--<h2 class="page-title">Submit Your Music</h2>-->
<form class="edit-section" id="submission-form">
    <h3 id="submission-form-title">SUBMIT YOUR MUSIC</h3>
    <p>Sign in before submitting a track.</p>
    <p id="submission-form-introduction">Independent and hungry? This is the door. Send your record to the show inbox. If it's real, it spins. Strength is in the voice, not the label. </p>
    <!-- Form fields -->
    <label for="submit_name">Your Name</label><br/>
    <input class="form-text-input" id="submit_name" name="name" type="text" required><br/>
    <label for="submit_email">Email</label><br/>
    <input class="form-text-input" id="submit_email" name="email" type="email" required><br/>
    <label for="submit_title">Track Title</label><br/>
    <input class="form-text-input" id="submit_title" name="title" type="text" required><br/>
    <label for="submit_artist">Artist</label><br/>
    <input class="form-text-input" id="submit_artist" name="artist" type="text" required><br/>
    <label for="submit_description">Description</label><br/>
    <textarea id="submit_description" name="description" maxlength="1000" rows="4" placeholder="Optional info about the track"></textarea><br/>
    <label>Track File (MP3)</label>
    <div id="submission-dropzone" class="dropzone"></div>
    <br/>
    <button id="submit-track-button" type="button">Submit Track</button>
    <div id="submission-status" style="margin-top:8px"></div>
</form>
<script>
Dropzone.autoDiscover = false;
var submissionDZ = null;

$(document).ready(function(){
    submissionDZ = new Dropzone('#submission-dropzone', {
        url: 'php/functions/submission-submit.php',
        paramName: 'trackfile',
        maxFilesize: 25, // MB
        maxFiles: 1,
        acceptedFiles: '.mp3,audio/mpeg',
        autoProcessQueue: false,
        addRemoveLinks: true,
        dictDefaultMessage: 'Drop MP3 here or click to choose file',
    });

    $('#submit-track-button').on('click', function(){
        var statusEl = $('#submission-status');
        statusEl.text('');
        // basic client-side validation
        if(!$('#submit_name').val() || !$('#submit_email').val() || !$('#submit_title').val() || !$('#submit_artist').val()){
            statusEl.text('Please fill required fields.');
            return;
        }
        if(submissionDZ.getAcceptedFiles().length === 0){
            statusEl.text('Please attach an MP3 file.');
            return;
        }

        $('#submit-track-button').prop('disabled', true).text('Submitting...');
        var fd = new FormData();
        fd.append('name', $('#submit_name').val());
        fd.append('email', $('#submit_email').val());
        fd.append('title', $('#submit_title').val());
        fd.append('artist', $('#submit_artist').val());
        fd.append('description', $('#submit_description').val());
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
                    $('#submission-form')[0].reset();
                    submissionDZ.removeAllFiles(true);
                } else {
                    statusEl.text('Error: ' + (j.message || 'Submission failed'));
                }
            },
            error: function(xhr){
                statusEl.text(xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Upload failed.');
            },
            complete: function(){ $('#submit-track-button').prop('disabled', false).text('Submit Track'); }
        });
    });
});
</script>
<style>
</style>

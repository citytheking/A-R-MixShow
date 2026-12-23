$(document).ready(function() {
    //userServices();
    //setUpLiveStream();
    // 1. Get the query string from the window location
    //const urlParams = new URLSearchParams(window.location.search);
    // 2. Check if a specific GET parameter exists
    //commentFooter();
    //$('#main-comment-button').hide();
    setupTextareaCounters();
    // Submissions admin handlers
    $(document).on('click', '.edit-submission-btn', function() {
        var tr = $(this).closest('tr');
        var id = tr.data('id');
        $('#edit-sub-id').val(id);
        $('#edit-sub-name').val(tr.find('td').eq(0).text());
        $('#edit-sub-email').val(tr.find('td').eq(1).text());
        $('#edit-sub-title').val(tr.find('.sub-title').text());
        $('#edit-sub-artist').val(tr.find('.sub-artist').text());
        $('#edit-sub-desc').val('');
        $('#edit-submission-modal').show();
    });

    $(document).on('click', '.delete-submission-btn', function() {
        if (!confirm('Delete this submission?')) return;
        var tr = $(this).closest('tr');
        var id = tr.data('id');
        $.post('php/delete_submission.php', { id: id }, function(res) {
            try { var r = JSON.parse(res); } catch(e) { alert('Unexpected response'); return; }
            if (r.success) {
                tr.remove();
            } else {
                alert('Error: ' + (r.error || 'Unknown'));
            }
        });
    });

    // Modal close
    $(document).on('click', '#edit-submission-modal .close-button', function() {
        $('#edit-submission-modal').hide();
    });

    $('#edit-submission-form').on('submit', function(e) {
        e.preventDefault();
        var data = $(this).serialize();
        $.post('php/edit_submission.php', data, function(res) {
            try { var r = JSON.parse(res); } catch(e) { alert('Unexpected response'); return; }
            if (r.success) {
                // update row in table
                var tr = $('#submissions-table').find('tr[data-id="' + $('#edit-sub-id').val() + '"]');
                tr.find('td').eq(0).text($('#edit-sub-name').val());
                tr.find('td').eq(1).text($('#edit-sub-email').val());
                tr.find('.sub-title').text($('#edit-sub-title').val());
                tr.find('.sub-artist').text($('#edit-sub-artist').val());
                $('#edit-submission-modal').hide();
            } else {
                alert('Error: ' + (r.error || 'Unknown'));
            }
        });
    });
});

function setupTextareaCounters(){
    // Attach counters to all textareas
    $('textarea').each(function(){
        var $ta = $(this);
        // avoid duplicate counters
        if ($ta.next('.char-count').length) return;
        var max = $ta.attr('maxlength');
        if (max) {
            var $counter = $('<div class="char-count" aria-hidden="true"></div>');
            $ta.after($counter);
            function update(){
                var len = $ta.val().length;
                if (max) {
                    $counter.text(len + ' / ' + max + ' characters');
                    if (len > max) $counter.addClass('over'); else $counter.removeClass('over');
                } else {
                    $counter.text(len + ' characters');
                }
            }
            $ta.on('input change', update);
            update();
        }
    });
}
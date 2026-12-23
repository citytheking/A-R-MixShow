$(document).ready(function() {
    setupTextareaCounters();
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
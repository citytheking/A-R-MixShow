<?php require_once __DIR__ . '/../structure/admin-auth.php'; requireAdmin(); ?>
<script>
$(function() {
    var $to = $('#email-recipient');
    var $bcc = $('#email-bcc');
    var $subscribers = $('#mailing-edit-form .mail-recipient-checkbox');
    var $selectAll = $('#mail-select-all');
    var $status = $('#send-email-status').attr({role: 'status', 'aria-live': 'polite'});

    function addresses() {
        return $bcc.val().split(',').map(function(address) { return address.trim(); }).filter(Boolean);
    }
    function emailFor(checkbox) {
        return String($(checkbox).closest('.mail-item').attr('data-email') || '').trim();
    }
    function refreshSelection() {
        var selected = addresses().map(function(address) { return address.toLowerCase(); });
        $subscribers.each(function() {
            this.checked = selected.indexOf(emailFor(this).toLowerCase()) !== -1;
        });
        var count = $subscribers.filter(':checked').length;
        $selectAll.prop('checked', $subscribers.length > 0 && count === $subscribers.length)
            .prop('indeterminate', count > 0 && count < $subscribers.length)
            .prop('disabled', $subscribers.length === 0);
    }
    function updateRecipients(checkboxes, checked) {
        var current = addresses();
        var selected = [];
        checkboxes.each(function() {
            var email = emailFor(this);
            if (email && selected.indexOf(email.toLowerCase()) === -1) selected.push(email.toLowerCase());
            if (checked && email && !current.some(function(value) { return value.toLowerCase() === email.toLowerCase(); })) current.push(email);
        });
        if (!checked) current = current.filter(function(value) { return selected.indexOf(value.toLowerCase()) === -1; });
        $bcc.val(current.join(', '));
        refreshSelection();
    }
    $subscribers.on('change', function() { updateRecipients($(this), this.checked); });
    $selectAll.on('change', function() { updateRecipients($subscribers, this.checked); });
    $bcc.on('input', refreshSelection);
    refreshSelection();

    $('#send-email-form').on('submit', function(e) {
        e.preventDefault();
        var form = this;
        var fields = [[$to, 'To'], [$('#email-cc'), 'CC'], [$bcc, 'BCC']];
        var emailPattern = /^[^\s@,]+@[^\s@,]+\.[^\s@,]+$/;
        var recipientCount = 0;
        for (var i = 0; i < fields.length; i++) {
            var value = fields[i][0].val().trim();
            var parts = value ? value.split(',').map(function(part) { return part.trim(); }) : [];
            if (parts.some(function(part) { return !emailPattern.test(part); })) {
                $status.text('Enter valid comma-separated email addresses in ' + fields[i][1] + '.');
                fields[i][0].trigger('focus');
                return;
            }
            recipientCount += parts.length;
        }
        if (!recipientCount) {
            $status.text('Enter at least one recipient in To, CC, or BCC.');
            $bcc.trigger('focus');
            return;
        }
        if (!form.subject.value.trim() || !form.message.value.trim()) {
            $status.text('Enter a subject and message.');
            return;
        }
        var $button = $('#send-email-button').prop('disabled', true);
        $status.text('Sending...');
        $.ajax({
            url: 'php/functions/sendemail.php',
            method: 'POST',
            dataType: 'json',
            data: $(form).serialize(),
            success: function(response) {
                if (!response || response.status !== 'success') {
                    $status.text(response && response.message ? response.message : 'Email could not be sent.');
                    return;
                }
                form.reset();
                refreshSelection();
                $status.text(response.message);
            },
            error: function(xhr) {
                $status.text(xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Email could not be sent. Please try again.');
            },
            complete: function() { $button.prop('disabled', false); }
        });
    });
});
</script>
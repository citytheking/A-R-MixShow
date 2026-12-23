<style>
    #subscribe-page{
        padding: 2em;
        background-color: #000;
        color: #fff;
    }
    #subscribe-title{
        font-size: 3em;
        color: #fff;
        font-family: "Audiowide", sans-serif;

    }

    #subscribe-title-red{
        color: rgb(243, 32, 49);
    }
    #subscribe-intro{
        font-size: 1.2em;
        color: lightgray;
        font-family: "Pliant", sans-serif;
    }
    #subscribe-form{
        border: .5em solid #fff;
        background-color: #333;
        color: lightgray;
        padding: 1em;
    }
    #subscribe-form input[type="text"], #subscribe-form input[type="email"]{
        width: 100%;
        padding: .5em;
        margin: .5em 0;
        border: .1em solid lightgray;
        font-size: 1em;
        background-color: #000;
        color: lightgray;
    }
    @media only screen and (max-width: 768px) {
        #subscribe-form{
            width: 95%;
        }
    }
</style>
<form class="edit-section" id="subscribe-form">
    <span id="subscribe-title">PAY
    <span id="subscribe-title-red"> ATTENTION</span></span>
    <p id="subscribe-intro">New Episodes, Fire 50 drops, premieres and exclusives straight to your inbox before they hit the timeline. Join the list.</p>
    <input class="form-text-input" type="text" name="name" placeholder="Your Name" required><br/>
    <input class="form-text-input" type="email" name="email" placeholder="Your Email" required><br/>
    <button name="subscribe" type="submit">Subscribe</button>
    <span class="form-message" id="subscribe-message"><?php if (isset($subscribeMessage)) { echo htmlspecialchars((string) $subscribeMessage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?></span>
</form>
<script>
function addSubscription(){
    $('#subscribe-message').text('');
    var formData = $('#subscribe-form').serialize();
    $.ajax({
        url: 'php/functions/subscription-submit.php',
        method: 'POST',
        data: formData,
        dataType: 'json',
        success: function(response) {
            if(response && response.status === 'success'){
                $('#subscribe-message').text(response.message || 'Thank you for subscribing!');
                $('#subscribe-form')[0].reset();
            }else{
                $('#subscribe-message').text(response.message || 'Submission failed');
            }
        },
        error: function() {
            $('#subscribe-message').text('An error occurred. Please try again later.');
        }
    });
}
</script>
<script>
// Ensure form submit triggers AJAX instead of normal POST
$(function(){
    $('#subscribe-form').on('submit', function(e){
        e.preventDefault();
        addSubscription();
    });
});
</script>
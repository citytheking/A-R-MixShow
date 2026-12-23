function userServices(){
    
}
function userModal(){
    if(urlParams.get('a') === 'login'){
        $('#login-modal').show();
    }else if(urlParams.get('a') === 'register'){
        $('#signup-modal').show();
    }else if(urlParams.get('a') === 'registered'){
        $('#signup-modal').show();
        $('signup-form').hide();
    }
}
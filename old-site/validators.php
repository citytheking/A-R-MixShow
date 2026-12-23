<?php

class Validator{
    public $inputstring;
    public $validation_function;
    public $message = " ";
    public function check(){
        if( $validation_function($inputstring) === true ){
            return $this->$inputstring;
        }else{
            return false;
        }
    }
    public function __construct($inputstring, $validation_function){
        $this->inputstring = $inputstring;
        $this->validation_function = $validation_function;
        $this->message = "Invalid input.";
    }
} 

$titleValidator = new Validator($inputstring, function($inputstring){
    $this->message = "Title must be between 1 and 255 characters.";
    return strlen($inputstring) > 0 && strlen($inputstring) <= 255;
});
$artistValidator = new Validator($inputstring, function($inputstring){
    $this->message = "Artist must be between 1 and 255 characters.";
    return strlen($inputstring) > 0 && strlen($inputstring) <= 255;
});
$descriptionValidator = new Validator($inputstring, function($inputstring){
    $this->message = "Description must be 1000 characters or less.";
    return strlen($inputstring) <= 1000;
});
$commentValidator = new Validator($inputstring, function($inputstring){
    $this->message = "Comment must be between 1 and 1000 characters.";
    return strlen($inputstring) > 0 && strlen($inputstring) <= 1000;
});
$usernameValidator = new Validator($inputstring, function($inputstring){
    $this->message = "Username must be between 1 and 50 characters.";
    return strlen($inputstring) > 0 && strlen($inputstring) <= 50;
});
$passwordValidator = new Validator($inputstring, function($inputstring){
    $this->message = "Password must be at least 8 characters, include uppercase and lowercase letters, a number, and a special character.";
    return preg_match('/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{8,}$/', $inputstring);
    
});
$emailValidator = new Validator($inputstring, function($inputstring){
    $this->message = "Invalid email format.";
    return filter_var($inputstring, FILTER_VALIDATE_EMAIL);
});
$zipcodeValidator = new Validator($inputstring, function($inputstring){
    $this->message = "Enter your 5 digit zipcode.";
    return preg_match('/^\d{5}(-\d{4})?$/', $inputstring);
});


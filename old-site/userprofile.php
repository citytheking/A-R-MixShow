<?php
require_once __DIR__ . '/../php/functions/public-errors.php';
// Rest of your code
?>
<?php include 'php/databasetables.php'; ?>
<?php include 'php/userservices.php'; ?>
<?php include 'php/userservices-edit.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>The Street A&R Mixshow</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/player.css">
    <link rel="icon" href="images/logo.png" type="image/png">
    <script src="https://code.jquery.com/jquery-4.0.0.slim.min.js" integrity="sha256-8DGpv13HIm+5iDNWw1XqxgFB4mj+yOKFNb+tHBZOowc=" crossorigin="anonymous"></script>
</head>
<body>
    <header>
        <div class="site-title">The Street A&R Mixshow</div>
        <div class="header-logo-container">
            <img class="header-logo" src="images/logo.png" alt="The Street A&R Mixshow Logo">
        </div>
        <button class="nav-button">Menu</button>
        <section id="navigation" class="page-section">
        
        </section>
    </header>
    <div id="login-modal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2>Sign In</h2>
            <form id="login-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=login"; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(publicCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="text" name="loginusername" placeholder="Username or Email" required><br />
                <input type="password" name="loginpassword" placeholder="Password" required><br />
                <button name="login" type="submit">Sign In</button>
                <span class="form-message" id="login-message"><?php if (isset($loginMessage)) { echo $loginMessage; } ?></span>
            </form>
            <p>Don't have an account? <a id="sign-up-button" href="#signup">Create one</a></p>
        </div>
    </div>

    <div id="signup-modal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2>Create Profile</h2>
            <form id="signup-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=register"; ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(publicCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="text" <?php echo isset($_POST['username']) ? 'value="' . htmlspecialchars($_POST['username']) . '"' : ''; ?> name="username" placeholder="Username" required><br/>
                <?php if (isset($registerMessage['username'])) {
                    echo '<span class="form-message">' . $registerMessage['username'] . '</span><br/>';
                } ?>

                <input type="password" name="password" placeholder="Password" required><br/>
                <span class="form-requirements" id="password-requirements">Password must be at least 8 characters, include uppercase and lowercase letters, a number, and a special character.</span><br/>
                 <?php if (isset($registerMessage['password'])) {
                    echo '<span class="form-message">' . $registerMessage['password'] . '</span><br/>';
                } ?>
                <input type="password" name="confirm_password" placeholder="Confirm Password" required><br/>
                <?php if (isset($registerMessage['confirm_password'])) {
                    echo '<span class="form-message">' . $registerMessage['confirm_password'] . '</span><br/>';
                } ?>

                <input type="email" <?php echo isset($_POST['email']) ? 'value="' . htmlspecialchars($_POST['email']) . '"' : ''; ?> pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$" name="email" placeholder="Email" required><br/>
                <?php if (isset($registerMessage['email'])) {
                    echo '<span class="form-message">' . $registerMessage['email'] . '</span><br/>';
                } ?>

                <input type="hidden" name="mailing_list" value="no">
                <input type="checkbox" id="mailing-list-checkbox" name="mailing_list" value="yes">
                <label for="mailing-list-checkbox">Subscribe to mailing list</label><br/>
                <input type="text" name="zipcode" placeholder="Zipcode" required><br/>
                <?php if (isset($registerMessage['zipcode'])) {
                    echo '<span class="form-message">' . $registerMessage['zipcode'] . '</span><br/>';
                } ?>
    
                <input type="text" <?php echo isset($_POST['phone']) ? 'value="' . htmlspecialchars($_POST['phone']) . '"' : ''; ?> name="phone" placeholder="Phone (optional)"><br/>
                <?php if (isset($registerMessage['phone'])) {
                    echo '<span class="form-message">' . $registerMessage['phone'] . '</span><br/>';
                } ?>

                

                <input type="file" name="profile_picture" accept="image/*"><br/>
                <?php if (isset($registerMessage['picture'])) {
                    echo '<span class="form-message">' . $registerMessage['picture'] . '</span><br/>';
                } ?>

                <button name="register" type="submit">Create Account</button>
                <?php if (isset($registerMessage['submit'])) {
                    echo '<span class="form-message">' . $registerMessage['submit'] . '</span><br/>';
                } ?>
            </form>
        </div>
    </div>

    <main>
        <section id = "profile-body" class="page-section">
            <div class="container">
                <h2>My Profile</h2>
                <div id="profile-info">

                    <p id="welcome-message"><?php echo $userWelcome; ?></p>

                    <img id="profile-picture" src="<?php echo $userProfile['picture']; ?>" alt="Profile Picture">
                    <form class="edit-profile-form" id="picture-edit-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=edit_profile"; ?>" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(publicCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="file" name="editpicture" accept="image/*"><br/>
                    <?php if (isset($editMessage['picture'])) {
                        echo '<span class="form-message">' . $editMessage['picture'] . '</span><br/>';
                    } ?>
                    <input type=submit value="Update Profile Picture">
                    </form>

                    <p><strong>Username:</strong> <span id="profile-username"><?php echo $userProfile['username']; ?></span></p>
                    <form class="edit-profile-form" id="username-edit-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=edit_profile"; ?>" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(publicCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="text" value="<?php echo $userProfile['username']; ?>" name="editusername" placeholder="New Username"><br/>
                    <?php if (isset($editMessage['username'])) {
                        echo '<span class="form-message">' . $editMessage['username'] . '</span><br/>';
                    } ?>
                    <input type=submit value="Update Username">
                    </form>
                    
                    <p><strong>Email:</strong> <span id="profile-email"><?php echo $userProfile['email']; ?></span></p>
                    <form class="edit-profile-form" id="email-edit-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=edit_profile"; ?>" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(publicCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="email" value="<?php echo $userProfile['email']; ?>" name="editemail" placeholder="New Email"><br/>
                    <?php if (isset($editMessage['email'])) {
                        echo '<span class="form-message">' . $editMessage['email'] . '</span><br/>';
                    } ?>
                    <input type=submit value="Update Email">
                    </form>

                    <p><strong>Phone:</strong> <span id="profile-phone"><?php echo $userProfile['phone']; ?></span></p>
                    <form class="edit-profile-form" id="phone-edit-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=edit_profile"; ?>" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(publicCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="text" value="<?php echo $userProfile['phone']; ?>" name="editphone" placeholder="New Phone"><br/>
                    <?php if (isset($editMessage['phone'])) {
                        echo '<span class="form-message">' . $editMessage['phone'] . '</span><br/>';
                    } ?>
                    <input type=submit value="Update Phone">
                    </form>
                    
                    <p><strong>Zipcode:</strong> <span id="profile-zipcode"><?php echo $userProfile['zipcode']; ?></span></p>
                    <form class="edit-profile-form" id="zipcode-edit-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=edit_profile"; ?>" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(publicCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="text" value="<?php echo $userProfile['zipcode']; ?>" name="editzipcode" placeholder="New Zipcode"><br/>
                    <?php if (isset($editMessage['zipcode'])) {
                        echo '<span class="form-message">' . $editMessage['zipcode'] . '</span><br/>';
                    } ?>
                    <input type=submit value="Update Zipcode">
                    </form>

                    <p><strong>Location:</strong> <span id="profile-location"><?php echo $userProfile['location']; ?></span></p>
                    <form class="edit-profile-form" id="location-edit-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=edit_profile"; ?>" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(publicCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="text" value="<?php echo $userProfile['location']; ?>" name="editlocation" placeholder="New Location"><br/>
                    <?php if (isset($editMessage['location'])) {
                        echo '<span class="form-message">' . $editMessage['location'] . '</span><br/>';
                    } ?>
                    <input type=submit value="Update Location">
                    </form>

                </div>
            </div>
            <audio id="audioPlayer" controls></audio>
        </section>
               
        <footer>
            <section id="socials" class="page-section"></section>
                
                <div class="social soical-links"> 
                    <a href="https://instagram.com/streetaandrmixshow" title="Instagram">IG</a>
                    <!--<a href="https://twitter.com/streetaandrmixshow" title="Twitter">𝕏</a>
                    <a href="#" title="YouTube">YT</a>-->
                </div>
               
                
            </section>
            <section id="copyright" class="page-section">
                <p>&copy; 2026 The Street A&R Mixshow. All rights reserved.</p>
            </section>
            
        </footer>
    </main>
    
    <?php include 'php/loadepisodes.php'; ?>
    
    <script>
        var loggedIn = false;
        <?php if ($loggedIn) { echo 'loggedIn = true;'; } ?>
    </script>
    <script src="js/nav.js"></script>
    <script src="js/player.js"></script>
    <script src="js/user-services.js"></script>
    <script src="js/livestream.js"></script>
    <script src="js/app.js"></script>
</body>
</html>
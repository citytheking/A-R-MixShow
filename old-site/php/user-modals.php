<div id="login-modal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2>Sign In</h2>
            <form class="edit-section" id="login-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=login"; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(publicCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                <input class="form-text-input" type="text" name="loginusername" placeholder="Username or Email" required><br />
                <input class="form-text-input" type="password" name="loginpassword" placeholder="Password" required><br />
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
            <form class="edit-section" id="signup-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=register"; ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(publicCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                <input class="form-text-input" type="text" <?php echo isset($_POST['username']) ? 'value="' . htmlspecialchars($_POST['username']) . '"' : ''; ?> name="username" placeholder="Username" required><br/>
                <?php if (isset($registerMessage['username'])) {
                    echo '<span class="form-message">' . $registerMessage['username'] . '</span><br/>';
                } ?>

                <input class="form-text-input" type="password" name="password" placeholder="Password" required><br/>
                <span class="form-requirements" id="password-requirements">Password must be at least 8 characters, include uppercase and lowercase letters, a number, and a special character.</span><br/>
                 <?php if (isset($registerMessage['password'])) {
                    echo '<span class="form-message">' . $registerMessage['password'] . '</span><br/>';
                } ?>
                <input class="form-text-input" type="password" name="confirm_password" placeholder="Confirm Password" required><br/>
                <?php if (isset($registerMessage['confirm_password'])) {
                    echo '<span class="form-message">' . $registerMessage['confirm_password'] . '</span><br/>';
                } ?>

                <input class="form-text-input" type="email" <?php echo isset($_POST['email']) ? 'value="' . htmlspecialchars($_POST['email']) . '"' : ''; ?> pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$" name="email" placeholder="Email" required><br/>
                <?php if (isset($registerMessage['email'])) {
                    echo '<span class="form-message">' . $registerMessage['email'] . '</span><br/>';
                } ?>

                <input type="hidden" name="mailing_list" value="no">
                <input type="checkbox" id="mailing-list-checkbox" name="mailing_list" value="yes">
                <label for="mailing-list-checkbox">Subscribe to mailing list</label><br/>
                <?php if (isset($registerMessage['mailing_list'])) {
                    echo '<span class="form-message">' . $registerMessage['mailing_list'] . '</span><br/>';
                } ?>

                <input class="form-text-input" type="text" <?php echo isset($_POST['zipcode']) ? 'value="' . htmlspecialchars($_POST['zipcode']) . '"' : ''; ?>  name="zipcode" placeholder="Zipcode" required><br/>
                <?php if (isset($registerMessage['zipcode'])) {
                    echo '<span class="form-message">' . $registerMessage['zipcode'] . '</span><br/>';
                } ?>

                <input class="form-text-input" type="text" <?php echo isset($_POST['location']) ? 'value="' . htmlspecialchars($_POST['location']) . '"' : ''; ?> name="location" placeholder="Location (optional)"><br/>
                <?php if (isset($registerMessage['location'])) {
                    echo '<span class="form-message">' . $registerMessage['location'] . '</span><br/>';
                } ?>

                <input class="form-text-input" type="text" <?php echo isset($_POST['phone']) ? 'value="' . htmlspecialchars($_POST['phone']) . '"' : ''; ?> name="phone" placeholder="Phone (optional)"><br/>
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
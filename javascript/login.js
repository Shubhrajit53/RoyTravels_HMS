// Function to toggle between Login and Registration forms
function toggleAuth() {
    const loginForm = document.getElementById('login-form');
    const registerForm = document.getElementById('register-form');

    // If login is currently active, hide it and show register
    if (loginForm.classList.contains('active-form')) {
        loginForm.classList.remove('active-form');
        registerForm.classList.add('active-form');
    } 
    // Otherwise, hide register and show login
    else {
        registerForm.classList.remove('active-form');
        loginForm.classList.add('active-form');
    }
}
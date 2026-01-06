// Screen management
let currentScreen = 1;
const totalScreens = 6;

// Initialize on load
document.addEventListener('DOMContentLoaded', function() {
    // Auto-advance splash screen
    setTimeout(() => {
        if (currentScreen === 1) {
            nextScreen();
        }
    }, 3000);
});

function showScreen(screenNumber) {
    // Hide all screens
    document.querySelectorAll('.screen').forEach(screen => {
        screen.classList.remove('active');
    });
    
    // Show selected screen
    const screen = document.getElementById(`screen${screenNumber}`);
    if (screen) {
        screen.classList.add('active');
        currentScreen = screenNumber;
    }
}

function nextScreen() {
    if (currentScreen < totalScreens) {
        showScreen(currentScreen + 1);
    }
}

function prevScreen() {
    if (currentScreen > 1) {
        showScreen(currentScreen - 1);
    }
}

function skipOnboarding() {
    showScreen(5); // Go to welcome screen
}

// Language selection
function selectLanguage(lang) {
    // Remove selected class from all buttons
    document.querySelectorAll('.language-btn').forEach(btn => {
        btn.classList.remove('selected');
    });
    
    // Add selected class to clicked button
    event.target.classList.add('selected');
    
    // Save language preference
    localStorage.setItem('preferredLanguage', lang);
    
    console.log('Language selected:', lang);
}

// Navigation functions
function goToWelcome() {
    showScreen(5);
}

function goToLogin() {
    showScreen(6);
}

function goToSignup() {
    showScreen(7);
}

function goToForgotPassword() {
    alert('Forgot Password screen - Coming soon!');
    // In real app: showScreen(8);
}

// Form handlers
function handleLogin(event) {
    event.preventDefault();
    
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    
    if (!email || !password) {
        alert('Please fill in all fields');
        return;
    }
    
    // Show loading
    showLoading(true);
    
    // Simulate API call
    setTimeout(() => {
        showLoading(false);
        alert('Login successful! (Demo mode)');
        // In real app: navigate to dashboard
    }, 1500);
}

function showLoading(show) {
    const overlay = document.getElementById('loadingOverlay');
    if (show) {
        overlay.classList.add('show');
    } else {
        overlay.classList.remove('show');
    }
}

function showTerms() {
    alert('Terms of Service - Coming soon!');
}

function showPrivacy() {
    alert('Privacy Policy - Coming soon!');
}

// Signup with OTP verification
let signupEmail = '';

async function handleSignup(event) {
    event.preventDefault();
    
    const name = document.getElementById('signup-name').value;
    const email = document.getElementById('signup-email').value;
    const password = document.getElementById('signup-password').value;
    const confirmPassword = document.getElementById('signup-confirm-password').value;
    
    // Validation
    if (!name || !email || !password || !confirmPassword) {
        alert('Please fill in all fields');
        return;
    }
    
    if (password !== confirmPassword) {
        alert('Passwords do not match');
        return;
    }
    
    if (password.length < 8) {
        alert('Password must be at least 8 characters long');
        return;
    }
    
    if (!validateEmail(email)) {
        alert('Please enter a valid email address');
        return;
    }
    
    showLoading(true);
    
    try {
        const response = await fetch('api/auth/signup.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                name: name,
                email: email,
                password: password
            })
        });
        
        const data = await response.json();
        showLoading(false);
        
        if (data.success) {
            signupEmail = email;
            // Show OTP input field if hidden
            const otpGroup = document.getElementById('otp-group');
            if (otpGroup) {
                otpGroup.style.display = 'block';
            }
            alert('OTP sent to your email. Please check your inbox.');
        } else {
            alert(data.message || 'Signup failed. Please try again.');
        }
    } catch (error) {
        showLoading(false);
        console.error('Signup error:', error);
        alert('An error occurred. Please try again.');
    }
}

async function handleSignupSubmit(event) {
    event.preventDefault();
    
    const otp = document.getElementById('signup-otp').value;
    
    if (!otp || otp.length !== 6) {
        alert('Please enter a valid 6-digit OTP');
        return;
    }
    
    if (!signupEmail) {
        alert('Please complete the signup form first');
        return;
    }
    
    showLoading(true);
    
    try {
        const response = await fetch('api/auth/verify_signup_otp.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                email: signupEmail,
                otp: otp
            })
        });
        
        const data = await response.json();
        showLoading(false);
        
        if (data.success) {
            // Store token
            if (data.data && data.data.token) {
                localStorage.setItem('authToken', data.data.token);
                localStorage.setItem('userId', data.data.user_id);
            }
            alert('Registration successful! You can now login.');
            goToLogin();
        } else {
            alert(data.message || 'OTP verification failed. Please try again.');
        }
    } catch (error) {
        showLoading(false);
        console.error('OTP verification error:', error);
        alert('An error occurred. Please try again.');
    }
}

async function getOTP() {
    // Get email from signup form or use stored email
    const emailInput = document.getElementById('signup-email');
    const email = emailInput?.value || signupEmail;
    
    if (!email) {
        alert('Please enter your email address first');
        if (emailInput) {
            emailInput.focus();
        }
        return;
    }
    
    if (!validateEmail(email)) {
        alert('Please enter a valid email address');
        if (emailInput) {
            emailInput.focus();
        }
        return;
    }
    
    // If signupEmail is set, user already signed up, just send OTP
    if (signupEmail && signupEmail === email) {
        showLoading(true);
        
        try {
            const response = await fetch('api/auth/send_otp.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    email: email,
                    purpose: 'email_verification'
                })
            });
            
            const data = await response.json();
            showLoading(false);
            
            if (data.success) {
                // Show OTP input field if hidden
                const otpGroup = document.getElementById('otp-group');
                if (otpGroup) {
                    otpGroup.style.display = 'block';
                }
                alert('OTP sent to your email. Please check your inbox.');
            } else {
                alert(data.message || 'Failed to send OTP. Please try again.');
            }
        } catch (error) {
            showLoading(false);
            console.error('Get OTP error:', error);
            alert('An error occurred. Please try again.');
        }
        return;
    }
    
    // If signup form not submitted yet, check if all required fields are filled
    const name = document.getElementById('signup-name')?.value;
    const password = document.getElementById('signup-password')?.value;
    const confirmPassword = document.getElementById('signup-confirm-password')?.value;
    
    if (!name || !password || !confirmPassword) {
        alert('Please complete all signup fields first before requesting OTP');
        return;
    }
    
    if (password !== confirmPassword) {
        alert('Passwords do not match');
        return;
    }
    
    if (password.length < 8) {
        alert('Password must be at least 8 characters long');
        return;
    }
    
    // Submit signup form first, then send OTP
    showLoading(true);
    
    try {
        const signupResponse = await fetch('api/auth/signup.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                name: name,
                email: email,
                password: password
            })
        });
        
        const signupData = await signupResponse.json();
        
        if (signupData.success) {
            signupEmail = email;
            
            // OTP is already sent by signup endpoint, but we can send again if needed
            const otpGroup = document.getElementById('otp-group');
            if (otpGroup) {
                otpGroup.style.display = 'block';
            }
            showLoading(false);
            alert('OTP sent to your email. Please check your inbox.');
        } else {
            showLoading(false);
            alert(signupData.message || 'Failed to process signup. Please try again.');
        }
    } catch (error) {
        showLoading(false);
        console.error('Get OTP error:', error);
        alert('An error occurred. Please try again.');
    }
}

async function resendOTP() {
    if (!signupEmail) {
        alert('Please complete the signup form first');
        return;
    }
    
    showLoading(true);
    
    try {
        const response = await fetch('api/auth/send_otp.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                email: signupEmail,
                purpose: 'email_verification'
            })
        });
        
        const data = await response.json();
        showLoading(false);
        
        if (data.success) {
            alert('OTP resent successfully. Please check your email.');
        } else {
            alert(data.message || 'Failed to resend OTP. Please try again.');
        }
    } catch (error) {
        showLoading(false);
        console.error('Resend OTP error:', error);
        alert('An error occurred. Please try again.');
    }
}

function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

// Demo mode indicator
console.log('Frontend Demo Mode - All screens available');







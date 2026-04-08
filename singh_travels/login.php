<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login / Sign Up | Singh Travels</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: '#ff9f1c', // Aapka original orange theme color
                        dark: '#1a1a1a'
                    }
                }
            }
        }
    </script>
    <style>
        /* Glassmorphism Effect */
        .glass-panel {
            background: rgba(20, 20, 20, 0.75);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }
        
        /* Travel/Adventure Background Image */
        body {
            background-image: url('https://images.unsplash.com/photo-1469854523086-cc02fe5d8800?q=80&w=2021&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
        }
        
        /* Hide scrollbar for clean look */
        ::-webkit-scrollbar { display: none; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">

    <div class="glass-panel w-full max-w-md rounded-2xl shadow-2xl border border-white/10 overflow-hidden relative">
        
        <div class="flex border-b border-white/20">
            <button id="tab-login" class="flex-1 py-4 text-brand font-bold bg-white/5 transition-all" onclick="switchTab('login')">
                Login
            </button>
            <button id="tab-signup" class="flex-1 py-4 text-gray-400 hover:text-white font-medium transition-all" onclick="switchTab('signup')">
                Sign Up
            </button>
        </div>

        <div class="p-8">
            <div class="text-center mb-8">
                <h2 class="text-3xl font-extrabold text-white mb-2 tracking-wide">Singh Travels</h2>
                <p id="form-subtitle" class="text-gray-300 text-sm">Ready for your next adventure? Login below.</p>
            </div>

            <div id="alert-box" class="hidden mb-4 p-3 rounded-lg text-sm text-center font-medium"></div>

            <form id="login-form" class="space-y-5 block" onsubmit="event.preventDefault();">
                <div id="login-email-group">
                    <label class="block text-gray-300 text-sm font-medium mb-1">Email Address</label>
                    <input type="email" id="login-email" required class="w-full px-4 py-3 rounded-lg bg-black/50 border border-gray-600 text-white focus:border-brand focus:ring-1 focus:ring-brand outline-none transition" placeholder="enter your email">
                </div>

                <div id="login-password-group">
                    <label class="block text-gray-300 text-sm font-medium mb-1">Password</label>
                    <input type="password" id="login-password" required class="w-full px-4 py-3 rounded-lg bg-black/50 border border-gray-600 text-white focus:border-brand focus:ring-1 focus:ring-brand outline-none transition" placeholder="••••••••">
                </div>

                <button type="button" id="btn-login" class="w-full py-3 mt-2 bg-brand hover:bg-orange-500 text-white font-bold rounded-lg shadow-lg transition-all" onclick="handleLoginFlow()">
                    Login
                </button>
            </form>

            <form id="signup-form" class="space-y-5 hidden" onsubmit="event.preventDefault();">
                <div id="signup-user-group">
                    <label class="block text-gray-300 text-sm font-medium mb-1">Choose a Username</label>
                    <input type="text" id="signup-username" required class="w-full px-4 py-3 rounded-lg bg-black/50 border border-gray-600 text-white focus:border-brand focus:ring-1 focus:ring-brand outline-none transition" placeholder="e.g. wanderlust99">
                </div>

                <div id="signup-email-group">
                    <label class="block text-gray-300 text-sm font-medium mb-1">Email Address</label>
                    <input type="email" id="signup-email" required class="w-full px-4 py-3 rounded-lg bg-black/50 border border-gray-600 text-white focus:border-brand focus:ring-1 focus:ring-brand outline-none transition" placeholder="enter your email">
                </div>

                <div id="signup-phone-group">
                    <label class="block text-gray-300 text-sm font-medium mb-1">Phone Number</label>
                    <input type="tel" id="signup-phone" required class="w-full px-4 py-3 rounded-lg bg-black/50 border border-gray-600 text-white focus:border-brand focus:ring-1 focus:ring-brand outline-none transition" placeholder="e.g. 9876543210" pattern="[0-9]{10}">
                </div>

                <div class="flex gap-4">
                    <div id="signup-password-group" class="w-1/2">
                        <label class="block text-gray-300 text-sm font-medium mb-1">Password</label>
                        <input type="password" id="signup-password" required class="w-full px-4 py-3 rounded-lg bg-black/50 border border-gray-600 text-white focus:border-brand focus:ring-1 focus:ring-brand outline-none transition" placeholder="••••••••">
                    </div>
                    
                    <div id="signup-confirm-password-group" class="w-1/2">
                        <label class="block text-gray-300 text-sm font-medium mb-1">Confirm Password</label>
                        <input type="password" id="signup-confirm-password" required class="w-full px-4 py-3 rounded-lg bg-black/50 border border-gray-600 text-white focus:border-brand focus:ring-1 focus:ring-brand outline-none transition" placeholder="••••••••">
                    </div>
                </div>

                <div id="signup-otp-group" class="hidden">
                    <label class="block text-gray-300 text-sm font-medium mb-1">Enter OTP sent to Email</label>
                    <input type="text" id="signup-otp" class="w-full px-4 py-3 rounded-lg bg-black/50 border border-brand text-white focus:ring-1 focus:ring-brand outline-none text-center text-2xl tracking-[0.5em]" placeholder="••••••">
                </div>

                <button type="button" id="btn-signup" class="w-full py-3 mt-2 bg-brand hover:bg-orange-500 text-white font-bold rounded-lg shadow-lg transition-all" onclick="handleSignupFlow()">
                    Send OTP
                </button>
            </form>

        </div>
    </div>

    <script>
        // State management
        let currentMode = 'login';
        let signupStep = 1; // 1: Fill details & Send OTP, 2: Verify OTP & Register

        function showAlert(msg, type) {
            const box = document.getElementById('alert-box');
            box.innerHTML = msg;
            box.classList.remove('hidden', 'bg-red-500/20', 'text-red-400', 'bg-green-500/20', 'text-green-400', 'bg-blue-500/20', 'text-blue-400');
            
            if(type === 'error') box.classList.add('bg-red-500/20', 'text-red-400');
            else if(type === 'success') box.classList.add('bg-green-500/20', 'text-green-400');
            else box.classList.add('bg-blue-500/20', 'text-blue-400');
        }

        function switchTab(tab) {
            currentMode = tab;
            const alertBox = document.getElementById('alert-box');
            alertBox.classList.add('hidden'); // clear alerts

            if (tab === 'login') {
                document.getElementById('login-form').classList.remove('hidden');
                document.getElementById('signup-form').classList.add('hidden');
                
                // Tab styling
                document.getElementById('tab-login').className = "flex-1 py-4 text-brand font-bold bg-white/5 transition-all";
                document.getElementById('tab-signup').className = "flex-1 py-4 text-gray-400 hover:text-white font-medium transition-all";
                
                document.getElementById('form-subtitle').innerText = "Welcome back! Ready for your next adventure?";
            } else {
                document.getElementById('login-form').classList.add('hidden');
                document.getElementById('signup-form').classList.remove('hidden');
                
                // Tab styling
                document.getElementById('tab-signup').className = "flex-1 py-4 text-brand font-bold bg-white/5 transition-all";
                document.getElementById('tab-login').className = "flex-1 py-4 text-gray-400 hover:text-white font-medium transition-all";
                
                document.getElementById('form-subtitle').innerText = "Join us to explore the unexplored!";
            }
        }

        // ==========================================
        // LOGIN FLOW (Password Based)
        // ==========================================
        async function handleLoginFlow() {
            const email = document.getElementById('login-email').value;
            const password = document.getElementById('login-password').value;
            const btn = document.getElementById('btn-login');

            if(!email || !password) return showAlert("Please enter your email and password", "error");
            
            btn.innerText = "Logging in...";
            
            let formData = new FormData();
            formData.append('action', 'login_with_password');
            formData.append('email', email);
            formData.append('password', password);

            try {
                let res = await fetch('ajax_auth.php', { method: 'POST', body: formData });
                let data = await res.json();

                if (data.status === 'success' || data.status === 'logged_in') {
                    showAlert("Login Successful! Redirecting...", "success");
                    setTimeout(() => window.location.href = "index.php", 1000);
                } else {
                    showAlert(data.message || "Invalid Email or Password", "error");
                    btn.innerText = "Login";
                }
            } catch (error) {
                showAlert("Something went wrong. Try again.", "error");
                btn.innerText = "Login";
            }
        }

        // ==========================================
        // SIGNUP FLOW (Details -> Password Check -> OTP -> Register)
        // ==========================================
        async function handleSignupFlow() {
            const username = document.getElementById('signup-username').value;
            const email = document.getElementById('signup-email').value;
            const phone = document.getElementById('signup-phone').value;
            const password = document.getElementById('signup-password').value;
            const confirmPassword = document.getElementById('signup-confirm-password').value;
            const btn = document.getElementById('btn-signup');

            if (signupStep === 1) {
                if(!username || !email || !phone || !password || !confirmPassword) {
                    return showAlert("Please fill all fields", "error");
                }
                
                if(password !== confirmPassword) {
                    return showAlert("Passwords do not match!", "error");
                }
                if(password.length < 6) {
                    return showAlert("Password must be at least 6 characters long", "error");
                }

                btn.innerText = "Sending OTP...";
                let formData = new FormData();
                formData.append('action', 'send_otp');
                formData.append('contact', email);

                try {
                    let res = await fetch('ajax_auth.php', { method: 'POST', body: formData });
                    let data = await res.json();

                    if (data.status === 'success') {
                        showAlert(data.message, "success");
                        
                        // Lock inputs
                        document.getElementById('signup-username').readOnly = true;
                        document.getElementById('signup-email').readOnly = true;
                        document.getElementById('signup-phone').readOnly = true;
                        document.getElementById('signup-password').readOnly = true;
                        document.getElementById('signup-confirm-password').readOnly = true;
                        
                        document.getElementById('signup-username').classList.add('opacity-50');
                        document.getElementById('signup-email').classList.add('opacity-50');
                        document.getElementById('signup-phone').classList.add('opacity-50');
                        document.getElementById('signup-password').classList.add('opacity-50');
                        document.getElementById('signup-confirm-password').classList.add('opacity-50');
                        
                        document.getElementById('signup-otp-group').classList.remove('hidden');
                        btn.innerText = "Verify OTP & Create Account";
                        signupStep = 2;
                    } else {
                        showAlert(data.message, "error");
                        btn.innerText = "Send OTP";
                    }
                } catch(error) {
                    showAlert("Failed to send OTP", "error");
                    btn.innerText = "Send OTP";
                }
            } 
            else if (signupStep === 2) {
                const otp = document.getElementById('signup-otp').value;
                if(!otp) return showAlert("Please enter OTP", "error");

                btn.innerText = "Verifying & Creating Account...";
                
                // Step 1: Verify OTP
                let otpData = new FormData();
                otpData.append('action', 'verify_otp');
                otpData.append('otp', otp);

                try {
                    let res = await fetch('ajax_auth.php', { method: 'POST', body: otpData });
                    let data = await res.json();

                    // Agar email already mojud tha backend mein (pehle se account hai)
                    if (data.status === 'logged_in') {
                        showAlert("Email already registered. Logging you in...", "success");
                        setTimeout(() => window.location.href = "index.php", 1000);
                    } 
                    // Agar OTP sahi hai aur naya account banana hai
                    else if (data.status === 'need_username' || data.status === 'success') {
                        let regData = new FormData();
                        regData.append('action', 'register_with_password'); 
                        regData.append('email', email);
                        regData.append('username', username);
                        regData.append('phone', phone);
                        regData.append('password', password); // BACKEND KO PASSWORD BHEJEIN
                        
                        let regRes = await fetch('ajax_auth.php', { method: 'POST', body: regData });
                        let finalData = await regRes.json();

                        if(finalData.status === 'registered' || finalData.status === 'success') {
                            showAlert("Account created successfully! Logging in...", "success");
                            setTimeout(() => window.location.href = "index.php", 1000);
                        } else {
                            showAlert(finalData.message || "Failed to create account.", "error");
                            btn.innerText = "Verify OTP & Create Account";
                        }
                    } else {
                        showAlert(data.message || "Invalid OTP", "error");
                        btn.innerText = "Verify OTP & Create Account";
                    }
                } catch(error) {
                    showAlert("An error occurred during registration.", "error");
                    btn.innerText = "Verify OTP & Create Account";
                }
            }
        }
    </script>
</body>
</html>
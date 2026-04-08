<?php
session_start();
require_once 'config/db.php';
include 'includes/header.php';

// Trip ID check
if (!isset($_GET['id'])) {
    die("<h2 style='text-align:center; padding: 50px;'>Trip not found!</h2>");
}

$trip_id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM trips WHERE id = ?");
$stmt->execute([$trip_id]);
$trip = $stmt->fetch();

if (!$trip) {
    die("<h2 style='text-align:center; padding: 50px;'>Invalid Trip!</h2>");
}

$img_src = !empty($trip['image_path']) ? $trip['image_path'] : 'https://images.unsplash.com/photo-1626714486667-17eb4132801e?q=80&w=2070';
?>

<style>
    .trip-header {
        position: relative;
        height: 50vh;
        background: linear-gradient(rgba(0, 0, 0, 0.4), rgba(0, 0, 0, 0.8)), url('<?= $img_src ?>') center/cover no-repeat;
        display: flex;
        align-items: flex-end;
        padding: 50px 8%;
        color: white;
    }
    .trip-container {
        max-width: 1200px;
        margin: 50px auto;
        padding: 0 20px;
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 40px;
    }
    .trip-info h2 { font-size: 2rem; color: #ff9f1c; margin-bottom: 20px; }
    .trip-info p { color: #555; line-height: 1.8; font-size: 1.1rem; }
    
    .booking-box {
        background: #fff;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        position: sticky;
        top: 100px;
        height: fit-content;
    }
    .price-tag { font-size: 2.5rem; font-weight: bold; color: #1a1a1a; margin-bottom: 20px; }
    .price-tag span { font-size: 1rem; color: #888; }
    
    /* Form Styles */
    .form-group { margin-bottom: 15px; }
    .form-group label { display: block; font-weight: bold; margin-bottom: 8px; color: #333; }
    .form-group select, .form-group input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-family: inherit; }
    
    .btn-pay-now { background: #1a1a1a; color: white; width: 100%; padding: 15px; border: none; border-radius: 8px; font-size: 1.1rem; font-weight: bold; cursor: pointer; transition: 0.3s; margin-bottom: 15px; display:flex; justify-content:center; gap: 10px;}
    .btn-pay-now:hover { background: #333; }
</style>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>

<div class="trip-header">
    <div>
        <span style="background: #ff9f1c; color: white; padding: 5px 15px; border-radius: 20px; font-weight: bold; margin-bottom: 15px; display: inline-block;">
            <?= htmlspecialchars($trip['duration']) ?>
        </span>
        <h1 style="font-size: 3rem; font-weight: 800;"><?= htmlspecialchars($trip['title']) ?></h1>
    </div>
</div>

<div class="trip-container">
    <div class="trip-info">
        <h2>Overview</h2>
        <p><?= nl2br(htmlspecialchars($trip['description'])) ?></p>
    </div>

    <div class="booking-box">
        <div class="price-tag">₹<span id="base-price"><?= htmlspecialchars($trip['price']) ?></span> <span>/ person</span></div>
        
        <div id="booking-alerts" style="margin-bottom: 15px; font-weight: bold; text-align: center;"></div>

        <?php if(isset($_SESSION['user_id'])): ?>
            
            <div class="form-group">
                <label>Travel Mode:</label>
                <select id="travel_mode" onchange="toggleFriendsForm()">
                    <option value="Solo">Solo Traveler</option>
                    <option value="With Friends">With Friends</option>
                </select>
            </div>

            <div id="friends_section" style="display: none; background: #f9f9f9; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                <label style="font-weight: bold; font-size: 0.9rem;">Total Travelers (Including you):</label>
                <input type="number" id="total_travelers" min="2" max="10" value="2" onchange="generateFriendInputs()">
                <div id="friends_inputs" style="margin-top: 15px;"></div>
            </div>

            <div class="form-group">
                <label>Payment Options:</label>
                <select id="payment_type" onchange="calculateTotal()">
                    <option value="Full">Pay Full Amount Now</option>
                    <option value="Advance">Pay ₹500 Advance (Per Person)</option>
                </select>
            </div>

            <div style="background: #fdfaf3; color: #ff9f1c; padding: 15px; border-radius: 8px; text-align: center; font-size: 1.2rem; font-weight: bold; margin-bottom: 20px; border: 1px solid #ff9f1c;">
                Total to Pay: ₹<span id="final_total"><?= htmlspecialchars($trip['price']) ?></span>
            </div>
            
            <button class="btn-pay-now" onclick="payOnline(<?= $trip['id'] ?>)">
                💳 Pay Online (Razorpay)
            </button>
            
        <?php else: ?>
            <div style="background: #fff3cd; color: #856404; padding: 15px; border-radius: 8px; text-align: center; margin-bottom: 15px;">
                You must be logged in to book this trip.
            </div>
            <a href="login.php" style="display:block; text-align:center; background:#ff9f1c; color:#fff; padding:15px; border-radius:8px; text-decoration:none; font-weight:bold;">Login to Book</a>
        <?php endif; ?>
    </div>
</div>

<script>
    function showAlert(msg, color) {
        const alertBox = document.getElementById('booking-alerts');
        alertBox.style.color = color;
        alertBox.innerHTML = msg;
    }

    // Toggle Friends inputs based on selection
    function toggleFriendsForm() {
        const mode = document.getElementById('travel_mode').value;
        const section = document.getElementById('friends_section');
        section.style.display = (mode === 'With Friends') ? 'block' : 'none';
        
        if (mode === 'Solo') {
            document.getElementById('total_travelers').value = 1;
            document.getElementById('friends_inputs').innerHTML = ''; // Clear friends inputs
        } else {
            if(document.getElementById('total_travelers').value < 2) {
                document.getElementById('total_travelers').value = 2; // Default 2 if friends is selected
            }
            generateFriendInputs();
        }
        calculateTotal(); // Recalculate total
    }

    // Generate input fields for friends dynamically
    function generateFriendInputs() {
        const mode = document.getElementById('travel_mode').value;
        const totalTravelers = parseInt(document.getElementById('total_travelers').value);
        
        // Agar "With Friends" select kiya hai, toh number of fields = total travelers - 1 (kyunki 1 user khud hai)
        let friendsCount = (mode === 'With Friends') ? totalTravelers - 1 : 0;
        let html = '';
        
        for(let i = 1; i <= friendsCount; i++) {
            html += `<div style="margin-bottom:10px; display:flex; gap:10px;">
                        <input type="text" id="f_name_${i}" placeholder="Friend ${i} Name" style="flex:1; padding:8px; border:1px solid #ccc; border-radius:4px;">
                        <input type="text" id="f_contact_${i}" placeholder="Contact No." style="flex:1; padding:8px; border:1px solid #ccc; border-radius:4px;">
                     </div>`;
        }
        document.getElementById('friends_inputs').innerHTML = html;
        calculateTotal(); // Recalculate total after generating fields
    }

    // Calculate total based on total persons and payment type
    function calculateTotal() {
        const basePrice = parseInt(document.getElementById('base-price').innerText);
        const mode = document.getElementById('travel_mode').value;
        const totalPersons = (mode === 'With Friends') ? parseInt(document.getElementById('total_travelers').value) : 1; 
        
        const payType = document.getElementById('payment_type').value;
        
        let finalAmount = 0;
        if (payType === 'Advance') {
            finalAmount = totalPersons * 500; // Rs 500 advance per person
        } else {
            finalAmount = totalPersons * basePrice; // Full amount
        }
        
        document.getElementById('final_total').innerText = finalAmount;
        return { finalAmount, totalPersons };
    }

    // --- CRITICAL: VALIDATION FUNCTION ---
    function validateForm() {
        const mode = document.getElementById('travel_mode').value;
        let companionDetails = [];
        
        if(mode === 'With Friends') {
            let friendsCount = parseInt(document.getElementById('total_travelers').value) - 1;
            for(let i=1; i<=friendsCount; i++) {
                let nameElement = document.getElementById(`f_name_${i}`);
                let contactElement = document.getElementById(`f_contact_${i}`);
                
                // Ensure elements exist before getting values
                if (nameElement && contactElement) {
                    let name = nameElement.value.trim();
                    let contact = contactElement.value.trim();
                    
                    if(name === '' || contact === '') {
                        alert(`Please fill the Name and Contact details for Friend ${i}.`);
                        return false; // Blocks the payment process
                    }
                    companionDetails.push({name, contact});
                }
            }
        }
        return companionDetails;
    }


    // --- RAZORPAY ONLINE LOGIC ---
    async function payOnline(tripId) {
        let companionDetails = validateForm();
        if(companionDetails === false) return; 

        const calc = calculateTotal();
        const mode = document.getElementById('travel_mode').value;
        const payType = document.getElementById('payment_type').value;

        showAlert("Initializing secure payment...", "blue");

        let formData = new FormData();
        formData.append('action', 'create_razorpay_order');
        formData.append('trip_id', tripId);
        formData.append('amount', calc.finalAmount);
        formData.append('travel_mode', mode);
        formData.append('total_persons', calc.totalPersons);
        formData.append('companion_details', JSON.stringify(companionDetails));
        formData.append('payment_type', payType);

        let res = await fetch('ajax_booking.php', { method: 'POST', body: formData });
        let data = await res.json();

        if (data.status === 'error') {
            return showAlert(data.message, 'red');
        }

        var options = {
            "key": data.key, 
            "amount": data.amount, 
            "currency": "INR",
            "name": "Singh Travels",
            "description": `${payType} Booking for ${calc.totalPersons} Person(s)`,
            "image": "https://cdn-icons-png.flaticon.com/512/3135/3135715.png",
            "order_id": data.order_id, 
            "handler": async function (response) {
                showAlert("Payment successful! Verifying...", "blue");
                
                let verifyData = new FormData();
                verifyData.append('action', 'verify_payment');
                verifyData.append('booking_id', data.booking_id);
                verifyData.append('razorpay_payment_id', response.razorpay_payment_id);
                verifyData.append('razorpay_order_id', response.razorpay_order_id);

                let vRes = await fetch('ajax_booking.php', { method: 'POST', body: verifyData });
                let vData = await vRes.json();

                if (vData.status === 'success') {
                    showAlert("Booking Confirmed! redirecting...", "green");
                    setTimeout(() => window.location.href = 'index.php', 2000);
                } else {
                    showAlert("Payment verification failed! Contact support.", "red");
                }
            },
            "theme": {
                "color": "#ff9f1c"
            }
        };
        
        var rzp = new Razorpay(options);
        rzp.on('payment.failed', function (response){
            showAlert("Payment Failed. Try again.", "red");
        });
        rzp.open();
    }
</script>

<?php include 'includes/footer.php'; ?>
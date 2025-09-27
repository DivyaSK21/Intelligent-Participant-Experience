<?php
require 'db_connect.php';
$errors = [];
$success = null;

// ---------------- ADD THIS FUNCTION ----------------
function encrypt_text($text) {
    // Simple & secure one-way encryption (best for sensitive numbers like mobile)
    return password_hash($text, PASSWORD_DEFAULT);
}

// Helper function to safely fetch POST data
function post($k){ return isset($_POST[$k]) ? trim($_POST[$k]) : ''; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = post('full_name');
    $email = post('email');
    $mobile = post('mobile');
    $category = post('category');
    $food_choice = post('food_choice');
    $country = post('country');
    $gender = post('gender');
    $blood_group = post('blood_group');
    $emergency_name = post('emergency_name');
    $emergency_number = post('emergency_number');
    $consent = post('consent') ? 1 : 0;

    $company = null; $designation = null; $college = null; $ug_pg = null; $year_of_study = null;
    if ($category === 'Professional') {
        $company = post('company'); $designation = post('designation');
        if (!$company) $errors[] = "Company required.";
        if (!$designation) $errors[] = "Designation required.";
    } else {
        $college = post('college'); $ug_pg = post('ug_pg'); $year_of_study = post('year_of_study');
        if (!$college) $errors[] = "College required.";
    }

    if (!$full_name) $errors[] = "Full name required.";
    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email required.";
    if (!$mobile) $errors[] = "Mobile required.";
    if (!$food_choice) $errors[] = "Food choice required.";

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM attendees WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) $errors[] = "Email already registered.";
    }

    if (empty($errors)) {
        $registration_id = strtoupper('REG' . substr(uniqid(), -8));
        $qr_text = $registration_id;

        // Encrypt sensitive fields before saving
        $mobile_enc = encrypt_text($mobile);
        $emergency_enc = $emergency_number ? encrypt_text($emergency_number) : null;

        $insert = $pdo->prepare("INSERT INTO attendees
          (registration_id, full_name, email, mobile, category, company, designation, college, ug_pg, year_of_study, food_choice, country, gender, blood_group, emergency_contact_name, emergency_contact_number, consent, qr_code_text)
          VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

        $insert->execute([
            $registration_id,
            $full_name,
            $email,
            $mobile_enc,
            $category,
            $company,
            $designation,
            $college,
            $ug_pg,
            $year_of_study,
            $food_choice,
            $country,
            $gender,
            $blood_group,
            $emergency_name,
            $emergency_enc,
            $consent,
            $qr_text
        ]);

        $qr_url = "https://chart.googleapis.com/chart?cht=qr&chs=300x300&chl=" . urlencode($qr_text);
        $success = [
            'registration_id' => $registration_id,
            'qr_url' => $qr_url,
            'message' => "Registered. Save the Registration ID & QR shown below."
        ];
    }
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Register - Vibeathon</title>
<style>
body{font-family:Arial;max-width:760px;margin:20px auto;padding:10px}
label{display:block;margin-top:8px}
input,select{width:100%;padding:8px;margin-top:4px}
.error{color:darkred}
.ok{color:green}
</style>
<script>
function toggleCategoryFields(){
    var cat=document.querySelector('input[name="category"]:checked').value;
    document.getElementById('professional_fields').style.display=cat==='Professional'?'block':'none';
    document.getElementById('student_fields').style.display=cat==='Student'?'block':'none';
}
</script>
</head>
<body onload="toggleCategoryFields()">
<h2>Event Registration</h2>
<?php if ($errors): ?>
<div class="error"><strong>Please fix:</strong><ul>
<?php foreach($errors as $e) echo "<li>" . htmlentities($e) . "</li>"; ?>
</ul></div>
<?php endif; ?>

<?php if ($success): ?>
<div class="ok">
<p><strong>Registered!</strong> Registration ID: <?php echo htmlentities($success['registration_id']); ?></p>
<div><img src="<?php echo $success['qr_url']; ?>" alt="QR"></div>
<p><a href="sessions.php?reg=<?php echo urlencode($success['registration_id']); ?>">Go to Sessions</a></p>
</div>
<?php endif; ?>

<form method="post">
<label>Full Name*<input name="full_name" value="<?php echo isset($_POST['full_name'])?htmlspecialchars($_POST['full_name']):'';?>"></label>
<label>Email*<input name="email" type="email" value="<?php echo isset($_POST['email'])?htmlspecialchars($_POST['email']):'';?>"></label>
<label>Mobile*<input name="mobile" value="<?php echo isset($_POST['mobile'])?htmlspecialchars($_POST['mobile']):'';?>"></label>

<label>Category*</label>
<label><input type="radio" name="category" value="Professional" onclick="toggleCategoryFields()" <?php if(!isset($_POST['category']) || $_POST['category']=='Professional') echo 'checked'; ?>> Professional</label>
<label><input type="radio" name="category" value="Student" onclick="toggleCategoryFields()" <?php if(isset($_POST['category']) && $_POST['category']=='Student') echo 'checked'; ?>> Student</label>

<div id="professional_fields" style="display:none">
<label>Company*<input name="company" value="<?php echo isset($_POST['company'])?htmlspecialchars($_POST['company']):'';?>"></label>
<label>Designation*<input name="designation" value="<?php echo isset($_POST['designation'])?htmlspecialchars($_POST['designation']):'';?>"></label>
</div>

<div id="student_fields" style="display:none">
<label>College*<input name="college" value="<?php echo isset($_POST['college'])?htmlspecialchars($_POST['college']):'';?>"></label>
<label>UG/PG<select name="ug_pg"><option value="">--select--</option><option value="UG">UG</option><option value="PG">PG</option></select></label>
<label>Year<select name="year_of_study"><option value="">--select--</option><option value="1">1</option><option value="2">2</option><option value="3">3</option><option value="4">4</option></select></label>
</div>

<label>Food Choice*<select name="food_choice"><option value="">--select--</option><option value="Veg">Veg</option><option value="Non-Veg">Non-Veg</option></select></label>

<label>Country<input name="country"></label>
<label>Gender<input name="gender"></label>
<label>Blood Group<input name="blood_group"></label>
<label>Emergency Contact Name<input name="emergency_name"></label>
<label>Emergency Contact Number<input name="emergency_number"></label>

<label><input type="checkbox" name="consent" value="1"> I would like to receive updates & notifications</label>
<button type="submit" style="margin-top:12px;padding:10px 20px">Register</button>
</form>

<hr><p><a href="admin_dashboard.php">Admin Dashboard</a></p>
</body>
</html>
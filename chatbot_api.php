<?php
session_start();
header('Content-Type: application/json');

// Database connection (project uses myhmsdb - see admin-panel, doctor-panel)
$con = mysqli_connect("localhost", "root", "", "myhmsdb");
if (!$con) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed.']);
    exit;
}

// Get user message, language, and optional conversation history
$user_message = isset($_POST['message']) ? trim($_POST['message']) : '';
$user_lang = isset($_POST['lang']) ? trim($_POST['lang']) : 'en';
$messages_json = isset($_POST['messages']) ? $_POST['messages'] : '';
$conversation_history = [];
if (!empty($messages_json)) {
    $decoded = json_decode($messages_json, true);
    if (is_array($decoded)) {
        $conversation_history = array_slice($decoded, -10);
    }
}
if (empty($user_message)) {
    echo json_encode(['status' => 'error', 'message' => 'Message cannot be empty.']);
    exit;
}

// Helper: Get doctors list as array for fallback/structured response
function get_doctors_list($con)
{
    $doctors = [];
    $doc_query = "SELECT username, spec, docFees FROM doctb";
    $doc_result = mysqli_query($con, $doc_query);
    if ($doc_result && mysqli_num_rows($doc_result) > 0) {
        while ($row = mysqli_fetch_assoc($doc_result)) {
            $doctors[] = [
                'name' => $row['username'],
                'spec' => $row['spec'],
                'fees' => $row['docFees']
            ];
        }
    }
    return $doctors;
}

// Website navigation actions (all assets accessible)
$WEB_ACTIONS = [
    'home' => ['url' => 'index.php', 'label' => 'Go to Home'],
    'about' => ['url' => 'services.html', 'label' => 'About Us'],
    'contact' => ['url' => 'contact.html', 'label' => 'Contact Us'],
    'login' => ['url' => 'index1.php', 'label' => 'Patient Login'],
    'book' => ['url' => 'index.php', 'label' => 'Book Appointment'],
    'dashboard' => ['url' => 'dashboard.php', 'label' => 'My Dashboard'],
    'appointments' => ['url' => 'appointment-history.php', 'label' => 'Appointment History'],
];

// Multi-language labels for actions
$LANG_LABELS = [
    'en' => ['home' => 'Go to Home', 'about' => 'About Us', 'contact' => 'Contact Us', 'login' => 'Patient Login', 'book' => 'Book Appointment', 'dashboard' => 'My Dashboard', 'appointments' => 'Appointment History'],
    'hi' => ['home' => 'होम पर जाएं', 'about' => 'हमारे बारे में', 'contact' => 'संपर्क करें', 'login' => 'लॉगिन', 'book' => 'अपॉइंटमेंट बुक करें', 'dashboard' => 'डैशबोर्ड', 'appointments' => 'अपॉइंटमेंट इतिहास'],
    'ta' => ['home' => 'முகப்பு', 'about' => 'எங்களைப் பற்றி', 'contact' => 'தொடர்பு', 'login' => 'உள்நுழை', 'book' => 'எடுப்பு பதிவு', 'dashboard' => 'டாஷ்போர்ட்', 'appointments' => 'எடுப்பு வரலாறு'],
];

// Helper: Get actions with localized labels
function get_localized_actions($web_actions, $lang, $keys)
{
    $labels = isset($GLOBALS['LANG_LABELS'][$lang]) ? $GLOBALS['LANG_LABELS'][$lang] : $GLOBALS['LANG_LABELS']['en'];
    $result = [];
    foreach ($keys as $k) {
        $a = $web_actions[$k];
        $result[] = ['url' => $a['url'], 'label' => $labels[$k] ?? $a['label']];
    }
    return $result;
}

// Helper: Rule-based fallback response when API unavailable
function get_fallback_response($con, $user_message, $user_type, $web_actions, $lang = 'en')
{
    $msg = strtolower(trim($user_message));
    $doctors = get_doctors_list($con);

    // Intent: Menu / Help / What can you do
    if (preg_match('/\b(menu|help|what can you|options|commands|guide)\b/i', $msg) || preg_match('/^\s*(hi|hello|hey|नमस्ते|வணக்கம்)\s*$/i', $msg)) {
        $text = "I'm your **BOSS Assistant**! I can help you with:\n\n";
        $text .= "• **Doctors** – View available specialists and fees\n";
        $text .= "• **Appointments** – Book or check your appointments\n";
        $text .= "• **Contact** – Reach us, location, phone\n";
        $text .= "• **Services** – Our healthcare services & packages\n";
        $text .= "• **About** – Hospital information\n";
        $text .= "• **Login** – Access your account\n\n";
        $text .= "Click the buttons below to navigate, or type your question in any language.";
        $action_keys = $user_type === 'patient' ? ['dashboard', 'book', 'appointments', 'contact'] : ['home', 'about', 'contact', 'login', 'book'];
        return [
            'status' => 'success',
            'message' => $text,
            'type' => 'menu',
            'actions' => get_localized_actions($web_actions, $lang, $action_keys)
        ];
    }

    // Intent: List doctors
    if (preg_match('/\b(doctor|doctors|specialist|specialization|available|list|who)\b/i', $msg)) {
        if (empty($doctors)) {
            return ['status' => 'success', 'message' => 'No doctors are currently available. Please contact the reception for more information.', 'type' => 'actions', 'actions' => get_localized_actions($web_actions, $lang, ['contact'])];
        }
        $text = "Here are our available doctors:\n\n";
        foreach ($doctors as $d) {
            $text .= "• Dr. {$d['name']} - {$d['spec']} (Fee: Rs. {$d['fees']})\n";
        }
        $text .= "\nLogin or register to book an appointment.";
        return ['status' => 'success', 'message' => $text, 'type' => 'doctors', 'data' => $doctors, 'actions' => get_localized_actions($web_actions, $lang, ['book', 'login'])];
    }

    // Intent: Book appointment
    if (preg_match('/\b(book|appointment|schedule|consult)\b/i', $msg)) {
        $action_keys = $user_type === 'patient' ? ['book', 'appointments'] : ['login', 'book'];
        return ['status' => 'success', 'message' => "To book an appointment: Log in as a patient (or register if new), then use Book Appointment. Patients can pick a doctor and time.", 'type' => 'actions', 'actions' => get_localized_actions($web_actions, $lang, $action_keys)];
    }

    // Intent: Services / About
    if (preg_match('/\b(service|services|about|packages|healthcare)\b/i', $msg)) {
        $text = "BOSS Hospital offers:\n• Affordable monthly premium packages\n• Medical checkup & Gyn Care\n• Nursing Services & Sleep Center\n• Pharmacy & Neurology\n• User-friendly environment\n\nVisit our About page for more.";
        return ['status' => 'success', 'message' => $text, 'type' => 'actions', 'actions' => get_localized_actions($web_actions, $lang, ['about', 'book'])];
    }

    // Intent: Location / Address
    if (preg_match('/\b(location|address|where|map)\b/i', $msg)) {
        return ['status' => 'success', 'message' => "We are located at Madurai, Tamil Nadu, India. Visit our Contact page for directions and to send a message.", 'type' => 'actions', 'actions' => get_localized_actions($web_actions, $lang, ['contact'])];
    }

    // Intent: Contact
    if (preg_match('/\b(contact|phone|call|email|reach)\b/i', $msg)) {
        return ['status' => 'success', 'message' => "You can reach us through our Contact page. Drop a message or find our contact details. For emergencies, visit the hospital directly.", 'type' => 'actions', 'actions' => get_localized_actions($web_actions, $lang, ['contact'])];
    }

    // Intent: Login / Register
    if (preg_match('/\b(login|register|sign in|sign up|account)\b/i', $msg)) {
        return ['status' => 'success', 'message' => "Go to our homepage to log in (Patient, Doctor, or Receptionist) or register as a new patient.", 'type' => 'actions', 'actions' => get_localized_actions($web_actions, $lang, ['login', 'home'])];
    }

    // Intent: Dashboard / My appointments (patient)
    if (preg_match('/\b(dashboard|my appointments|history)\b/i', $msg) && $user_type === 'patient') {
        return ['status' => 'success', 'message' => "Access your dashboard to view appointments and book new ones.", 'type' => 'actions', 'actions' => get_localized_actions($web_actions, $lang, ['dashboard', 'appointments'])];
    }

    // Intent: Greetings / Thanks / Bye
    if (preg_match('/\b(thanks|thank you|thx|appreciate)\b/i', $msg)) {
        return ['status' => 'success', 'message' => "You're welcome! Let me know if you need anything else.", 'type' => 'text'];
    }
    if (preg_match('/\b(bye|goodbye|see you|quit)\b/i', $msg)) {
        return ['status' => 'success', 'message' => "Goodbye! Take care and stay healthy.", 'type' => 'text'];
    }

    // Intent: Symptom Checker / Disease Prediction
    if (preg_match('/\b(symptom|symptoms|pain|fever|headache|cough|sick|stomach|ache|disease|predict|vomit|nausea|dizzy|cold|flu)\b/i', $msg)) {
        $text = "⚠️ **AI Disclaimer:** I am an AI, not a doctor. This is not a medical diagnosis.\n\n";

        if (preg_match('/\b(stomach|vomit|nausea|belly|digestion|diarrhea)\b/i', $msg)) {
            $text .= "Possible causes could include Gastroenteritis, Food Poisoning, or Acid Reflux.\n";
            $text .= "👨‍⚕️ **Recommendation:** Please consult a **Gastroenterologist** or **General Physician**.";
        } elseif (preg_match('/\b(headache|dizzy|migraine|head)\b/i', $msg)) {
            $text .= "Possible causes could include Migraine, Tension Headache, or Dehydration.\n";
            $text .= "👨‍⚕️ **Recommendation:** Please consult a **Neurologist** or **General Physician**.";
        } elseif (preg_match('/\b(cough|cold|fever|throat|flu|sneeze)\b/i', $msg)) {
            $text .= "Possible causes could include Viral Infection, Flu, or Bronchitis.\n";
            $text .= "👨‍⚕️ **Recommendation:** Please consult a **General Physician**.";
        } elseif (preg_match('/\b(heart|chest|breath|breathing)\b/i', $msg)) {
            $text .= "Possible causes could include Angina, Asthma, or other cardiovascular issues.\n";
            $text .= "👨‍⚕️ **Recommendation:** Please consult a **Cardiologist** immediately.";
        } elseif (preg_match('/\b(skin|rash|itch|acne)\b/i', $msg)) {
            $text .= "Possible causes could include Allergic Reaction, Eczema, or Dermatitis.\n";
            $text .= "👨‍⚕️ **Recommendation:** Please consult a **Dermatologist**.";
        } else {
            $text .= "Based on your symptoms, you may need a medical evaluation.\n";
            $text .= "👨‍⚕️ **Recommendation:** Please consult a **General Physician** for a proper checkup.";
        }

        $text .= "\n\nWould you like to book an appointment with one of our specialists?";
        return ['status' => 'success', 'message' => $text, 'type' => 'actions', 'actions' => get_localized_actions($web_actions, $lang, ['book', 'home'])];
    }

    // Default fallback
    return ['status' => 'success', 'message' => "I can help with doctors, appointments, contact, services, and login. Try: 'View doctors' or 'Book appointment' or ask for the menu.", 'type' => 'actions', 'actions' => get_localized_actions($web_actions, $lang, ['home', 'contact'])];
}

// Determine user context
$user_type = 'guest';
$user_id = null;
$user_name = null;

if (isset($_SESSION['pid'])) {
    $user_type = 'patient';
    $user_id = mysqli_real_escape_string($con, $_SESSION['pid']);
    $user_name = isset($_SESSION['fname']) ? mysqli_real_escape_string($con, $_SESSION['fname']) : 'Patient';
} elseif (isset($_SESSION['dname'])) {
    $user_type = 'doctor';
    $user_name = mysqli_real_escape_string($con, $_SESSION['dname']);
}

// Language instruction for AI
$lang_instruction = [
    'en' => 'Respond in English.',
    'hi' => 'Respond in Hindi (हिन्दी).',
    'ta' => 'Respond in Tamil (தமிழ்).'
];
$lang_inst = isset($lang_instruction[$user_lang]) ? $lang_instruction[$user_lang] : $lang_instruction['en'];

// Build context from database
$context = "You are BOSS Assistant, a helpful AI assistant for BOSS Hospital. ";
$context .= $lang_inst . " ";
$context .= "Answer the user's questions based ONLY on the following database context. ";
$context .= "If the answer is not in the context, politely say you don't know or ask them to contact support.\n\n";

// 1. Public Info: Doctors and Fees (Always available)
$context .= "--- AVAILABLE DOCTORS ---\n";
$doc_query = "SELECT username, spec, docFees FROM doctb";
$doc_result = mysqli_query($con, $doc_query);
if ($doc_result && mysqli_num_rows($doc_result) > 0) {
    while ($row = mysqli_fetch_assoc($doc_result)) {
        $context .= "Dr. " . $row['username'] . " (Specialization: " . $row['spec'] . ", Consultation Fee: Rs. " . $row['docFees'] . ")\n";
    }
} else {
    $context .= "No doctors currently available.\n";
}
$context .= "\n";

// 2. Patient Context
if ($user_type === 'patient') {
    $context .= "--- USER CONTEXT ---\n";
    $context .= "You are talking to a logged-in patient named $user_name (Patient ID: $user_id).\n\n";

    // Fetch patient's appointments
    $context .= "--- THEIR APPOINTMENTS ---\n";
    $app_query = "SELECT doctor, docFees, appdate, apptime, userStatus, doctorStatus FROM appointmenttb WHERE pid = '$user_id' ORDER BY appdate DESC, apptime DESC LIMIT 5";
    $app_result = mysqli_query($con, $app_query);
    if ($app_result && mysqli_num_rows($app_result) > 0) {
        while ($row = mysqli_fetch_assoc($app_result)) {
            $status = "Active";
            if ($row['userStatus'] == 0 || $row['doctorStatus'] == 0) {
                $status = "Cancelled";
            }
            $context .= "Date: " . $row['appdate'] . " at " . $row['apptime'] . " with Dr. " . $row['doctor'] . " (Fee: Rs. " . $row['docFees'] . ") - Status: $status\n";
        }
    } else {
        $context .= "No appointments found for this patient.\n";
    }
    $context .= "\n";

    // Fetch patient's prescriptions
    $context .= "--- THEIR PRESCRIPTIONS & HISTORY ---\n";
    $pres_query = "SELECT doctor, appdate, disease, allergy, prescription FROM prestb WHERE pid = '$user_id' ORDER BY appdate DESC LIMIT 5";
    $pres_result = mysqli_query($con, $pres_query);
    if ($pres_result && mysqli_num_rows($pres_result) > 0) {
        while ($row = mysqli_fetch_assoc($pres_result)) {
            $context .= "Date: " . $row['appdate'] . " by Dr. " . $row['doctor'] . " | Disease: " . $row['disease'] . " | Allergy: " . $row['allergy'] . " | Prescription: " . $row['prescription'] . "\n";
        }
    } else {
        $context .= "No medical history or prescriptions found for this patient.\n";
    }
}

// 3. Doctor Context
elseif ($user_type === 'doctor') {
    $context .= "--- USER CONTEXT ---\n";
    $context .= "You are talking to a logged-in doctor named Dr. $user_name.\n\n";

    // Fetch doctor's upcoming appointments
    $context .= "--- THEIR UPCOMING APPOINTMENTS ---\n";
    $app_query = "SELECT fname, lname, gender, contact, appdate, apptime, userStatus, doctorStatus FROM appointmenttb WHERE doctor = '$user_name' ORDER BY appdate ASC, apptime ASC LIMIT 10";
    $app_result = mysqli_query($con, $app_query);
    if ($app_result && mysqli_num_rows($app_result) > 0) {
        while ($row = mysqli_fetch_assoc($app_result)) {
            $status = "Active";
            if ($row['userStatus'] == 0 || $row['doctorStatus'] == 0) {
                $status = "Cancelled";
            }
            $context .= "Date: " . $row['appdate'] . " at " . $row['apptime'] . " | Patient: " . $row['fname'] . " " . $row['lname'] . " (" . $row['gender'] . ", Contact: " . $row['contact'] . ") - Status: $status\n";
        }
    } else {
        $context .= "No upcoming appointments found for this doctor.\n";
    }
}

// 4. Guest Context
else {
    $context .= "--- USER CONTEXT ---\n";
    $context .= "You are talking to a guest user who is not logged in. They can only ask general questions about the hospital and available doctors.\n";
}
$context .= "\n--- WEBSITE PAGES (suggest these when relevant) ---\n";
$context .= "Home: index.php | About/Services: services.html | Contact: contact.html | Patient Login: index1.php\n";
$context .= "Patient Dashboard: dashboard.php | Book Appointment: book-appointment.php | Appointment History: appointment-history.php\n";
$context .= "Location: Madurai, Tamil Nadu, India. Services: medical checkup, Gyn Care, nursing, sleep center, pharmacy, neurology.\n\n";

// AI Disease Prediction & Symptom Checker Instructions
$context .= "--- AI DISEASE PREDICTION & SYMPTOM CHECKER ---\n";
$context .= "If the user describes symptoms (e.g., fever, headache, stomach pain, cough, etc.), act as an AI symptom checker.\n";
$context .= "1. Suggest 1-3 possible general conditions based on their symptoms.\n";
$context .= "2. ALWAYS include a strict medical disclaimer: '⚠️ **AI Disclaimer:** I am an AI, not a doctor. This is not a medical diagnosis.'\n";
$context .= "3. Recommend the specific specialization of doctor they should see from the AVAILABLE DOCTORS list above.\n";
$context .= "4. Ask if they would like to book an appointment with that specialist.\n";

// API key - use env var or constant; empty/placeholder triggers fallback
$api_key = defined('OPENAI_API_KEY') ? constant('OPENAI_API_KEY') : (getenv('OPENAI_API_KEY') ?: 'YOUR_OPENAI_API_KEY');
$use_fallback = empty($api_key) || $api_key === 'YOUR_OPENAI_API_KEY';

// Intent detection: return structured responses for common intents (even when API available)
$msg_lower = strtolower(trim($user_message));
$quick_intent = false;

if (preg_match('/\b(doctor|doctors|specialist|specialization|available|list|who)\b/i', $msg_lower) && strlen($user_message) < 80) {
    $doctors = get_doctors_list($con);
    if (!empty($doctors)) {
        $text = "Here are our available doctors:\n\n";
        foreach ($doctors as $d) {
            $text .= "• Dr. {$d['name']} - {$d['spec']} (Fee: Rs. {$d['fees']})\n";
        }
        $text .= "\nLogin or register to book an appointment.";
        echo json_encode(['status' => 'success', 'message' => $text, 'type' => 'doctors', 'data' => $doctors, 'actions' => get_localized_actions($WEB_ACTIONS, $user_lang, ['book', 'login'])]);
        exit;
    }
}
if (preg_match('/\b(menu|help|what can you|options|hi|hello|hey)\b/i', $msg_lower) && strlen($user_message) < 50) {
    $fallback = get_fallback_response($con, $user_message, $user_type, $WEB_ACTIONS, $user_lang);
    echo json_encode($fallback);
    exit;
}
if (preg_match('/\b(service|services|about|packages)\b/i', $msg_lower) && strlen($user_message) < 60) {
    $fallback = get_fallback_response($con, $user_message, $user_type, $WEB_ACTIONS, $user_lang);
    echo json_encode($fallback);
    exit;
}
if (preg_match('/\b(location|address|where)\b/i', $msg_lower) && strlen($user_message) < 40) {
    $fallback = get_fallback_response($con, $user_message, $user_type, $WEB_ACTIONS, $user_lang);
    echo json_encode($fallback);
    exit;
}
if (preg_match('/\b(thanks|thank you|bye|goodbye)\b/i', $msg_lower) && strlen($user_message) < 30) {
    $fallback = get_fallback_response($con, $user_message, $user_type, $WEB_ACTIONS, $user_lang);
    echo json_encode($fallback);
    exit;
}
if (preg_match('/\b(symptom|symptoms|pain|fever|headache|cough|sick|stomach|ache|disease|predict|vomit|nausea|dizzy|cold|flu)\b/i', $msg_lower) && strlen($user_message) < 100) {
    // If API is not available, use the fallback symptom checker immediately
    if ($use_fallback) {
        $fallback = get_fallback_response($con, $user_message, $user_type, $WEB_ACTIONS, $user_lang);
        echo json_encode($fallback);
        exit;
    }
}

if (!$use_fallback) {
    $url = 'https://api.openai.com/v1/chat/completions';
    $openai_messages = [['role' => 'system', 'content' => $context]];
    foreach ($conversation_history as $m) {
        $role = isset($m['role']) ? $m['role'] : '';
        $content = isset($m['content']) ? trim($m['content']) : '';
        if (in_array($role, ['user', 'assistant']) && $content !== '') {
            $openai_messages[] = ['role' => $role, 'content' => $content];
        }
    }

    $last_msg = end($openai_messages);
    if (!$last_msg || $last_msg['role'] !== 'user' || $last_msg['content'] !== $user_message) {
        $openai_messages[] = ['role' => 'user', 'content' => $user_message];
    }

    $data = [
        'model' => 'gpt-3.5-turbo',
        'messages' => $openai_messages,
        'temperature' => 0.7,
        'max_tokens' => 250
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_key
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code == 200) {
        $result = json_decode($response, true);
        if (!empty($result['choices'][0]['message']['content'])) {
            echo json_encode(['status' => 'success', 'message' => trim($result['choices'][0]['message']['content'])]);
            exit;
        }
    }
    error_log("OpenAI API Error (HTTP $http_code): " . substr($response, 0, 500));
}

// Rule-based fallback when API key missing or API fails
$fallback = get_fallback_response($con, $user_message, $user_type, $WEB_ACTIONS, $user_lang);
echo json_encode($fallback);

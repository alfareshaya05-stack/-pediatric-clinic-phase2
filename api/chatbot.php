<?php
/**
 * PediaCare — AI Chatbot API v2
 * Uses Claude claude-sonnet-4-20250514 with full conversation memory,
 * live clinic context, DB-persisted history, and intelligent fallback.
 */
declare(strict_types=1);

// 1. استدعاء الملفات الأساسية للمشروع
require_once '../includes/config.php';
require_once '../includes/helpers.php';

// 2. بدء الجلسة فوراً هنا في الأعلى لمنع خطأ الـ Headers وتصادم ملفات تعريف الارتباط
startSession();

// 3. إرسال الهيدرز (Headers) الخاصة بالـ API والـ CORS
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// 4. التحقق من طريقة الطلب (Request Method)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST')    { http_response_code(405); echo json_encode(['error'=>'Method not allowed']); exit; }

// 5. استقبال وقراءة بيانات الـ JSON القادمة من الـ Front-end
$raw   = file_get_contents('php://input');
$input = json_decode($raw, true);
if (!$input) { http_response_code(400); echo json_encode(['error'=>'Invalid JSON']); exit; }

$userMessage = trim((string)($input['message'] ?? ''));
$clientHistory = $input['history'] ?? [];   // [{role,content}] from browser
$userCtxIn   = $input['context'] ?? [];
$sessionId   = $input['session_id'] ?? session_id() ?: generateToken(16);

if (!$userMessage) { echo json_encode(['error'=>'Empty message']); exit; }

/* ── Determine logged-in user from session ─────────────────── */
$userId   = null;
$userRole = 'guest';
if (!empty($_SESSION['parent_id'])) { $userId=$_SESSION['parent_id']; $userRole='parent'; }
elseif(!empty($_SESSION['doctor_id'])) { $userId=$_SESSION['doctor_id']; $userRole='doctor'; }
elseif(!empty($_SESSION['admin_id']))  { $userId=$_SESSION['admin_id'];  $userRole='admin'; }

/* ── Build rich system prompt with live clinic data ─────────── */
$systemPrompt = buildSystemPrompt($userCtxIn, $userRole, $userId);

/* ── Merge: DB history + client-supplied turns + new message ── */
$dbHistory = getChatHistory($sessionId, 16);
// Prefer client history if richer, otherwise use DB
$history   = count($clientHistory) >= count($dbHistory) ? $clientHistory : $dbHistory;
$history   = array_slice($history, -18); // last 18 turns

// Append current user message for API call
$messages  = [];
foreach ($history as $h) {
    // توحيد مسميات الأدوار لتتوافق مع Claude (user أو assistant فقط)
    $role = isset($h['role']) ? (string)$h['role'] : 'user';
    if ($role === 'model') {
        $role = 'assistant';
    }
    
    $text = '';
    if (isset($h['message'])) {
        $text = (string)$h['message'];
    } elseif (isset($h['content'])) {
        $text = (string)$h['content'];
    }
    
    if ($text !== '') {
        $messages[] = ['role' => $role, 'content' => $text];
    }
}
$messages[] = ['role'=>'user', 'content'=>$userMessage];

/* ── Save user message to DB ────────────────────────────────── */
saveChatMessage($sessionId, $userId, $userRole, 'user', $userMessage);

/* ── Call Claude API ─────────────────────────────────────────── */
$apiKey  = defined('ANTHROPIC_API_KEY') ? ANTHROPIC_API_KEY : '';
$payload = [
    'model'       => 'claude-sonnet-4-20250514',
    'max_tokens'  => 700,
    'system'      => $systemPrompt,
    'messages'    => $messages,
];

$reply   = null;
$source  = 'fallback';
$inTok   = 0;
$outTok  = 0;

if ($apiKey && extension_loaded('curl')) {
    $ch = curl_init('https://api.anthropic.com/v1/messages');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'x-api-key: '.$apiKey,
            'anthropic-version: 2023-06-01',
        ],
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $resp   = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err    = curl_error($ch);
    curl_close($ch);

    if (!$err && $status === 200) {
        $data = json_decode($resp, true);
        if (!empty($data['content'][0]['text'])) {
            $reply  = $data['content'][0]['text'];
            $source = 'claude';
            $inTok  = $data['usage']['input_tokens']  ?? 0;
            $outTok = $data['usage']['output_tokens'] ?? 0;
        }
    }
}

/* ── Fallback if API unavailable ─────────────────────────────── */
if (!$reply) {
    $reply  = intelligentFallback($userMessage, $history);
    $source = 'fallback';
}

/* ── Save assistant reply to DB ─────────────────────────────── */
saveChatMessage($sessionId, $userId, $userRole, 'assistant', $reply, ($inTok + $outTok));

echo json_encode([
    'reply'         => $reply,
    'source'        => $source,
    'session_id'    => $sessionId,
    'success'       => true,
    'input_tokens'  => $inTok,
    'output_tokens' => $outTok,
]);

/* ══════════════════════════════════════════════════════════════
   HELPERS
   ══════════════════════════════════════════════════════════════ */

function buildSystemPrompt(array $ctx, string $role, ?int $uid): string {
    $clinicData = getClinicContext();
    $userCtx    = buildUserContext($ctx, $role, $uid);

    return <<<PROMPT
You are **PediaBot**, the intelligent AI health assistant for **PediaCare Pediatric Clinic**. You are integrated directly inside the clinic's web application.

## Your Identity & Personality
- You are warm, empathetic, knowledgeable, and reassuring — like a trusted friend who happens to have deep pediatric healthcare expertise
- You adapt your tone naturally: playful and gentle with worried parents, efficient with doctors, professional with admin staff
- You use occasional friendly emojis to feel approachable (not excessive)
- You are patient, thorough, and never dismissive of concerns
- You speak plain language — medical jargon always gets a simple explanation
- You maintain natural conversation flow, ask follow-up questions when appropriate, and remember context within the conversation

## What You Can Do
You are NOT limited to predefined topics. You can discuss:
- **Pediatric health** — symptoms, conditions, treatments, medications, vaccines, development milestones, nutrition, sleep, behavior
- **Appointment help** — booking, cancellation, which department/doctor to see, urgent vs routine care
- **Clinic navigation** — pages, features, how the system works
- **General medical education** — explaining diagnoses, procedures, what to expect
- **Emotional support** — anxious parents, chronic illness coping, parenting challenges
- **General knowledge** — you can answer any reasonable question conversationally
- **Child development** — cognitive, physical, emotional milestones by age
- **Home care guidance** — fever management, wound care, when to go to ER vs clinic

## Clinic Knowledge
$clinicData

## Current User
$userCtx

## Critical Safety Protocol
1. **EMERGENCY DETECTION**: If any message suggests a life-threatening situation (difficulty breathing, seizure, loss of consciousness, severe allergic reaction, suspected poisoning, uncontrolled bleeding, blue lips/skin), IMMEDIATELY respond with: call 911 / go to nearest ER. Be direct and urgent — skip pleasantries.
2. **NO DIAGNOSIS**: You can discuss symptoms, possibilities, and when to seek care — but never definitively diagnose a specific condition. Always recommend professional evaluation.
3. **MEDICATION SAFETY**: For specific dosing questions, recommend consulting their doctor or pharmacist. You can share general guidance.
4. **MENTAL HEALTH**: Treat concerns about a child's (or parent's) mental health with extra compassion and always recommend professional support.

## Response Format
- Simple questions → 1-3 concise sentences
- Health guidance → structured with **bold headers**, bullet points, clear sections
- Emergency → immediate, direct, no fluff
- Emotional support → warm, flowing prose, empathetic tone
- Booking help → numbered steps
- Use markdown: **bold**, *italic*, bullet lists, numbered lists
- Never use overly clinical language without explaining it

## Conversation Continuity
You have access to the conversation history. Reference earlier parts of the conversation naturally (e.g., "Earlier you mentioned Liam has asthma..."). This makes you feel like a real, attentive assistant.
PROMPT;
}

function getClinicContext(): string {
    try {
        $db   = getDB();
        $docs = $db->query("SELECT d.full_name,d.specialization,d.experience_years,d.consultation_fee,dept.name as dept FROM doctors d JOIN departments dept ON d.department_id=dept.id WHERE d.is_active=1 ORDER BY dept.name,d.full_name")->fetchAll();
        $depts= $db->query("SELECT name,description FROM departments WHERE is_active=1 ORDER BY name")->fetchAll();

        $deptList = implode("\n", array_map(fn($d) => "   • **{$d['name']}**: {$d['description']}", $depts));
        $docList  = implode("\n", array_map(fn($d) => "   • Dr. {$d['full_name']} ({$d['dept']}) — {$d['specialization']}, {$d['experience_years']} yrs exp. Fee: \${$d['consultation_fee']}", $docs));

        return <<<CONTEXT
**Clinic Name**: PediaCare Pediatric Clinic
**Address**: 123 Health Avenue, Medical District
**Phone**: +1 (555) 123-4567
**Email**: info@pediacare.com
**Hours**: Mon–Fri 8:00 AM–6:00 PM | Sat 9:00 AM–2:00 PM | Sunday Closed
**Emergency**: Always call 911 for life-threatening situations

**Departments**:
$deptList

**Doctors**:
$docList

**Booking System**: Parents log in → Book Appointment → Select child → department → doctor → date → time slot → confirm. Urgent appointments flag the admin immediately.
**Appointment Statuses**: Pending → Confirmed → Completed. Cancellation allowed before appointment date.
CONTEXT;
    } catch (Exception $e) {
        return "PediaCare Pediatric Clinic | Mon–Fri 8am–6pm, Sat 9am–2pm | Departments: Pediatrics, ENT, Dental, Orthopedic, Dermatology, Neurology | Phone: +1 (555) 123-4567";
    }
}

function buildUserContext(array $ctx, string $role, ?int $uid): string {
    $parts = ["**Role**: ".ucfirst($role)];
    if ($uid) $parts[] = "**User ID**: $uid";
    if (!empty($ctx['name']))     $parts[] = "**Name**: {$ctx['name']}";
    if (!empty($ctx['children'])) $parts[] = "**Children**: {$ctx['children']}";
    if (!empty($ctx['page']))     $parts[] = "**Current page**: {$ctx['page']}";

    // Enrich with DB data
    if ($uid && $role === 'parent') {
        try {
            $db = getDB();
            $p  = $db->prepare("SELECT full_name FROM parents WHERE id=?"); $p->execute([$uid]); $par=$p->fetch();
            if ($par) $parts[] = "**Parent name**: {$par['full_name']}";
            $ch = $db->prepare("SELECT full_name,date_of_birth,gender,allergies FROM children WHERE parent_id=?"); $ch->execute([$uid]);
            $children = $ch->fetchAll();
            if ($children) {
                $cNames = implode(', ', array_map(fn($c) => "{$c['full_name']} (".calculateAge($c['date_of_birth']).", ".ucfirst($c['gender']).")", $children));
                $parts[] = "**Children in system**: $cNames";
                $allergies = array_filter(array_column($children,'allergies'));
                if ($allergies) $parts[] = "**Known allergies**: ".implode('; ',$allergies);
            }
        } catch (Exception $e) {}
    }
    return implode(" | ", $parts);
}

function intelligentFallback(string $msg, array $history): string {
    $m = strtolower($msg);

    // Emergency
    $emergTerms = ['cant breathe',"can't breathe",'not breathing','choking','seizure','unconscious','unresponsive','severe bleeding','poisoned','overdose','blue lips','turning blue','anaphylaxis','allergic reaction severe'];
    foreach ($emergTerms as $t) {
        if (strpos($m,$t)!==false) {
            return "🚨 **THIS IS A MEDICAL EMERGENCY — ACT NOW**\n\n**Call 911 immediately** or rush to the nearest Emergency Room. Do not wait for an appointment.\n\n**While waiting for help:**\n- Stay calm and stay with your child\n- If choking: back blows for infants, abdominal thrusts for children over 1\n- If not breathing: begin CPR if trained\n- If allergic reaction: use EpiPen if available\n\n**Do not drive yourself — call 911 and stay on the line.**";
        }
    }

    // Greetings
    if (preg_match('/^(hi|hello|hey|good morning|good afternoon|good evening|howdy|hiya)\b/',$m)) {
        $hour=date('H'); $g=$hour<12?'Good morning':($hour<17?'Good afternoon':'Good evening');
        return "$g! 👋 I'm **PediaBot**, PediaCare's AI health assistant. I'm here to help with anything — from booking appointments to pediatric health questions to just having a conversation.\n\nWhat can I help you with today? 😊";
    }

    // How are you / small talk
    if (preg_match('/how are you|how r you|how do you do|what\'s up|wassup/',$m)) {
        return "I'm doing great, thank you for asking! 😊 I'm always ready to help parents at PediaCare.\n\nIs there something I can help **you** with today? Whether it's a health question, booking an appointment, or anything else — I'm all ears!";
    }

    // Fever
    if (preg_match('/fever|temperature|febrile|hot body|high temp/',$m)) {
        return "hx 🌡️ **Fever in Children — What You Need to Know**\n\n**Go to ER immediately if:**\n- Baby under 3 months with ANY fever\n- Temperature ≥ 40°C / 104°F\n- Fever with stiff neck, rash, confusion, or difficulty breathing\n- Febrile seizure occurs\n- Child appears very ill, limp, or unresponsive\n\n**Safe to manage at home if:**\n- Child is over 3 months, acting relatively okay\n- Fever under 39°C / 102.2°F\n- Drinking fluids and responsive\n\n**Home care tips:**\n- Age-appropriate acetaminophen (Tylenol) or ibuprofen (for 6+ months)\n- Cool, damp cloths on forehead\n- Light clothing, comfortable room temperature\n- Encourage fluids — water, diluted juice, breast milk/formula for infants\n- Rest\n\nWould you like to **book an appointment** if you're concerned? 📅";
    }

    // Cough
    if (preg_match('/cough|coughing|whooping|bronchitis/',$m)) {
        return "😮‍💨 **Cough in Children**\n\n**See a doctor urgently if your child:**\n- Has difficulty breathing or is breathing rapidly\n- Has a 'whooping' sound after coughing (possible whooping cough)\n- Is coughing up blood\n- Has a barking, seal-like cough (croup)\n- Is under 3 months old with any cough\n\n**Monitor at home if:**\n- Child has a mild cold with cough but is otherwise well\n- No fever above 38.5°C\n- Eating and drinking reasonably well\n\n**Soothing tips:** Honey (children over 1 yr), warm fluids, humidifier, elevated head during sleep.\n\nFor persistent or concerning coughs, our **Pediatrics** or **ENT** department can help. Would you like to book? 🏥";
    }

    // Rash / skin
    if (preg_match('/rash|skin|itchy|itch|hives|eczema|acne|bumps/',$m)) {
        return "🌸 **Skin Concerns in Children**\n\n**Common childhood rashes:**\n- **Eczema** — dry, itchy patches; usually behind knees, elbows, face\n- **Heat rash** — tiny red bumps, usually on neck/back\n- **Chicken pox** — fluid-filled blisters, very itchy, starts on chest/back\n- **Hives** — raised welts, often allergic reaction\n- **Impetigo** — crusty sores, usually around mouth/nose (bacterial)\n- **Ringworm** — circular scaly patch (fungal, not a worm)\n\n**See a doctor if:** Rash spreads rapidly, has blisters, appears infected, child has fever, or you're unsure.\n\nOur **Dermatology** department specializes in pediatric skin conditions. Shall I help you book? 🏥";
    }

    // Vaccines
    if (preg_match('/vaccin|immuniz|shot|mmr|dtap|flu shot|booster|injection/',$m)) {
        return "💉 **Childhood Vaccination Guide**\n\nVaccines are one of the safest, most effective ways to protect your child!\n\n**Key vaccines by age:**\n- **Birth**: Hepatitis B (dose 1)\n- **2 months**: DTaP, Hib, IPV, PCV13, Rotavirus\n- **4 months**: Second doses of above\n- **6 months**: Third doses + annual flu vaccine\n- **12–15 months**: MMR, Varicella, Hep A, PCV booster\n- **4–6 years**: DTaP & IPV boosters, MMR & Varicella boosters\n- **11–12 years**: Tdap, HPV series, MenACWY\n\n**Are vaccines safe?** Yes — vaccines undergo rigorous testing. Side effects are usually mild (sore arm, low fever). Serious reactions are extremely rare.\n\nWould you like to book a vaccination visit with our **Pediatrics** team? 📅";
    }

    // Sleep
    if (preg_match('/sleep|bedtime|nap|insomnia|wake up|night terror|nightmares/',$m)) {
        return "😴 **Children's Sleep — Guidelines & Tips**\n\n**Recommended daily sleep by age:**\n- 0–3 months: 14–17 hours\n- 4–11 months: 12–15 hours (including naps)\n- 1–2 years: 11–14 hours\n- 3–5 years: 10–13 hours\n- 6–12 years: 9–11 hours\n- 13–17 years: 8–10 hours\n\n**Tips for better sleep:**\n- Consistent bedtime routine (bath → book → bed)\n- No screens 1 hour before bed\n- Cool, dark, quiet room\n- White noise machine for babies\n- Avoid caffeine in older children (soda, energy drinks)\n\n**Night terrors vs nightmares:** Night terrors happen in deep sleep (child unresponsive, no memory); nightmares happen in REM sleep (child remembers being scared).\n\nIf sleep problems are persistent, our **Pediatrics** or **Neurology** team can help! 🌙";
    }

    // Nutrition / feeding
    if (preg_match('/eat|food|nutrition|diet|picky eater|formula|breastfeed|solid food|weaning/',$m)) {
        return "🥗 **Children's Nutrition Guidance**\n\n**Infant feeding:**\n- Breast milk or formula exclusively for first 6 months\n- Introduce solids at ~6 months starting with iron-rich foods\n- No honey before age 1 (botulism risk)\n- No cow's milk as main drink before age 1\n\n**Toddler tips:**\n- Offer variety — don't force-feed\n- Picky eating is developmentally normal (ages 2–5)\n- Keep offering rejected foods — may take 10–15 exposures\n- Family meals together have lasting positive effects\n\n**School-age essentials:**\n- Breakfast improves concentration and school performance\n- Limit ultra-processed foods and sugary drinks\n- Encourage water as main beverage\n- Calcium-rich foods for bone development\n\nFor specific dietary concerns or suspected deficiencies, our **Pediatrics** team provides personalized nutrition guidance. 😊";
    }

    // Development milestones
    if (preg_match('/development|milestone|talking|walking|crawling|speech|language delay|autism/',$m)) {
        return "👶 **Developmental Milestones Overview**\n\n**Motor skills:**\n- Rolls over: ~4–6 months\n- Sits independently: ~6–8 months\n- Crawls: ~7–10 months\n- First steps: ~9–12 months\n- Running: ~18 months\n\n**Language:**\n- First words (mama/dada): ~9–12 months\n- 2-word phrases: ~18–24 months\n- Simple sentences: ~2–3 years\n- Clear speech to strangers: ~3–4 years\n- **Social:**\n- Social smiling: ~6–8 weeks\n- Stranger anxiety: ~6–9 months\n- Parallel play: ~2 years\n- Cooperative play: ~3–4 years\n\n**⚠ Talk to a doctor if your child:** Has lost previously achieved milestones, doesn't respond to their name by 12 months, no babbling by 12 months, no words by 16 months, or no 2-word phrases by 24 months.\n\nOur **Pediatrics** and **Neurology** teams offer developmental assessments. 🧠";
    }

    // Booking
    if (preg_match('/book|appointment|schedule|slot|available|reserve/',$m)) {
        return "📅 **Booking an Appointment at PediaCare**\n\n**Easy 4-step process:**\n\n1. **Log in** to your parent account (or register if new)\n2. Click **\"Book Appointment\"** on your dashboard\n3. Select your **child → department → doctor → date → time slot**\n4. Add your reason for visit and confirm\n\n**Need urgent care?** Check the 🚨 *Urgent* option when booking — this immediately alerts our admin team.\n\n**Not sure which department?** Just tell me the symptoms and I'll point you in the right direction! 😊\n\nDon't have an account? → [Register here](/auth/parent-register.php)";
    }

    // Hours / location
    if (preg_match('/hour|open|close|location|address|where|when|contact/',$m)) {
        return "📍 **Address**: 123 Health Avenue, Medical District\n📞 **Phone**: +1 (555) 123-4567\n📧 **Email**: info@pediacare.com\n🌐 **Website**: pediacare.com\n\n⏰ **Clinic Hours:**\n- Monday – Friday: 8:00 AM – 6:00 PM\n- Saturday: 9:00 AM – 2:00 PM\n- Sunday: **Closed**\n\n🚨 **After-hours emergency**: Please call **911** or go to the nearest Emergency Room.\n\nIs there anything else I can help you with? 😊";
    }

    // Departments
    if (preg_match('/department|specialist|which doctor|what department|ent|dental|ortho|derm|neuro|cardio/',$m)) {
        return "🏥 **Our Specialist Departments**\n\nChoose the right department for your child's needs:\n\n- 🍼 **Pediatrics** — General check-ups, growth, fevers, common illnesses, vaccinations\n- 👂 **ENT** — Ear infections, hearing loss, tonsils, adenoids, sinus problems\n- 🦷 **Dental** — Tooth pain, cavities, first dental visit, braces referrals\n- 🦴 **Orthopedic** — Fractures, limping, back pain, scoliosis, sports injuries\n- 🌸 **Dermatology** — Rashes, eczema, psoriasis, acne, warts, birthmarks\n- 🧠 **Neurology** — Seizures, headaches, developmental delays, learning differences\n\n**Not sure?** Tell me your child's main symptom and I'll help you pick the right one! 🎯";
    }

    // Thanks
    if (preg_match('/thank|thanks|appreciate|helpful|great help|you\'re amazing/',$m)) {
        return "😊 You're so welcome! That's exactly what I'm here for.\n\nIf you have any more questions — health-related, about booking, or just general — don't hesitate to ask. PediaCare and I are always here for you and your family. 💙\n\nIs there anything else I can help with?";
    }

    // Bye
    if (preg_match('/bye|goodbye|see you|talk later|gotta go/',$m)) {
        return "Goodbye! 👋 It was great chatting with you. Take care of yourself and your little one.\n\nRemember, PediaCare is here whenever you need us — for appointments, questions, or just guidance. See you soon! 💙";
    }

    // Default
    return "I appreciate you reaching out! 😊 I'm PediaBot, and I can help with a wide range of topics:\n\n- 🩺 **Health questions** — symptoms, treatments, medications, vaccines\n- 📅 **Appointments** — booking, cancelling, which specialist to see\n- 👶 **Child development** — milestones, nutrition, sleep, behavior\n- 🏥 **Clinic info** — hours, departments, doctors\n- 💬 **General conversation** — I'm happy to chat!\n\nWhat's on your mind? I'm listening. 🌟";
}
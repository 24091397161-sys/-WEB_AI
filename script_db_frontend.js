// script_db_frontend.js
// Versi A: ambil data dari DB (symptoms, forward_rules, questions, recommendations)
// tapi tetap melakukan forward + backward chaining di browser (sama seperti script.js asli).

const API_BASE = './'; // sesuaikan jika pakai folder lain

let selectedSymptoms = [];
let candidates = [];
let currentCandidateIndex = 0;
let answers = {};
let finalDiagnosis = null;

// Ambil daftar gejala dari DB dan render checkbox
async function loadSymptomsFromDB() {
    const res = await fetch(API_BASE + 'get_symptoms.php');
    const data = await res.json();
    const container = document.querySelector('.symptoms-grid');
    container.innerHTML = '';
    data.forEach(s => {
        const label = document.createElement('label');
        label.className = 'symptom-item';
        label.innerHTML = `<input type="checkbox" name="symptoms" value="${s.code}"><span>${s.name}</span>`;
        container.appendChild(label);
    });
    // reattach any UI interactions if needed
}
// loadSymptomsFromDB(); // Commented out to use hardcoded symptoms in HTML

// Ambil forward rules dari DB berdasarkan key (satu string 'a,b' atau fallback)
async function getPossibleConditionsFromDB(symptomKey) {
    try {
        // coba ambil exact match
        let res = await fetch(API_BASE + 'get_forward_rules.php?symptoms=' + encodeURIComponent(symptomKey));
        if (!res.ok) throw new Error('Network response was not ok');
        let data = await res.json();
        if (data && data.length) return data;

        // fallback: ambil semua forward_rules dan lakukan matching seperti script.js
        // (ambil semua dan filter di client)
        res = await fetch(API_BASE + 'get_forward_rules.php?symptoms=all');
        if (!res.ok) throw new Error('Network response was not ok');
        const allRules = await res.json(); // harus men-support 'all' di PHP (lihat contoh)
        const selected = symptomKey.split(',').filter(x=>x);
        // cari ruleKey yang memiliki sebagian symptom match (mirip script.js)
        // server mengirim [{symptom_key, condition_name},...]
        // kita pilih first ruleKey yang paling panjang
        let grouped = {};
        allRules.forEach(r => {
            if (!grouped[r.symptom_key]) grouped[r.symptom_key] = [];
            grouped[r.symptom_key].push(r.condition_name);
        });
        // sort keys by length desc
        const keysSorted = Object.keys(grouped).sort((a,b)=> b.split(',').length - a.split(',').length);
        for (const k of keysSorted) {
            const parts = k.split(',');
            if (parts.some(p => selected.includes(p))) {
                return grouped[k];
            }
        }
        return [];
    } catch (error) {
        console.error('Error fetching forward rules:', error);
        return [];
    }
}

// Ambil pertanyaan dari DB untuk kondisi tertentu
async function fetchQuestionsForCondition(condition) {
    try {
        const res = await fetch(API_BASE + 'get_questions.php?condition=' + encodeURIComponent(condition));
        if (!res.ok) throw new Error('Network response was not ok');
        const data = await res.json();
        return data; // [{question, positive_weight, negative_weight}, ...]
    } catch (error) {
        console.error('Error fetching questions:', error);
        return []; // fallback empty
    }
}

// Ambil rekomendasi
async function fetchRecommendation(condition) {
    const res = await fetch(API_BASE + 'get_recommendation.php?condition=' + encodeURIComponent(condition));
    const data = await res.json(); // {recommendation: "..."}
    return data && data.recommendation ? data.recommendation : 'Konsultasikan teknisi profesional.';
}

// --- Logika interaksi (sama alurnya dengan script.js asli) ---
async function analyzeSymptoms() {
    const checkboxes = document.querySelectorAll('input[name="symptoms"]:checked');
    selectedSymptoms = Array.from(checkboxes).map(cb => cb.value);

    if (selectedSymptoms.length === 0) {
        alert('Silakan pilih setidaknya satu gejala!');
        return;
    }

    // build key sorted
    const key = selectedSymptoms.slice().sort().join(',');

    // ambil possibleConditions via DB
    // try exact match first
    candidates = await getPossibleConditionsFromDB(key);
    // remove duplicates
    candidates = [...new Set(candidates)];
    if (candidates.length === 0) {
        // fallback: ambil semua conditions dari DB
        try {
            const cRes = await fetch(API_BASE + 'get_conditions.php');
            if (!cRes.ok) throw new Error('Network response was not ok');
            const cs = await cRes.json();
            candidates = cs.map(c => c.name);
        } catch (error) {
            console.error('Error fetching conditions:', error);
            candidates = ['Overheating', 'Hardware Failure', 'Software Issue']; // fallback hardcoded
        }
    }

    currentCandidateIndex = 0;
    answers = {};
    candidates.forEach(condition => answers[condition] = {});

    // pindah phase UI
    document.getElementById('symptom-phase').classList.remove('active');
    document.getElementById('candidate-phase').classList.add('active');
    await showQuestion();
}

async function showQuestion() {
    const condition = candidates[currentCandidateIndex];
    const questions = await fetchQuestionsForCondition(condition);
    const answeredCount = Object.keys(answers[condition]).length;

    if (answeredCount < questions.length) {
        const question = questions[answeredCount];
        document.getElementById('current-question').textContent = question.question;
        document.getElementById('question-counter').textContent = `Pertanyaan ${answeredCount + 1} dari ${questions.length}`;
        document.getElementById('analyzing-condition').textContent = `Menganalisis kondisi: ${condition}`;

        // progress
        const total = candidates.length * questions.length;
        const completed = (currentCandidateIndex * questions.length) + answeredCount;
        const progress = (completed / total) * 100;
        document.getElementById('progress-fill').style.width = progress + '%';
        document.getElementById('progress-text').textContent = `Kondisi ${currentCandidateIndex + 1} dari ${candidates.length}`;
    }
}

function recordAnswer(answer) {
    const condition = candidates[currentCandidateIndex];
    const answeredCount = Object.keys(answers[condition]).length;
    answers[condition][answeredCount] = answer;
}

function answerYes() { recordAnswer(true); nextQuestion(); }
function answerNo() { recordAnswer(false); nextQuestion(); }

async function nextQuestion() {
    const condition = candidates[currentCandidateIndex];
    const questions = await fetchQuestionsForCondition(condition);
    const answeredCount = Object.keys(answers[condition]).length;

    if (answeredCount >= questions.length) {
        if (currentCandidateIndex < candidates.length - 1) {
            currentCandidateIndex++;
            await showQuestion();
        } else {
            // hitung diagnosis di client (sama seperti script.js asli)
            await calculateDiagnosisClient();
        }
    } else {
        await showQuestion();
    }
}

async function calculateDiagnosisClient() {
    let highestConfidence = 0;
    let bestCondition = '';

    for (const condition of candidates) {
        const questions = await fetchQuestionsForCondition(condition);
        const conditionAnswers = answers[condition] || {};
        let confidence = 0.5;

        Object.entries(conditionAnswers).forEach(([qIndex, answer]) => {
            const qIdx = parseInt(qIndex);
            if (qIdx < questions.length) {
                const question = questions[qIdx];
                confidence += answer ? parseFloat(question.positive_weight) : parseFloat(question.negative_weight);
            }
        });

        confidence = (confidence / (1 + questions.length)) * 100;
        if (confidence > highestConfidence) {
            highestConfidence = confidence;
            bestCondition = condition;
        }
    }

    const severity = highestConfidence > 80 ? 'Tinggi' : highestConfidence > 50 ? 'Sedang' : 'Rendah';
    const severityColor = highestConfidence > 80 ? '#dc2626' : highestConfidence > 50 ? '#eab308' : '#059669';
    const recommendationData = await fetchRecommendation(bestCondition);

    finalDiagnosis = {
        condition: bestCondition,
        confidence: Math.round(highestConfidence),
        severity: severity,
        recommendation: recommendationData
    };

    // tampilkan
    document.getElementById('candidate-phase').classList.remove('active');
    document.getElementById('diagnosis-phase').classList.add('active');

    document.getElementById('condition-name').textContent = finalDiagnosis.condition;
    document.getElementById('confidence-level').textContent = finalDiagnosis.confidence + '%';
    document.getElementById('severity-level').textContent = finalDiagnosis.severity;
    document.getElementById('severity-level').style.color = severityColor;
    document.getElementById('recommendation-text').textContent = finalDiagnosis.recommendation;
}

function reset() {
    selectedSymptoms = [];
    candidates = [];
    currentCandidateIndex = 0;
    answers = {};
    finalDiagnosis = null;
    document.querySelectorAll('input[name="symptoms"]').forEach(cb => cb.checked = false);
    document.getElementById('diagnosis-phase').classList.remove('active');
    document.getElementById('candidate-phase').classList.remove('active');
    document.getElementById('symptom-phase').classList.add('active');
}

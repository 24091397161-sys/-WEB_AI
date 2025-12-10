selectedSymptoms = [];
    candidates = [];
    currentCandidateIndex = 0;
    answers = {};
    finalDiagnosis = null;

    // Reset checkboxes
    document.querySelectorAll('input[name="symptoms"]').forEach(cb => cb.checked = false);

    // Switch back to symptom phase
    document.getElementById('diagnosis-phase').classList.remove('active');
    document.getElementById('candidate-phase').classList.remove('active');
    document.getElementById('symptom-phase').classList.add('active');
}
=======
function reset() {
    selectedSymptoms = [];
    candidates = [];
    currentCandidateIndex = 0;
    answers = {};
    finalDiagnosis = null;

    // Reset checkboxes
    document.querySelectorAll('input[name="symptoms"]').forEach(cb => cb.checked = false);

    // Switch back to symptom phase
    document.getElementById('diagnosis-phase').classList.remove('active');
    document.getElementById('candidate-phase').classList.remove('active');
    document.getElementById('history-phase').classList.remove('active');
    document.getElementById('symptom-phase').classList.add('active');
}

function viewHistory() {
    // Switch to history phase
    document.getElementById('diagnosis-phase').classList.remove('active');
    document.getElementById('history-phase').classList.add('active');

    // Load diagnosis history
    loadDiagnosisHistory();
}

function backToDiagnosis() {
    // Switch back to diagnosis phase
    document.getElementById('history-phase').classList.remove('active');
    document.getElementById('diagnosis-phase').classList.add('active');
}

function loadDiagnosisHistory() {
    fetch('get_diagnosis_history.php')
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            displayDiagnosisHistory(result.history);
        } else {
            console.error('Failed to load diagnosis history');
        }
    })
    .catch(error => {
        console.error('Error loading diagnosis history:', error);
    });
}

function displayDiagnosisHistory(history) {
    const historyList = document.getElementById('history-list');
    historyList.innerHTML = '';

    if (history.length === 0) {
        historyList.innerHTML = '<p class="no-history">Belum ada riwayat diagnosis.</p>';
        return;
    }

    history.forEach(item => {
        const historyItem = document.createElement('div');
        historyItem.className = 'history-item';

        const symptoms = item.selected_symptoms.split(',').map(s => SYMPTOMS[s] || s).join(', ');

        historyItem.innerHTML = `
            <div class="history-header">
                <span class="history-id">Diagnosis #${item.id}</span>
                <span class="history-date">${new Date(item.created_at).toLocaleString('id-ID')}</span>
            </div>
            <div class="history-content">
                <div class="history-symptoms">
                    <strong>Gejala:</strong> ${symptoms}
                </div>
                <div class="history-result">
                    <div><strong>Masalah:</strong> ${item.condition_name}</div>
                    <div><strong>Kepercayaan:</strong> ${item.confidence}%</div>
                    <div><strong>Keparahan:</strong> ${item.severity}</div>
                </div>
                <div class="history-recommendation">
                    <strong>Rekomendasi:</strong> ${item.recommendation}
                </div>
            </div>
        `;

        historyList.appendChild(historyItem);
    });
}

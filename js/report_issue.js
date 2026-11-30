const issueForm = document.getElementById('issue-form');
const issueMsg = document.getElementById('issue-msg');
const issueHistory = document.getElementById('issue-history');

function issueRow(message, isError = false) {
    const color = isError ? 'var(--load-critical)' : 'var(--text-muted)';
    return `<tr><td colspan="5" style="text-align:center;color:${color};padding:20px">${message}</td></tr>`;
}

if (issueForm) {
    issueForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        issueMsg.style.display = 'none';

        const submitBtn = document.getElementById('issue-submit');
        if (submitBtn) submitBtn.disabled = true;

        const data = {
            issue_type: document.getElementById('issue-type').value,
            description: document.getElementById('issue-description').value
        };

        try {
            const res = await fetch('php/create_issue_report.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            const json = await res.json().catch(() => ({
                success: false,
                message: `Server error (HTTP ${res.status}). Please try again.`
            }));

            issueMsg.style.display = 'block';
            issueMsg.style.backgroundColor = json.success ? 'var(--load-normal-tint)' : 'var(--load-critical-tint)';
            issueMsg.style.color = json.success ? 'var(--load-normal)' : 'var(--load-critical)';
            issueMsg.innerText = json.message;

            if (json.success) {
                issueForm.reset();
                loadIssueHistory();
            }
        } catch (e) {
            issueMsg.style.display = 'block';
            issueMsg.style.backgroundColor = 'var(--load-critical-tint)';
            issueMsg.style.color = 'var(--load-critical)';
            issueMsg.innerText = 'Could not reach the server. Please check your connection and try again.';
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });
}

async function loadIssueHistory() {
    if (!issueHistory) return;
    issueHistory.innerHTML = issueRow('Loading…');

    try {
        const res = await fetch('php/get_issue_reports.php', { cache: 'no-store' });
        const json = await res.json().catch(() => null);

        if (!json) {
            issueHistory.innerHTML = issueRow(`Could not load your reports (HTTP ${res.status}).`, true);
            return;
        }

        if (!json.success) {
            issueHistory.innerHTML = issueRow(json.message || 'Could not load your reports.', true);
            return;
        }

        issueHistory.innerHTML = json.reports.map(r => `
            <tr>
                <td data-label="Reference"><strong>${r.reference}</strong></td>
                <td data-label="Type">${r.issue_type}</td>
                <td class="history-desc" data-label="Description">${r.description}</td>
                <td data-label="Status"><span class="status-pill status-${r.status}">${r.status.replace('_', ' ')}</span></td>
                <td data-label="Reported On">${r.created_at}</td>
            </tr>
        `).join('') || issueRow('No issues reported yet.');
    } catch (e) {
        issueHistory.innerHTML = issueRow('Could not load your reports. Please refresh the page.', true);
    }
}

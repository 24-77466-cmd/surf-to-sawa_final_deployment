const issueForm = document.getElementById('issue-form');
const issueMsg = document.getElementById('issue-msg');
const issueHistory = document.getElementById('issue-history');

issueForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    issueMsg.style.display = 'none';

    const data = {
        issue_type: document.getElementById('issue-type').value,
        description: document.getElementById('issue-description').value
    };

    const res = await fetch('php/create_issue_report.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    });
    const json = await res.json();

    issueMsg.style.display = 'block';
    issueMsg.style.backgroundColor = json.success ? 'var(--load-normal-tint)' : 'var(--load-critical-tint)';
    issueMsg.style.color = json.success ? 'var(--load-normal)' : 'var(--load-critical)';
    issueMsg.innerText = json.message;

    if (json.success) {
        issueForm.reset();
        loadIssueHistory();
    }
});

async function loadIssueHistory() {
    const res = await fetch('php/get_issue_reports.php', { cache: 'no-store' });
    const json = await res.json();

    if (!json.success) return;

    issueHistory.innerHTML = json.reports.map(r => `
        <tr>
            <td><strong>${r.reference}</strong></td>
            <td>${r.issue_type}</td>
            <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${r.description}</td>
            <td><span class="status-pill status-${r.status}">${r.status.replace('_', ' ')}</span></td>
            <td>${r.created_at}</td>
        </tr>
    `).join('') || '<tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:20px">No issues reported yet.</td></tr>';
}

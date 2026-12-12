const images = document.querySelector('[data-images]');
images?.addEventListener('change', () => {
    const invalid = images.files.length > 4 || [...images.files].some(file => file.size > 1024 * 1024);
    images.setCustomValidity(invalid ? 'Chọn tối đa 4 ảnh, mỗi ảnh không quá 1 MB.' : '');
    if (invalid) images.reportValidity();
});

const thread = document.querySelector('[data-thread]');
const form = document.querySelector('[data-message]');
let loading = false;
async function refreshMessages() {
    if (!thread || loading) return;
    loading = true;
    try {
        const url = new URL(thread.dataset.thread);
        url.searchParams.set('after', thread.dataset.last);
        const response = await fetch(url, {headers: {Accept: 'application/json'}});
        if (!response.ok) return;
        const {messages} = await response.json();
        for (const message of messages) {
            const row = document.createElement('p');
            row.className = 'message';
            const author = document.createElement('strong');
            author.textContent = message.name;
            row.append(author, ' · ' + message.body);
            thread.append(row);
            thread.dataset.last = message.id;
        }
    } finally {
        loading = false;
    }
}
if (thread) setInterval(() => refreshMessages().catch(() => {}), 5000);
form?.addEventListener('submit', async event => {
    event.preventDefault();
    const button = form.querySelector('button');
    const status = form.querySelector('[data-error]');
    button.disabled = true;
    status.textContent = '';
    try {
        const response = await fetch(form.action, {
            method: 'POST', body: new FormData(form), headers: {Accept: 'application/json'},
        });
        if (!response.ok) {
            status.textContent = 'Không gửi được. Hãy kiểm tra trạng thái giao dịch.';
            return;
        }
        form.reset();
        status.textContent = 'Đã gửi tin nhắn.';
        await refreshMessages();
    } catch {
        status.textContent = 'Không kết nối được máy chủ. Kiểm tra cuộc trò chuyện trước khi gửi lại.';
    } finally {
        button.disabled = false;
    }
});

const chart = document.querySelector('[data-chart]');
if (chart && window.Chart) {
    const entries = [...document.querySelectorAll('[data-stat]')];
    new Chart(chart, {
        type: 'bar',
        data: {
            labels: entries.map(entry => entry.dataset.stat),
            datasets: [{label: 'Số tin', data: entries.map(entry => Number(entry.value)), backgroundColor: '#176344'}],
        },
        options: {indexAxis: 'y', scales: {x: {ticks: {precision: 0}}}},
    });
    chart.hidden = false;
}

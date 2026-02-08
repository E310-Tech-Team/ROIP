import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

const OFFLINE_QUEUE_KEY = 'lbhub_outreach_queue_v1';
const MAX_SYNC_RETRIES = 5;
const makeId = () => (crypto?.randomUUID ? crypto.randomUUID() : `${Date.now()}-${Math.random().toString(16).slice(2)}`);

const readQueue = () => {
    try {
        const raw = localStorage.getItem(OFFLINE_QUEUE_KEY);
        const parsed = raw ? JSON.parse(raw) : [];
        return Array.isArray(parsed) ? parsed : [];
    } catch {
        return [];
    }
};

const writeQueue = (queue) => {
    localStorage.setItem(OFFLINE_QUEUE_KEY, JSON.stringify(queue));
};

const parseAnswerField = (payloadAnswers, key, value) => {
    const rangeMatch = key.match(/^answers\[(.+?)\]\[(start|end)\]$/);
    if (rangeMatch) {
        const label = rangeMatch[1];
        const part = rangeMatch[2];
        payloadAnswers[label] = payloadAnswers[label] || {};
        payloadAnswers[label][part] = value;
        return;
    }

    const flatMatch = key.match(/^answers\[(.+)\]$/);
    if (flatMatch) {
        const label = flatMatch[1];
        payloadAnswers[label] = value;
    }
};

const buildOfflinePayload = (form) => {
    const formData = new FormData(form);
    const answers = {};
    let hasFileInput = false;

    for (const [key, value] of formData.entries()) {
        if (!(typeof value === 'string')) {
            if (value instanceof File && value.size > 0) {
                hasFileInput = true;
            }
            continue;
        }

        if (key.startsWith('answers[')) {
            parseAnswerField(answers, key, value);
        }
    }

    if (hasFileInput) {
        return { error: 'File uploads cannot be queued offline yet. Please reconnect and submit again.' };
    }

    const locationId = formData.get('location_id');
    const newLocationName = (formData.get('new_location_name') || '').toString().trim();
    const attendance = Number.parseInt((formData.get('attendance') || '0').toString(), 10);
    const soulsSaved = Number.parseInt((formData.get('souls_saved') || '0').toString(), 10);
    const rededicationsRaw = (formData.get('rededications') || '').toString().trim();
    const rededications = rededicationsRaw === '' ? 0 : Number.parseInt(rededicationsRaw, 10);

    if (!newLocationName && (!locationId || locationId === '__new__')) {
        return { error: 'Select a location or add a new location before saving offline.' };
    }

    if (!Number.isInteger(attendance) || attendance < 0 || !Number.isInteger(soulsSaved) || soulsSaved < 0) {
        return { error: 'Attendance and Souls Saved must be valid numbers.' };
    }

    if (!Number.isInteger(rededications) || rededications < 0) {
        return { error: 'Rededications must be a valid number.' };
    }

    const payload = {
        initiative_id: Number.parseInt(form.dataset.initiativeId || '0', 10),
        location_id: newLocationName ? null : Number.parseInt(locationId, 10),
        new_location_name: newLocationName || null,
        new_location_type: (formData.get('new_location_type') || '').toString().trim() || null,
        new_location_address: (formData.get('new_location_address') || '').toString().trim() || null,
        attendance,
        souls_saved: soulsSaved,
        rededications,
        notes: (formData.get('notes') || '').toString().trim() || null,
        answers,
    };

    if (!Number.isInteger(payload.initiative_id) || payload.initiative_id <= 0) {
        return { error: 'Unable to identify initiative for offline queue.' };
    }

    return { payload };
};

const setStatusMessage = (message, type = 'info') => {
    const el = document.getElementById('offline-sync-status');
    if (!el) {
        return;
    }

    el.classList.remove('hidden', 'bg-blue-50', 'text-blue-800', 'border-blue-200', 'bg-green-50', 'text-green-800', 'border-green-200', 'bg-red-50', 'text-red-800', 'border-red-200', 'bg-yellow-50', 'text-yellow-800', 'border-yellow-200');

    if (type === 'success') {
        el.classList.add('bg-green-50', 'text-green-800', 'border-green-200');
    } else if (type === 'error') {
        el.classList.add('bg-red-50', 'text-red-800', 'border-red-200');
    } else if (type === 'warn') {
        el.classList.add('bg-yellow-50', 'text-yellow-800', 'border-yellow-200');
    } else {
        el.classList.add('bg-blue-50', 'text-blue-800', 'border-blue-200');
    }

    el.textContent = message;
};

const submitQueuedItem = async (item) => {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const response = await fetch(item.syncUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': token,
        },
        body: JSON.stringify(item.payload),
    });

    if (response.ok) {
        return { ok: true };
    }

    if (response.status === 422) {
        return { ok: false, permanent: true };
    }

    if (response.status === 401 || response.status === 419) {
        return { ok: false, auth: true };
    }

    return { ok: false };
};

const syncOutreachQueue = async () => {
    if (!navigator.onLine) {
        return;
    }

    const queue = readQueue();
    if (queue.length === 0) {
        return;
    }

    const remaining = [];
    let syncedCount = 0;
    let failedCount = 0;

    for (const item of queue) {
        const result = await submitQueuedItem(item);
        if (result.ok) {
            syncedCount += 1;
            continue;
        }

        if (result.permanent) {
            failedCount += 1;
            continue;
        }

        if (result.auth) {
            remaining.push(item);
            setStatusMessage('Offline records are waiting. Please log in again to continue sync.', 'warn');
            break;
        }

        const retries = (item.retries || 0) + 1;
        if (retries <= MAX_SYNC_RETRIES) {
            remaining.push({ ...item, retries });
        } else {
            failedCount += 1;
        }
    }

    writeQueue(remaining);

    if (syncedCount > 0) {
        setStatusMessage(`${syncedCount} offline outreach record(s) synced successfully.`, 'success');
    }

    if (failedCount > 0) {
        setStatusMessage(`${failedCount} queued record(s) could not be synced and were removed.`, 'warn');
    }
};

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.dataset.offlineOutreach !== 'true') {
        return;
    }

    if (navigator.onLine) {
        return;
    }

    event.preventDefault();

    const { payload, error } = buildOfflinePayload(form);
    if (error) {
        setStatusMessage(error, 'error');
        return;
    }

    const queue = readQueue();
    queue.push({
        id: makeId(),
        createdAt: new Date().toISOString(),
        retries: 0,
        syncUrl: form.dataset.offlineSyncUrl,
        payload,
    });
    writeQueue(queue);

    setStatusMessage('You are offline. Outreach report saved locally and will sync automatically when you reconnect.', 'success');
    form.reset();
});

window.addEventListener('online', () => {
    setStatusMessage('Connection restored. Syncing offline records...', 'info');
    syncOutreachQueue();
});

window.addEventListener('load', () => {
    if (navigator.onLine) {
        syncOutreachQueue();
    } else if (readQueue().length > 0) {
        setStatusMessage('You are offline. Pending outreach records will sync when online.', 'warn');
    }
});

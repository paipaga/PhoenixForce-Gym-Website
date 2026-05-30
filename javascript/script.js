/*---------------Utilities---------------*/

const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

let warningTimer = null;
function showWarning(message) {
    const existing = document.querySelector('.warning');
    if (existing) existing.remove();
    clearTimeout(warningTimer);
    const warning = document.createElement('p');
    warning.className = 'warning';
    warning.textContent = message;
    document.body.appendChild(warning);
    warningTimer = setTimeout(() => warning.remove(), 5000);
}

function createPopup(popupEl, { cancelSel, confirmSel, onClose, onConfirm } = {}) {
    const open = () => popupEl.classList.add('open');
    const close = () => { popupEl.classList.remove('open'); onClose?.(); };

    popupEl.querySelector(cancelSel)?.addEventListener('click', close);
    popupEl.addEventListener('click', e => { if (e.target === popupEl) close(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });

    if (confirmSel && onConfirm) {
        popupEl.querySelector(confirmSel)?.addEventListener('click', () => onConfirm(close));
    }

    return { open, close };
}

function setupImagePreview(input, container, { onLoad, mode = 'avatar' } = {}) {
    input.addEventListener('change', function () {
        const file = this.files[0];
        if (!file) return;
        if (!file.type.startsWith('image/')) {
            if (mode === 'avatar') { showWarning('Please select an image file.'); this.value = ''; }
            return;
        }
        const reader = new FileReader();
        reader.onload = e => {
            const src = e.target.result;
            container.style.backgroundImage = `url(${src})`;
            if (mode === 'avatar') {
                container.style.backgroundSize = 'cover';
                container.style.backgroundPosition = 'center';
                container.querySelectorAll('.placeholder, .hint').forEach(el => el.style.display = 'none');
            } else {
                container.classList.add('has-preview');
            }
            onLoad?.(src);
        };
        reader.readAsDataURL(file);
    });
}

/*---------------AJAX Utilities---------------*/

function awaitConfirm(popup) {
    return new Promise(resolve => {
        let settled = false;

        const done = val => { if (!settled) { 
            settled = true; 
            resolve(val); 
        } };

        const { open } = createPopup(popup, {
            cancelSel: '#cancel',
            confirmSel: '#confirm',
            onClose: () => done(false),
            onConfirm: close => { done(true); close(); },
        });
        open();
    });
}

async function sendAjax(form, onSuccess) {
    const popupSel = form.dataset.popup;
    if (popupSel) {
        const popup = document.querySelector(popupSel);
        if (popup && !await awaitConfirm(popup)) return;
    }
    const data = await reallySendAjax(form.action, new FormData(form));
    if (data) onSuccess?.(data);
}

async function reallySendAjax(url, formData) {
    try {
        const res = await fetch(url, { method: 'POST', body: formData });
        const data = await res.json();

        if (res.status === 401 && data?.error !== 'invalid_credentials') {
            window.location.href = 'login.php';
            return null;
        }

        if (!data.success) { 
            showWarning(data.message ?? 'Something went wrong. Please try again.'); 
            return null; 
        }

        return data;

    } catch {
        showWarning('Something went wrong. Please try again.');
        return null;
    }
}

async function fetchAndReplace(url, targetEl, onReplaced) {
    try {
        const res = await fetch(url, { 
            headers: { 
                'Accept': 'text/html' 
            } 
        });

        if (res.status === 401) {
            window.location.href = 'login.php';
            return;
        }

        if (!res.ok) {
            showWarning('Failed to refresh content.');
            return;
        }

        const html = await res.text();
        targetEl.outerHTML = html;
        onReplaced?.();

    } catch {
        showWarning('Failed to refresh content.');
    }
}

/*---------------Global UI---------------*/

document.addEventListener('click', e => {
    const btn = e.target.closest('[data-hamburguer]');
    if (!btn) return;
    const target = btn.nextElementSibling;
    if (!target) return;
    target.classList.toggle('open');
    btn.classList.toggle('open');
});

document.addEventListener('click', e => {
    const btn = e.target.closest('.toggle-password');
    if (!btn) return;
    const input = btn.closest('.password-wrapper').querySelector('input');
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    btn.querySelector('.eye-icon').style.display = isHidden ? 'none' : '';
    btn.querySelector('.eye-off-icon').style.display = isHidden ? '' : 'none';
});

document.addEventListener('submit', e => {
    if (!e.target.querySelector('.logout')) return;
    e.preventDefault();
    const form = e.target;
    fetch(form.action, { method: 'POST', body: new FormData(form) })
        .then(res => res.json())
        .then(data => {
            if (data.success) window.location.href = data.redirect ?? 'main.php';
            else showWarning('Failed to log out. Please try again.');
        })
        .catch(() => showWarning('Failed to log out. Please try again.'));
});

/*---------------Main Page---------------*/

function initZoneSlider() {
    const container = document.querySelector('.training-zones .card-grid');
    const prevBtn = document.querySelector('.slider-btn.prev');
    const nextBtn = document.querySelector('.slider-btn.next');
    if (!container || !prevBtn || !nextBtn) return;

    const getScrollAmount = () => {
        const card = container.querySelector('.class-card');
        const gap = parseFloat(getComputedStyle(container).gap) || 24;
        return (card ? card.offsetWidth : 0) + gap;
    };

    nextBtn.addEventListener('click', () => container.scrollBy({ left: getScrollAmount(), behavior: 'smooth' }));
    prevBtn.addEventListener('click', () => container.scrollBy({ left: -getScrollAmount(), behavior: 'smooth' }));
}

function initRoomSlideshow() {
    const slides = document.querySelectorAll('.gym-room ul li');
    if (!slides.length) return;

    let current = 0;
    slides[0].classList.add('active');
    setInterval(() => {
        slides[current].classList.remove('active');
        current = (current + 1) % slides.length;
        slides[current].classList.add('active');
    }, 5000);
}

initZoneSlider();
initRoomSlideshow();

/*---------------Main Page Admin Zones---------------*/

function initZoneCard(card) {
    card.querySelector('.edit-btn')?.addEventListener('click', () => {
        const kebab = card.querySelector('.kebab');
        kebab.querySelector('.toggle').classList.remove('open');
        kebab.querySelector('.menu').classList.remove('open');
        card.classList.add('editing');
    });

    card.querySelector('.delete-btn')?.addEventListener('click', () => {
        const kebab = card.querySelector('.kebab');
        kebab.querySelector('.toggle').classList.remove('open');
        kebab.querySelector('.menu').classList.remove('open');
        const deleteForm = document.querySelector('#zone-delete-form');
        deleteForm.querySelector('[name="id"]').value = card.dataset.id;
        sendAjax(deleteForm, () => card.remove());
    });

    card.querySelector('.cancel-btn')?.addEventListener('click', () => {
        card.classList.remove('editing');
    });

    const editForm = card.querySelector('.edit:not(.create)');
    if (!editForm) return;

    const fileInput = editForm.querySelector('[name="picture"]');
    const thumbLabel = editForm.querySelector('.picture label');
    if (fileInput && thumbLabel) {
        setupImagePreview(fileInput, thumbLabel, { mode: 'equipment' });
    }

    editForm.addEventListener('submit', function (e) {
        e.preventDefault();
        const id = card.dataset.id;
        sendAjax(this, () => {
            fetchAndReplace(
                '../api/api_zone.php?id=' + encodeURIComponent(id),
                card,
                () => {
                    const newCard = document.querySelector('.training-zones .class-card[data-id="' + id + '"]');
                    if (newCard) initZoneCard(newCard);
                }
            );
        });
    });
}

function initAddZoneCard(addCard) {
    addCard.querySelector('.add-placeholder').addEventListener('click', () => {
        addCard.classList.add('editing');
    });

    const createForm = addCard.querySelector('.create');
    const fileInput = createForm.querySelector('[name="picture"]');
    const thumbLabel = createForm.querySelector('.picture label');

    const resetForm = () => {
        createForm.reset();
        if (thumbLabel) {
            thumbLabel.style.backgroundImage = '';
            thumbLabel.classList.remove('has-preview');
        }
    };

    addCard.querySelector('.cancel-btn').addEventListener('click', () => {
        addCard.classList.remove('editing');
        resetForm();
    });

    if (fileInput && thumbLabel) {
        setupImagePreview(fileInput, thumbLabel, { mode: 'equipment' });
    }

    createForm.addEventListener('submit', function (e) {
        e.preventDefault();
        sendAjax(this, data => {
            const placeholder = document.createElement('div');
            addCard.parentNode.insertBefore(placeholder, addCard);
            addCard.classList.remove('editing');
            resetForm();
            fetchAndReplace(
                '../api/api_zone.php?id=' + encodeURIComponent(data.id),
                placeholder,
                () => {
                    const newCard = document.querySelector('.training-zones .class-card[data-id="' + data.id + '"]');
                    if (newCard) initZoneCard(newCard);
                }
            );
        });
    });
}

function initZones() {
    document.querySelectorAll('.training-zones .class-card:not(.add-zone-card)').forEach(initZoneCard);
    document.querySelectorAll('.add-zone-card').forEach(initAddZoneCard);
}

initZones();

/*---------------Classes Page---------------*/

function initClassesFilter() {
    const form = document.querySelector('#filter-body');
    if (!form) return;

    form.addEventListener('change', function () {
        const params = new URLSearchParams(new FormData(this));
        history.replaceState(null, '', '?' + params.toString());
        fetchAndReplace('../api/api_classes.php?' + params.toString(), document.querySelector('#classes-grid'));
    });
}

initClassesFilter();

/*---------------Login Page---------------*/

function initLoginForm() {
    const form = document.querySelector('form.login');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        sendAjax(this, data => { 
            window.location.href = data.redirect ?? 'main.php'; 
        });
    });
}

initLoginForm();

/*---------------Register Page---------------*/

function initRegisterPage() {
    const profilePic = document.querySelector('#profilepic');
    if (profilePic && !document.querySelector('#edit-toggle')) {
        setupImagePreview(profilePic, document.querySelector('form .avatar label'));
    }

    const form = document.querySelector('form.register');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const username = this.querySelector('[name="username"]').value;
        const password = this.querySelector('[name="password"]').value;

        sendAjax(this, data => {
            if (data.redirect) { 
                window.location.href = data.redirect; 
                return; 
            }

            const loginData = new FormData();
            loginData.append('csrf', getCsrfToken());
            loginData.append('username', username);
            loginData.append('password', password);
            reallySendAjax('../api/api_auth.php', loginData).then(d => {
                if (d) window.location.href = d.redirect ?? 'main.php';
            });
        });
    });
}

initRegisterPage();

/*---------------Profile Page---------------*/

function initProfile() {
    const deleteForm = document.querySelector('#delete-form');
    const deleteUserId = deleteForm?.querySelector('[name="user_id"]')?.value;
    if (deleteForm && deleteUserId) {
        document.querySelector('#delete-toggle')?.addEventListener('click', e => {
            e.preventDefault();
            sendAjax(deleteForm, () =>
                fetchAndReplace('../api/api_user.php?user_id=' + encodeURIComponent(deleteUserId), document.querySelector('main'), initProfile)
            );
        });
    }

    const editToggle = document.querySelector('#edit-toggle');
    if (!editToggle) return;

    const profileInfo = document.querySelector('.profile .info-box');
    const profileEdit = document.querySelector('.profile .edit');
    const profileImg = profileInfo.querySelector('img');
    const avatarLabel = profileEdit.querySelector('.avatar label');
    const profilePic = document.querySelector('#profilepic');
    const editToggleLabel = editToggle.querySelector('span');
    const profileContainer = profileEdit.closest('.profile');
    let originalSrc = profileImg.src;

    editToggle.addEventListener('click', () => {
        const isEditing = profileContainer.classList.toggle('editing');
        if (isEditing) {
            editToggleLabel.textContent = 'Cancel';
        } else {
            profileImg.src = originalSrc;
            avatarLabel.style.backgroundImage = '';
            avatarLabel.querySelector('.placeholder').style.display = '';
            profilePic.value = '';
            editToggleLabel.textContent = 'Edit Profile';
        }
    });

    let avatarPreviewUrl = null;
    if (profilePic) {
        setupImagePreview(profilePic, avatarLabel, { onLoad: src => { avatarPreviewUrl = src; } });
    }

    const isTrainerCheckbox = profileEdit.querySelector('#isTrainer');
    if (isTrainerCheckbox) {
        const trainerFields = profileEdit.querySelector('#trainer-fields');
        isTrainerCheckbox.addEventListener('change', () => {
            trainerFields.style.display = isTrainerCheckbox.checked ? '' : 'none';
        });
    }

    const profileForm = profileEdit.querySelector('form');
    const userId = profileForm.querySelector('[name="user_id"]').value;
    const sessionUserId = document.querySelector('.account-card')?.dataset.userId ?? '';

    profileForm.addEventListener('submit', function (e) {
        e.preventDefault();
        sendAjax(this, () => {
            fetchAndReplace('../api/api_user.php?user_id=' + encodeURIComponent(userId), document.querySelector('main'), () => {
                if (avatarPreviewUrl) {
                    document.querySelector('.profile .info-box img')?.setAttribute('src', avatarPreviewUrl);
                    if (userId === sessionUserId) {
                        const headerAvatar = document.querySelector('.account-card img');
                        if (headerAvatar) headerAvatar.src = avatarPreviewUrl;
                    }
                }
                initProfile();
            });
        });
    });

}

initProfile();

/*---------------Create Class Page---------------*/

function initCreateClass() {
    const classPic = document.querySelector('#classpic');
    if (classPic) {
        setupImagePreview(classPic, document.querySelector('.create-class .thumb label'));
    }

    const addScheduleBtn = document.querySelector('#add-schedule');
    if (addScheduleBtn) {
        const scheduleList = document.querySelector('.create-class .schedule .list');
        const weekdayOptions = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday']
            .map(d => `<option value="${d}">${d[0].toUpperCase() + d.slice(1)}</option>`).join('');

        const reindexSchedule = () => {
            Array.from(scheduleList.children).forEach((entry, i) => {
                entry.querySelector('select').name = `schedules[${i}][weekday]`;
                entry.querySelector('input[type="time"]').name = `schedules[${i}][start_time]`;
            });
            scheduleList.querySelectorAll('.remove-schedule').forEach(btn => {
                btn.disabled = scheduleList.children.length === 1;
            });
        };

        addScheduleBtn.addEventListener('click', () => {
            const entry = document.createElement('div');
            entry.className = 'entry';
            entry.innerHTML = `
                <select required>${weekdayOptions}</select>
                <input type="time" value="09:00" required>
                <button type="button" class="btn secondary remove-schedule">✕</button>
            `;
            scheduleList.appendChild(entry);
            reindexSchedule();
        });

        scheduleList.addEventListener('click', e => {
            if (e.target.classList.contains('remove-schedule')) {
                e.target.closest('.entry').remove();
                reindexSchedule();
            }
        });
    }

    const form = document.querySelector('.create-class');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        const entries = Array.from(document.querySelectorAll('.create-class .schedule .list .entry'));
        const seen = new Set();
        for (const entry of entries) {
            const key = `${entry.querySelector('select').value}|${entry.querySelector('input[type="time"]').value}`;
            if (seen.has(key)) {
                showWarning('Two schedule slots cannot have the same day and time.');
                return;
            }
            seen.add(key);
        }

        sendAjax(this, data => {
            window.location.href = 'class.php?class_id=' + data.class_id;
        });
    });
}

initCreateClass();

/*---------------Reviews---------------*/

function reviewsFetch(form) {
    const classId = new FormData(form).get('class_id');
    sendAjax(form, () =>
        fetchAndReplace(
            '../api/api_reviews.php?class_id=' + encodeURIComponent(classId),
            document.querySelector('.reviews')
        )
    );
}

document.addEventListener('submit', e => {
    const form = e.target.closest('.reviews > form, .delete-review-form');
    if (!form) return;
    e.preventDefault();
    reviewsFetch(form);
});

/*---------------Equipment Page---------------*/

function initEquipmentCard(card) {
    card.querySelector('.edit-btn')?.addEventListener('click', () => {
        const kebab = card.querySelector('.kebab');
        kebab.querySelector('.toggle').classList.remove('open');
        kebab.querySelector('.menu').classList.remove('open');
        card.classList.add('editing');
    });

    card.querySelector('.delete-btn')?.addEventListener('click', () => {
        const kebab = card.querySelector('.kebab');
        kebab.querySelector('.toggle').classList.remove('open');
        kebab.querySelector('.menu').classList.remove('open');
        const deleteForm = document.querySelector('#delete-form');
        deleteForm.querySelector('[name="id"]').value = card.dataset.id;
        sendAjax(deleteForm, () => card.remove());
    });

    card.querySelector('.cancel-btn')?.addEventListener('click', () => {
        card.classList.remove('editing');
    });

    const editForm = card.querySelector('.edit:not(.create)');
    if (!editForm) return;

    const fileInput = editForm.querySelector('[name="picture"]');
    const thumbLabel = editForm.querySelector('.picture label');
    if (fileInput && thumbLabel) {
        setupImagePreview(fileInput, thumbLabel, { mode: 'equipment' });
    }

    editForm.addEventListener('submit', function (e) {
        e.preventDefault();
        const id = card.dataset.id;
        sendAjax(this, () => {
            fetchAndReplace(
                '../api/api_equipment.php?id=' + encodeURIComponent(id),
                card,
                () => {
                    const newCard = document.querySelector('.class-card[data-id="' + id + '"]');
                    if (newCard) initEquipmentCard(newCard);
                }
            );
        });
    });
}

function initAddEquipmentCard(addCard) {
    addCard.querySelector('.add-placeholder').addEventListener('click', () => {
        addCard.classList.add('editing');
    });

    const createForm = addCard.querySelector('.create');
    const fileInput = createForm.querySelector('[name="picture"]');
    const thumbLabel = createForm.querySelector('.picture label');

    const resetForm = () => {
        createForm.reset();
        if (thumbLabel) {
            thumbLabel.style.backgroundImage = '';
            thumbLabel.classList.remove('has-preview');
        }
    };

    addCard.querySelector('.cancel-btn').addEventListener('click', () => {
        addCard.classList.remove('editing');
        resetForm();
    });

    if (fileInput && thumbLabel) {
        setupImagePreview(fileInput, thumbLabel, { mode: 'equipment' });
    }

    createForm.addEventListener('submit', function (e) {
        e.preventDefault();
        sendAjax(this, data => {
            const placeholder = document.createElement('div');
            addCard.parentNode.insertBefore(placeholder, addCard);
            addCard.classList.remove('editing');
            resetForm();
            fetchAndReplace(
                '../api/api_equipment.php?id=' + encodeURIComponent(data.id),
                placeholder,
                () => {
                    const newCard = document.querySelector('.class-card[data-id="' + data.id + '"]');
                    if (newCard) initEquipmentCard(newCard);
                }
            );
        });
    });
}

function initEquipmentPage() {
    document.querySelectorAll('.equipment .class-card:not(.add-equipment-card)').forEach(initEquipmentCard);
    document.querySelectorAll('.add-equipment-card').forEach(initAddEquipmentCard);
}

initEquipmentPage();

/*---------------Class Page---------------*/

function initClassDelete() {
    const deleteForm = document.querySelector('#delete-form');
    if (!deleteForm?.querySelector('[name="class_id"]')) return;

    document.querySelector('#delete-toggle')?.addEventListener('click', () => {
        sendAjax(deleteForm, data => {
            window.location.href = data.redirect ?? 'classes.php';
        });
    });
}

initClassDelete();

function refreshSlot(instanceId, lesson) {
    const detailsOpen = lesson.querySelector('details')?.open ?? false;
    const parent = lesson.parentElement;
    const index = Array.from(parent.children).indexOf(lesson);
    fetchAndReplace(
        '../api/api_enrollment.php?instance_id=' + encodeURIComponent(instanceId),
        lesson,
        () => {
            if (detailsOpen) parent.children[index]?.querySelector('details')?.setAttribute('open', '');
        }
    );
}

function initEnrollForm() {
    document.addEventListener('submit', e => {
        const form = e.target.closest('.enroll-form');
        if (!form) return;
        e.preventDefault();

        const lesson = form.closest('.lesson');
        const instanceId = form.querySelector('[name="instance_id"]').value;

        sendAjax(form, () => refreshSlot(instanceId, lesson));
    });
}

initEnrollForm();

/*---------------Attendee Panels---------------*/

function closeAllAttendeePanels() {
    document.querySelectorAll('.attendees .attendee-card .toggle.open').forEach(t => {
        t.classList.remove('open');
        t.closest('.attendee-card')?.querySelector('.menu')?.classList.remove('open');
    });
    document.querySelectorAll('.attendees .add [data-add-toggle].open').forEach(b => {
        b.classList.remove('open');
        b.nextElementSibling?.classList.remove('open');
    });
}

function initAttendeePanels() {
    document.addEventListener('click', e => {
        const attendeeBtn = e.target.closest('.attendees .attendee-card .toggle');
        const addBtn = e.target.closest('[data-add-toggle]');
        const insideMenu = e.target.closest('.attendees .attendee-card .menu');

        if (insideMenu) return;

        if (attendeeBtn) {
            const wrap = attendeeBtn.closest('.attendee-card');
            const menu = wrap?.querySelector('.menu');
            if (!menu) return;
            const isOpen = attendeeBtn.classList.contains('open');
            closeAllAttendeePanels();
            if (!isOpen) {
                attendeeBtn.classList.add('open');
                menu.classList.add('open');
            }
            return;
        }

        if (addBtn) {
            const panel = addBtn.closest('.add')?.querySelector('.menu');
            if (!panel) return;
            const wasOpen = addBtn.classList.contains('open');
            closeAllAttendeePanels();
            if (!wasOpen) {
                addBtn.classList.add('open');
                panel.classList.add('open');
                openAddPanel(addBtn, panel);
            }
            return;
        }

        closeAllAttendeePanels();
    });

    document.addEventListener('click', e => {
        const btn = e.target.closest('[data-remove-enrollment]');
        if (!btn) return;
        const instanceId = btn.dataset.instanceId;
        const fd = new FormData();
        fd.append('csrf', getCsrfToken());
        fd.append('_method', 'DELETE');
        fd.append('user_id', btn.dataset.userId);
        fd.append('instance_id', instanceId);
        adminEnrollAction(fd, instanceId, btn.closest('.lesson'));
    });
}

initAttendeePanels();

function openAddPanel(btn, panel) {
    const allUsers = JSON.parse(btn.dataset.users || '[]');
    const select = panel.querySelector('.select');
    const confirmBtn = panel.querySelector('.confirm');

    select.innerHTML = '<option value="" disabled selected>Select user...</option>';
    allUsers.forEach(u => {
        const opt = document.createElement('option');
        opt.value = u.id;
        opt.textContent = u.name;
        select.appendChild(opt);
    });
    select.value = '';

    const fresh = confirmBtn.cloneNode(true);
    confirmBtn.replaceWith(fresh);
    fresh.addEventListener('click', () => {
        const userId = select.value;
        if (!userId) return;
        const user = allUsers.find(u => u.id === userId);
        if (user) adminEnrollUser(btn, user);
    });
}

function adminEnrollAction(fd, instanceId, lesson) {
    reallySendAjax('../api/api_enrollment.php', fd).then(data => {
        if (!data) return;
        closeAllAttendeePanels();
        refreshSlot(instanceId, lesson);
    });
}

function adminEnrollUser(addBtn, user) {
    const instanceId = addBtn.dataset.instanceId;
    const fd = new FormData();
    fd.append('csrf', getCsrfToken());
    fd.append('_method', 'POST');
    fd.append('user_id', user.id);
    fd.append('instance_id', instanceId);
    adminEnrollAction(fd, instanceId, addBtn.closest('.lesson'));
}

/*---------------Messages---------------*/

function initMessages() {
    const messagesSection = document.querySelector('.messages');
    if (!messagesSection) return;

    const form = messagesSection.querySelector('.message-form');

    const reloadMessages = (withId) => {
        const params = new URLSearchParams(location.search);
        params.set('with', withId);
        fetchAndReplace('../api/api_messages.php?' + params.toString(), messagesSection, initMessages);
    };

    messagesSection.querySelectorAll('.conversation-delete').forEach(btn => {
        btn.addEventListener('click', function () {
            const fd = new FormData();
            fd.append('csrf', this.dataset.csrf);
            fd.append('_method', 'PUT');
            fd.append('partner_id', this.dataset.partnerId);

            reallySendAjax('../api/api_messages.php', fd).then(data => {
                if (!data) return;
                const wrapper = this.closest('.conversation-wrapper');
                const wasActive = wrapper.classList.contains('active');
                wrapper.remove();

                if (!wasActive) return;

                const nextItem = messagesSection.querySelector('.conversation-item');
                if (nextItem) {
                    const url = new URL(nextItem.href);
                    history.replaceState(null, '', url.pathname + url.search);
                    reloadMessages(url.searchParams.get('with'));
                } else {
                    messagesSection.querySelector('.thread')?.remove();
                    messagesSection.querySelector('.message-form')?.remove();
                    messagesSection.querySelector('.conversations')?.remove();
                    if (!messagesSection.querySelector('.no-messages')) {
                        const p = document.createElement('p');
                        p.className = 'no-messages';
                        p.textContent = 'No messages yet.';
                        messagesSection.appendChild(p);
                    }
                }
            });
        });
    });

    messagesSection.querySelectorAll('.conversation-item').forEach(pill => {
        pill.addEventListener('click', function (e) {
            e.preventDefault();
            const url = new URL(this.href);
            history.replaceState(null, '', url.pathname + url.search);
            reloadMessages(url.searchParams.get('with'));
        });
    });

    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        const textarea = form.querySelector('textarea[name="content"]');
        if (!textarea.value.trim()) return;

        const receiverId = form.querySelector('[name="receiver_id"]').value;
        sendAjax(this, () => reloadMessages(receiverId));
    });

    const thread = messagesSection.querySelector('.thread');
    if (thread) thread.scrollTop = thread.scrollHeight;
}

initMessages();

/*---------------Class History Toggle---------------*/

function initClassHistoryToggle() {
    const classMain = document.querySelector('main.class');
    if (!classMain) return;

    const backToList = classMain.querySelector(':scope > .return-btn');
    const description = classMain.querySelector('.description');
    const historyEl = classMain.querySelector('.history');
    const showBtn = description?.querySelector('.history-link');
    if (!showBtn || !historyEl || !backToList) return;

    let inHistoryView = false;

    backToList.addEventListener('click', e => {
        if (!inHistoryView) return;
        e.preventDefault();
        inHistoryView = false;
        historyEl.hidden = true;
        description.classList.remove('collapsed');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    showBtn.addEventListener('click', () => {
        inHistoryView = true;
        description.classList.add('collapsed');
        historyEl.hidden = false;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
}

initClassHistoryToggle();

/*---------------Category Management---------------*/

function initCategoryManagement() {
    document.querySelectorAll('.category-edit-toggle').forEach(btn => {
        btn.addEventListener('click', () => {
            const fieldset = btn.closest('fieldset');
            const isEditing = fieldset.classList.toggle('category-editing');
            btn.classList.toggle('active', isEditing);
            btn.querySelector('i').className = isEditing ? 'ti ti-x' : 'ti ti-pencil';
            btn.querySelector('span').textContent = isEditing ? 'Done' : 'Edit';
        });
    });

    document.addEventListener('click', async e => {
        const btn = e.target.closest('.category-delete');
        if (!btn) return;
        e.preventDefault();
        e.stopPropagation();

        const categoryName = btn.dataset.category;
        const fd = new FormData();
        fd.append('csrf', getCsrfToken());
        fd.append('_method', 'DELETE');
        fd.append('name', categoryName);

        const data = await reallySendAjax('../api/api_category.php', fd);
        if (!data) return;

        document.querySelectorAll(`.category-delete[data-category="${CSS.escape(categoryName)}"]`).forEach(b => {
            b.closest('label')?.remove();
        });
    });

    document.querySelectorAll('.add-cat-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
            const addDiv = btn.closest('.add-category');
            const input = addDiv.querySelector('.new-cat-name');
            const name = input.value.trim().toLowerCase();
            if (!name) return;

            const fd = new FormData();
            fd.append('csrf', getCsrfToken());
            fd.append('_method', 'POST');
            fd.append('name', name);

            const data = await reallySendAjax('../api/api_category.php', fd);
            if (!data) return;

            input.value = '';

            document.querySelectorAll('.category-checkboxes').forEach(container => {
                const inputName = container.dataset.inputName;
                const label = document.createElement('label');
                label.innerHTML = `
                    <input type="checkbox" name="${inputName}" value="${data.name}" checked>
                    ${data.name.charAt(0).toUpperCase() + data.name.slice(1)}
                    <button type="button" class="category-delete" data-category="${data.name}" title="Delete category">&times;</button>
                `;
                container.appendChild(label);
            });
        });
    });
}

initCategoryManagement();


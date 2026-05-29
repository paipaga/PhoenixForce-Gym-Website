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

async function fetchHtml(url) {
    const r = await fetch(url);
    if (r.status === 401) { window.location.href = 'login.php'; return null; }
    if (!r.ok) throw new Error(r.status);
    return r.text();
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

/*---------------Shared Error Messages---------------*/

const USER_FORM_ERRORS = {
    invalid_username: 'Username can only contain lowercase letters, numbers, and underscores.',
    invalid_password: 'Password cannot contain spaces.',
    invalid_name: 'Name can only contain letters, spaces, hyphens, and apostrophes.',
    invalid_email: 'Please enter a valid email address.',
    invalid_birthday: 'Please enter a valid date of birth.',
    invalid_phone: 'Please enter a valid phone number.',
    username_taken: 'That username is already taken.',
    email_taken: 'That email is already in use by another account.',
    invalid_csrf: 'Session expired. Please refresh the page and try again.',
};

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
    btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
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

/*---------------Classes Page---------------*/

function initClassesFilter() {
    const form = document.querySelector('#filter-body');
    if (!form) return;

    form.addEventListener('change', function () {
        const params = new URLSearchParams(new FormData(this));
        history.replaceState(null, '', '?' + params.toString());

        fetchHtml('../api/api_class_cards.php?' + params.toString())
            .then(html => {
                const grid = document.querySelector('#classes-grid');
                if (html && grid) grid.outerHTML = html;
            })
            .catch(() => showWarning('Failed to load classes.'));
    });
}

initClassesFilter();

/*---------------Login Page---------------*/

function initLoginForm() {
    const form = document.querySelector('form.login');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        fetch(this.action, { method: 'POST', body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.href = data.redirect ?? 'main.php';
                } else {
                    const messages = {
                        invalid_credentials: 'Invalid username or password.',
                        invalid_csrf: USER_FORM_ERRORS.invalid_csrf,
                    };
                    showWarning(messages[data.error] ?? 'Something went wrong. Please try again.');
                }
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
        fetch(this.action, { method: 'POST', body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.href = data.redirect ?? 'main.php';
                } else {
                    showWarning(USER_FORM_ERRORS[data.error] ?? 'Something went wrong. Please try again.');
                }
            });
    });
}

initRegisterPage();

/*---------------Profile Page---------------*/

function initProfile() {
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

    profileForm.addEventListener('submit', function (e) {
        e.preventDefault();
        fetch(this.action, { method: 'POST', body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    fetch('../api/api_user.php?user_id=' + encodeURIComponent(userId))
                        .then(r => { 
                            if (r.status === 401) { 
                                window.location.href = 'login.php'; 
                                return null; 
                            } 
                            return r.json(); 
                        })
                        .then(json => {
                            if (!json || !json.success) return;
                            if (avatarPreviewUrl) {
                                const headerAvatar = document.querySelector('.account-card img');
                                if (headerAvatar) headerAvatar.src = avatarPreviewUrl;
                            }
                            document.querySelector('main').outerHTML = json.data.html;
                            initProfile();
                        })
                        .catch(() => showWarning('Failed to reload profile.'));
                } else {
                    if (data.error === 'unauthorized') { window.location.href = 'main.php'; return; }
                    showWarning(USER_FORM_ERRORS[data.error] ?? 'Something went wrong. Please try again.');
                }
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

        fetch(this.action, { method: 'POST', body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.href = 'class.php?class_id=' + data.class_id;
                } else {
                    const messages = {
                        name_taken: 'A class with that name already exists.',
                        invalid_name: 'Class name can only contain letters, numbers, spaces, and basic punctuation.',
                        invalid_summary: 'Please provide a summary.',
                        invalid_capacity: 'Capacity must be a positive number.',
                        invalid_duration: 'Duration must be a positive number.',
                        invalid_difficulty: 'Please select a valid difficulty level.',
                        unauthorized: 'You do not have permission to do this.',
                        invalid_csrf: 'Session expired. Please refresh the page and try again.',
                        capacity_too_low: `Cannot reduce capacity — ${data.enrolled ?? 'some'} member(s) are already enrolled in a session of this class.`,
                    };
                    showWarning(messages[data.error] ?? 'Something went wrong. Please try again.');
                }
            });
    });
}

initCreateClass();

/*---------------Delete Pop-up---------------*/

function initDeletePopup() {
    const popup = document.querySelector('.delete.popUp, .recover.popUp');
    const toggle = document.querySelector('#delete-toggle') ?? document.querySelector('.popUp-toggle');
    if (!popup || !toggle) return;

    const deleteForm = document.querySelector('#delete-form');

    const { open } = createPopup(popup, {
        cancelSel: '#cancel',
        confirmSel: '#confirm',
        onConfirm: close => {
            fetch(deleteForm.action, { method: 'POST', body: new FormData(deleteForm) })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        if (data.redirect) {
                            window.location.href = data.redirect;
                        } else {
                            const id = document.querySelector('#eq-delete-id')?.value;
                            if (id) document.querySelector(`.class-card[data-id="${id}"]`)?.remove();
                            close();
                        }
                    } else {
                        close();
                        const messages = {
                            trainer_has_classes: 'This trainer still has classes assigned. Remove or reassign their classes before deleting.',
                            cannot_delete_admin: 'Admin accounts cannot be deleted.',
                            not_found: 'The item could not be found.',
                            unauthorized: 'You do not have permission to do this.',
                            invalid_csrf: 'Session expired. Please refresh the page and try again.',
                            db_error: 'A database error occurred. Please try again.',
                        };
                        showWarning(messages[data.error] ?? 'Something went wrong. Please try again.');
                    }
                })
                .catch(() => showWarning('Something went wrong. Please try again.'));
        },
    });

    toggle.addEventListener('click', open);
}

initDeletePopup();

/*---------------Reviews---------------*/

function reviewsFetch(form) {
    const reviews = document.querySelector('.reviews');
    const formData = new FormData(form);
    const classId = formData.get('class_id');

    fetch(form.action, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                fetch('../api/api_class_reviews.php?class_id=' + encodeURIComponent(classId))
                    .then(res => res.json())
                    .then(json => { 
                        if (json.success && reviews) reviews.outerHTML = json.data.html; 
                    })
                    .catch(() => showWarning('Failed to update reviews.'));
            } else {
                const messages = {
                    unauthorized: 'You must be logged in to do this.',
                    invalid_csrf: 'Session expired. Please refresh the page and try again.',
                    invalid_input: 'Please fill in all required fields correctly.',
                    method_not_allowed: 'Invalid request.',
                };
                showWarning(messages[data.error] ?? 'Failed to update reviews.');
            }
        });
}

document.addEventListener('submit', e => {
    const form = e.target.closest('.reviews > form');
    if (!form) return;
    e.preventDefault();
    reviewsFetch(form);
});

function initReviewDeletePopup() {
    const popup = document.querySelector('.delete-review.popUp');
    if (!popup) return;

    let pendingForm = null;

    const { open } = createPopup(popup, {
        cancelSel: '#review-cancel',
        confirmSel: '#review-confirm',
        onClose: () => { pendingForm = null; },
        onConfirm: close => {
            if (!pendingForm) return;
            const form = pendingForm;
            close();
            reviewsFetch(form);
        },
    });

    document.addEventListener('click', e => {
        const btn = e.target.closest('.delete-btn');
        if (!btn) return;
        pendingForm = btn.closest('.delete-review-form');
        open();
    });
}

initReviewDeletePopup();

/*---------------Equipment Page---------------*/

function initEquipmentCard(card) {
    card.querySelector('.eq-edit-btn')?.addEventListener('click', () => {
        const kebab = card.querySelector('.kebab');
        kebab.querySelector('.toggle').classList.remove('open');
        kebab.querySelector('.menu').classList.remove('open');
        card.classList.add('editing');
    });

    card.querySelector('.eq-delete-btn')?.addEventListener('click', () => {
        const kebab = card.querySelector('.kebab');
        kebab.querySelector('.toggle').classList.remove('open');
        kebab.querySelector('.menu').classList.remove('open');
        document.querySelector('#eq-delete-id').value = card.dataset.id;
        document.querySelector('.popUp-toggle').click();
    });

    card.querySelector('.eq-cancel-btn')?.addEventListener('click', () => {
        card.classList.remove('editing');
    });

    const form = card.querySelector('.eq-edit:not(.eq-create)');
    if (!form) return;

    const fileInput = form.querySelector('[name="equipic"]');
    const thumbLabel = form.querySelector('.create-thumb-label');
    if (fileInput && thumbLabel) {
        setupImagePreview(fileInput, thumbLabel, { mode: 'equipment' });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const id = card.dataset.id;
        fetch(this.action, { method: 'POST', body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    fetchHtml('../api/api_equipment_card.php?id=' + encodeURIComponent(id))
                        .then(html => {
                            if (!html) return;
                            const tmp = document.createElement('div');
                            tmp.innerHTML = html.trim();
                            const newCard = tmp.firstElementChild;
                            card.replaceWith(newCard);
                            initEquipmentCard(newCard);
                        })
                        .catch(() => showWarning('Failed to refresh equipment.'));
                } else {
                    const messages = {
                        unauthorized: 'You do not have permission to do this.',
                        invalid_csrf: 'Session expired. Please refresh the page and try again.',
                        invalid: 'Please fill in all required fields correctly.',
                        not_found: 'Equipment not found.',
                    };
                    showWarning(messages[data.error] ?? 'Failed to save changes.');
                }
            })
            .catch(() => showWarning('Failed to save changes.'));
    });
}

function initAddEquipmentCard(addCard) {
    addCard.querySelector('.add-placeholder').addEventListener('click', () => {
        addCard.classList.add('editing');
    });

    const form = addCard.querySelector('.eq-create');
    const fileInput = form.querySelector('[name="equipic"]');
    const thumbLabel = form.querySelector('.create-thumb-label');

    const resetForm = () => {
        form.reset();
        if (thumbLabel) {
            thumbLabel.style.backgroundImage = '';
            thumbLabel.classList.remove('has-preview');
        }
    };

    addCard.querySelector('.eq-cancel-btn').addEventListener('click', () => {
        addCard.classList.remove('editing');
        resetForm();
    });

    if (fileInput && thumbLabel) {
        setupImagePreview(fileInput, thumbLabel, { mode: 'equipment' });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        fetch(this.action, { method: 'POST', body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    fetchHtml('../api/api_equipment_card.php?id=' + encodeURIComponent(data.id))
                        .then(html => {
                            if (!html) return;
                            const tmp = document.createElement('div');
                            tmp.innerHTML = html.trim();
                            const newCard = tmp.firstElementChild;
                            addCard.parentNode.insertBefore(newCard, addCard);
                            initEquipmentCard(newCard);
                            resetForm();
                            addCard.classList.remove('editing');
                        })
                        .catch(() => showWarning('Failed to create equipment.'));
                } else {
                    const messages = {
                        unauthorized: 'You do not have permission to do this.',
                        invalid_csrf: 'Session expired. Please refresh the page and try again.',
                        invalid: 'Please fill in all required fields correctly.',
                    };
                    showWarning(messages[data.error] ?? 'Failed to create equipment.');
                }
            });
    });
}

function initEquipmentPage() {
    document.querySelectorAll('.class-card:not(.add-equipment-card)').forEach(initEquipmentCard);
    document.querySelectorAll('.add-equipment-card').forEach(initAddEquipmentCard);
}

initEquipmentPage();

/*---------------Class Page---------------*/

function refreshSlot(instanceId, lesson) {
    const detailsOpen = lesson.querySelector('details')?.open ?? false;
    fetchHtml('../api/api_class_slot.php?instance_id=' + encodeURIComponent(instanceId))
        .then(html => {
            if (!html || !lesson) return;
            const tmp = document.createElement('div');
            tmp.innerHTML = html;
            const newLesson = tmp.firstElementChild;
            lesson.replaceWith(newLesson);
            if (detailsOpen) newLesson.querySelector('details')?.setAttribute('open', '');
        })
        .catch(() => showWarning('Failed to refresh lesson.'));
}

function initEnrollForm() {
    document.addEventListener('submit', e => {
        const form = e.target.closest('.enroll-form');
        if (!form) return;
        e.preventDefault();

        const lesson = form.closest('.lesson');
        const instanceId = form.querySelector('[name="instance_id"]').value;

        fetch(form.action, { method: 'POST', body: new FormData(form) })
            .then(r => r.json())
            .then(data => {
                if (!data.success) {
                    if (data.error === 'unauthorized') { window.location.href = 'login.php'; return; }
                    const messages = {
                        trainer_own_class: 'You cannot enroll in a class you train.',
                        class_full: 'This class is full.',
                        already_enrolled: 'You are already enrolled in this class.',
                        db_error: 'Something went wrong. Please try again.',
                    };
                    showWarning(messages[data.error] ?? 'Something went wrong. Please try again.');
                    return;
                }
                refreshSlot(instanceId, lesson);
            })
            .catch(() => showWarning('Failed to update enrollment.'));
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
        fd.append('user_id', btn.dataset.userId);
        fd.append('instance_id', instanceId);
        adminEnrollAction('../actions/action_unenroll.php', fd, instanceId, btn.closest('.lesson'), 'Failed to remove enrollment.');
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

function adminEnrollAction(url, fd, instanceId, lesson, errorMsg) {
    const messages = {
        invalid_csrf: 'Session expired. Please refresh the page and try again.',
        unauthorized: 'You do not have permission to do this.',
        trainer_own_class: 'This user is the trainer for this class.',
        class_full: 'This slot is full — no spots remaining.',
        already_enrolled: 'This user is already enrolled in this slot.',
        db_error: 'A database error occurred. Please try again.',
    };
    fetch(url, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (!data.success) { showWarning(messages[data.error] ?? errorMsg); return; }
            closeAllAttendeePanels();
            refreshSlot(instanceId, lesson);
        })
        .catch(() => showWarning(errorMsg));
}

function adminEnrollUser(addBtn, user) {
    const instanceId = addBtn.dataset.instanceId;
    const fd = new FormData();
    fd.append('csrf', getCsrfToken());
    fd.append('user_id', user.id);
    fd.append('instance_id', instanceId);
    adminEnrollAction('../actions/action_enroll.php', fd, instanceId, addBtn.closest('.lesson'), 'Failed to enroll user.');
}

/*---------------Messages---------------*/

function escapeHtml(str) {
    return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

function buildBubble(msg, sessionUserId) {
    const div = document.createElement('div');
    div.className = 'bubble ' + (msg.sender_id === sessionUserId ? 'mine' : 'theirs');
    div.innerHTML = `<p>${escapeHtml(msg.content)}</p><time>${escapeHtml(msg.created_at)}</time>`;
    return div;
}

function initMessages() {
    const messagesSection = document.querySelector('.messages');
    if (!messagesSection) return;

    const form = messagesSection.querySelector('.message-form');
    const textarea = form?.querySelector('textarea[name="content"]');
    const sessionUserId = document.querySelector('.account-card')?.dataset.userId ?? '';

    messagesSection.querySelectorAll('.conversation-delete').forEach(btn => {
        btn.addEventListener('click', function () {
            const fd = new FormData();
            fd.append('csrf', this.dataset.csrf);
            fd.append('partner_id', this.dataset.partnerId);

            fetch('../actions/action_hide_conversation.php', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(data => {
                    if (!data.success) { showWarning('Failed to delete conversation.'); return; }
                    const wrapper = this.closest('.conversation-wrapper');
                    const wasActive = wrapper.classList.contains('active');
                    wrapper.remove();
                    if (wasActive) messagesSection.querySelector('.thread')?.remove();
                })
                .catch(() => showWarning('Failed to delete conversation.'));
        });
    });

    messagesSection.querySelectorAll('.conversation-item').forEach(pill => {
        pill.addEventListener('click', function (e) {
            e.preventDefault();

            const url = new URL(this.href);
            const withId = url.searchParams.get('with');
            if (!withId) return;

            fetch('../api/api_messages.php?with=' + encodeURIComponent(withId))
                .then(r => r.json())
                .then(data => {
                    if (!data.success) { showWarning('Failed to load conversation.'); return; }

                    messagesSection.querySelectorAll('.conversation-wrapper').forEach(w => w.classList.remove('active'));
                    this.closest('.conversation-wrapper').classList.add('active');

                    let thread = messagesSection.querySelector('.thread');
                    const noMsg = messagesSection.querySelector('.no-messages');

                    if (data.messages.length === 0) {
                        if (thread) { thread.remove(); thread = null; }
                        if (!noMsg) {
                            const p = document.createElement('p');
                            p.className = 'no-messages';
                            p.textContent = 'No messages yet.';
                            form ? form.before(p) : messagesSection.appendChild(p);
                        }
                    } else {
                        if (noMsg) noMsg.remove();
                        if (!thread) {
                            thread = document.createElement('div');
                            thread.className = 'thread';
                            form ? form.before(thread) : messagesSection.appendChild(thread);
                        }
                        thread.innerHTML = '';
                        data.messages.forEach(msg => thread.appendChild(buildBubble(msg, sessionUserId)));
                        thread.scrollTop = thread.scrollHeight;
                    }

                    if (form) {
                        form.querySelector('[name="receiver_id"]').value = withId;
                        if (textarea) textarea.value = '';
                    }

                    history.replaceState(null, '', url.pathname + url.search);
                })
                .catch(() => showWarning('Failed to load conversation.'));
        });
    });

    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        const content = textarea.value.trim();
        if (!content) return;

        fetch(this.action, { method: 'POST', body: new FormData(this) })
            .then(r => r.json())
            .then(data => {
                if (!data.success) {
                    const errors = {
                        unauthorized:    'You are not allowed to send messages here.',
                        invalid_csrf:    'Session expired. Please refresh the page.',
                        invalid_input:   'Message cannot be empty.',
                        invalid_method:  'Something went wrong. Please try again.',
                    };
                    showWarning(errors[data.error] ?? 'Failed to send message.');
                    return;
                }

                let thread = messagesSection.querySelector('.thread');
                if (!thread) {
                    const noMsg = messagesSection.querySelector('.no-messages');
                    if (noMsg) noMsg.remove();
                    thread = document.createElement('div');
                    thread.className = 'thread';
                    form.before(thread);
                }

                const bubble = buildBubble({ sender_id: data.sender_id, content: data.content, created_at: data.created_at }, sessionUserId);
                thread.appendChild(bubble);
                thread.scrollTop = thread.scrollHeight;

                textarea.value = '';
            })
            .catch(() => showWarning('Failed to send message.'));
    });

    const thread = messagesSection?.querySelector('.thread');
    if (thread) thread.scrollTop = thread.scrollHeight;
}

initMessages();

/*---------------Class History Toggle---------------*/

function initClassHistoryToggle() {
    const classMain = document.querySelector('main.class');
    if (!classMain) return;

    const backToList  = classMain.querySelector(':scope > .return-btn');
    const description = classMain.querySelector('.description');
    const historyEl   = classMain.querySelector('.history');
    const showBtn     = description?.querySelector('.history-link');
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


const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

document.addEventListener('click', e => {
    const btn = e.target.closest('[data-hamburguer]');
    if (btn) {
        const target = btn.nextElementSibling;
        if (!target) return;
        target.classList.toggle('open');
        btn.classList.toggle('open');
    }
});

// Classes page filters

const classesFilterForm = document.getElementById('filter-body');
if (classesFilterForm) {
    classesFilterForm.addEventListener('change', function () {
        const params = new URLSearchParams(new FormData(this));
        history.replaceState(null, '', '?' + params.toString());

        const grid = document.getElementById('classes-grid');

        fetch('../api/api_class_cards.php?' + params.toString())
            .then(r => {
                if (r.status === 401) { window.location.href = 'login.php'; return null; }
                if (!r.ok) throw new Error(r.status);
                return r.text();
            })
            .then(html => { if (html && grid) grid.outerHTML = html; })
            .catch(() => showWarning('Failed to load classes.'));
    });
}

// Main page

const zoneContainer = document.querySelector('.training-zones .card-grid');
const prevBtn = document.querySelector('.slider-btn.prev');
const nextBtn = document.querySelector('.slider-btn.next');

if (zoneContainer && prevBtn && nextBtn) {
    const updateScroll = () => {
        const card = zoneContainer.querySelector('.class-card');
        const gap = parseFloat(getComputedStyle(zoneContainer).gap) || 24;
        return (card ? card.offsetWidth : 0) + gap;
    };
    nextBtn.addEventListener('click', () => zoneContainer.scrollBy({ left: updateScroll(), behavior: 'smooth' }));
    prevBtn.addEventListener('click', () => zoneContainer.scrollBy({ left: -updateScroll(), behavior: 'smooth' }));
}

const slides = document.querySelectorAll('.gym-room ul li');
if (slides.length) {
    let currentSlide = 0;
    slides[0].classList.add('active');
    setInterval(() => {
        slides[currentSlide].classList.remove('active');
        currentSlide = (currentSlide + 1) % slides.length;
        slides[currentSlide].classList.add('active');
    }, 5000);
}

// Error Warning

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

// Avatar file-input preview

function setupAvatarPreview(input, label, onLoad) {
    input.addEventListener('change', function () {
        const file = this.files[0];
        if (!file) return;
        if (!file.type.startsWith('image/')) {
            showWarning('Please select an image file.');
            this.value = '';
            return;
        }
        const reader = new FileReader();
        reader.onload = e => {
            const src = e.target.result;
            label.style.backgroundImage = `url(${src})`;
            label.style.backgroundSize = 'cover';
            label.style.backgroundPosition = 'center';
            label.querySelectorAll('.placeholder, .hint').forEach(el => el.style.display = 'none');
            if (onLoad) onLoad(src);
        };
        reader.readAsDataURL(file);
    });
}

// Login page

const loginForm = document.querySelector('form.login');
if (loginForm) {
    loginForm.addEventListener('submit', function (e) {
        e.preventDefault();
        fetch(this.action, { method: 'POST', body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.href = data.redirect ?? 'main.php';
                } else {
                    const messages = {
                        invalid_credentials: 'Invalid username or password.',
                        invalid_csrf: 'Session expired. Please refresh the page and try again.',
                    };
                    showWarning(messages[data.error] ?? 'Something went wrong. Please try again.');
                }
            });
    });
}

// Register page

const registerPic = document.querySelector('#profilepic');
if (registerPic && !document.querySelector('#edit-toggle')) {
    setupAvatarPreview(registerPic, document.querySelector('form .avatar label'));
}

const registerForm = document.querySelector('form.register');
if (registerForm) {
    registerForm.addEventListener('submit', function (e) {
        e.preventDefault();
        fetch(this.action, { method: 'POST', body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.href = data.redirect ?? 'main.php';
                } else {
                    const messages = {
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
                    showWarning(messages[data.error] ?? 'Something went wrong. Please try again.');
                }
            });
    });
}

// Profile page

function initProfile() {
    const editToggle = document.querySelector('#edit-toggle');
    if (!editToggle) return;

    const profileInfo      = document.querySelector('.profile .info-box');
    const profileEdit      = document.querySelector('.profile .edit');
    const profileImg       = profileInfo.querySelector('img');
    const avatarLabel      = profileEdit.querySelector('.avatar label');
    const profilePic       = document.querySelector('#profilepic');
    const editToggleLabel  = editToggle.querySelector('span');
    const profileContainer = profileEdit.closest('.profile');
    let originalSrc = profileImg.src;

    editToggle.addEventListener('click', function () {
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
        setupAvatarPreview(profilePic, avatarLabel, src => { avatarPreviewUrl = src; });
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
                    fetch('../api/api_profile.php?user_id=' + encodeURIComponent(userId))
                        .then(r => {
                            if (r.status === 401) { window.location.href = 'login.php'; return null; }
                            if (!r.ok) throw new Error(r.status);
                            return r.text();
                        })
                        .then(html => {
                            if (!html) return;
                            if (avatarPreviewUrl) {
                                const headerAvatar = document.querySelector('.account-card img');
                                if (headerAvatar) headerAvatar.src = avatarPreviewUrl;
                            }
                            document.querySelector('main').outerHTML = html;
                            initProfile();
                        })
                        .catch(() => showWarning('Failed to reload profile.'));
                } else {
                    if (data.error === 'unauthorized') {
                        window.location.href = 'main.php';
                        return;
                    }
                    const messages = {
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
                    showWarning(messages[data.error] ?? 'Something went wrong. Please try again.');
                }
            });
    });
}

initProfile();

// Create class page

const classPic = document.querySelector('#classpic');
if (classPic) {
    const thumbLabel = document.querySelector('.create-class .thumb label');
    setupAvatarPreview(classPic, thumbLabel);
}

const addScheduleBtn = document.querySelector('#add-schedule');
if (addScheduleBtn) {
    const scheduleList = document.querySelector('.create-class .schedule .list');

    const weekdayOptions = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday']
        .map(d => `<option value="${d}">${d[0].toUpperCase() + d.slice(1)}</option>`).join('');

    function reindex() {
        Array.from(scheduleList.children).forEach((entry, i) => {
            entry.querySelector('select').name = `schedules[${i}][weekday]`;
            entry.querySelector('input[type="time"]').name = `schedules[${i}][start_time]`;
        });
        const removeButtons = scheduleList.querySelectorAll('.remove-schedule');
        removeButtons.forEach(btn => btn.disabled = scheduleList.children.length === 1);
    }

    addScheduleBtn.addEventListener('click', () => {
        const entry = document.createElement('div');
        entry.className = 'entry';
        entry.innerHTML = `
            <select required>${weekdayOptions}</select>
            <input type="time" value="09:00" required>
            <button type="button" class="btn secondary remove-schedule">✕</button>
        `;
        scheduleList.appendChild(entry);
        reindex();
    });

    scheduleList.addEventListener('click', e => {
        if (e.target.classList.contains('remove-schedule')) {
            e.target.closest('.entry').remove();
            reindex();
        }
    });
}

const createClassForm = document.querySelector('.create-class');
if (createClassForm) {
    createClassForm.addEventListener('submit', function (e) {
        e.preventDefault();

        const scheduleEntries = Array.from(document.querySelectorAll('.create-class .schedule .list .entry'));
        const seen = new Set();
        for (const entry of scheduleEntries) {
            const weekday = entry.querySelector('select').value;
            const time = entry.querySelector('input[type="time"]').value;

            const key = `${weekday}|${time}`;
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
                    };
                    showWarning(messages[data.error] ?? 'Something went wrong. Please try again.');
                }
            });
    });
}

// Password visibility toggle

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

// PopUp handling

const popUp = document.querySelector('.delete.popUp');
const popUpToggle = document.querySelector('#delete-toggle') ?? document.querySelector('.popUp-toggle');

if (popUp && popUpToggle) {
    const cancel = popUp.querySelector('#cancel');
    const confirm = popUp.querySelector('#confirm');
    const deleteForm = document.querySelector('#delete-form');

    const openPopUp = () => popUp.classList.add('open');
    const closePopUp = () => popUp.classList.remove('open');

    popUpToggle.addEventListener('click', openPopUp);
    if (cancel) cancel.addEventListener('click', closePopUp);
    popUp.addEventListener('click', e => { if (e.target === popUp) closePopUp(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closePopUp(); });

    if (confirm && deleteForm) confirm.addEventListener('click', () => {
        const formData = new FormData(deleteForm);
        fetch(deleteForm.action, { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    if (data.redirect) {
                        window.location.href = data.redirect;
                    } else {
                        const id = document.querySelector('#eq-delete-id')?.value;
                        if (id) document.querySelector(`.class-card[data-id="${id}"]`)?.remove();
                        closePopUp();
                    }
                } else {
                    closePopUp();
                    const messages = {
                        trainer_has_classes: 'This trainer still has classes assigned. Remove or reassign their classes before deleting.',
                        cannot_delete_admin: 'Admin accounts cannot be deleted.',
                        unauthorized: 'You do not have permission to do this.',
                        invalid_csrf: 'Session expired. Please refresh the page and try again.',
                        db_error: 'A database error occurred. Please try again.',
                    };
                    showWarning(messages[data.error] ?? 'Something went wrong. Please try again.');
                }
            })
            .catch(() => showWarning('Something went wrong. Please try again.'));
    });
}

// Reviews AJAX

function reviewsFetch(form) {
    const reviews = document.querySelector('.reviews');
    const classId = new FormData(form).get('class_id');
    fetch(form.action, { method: 'POST', body: new FormData(form) })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                fetch('../api/api_class_reviews.php?class_id=' + encodeURIComponent(classId))
                    .then(r => {
                        if (r.status === 401) { window.location.href = 'login.php'; return null; }
                        if (!r.ok) throw new Error(r.status);
                        return r.text();
                    })
                    .then(html => {
                        if (!html) return;
                        reviews.outerHTML = html;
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

const reviewDeletePopUp = document.querySelector('.delete-review.popUp');
if (reviewDeletePopUp) {
    let pendingForm = null;

    const openPop  = () => reviewDeletePopUp.classList.add('open');
    const closePop = () => { reviewDeletePopUp.classList.remove('open'); pendingForm = null; };

    document.addEventListener('click', e => {
        const btn = e.target.closest('.delete-btn');
        if (!btn) return;
        pendingForm = btn.closest('.delete-review-form');
        openPop();
    });

    reviewDeletePopUp.querySelector('#review-cancel').addEventListener('click', closePop);
    reviewDeletePopUp.addEventListener('click', e => { if (e.target === reviewDeletePopUp) closePop(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closePop(); });

    reviewDeletePopUp.querySelector('#review-confirm').addEventListener('click', () => {
        if (!pendingForm) return;
        const form = pendingForm;
        closePop();
        reviewsFetch(form);
    });
}

// Equipment page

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
    let previewDataUrl = null;

    if (fileInput && thumbLabel) {
        fileInput.addEventListener('change', function () {
            const file = this.files[0];
            if (!file || !file.type.startsWith('image/')) return;
            const reader = new FileReader();
            reader.onload = e => {
                previewDataUrl = e.target.result;
                thumbLabel.style.backgroundImage = `url(${previewDataUrl})`;
                thumbLabel.classList.add('has-preview');
            };
            reader.readAsDataURL(file);
        });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const id = card.dataset.id;
        fetch(this.action, { method: 'POST', body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    fetch('../api/api_equipment_card.php?id=' + encodeURIComponent(id))
                        .then(r => {
                            if (r.status === 401) { window.location.href = 'login.php'; return null; }
                            if (!r.ok) throw new Error(r.status);
                            return r.text();
                        })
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

document.querySelectorAll('.class-card:not(.add-equipment-card)').forEach(initEquipmentCard);

document.querySelectorAll('.add-equipment-card').forEach(addCard => {
    addCard.querySelector('.add-placeholder').addEventListener('click', () => {
        addCard.classList.add('editing');
    });

    const form = addCard.querySelector('.eq-create');
    const fileInput = form.querySelector('[name="equipic"]');
    const thumbLabel = form.querySelector('.create-thumb-label');
    let previewDataUrl = null;

    const resetCreateForm = () => {
        form.reset();
        if (thumbLabel) {
            thumbLabel.style.backgroundImage = '';
            thumbLabel.classList.remove('has-preview');
        }
        previewDataUrl = null;
    };

    addCard.querySelector('.eq-cancel-btn').addEventListener('click', () => {
        addCard.classList.remove('editing');
        resetCreateForm();
    });

    if (fileInput && thumbLabel) {
        fileInput.addEventListener('change', function () {
            const file = this.files[0];
            if (!file || !file.type.startsWith('image/')) return;
            const reader = new FileReader();
            reader.onload = e => {
                previewDataUrl = e.target.result;
                thumbLabel.style.backgroundImage = `url(${previewDataUrl})`;
                thumbLabel.classList.add('has-preview');
            };
            reader.readAsDataURL(file);
        });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        fetch(this.action, { method: 'POST', body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    fetch('../api/api_equipment_card.php?id=' + encodeURIComponent(data.id))
                        .then(r => {
                            if (r.status === 401) { window.location.href = 'login.php'; return null; }
                            if (!r.ok) throw new Error(r.status);
                            return r.text();
                        })
                        .then(html => {
                            if (!html) return;
                            const tmp = document.createElement('div');
                            tmp.innerHTML = html.trim();
                            const newCard = tmp.firstElementChild;
                            addCard.parentNode.insertBefore(newCard, addCard);
                            initEquipmentCard(newCard);
                            resetCreateForm();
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
});

// Class page

function refreshSlot(instanceId, lesson) {
    const detailsOpen = lesson.querySelector('details')?.open ?? false;

    fetch('../api/api_class_slot.php?instance_id=' + encodeURIComponent(instanceId))
        .then(r => {
            if (r.status === 401) { window.location.href = 'login.php'; return null; }
            if (!r.ok) throw new Error(r.status);
            return r.text();
        })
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

// Attendee avatar menus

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
            if (!data.success) {
                showWarning(messages[data.error] ?? errorMsg);
                return;
            }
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